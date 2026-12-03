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

# Every folder the application writes files to. A Railway volume mounted at /var/www/data arrives
# empty and owned by root, and it hides the folders the image created there, so each folder is
# created on every boot and handed to the web user (www-data). Names and defaults match the code:
#   UPLOAD_DIR                 product photos and banners            m/inc/lib.php, m/inc/content.php
#   MANUAL_PAYMENT_UPLOAD_DIR  bank-transfer payment proofs          m/inc/operations_control.php
#   SUPPORT_UPLOAD_DIR         support attachments and ID documents  m/inc/support.php
#   LAB_REPORT_DIR             lab reports                           m/inc/trust.php
# The last three default to folders beside UPLOAD_DIR. tests/image_layout_test.php fails when the
# application gains a data folder that is not prepared here.
DATA_ROOT="$(dirname "${UPLOAD_DIR}")"
prepare_data_dir() {   # $1 = folder, $2 = mode of the folder itself
  case "$1" in
    ''|/|/opt/upward|/opt/upward/*|/var/www/html|/var/www/html/*)
      echo "[start] WARNING: '$1' is not a data folder; left alone"
      return 0 ;;
  esac
  if mkdir -p "$1" && chown -R www-data:www-data "$1" && chmod -R u+rwX "$1" && chmod "$2" "$1" \
     && runuser -u www-data -- test -w "$1"; then
    echo "[start] Data folder ready: $1"
  else
    echo "[start] WARNING: www-data cannot write to $1; uploads to it will fail"
  fi
}

# Keep legacy catalog photography available while preserving every image uploaded
# through the modern product editor on the persistent Railway media volume.
# cp -a also copies the read-only mode and root owner of /opt/upward/product-images onto the
# upload folder and the photos; prepare_data_dir puts that right, so admins can upload.
mkdir -p "${UPLOAD_DIR}" || true
if [ -d /opt/upward/product-images ] && [ -d "${UPLOAD_DIR}" ]; then
  cp -a -n /opt/upward/product-images/. "${UPLOAD_DIR}/" || echo "[start] WARNING: could not copy the catalog photos into ${UPLOAD_DIR}"
fi
prepare_data_dir "${UPLOAD_DIR}" 0755
prepare_data_dir "${MANUAL_PAYMENT_UPLOAD_DIR:-${DATA_ROOT}/manual-payments}" 0700
prepare_data_dir "${SUPPORT_UPLOAD_DIR:-${DATA_ROOT}/support-files}" 0700
prepare_data_dir "${LAB_REPORT_DIR:-${DATA_ROOT}/lab-reports}" 0755

# Database schema, on every start, before Apache serves a page. railway.json names these two scripts as the
# pre-deploy step, but Railway no longer reads railway.json for a service created after 2026-08-28 ("Config as Code is
# deprecated"; set the pre-deploy command and health check in the service's own settings instead). On 2026-12-03 every
# deploy therefore reached production without them: the site ran on a connected, empty database and the scheduler
# failed every 15 minutes. Running them here as well is safe: bin/migrate.php applies only what is new,
# under a database lock, and refuses a production database without the old export unless FRESH_DB=1;
# bin/launch-prepare.php publishes each product once. A failure is reported and the site still starts:
# /health.php then answers 503 with "schema":false, which stops a deploy wherever the health check is on.
# MIGRATE_ON_BOOT=0 turns this off.
if [ "${MIGRATE_ON_BOOT:-1}" = "1" ]; then
  echo "[start] Database migrations (bin/migrate.php)"
  migrate_rc=0
  php /opt/upward/bin/migrate.php || migrate_rc=$?
  if [ "${migrate_rc}" = "0" ]; then
    php /opt/upward/bin/launch-prepare.php || echo "[start] WARNING: bin/launch-prepare.php failed; products are not published"
  else
    echo "[start] WARNING: migrations did not run (exit ${migrate_rc}); the site starts on the old schema and /health.php reports schema:false"
  fi
fi

echo "[start] Forcing single MPM (prefork)..."
rm -f /etc/apache2/mods-enabled/mpm_event.load  /etc/apache2/mods-enabled/mpm_event.conf  2>/dev/null || true
rm -f /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf 2>/dev/null || true
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod  mpm_prefork          >/dev/null 2>&1 || true

echo "[start] Binding Apache to PORT=${PORT}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Scheduled jobs (weekly commission close, maturity, activity reminders, bank-transfer expiry,
# support, Smartship renewals, email queue) run from m/cron.php every CRON_INTERVAL_SECONDS
# (default 900). m/cron.php takes a database lock, so this loop, a Railway cron service and
# extra replicas can never run it twice at once. Set CRON_IN_CONTAINER=0 to turn the loop off.
if [ "${CRON_IN_CONTAINER:-1}" = "1" ]; then
  echo "[start] Starting in-container scheduler (every ${CRON_INTERVAL_SECONDS:-900}s)"
  (
    sleep 60
    while true; do
      su -s /bin/sh www-data -c "/usr/local/bin/php /var/www/html/m/cron.php" >> /proc/1/fd/1 2>&1 || echo "[cron] run failed" >> /proc/1/fd/1
      sleep "${CRON_INTERVAL_SECONDS:-900}"
    done
  ) &
fi

# Surface any remaining config problem in the deploy logs (then start).
apache2ctl -t 2>&1 | grep -vi "fully qualified domain" || true
exec apache2-foreground
