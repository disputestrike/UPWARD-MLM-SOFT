#!/bin/sh
# Railway/production entrypoint: bind Apache to the injected $PORT, then run it.
# Railway sets $PORT and routes public traffic to it; if the app listens on the
# wrong port the platform reports "Application failed to respond".
set -e
: "${PORT:=8080}"
echo "[start] Binding Apache to PORT=${PORT}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
