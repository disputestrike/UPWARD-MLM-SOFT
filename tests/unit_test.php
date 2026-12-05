<?php
/* Pure unit tests — no DB, no network. Run: php tests/unit_test.php  (exit 0 = pass)
   Covers the money-critical pure functions: tax_rate_for() and the tax math contract. */
error_reporting(E_ALL);
$FAILS = 0;
function check($name, $cond){ global $FAILS; echo ($cond ? "PASS" : "FAIL")." — $name\n"; if (!$cond) $FAILS++; }

/* tax_rate_for lives in m/inc/orders.php but pulls lib.php (session/db side effects are
   guarded for CLI). Define minimal esc() shim if lib fails to load in bare CI. */
/* Keep these tests off the database wherever they run. Inside the local Docker stack a database is
   attached, and the switches saved in it (Admin > Switches) would answer instead of the environment
   variables set below. An address nothing listens on makes db() return null at once, as in CI. */
foreach (['DB_URL', 'MYSQL_URL', 'DATABASE_URL'] as $dbUrlVar) putenv($dbUrlVar);
putenv('DB_HOST=127.0.0.1'); putenv('DB_PORT=1');
require_once __DIR__.'/../m/inc/orders.php';

putenv('TAX_STATE'); putenv('TAX_RATE');
check('tax: dormant by default (no env)', tax_rate_for('TX') === 0.0);

putenv('TAX_STATE=TX'); putenv('TAX_RATE=8.25');
check('tax: home state matches', abs(tax_rate_for('TX') - 8.25) < 0.0001);
check('tax: home state case-insensitive', abs(tax_rate_for('tx') - 8.25) < 0.0001);
check('tax: home state with whitespace', abs(tax_rate_for(' TX ') - 8.25) < 0.0001);
check('tax: other state untaxed', tax_rate_for('CA') === 0.0);
check('tax: empty state untaxed', tax_rate_for('') === 0.0);

putenv('TAX_STATE=TX'); putenv('TAX_RATE=0');
check('tax: zero rate = dormant', tax_rate_for('TX') === 0.0);
putenv('TAX_STATE'); putenv('TAX_RATE');

/* tax math contract: tax applies to the DISCOUNTED product total, never shipping */
$net = 100.00; $disc = 10.00; $rate = 8.25; $ship = 6.95;
$tax = round(max(0, $net - $disc) * $rate / 100, 2);
check('tax math: 8.25% of $90 = $7.43', abs($tax - 7.43) < 0.001);
$total = max(0, $net - $disc) + $ship + $tax;
check('tax math: total = net-disc+ship+tax', abs($total - 104.38) < 0.001);

putenv('CHECKOUT_ENABLED=1');
putenv('SHIPPING_FLAT_RATE');
putenv('FREE_SHIPPING_THRESHOLD');
putenv('FULFILLMENT_APPROVAL_REF');
putenv('PRICING_APPROVAL_REF');
check('commerce: checkout flag alone cannot activate without approved shipping and pricing', !checkout_enabled());
check('commerce: missing shipping config has no hidden default', shipping_flat_rate() === null && shipping_for_subtotal(50) === 0.0);
putenv('SHIPPING_FLAT_RATE=6.50');
putenv('FREE_SHIPPING_THRESHOLD=75');
putenv('FULFILLMENT_APPROVAL_REF=fulfillment-test');
putenv('PRICING_APPROVAL_REF=pricing-test');
check('commerce: complete explicit pricing configuration can satisfy the checkout helper', checkout_enabled());
check('commerce: explicit flat shipping is applied below threshold', abs(shipping_for_subtotal(44) - 6.50) < 0.001);
check('commerce: explicit threshold removes shipping at threshold', shipping_for_subtotal(75) === 0.0);
putenv('CHECKOUT_ENABLED');
putenv('SHIPPING_FLAT_RATE');
putenv('FREE_SHIPPING_THRESHOLD');
putenv('FULFILLMENT_APPROVAL_REF');
putenv('PRICING_APPROVAL_REF');

/* The Smartship saving is the percent saved in Admin > Pricing (pricing.customer_smartship_discount_percent); the
   SUBSCRIPTION_DISCOUNT_PERCENT server value is no longer read. No database here: the settings cache stands in. */
