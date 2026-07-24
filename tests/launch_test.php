<?php
declare(strict_types=1);

putenv('APP_ENV=test');
require_once dirname(__DIR__).'/m/inc/launch.php';

$failures = 0;
function launch_assert(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $failures++;
}

[$ok] = launch_validate([
    'email' => 'founder@example.com',
    'cohort_fit' => 'dfw_40_54',
    'routine_friction' => 'too_many_choices',
    'marketing_consent' => '1',
    'company' => '',
]);
launch_assert('qualified consented pilot request validates', $ok);

[$ok] = launch_validate([
    'email' => 'founder@example.com',
    'cohort_fit' => 'dfw_40_54',
    'routine_friction' => 'too_many_choices',
]);
launch_assert('missing affirmative marketing consent is rejected', !$ok);

[$ok] = launch_validate([
    'email' => 'founder@example.com',
    'cohort_fit' => 'not-an-option',
    'routine_friction' => 'too_many_choices',
    'marketing_consent' => '1',
]);
launch_assert('unknown cohort values are rejected', !$ok);

[$ok] = launch_validate([
    'email' => 'person@mailinator.com',
    'cohort_fit' => 'dfw_40_54',
    'routine_friction' => 'too_many_choices',
    'marketing_consent' => '1',
]);
launch_assert('disposable addresses are rejected', !$ok);

putenv('PUBLIC_PRODUCT_IDS=10, 10,6,invalid,0,-4');
launch_assert('catalog allowlist accepts explicitly approved ID', catalog_product_allowed(10));
launch_assert('catalog allowlist accepts the second approved ID', catalog_product_allowed(6));
launch_assert('catalog allowlist rejects an unapproved ID', !catalog_product_allowed(5));
launch_assert('catalog parser deduplicates and rejects malformed IDs', public_product_ids() === [10, 6]);
launch_assert('approved active priced product is sale-ready', catalog_product_row_available([
    'product_id' => 10, 'product_name' => 'Pilot Routine', 'status' => '1', 'price' => '44.00',
]));
launch_assert('approved but inactive product remains unavailable', !catalog_product_row_available([
    'product_id' => 10, 'product_name' => 'Pilot Routine', 'status' => '0', 'price' => '44.00',
]));
launch_assert('approved but unpriced product remains unavailable', !catalog_product_row_available([
    'product_id' => 10, 'product_name' => 'Pilot Routine', 'status' => '1', 'price' => '0.00',
]));

echo $failures === 0 ? "\nLAUNCH TESTS PASS\n" : "\n{$failures} LAUNCH TEST FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
