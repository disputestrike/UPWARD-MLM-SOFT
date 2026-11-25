<?php
declare(strict_types=1);

$hash1 = password_hash('operator-one-password', PASSWORD_BCRYPT, ['cost'=>4]);
$hash2 = password_hash('operator-two-password', PASSWORD_BCRYPT, ['cost'=>4]);
$config = json_encode([
    ['id'=>'finance-1','email'=>'finance1@example.test','password_hash'=>$hash1,'role'=>'finance'],
    ['id'=>'admin-2','email'=>'admin2@example.test','password_hash'=>$hash2,'role'=>'admin'],
], JSON_UNESCAPED_SLASHES);
putenv('APP_ENV=test');
putenv('ADMIN_OPERATORS_JSON='.$config);

require_once __DIR__.'/../m/admin/inc.php';

$fails = 0;
function admin_access_check(string $name, bool $condition): void {
    global $fails;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $fails++;
}

admin_access_check('valid named operator configuration loads', admin_operator_auth_configured());
$verified = admin_operator_verify('FINANCE1@example.test', 'operator-one-password');
admin_access_check(
    'operator authentication is email-normalized and password-hash verified',
    is_array($verified) && $verified['id'] === 'finance-1' && $verified['role'] === 'finance'
);
admin_access_check(
    'wrong operator password is rejected',
    admin_operator_verify('finance1@example.test', 'wrong-password') === null
);
admin_access_check(
    'malformed operator JSON fails closed',
    admin_operators_parse('{"broken":') === []
);
$duplicates = json_encode([
    ['id'=>'same','email'=>'one@example.test','password_hash'=>$hash1,'role'=>'finance'],
    ['id'=>'same','email'=>'two@example.test','password_hash'=>$hash2,'role'=>'admin'],
]);
admin_access_check(
    'duplicate operator identity invalidates the full configuration',
    admin_operators_parse((string)$duplicates) === []
);
admin_access_check(
    'viewer is limited to read-only dashboard and readiness',
    admin_operator_route_allowed('dashboard.php', 'viewer')
    && admin_operator_route_allowed('readiness.php', 'viewer')
    && !admin_operator_route_allowed('orders.php', 'viewer')
);
admin_access_check(
    'support can inspect orders and challenge safety queues but cannot open customer mutation routes',
    admin_operator_route_allowed('orders.php', 'support')
    && admin_operator_route_allowed('challenges.php', 'support')
    && !admin_operator_route_allowed('customers.php', 'support')
);
admin_access_check(
    'fulfilment cannot open finance',
    admin_operator_route_allowed('orders.php', 'fulfilment')
    && admin_operator_route_allowed('warehouse.php', 'fulfilment')
    && !admin_operator_route_allowed('finance.php', 'fulfilment')
);
admin_access_check(
    'stockist is warehouse-operational without finance or catalog access',
    admin_operator_route_allowed('warehouse.php', 'stockist')
    && admin_operator_route_allowed('orders.php', 'stockist')
    && !admin_operator_route_allowed('financial-actions.php', 'stockist')
    && !admin_operator_route_allowed('products.php', 'stockist')
);
admin_access_check(
    'finance can use maker-checker but cannot mutate catalog',
    admin_operator_route_allowed('financial-actions.php', 'finance')
    && admin_operator_route_allowed('payouts.php', 'finance')
    && admin_operator_route_allowed('compensation.php', 'finance')
    && admin_operator_route_allowed('manual-payments.php', 'finance')
    && admin_operator_route_allowed('reconciliation.php', 'finance')
    && !admin_operator_route_allowed('products.php', 'finance')
);
admin_access_check(
    'marketing is limited to aggregate CRM, challenge moderation, and readiness',
    admin_operator_route_allowed('crm.php', 'marketing')
    && admin_operator_route_allowed('challenges.php', 'marketing')
    && admin_operator_route_allowed('dashboard.php', 'marketing')
    && admin_operator_route_allowed('readiness.php', 'marketing')
    && !admin_operator_route_allowed('broadcast.php', 'marketing')
    && !admin_operator_route_allowed('leads.php', 'marketing')
    && !admin_operator_route_allowed('payouts.php', 'marketing')
);
admin_access_check(
    'admin can access all admin routes',
    admin_operator_route_allowed('products.php', 'admin')
    && admin_operator_route_allowed('financial-actions.php', 'admin')
);

