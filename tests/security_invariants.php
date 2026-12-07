<?php
/* Static release invariants for the containment branch. These tests require no
   database or network and are intentionally strict: a regression must fail CI. */
$root = dirname(__DIR__);
$fails = 0;

function invariant($name, $condition) {
  global $fails;
  echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
  if (!$condition) $fails++;
}
function contents($root, $path) {
  $value = @file_get_contents($root.'/'.$path);
  /* A Windows checkout (core.autocrlf) holds CRLF; the patterns below are written for LF. */
  return $value === false ? '' : str_replace("\r\n", "\n", $value);
}

$docker = contents($root, 'Dockerfile');
$lib = contents($root, 'm/inc/lib.php');
$auth = contents($root, 'm/inc/auth.php');
$mailer = contents($root, 'm/inc/mailer.php');
$journeys = contents($root, 'm/inc/journeys.php');
$events = contents($root, 'm/inc/events.js');
$tracking = contents($root, 'm/inc/track_php.php');
$admin = contents($root, 'm/admin/inc.php');
$health = contents($root, 'health.php');
$ignore = contents($root, '.dockerignore');
$payments = contents($root, 'm/inc/payments.php');
$paymentIntegrity = contents($root, 'm/inc/payment_integrity.php');
$commission = contents($root, 'm/inc/commission.php');
$ordersAdmin = contents($root, 'm/admin/orders.php');
$financialActions = contents($root, 'm/admin/financial-actions.php');
$migration002 = contents($root, 'database/migrations/20260724_002_reconciliation.php');
$migration003 = contents($root, 'database/migrations/20260724_003_launch_waitlist.php');
$migration004 = contents($root, 'database/migrations/20260724_004_lifecycle_crm.php');
$migration005 = contents($root, 'database/migrations/20260724_005_runtime_schema_cleanup.php');
$migration006 = contents($root, 'database/migrations/20260724_006_partner_ledger.php');
$migration009 = contents($root, 'database/migrations/20260802_009_compensation_core.php');
$legacyPreservation = contents($root, 'm/inc/legacy_preservation.php');
$legacyPreservationCli = contents($root, 'bin/legacy-preservation.php');
$compensationBridge = contents($root, 'm/inc/compensation.php');
$compensationClose = contents($root, 'm/inc/compensation_close.php');
$personAuth = contents($root, 'm/inc/person_auth.php');
$launch = contents($root, 'm/inc/launch.php');
$publicIndex = contents($root, 'index.php');
$railway = contents($root, 'railway.json');
$partners = contents($root, 'm/inc/partners.php');
$resendWebhook = contents($root, 'm/resend-webhook.php');
$unsubscribe = contents($root, 'unsubscribe.php');
$payoutsAdmin = contents($root, 'm/admin/payouts.php');
$readinessAdmin = contents($root, 'm/admin/readiness.php');
$customersAdmin = contents($root, 'm/admin/customers.php');
$partnerApplication = contents($root, 'm/partner-apply.php');
$orders = contents($root, 'm/inc/orders.php');
$addToCart = contents($root, 'm/add.php');
$productPage = contents($root, 'm/product.php');
$operationsControl = contents($root, 'm/inc/operations_control.php');
$operatorUsers = contents($root, 'm/admin/admin-users.php');
$totp = contents($root, 'm/inc/totp.php');
$migration011 = contents($root, 'database/migrations/20260829_011_operations_control_layer.php');
$reconciliation = contents($root, 'm/inc/reconciliation.php');
$paymentProof = contents($root, 'm/payment-proof.php');
$pay = contents($root, 'm/inc/pay.php');

