# Makan Mana? - container for cloud hosting (Render free web service).
# PHP 8.4 + Apache. pdo_pgsql/pgsql are added; mbstring, fileinfo and openssl
# are already built into the official image.
# Database credentials come from the host's environment variables (see
# render.yaml / deploy/README.md) - nothing secret is baked into the image.
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql pgsql \
 && apt-get purge -y --auto-remove libpq-dev \
 && apt-get install -y --no-install-recommends libpq5 \
 && rm -rf /var/lib/apt/lists/* \
 && php -m | grep -qx pdo_pgsql

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && { echo 'date.timezone = Asia/Kuala_Lumpur'; \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 12M'; \
      echo 'expose_php = Off'; } > "$PHP_INI_DIR/conf.d/makanmana.ini"

# Apache listens on $PORT (Render sets it; 10000 is Render's default).
ENV PORT=10000
COPY deploy/apache-makanmana.conf /etc/apache2/conf-available/makanmana.conf
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && a2enmod setenvif headers \
 && a2enconf makanmana

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 10000
