#!/usr/bin/env bash
#
# Restore a backup produced by scripts/backup.sh.
#
# Usage:
#   scripts/restore.sh <backup-file> [--yes]
#
# Type is inferred from the filename:
#   clinic-mysql-*.sql     -> restored into the mysql database in .env
#   clinic-sqlite-*.sqlite -> replaces the sqlite file in .env
#
# A pre-restore copy of the current DB is written to
# $CLINIC_BACKUP_DIR (or ~/clinic-backups) as pre-restore-<type>-<ts>.<ext>
# before the restore runs, so you can roll back.

set -euo pipefail

REPO_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
cd "$REPO_ROOT"

ASSUME_YES=0
FILE=""

while [[ $# -gt 0 ]]; do
  case "$1" in
    -h|--help) sed -n '2,15p' "$0"; exit 0 ;;
    --yes|-y) ASSUME_YES=1; shift ;;
    -*) echo "unknown option: $1" >&2; exit 1 ;;
    *) FILE="$1"; shift ;;
  esac
done

if [[ -z "$FILE" ]]; then
  echo "usage: scripts/restore.sh <backup-file> [--yes]" >&2
  exit 1
fi
if [[ ! -f "$FILE" ]]; then
  echo "error: no such file: $FILE" >&2
  exit 1
fi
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

case "$FILE" in
  *.sql)    EXPECTED=mysql ;;
  *.sqlite) EXPECTED=sqlite ;;
  *) echo "error: cannot tell backup type from filename: $FILE" >&2; exit 1 ;;
esac

if [[ "$EXPECTED" == mysql && "$DB_CONNECTION" != mysql && "$DB_CONNECTION" != mariadb ]]; then
  echo "warning: .env DB_CONNECTION=$DB_CONNECTION, restoring a mysql dump" >&2
fi
if [[ "$EXPECTED" == sqlite && "$DB_CONNECTION" != sqlite ]]; then
  echo "warning: .env DB_CONNECTION=$DB_CONNECTION, restoring a sqlite file" >&2
fi

if [[ "$ASSUME_YES" -eq 0 ]]; then
  echo "This will REPLACE the data in:"
  echo "  DB_CONNECTION=$DB_CONNECTION"
  echo "  DB_DATABASE=$DB_DATABASE"
  read -r -p "Continue? [y/N] " answer
  case "$answer" in
    y|Y|yes|YES) ;;
    *) echo "aborted." >&2; exit 1 ;;
  esac
fi

STAMP=$(date +%Y%m%d-%H%M%S)
PRE_DIR="${CLINIC_BACKUP_DIR:-$HOME/clinic-backups}"
mkdir -p "$PRE_DIR"

if [[ "$EXPECTED" == mysql ]]; then
  DB_HOST=$(get_env DB_HOST 127.0.0.1)
  DB_PORT=$(get_env DB_PORT 3306)
  DB_USERNAME=$(get_env DB_USERNAME root)
  DB_PASSWORD=$(get_env DB_PASSWORD "")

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

  PRE="$PRE_DIR/pre-restore-mysql-$STAMP.sql"
  mysqldump --defaults-extra-file="$CNF" \
    --single-transaction --routines --triggers --events \
    "$DB_DATABASE" > "$PRE" 2>/dev/null || true
  echo "pre-restore copy: $PRE"

  mysql --defaults-extra-file="$CNF" "$DB_DATABASE" < "$FILE"
  echo "restored $FILE into $DB_DATABASE"

else
  if [[ "$DB_DATABASE" != /* ]]; then
    DB_DATABASE="$REPO_ROOT/$DB_DATABASE"
  fi
  PRE="$PRE_DIR/pre-restore-sqlite-$STAMP.sqlite"
  if [[ -f "$DB_DATABASE" ]]; then
    cp -p "$DB_DATABASE" "$PRE"
    echo "pre-restore copy: $PRE"
  fi
  mkdir -p "$(dirname "$DB_DATABASE")"
  sqlite3 "$DB_DATABASE" ".restore '$FILE'"
  echo "restored $FILE into $DB_DATABASE"
fi

echo
echo "Done. Restart 'php artisan serve' if it is running."