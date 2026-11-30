#!/usr/bin/env bash
# ==============================================================================
# Atomic Release Deployment Script — MIROS Training Portal
# ==============================================================================
# Safe, repeatable symlink-based release installer for an authorized Linux host.
# Refuses to run without explicit target arguments and --confirm-approved.
# NEVER executes migrate:fresh, migrate:reset, or db:wipe.
# ==============================================================================
set -euo pipefail
umask 027

BASE_DIR=""
RELEASE_DIR=""
PHP_BIN="${PHP_BIN:-/usr/bin/php8.5}"
FPM_SERVICE="${FPM_SERVICE:-php8.5-fpm}"
QUEUE_SERVICE="${QUEUE_SERVICE:-miros-training-queue}"
HEALTH_URL="${HEALTH_URL:-https://127.0.0.1/up}"
HEALTH_HOST=""
SKIP_COMPOSER=0
SKIP_MIGRATE=0
CONFIRMED=0

usage() {
    cat <<'EOF'
Usage: deploy-release.sh --base-dir <path> --release-dir <path> --confirm-approved [options]

Required:
  --base-dir <path>       Application base directory (contains shared/, releases/, current)
  --release-dir <path>    Unpacked release directory (e.g. /var/www/miros-training-portal/releases/20261123-rc1)
  --confirm-approved      Explicit acknowledgement that MIROS change approval & pre-deploy backup are complete

Options:
  --php-bin <path>        PHP 8.5 binary (default: /usr/bin/php8.5)
  --fpm-service <name>    PHP-FPM systemd unit (default: php8.5-fpm)
  --queue-service <name>  Queue worker systemd unit (default: miros-training-queue)
  --health-url <url>      Health check URL (default: https://127.0.0.1/up)
  --health-host <host>    Host header for health check (required when checking via 127.0.0.1)
  --skip-composer         Skip composer install if vendor/ is already packaged in the release artifact
  --skip-migrate          Skip php artisan migrate --force (use only when release has no DB changes)
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --base-dir) BASE_DIR="$2"; shift 2 ;;
        --release-dir) RELEASE_DIR="$2"; shift 2 ;;
        --php-bin) PHP_BIN="$2"; shift 2 ;;
        --fpm-service) FPM_SERVICE="$2"; shift 2 ;;
        --queue-service) QUEUE_SERVICE="$2"; shift 2 ;;
        --health-url) HEALTH_URL="$2"; shift 2 ;;
        --health-host) HEALTH_HOST="$2"; shift 2 ;;
        --skip-composer) SKIP_COMPOSER=1; shift ;;
        --skip-migrate) SKIP_MIGRATE=1; shift ;;
        --confirm-approved) CONFIRMED=1; shift ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage; exit 2 ;;
    esac
done

if [[ "$CONFIRMED" -ne 1 || -z "$BASE_DIR" || -z "$RELEASE_DIR" ]]; then
    echo "ERROR: --base-dir, --release-dir, and --confirm-approved are mandatory." >&2
    usage
    exit 2
fi

SHARED_DIR="$BASE_DIR/shared"
CURRENT_LINK="$BASE_DIR/current"
ENV_FILE="$SHARED_DIR/.env"

echo "[1/10] Verifying prerequisites and directory layout..."
[[ -d "$RELEASE_DIR" && -f "$RELEASE_DIR/artisan" ]] || { echo "ERROR: Invalid release directory: $RELEASE_DIR" >&2; exit 1; }
[[ -d "$SHARED_DIR/storage" ]] || { echo "ERROR: Missing shared storage directory: $SHARED_DIR/storage" >&2; exit 1; }
[[ -f "$ENV_FILE" ]] || { echo "ERROR: Missing production environment file: $ENV_FILE" >&2; exit 1; }
[[ -x "$PHP_BIN" ]] || { echo "ERROR: PHP binary not executable: $PHP_BIN" >&2; exit 1; }
[[ -f "$RELEASE_DIR/public/build/manifest.json" ]] || { echo "ERROR: Compiled Vite manifest missing at $RELEASE_DIR/public/build/manifest.json" >&2; exit 1; }

echo "[2/10] Verifying PHP 8.5 runtime, extensions, and Poppler PDF tools..."
"$PHP_BIN" -r '
if (version_compare(PHP_VERSION, "8.5.0", "<")) {
    fwrite(STDERR, "ERROR: PHP 8.5+ required, found " . PHP_VERSION . "\n");
    exit(1);
}
$required = ["bcmath", "ctype", "curl", "dom", "fileinfo", "iconv", "intl", "mbstring", "openssl", "pdo_mysql", "xml", "zip"];
$missing = array_values(array_filter($required, fn(string $ext): bool => ! extension_loaded($ext)));
if ($missing !== []) {
    fwrite(STDERR, "ERROR: Missing PHP extensions: " . implode(", ", $missing) . "\n");
    exit(1);
}
echo "PHP " . PHP_VERSION . " extensions verified.\n";
'
command -v pdfinfo >/dev/null 2>&1 || { echo "ERROR: pdfinfo (poppler-utils) is required for SafePdf validation." >&2; exit 1; }
command -v pdfdetach >/dev/null 2>&1 || { echo "ERROR: pdfdetach (poppler-utils) is required for SafePdf validation." >&2; exit 1; }

