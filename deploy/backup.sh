#!/usr/bin/env bash
# Dump do MySQL direto para o S3. Uso: backup.sh NOME_DO_BUCKET
set -euo pipefail
cd "$(dirname "$0")"
docker compose exec -T mysql sh -c 'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
  | gzip \
  | aws s3 cp - "s3://${1:?informe o bucket}/smart-planning-$(date +%F).sql.gz"
