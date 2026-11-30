#!/usr/bin/env bash
# ==============================================================================
# Encrypted Production Backup Script — MIROS Training Portal
# ==============================================================================
# Creates a consistent logical MySQL 8.4 backup plus private/public storage
# archives with SHA-256 verification and optional age/GPG encryption.
# Credentials MUST be supplied via an owner-only MySQL defaults file (0600),
# never as CLI password flags.
# ==============================================================================
set -euo pipefail
umask 077

MYSQL_DEFAULTS=""
DB_NAME=""
STORAGE_DIR=""
BACKUP_ROOT=""
ENCRYPT_TOOL="none"
ENCRYPT_RECIPIENT=""
MYSQLDUMP_BIN="${MYSQLDUMP_BIN:-mysqldump}"

usage() {
    cat <<'EOF'
Usage: backup-portal.sh --mysql-defaults <cnf> --database <db> --storage-dir <path> --backup-root <path> [options]

Required:
  --mysql-defaults <cnf>   Owner-only (0600) MySQL client .cnf file with credentials
  --database <db>          Database name to back up
  --storage-dir <path>     Path to Laravel storage/app directory
  --backup-root <path>     Private root directory (0700) where dated backups are written

Optional Encryption:
  --encrypt-tool <age|gpg|none>  Encrypt archive bundle (recommended: age or gpg in production)
  --recipient <key-or-id>        Recipient public key (age) or key ID/email (gpg)
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --mysql-defaults) MYSQL_DEFAULTS="$2"; shift 2 ;;
        --database) DB_NAME="$2"; shift 2 ;;
        --storage-dir) STORAGE_DIR="$2"; shift 2 ;;
        --backup-root) BACKUP_ROOT="$2"; shift 2 ;;
        --encrypt-tool) ENCRYPT_TOOL="$2"; shift 2 ;;
        --recipient) ENCRYPT_RECIPIENT="$2"; shift 2 ;;
        --mysqldump-bin) MYSQLDUMP_BIN="$2"; shift 2 ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage; exit 2 ;;
    esac
done

if [[ -z "$MYSQL_DEFAULTS" || -z "$DB_NAME" || -z "$STORAGE_DIR" || -z "$BACKUP_ROOT" ]]; then
    echo "ERROR: Missing required arguments." >&2
    usage
    exit 2
fi

[[ -f "$MYSQL_DEFAULTS" ]] || { echo "ERROR: Missing MySQL defaults file: $MYSQL_DEFAULTS" >&2; exit 1; }
[[ -d "$STORAGE_DIR" ]] || { echo "ERROR: Missing storage directory: $STORAGE_DIR" >&2; exit 1; }

CNF_PERMS="$(stat -c '%a' "$MYSQL_DEFAULTS")"
if [[ "$CNF_PERMS" != "600" ]]; then
    echo "ERROR: $MYSQL_DEFAULTS must have mode 600 (found $CNF_PERMS)." >&2
    exit 1
fi

STAMP="$(date -u +%Y%m%dT%H%M%SZ)-$$"
OUT_DIR="$BACKUP_ROOT/$STAMP"
mkdir -p "$OUT_DIR"
chmod 700 "$OUT_DIR"

echo "[1/4] Dumping MySQL database ($DB_NAME) with --single-transaction..."
"$MYSQLDUMP_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" \
    --single-transaction --routines --triggers --events --hex-blob \
    --set-gtid-purged=OFF --no-tablespaces "$DB_NAME" | gzip -9 > "$OUT_DIR/${DB_NAME}.sql.gz"
[[ -s "$OUT_DIR/${DB_NAME}.sql.gz" ]] || { echo "ERROR: Database dump is empty." >&2; exit 1; }

echo "[2/4] Archiving private and public application storage..."
tar -C "$STORAGE_DIR" -czf "$OUT_DIR/storage-app.tar.gz" .
[[ -s "$OUT_DIR/storage-app.tar.gz" ]] || { echo "ERROR: Storage archive is empty." >&2; exit 1; }

echo "[3/4] Writing SHA-256 checksums..."
(cd "$OUT_DIR" && sha256sum "${DB_NAME}.sql.gz" "storage-app.tar.gz" > SHA256SUMS)

if [[ "$ENCRYPT_TOOL" != "none" ]]; then
    [[ -n "$ENCRYPT_RECIPIENT" ]] || { echo "ERROR: --recipient is required when --encrypt-tool=$ENCRYPT_TOOL." >&2; exit 1; }
    echo "[4/4] Encrypting backup artifacts with $ENCRYPT_TOOL..."
    for f in "${DB_NAME}.sql.gz" "storage-app.tar.gz" "SHA256SUMS"; do
        case "$ENCRYPT_TOOL" in
            age)
                age -r "$ENCRYPT_RECIPIENT" -o "$OUT_DIR/${f}.age" "$OUT_DIR/$f"
                rm -f "$OUT_DIR/$f"
                ;;
            gpg)
                gpg --batch --yes --trust-model always --encrypt --recipient "$ENCRYPT_RECIPIENT" \
                    --output "$OUT_DIR/${f}.gpg" "$OUT_DIR/$f"
                rm -f "$OUT_DIR/$f"
                ;;
            *)
                echo "ERROR: Unsupported --encrypt-tool: $ENCRYPT_TOOL (expected age, gpg, or none)." >&2
                exit 2
                ;;
        esac
    done
    (cd "$OUT_DIR" && sha256sum ./* > ENCRYPTED.SHA256SUMS)
else
    echo "[4/4] Encryption skipped (--encrypt-tool=none). Encrypt before off-server transfer in production."
fi

echo "Backup completed privately at: $OUT_DIR"
