#!/bin/sh
# Saves the app's database to backups/ (not in git). Only reads from the database.
# MYSQL_CONTAINER picks another container than the app's own.
set -eu
cd "$(dirname "$0")/.."

mkdir -p backups
file="backups/names-$(date +%Y%m%d-%H%M%S).sql"

# Under a temporary name first, so a failed run never looks like a backup
docker exec "${MYSQL_CONTAINER:-gender_names_mysql}" sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --user="$MYSQL_USER" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' \
  >"$file.part"
mv "$file.part" "$file"

echo "$file"
