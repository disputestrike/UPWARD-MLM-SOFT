FROM php:7.4-apache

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

# Legacy-friendly PHP runtime: large media uploads, quiet deprecation noise from PHP 7.4
RUN { \
      echo 'upload_max_filesize=200M'; \
      echo 'post_max_size=210M'; \
      echo 'memory_limit=512M'; \
      echo 'max_execution_time=300'; \
      echo 'display_errors=On'; \
      echo 'error_reporting=E_ALL & ~E_NOTICE & ~E_DEPRECATED'; \
    } > /usr/local/etc/php/conf.d/zz-upward.ini
