# VisioVOD — image unique pour le site (Apache + PHP) et le worker (CLI).
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends ffmpeg libsqlite3-dev \
 && docker-php-ext-install pdo_sqlite \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

COPY deploy/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/visiovod.ini
COPY . /var/www/html/
COPY deploy/entrypoint.sh /usr/local/bin/visiovod-entrypoint
RUN chmod +x /usr/local/bin/visiovod-entrypoint \
 && mkdir -p /var/www/html/data \
 && chown -R www-data:www-data /var/www/html/data

ENTRYPOINT ["visiovod-entrypoint"]
CMD ["apache2-foreground"]
