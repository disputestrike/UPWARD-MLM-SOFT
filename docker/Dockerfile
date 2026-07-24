FROM php:8.4-apache

# --- PHP extensions the app needs (mysqli for the DB layer, gd for image uploads, etc.) ---
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql gd zip mbstring bcmath exif; \
    a2enmod rewrite headers; \
    rm -rf /var/lib/apt/lists/*

# The app's .htaccess files (incl. the MAXTRA security rules) rely on overrides + mod_rewrite
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Provide a production PHP configuration without host-specific cPanel paths.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Local runtime mirrors production security limits.
RUN { \
      echo 'upload_max_filesize=10M'; \
      echo 'post_max_size=12M'; \
      echo 'memory_limit=256M'; \
      echo 'max_execution_time=60'; \
      echo 'session.save_path=/tmp'; \
      echo 'session.use_strict_mode=1'; \
      echo 'session.use_only_cookies=1'; \
      echo 'display_errors=Off'; \
      echo 'log_errors=On'; \
      echo 'expose_php=Off'; \
      echo 'allow_url_include=Off'; \
      echo 'error_reporting=E_ALL'; \
    } > /usr/local/etc/php/conf.d/zz-upward.ini
