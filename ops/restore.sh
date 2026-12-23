#!/bin/sh
# Usage: ops/restore.sh [backup file] [target database]
# Without arguments the newest backup goes into a separate database, to check it.
# Name the app's own database to really restore it: its tables are replaced.
# MYSQL_CONTAINER picks another container than the app's own.
set -eu
cd "$(dirname "$0")/.."

file="${1:-$(ls backups/names-*.sql | tail -n 1)}"
target="${2:-restore_check}"

case "$target" in
  *[!A-Za-z0-9_]*) echo "Not a database name: $target" >&2; exit 1 ;;
esac
[ -s "$file" ] || { echo "No such backup, or it is empty: $file" >&2; exit 1; }

docker exec --interactive --env TARGET="$target" "${MYSQL_CONTAINER:-gender_names_mysql}" sh -c '
  export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
  mysql --user=root --execute="CREATE DATABASE IF NOT EXISTS $TARGET"
  exec mysql --user=root "$TARGET"' <"$file"

echo "Restored $file into the database $target"
