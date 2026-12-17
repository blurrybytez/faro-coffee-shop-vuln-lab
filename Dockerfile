FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libonig-dev \
    && docker-php-ext-install pdo_mysql zip mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/faro.ini
COPY docker/entrypoint.sh /usr/local/bin/faro-entrypoint
RUN chmod +x /usr/local/bin/faro-entrypoint

COPY app/ /var/www/html/
RUN mkdir -p /var/www/html/public/uploads/imports /var/www/html/public/uploads/products /var/www/html/storage/imports \
    && chown -R www-data:www-data /var/www/html/public/uploads /var/www/html/storage

WORKDIR /var/www/html
EXPOSE 80
ENTRYPOINT ["faro-entrypoint"]
