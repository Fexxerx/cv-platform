# =========================================================
#  Etapa 1: dependencias PHP con Composer
#  (no se requiere PHP ni Composer instalados en el equipo)
# =========================================================
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# =========================================================
#  Etapa 2: imagen final — PHP 8.4 + Apache
# =========================================================
FROM php:8.4-apache

# Extensiones necesarias: pdo_mysql (MySQL) y gd/zip opcionales para imágenes.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev default-mysql-client \
 && docker-php-ext-install pdo_mysql zip \
 && rm -rf /var/lib/apt/lists/*

# Apache: DocumentRoot en /public, mod_rewrite y .htaccess activos
# (el .htaccess de Laravel reenvía la cabecera Authorization: Bearer).
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\nDirectoryIndex index.html index.php\n' \
      > /etc/apache2/conf-available/laravel.conf \
 && a2enconf laravel && a2enmod rewrite headers

# Límites de subida para la fotografía de perfil.
RUN printf 'upload_max_filesize=4M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html

RUN php artisan package:discover --ansi \
 && mkdir -p storage/app/public/fotos storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
 && ln -sfn /var/www/html/storage/app/public public/storage \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
