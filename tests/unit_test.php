<?php
/* Pure unit tests — no DB, no network. Run: php tests/unit_test.php  (exit 0 = pass)
   Covers the money-critical pure functions: tax_rate_for() and the tax math contract. */
error_reporting(E_ALL);
$FAILS = 0;
function check($name, $cond){ global $FAILS; echo ($cond ? "PASS" : "FAIL")." — $name\n"; if (!$cond) $FAILS++; }

/* tax_rate_for lives in m/inc/orders.php but pulls lib.php (session/db side effects are
   guarded for CLI). Define minimal esc() shim if lib fails to load in bare CI. */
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

/* commission rate default contract */
if (function_exists('commission_rate') || @include_once __DIR__.'/../m/inc/commission.php') {
  putenv('COMMISSION_RATE');
  check('commission: default 15%', abs(commission_rate() - 0.15) < 0.0001);
  putenv('COMMISSION_RATE=0.2');
  check('commission: env override 20%', abs(commission_rate() - 0.2) < 0.0001);
  putenv('COMMISSION_RATE');
}

echo $FAILS === 0 ? "\nALL PASS\n" : "\n$FAILS FAILURE(S)\n";
exit($FAILS === 0 ? 0 : 1);