invariant('production uses a supported PHP 8 runtime', (bool)preg_match('/^FROM php:8\.[2-9]-apache\r?$/m', $docker));
invariant('production image does not copy the whole repository', strpos($docker, 'COPY . /var/www/html') === false);
invariant('production image copies the modern storefront explicitly', strpos($docker, 'COPY m ./m') !== false);
invariant('production image copies the canonical public entry and unsubscribe point', strpos($docker, 'COPY index.php launch.css favicon.svg unsubscribe.php ./') !== false);
invariant('production image includes migrations outside the web root', strpos($docker, 'COPY database /opt/upward/database') !== false && strpos($docker, 'COPY bin /opt/upward/bin') !== false);
invariant('database exports are excluded from Docker', in_array('databse', preg_split('/\R/', trim($ignore)), true));
invariant('web database importer is absent', !is_file($root.'/m/setup-db.php'));
invariant('web catalog seeder is absent', !is_file($root.'/m/seed-products.php'));

$sql = glob($root.'/databse/*.sql') ?: [];
invariant('no database exports exist in the data directory', count($sql) === 0);

$forbidden = [
  'public admin password fallback' => 'upward-admin-2026',
  'public import key fallback' => 'upward-load-2026',
  'public application secret fallback' => 'upward-default-secret-change-me',
  'compromised database password' => 'root@max05',
];
$scanFiles = [
  '.env.example','.dockerignore','Dockerfile','docker-compose.yml','health.php',
  'm/inc/lib.php','m/inc/mailer.php','m/admin/inc.php',
];
$scan = '';
foreach ($scanFiles as $file) $scan .= "\n".contents($root, $file);
foreach ($forbidden as $label => $needle) invariant($label.' is removed', strpos($scan, $needle) === false);

