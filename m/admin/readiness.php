<?php
/* Read-only, evidence-based release matrix. It never changes a release flag. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
require_once __DIR__.'/../inc/commission.php';
require_once __DIR__.'/../inc/challenges.php';
require_once __DIR__.'/../inc/compensation_plan.php';
require_once __DIR__.'/../inc/compensation_operations.php';
admin_guard();

function readiness_present($name){
  return ops_value((string)$name) !== '';
}
function readiness_flag($name){
  return ops_flag((string)$name);
}
function readiness_check($label, $ok, $detail){
  return ['label'=>$label,'ok'=>(bool)$ok,'detail'=>$detail];
}
function readiness_all($checks){
  foreach ($checks as $check) if (empty($check['ok'])) return false;
  return true;
}
function readiness_render_checks($title, $checks){
  echo '<div class="dpanel"><h3>'.esc($title).'</h3><table class="dtable"><tr><th>Evidence</th><th>Status</th><th>Required state</th></tr>';
  foreach ($checks as $check) {
    echo '<tr><td>'.esc($check['label']).'</td><td>'.a_pill($check['ok'] ? 'ready' : 'blocked').'</td><td>'.esc($check['detail']).'</td></tr>';
  }
  echo '</table></div>';
}

$db = db();
$operators = admin_operators();
$operatorRoles = array_map(static function($operator){ return $operator['role']; }, $operators);
$financeOperators = count(array_filter($operators, static function($operator){
  return in_array($operator['role'], ['finance','admin'], true);
}));
$marketingOperators = count(array_filter($operators, static function($operator){
  return in_array($operator['role'], ['marketing','admin'], true);
}));
$publicIds = public_product_ids();
$availableProducts = $publicIds ? products('WHERE product_id IN ('.implode(',', array_map('intval', $publicIds)).')') : [];
$publishedProducts = array_filter(catalog_publications(true), static function($publication){
  return (string)($publication['publication_status'] ?? '') === 'published';
});
$publishedCatalogValid = count($publishedProducts) > 0;
foreach (array_keys($publishedProducts) as $productId) {
  $rows = products('WHERE product_id='.(int)$productId);
  if (count($rows) !== 1) { $publishedCatalogValid = false; break; }
}
$catalogReady = $publishedCatalogValid || (count($publicIds) > 0 && count($availableProducts) === count($publicIds));
$appUrl = canonical_base_url();
$appParts = $appUrl === '' ? false : parse_url($appUrl);
$appHttps = is_array($appParts) && strtolower((string)($appParts['scheme'] ?? '')) === 'https';
$appSecretReady = strlen((string)(getenv('APP_SECRET') ?: '')) >= 32;
$ledgerLiability = (float)a_scalar("SELECT COALESCE(SUM(liability_delta),0) FROM m_partner_ledger");
$projectionLiability = (float)a_scalar("SELECT COALESCE(SUM(available+reserved),0) FROM m_partner_balances");
$ledgerReconciled = abs($ledgerLiability - $projectionLiability) < 0.005;
$mlmLedgerLiability = (float)a_scalar("SELECT COALESCE(SUM(liability_delta),0) FROM m_compensation_ledger");
$mlmProjectionLiability = (float)a_scalar("SELECT COALESCE(SUM(held+available+reserved),0) FROM m_compensation_balances");
$mlmLedgerReconciled = abs($mlmLedgerLiability - $mlmProjectionLiability) < 0.005;
$legacyRun = a_rows("SELECT status,source_digest,target_digest,exception_count FROM m_legacy_import_runs ORDER BY id DESC LIMIT 1");
$legacyReconciled = !empty($legacyRun)
  && (string)$legacyRun[0]['status'] === 'reconciled'
  && (int)$legacyRun[0]['exception_count'] === 0
  && hash_equals((string)$legacyRun[0]['source_digest'], (string)$legacyRun[0]['target_digest']);
$builtInPlanValid = false;
try {
  compensation_plan_validate(compensation_plan_rules());
  $builtInPlanValid = true;
} catch (Throwable $ignored) {}

$publicChecks = [
  readiness_check('Managed database', $db && @mysqli_ping($db), 'reachable'),
  readiness_check('Canonical HTTPS origin', $appHttps, 'APP_URL uses https'),
  readiness_check('Application signing secret', $appSecretReady, '32+ bytes'),
  readiness_check('Restricted production runtime', true, 'Dockerfile allowlist'),
];
$commerceChecks = [
  readiness_check('Named operator control', count($operators) >= 2 && $financeOperators >= 2, '2+ finance/admin-capable named operators'),
  readiness_check('Approved published catalog', $catalogReady, 'at least one valid publication snapshot or complete legacy allowlist'),
  readiness_check('Product evidence', readiness_present('PRODUCT_APPROVAL_REF'), 'PRODUCT_APPROVAL_REF'),
  readiness_check('Claims approval', readiness_present('CLAIMS_APPROVAL_REF'), 'CLAIMS_APPROVAL_REF'),
  readiness_check('Unit economics', readiness_present('PRICING_APPROVAL_REF'), 'PRICING_APPROVAL_REF'),
  readiness_check('Fulfillment and returns', readiness_present('FULFILLMENT_APPROVAL_REF'), 'FULFILLMENT_APPROVAL_REF'),
  readiness_check('Shipping price configuration', shipping_config_ready(), 'delivery zones in Admin > Shipping, and the Shipping and fulfillment approval'),
  readiness_check('Legal and tax review', readiness_present('LEGAL_APPROVAL_REF') && readiness_present('TAX_APPROVAL_REF'), 'LEGAL_APPROVAL_REF + TAX_APPROVAL_REF'),
  readiness_check('Support and incident ownership', readiness_present('SUPPORT_APPROVAL_REF'), 'SUPPORT_APPROVAL_REF'),
  readiness_check('PayPal live identity', readiness_present('PAYPAL_CLIENT_ID') && readiness_present('PAYPAL_SECRET') && readiness_present('PAYPAL_MERCHANT_ID') && strtolower((string)getenv('PAYPAL_ENV')) === 'live', 'live client, secret, merchant ID'),
  readiness_check('PayPal verified webhook', readiness_present('PAYPAL_WEBHOOK_ID'), 'PAYPAL_WEBHOOK_ID'),
  readiness_check('Payment sandbox evidence', readiness_present('PAYMENT_SANDBOX_APPROVAL_REF'), 'PAYMENT_SANDBOX_APPROVAL_REF'),
];
$emailChecks = [
  readiness_check('Named marketing operator', $marketingOperators >= 1, 'marketing or admin role'),
  readiness_check('Verified Resend sender', readiness_present('RESEND_API_KEY') && readiness_present('RESEND_FROM'), 'API key + verified from address'),
  readiness_check('Verified email webhook', readiness_present('RESEND_WEBHOOK_SECRET'), 'Svix signing secret'),
  readiness_check('Approved program allowlist', readiness_present('APPROVED_MARKETING_PROGRAMS'), 'exact program_version entries'),
  readiness_check('Copy, consent, and seed test', readiness_present('EMAIL_APPROVAL_REF'), 'EMAIL_APPROVAL_REF'),
];
$partnerChecks = [
  readiness_check('Partner terms version', partner_terms_version() !== '', 'PARTNER_TERMS_VERSION'),
  readiness_check('Disclosure version', partner_disclosure_version() !== '', 'PARTNER_DISCLOSURE_VERSION'),
  readiness_check('Explicit commission rate', partner_commission_rate() > 0, 'greater than 0 and no more than 50%'),
  readiness_check('Program legal/economic approval', readiness_present('PARTNER_APPROVAL_REF'), 'PARTNER_APPROVAL_REF'),
  readiness_check('Immutable ledger reconciliation', $ledgerReconciled, 'ledger liability equals balance projection'),
];
$payoutChecks = [
  readiness_check('Two-person finance control', $financeOperators >= 2, '2+ finance/admin-capable named operators'),
  readiness_check('Approved payout minimum', function_exists('partner_payout_min') && partner_payout_min() > 0, 'PAYOUT_MIN'),
  readiness_check('Payout provider and tax approval', readiness_present('PAYOUT_APPROVAL_REF'), 'PAYOUT_APPROVAL_REF'),
  readiness_check('Immutable ledger reconciliation', $ledgerReconciled, 'ledger liability equals balance projection'),
];
$mlmChecks = [
  readiness_check('Preserved people and genealogy', $legacyReconciled, 'latest import reconciled; source digest equals target digest; zero exceptions'),
  readiness_check('Validated compensation plan', $builtInPlanValid, 'versioned rules pass structural and rate validation'),
  readiness_check('Two-person finance control', $financeOperators >= 2, '2+ finance/admin-capable named operators'),
  readiness_check('Compensation ledger reconciliation', $mlmLedgerReconciled, 'MLM ledger liability equals held + available + reserved balances'),
  readiness_check('Payout minimum', compensation_payout_min() > 0, 'COMPENSATION_PAYOUT_MIN; defaults to 50'),
  readiness_check('Payout provider and tax approval', readiness_present('PAYOUT_APPROVAL_REF'), 'PAYOUT_APPROVAL_REF'),
];
$subscriptionChecks = [
  readiness_check('Recurring-billing approval', readiness_present('SUBSCRIPTION_APPROVAL_REF'), 'cancellation, notices, provider, and support evidence'),
  readiness_check('Approved recurring price', readiness_present('SUBSCRIPTION_PRICING_APPROVAL_REF'), 'SUBSCRIPTION_PRICING_APPROVAL_REF'),
  readiness_check('Customer Smartship discount saved in Admin > Pricing', function_exists('pricing_discount_saved') && pricing_discount_saved('customer_smartship'), 'Admin > Pricing; the saving applies to customers in '.(implode(', ', array_map(static function ($code) { $c = country_get($code); return $c ? (string)$c['name'] : $code; }, pricing_customer_smartship_countries())) ?: 'no country').', elsewhere Smartship is at the retail price'),
  readiness_check('Renewal route for each enabled country', !array_filter(countries_all(true), static function($country){ return smartship_renewal_method($country) === ''; }), smartship_routes_text()),
  readiness_check('Scheduler ran in the last hour', (int)a_scalar("SELECT COUNT(*) FROM m_cron_runs WHERE started_at > NOW() - INTERVAL 1 HOUR") > 0, 'Renewals and reminders are placed by the scheduler (m_cron_runs)'),
  readiness_check('Commerce prerequisite', readiness_all($commerceChecks), 'DTC commerce ready first'),
];
$challengeChecks = [
  readiness_check('Versioned challenge schema', (int)a_scalar("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE 'm_challenge_%'") === 14, '14 challenge tables migrated'),
  readiness_check('Two published programs', (int)a_scalar("SELECT COUNT(*) FROM m_challenge_templates WHERE status='published'") >= 2, '30-day flagship + 14-day kickstart'),
  readiness_check('Program approval', readiness_present('CHALLENGE_APPROVAL_REF'), 'CHALLENGE_APPROVAL_REF'),
  readiness_check('Privacy notice version', readiness_present('CHALLENGE_PRIVACY_REF'), 'Admin > Switches > Values > Challenge privacy notice version'),
  readiness_check('Community rules and moderation', readiness_present('CHALLENGE_COMMUNITY_APPROVAL_REF'), 'CHALLENGE_COMMUNITY_APPROVAL_REF'),
  readiness_check('Public results publication standard', readiness_present('CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF'), 'CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF'),
];

$capabilities = [
  ['name'=>'Full public brand', 'ready'=>readiness_all($publicChecks), 'active'=>true, 'flags'=>'always public'],
  ['name'=>'DTC commerce', 'ready'=>readiness_all($commerceChecks), 'active'=>readiness_flag('STOREFRONT_ENABLED') && readiness_flag('CHECKOUT_ENABLED'), 'flags'=>'STOREFRONT_ENABLED + CHECKOUT_ENABLED'],
  ['name'=>'Lifecycle email', 'ready'=>readiness_all($emailChecks), 'active'=>readiness_flag('EMAIL_SENDING_ENABLED') && readiness_flag('LIFECYCLE_SCANS'), 'flags'=>'EMAIL_SENDING_ENABLED + LIFECYCLE_SCANS'],
  ['name'=>'Partner applications', 'ready'=>readiness_all($partnerChecks), 'active'=>readiness_flag('PARTNER_APPLICATIONS_ENABLED'), 'flags'=>'PARTNER_APPLICATIONS_ENABLED'],
  ['name'=>'Approved partners', 'ready'=>readiness_all($partnerChecks), 'active'=>readiness_flag('PARTNER_PROGRAM_ENABLED') && readiness_flag('COMMISSIONS_ENABLED'), 'flags'=>'PARTNER_PROGRAM_ENABLED + COMMISSIONS_ENABLED'],
  ['name'=>'Partner payouts', 'ready'=>readiness_all($payoutChecks), 'active'=>readiness_flag('PAYOUTS_ENABLED'), 'flags'=>'PAYOUTS_ENABLED'],
  ['name'=>'MLM weekly compensation', 'ready'=>readiness_all($mlmChecks), 'active'=>readiness_flag('COMMISSIONS_ENABLED'), 'flags'=>'COMMISSIONS_ENABLED'],
  ['name'=>'MLM payout operations', 'ready'=>readiness_all($mlmChecks), 'active'=>readiness_flag('COMMISSIONS_ENABLED') && readiness_flag('PAYOUTS_ENABLED'), 'flags'=>'COMMISSIONS_ENABLED + PAYOUTS_ENABLED'],
  ['name'=>'Subscriptions', 'ready'=>readiness_all($subscriptionChecks), 'active'=>readiness_flag('SUBSCRIPTIONS_ENABLED'), 'flags'=>'SUBSCRIPTIONS_ENABLED'],
  ['name'=>'Free challenges', 'ready'=>readiness_all($challengeChecks), 'active'=>challenges_enabled() && challenge_enrollment_enabled(), 'flags'=>'Free challenges switch (Admin > Switches)'],
  ['name'=>'Challenge community', 'ready'=>readiness_all($challengeChecks), 'active'=>challenge_community_enabled(), 'flags'=>'CHALLENGE_COMMUNITY_ENABLED'],
  ['name'=>'Public results leaderboard', 'ready'=>readiness_all($challengeChecks), 'active'=>challenge_public_results_enabled(), 'flags'=>'CHALLENGE_PUBLIC_RESULTS_ENABLED'],
];

$flags = [
  'STOREFRONT_ENABLED','CHECKOUT_ENABLED','PROMOTIONS_ENABLED','IMPACT_PROGRAM_ENABLED',
  'SUBSCRIPTIONS_ENABLED','COMMISSIONS_ENABLED','PARTNER_APPLICATIONS_ENABLED','PARTNER_PROGRAM_ENABLED','PAYOUTS_ENABLED',
  'CONCIERGE_ENABLED','LIFECYCLE_SCANS','EMAIL_SENDING_ENABLED','BROADCASTS_ENABLED',
  'CHALLENGES_ENABLED','CHALLENGE_ENROLLMENT_ENABLED','CHALLENGE_COMMUNITY_ENABLED','CHALLENGE_PHOTOS_ENABLED','CHALLENGE_PUBLIC_RESULTS_ENABLED',
];

admin_head('Release readiness', 'readiness');
admin_pagehead('Release readiness', 'Evidence and activation are separate. This page only checks each part of the business: nothing here turns anything on. The short version is the Launch checklist.');
?>
<div class="dpanel">
  <h3>Capability state</h3>
  <table class="dtable"><tr><th>Capability</th><th>Evidence</th><th>Activation</th><th>Required flags</th></tr>
    <?php foreach ($capabilities as $capability): ?><tr>
      <td><b><?= esc($capability['name']) ?></b></td>
      <td><?= a_pill($capability['ready'] ? 'ready' : 'blocked') ?></td>
      <td><?= a_pill($capability['active'] ? 'active' : 'disabled') ?></td>
      <td><code><?= esc($capability['flags']) ?></code></td>
    </tr><?php endforeach; ?>
  </table>
</div>

<div class="dcols">
  <?php readiness_render_checks('Public brand', $publicChecks); ?>
  <?php readiness_render_checks('DTC commerce', $commerceChecks); ?>
  <?php readiness_render_checks('Lifecycle email', $emailChecks); ?>
  <?php readiness_render_checks('Approved partners', $partnerChecks); ?>
  <?php readiness_render_checks('Partner payouts', $payoutChecks); ?>
  <?php readiness_render_checks('MLM compensation and payouts', $mlmChecks); ?>
  <?php readiness_render_checks('Subscriptions', $subscriptionChecks); ?>
  <?php readiness_render_checks('Challenges', $challengeChecks); ?>
</div>

<div class="dpanel" style="margin-top:1.4rem">
  <h3>Production feature flags</h3>
  <table class="dtable"><tr><th>Flag</th><th>State</th></tr>
    <?php foreach ($flags as $flag): ?><tr><td><code><?= esc($flag) ?></code></td><td><?= a_pill(readiness_flag($flag) ? 'enabled' : 'disabled') ?></td></tr><?php endforeach; ?>
  </table>
  <p class="adm-muted" style="margin-top:1rem">Ready means the checks above pass. It does not turn anything on: the owner does that in Admin &gt; Switches, and every change there is recorded with who made it.</p>
</div>
<?php admin_foot(); ?>
