#!/usr/bin/env bash
# Dump do MySQL em ./backups (guarda 7 dias). Se existir backup.url (URL pré-autenticada
# de escrita do OCI Object Storage, terminada em /o/), envia uma cópia para fora.
set -euo pipefail
umask 077
cd "$(dirname "$0")"
mkdir -p backups
file="backups/smart-planning-$(date +%F).sql.gz"
docker compose exec -T mysql sh -c 'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' | gzip > "$file.tmp"
mv "$file.tmp" "$file"
if [ -f backup.url ]; then curl -fsS -T "$file" "$(cat backup.url)$(basename "$file")"; fi
find backups -name '*.sql.gz' -mtime +7 -delete
