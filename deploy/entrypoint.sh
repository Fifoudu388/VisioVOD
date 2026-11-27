#!/bin/sh
# Le volume data/ doit rester inscriptible par Apache (www-data) et le worker.
mkdir -p /var/www/html/data/uploads /var/www/html/data/staging \
         /var/www/html/data/storage /var/www/html/data/work
chown -R www-data:www-data /var/www/html/data 2>/dev/null || true
exec docker-php-entrypoint "$@"
