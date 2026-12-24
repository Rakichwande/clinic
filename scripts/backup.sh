```bash
#!/usr/bin/env bash
#
# Back up the clinic database.
#
# Usage:
#   scripts/backup.sh [--dest <dir>] [--keep <n>]
#
# Defaults:
#   --dest  $CLINIC_BACKUP_DIR or ~/clinic-backups
#   --keep  14  (newest N kept; older files deleted)
#
# Reads DB_CONNECTION / DB_DATABASE / DB_HOST / DB_PORT / DB_USERNAME /
# DB_PASSWORD from .env. Handles SQLite and MySQL/MariaDB.
#
# Restore with scripts/restore.sh <file>.

set -euo pipefail

REPO_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
cd "$REPO_ROOT"

DEST="${CLINIC_BACKUP_DIR:-$HOME/clinic-backups}"
KEEP=14

while [[ $# -gt 0 ]]; do
  case "$1" in
    --dest) DEST="$2"; shift 2 ;;
    --keep) KEEP="$2"; shift 2 ;;
    -h|--help) sed -n '2,15p' "$0"; exit 0 ;;
    *) echo "unknown option: $1" >&2; exit 1 ;;
  esac
done

if [[ ! -f .env ]]; then
  echo "error: no .env in $REPO_ROOT" >&2
  exit 1
fi

get_env() {
  local key="$1" default="${2-}"
  local val
  val=$(grep -E "^${key}=" .env | tail -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" || true)
  printf '%s' "${val:-$default}"
}

DB_CONNECTION=$(get_env DB_CONNECTION sqlite)
DB_DATABASE=$(get_env DB_DATABASE database/database.sqlite)

mkdir -p "$DEST"
STAMP=$(date +%Y%m%d-%H%M%S)

case "$DB_CONNECTION" in
  mysql|mariadb)
    DB_HOST=$(get_env DB_HOST 127.0.0.1)
    DB_PORT=$(get_env DB_PORT 3306)
    DB_USERNAME=$(get_env DB_USERNAME root)
    DB_PASSWORD=$(get_env DB_PASSWORD "")
    OUT="$DEST/clinic-mysql-$STAMP.sql"

    CNF=$(mktemp)
    chmod 600 "$CNF"
    cat > "$CNF" <<EOF
[client]
host=$DB_HOST
port=$DB_PORT
user=$DB_USERNAME
password=$DB_PASSWORD
EOF
    trap 'rm -f "$CNF"' EXIT

    mysqldump --defaults-extra-file="$CNF" \
      --single-transaction --routines --triggers --events \
      "$DB_DATABASE" > "$OUT"
    echo "wrote $OUT"
    ;;

  sqlite)
    if [[ "$DB_DATABASE" != /* ]]; then
      DB_DATABASE="$REPO_ROOT/$DB_DATABASE"
    fi
    if [[ ! -f "$DB_DATABASE" ]]; then
      echo "error: sqlite database not found: $DB_DATABASE" >&2
      exit 1
    fi
    OUT="$DEST/clinic-sqlite-$STAMP.sqlite"
    # .backup is safe while the app is running.
    sqlite3 "$DB_DATABASE" ".backup '$OUT'"
    echo "wrote $OUT"
    ;;

  *)
    echo "error: unsupported DB_CONNECTION=$DB_CONNECTION" >&2
    exit 1
    ;;
esac

# Keep the newest $KEEP files, delete the rest.
(
  cd "$DEST" || exit 1
  ls -1t clinic-mysql-*.sql clinic-sqlite-*.sqlite 2>/dev/null || true
) | awk -v keep="$KEEP" 'NR > keep' | while IFS= read -r old; do
  [[ -n "$old" ]] && rm -f "$DEST/$old"
done

echo
echo "Backups in $DEST (newest first):"
( cd "$DEST" && ls -1t clinic-mysql-*.sql clinic-sqlite-*.sqlite 2>/dev/null | head -n "$KEEP" || true )
