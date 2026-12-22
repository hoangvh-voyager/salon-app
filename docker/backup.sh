#!/bin/sh
# Daily database backup for the Docker setup. Run from the repo root:
#   sh docker/backup.sh
# Writes backups/salon-YYYY-MM-DD.sql.gz and keeps 14 days.
set -eu

cd "$(dirname "$0")/.."
mkdir -p backups
file="backups/salon-$(date +%F).sql.gz"

# The password stays inside the mysql container's own environment.
docker compose -f docker/compose.yaml exec -T mysql sh -c \
    'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --no-tablespaces "$MYSQL_DATABASE"' \
    | gzip > "$file"

find backups -name 'salon-*.sql.gz' -mtime +14 -delete
echo "Saved $file"
