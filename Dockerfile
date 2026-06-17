# Production image for Railway. Unlike local dev (docker/Dockerfile + a volume mount),
# production has NO volume — so the application code is COPIED into the image here.
FROM php:7.4-apache

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql gd zip mbstring bcmath exif; \
    a2enmod rewrite headers; \
    rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf \
          /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf; \
    a2enmod mpm_prefork; \
    rm -rf /var/lib/apt/lists/*

# .htaccess overrides + mod_rewrite
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Real php.ini (the app's doc-root php.ini hard-codes a cPanel session path that breaks logins)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && mkdir -p /var/cpanel/php/sessions/ea-php74 && chmod 1777 /var/cpanel/php/sessions/ea-php74

# Runtime config — production-safe (errors off, php signature hidden)
RUN { \
      echo 'upload_max_filesize=200M'; \
      echo 'post_max_size=210M'; \
      echo 'memory_limit=512M'; \
      echo 'max_execution_time=300'; \
      echo 'session.save_path=/tmp'; \
      echo 'display_errors=Off'; \
      echo 'expose_php=Off'; \
      echo 'error_reporting=E_ALL & ~E_NOTICE & ~E_DEPRECATED'; \
    } > /usr/local/etc/php/conf.d/zz-upward.ini

# Bake the application in (see .dockerignore for what is excluded)
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html

# Robust runtime port binding: rebind Apache to Railway's injected $PORT, then run.
COPY start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh
EXPOSE 8080
CMD ["start.sh"]
