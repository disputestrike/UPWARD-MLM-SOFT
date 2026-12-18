#!/usr/bin/env bash
# The one test that runs the PRODUCTION IMAGE itself.
#
# Every other test (tests/ci_static.sh, tests/dev_test.sh, the local preview) runs the code from a
# mounted working tree, where m, bin, tools and database always sit side by side. Only this script
# can see a fault in how the Dockerfile lays the image out; the go-live audit of 2026-11-11 found
# three (the pre-deploy migration could not load m/inc, the Supplement Facts and Learn articles
# vanished, the visitor-country job failed every run) that every other test had passed.
#
#   docker build --tag upward-containment:test .
#   bash tests/ci_integration.sh                    # image checks, then every integration test
#   CI_IMAGE_ONLY=1 bash tests/ci_integration.sh    # image checks only (a few minutes)
#
# Run it before every deploy, with or without GitHub Actions. It starts its own MySQL and web
# containers (names start with CI_PREFIX, default upward-ci) and removes them when it ends.
set -euo pipefail

prefix="${CI_PREFIX:-upward-ci}"
network="${prefix}"
database="${prefix}-mysql"
web="${prefix}-web"
image="${CI_IMAGE:-upward-containment:test}"
web_port="${CI_WEB_PORT:-18080}"
workspace="${CI_WORKSPACE:-$(pwd -W 2>/dev/null || pwd)}"
web_db='upward_ci_web'
public_url='https://upward.example.test'
base="http://127.0.0.1:${web_port}"
out="$(mktemp -d)"
# The plan weeks test writes every business it works out to here (build step 6); the recount reads them after the tests.
plan_exports="${out}/plan-exports"
mkdir -p "${plan_exports}" && chmod 777 "${plan_exports}"
plan_exports_host="$(cygpath -w "${plan_exports}" 2>/dev/null || printf '%s' "${plan_exports}")"
app_extra=()

# Git Bash on Windows rewrites arguments that look like Unix paths; container paths must arrive as written.
docker() { MSYS_NO_PATHCONV=1 command docker "$@"; }

failures=0
pass() { echo "PASS - $1"; }
fail() { echo "FAIL - $1"; failures=$((failures + 1)); }
check() { local name="$1"; shift; if "$@" >/dev/null 2>&1; then pass "${name}"; else fail "${name}"; fi; }

cleanup() {
  docker rm -f "${web}" "${database}" >/dev/null 2>&1 || true
  docker network rm "${network}" >/dev/null 2>&1 || true
}
trap 'cleanup; rm -rf "${out}"' EXIT
cleanup

docker network create "${network}"
docker run -d --name "${database}" --network "${network}" \
  -e MYSQL_ROOT_PASSWORD=upward-ci-only \
  -e MYSQL_DATABASE=upward_ci \
  mysql:9.4

for n in $(seq 1 40); do
  if docker exec "${database}" mysqladmin ping -h 127.0.0.1 -uroot -pupward-ci-only --silent; then break; fi
  sleep 2
done
docker exec "${database}" mysqladmin ping -h 127.0.0.1 -uroot -pupward-ci-only --silent

run_app() {
  docker run --rm --network "${network}" \
    -e APP_ENV=test \
    -e APP_URL=http://upward.test \
    -e APP_SECRET=integration-ci-secret-at-least-32-characters \
    -e DB_HOST="${database}" \
    -e DB_USER=root \
    -e DB_PASS=upward-ci-only \
    -e DB_NAME=upward_ci \
    -v "${workspace}:/workspace:ro" \
    ${app_extra[@]+"${app_extra[@]}"} \
    "${image}" "$@"
}

echo "== image: $(run_app php -r 'echo "PHP ", PHP_VERSION;')"

# The pre-deploy command exactly as railway.json hands it to Railway. Both databases below run this, not a copy of it.
predeploy="$(run_app php -r 'echo json_decode((string)file_get_contents("/workspace/railway.json"), true)["deploy"]["preDeployCommand"] ?? "";')"
echo "== pre-deploy command (railway.json): ${predeploy}"
if printf '%s\n' "${predeploy}" | grep -q 'bin/migrate\.php'; then pass 'railway.json runs the migrations before each deploy'; else fail 'railway.json runs the migrations before each deploy'; fi

