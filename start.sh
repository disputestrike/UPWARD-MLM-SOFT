#!/bin/sh
# Railway/production entrypoint.
# 1) Forcefully guarantee EXACTLY ONE Apache MPM (prefork — required by mod_php).
#    php:7.4-apache ships prefork-only, but to be bulletproof we remove any event/worker
#    that may have crept in, every boot, before Apache starts. This prevents the fatal
#    "AH00534: More than one MPM loaded" that aborts startup.
# 2) Bind Apache to Railway's injected $PORT, then run.
set -e
: "${PORT:=8080}"
: "${UPLOAD_DIR:=/var/www/data/product-images}"

# Keep legacy catalog photography available while preserving every image uploaded
# through the modern product editor on the persistent Railway media volume.
mkdir -p "${UPLOAD_DIR}"
if [ -d /opt/upward/product-images ]; then
  cp -a -n /opt/upward/product-images/. "${UPLOAD_DIR}/"
fi
chown -R www-data:www-data "${UPLOAD_DIR}"

echo "[start] Forcing single MPM (prefork)..."
rm -f /etc/apache2/mods-enabled/mpm_event.load  /etc/apache2/mods-enabled/mpm_event.conf  2>/dev/null || true
rm -f /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf 2>/dev/null || true
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod  mpm_prefork          >/dev/null 2>&1 || true

echo "[start] Binding Apache to PORT=${PORT}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Surface any remaining config problem in the deploy logs (then start).
apache2ctl -t 2>&1 | grep -vi "fully qualified domain" || true
exec apache2-foreground
