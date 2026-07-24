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
  return $value === false ? '' : $value;
}

$docker = contents($root, 'Dockerfile');
$lib = contents($root, 'm/inc/lib.php');
$auth = contents($root, 'm/inc/auth.php');
$mailer = contents($root, 'm/inc/mailer.php');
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
$launch = contents($root, 'm/inc/launch.php');
$publicIndex = contents($root, 'index.php');
$railway = contents($root, 'railway.json');

invariant('production uses a supported PHP 8 runtime', (bool)preg_match('/^FROM php:8\.[2-9]-apache\r?$/m', $docker));
invariant('production image does not copy the whole repository', strpos($docker, 'COPY . /var/www/html') === false);
invariant('production image copies the modern storefront explicitly', strpos($docker, 'COPY m ./m') !== false);
invariant('production image copies the canonical public entry point', strpos($docker, 'COPY index.php launch.css favicon.svg ./') !== false);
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
invariant('financial approval does not call a payment provider', strpos($financialActions, 'paypal_api') === false && strpos($financialActions, 'curl_') === false);
invariant('named operator configuration fails closed', strpos($admin, 'admin_operator_auth_requested') !== false && strpos($admin, 'admin_operator_route_allowed') !== false);
invariant('health fails when named operator configuration is invalid', strpos($health, 'ADMIN_OPERATORS_JSON') !== false && strpos($health, "\$checks['admin_auth'] = \$valid") !== false);
invariant('full-refund inventory reversal is in the reconciliation transaction', strpos($payments, 'inventory_restock_tx($db, $order)') !== false);
invariant('provider event ID payload conflicts require manual review', strpos($payments, 'provider_event_conflict') !== false && strpos($payments, "'conflict'=>\$conflict") !== false);
invariant('capture finalization rejects unexpected intent states', strpos($payments, "status'] !== 'awaiting_capture'") !== false && strpos($payments, 'unexpected_capture_state') !== false);
invariant('legacy commission wallet writes are disabled by default', substr_count($commission, '!commissions_enabled()') >= 3);
invariant('admin requires a password hash', strpos($admin, 'ADMIN_PASSWORD_HASH') !== false && strpos($admin, 'password_verify') !== false);
invariant('legacy plaintext and MD5 login acceptance is removed', strpos($auth, 'md5($password)') === false && strpos($auth, 'hash_equals($stored, $password)') === false);
invariant('password reset and signed links have no secret fallback', strpos($mailer, 'upward-default-secret') === false);
invariant('browser analytics waits for affirmative consent', strpos($events, 'upw_consent=accepted') !== false);
invariant('server-side Meta forwarding waits for consent', strpos($tracking, "return 'skip:noconsent'") !== false);
invariant('email worker rechecks consent at delivery', strpos($mailer, 'recipient has no active consent') !== false);
invariant('email worker claims rows before delivery', strpos($mailer, "status='processing'") !== false && strpos($mailer, 'for update skip locked') !== false);
invariant('launch waitlist is deployed through a versioned migration', strpos($migration003, 'm_launch_waitlist') !== false && strpos($migration003, 'm_marketing_consent_events') !== false);
invariant('launch consent evidence stores a one-way IP hash', strpos($launch, "hash_hmac('sha256', client_ip()") !== false && strpos($migration003, 'ip_hash CHAR(64)') !== false);
invariant('canonical root loads the complete modern storefront', strpos($publicIndex, "require __DIR__.'/m/index.php'") !== false);
invariant('public homepage contains no pilot positioning', stripos($publicIndex, 'pilot') === false && stripos(contents($root, 'm/index.php'), 'pilot') === false);
invariant('legacy launch intake still requires affirmative email consent if reused', strpos($launch, "marketing_consent") !== false);

echo $fails === 0 ? "\nSECURITY INVARIANTS PASS\n" : "\n{$fails} SECURITY INVARIANT FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
