#!/usr/bin/env bash
# ==============================================================================
# Isolated Backup Restore Verification Script — MIROS Training Portal
# ==============================================================================
# Verifies checksum integrity, restores a compressed SQL backup into a strictly
# disposable verification schema, validates table/FK counts and storage archive
# readability, and drops the disposable verification schema upon completion.
# Refuses to target protected or production database names.
# ==============================================================================
set -euo pipefail
umask 077

BACKUP_DIR=""
DB_NAME=""
MYSQL_DEFAULTS=""
VERIFY_SCHEMA="miros_restore_verify_tmp"
MYSQL_BIN="${MYSQL_BIN:-mysql}"

usage() {
    cat <<'EOF'
Usage: verify-restore.sh --backup-dir <path> --database <db> --mysql-defaults <cnf> [options]

Required:
  --backup-dir <path>      Directory containing <db>.sql.gz, storage-app.tar.gz, and SHA256SUMS
  --database <db>          Original database name inside the backup
  --mysql-defaults <cnf>   Owner-only (0600) MySQL client .cnf targeting an ISOLATED restore-test server

Optional:
  --verify-schema <name>   Disposable verification schema name (default: miros_restore_verify_tmp)
  --mysql-bin <path>       MySQL client binary (default: mysql)
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --backup-dir) BACKUP_DIR="$2"; shift 2 ;;
        --database) DB_NAME="$2"; shift 2 ;;
        --mysql-defaults) MYSQL_DEFAULTS="$2"; shift 2 ;;
        --verify-schema) VERIFY_SCHEMA="$2"; shift 2 ;;
        --mysql-bin) MYSQL_BIN="$2"; shift 2 ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage; exit 2 ;;
    esac
done

if [[ -z "$BACKUP_DIR" || -z "$DB_NAME" || -z "$MYSQL_DEFAULTS" ]]; then
    echo "ERROR: Missing required arguments." >&2
    usage
    exit 2
fi

# Hard safety guard against overwriting real/recovered schemas
case "$VERIFY_SCHEMA" in
    company_training|company_training_staging|miros_training_production|mysql|information_schema|performance_schema|sys)
        echo "ERROR: Refusing to use protected schema name '$VERIFY_SCHEMA' for restore verification." >&2
        exit 1
        ;;
esac

if [[ ! "$VERIFY_SCHEMA" =~ ^[a-zA-Z0-9_]+$ ]]; then
    echo "ERROR: Invalid verification schema identifier: $VERIFY_SCHEMA" >&2
    exit 1
fi

echo "[1/4] Verifying SHA-256 manifest..."
(cd "$BACKUP_DIR" && sha256sum -c SHA256SUMS)

echo "[2/4] Verifying storage archive readability..."
tar -tzf "$BACKUP_DIR/storage-app.tar.gz" >/dev/null
FILE_COUNT="$(tar -tzf "$BACKUP_DIR/storage-app.tar.gz" | wc -l)"
echo "Storage archive verified ($FILE_COUNT entries)."

cleanup() {
    "$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" \
        -e "DROP DATABASE IF EXISTS \`${VERIFY_SCHEMA}\`;" >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "[3/4] Restoring SQL backup into disposable schema '$VERIFY_SCHEMA'..."
"$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" \
    -e "DROP DATABASE IF EXISTS \`${VERIFY_SCHEMA}\`; CREATE DATABASE \`${VERIFY_SCHEMA}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gzip -dc "$BACKUP_DIR/${DB_NAME}.sql.gz" | "$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" "$VERIFY_SCHEMA"

echo "[4/4] Checking restored schema structure..."
TABLES="$("$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" -Nse "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = '${VERIFY_SCHEMA}'")"
FKS="$("$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" -Nse "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = '${VERIFY_SCHEMA}' AND CONSTRAINT_TYPE = 'FOREIGN KEY'")"
MIGRATIONS="$("$MYSQL_BIN" --defaults-extra-file="$MYSQL_DEFAULTS" -Nse "SELECT COUNT(*) FROM \`${VERIFY_SCHEMA}\`.migrations")"

echo "Restore verification PASSED: tables=$TABLES, foreign_keys=$FKS, migrations=$MIGRATIONS"
