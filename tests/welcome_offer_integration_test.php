<?php
declare(strict_types=1);

/*
 * The customer-first copy and the welcome offer (real MySQL): every bottle has its outcome lines, every goal
 * its line, the WELCOME15 code exists and is refused once the email has bought, the switch value names the
 * code, the welcome and quiz emails carry the new voice, and the pages carry the new pieces.
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=welcome-ci-secret-at-least-32-characters-long-yes');
foreach (['WELCOME_OFFER_CODE', 'PROMOTIONS_ENABLED'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/facts.php';
require_once __DIR__.'/../m/inc/quiz_engine.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function wo_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
$root = dirname(__DIR__);
$src = static fn(string $p): string => (string)file_get_contents($root.'/'.$p);

/* ---------- the outcome lines ---------- */
$allOut = true; $allGoal = true; $words = [];
foreach (product_lineup() as $e) {
    $o = product_outcome($e['sku']);
    if ($o['promise'] === '' || $o['outcome'] === '' || $o['lead'] === '') $allOut = false;
    if (goal_line($e['goal']) === '') $allGoal = false;
    $words[] = $o['promise'].' '.$o['outcome'].' '.$o['lead'].' '.goal_line($e['goal']);
}
wo_check('every bottle in the lineup has a promise, an outcome and a lead', $allOut);
wo_check('every goal has its line', $allGoal);
$banned = ['cure', 'treat', 'diabet', 'hypertens', 'disease', 'cancer', 'clinically proven', 'lower your', 'reverse'];
$hit = ''; foreach ($words as $w) foreach ($banned as $b) if (stripos($w, $b) !== false) $hit = $b;
wo_check('no outcome line names a disease or a treatment', $hit === '');
wo_check('the lines are written to the person, not about the product', stripos(product_outcome('UPW-CELLIFEIQ-60')['promise'], 'feel') !== false && stripos(product_outcome('UPW-GLUCOSEMAX-60')['outcome'], 'steady') !== false);

/* ---------- the welcome code ---------- */
$promo = promo_lookup('WELCOME15');
wo_check('WELCOME15 exists, active, 15 percent, first order only, no banner label', $promo && (int)$promo['value'] === 15 && $promo['kind'] === 'percent' && (int)$promo['first_order_only'] === 1 && (string)$promo['label'] === '');
$seed = require __DIR__.'/../database/seed/ops.php';
wo_check('the switch value names the code and the seed agrees', ($seed['values']['WELCOME_OFFER_CODE'] ?? null) === 'WELCOME15' && ops_value('WELCOME_OFFER_CODE') === 'WELCOME15');
$offer = welcome_offer();
wo_check('the site offers that code', $offer && $offer['code'] === 'WELCOME15');
$db->query("DELETE FROM m_orders WHERE ref LIKE 'WO-TEST-%'");
wo_check('a new address may use it', !promo_first_order_blocked($promo, 'welcome-test@example.test'));
$db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel) VALUES ('WO-TEST-1','welcome-test@example.test','Welcome Test','paid','captured',30,30,1,'USD',NOW(),NOW(),'retail')");
wo_check('an address that has bought is refused', promo_first_order_blocked($promo, 'welcome-test@example.test'));
wo_check('a code without the flag is never refused', !promo_first_order_blocked(['first_order_only' => 0], 'welcome-test@example.test'));
wo_check('the bag and the checkout both enforce it', str_contains($src('m/inc/orders.php'), 'promo_first_order_blocked(') && str_contains($src('m/checkout.php'), 'promo_first_order_blocked('));
wo_check('the signup reply hands back the code and the pages ask for the email with the offer', str_contains($src('m/lead.php'), 'welcome_offer()') && str_contains($src('m/inc/footer.php'), 'welcome_offer()') && str_contains($src('m/quiz.php'), 'welcome_offer()'));

/* ---------- the emails ---------- */
[$subject, $html] = tpl_welcome('');
wo_check('the welcome email leads with the code', str_contains($html, 'WELCOME15') && str_contains($subject, '15%'));
$rec = quiz_recommend(['goal' => 'sugar', 'detail' => 'afternoon']);
[$qs, $qh] = tpl_quiz_followup(['goal' => 'sugar', 'detail' => 'afternoon', 'email' => 'welcome-test@example.test', 'id' => 1], $rec);
wo_check('the quiz follow-up leads with the promise and names the bottle', str_contains($qs, 'Steady sugar') && str_contains($qs, 'GlucoseMax') && str_contains($qh, 'mid-afternoon') && !str_contains($qh, 'nothing you do not need'));
wo_check('the quiz answers the objections without apologising', !str_contains($src('m/inc/quiz_engine.php'), 'we will not sell you a stack') && str_contains(quiz_recommend(['goal' => 'heart'])['why_primary'], 'Keep the blood moving'));

/* ---------- the pages ---------- */
wo_check('the header carries the trust strip and the welcome pill', str_contains($src('m/inc/header.php'), 'mk-trust') && str_contains($src('m/inc/header.php'), 'welcome_offer()'));
wo_check('the hero, the tiles and the goal chips speak the outcome lines', str_contains($src('m/index.php'), 'product_outcome(') && str_contains($src('m/inc/header.php'), 'goal_line(') && str_contains($src('m/inc/lib.php'), 'product_outcome('));
wo_check('the product page sells a supply ladder with Smartship first', str_contains($src('m/product.php'), 'id="ladder"') && str_contains($src('m/product.php'), 'Start my Smartship') && str_contains($src('m/product.php'), 'pd-reassure'));
/* the bag's nudge comes from routine_nudge() (inc/offers.php), which never promises a saving on a pack: tests/offers_integration_test.php */
wo_check('the bag says the next saving as an action', str_contains($src('m/cart.php'), 'routine_nudge($t)') && str_contains($src('m/inc/offers.php'), "'Add '.(int)\$next['need'].' more bottle'") && !str_contains($src('m/cart.php'), 'on everything in your bag'));
wo_check('the quiz result can be shown without an email', str_contains($src('m/quiz.php'), "name=\"skip\"") && str_contains($src('m/quiz.php'), 'Skip, just show my routine'));

/* ---------- clean up ---------- */
$db->query("DELETE FROM m_orders WHERE ref LIKE 'WO-TEST-%'");

echo $failures === 0 ? "\nWELCOME OFFER PASS\n" : "\n{$failures} WELCOME OFFER FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
