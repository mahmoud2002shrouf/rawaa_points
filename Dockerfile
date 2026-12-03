# No Node stage: Filament ships prebuilt assets (published by Composer below)
# and nothing in the application is built with Vite.
FROM serversideup/php:8.3-fpm-nginx

USER root
RUN install-php-extensions bcmath intl
COPY --chmod=755 docker/entrypoint.d/60-rawaa.sh /etc/entrypoint.d/60-rawaa.sh
USER www-data

ENV PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up

WORKDIR /var/www/html

# Dependencies first, so source changes do not reinstall them.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize --no-interaction
