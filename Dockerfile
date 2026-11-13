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
#
# ONE tree, in the repository's own layout, lives at /opt/upward: m, bin, tools and database sit
# side by side there exactly as they do in the repo, because the code finds its neighbours by
# relative path (migrations load ../../m/inc, m/inc reads ../../database/seed and loads
# ../../bin/geoip-lib.php, bin and tools load ../m/inc). The web root holds the entry files and
# one symlink, /var/www/html/m -> /opt/upward/m. PHP resolves __DIR__ through the link, so the
# same relative paths work from a web request, while bin, tools and database stay outside the
# web root. Do not copy m into /var/www/html again: that split is what broke the first deploy
# (go-live audit 2026-11-11). tests/image_layout_test.php guards the layout and
# tests/ci_integration.sh proves it inside the built image.
WORKDIR /opt/upward
COPY m ./m
COPY bin /opt/upward/bin
COPY tools /opt/upward/tools
COPY database /opt/upward/database
COPY cmsadmin/product_images /opt/upward/product-images
WORKDIR /var/www/html
COPY index.php launch.css favicon.svg unsubscribe.php ./
COPY health.php ./
COPY .htaccess ./
COPY robots.txt ./
RUN ln -s /opt/upward/m /var/www/html/m \
 && chown -R root:root /opt/upward \
 && chmod -R a-w /opt/upward \
 && chown -hR root:root /var/www/html \
 && chmod -R a-w /var/www/html \
 && mkdir -p /var/www/data/product-images /var/www/data/manual-payments /var/www/data/support-files /var/www/data/lab-reports \
 && chown -R www-data:www-data /var/www/data \
 && chmod 0700 /var/www/data/manual-payments /var/www/data/support-files
ENV UPLOAD_DIR=/var/www/data/product-images
ENV MANUAL_PAYMENT_UPLOAD_DIR=/var/www/data/manual-payments

# The build stops here if the layout ever drifts: label data, Learn articles and the country
# list loader must load through the web path, and a migration must find the application.
RUN php -r 'require "/var/www/html/m/inc/lib.php"; require_once "/var/www/html/m/inc/facts.php"; require_once "/var/www/html/m/inc/learn.php"; require_once "/var/www/html/m/inc/geoip.php"; \
      $bad = []; \
      if (!facts_all() || !ingredients_all()) $bad[] = "label data (database/seed) did not load"; \
      if (!learn_articles()) $bad[] = "Learn articles (database/seed/learn) did not load"; \
      if (!function_exists("geoip_import_file")) $bad[] = "bin/geoip-lib.php did not load"; \
      if (!is_file("/opt/upward/database/migrations/../../m/inc/content.php")) $bad[] = "migrations cannot reach m/inc"; \
      if ($bad) { fwrite(STDERR, "Image layout is broken: ".implode("; ", $bad)."\n"); exit(1); } \
      echo "image layout ok\n";'

# Robust runtime port binding: rebind Apache to Railway's injected $PORT, then run.
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
 && chmod +x /usr/local/bin/start.sh
EXPOSE 8080
CMD ["/usr/local/bin/start.sh"]
