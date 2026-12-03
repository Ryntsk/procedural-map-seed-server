FROM php:8.4-apache

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public


RUN a2enmod rewrite \
 && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf


RUN apt-get update \
 && apt-get install -y --no-install-recommends curl git unzip \
 && rm -rf /var/lib/apt/lists/* \
 && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www/html


COPY composer.json composer.lock ./
RUN set -e; \
    for i in 1 2 3; do \
      if composer install --no-interaction --prefer-dist --no-scripts --no-progress; then break; fi; \
      if [ "$i" = 3 ]; then echo "composer install не удался после 3 попыток"; exit 1; fi; \
      echo "composer install: попытка $i не удалась, повтор через 15 с"; sleep 15; \
    done

COPY . .
RUN composer dump-autoload --optimize --no-scripts \
 && mkdir -p /var/www/data \
 && chown -R www-data:www-data storage bootstrap/cache /var/www/data

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]