putenv('SUBSCRIPTIONS_ENABLED=1');
putenv('SUBSCRIPTION_DISCOUNT_PERCENT=12.5');
putenv('SUBSCRIPTION_APPROVAL_REF');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF');
$GLOBALS['upward_settings_cache'] = [];
check('subscription: flag alone cannot activate and has no discount default (the server value is not read)', !subscriptions_enabled() && subscription_discount_percent() === null);
putenv('SUBSCRIPTION_APPROVAL_REF=subscription-controls-test');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=subscription-pricing-test');
check('subscription: approvals without a saved Pricing percent stay off', !subscriptions_enabled());
$GLOBALS['upward_settings_cache'] = ['pricing.customer_smartship_discount_percent' => 12.5];
check('subscription: explicit approved 12.5% price is used', subscriptions_enabled() && abs(subscription_discount_rate() - 0.125) < 0.0001);
unset($GLOBALS['upward_settings_cache']);
putenv('SUBSCRIPTIONS_ENABLED');
putenv('SUBSCRIPTION_DISCOUNT_PERCENT');
putenv('SUBSCRIPTION_APPROVAL_REF');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF');

/* Commission/partner program fails closed without every explicit gate. */
if (function_exists('commission_rate') || @include_once __DIR__.'/../m/inc/commission.php') {
  putenv('COMMISSION_RATE');
  putenv('COMMISSIONS_ENABLED');
  putenv('PARTNER_PROGRAM_ENABLED');
  putenv('PARTNER_TERMS_VERSION');
  putenv('PARTNER_DISCLOSURE_VERSION');
  check('commission: default is zero', commission_rate() === 0.0);
  putenv('COMMISSION_RATE=0.2');
  check('commission: rate alone grants no entitlement', commission_rate() === 0.0);
  putenv('COMMISSIONS_ENABLED=1');
  putenv('PARTNER_PROGRAM_ENABLED=1');
  putenv('PARTNER_TERMS_VERSION=partner-2026-07');
  putenv('PARTNER_DISCLOSURE_VERSION=disclosure-2026-07');
  check('commission: fully gated configured rate is 20%', abs(commission_rate() - 0.2) < 0.0001);
  putenv('COMMISSION_RATE');
  putenv('COMMISSIONS_ENABLED');
  putenv('PARTNER_PROGRAM_ENABLED');
  putenv('PARTNER_TERMS_VERSION');
  putenv('PARTNER_DISCLOSURE_VERSION');
}

putenv('APP_SECRET=unit-test-secret-that-is-at-least-32-bytes');
$tokenA = unsub_token('Person@Example.com');
$tokenB = unsub_token('person@example.com');
check('unsubscribe token is full-length and email-normalized', strlen($tokenA) === 64 && hash_equals($tokenA, $tokenB));

$webhookKey = random_bytes(32);
putenv('RESEND_WEBHOOK_SECRET=whsec_'.base64_encode($webhookKey));
$webhookBody = '{"type":"email.delivered","data":{"email_id":"email_123"}}';
$webhookId = 'msg_unit_1';
$webhookTime = (string)time();
$webhookSig = base64_encode(hash_hmac('sha256', $webhookId.'.'.$webhookTime.'.'.$webhookBody, $webhookKey, true));
check('Resend webhook accepts a valid Svix signature', resend_webhook_signature_valid($webhookBody, $webhookId, $webhookTime, 'v1,'.$webhookSig, (int)$webhookTime));
check('Resend webhook rejects a changed payload', !resend_webhook_signature_valid($webhookBody.'x', $webhookId, $webhookTime, 'v1,'.$webhookSig, (int)$webhookTime));
check('Resend webhook rejects stale timestamps', !resend_webhook_signature_valid($webhookBody, $webhookId, $webhookTime, 'v1,'.$webhookSig, (int)$webhookTime + 301));
putenv('RESEND_WEBHOOK_SECRET');
putenv('APP_SECRET');

echo $FAILS === 0 ? "\nALL PASS\n" : "\n$FAILS FAILURE(S)\n";
exit($FAILS === 0 ? 0 : 1);