invariant('production database configuration fails closed', strpos($lib, "\$c['configured']") !== false);
invariant('optional legacy read models fail closed instead of truncating public pages', strpos($lib, 'mysqli_report(MYSQLI_REPORT_OFF)') !== false);
invariant('storefront is disabled by default in production', strpos($lib, "function storefront_enabled()") !== false);
invariant('production catalog requires an explicit product allowlist', strpos($lib, 'PUBLIC_PRODUCT_IDS') !== false && strpos($lib, 'catalog_gate_ready()') !== false);
invariant('public catalog helpers enforce allowlist and sale readiness', substr_count($lib, 'catalog_product_allowed(') >= 3 && strpos($lib, 'catalog_product_row_available') !== false);
invariant('checkout is controlled by an explicit release flag', strpos($lib, "function checkout_enabled()") !== false);
invariant('promotions require an independent explicit release flag', strpos($lib, "function promotions_enabled()") !== false && strpos(contents($root, 'm/inc/footer.php'), 'checkout_enabled() && promotions_enabled()') !== false);
invariant('Railway blocks deployment on migration failure', strpos($railway, 'php /opt/upward/bin/migrate.php') !== false);
invariant('checkout requires immutable payment intents', strpos($payments, 'm_payment_intents') !== false && strpos($payments, 'payment_intent_create') !== false);
invariant('capture validates amount, currency, and merchant', strpos($paymentIntegrity, 'amount_mismatch') !== false && strpos($paymentIntegrity, 'currency_mismatch') !== false && strpos($paymentIntegrity, 'merchant_mismatch') !== false);
invariant('unmatched captures require manual review', strpos($payments, 'payment_record_unmatched_event') !== false);
invariant('inventory is reservation-based', strpos($payments, 'inventory_hold_for_intent') !== false && strpos($migration002, 'm_inventory_reservations') !== false);
invariant('refunds enforce cumulative amount and currency', strpos($paymentIntegrity, 'refund_exceeds_capture') !== false && strpos($paymentIntegrity, 'refund_currency_mismatch') !== false);
invariant('manual admin status changes cannot create financial states', strpos($ordersAdmin, 'order_transition_allowed') !== false && strpos($ordersAdmin, 'commission_capture') === false);
invariant('financial actions require named privileged operators', strpos($financialActions, "admin_role_allows(['finance','admin'])") !== false && strpos($financialActions, "\$operatorId === ''") !== false);
invariant('refund authorization enforces different maker and checker', strpos($financialActions, 'requester cannot decide the same action') !== false && strpos($financialActions, "status='approved'") !== false);
invariant('refund execution is separate from maker-checker approval', strpos($financialActions, "\$action === 'execute'") !== false && strpos($financialActions, "status='executing'") !== false && strpos($financialActions, 'requester cannot execute the refund') !== false);
invariant('outbound refund retries use a provider idempotency key', strpos($pay, '/v2/payments/captures/') !== false && strpos($pay, 'PayPal-Request-Id:') !== false);
invariant('manual payment evidence is private and duplicate constrained', strpos($migration011, 'uq_manual_provider_transaction') !== false && strpos($migration011, 'uq_manual_proof_hash') !== false && strpos($paymentProof, 'manual_payment_store_upload') !== false);
invariant('manual payment requires bank verification and different applier', strpos($operationsControl, "status='verified'") !== false && strpos($operationsControl, 'the verifier cannot apply') !== false && strpos($operationsControl, "payment_provider='manual_verified'") !== false);
invariant('admin users use expiring invitations MFA and session revocation', strpos($migration011, 'm_admin_operator_invites') !== false && strpos($operatorUsers, 'session_version=session_version+1') !== false && strpos($totp, 'aes-256-gcm') !== false);
invariant('stockists are warehouse scoped', strpos($admin, "'stockist'") !== false && strpos($operationsControl, 'Order belongs to a different warehouse') !== false);
invariant('pickup redemption is hashed and one-time', strpos($migration011, 'UNIQUE KEY uq_pickup_token') !== false && strpos($operationsControl, 'redeemed_at IS NULL') !== false);
invariant('returns require an independently approved RMA', strpos($migration011, 'm_return_authorizations') !== false && strpos($operationsControl, 'An independently approved RMA is required') !== false);
invariant('daily reconciliation covers financial inventory and payout drift', strpos($reconciliation, 'captured_total_mismatch') !== false && strpos($reconciliation, 'refund_projection_mismatch') !== false && strpos($reconciliation, 'payout_missing_provider_reference') !== false);
invariant('named operator configuration fails closed', strpos($admin, 'admin_operator_auth_requested') !== false && strpos($admin, 'admin_operator_route_allowed') !== false);
invariant('health fails when named operator configuration is invalid', strpos($health, 'ADMIN_OPERATORS_JSON') !== false && strpos($health, "\$checks['admin_auth'] = \$valid") !== false);
invariant('full-refund inventory reversal is in the reconciliation transaction', strpos($payments, 'inventory_restock_tx($db, $order)') !== false);
invariant('provider event ID payload conflicts require manual review', strpos($payments, 'provider_event_conflict') !== false && strpos($payments, "'conflict'=>\$conflict") !== false);
invariant('capture finalization rejects unexpected intent states', strpos($payments, "status'] !== 'awaiting_capture'") !== false && strpos($payments, 'unexpected_capture_state') !== false);
invariant('partner commission has no default rate or legacy sponsor entitlement', strpos($commission, 'return 0.15') === false && strpos($commission, "SELECT ref_id FROM guest_registration") === false && strpos($commission, 'partner_program_enabled()') !== false);
invariant('partner earnings never mutate inherited MLM wallets', strpos($commission, 'guest_e_wallet') === false && strpos($commission, 'final_e_wallet') === false && strpos($commission, 'guest_credit_debit') === false && strpos($commission, 'credit_debit') === false);
invariant('partner earnings use immutable events and atomic balance projection', strpos($migration006, 'm_partner_ledger') !== false && strpos($migration006, 'm_partner_balances') !== false && strpos($commission, 'FOR UPDATE') !== false && strpos($commission, 'liability_delta') !== false);
invariant('payout completion requires two named operators and provider evidence', strpos($commission, 'payout_maker_checker_blocked') !== false && strpos($commission, 'payout_provider_reference_required') !== false && strpos($payoutsAdmin, "admin_role_allows(['finance','admin'])") !== false);
invariant('release readiness is read-only and separates evidence from activation', strpos($readinessAdmin, "REQUEST_METHOD") === false && strpos($readinessAdmin, 'Evidence and activation are separate') !== false);
/* Customer editing lives in the members library (customer_admin_*): it may change CRM name, admin
   phone/notes and the storefront login's name/phone/enabled flag, never wallets or genealogy. */
