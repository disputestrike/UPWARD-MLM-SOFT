#!/usr/bin/env bash
set -euo pipefail

php tests/lint_test.php
php tests/unit_test.php
php tests/payment_integrity_test.php
php tests/admin_access_test.php
php tests/operations_ui_test.php
php tests/launch_test.php
php tests/brand_v2_test.php
php tests/original_compensation_weekly_simulation.php
php tests/plan_crosscheck_test.php
php tests/include_once_test.php
php tests/legacy_mapping_test.php
php tests/share_test.php
php tests/product_description_test.php
php tests/product_copy_test.php
php tests/security_invariants.php
php tests/session_password_test.php
php tests/payout_file_test.php
php tests/label_claims_test.php
php tests/image_layout_test.php
php tests/image_ladders_test.php
php tests/back_in_stock_test.php
php tests/research_test.php
php tests/undiminished_posts_test.php
php tests/mobile_product_test.php
php tests/mobile_shop_flow_test.php
php tests/email_copy_test.php
php tests/email_campaign_drafts_test.php
php tests/plan_engine_test.php
php -d memory_limit=1G tests/plan_engine_golden_test.php
php tests/plan_pay_test.php

if git grep -I -n \
  -e 'root@max05' \
  -e 'upward-admin-2026' \
  -e 'upward-load-2026' \
  -e 'upward-default-secret-change-me' \
  -- . ':!tests/security_invariants.php' ':!tests/ci_static.sh'; then
  echo 'A known compromised/default credential was found.'
  exit 1
fi

unexpected="$(git ls-files '*.sql' | grep -v '^docker/initdb/00-init.sql$' || true)"
if [ -n "${unexpected}" ]; then
  echo 'Unexpected tracked SQL files:'
  echo "${unexpected}"
  exit 1
fi
