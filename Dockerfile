FROM php:8.3-apache

RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf


RUN apt-get update \
 && apt-get install -y --no-install-recommends curl git unzip \
 && rm -rf /var/lib/apt/lists/*


RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www/html

COPY . .


RUN if [ ! -d vendor/laravel/framework ]; then \
      for i in 1 2 3; do \
        composer install --no-interaction --prefer-dist --no-scripts --no-progress && break; \
        echo "composer install: попытка $i не удалась, повтор"; sleep 15; \
      done; \
    fi \
 && test -d vendor/laravel/framework \
 && composer dump-autoload --optimize --no-scripts \
 && mkdir -p /var/www/data \
 && chown -R www-data:www-data storage bootstrap/cache /var/www/data

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]