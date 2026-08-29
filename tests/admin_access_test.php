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

echo $fails === 0 ? "\nADMIN ACCESS PASS\n" : "\n{$fails} ADMIN ACCESS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