preg_match_all('/function customer_admin_\w+\(.*?\n}\n/s', contents($root, 'm/inc/members.php'), $customerAdminFns);
$customerAdminCode = $customersAdmin."\n".implode("\n", $customerAdminFns[0] ?? []);
invariant('modern customer admin cannot mutate legacy wallets or genealogy', count($customerAdminFns[0] ?? []) > 0 && strpos($customersAdmin, "REQUEST_METHOD") === false
    && preg_match('/e_wallet|ref_id|m_sponsor_relationships|m_binary_positions|m_binary_closure|matrix_downline|m_compensation_balances/i', $customerAdminCode) === 0);
invariant('partner applications require exact self-acceptance and never auto-approve', strpos($partnerApplication, 'terms_accept') !== false && strpos($partnerApplication, 'disclosure_accept') !== false && strpos($partners, "status='applied'") !== false && strpos($partners, 'PARTNER_APPROVAL_REF') !== false);
/* Channel discounts are admin settings (Pricing page, audited); orders price every line through price_unit(). */
$pricingLib = contents($root, 'm/inc/pricing.php');
invariant('subscription pricing and shipping have no hard-coded commercial defaults', strpos($orders, '0.20') === false && strpos($orders, '6.95') === false
    && strpos($orders, 'price_unit(') !== false && strpos($orders, 'shipping_for_subtotal') !== false
    && strpos($pricingLib, "setting_float(\$key") !== false && strpos($pricingLib, 'pricing.customer_smartship_discount_percent') !== false);
