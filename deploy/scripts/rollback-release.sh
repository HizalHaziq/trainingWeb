#!/usr/bin/env bash
# ==============================================================================
# Application Release Rollback Script — MIROS Training Portal
# ==============================================================================
# Atomically reverts the current symlink to a previously verified release dir,
# rebuilds Laravel/Filament caches, reloads PHP-FPM, and restarts queue workers.
# Does NOT run migrate:rollback automatically to prevent data loss after writes.
# ==============================================================================
set -euo pipefail
umask 027

BASE_DIR=""
TARGET_RELEASE=""
PHP_BIN="${PHP_BIN:-/usr/bin/php8.5}"
FPM_SERVICE="${FPM_SERVICE:-php8.5-fpm}"
QUEUE_SERVICE="${QUEUE_SERVICE:-miros-training-queue}"
CONFIRMED=0

usage() {
    cat <<'EOF'
Usage: rollback-release.sh --base-dir <path> --target-release <path> --confirm-rollback

Required:
  --base-dir <path>        Application base directory
  --target-release <path>  Previous release directory to restore
  --confirm-rollback       Explicit confirmation to execute application rollback
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --base-dir) BASE_DIR="$2"; shift 2 ;;
        --target-release) TARGET_RELEASE="$2"; shift 2 ;;
        --php-bin) PHP_BIN="$2"; shift 2 ;;
        --fpm-service) FPM_SERVICE="$2"; shift 2 ;;
        --queue-service) QUEUE_SERVICE="$2"; shift 2 ;;
        --confirm-rollback) CONFIRMED=1; shift ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage; exit 2 ;;
    esac
done

if [[ "$CONFIRMED" -ne 1 || -z "$BASE_DIR" || -z "$TARGET_RELEASE" ]]; then
    echo "ERROR: --base-dir, --target-release, and --confirm-rollback are mandatory." >&2
    usage
    exit 2
fi

[[ -d "$TARGET_RELEASE" && -f "$TARGET_RELEASE/artisan" ]] || { echo "ERROR: Target release invalid: $TARGET_RELEASE" >&2; exit 1; }

CURRENT_LINK="$BASE_DIR/current"

echo "[1/4] Rebuilding caches in target release..."
(cd "$TARGET_RELEASE" && "$PHP_BIN" artisan optimize:clear --no-interaction)
(cd "$TARGET_RELEASE" && "$PHP_BIN" artisan optimize --no-interaction)
(cd "$TARGET_RELEASE" && "$PHP_BIN" artisan filament:optimize --no-interaction)

echo "[2/4] Switching current symlink to $TARGET_RELEASE..."
ln -sfn "$TARGET_RELEASE" "$CURRENT_LINK"

echo "[3/4] Reloading PHP-FPM and restarting queue workers..."
if command -v systemctl >/dev/null 2>&1; then
    systemctl reload "$FPM_SERVICE"
    if systemctl is-active --quiet "$QUEUE_SERVICE"; then
        (cd "$CURRENT_LINK" && "$PHP_BIN" artisan queue:restart --no-interaction)
    fi
fi

echo "[4/4] Rollback complete. Active release: $(readlink -f "$CURRENT_LINK")"
echo "NOTE: Database schema was NOT altered. Follow docs/production-deployment/ROLLBACK-PLAN.md if database recovery is also required."