echo '== an empty database'
if run_app sh -c "${predeploy}"; then pass 'the pre-deploy command exits 0 on an empty database'; else fail 'the pre-deploy command exits 0 on an empty database'; fi
if second="$(run_app sh -c "${predeploy}" 2>&1)" && printf '%s\n' "${second}" | grep -q '^SKIP ' && ! printf '%s\n' "${second}" | grep -q '^APPLY '; then pass 'a second run exits 0 and only skips'; else fail 'a second run exits 0 and only skips'; fi

echo '== the image layout (deploy-ops #1, #2)'
# The label data and Learn articles are read from database/seed by a path relative to m/inc. When the
# folder is not there the code quietly uses an empty list, so only a count can show the fault.
seeds="$(run_app php -r 'require "/var/www/html/m/inc/lib.php"; require_once "/var/www/html/m/inc/facts.php"; require_once "/var/www/html/m/inc/learn.php"; echo "facts=", count(facts_all()), " ingredients=", count(ingredients_all()), " learn=", count(learn_articles());' 2>&1 || true)"
if printf '%s\n' "${seeds}" | grep -Eq '^facts=[1-9][0-9]* ingredients=[1-9][0-9]* learn=[1-9][0-9]*$'; then pass "the label data and Learn articles load in the image (${seeds})"; else fail "the label data and Learn articles load in the image (${seeds})"; fi
check 'm/inc/geoip.php loads in the image (it needs bin/geoip-lib.php)' \
  run_app php -r 'require "/var/www/html/m/inc/geoip.php"; exit(function_exists("geoip_import_file") ? 0 : 1);'