invariant('legacy canned promo codes are removed from cart mutation and math', strpos($orders, 'WELCOME10') === false && strpos($addToCart, 'WELCOME10') === false && strpos($orders, 'promotions_enabled()') !== false);
invariant('missing product inventory fails closed', strpos($productPage, "\$p['qty'] ?? 0") !== false);
invariant('admin requires a password hash', strpos($admin, 'ADMIN_PASSWORD_HASH') !== false && strpos($admin, 'password_verify') !== false);
invariant('legacy plaintext and MD5 login acceptance is removed', strpos($auth, 'md5($password)') === false && strpos($auth, 'hash_equals($stored, $password)') === false);
invariant('legacy preservation is additive and cannot delete source data', stripos($migration009, 'DROP TABLE') === false && stripos($migration009, 'TRUNCATE') === false && stripos($legacyPreservation, 'DELETE FROM') === false);
invariant('legacy preservation apply requires an explicit release switch', strpos($legacyPreservationCli, "getenv('LEGACY_IMPORT_ENABLED')") !== false && strpos($legacyPreservationCli, '--apply') !== false);
invariant('legacy preservation confirms persisted counts and target digest', strpos($legacyPreservationCli, 'persisted_count_mismatch') !== false && strpos($legacyPreservationCli, 'source_target_digest_mismatch') !== false);
invariant('legacy credentials PINs and bank details are excluded from snapshots', strpos($legacyPreservation, "'password', 't_code', 'tx_pin'") !== false && strpos($legacyPreservation, "'bank_nm', 'branch_nm', 'swift_code'") !== false);
invariant('business activation never accepts legacy passwords or a secret fallback', strpos($personAuth, 'password_hash(') !== false && strpos($personAuth, 'local-claim-audit') === false && strpos($personAuth, 'm_account_claim_tokens') !== false);
invariant('verified capture and refund write compensation facts inside reconciliation', strpos($payments, 'compensation_capture_order_tx($db') !== false && strpos($payments, 'compensation_reverse_order_tx($db') !== false && strpos($compensationBridge, 'm_volume_events') !== false);
invariant('weekly compensation enforces calculator approver separation', strpos($compensationClose, 'approve_separation_of_duties_failed') !== false && strpos($compensationClose, "status='approved'") !== false && strpos($compensationClose, "status='posted'") !== false);
invariant('password reset and signed links have no secret fallback', strpos($mailer, 'upward-default-secret') === false);
invariant('browser analytics waits for affirmative consent', strpos($events, 'upw_consent=accepted') !== false);
invariant('server-side Meta forwarding waits for consent', strpos($tracking, "return 'skip:noconsent'") !== false);
invariant('email worker rechecks consent and program approval at delivery', strpos($mailer, 'consent or program approval missing') !== false);
invariant('email worker claims rows before delivery', strpos($mailer, "status='processing'") !== false && stripos($mailer, 'for update skip locked') !== false);
invariant('email delivery requires an independent master switch', strpos($mailer, "ops_flag('EMAIL_SENDING_ENABLED')") !== false);   /* the switch lives in Admin > Switches (a server variable of the same name wins) */
invariant('mailer performs no request-time schema mutation', stripos($mailer, 'CREATE TABLE') === false && stripos($mailer, 'ALTER TABLE') === false);
invariant('remaining modern support tables are versioned before deploy', strpos($migration005, 'm_addresses') !== false && strpos($migration005, 'm_events') !== false && strpos($migration005, 'm_errors') !== false && strpos($migration005, 'm_payout_requests') !== false);
$runtimeDdl = '';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/m', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
  if ($file->isFile() && strtolower($file->getExtension()) === 'php') $runtimeDdl .= contents($root, substr($file->getPathname(), strlen($root)+1));
}
invariant('web requests perform no CREATE TABLE or ALTER TABLE', stripos($runtimeDdl, 'CREATE TABLE') === false && stripos($runtimeDdl, 'ALTER TABLE') === false);
invariant('marketing programs require an explicit versioned allowlist', strpos($mailer, 'APPROVED_MARKETING_PROGRAMS') !== false && strpos($mailer, 'marketing_program_approved') !== false);
invariant('Resend delivery carries a durable provider idempotency key', strpos($mailer, 'Idempotency-Key:') !== false && strpos($migration004, 'message_ref') !== false);
invariant('Resend webhook verifies Svix, rejects replay, and stores no raw payload', strpos($resendWebhook, 'resend_webhook_signature_valid') !== false && strpos($migration004, 'uq_email_provider_svix') !== false && strpos($migration004, 'payload_sha256') !== false);
invariant('public unsubscribe uses signed POST confirmation', strpos($unsubscribe, "REQUEST_METHOD'] === 'POST'") !== false && strpos($unsubscribe, 'hash_equals(unsub_token') !== false);
invariant('lifecycle win-back is purchase-based, never login-inactivity based', strpos($journeys, "last_paid_at BETWEEN") !== false && strpos($mailer.$journeys, 'current_login_date') === false);
invariant('partner eligibility requires current terms, disclosure, and written approval', strpos($partners, "status='approved'") !== false && strpos($partners, 'terms_accepted_at IS NOT NULL') !== false && strpos($partners, 'disclosure_accepted_at IS NOT NULL') !== false);
invariant('partner discounts are separately promotion-gated and have no default', strpos($partners, '!promotions_enabled()') !== false && strpos($partners, "getenv('AMBASSADOR_WELCOME') ?: ''") !== false);
invariant('launch waitlist is deployed through a versioned migration', strpos($migration003, 'm_launch_waitlist') !== false && strpos($migration003, 'm_marketing_consent_events') !== false);
invariant('launch consent evidence stores a one-way IP hash', strpos($launch, "hash_hmac('sha256', client_ip()") !== false && strpos($migration003, 'ip_hash CHAR(64)') !== false);
invariant('canonical root loads the complete modern storefront', strpos($publicIndex, "require __DIR__.'/m/index.php'") !== false);
invariant('public homepage contains no pilot positioning', stripos($publicIndex, 'pilot') === false && stripos(contents($root, 'm/index.php'), 'pilot') === false);
invariant('legacy launch intake still requires affirmative email consent if reused', strpos($launch, "marketing_consent") !== false);
$mailerSource = contents($root, 'm/inc/mailer.php');
$transactionalList = substr($mailerSource, (int)strpos($mailerSource, 'function mail_is_transactional'), 900);
invariant('Business Center activation email is transactional, not marketing', strpos($transactionalList, "'business_claim'") !== false);
invariant('duplicate compensation check looks for the sale event the engine writes', strpos(contents($root, 'm/inc/reconciliation.php'), "event_type='product_sale' GROUP BY order_ref") !== false && strpos(contents($root, 'm/inc/compensation.php'), "'product_sale'") !== false);
invariant('catalog digest excludes live stock so a sale never unpublishes a product', strpos(substr(contents($root, 'm/inc/lib.php'), (int)strpos(contents($root, 'm/inc/lib.php'), 'function catalog_product_digest'), 700), "'qty'") === false);

