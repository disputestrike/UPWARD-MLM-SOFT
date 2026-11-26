<?php
declare(strict_types=1);

/*
 * Who may see an order (audit 2026-10-18, gaps 4 and 9).
 *  - Gap 4: registration signs a customer in before the email is verified, so a customer matched to a guest's orders by
 *    email alone could read a stranger's orders, address and phone. Email matches now count only for a verified email.
 *  - Gap 9: any signed-in admin operator could open any invoice, even a viewer or marketing operator who is refused the
 *    orders page. Invoices now follow the orders-page permission.
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/reports.php';
require_once __DIR__.'/../m/admin/inc.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function oa(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }

$unverified = 'guest-unverified-oa@example.test';
$verified = 'guest-verified-oa@example.test';
$db->query("DELETE FROM m_email_verify WHERE email IN ('{$unverified}','{$verified}')");
$db->query("INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES ('{$unverified}','tok-oa-1',0,NOW(),NULL),('{$verified}','tok-oa-2',1,NOW(),NOW())");

/* a guest order (no user id) and a customer who registered later with the same email */
$guestOrder = static fn(string $email): array => ['user_id' => '', 'email' => $email];
$customer = static fn(string $email): array => ['user_id' => 'CUST-OA-'.md5($email), 'email' => $email];

oa('an unverified email does not prove the guest order is yours', customer_email_verified($unverified) === false
    && invoice_order_access_allowed($guestOrder($unverified), $customer($unverified), null, '') === false);
oa('a verified email does', customer_email_verified($verified) === true
    && invoice_order_access_allowed($guestOrder($verified), $customer($verified), null, '') === true);
oa('an address with no verification row is not verified', customer_email_verified('never-registered-oa@example.test') === false);
oa('an order placed while signed in still matches by user id, verified or not',
    invoice_order_access_allowed(['user_id' => 'CUST-OA-1', 'email' => $unverified], ['user_id' => 'CUST-OA-1', 'email' => $unverified], null, '') === true);
oa('the order and reorder pages require the verified email for an email match',
    strpos((string)file_get_contents(__DIR__.'/../m/order.php'), 'customer_email_verified($custEmail)') !== false
    && strpos((string)file_get_contents(__DIR__.'/../m/reorder.php'), 'customer_email_verified(') !== false
    && strpos((string)file_get_contents(__DIR__.'/../m/account.php'), "customer_email_verified((string)\$cu['email'])") !== false
    && strpos((string)file_get_contents(__DIR__.'/../m/review.php'), 'hash_equals($ownEmail, (string)$vEmail) && customer_email_verified($ownEmail)') !== false);

/* gap 9: the role decides, the same way it decides the orders page */
oa('a viewer operator cannot open invoices', invoice_operator_role_allowed('viewer') === false);
oa('a marketing operator cannot open invoices', invoice_operator_role_allowed('marketing') === false);
oa('support, fulfilment, finance and admin can', invoice_operator_role_allowed('support') && invoice_operator_role_allowed('fulfilment')
    && invoice_operator_role_allowed('finance') && invoice_operator_role_allowed('admin'));
oa('the single shared admin login keeps full access', invoice_operator_role_allowed('legacy') === true);

$db->query("DELETE FROM m_email_verify WHERE email IN ('{$unverified}','{$verified}')");

echo $failures === 0 ? "\nORDER ACCESS INTEGRATION PASS\n" : "\n{$failures} ORDER ACCESS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
