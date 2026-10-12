# Production image for Railway. Unlike local dev (docker/Dockerfile + a volume mount),
# production has NO volume — so the application code is COPIED into the image here.
FROM php:8.5-apache

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql gd zip mbstring bcmath exif; \
    a2enmod rewrite headers; \
    a2dismod mpm_event mpm_worker 2>/dev/null || true; \
    rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; \
    a2enmod mpm_prefork; \
    rm -rf /var/lib/apt/lists/*

# .htaccess overrides + mod_rewrite; no server version in headers or default error pages
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-upward.conf \
 && a2enconf zz-upward

# Start from production PHP settings without host-specific cPanel paths.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Runtime config — production-safe (errors off, php signature hidden)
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

# Ship only the modern storefront and its health endpoint. The compromised legacy
# application, historical gateways, exports, and admin upload tree are not part of
# the production runtime.
WORKDIR /var/www/html
COPY m ./m
COPY index.php launch.css favicon.svg unsubscribe.php ./
COPY health.php ./
COPY .htaccess ./
COPY robots.txt ./
COPY bin /opt/upward/bin
COPY tools /opt/upward/tools
COPY database /opt/upward/database
COPY cmsadmin/product_images /opt/upward/product-images
RUN chown -R root:root /var/www/html \
 && chmod -R a-w /var/www/html \
 && chown -R root:root /opt/upward \
 && chmod -R a-w /opt/upward \
 && mkdir -p /var/www/data/product-images /var/www/data/manual-payments \
 && chown -R www-data:www-data /var/www/data
ENV UPLOAD_DIR=/var/www/data/product-images
ENV MANUAL_PAYMENT_UPLOAD_DIR=/var/www/data/manual-payments

# Robust runtime port binding: rebind Apache to Railway's injected $PORT, then run.
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
 && chmod +x /usr/local/bin/start.sh
EXPOSE 8080
CMD ["/usr/local/bin/start.sh"]