/* audit 2026-10-18 */
invariant('removing a bag line or switching Smartship on needs the session token (gap 14)', strpos(contents($root, 'm/add.php'), '$tokenOk = csrf_ok((string)($_GET[\'t\'] ?? \'\'));') !== false && strpos(contents($root, 'm/add.php'), 'elseif (isset($_GET[\'sub\']) && $tokenOk)') !== false && strpos(contents($root, 'm/cart.php'), '&amp;t=<?= esc(csrf_token()) ?>') !== false && strpos(contents($root, 'm/inc/drawer.php'), '&amp;t=\'.esc(csrf_token())') !== false && strpos(contents($root, 'm/product.php'), 'name="t" value="<?= esc(csrf_token()) ?>"') !== false);
invariant('a full refund reverses the affiliate commission after commit (gap 6)', substr_count(contents($root, 'm/inc/payments.php'), 'payment_after_refund($orderRef, (bool)$isFull);') === 2);
invariant('shipped goods return to stock only when received (gap 11)', strpos(contents($root, 'm/inc/payments.php'), 'if ($isFull && payment_refund_restock_due($order)) inventory_restock_tx($db, $order);') !== false);
invariant('the crawl fails a page cut short and a grown error log (gap 13)', strpos(contents($root, 'tools/dev_crawl.php'), 'page cut short (no </html>)') !== false && strpos(contents($root, 'tools/dev_crawl.php'), 'new error(s) written to m_errors during the crawl') !== false);
invariant('the Smartship page promises a card charge only where a saved card renews (gap 5)', strpos(contents($root, 'm/smartship.php'), '$cardRenews ? \'Pay by card while signed in and your card is charged') !== false && strpos(contents($root, 'm/smartship.php'), '<?php if ($cardRenews): ?><details class="faq-item"><summary>When is my card charged?') !== false && strpos(contents($root, 'm/inc/paystack.php'), 'function smartship_renews_by_saved_card(array $country): bool') !== false);
invariant('a Content Security Policy is sent in report-only mode with a report endpoint', strpos(contents($root, '.htaccess'), 'Header always set Content-Security-Policy-Report-Only') !== false && strpos(contents($root, '.htaccess'), "object-src 'none'; report-uri /m/csp-report.php") !== false && is_file($root.'/m/csp-report.php'));
invariant('CI tests on the PHP version production runs (gap 13)', strpos(contents($root, '.github/workflows/ci.yml'), 'container: php:8.5-cli') !== false && strpos(contents($root, 'Dockerfile'), 'FROM php:8.5-apache') !== false);

echo $fails === 0 ? "\nSECURITY INVARIANTS PASS\n" : "\n{$fails} SECURITY INVARIANT FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
