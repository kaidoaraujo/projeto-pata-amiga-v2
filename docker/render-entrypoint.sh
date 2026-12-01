#!/bin/sh
set -eu

PORT="${PORT:-10000}"
DATA_DIR="${PATA_AMIGA_DATA_DIR:-/var/data}"
export PATA_AMIGA_DB_PATH="${PATA_AMIGA_DB_PATH:-$DATA_DIR/database/bdPataAmiga.db}"
export PATA_AMIGA_UPLOAD_DIR="${PATA_AMIGA_UPLOAD_DIR:-$DATA_DIR/uploads/pets}"
SEED_DB_PATH="${PATA_AMIGA_SEED_DB_PATH:-/var/www/html/database/bdPataAmiga.db}"

mkdir -p "$(dirname "$PATA_AMIGA_DB_PATH")" "$PATA_AMIGA_UPLOAD_DIR"
if [ ! -f "$PATA_AMIGA_DB_PATH" ] && [ -f "$SEED_DB_PATH" ]; then
    cp "$SEED_DB_PATH" "$PATA_AMIGA_DB_PATH"
fi
chown -R www-data:www-data "$DATA_DIR"

# O Apache precisa escutar na porta atribuída pelo Render.
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
