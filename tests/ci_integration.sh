#!/usr/bin/env bash
set -euo pipefail

network='upward-ci'
database='upward-ci-mysql'
web='upward-ci-web'
image='upward-containment:test'

cleanup() {
  docker rm -f "${web}" "${database}" >/dev/null 2>&1 || true
  docker network rm "${network}" >/dev/null 2>&1 || true
}
trap cleanup EXIT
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
    -v "${PWD}:/workspace:ro" \
    "${image}" "$@"
}

run_app php /opt/upward/bin/migrate.php
run_app php /opt/upward/bin/migrate.php
for test in \
  reconciliation_integration_test.php \
  lifecycle_partner_integration_test.php \
  challenge_integration_test.php \
  legacy_preservation_integration_test.php \
  compensation_close_integration_test.php \
  business_center_integration_test.php \
  catalog_publication_integration_test.php \
  fulfillment_integration_test.php \
  customer_account_integration_test.php \
  operations_control_integration_test.php; do
  run_app php "/workspace/tests/${test}"
done

docker run -d --name "${web}" --network "${network}" -p 127.0.0.1:18080:8080 \
  -e PORT=8080 \
  -e APP_ENV=production \
  -e APP_URL=http://127.0.0.1:18080 \
  -e APP_SECRET=ci-only-app-secret-at-least-32-characters \
  -e DB_HOST="${database}" \
  -e DB_USER=root \
  -e DB_PASS=upward-ci-only \
  -e DB_NAME=upward_ci \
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

for n in $(seq 1 30); do
  if curl --fail --silent http://127.0.0.1:18080/ > /tmp/upward-home.html; then break; fi
  sleep 1
done
curl --fail --silent http://127.0.0.1:18080/ > /tmp/upward-home.html
curl --fail --silent http://127.0.0.1:18080/m/challenges.php > /tmp/upward-challenges.html
curl --fail --silent http://127.0.0.1:18080/m/challenge-preview.php > /tmp/upward-challenge-preview.html
curl --fail --silent http://127.0.0.1:18080/m/challenge-access.php > /tmp/upward-challenge-access.html
curl --fail --silent http://127.0.0.1:18080/m/challenge-results.php > /tmp/upward-challenge-results.html
curl --fail --silent 'http://127.0.0.1:18080/m/img.php?f=6554fe092810e.P' > /tmp/upward-product-image

grep -q 'Daily wellness' /tmp/upward-home.html
grep -q 'made easier' /tmp/upward-home.html
grep -q 'Shop the lineup' /tmp/upward-home.html
grep -q 'Explore Upward routines' /tmp/upward-home.html
grep -q 'Targeted bundles' /tmp/upward-home.html
grep -q 'The free challenge adds accountability' /tmp/upward-home.html
grep -q 'Upward 30-Day Weight' /tmp/upward-challenges.html
grep -q 'Upward 14-Day Meal' /tmp/upward-challenges.html
grep -q 'Build the routine behind' /tmp/upward-challenge-preview.html
grep -q 'What did you eat' /tmp/upward-challenge-preview.html
grep -q 'Accountability buddy' /tmp/upward-challenge-preview.html
grep -q 'Public weight-change leaderboard' /tmp/upward-challenge-preview.html
grep -q 'Create free Challenge Pass' /tmp/upward-challenge-access.html
grep -qi 'Results leaderboard' /tmp/upward-challenge-results.html
test -s /tmp/upward-product-image

if grep -Eiq 'founding list|not yet for sale|join the pilot' /tmp/upward-home.html; then
  echo 'Public root regressed to pilot positioning.'
  exit 1
fi
if grep -Eiq '10% off|WELCOME10|take the routine quiz' /tmp/upward-home.html; then
  echo 'A gated promotion or quiz leaked into the public non-commerce state.'
  exit 1
fi

docker exec "${database}" mysql -uroot -pupward-ci-only upward_ci -Nse \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='upward_ci' AND table_name IN ('m_payment_intents','m_payment_events','m_order_state_events','m_inventory_reservations','m_payment_adjustments','m_financial_actions','m_rate','m_launch_waitlist','m_marketing_consent_events','m_email_queue','m_carts','m_suppress','m_pw_resets','m_email_verify','m_leads','m_promos','m_crm_contacts','m_lifecycle_enrollments','m_lifecycle_events','m_email_provider_events','m_partner_profiles','m_partner_terms_events','m_referral_attributions','m_partner_ledger','m_partner_balances','m_addresses','m_payout_requests','m_events','m_errors','m_challenge_templates','m_challenge_cohorts','m_challenge_enrollments','m_challenge_checkins','m_challenge_measurements','m_challenge_media','m_challenge_posts','m_challenge_comments','m_challenge_reactions','m_challenge_reports','m_challenge_relationships','m_challenge_buddies','m_challenge_results','m_challenge_events','m_admin_operators','m_admin_operator_invites','m_manual_payment_submissions','m_fulfillment_actions','m_pickup_redemptions','m_return_authorizations','m_reconciliation_runs','m_reconciliation_exceptions');" \
  | grep -qx '51'
docker exec "${database}" mysql -uroot -pupward-ci-only upward_ci -Nse \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='upward_ci' AND table_name IN ('m_legacy_import_runs','m_legacy_record_versions','m_people','m_account_credentials','m_account_claim_tokens','m_sponsor_relationships','m_sponsor_closure','m_binary_positions','m_binary_closure','m_legacy_orders','m_legacy_order_items','m_legacy_shipments','m_legacy_financial_entries','m_legacy_balances','m_compensation_periods','m_rank_events','m_compensation_events','m_compensation_awards','m_compensation_ledger','m_compensation_balances','m_binary_carry','m_volume_events','m_compensation_payout_requests','m_compensation_plan_versions','m_catalog_publications');" \
  | grep -qx '25'
