FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint
COPY docker/php.ini /usr/local/etc/php/conf.d/render.ini
RUN chmod +x /usr/local/bin/render-entrypoint \
    && chown -R www-data:www-data /var/www/html

ENV PATA_AMIGA_DB_PATH=/var/data/database/bdPataAmiga.db \
    PATA_AMIGA_UPLOAD_DIR=/var/data/uploads/pets

EXPOSE 10000
ENTRYPOINT ["render-entrypoint"]