/* ---- go-live audit 2026-11-12, #9: on the live site every admin sign-in needs an authenticator code ---- */
$secret = totp_generate_secret();
putenv('ADMIN_OPERATORS_JSON='.json_encode([
    ['id'=>'owner-1','email'=>'owner1@example.test','password_hash'=>$hash1,'role'=>'admin','totp_secret'=>strtolower(implode(' ', str_split($secret, 4)))],
    ['id'=>'finance-1','email'=>'finance1@example.test','password_hash'=>$hash2,'role'=>'finance'],
    ['id'=>'admin-3','email'=>'admin3@example.test','password_hash'=>$hash2,'role'=>'admin'],
], JSON_UNESCAPED_SLASHES));
$validCodes = [totp_code($secret, time() - 30), totp_code($secret), totp_code($secret, time() + 30)];
$wrongCode = '000000'; while (in_array($wrongCode, $validCodes, true)) $wrongCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
admin_access_check(
    'an ADMIN_OPERATORS_JSON operator with a totp_secret is refused on the password alone and on a wrong code',
    admin_operator_verify('owner1@example.test', 'operator-one-password') === null
    && admin_operator_verify('owner1@example.test', 'operator-one-password', $wrongCode) === null
);
$withCode = admin_operator_verify('owner1@example.test', 'operator-one-password', totp_code($secret));
admin_access_check(
    'the same operator signs in with the password and the code, and the secret does not travel with the operator',
    is_array($withCode) && $withCode['id'] === 'owner-1' && $withCode['mfa'] === true && !isset($withCode['totp_secret']) && !isset($withCode['password_hash'])
);
$passwordOnly = admin_operator_verify('finance1@example.test', 'operator-two-password');
admin_access_check(
    'an operator with no totp_secret still matches on the password, marked as a password-only sign-in',
    is_array($passwordOnly) && $passwordOnly['id'] === 'finance-1' && $passwordOnly['mfa'] === false
);
admin_access_check(
    'a totp_secret that is not a usable base32 secret invalidates the configuration',
    admin_operators_parse((string)json_encode([['id'=>'x','email'=>'x@example.test','password_hash'=>$hash1,'role'=>'admin','totp_secret'=>'not-a-secret!']])) === []
    && admin_operators_parse((string)json_encode([['id'=>'x','email'=>'x@example.test','password_hash'=>$hash1,'role'=>'admin','totp_secret'=>'ABCDEFGH']])) === []
);
$leak = false;
foreach (admin_operators() as $listed) if (isset($listed['totp_secret']) || isset($listed['password_hash'])) $leak = true;
$byId = admin_operator_by_id('owner-1');
admin_access_check('operator lists and lookups never carry a password hash or an authenticator secret', !$leak && is_array($byId) && !isset($byId['totp_secret']) && !isset($byId['password_hash']));
admin_access_check(
    'the launch checklist list names exactly the sign-ins that still work with a password alone',
    admin_password_only_signins() === ['finance1@example.test (ADMIN_OPERATORS_JSON, no totp_secret)', 'admin3@example.test (ADMIN_OPERATORS_JSON, no totp_secret)']
);
$session = static function (string $id, string $role, bool $mfa): void { $_SESSION = ['m_admin'=>true, 'm_admin_operator_id'=>$id, 'm_admin_role'=>$role, 'm_admin_mfa'=>$mfa]; if ($id === '') unset($_SESSION['m_admin_operator_id']); };
$session('admin-3', 'admin', false);
admin_access_check('outside production a password-only session keeps the whole admin (local and test sites are not locked)', admin_session_setup_only() === false);
putenv('APP_ENV=production');
admin_access_check(
    'in production a password-only admin opens Admin users and nothing else',
    admin_session_setup_only() === true && admin_setup_only_allows('admin-users.php') === true
    && admin_setup_only_allows('dashboard.php') === false && admin_setup_only_allows('orders.php') === false && admin_setup_only_allows('payouts.php') === false
);
$session('finance-1', 'finance', false);
admin_access_check('in production a password-only operator who cannot invite opens no page', admin_session_setup_only() === true && admin_setup_only_allows('admin-users.php') === false && admin_setup_only_allows('finance.php') === false);
$session('', 'legacy', false);
admin_access_check('in production the single shared password opens Admin users and nothing else', admin_session_setup_only() === true && admin_setup_only_allows('admin-users.php') === true && admin_setup_only_allows('products.php') === false);
$session('owner-1', 'admin', true);
admin_access_check('in production a sign-in with an authenticator code is not restricted', admin_session_setup_only() === false);
putenv('APP_ENV=test');
$_SESSION = [];
$loginPage = (string)file_get_contents(__DIR__.'/../m/admin/index.php');
$guardSource = (string)file_get_contents(__DIR__.'/../m/admin/inc.php');
admin_access_check(
    'the guard refuses every other page to a password-only session, and the sign-in page no longer says the code is for database users only',
    strpos($guardSource, 'if (admin_session_setup_only() && !admin_setup_only_allows($script))') !== false
    && strpos($loginPage, '(named database users)') === false && strpos($loginPage, "\$_SESSION['m_admin_mfa'] = !empty(\$operator['mfa']);") !== false
);
admin_access_check(
    'the Launch checklist has the authenticator row, red while any password-only sign-in exists',
    strpos((string)file_get_contents(__DIR__.'/../m/admin/launch.php'), "['Every admin sign-in needs an authenticator code', !\$passwordOnly,") !== false
);
/* #45: wrong attempts only are counted, per address and per email-on-that-address; no counter shared by everyone */
admin_access_check(
    'admin sign-in counts failed attempts only and has no counter shared by every visitor',
    strpos($loginPage, "'admin-login-email:'") === false
    && strpos($loginPage, "\$email !== '' ? 'admin-login-id:'.substr(hash('sha256', \$email.'|'.client_ip()), 0, 48) : ''") !== false
    && strpos($loginPage, 'rate_limit_blocked($addressKey, 5)') !== false
    && preg_match('/if \(\$waiting\) \{.*?\} else \{\s*rate_limit\(\$addressKey, 5, 900\);/s', $loginPage) === 1
);
/* #116: a code is good for one sign-in */
$step = totp_verify_step($secret, totp_code($secret));
admin_access_check('a valid code maps to its 30-second step and a wrong one to none', in_array($step, [intdiv(time(), 30), intdiv(time(), 30) - 1], true) && totp_verify_step($secret, $wrongCode) === null);

echo $fails === 0 ? "\nADMIN ACCESS PASS\n" : "\n{$fails} ADMIN ACCESS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