echo "[3/10] Validating .env safety invariants (without printing secrets)..."
ENV_PERMS="$(stat -c '%a' "$ENV_FILE")"
if [[ "$ENV_PERMS" != "600" && "$ENV_PERMS" != "640" ]]; then
    echo "ERROR: $ENV_FILE permissions must be 600 or 640 (found $ENV_PERMS)." >&2
    exit 1
fi
grep -Eq '^APP_ENV=(production|staging)$' "$ENV_FILE" || { echo "ERROR: APP_ENV must be production or staging." >&2; exit 1; }
grep -Eq '^APP_DEBUG=false$' "$ENV_FILE" || { echo "ERROR: APP_DEBUG must be false." >&2; exit 1; }
grep -Eq '^APP_KEY=base64:[A-Za-z0-9+/=]{40,}$' "$ENV_FILE" || { echo "ERROR: Valid generated APP_KEY is missing in $ENV_FILE." >&2; exit 1; }
if grep -Eq 'REPLACE_WITH_' "$ENV_FILE"; then
    echo "ERROR: Unreplaced placeholder values (REPLACE_WITH_*) remain in $ENV_FILE." >&2
    exit 1
fi

echo "[4/10] Linking shared .env and storage into release..."
ln -sfn "$ENV_FILE" "$RELEASE_DIR/.env"
rm -rf "$RELEASE_DIR/storage"
ln -sfn "$SHARED_DIR/storage" "$RELEASE_DIR/storage"
mkdir -p "$RELEASE_DIR/bootstrap/cache"

if [[ "$SKIP_COMPOSER" -eq 0 ]]; then
    echo "[5/10] Installing production PHP dependencies..."
    (cd "$RELEASE_DIR" && composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist)
else
    echo "[5/10] Skipping Composer install (--skip-composer set; verifying vendor/autoload.php)..."
    [[ -f "$RELEASE_DIR/vendor/autoload.php" ]] || { echo "ERROR: vendor/autoload.php missing." >&2; exit 1; }
fi

echo "[6/10] Creating public storage symlink and clearing stale caches..."
(cd "$RELEASE_DIR" && "$PHP_BIN" artisan storage:link --no-interaction || true)
(cd "$RELEASE_DIR" && "$PHP_BIN" artisan optimize:clear --no-interaction)

PREVIOUS_RELEASE=""
if [[ -L "$CURRENT_LINK" ]]; then
    PREVIOUS_RELEASE="$(readlink -f "$CURRENT_LINK" || true)"
fi

if [[ "$SKIP_MIGRATE" -eq 0 ]]; then
    echo "[7/10] Running approved forward database migrations (migrate --force)..."
    (cd "$RELEASE_DIR" && "$PHP_BIN" artisan migrate --force --no-interaction)
else
    echo "[7/10] Skipping migrations (--skip-migrate set)."
fi

echo "[8/10] Building production Laravel & Filament caches..."
(cd "$RELEASE_DIR" && "$PHP_BIN" artisan optimize --no-interaction)
(cd "$RELEASE_DIR" && "$PHP_BIN" artisan filament:optimize --no-interaction)

echo "[9/10] Atomically activating release symlink and reloading services..."
ln -sfn "$RELEASE_DIR" "$CURRENT_LINK"

if command -v systemctl >/dev/null 2>&1; then
    systemctl reload "$FPM_SERVICE" || echo "WARNING: Could not reload $FPM_SERVICE automatically; reload manually." >&2
    if systemctl is-active --quiet "$QUEUE_SERVICE"; then
        (cd "$CURRENT_LINK" && "$PHP_BIN" artisan queue:restart --no-interaction)
    fi
fi

echo "[10/10] Executing non-destructive health smoke check..."
CURL_ARGS=(--fail --silent --show-error --max-time 10)
if [[ -n "$HEALTH_HOST" ]]; then
    CURL_ARGS+=(--header "Host: $HEALTH_HOST" --resolve "${HEALTH_HOST}:443:127.0.0.1")
fi
if command -v curl >/dev/null 2>&1; then
    if ! curl "${CURL_ARGS[@]}" "$HEALTH_URL" >/dev/null; then
        echo "ERROR: Health check failed at $HEALTH_URL." >&2
        if [[ -n "$PREVIOUS_RELEASE" ]]; then
            echo "Rollback command: $(dirname "$0")/rollback-release.sh --base-dir $BASE_DIR --target-release $PREVIOUS_RELEASE --confirm-rollback" >&2
        fi
        exit 1
    fi
fi

echo "Release activated successfully: $RELEASE_DIR"
if [[ -n "$PREVIOUS_RELEASE" ]]; then
    echo "Previous release preserved for rollback: $PREVIOUS_RELEASE"
fi
