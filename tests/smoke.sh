#!/bin/sh
# Smoke test — run against a live instance: BASE=http://localhost:8080 sh tests/smoke.sh
# Exit 0 = every check passed. Read-only; safe against production.
BASE="${BASE:-http://localhost:8080}"
FAIL=0
want() { # want <expected_code> <path>
  code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE$2")
  if [ "$code" = "$1" ]; then echo "PASS $2 -> $code"; else echo "FAIL $2 -> $code (want $1)"; FAIL=$((FAIL+1)); fi
}
grepbody() { # grepbody <path> <needle> <label>
  if curl -s "$BASE$1" | grep -q "$2"; then echo "PASS $3"; else echo "FAIL $3"; FAIL=$((FAIL+1)); fi
}

# public pages
want 200 /m/index.php
want 200 /m/shop.php
want 200 /m/cart.php
want 200 /m/register.php
want 200 /m/quiz.php
want 200 /m/refer.php
want 200 /m/sitemap.php
want 200 /m/legal.php?doc=privacy
want "${HEALTH_CODE:-503}" /health.php
# gated pages redirect (not error)
want 302 /m/account.php
want 302 /m/payout.php
want 302 /m/subscription.php
want 302 /m/admin/dashboard.php
# web bootstrap endpoints were removed
want 404 /m/seed-products.php
want 404 /m/setup-db.php
# content truth
grepbody /m/index.php "Customer favorites" "homepage core content renders"
grepbody /m/sitemap.php "<urlset" "sitemap is valid XML root"
grepbody /health.php "\"checks\"" "healthcheck reports readiness checks"

echo "----"
if [ $FAIL -eq 0 ]; then echo "SMOKE: ALL PASS"; exit 0; else echo "SMOKE: $FAIL FAILURE(S)"; exit 1; fi