echo '== the pre-deploy step as Railway runs it, on a database that holds the old catalogue (deploy-ops #0)'
# Production always migrates a database that already holds the old export, and that is the route on
# which migration 033 loads m/inc/lib.php. Two rows in the old table's real shape stand in for it.
# (In production mode bin/migrate.php refuses a database without the old catalogue unless FRESH_DB=1.)
docker exec "${database}" mysql -uroot -pupward-ci-only -e "CREATE DATABASE ${web_db} CHARACTER SET utf8mb4"
docker exec -i "${database}" mysql -uroot -pupward-ci-only "${web_db}" <<'SQL'
CREATE TABLE eshop_products (
  product_id int NOT NULL AUTO_INCREMENT PRIMARY KEY, hsn_code varchar(255) NOT NULL, product_brand varchar(255) NOT NULL,
  product_name varchar(255) NOT NULL, size_ids varchar(255) NOT NULL, size text NOT NULL, color_ids varchar(255) NOT NULL,
  qty int NOT NULL, price double NOT NULL, discount double NOT NULL, points double NOT NULL, bv double NOT NULL DEFAULT '0',
  rp double NOT NULL, dp double NOT NULL, gp double NOT NULL DEFAULT '0', weight varchar(200) NOT NULL,
  product_gst double NOT NULL DEFAULT '0', actual_image varchar(255) NOT NULL, image varchar(225) NOT NULL,
  m_image varchar(225) NOT NULL, l_image varchar(225) NOT NULL, f_image varchar(225) NOT NULL, image_2 varchar(225) NOT NULL,
  small_image2 varchar(225) NOT NULL, image_3 varchar(225) NOT NULL, small_image3 varchar(225) NOT NULL,
  image_4 varchar(225) NOT NULL, small_image4 varchar(225) NOT NULL, product_type int NOT NULL, description longtext NOT NULL,
  date date NOT NULL, add_date_time datetime NOT NULL, last_modify timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status int NOT NULL, category varchar(1100) NOT NULL, mode text NOT NULL, sub_category varchar(1100) NOT NULL,
  wholesale_price double NOT NULL, sub_sub_category varchar(1000) NOT NULL, shipping_charge varchar(100) NOT NULL,
  tax varchar(100) NOT NULL, product_code varchar(100) NOT NULL, level1 varchar(100) NOT NULL, level2 varchar(100) NOT NULL,
  level3 varchar(100) NOT NULL, level4 varchar(100) NOT NULL, level5 varchar(100) NOT NULL, sub_product varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
INSERT INTO eshop_products (product_id,hsn_code,product_brand,product_name,size_ids,size,color_ids,qty,price,discount,points,bv,rp,dp,gp,weight,product_gst,actual_image,image,m_image,l_image,f_image,image_2,small_image2,image_3,small_image3,image_4,small_image4,product_type,description,date,add_date_time,status,category,mode,sub_category,wholesale_price,sub_sub_category,shipping_charge,tax,product_code,level1,level2,level3,level4,level5,sub_product) VALUES
(3,'','Legacy','Max Detox and Cleanse  (60 Count)','3','','',158,35.78,0,0,15,0,25.19,0,'',7,'','maxdetox.jpg','','','','','','','','','',0,'<p>Legacy copy</p>',CURDATE(),NOW(),1,'','','',0,'','','','','','','','','',''),
(28,'','Legacy','CellifeIQ (60 Count)','3','','',4394,59.95,0,0,30,0,44.95,0,'',7,'','cellife.jpg','','','','','','','','','',0,'<p>Legacy copy</p>',CURDATE(),NOW(),1,'','','',0,'','','','','','','','','','');
SQL

run_predeploy() {
  docker run --rm --network "${network}" \
    -e APP_ENV=production \
    -e APP_URL="${public_url}" \
    -e APP_SECRET=ci-only-app-secret-at-least-32-characters \
    -e DB_HOST="${database}" \
    -e DB_USER=root \
    -e DB_PASS=upward-ci-only \
    -e DB_NAME="${web_db}" \
    "${image}" sh -c "${predeploy}"
}
if first="$(run_predeploy 2>&1)"; then
  pass 'the pre-deploy command from railway.json exits 0'
  printf '%s\n' "${first}" | tail -n 2 | sed 's/^/   /'
else
  fail 'the pre-deploy command from railway.json exits 0'
  printf '%s\n' "${first}" | tail -n 6 | sed 's/^/   /'
fi
if second="$(run_predeploy 2>&1)" && printf '%s\n' "${second}" | grep -q '^SKIP ' && ! printf '%s\n' "${second}" | grep -q '^APPLY '; then pass 'running it again exits 0 and only skips'; else fail 'running it again exits 0 and only skips'; fi

echo '== the web container, started the way Railway starts it'
# A Railway volume at /var/www/data arrives empty and owned by root and hides the folders the image
# created there; an empty root-owned mount stands in for it (deploy-ops #6, #7).
admin_hash="$(run_app php -r 'echo password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);')"
docker run -d --name "${web}" --network "${network}" -p "127.0.0.1:${web_port}:8080" \
  --tmpfs /var/www/data:rw,mode=0755,uid=0,gid=0 \
  -e PORT=8080 \
  -e APP_ENV=production \
  -e APP_URL="${public_url}" \
  -e APP_SECRET=ci-only-app-secret-at-least-32-characters \
  -e ADMIN_PASSWORD_HASH="${admin_hash}" \
  -e CRON_IN_CONTAINER=0 \
  -e GEOIP_SOURCE_URL=off \
  -e DB_HOST="${database}" \
  -e DB_USER=root \
  -e DB_PASS=upward-ci-only \
  -e DB_NAME="${web_db}" \
  -e CHALLENGES_ENABLED=1 \
  -e CHALLENGE_ENROLLMENT_ENABLED=1 \
  -e CHALLENGE_COMMUNITY_ENABLED=1 \
  -e CHALLENGE_PHOTOS_ENABLED=1 \
  -e CHALLENGE_PUBLIC_RESULTS_ENABLED=1 \
  -e CHALLENGE_APPROVAL_REF=OWNER-APPROVED-2026-07-28 \
  -e CHALLENGE_PRIVACY_REF=challenge-privacy-2026-07-28 \
  -e CHALLENGE_COMMUNITY_APPROVAL_REF=community-2026-07-28 \
  -e CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF=results-2026-07-28 \
  "${image}"

# fetch PATH NAME: the body goes to ${out}/NAME.html and the status code to ${out}/NAME.status
fetch() { curl --silent --output "${out}/$2.html" --write-out '%{http_code}' "${base}$1" > "${out}/$2.status" || true; }
status_of() { cat "${out}/$1.status" 2>/dev/null || true; }

for n in $(seq 1 60); do
  fetch /health.php health
  if [ "$(status_of health)" = '200' ]; then break; fi
  sleep 1
done
# railway.json makes this the deploy's health check: a deploy only goes live when it answers 200.
if [ "$(status_of health)" = '200' ] && grep -q '"ok":true' "${out}/health.html"; then pass '/health.php answers 200 in production mode'; else fail "/health.php answers 200 in production mode (got $(status_of health): $(cat "${out}/health.html" 2>/dev/null || true))"; fi
# The live service's health check is /health: Railway's settings refuse a path with a dot (2026-12-03).
fetch /health health_short
if [ "$(status_of health_short)" = '200' ] && grep -q '"schema":true' "${out}/health_short.html"; then pass '/health answers like /health.php (the path Railway checks)'; else fail "/health answers like /health.php (got $(status_of health_short))"; fi
fetch /deploy/autodeploy/autodeploy.py autodeploy_src
if [ "$(status_of autodeploy_src)" = '403' ] || [ "$(status_of autodeploy_src)" = '404' ]; then pass 'the deploy folder is not served'; else fail "the deploy folder is not served (got $(status_of autodeploy_src))"; fi

fetch / home
fetch /m/shop.php shop
fetch /m/learn.php learn
if [ "$(status_of home)" = '200' ] && grep -q '</html>' "${out}/home.html"; then pass 'the home page answers 200 and is complete'; else fail "the home page answers 200 and is complete (status $(status_of home))"; fi
for product in PressBalance GlucoseMax CardioFlow CellifeIQ UroBalance PrimeMax; do
  check "the home page shows ${product}" grep -q "${product}" "${out}/home.html"
done
if grep -Eiq 'founding list|not yet for sale|join the pilot' "${out}/home.html"; then fail 'the home page is the store, not the old pilot page'; else pass 'the home page is the store, not the old pilot page'; fi

products_listed="$(grep -oE '/m/product\.php\?id=[0-9]+' "${out}/shop.html" | sort -u | wc -l | tr -d ' ' || true)"
if [ "$(status_of shop)" = '200' ] && [ "${products_listed:-0}" -ge 6 ]; then pass "the shop lists the line (${products_listed} products)"; else fail "the shop lists the line (${products_listed:-0} products, status $(status_of shop))"; fi

product_path="$(grep -oE '/m/product\.php\?id=[0-9]+' "${out}/shop.html" | sort -u | head -n 1 || true)"
fetch "${product_path:-/m/product.php}" product
if [ -n "${product_path}" ] && [ "$(status_of product)" = '200' ] && grep -q 'Supplement Facts' "${out}/product.html" && grep -qi 'Amount Per Serving' "${out}/product.html"; then
  pass "a product page shows its Supplement Facts panel (${product_path})"
else
  fail "a product page shows its Supplement Facts panel (${product_path:-no product link on the shop page}, status $(status_of product))"
fi

article_path="$(grep -oE '/m/learn\.php\?topic=[a-z0-9-]+' "${out}/learn.html" | sort -u | head -n 1 || true)"
fetch "${article_path:-/m/learn.php?topic=none}" article
if [ -n "${article_path}" ] && [ "$(status_of article)" = '200' ]; then pass "a Learn article answers 200 (${article_path})"; else fail "a Learn article answers 200 (${article_path:-no article link on the Learn page}, status $(status_of article))"; fi

# Code and data that are not web pages: outside the web root in the image, and refused by .htaccess.
for path in /database/seed/learn.php /database/migrations/20261013_038_policy_pages.php /bin/migrate.php /bin/geoip-lib.php /tools/dev_seed.php /tools/legacy_data_checks.php /m/inc/lib.php; do
  code="$(curl --silent --output /dev/null --write-out '%{http_code}' "${base}${path}" || true)"
  if [ "${code}" = '404' ] || [ "${code}" = '403' ]; then pass "${path} is not served (${code})"; else fail "${path} is not served (${code})"; fi
done

fetch '/m/img.php?f=6554fe092810e.P' photo
if [ "$(status_of photo)" = '200' ] && [ -s "${out}/photo.html" ]; then pass 'a catalog photo copied to the upload folder at start is served'; else fail "a catalog photo copied to the upload folder at start is served (status $(status_of photo))"; fi

fetch /m/challenges.php challenges
fetch /m/challenge-preview.php challenge-preview
fetch /m/challenge-access.php challenge-access
fetch /m/challenge-results.php challenge-results
check 'the challenge list shows the 30-day program' grep -q 'Upward 30-Day Weight' "${out}/challenges.html"
check 'the challenge list shows the 14-day program' grep -q 'Upward 14-Day Meal' "${out}/challenges.html"
check 'the challenge preview shows the daily check-in' grep -q 'What did you eat' "${out}/challenge-preview.html"
check 'the Challenge Pass page offers the free pass' grep -q 'Create free Challenge Pass' "${out}/challenge-access.html"
check 'the challenge results page shows the leaderboard' grep -qi 'Results leaderboard' "${out}/challenge-results.html"

echo '== inside the running container'
for dir in product-images manual-payments support-files lab-reports; do
  check "www-data can write to /var/www/data/${dir}" \
    docker exec -u www-data "${web}" sh -c "touch /var/www/data/${dir}/.ci-probe && rm /var/www/data/${dir}/.ci-probe"
done
check 'www-data cannot change the application code' \
  docker exec -u www-data "${web}" sh -c '! touch /opt/upward/m/.ci-probe 2>/dev/null && ! touch /var/www/html/.ci-probe 2>/dev/null && ! touch /opt/upward/database/.ci-probe 2>/dev/null'

# The scheduler exactly as start.sh runs it. The visitor-country job (70-geoip.php) used to fail here on
# every run. GEOIP_SOURCE_URL=off above keeps this test from downloading anything.
cron_log="$(docker exec "${web}" su -s /bin/sh www-data -c '/usr/local/bin/php /var/www/html/m/cron.php' 2>&1 || true)"
if printf '%s\n' "${cron_log}" | grep -q '^GeoIP:' && ! printf '%s\n' "${cron_log}" | grep -Eq '^(Job .* failed|Run stopped)'; then
  pass 'the scheduler run completes and no job fails'
else
  fail 'the scheduler run completes and no job fails'
  printf '%s\n' "${cron_log}" | grep -E 'failed|stopped|Fatal|Warning' | head -n 5 | sed 's/^/   /' || true
fi
# The commands the go-live runbook runs from a shell in the container (deploy-ops #8).
check 'php /opt/upward/tools/legacy_data_checks.php runs' docker exec -u www-data "${web}" php /opt/upward/tools/legacy_data_checks.php
check 'php /opt/upward/bin/daily-reconciliation.php runs' docker exec -u www-data "${web}" php /opt/upward/bin/daily-reconciliation.php

if [ "${CI_IMAGE_ONLY:-0}" = '1' ]; then
  echo '== integration tests skipped (CI_IMAGE_ONLY=1)'
else
  echo '== every tests/*_integration_test.php, in name order, against the migrated empty database'
  for test_path in tests/*_integration_test.php; do
    app_extra=()
    if [ "${test_path}" = 'tests/plan_weeks_integration_test.php' ]; then app_extra=(-v "${plan_exports_host}:/plan-exports" -e PLAN_EXPORT_DIR=/plan-exports); fi
    if run_app php "/workspace/${test_path}"; then pass "${test_path}"; else fail "${test_path}"; fi
  done
  app_extra=()

  # Build step 6, the parallel run: a second pay engine written apart from the PHP one, from the plan text, works every
  # revision of every week the plan weeks test stored out again and compares every partner, line and carried balance to
  # the cent, and judges every order from the shop's records. The test lists each file it wrote in manifest.txt (name,
  # weeks, revisions, sha256): every listed file must be there and recounted, week for week and revision for revision.
  echo '== the independent recount of the plan weeks test (tools/plan_recount/recount.py)'
  python=''
  for candidate in python3 python; do   # a Windows store stub answers to the name but is no Python: probe it
    if command -v "${candidate}" > /dev/null 2>&1 && "${candidate}" -c 'import sys; sys.exit(sys.version_info < (3, 8))' > /dev/null 2>&1; then python="${candidate}"; break; fi
  done
  manifest="${plan_exports}/manifest.txt"
  listed=0; want_weeks=0; want_revisions=0; missing_files=''
  if [ -f "${manifest}" ]; then
    while IFS="$(printf '\t')" read -r name weeks revisions sha; do
      listed=$((listed + 1)); want_weeks=$((want_weeks + weeks)); want_revisions=$((want_revisions + revisions))
      [ -f "${plan_exports}/${name}" ] || missing_files="${missing_files} ${name}"
    done < "${manifest}"
  fi
  exports_written="$(find "${plan_exports}" -maxdepth 1 -name '*.json.gz' | wc -l | tr -d ' ')"
  if [ -z "${python}" ]; then
    fail 'the recount needs python3 on the machine running this script'
  elif [ "${listed}" -lt 66 ] || [ -n "${missing_files}" ] || [ "${exports_written}" -ne "${listed}" ] || ! grep -q '^pw-01-business\.json\.gz' "${manifest}"; then
    fail "the plan weeks test wrote every business it lists for the recount (${listed} listed, ${exports_written} files${missing_files:+, missing:${missing_files}})"
  else
    recount_files=()
    while IFS="$(printf '\t')" read -r name _rest; do recount_files+=("${plan_exports}/${name}"); done < "${manifest}"
    if "${python}" -I tools/plan_recount/recount.py "${recount_files[@]}" > "${out}/recount.txt" 2>&1; then
      total="$(grep -E '^TOTAL ' "${out}/recount.txt" | tail -n 1 || true)"
      if [ "${total}" = "TOTAL files=${listed} weeks=${want_weeks} revisions=${want_revisions} differences=0" ]; then
        pass "the independent recount agrees with every revision of every week of the plan weeks test to the cent (${total})"
      else
        fail "the independent recount covered every file, week and revision the test wrote (${total:-no TOTAL line}; expected files=${listed} weeks=${want_weeks} revisions=${want_revisions} differences=0)"
        grep -E '^(GATE|TOTAL) ' "${out}/recount.txt" | sed 's/^/   /' || true
      fi
    else
      fail 'the independent recount agrees with every revision of every week of the plan weeks test to the cent'
      grep -v ' OK' "${out}/recount.txt" | head -n 200 | sed 's/^/   /' || true
    fi
  fi
fi

echo '== the schema'
commerce_tables() {
docker exec "${database}" mysql -uroot -pupward-ci-only upward_ci -Nse \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='upward_ci' AND table_name IN ('m_payment_intents','m_payment_events','m_order_state_events','m_inventory_reservations','m_payment_adjustments','m_financial_actions','m_rate','m_launch_waitlist','m_marketing_consent_events','m_email_queue','m_carts','m_suppress','m_pw_resets','m_email_verify','m_leads','m_promos','m_crm_contacts','m_lifecycle_enrollments','m_lifecycle_events','m_email_provider_events','m_partner_profiles','m_partner_terms_events','m_referral_attributions','m_partner_ledger','m_partner_balances','m_addresses','m_payout_requests','m_events','m_errors','m_challenge_templates','m_challenge_cohorts','m_challenge_enrollments','m_challenge_checkins','m_challenge_measurements','m_challenge_media','m_challenge_posts','m_challenge_comments','m_challenge_reactions','m_challenge_reports','m_challenge_relationships','m_challenge_buddies','m_challenge_results','m_challenge_events','m_admin_operators','m_admin_operator_invites','m_manual_payment_submissions','m_fulfillment_actions','m_pickup_redemptions','m_return_authorizations','m_reconciliation_runs','m_reconciliation_exceptions');" \
  | grep -qx '51'
}
legacy_tables() {
docker exec "${database}" mysql -uroot -pupward-ci-only upward_ci -Nse \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='upward_ci' AND table_name IN ('m_legacy_import_runs','m_legacy_record_versions','m_people','m_account_credentials','m_account_claim_tokens','m_sponsor_relationships','m_sponsor_closure','m_binary_positions','m_binary_closure','m_legacy_orders','m_legacy_order_items','m_legacy_shipments','m_legacy_financial_entries','m_legacy_balances','m_compensation_periods','m_rank_events','m_compensation_events','m_compensation_awards','m_compensation_ledger','m_compensation_balances','m_binary_carry','m_volume_events','m_compensation_payout_requests','m_compensation_plan_versions','m_catalog_publications');" \
  | grep -qx '25'
}
check 'the 51 commerce and operations tables exist' commerce_tables
check 'the 25 carried-over data and compensation tables exist' legacy_tables

echo
if [ "${failures}" -gt 0 ]; then echo "${failures} PRODUCTION IMAGE CHECK(S) FAILED"; exit 1; fi
echo 'PRODUCTION IMAGE PASS'
