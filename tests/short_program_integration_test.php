<?php
declare(strict_types=1);

/*
 * A bottle whose label sets a short program, against a real MySQL (go-live audit 2026-11-12). MaxDetox's label says no
 * more than 7 days, then 6 to 8 weeks before repeating; the site sold it as a daily thirty-day routine on monthly
 * Smartship. The label record now carries one 'program' field and every surface asks product_program() or
 * smartship_eligible(). This test holds the rendered product page, the cards, the quiz answers and every server path
 * that could start a Smartship to that rule, with a daily bottle beside it to show nothing else changed. It also holds
 * the rendered CellifeIQ page to the blend rule (an ingredient inside a blend never shows the blend's total as its own).
 * Second pass (reviewers, 2026-11-12): the whole quiz result as /m/quiz.php returns it, the reorder reminder, the llms.txt
 * line, the buy box without a supply ladder, and the quiz doses of the blend labels.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if ((string)getenv('APP_SECRET') === '') putenv('APP_SECRET=short-program-test-secret-at-least-32-bytes');
putenv('SUBSCRIPTIONS_ENABLED=1');
/* the Smartship saving is the Admin > Pricing percent saved below (pricing.customer_smartship_discount_percent) */
putenv('SUBSCRIPTION_APPROVAL_REF=test-short-program-approval');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=test-short-program-pricing');
putenv('COMMISSIONS_ENABLED=0');
/* Smartship is offered only where a renewal can be charged (smartship_offered(), go-live audit 2026-11-12 #87). These pages are
   rendered for a US visitor, and the United States renews only through PayPal saved payments (smartship_renewal_method()), so
   the test gives this run PayPal keys and a passed "Check PayPal saved payments" for them, and puts the setting back at the end.
   Nothing here calls PayPal. */
putenv('PAYPAL_CLIENT_ID=test-short-program-client');
putenv('PAYPAL_SECRET=test-short-program-secret');
putenv('PAYPAL_WEBHOOK_ID=WH-SHORT-PROGRAM');
putenv('PAYPAL_MERCHANT_ID=MERCHANT-SHORT-PROGRAM');
putenv('PAYPAL_ENV=sandbox');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/inc/drawer.php';
require_once __DIR__.'/../m/inc/line_cards.php';
require_once __DIR__.'/../m/inc/quiz_engine.php';
require_once __DIR__.'/../m/inc/mailer.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$spKeep = [];
foreach (['payments.paypal_vault_verified'] as $spKey) { $spRow = $db->query("SELECT value_json FROM m_settings WHERE setting_key='".$db->real_escape_string($spKey)."'"); $spVal = $spRow ? $spRow->fetch_row() : null; $spKeep[$spKey] = $spVal ? (string)$spVal[0] : null; }
setting_save($db, 'payments.paypal_vault_verified', ['at'=>gmdate('c'), 'env'=>'sandbox', 'client'=>substr(hash('sha256', 'test-short-program-client'), 0, 16)], 'short-program-test', 'fixture'); settings_all(true);
/* PayPal takes payments only while checkout is open, and checkout opens only with delivery prices: every seeded zone on for
   this run (a test before it may have switched them off), each put back as it was at the end */
$spZones = []; $spZr = $db->query('SELECT id,active FROM m_shipping_zones'); while ($spZr && ($spZone = $spZr->fetch_assoc())) $spZones[(int)$spZone['id']] = (int)$spZone['active'];
$db->query('UPDATE m_shipping_zones SET active=1');
register_shutdown_function(static function () use ($db, $spKeep, $spZones): void {
    foreach ($spKeep as $key => $json) {
        $k = $db->real_escape_string($key);
        if ($json === null) $db->query("DELETE FROM m_settings WHERE setting_key='{$k}'");
        else $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('{$k}','".$db->real_escape_string($json)."','short-program-test') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)");
    }
    foreach ($spZones as $zoneId => $active) $db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
});
$failures = 0;
function sp_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".($condition || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$condition) $failures++; }
function sp_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function sp_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }

/* ---- fixture: a short-program bottle, a daily bottle and the flagship with its blends, each on its real label by SKU */
const SP_CLEANSE = 930101; const SP_DAILY = 930102; const SP_FLAGSHIP = 930103;
sp_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) sp_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$ids = SP_CLEANSE.','.SP_DAILY.','.SP_FLAGSHIP;
$cleanup = static function () use ($db, $ids): void {
    $subs = "SELECT id FROM (SELECT id FROM m_subscriptions WHERE email LIKE 'short-program-%@example.test') s";
    foreach (["DELETE FROM m_subscription_items WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_audit WHERE subscription_id IN ({$subs})", "DELETE FROM m_subscriptions WHERE email LIKE 'short-program-%@example.test'",
              "DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref LIKE 'UP-SPTEST%') o)", "DELETE FROM m_orders WHERE ref LIKE 'UP-SPTEST%'",
              "DELETE FROM m_email_queue WHERE to_email LIKE 'short-program-%@example.test'", "DELETE FROM m_payment_authorizations WHERE email LIKE 'short-program-%@example.test'", "DELETE FROM m_marketing_consent_events WHERE email LIKE 'short-program-%@example.test'", "DELETE FROM m_crm_contacts WHERE email LIKE 'short-program-%@example.test'",
              "DELETE FROM m_quiz_answers WHERE email='' AND product_id IN ({$ids})", "DELETE FROM m_rate WHERE rkey='quiz_submit:198.51.100.11'",
              "DELETE FROM m_catalog_publications WHERE product_id IN ({$ids})", "DELETE FROM eshop_products WHERE product_id IN ({$ids})"] as $sql) @$db->query($sql);
};
$cleanup();
sp_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (".SP_CLEANSE.",'SPTEST Cleanse',35.78,30.00,25,25,50,'','A short cleanse.','Cleanse & Digestive Support','1','UPW-MAXDETOX-60',0,0,0),
 (".SP_DAILY.",'SPTEST Daily',30.00,25.00,25,25,50,'','A daily bottle.','Heart & Circulation','1','UPW-CARDIOFLOW-60',0,0,0),
 (".SP_FLAGSHIP.",'SPTEST Flagship',30.00,25.00,25,25,50,'','The flagship.','Antioxidant Support','1','UPW-CELLIFEIQ-60',0,0,0)");
if (function_exists('catalog_publications')) catalog_publications(true);
foreach (['pricing.customer_smartship_discount_percent' => 10, 'pricing.smartship_discount_percent' => 10] as $key => $value) setting_save($db, $key, $value, 'test-short-program', 'short program integration fixture');
/* a United States Smartship renews through a saved PayPal: the account-page buyer and the order buyer each have one */
sp_sql($db, "INSERT INTO m_payment_authorizations (provider,email,user_id,authorization_code,signature,channel,currency,reusable,status,last_used_at) VALUES
 ('paypal','short-program-buyer@example.test','SP-BUYER','SPVAULTBUYER','SPCUSTOMER1','paypal','USD',1,'active',NOW()),
 ('paypal','short-program-order@example.test','SP-ORDER-2','SPVAULTORDER2','SPCUSTOMER2','paypal','USD',1,'active',NOW())");

$cleanse = product(SP_CLEANSE); $daily = product(SP_DAILY);
sp_check('the fixture: Smartship is switched on and offered in the United States, and the two bottles read their real labels by SKU', subscriptions_enabled() && smartship_offered(country_get('US')) && $cleanse && $daily && facts_sku($cleanse) === 'UPW-MAXDETOX-60' && facts_sku($daily) === 'UPW-CARDIOFLOW-60',
    'PayPal: '.(payment_paypal_unavailable_reason() ?: 'ready').', saved payments check: '.paypal_vault_check_state());
sp_check('one helper: the cleanse is a short program and not eligible for Smartship; the daily bottle is the opposite', product_program($cleanse) !== null && !smartship_eligible($cleanse) && product_program($daily) === null && smartship_eligible($daily));

/* ---- the product page, rendered in a child process as a visitor gets it */
$runner = sys_get_temp_dir().'/short_program_page_'.getmypid().'.php';
file_put_contents($runner, '<?php $_GET = json_decode((string)getenv("SP_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/product.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; $_SERVER["HTTP_HOST"] = "upward.test"; require (string)getenv("SP_SCRIPT");');
function sp_page(int $id, string $script = 'product.php'): string { global $runner; putenv('SP_SCRIPT='.dirname(__DIR__).'/m/'.$script); putenv('SP_GET='.json_encode($id > 0 ? ['id' => $id] : [])); $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); return implode("\n", $out); }
function sp_between(string $html, string $from, string $to): string { $a = strpos($html, $from); if ($a === false) return ''; $b = strpos($html, $to, $a + strlen($from)); return $b === false ? substr($html, $a) : substr($html, $a, $b - $a); }

$page = sp_page(SP_CLEANSE);
$buy = sp_between($page, '<h1>SPTEST Cleanse</h1>', '</div></section>');   /* the buy column: the hero ends at its section (the story, comparison and facts follow) */
$howto = sp_between($page, 'class="pd-howto"', '</section>');
sp_check('the short-program page renders', $buy !== '' && $howto !== '' && strpos($page, 'Fatal error') === false && strpos($page, 'Warning:') === false, substr($page, 0, 300));
sp_check('its buy box states the program where a daily bottle states its price per day', strpos($buy, 'A program of up to 7 days') !== false && strpos($buy, 'then at least 6 to 8 weeks before repeating') !== false && strpos($buy, ' a day') === false);
sp_check('it has no supply ladder: a plain quantity field, no days, no "Choose your supply", "Most chosen" or "Best value"', strpos($buy, 'class="days"') === false && preg_match('/\b(30|60|90) days\b/', $buy) !== 1
    && strpos($buy, 'id="ladder"') === false && strpos($buy, 'Choose your supply') === false && strpos($buy, 'Most chosen') === false && strpos($buy, 'Best value') === false && strpos($buy, '<input id="qty" type="number" name="qty" value="1"') !== false);
sp_check('nothing under it builds a routine around it: the other bottles are shown as the line, with no "Pairs well with"', strpos($page, 'Build a routine') === false && strpos($page, 'Bottles that go with this one') === false && strpos($page, 'Complete your routine') === false
    && strpos($page, 'Pairs well with') === false && strpos($page, '<h2 class="h2">Other bottles in the line</h2>') !== false);
sp_check('one-time purchase is its only choice: no Smartship option, button or price anywhere on the page', stripos($page, 'smartship') === false && strpos($buy, 'name="sub" value="1"') === false && strpos($buy, '<input type="hidden" name="sub" value="0">') !== false && strpos($buy, '>Add to bag</button>') !== false);
sp_check('the guarantee is worded as a guarantee, not as thirty days of use', strpos($buy, 'class="pd-guar"') !== false && strpos($buy, '<b>30-day money-back guarantee.</b>') !== false && strpos($page, 'Try SPTEST Cleanse for') === false);
sp_check('its steps are the label\'s: the dose, stop after 7 days, wait 6 to 8 weeks', strpos($howto, 'A short program: no more than 7 days at a time.') !== false && strpos($howto, '1. Take 1 to 2 capsules at bedtime with 8 ounces of water') !== false
    && strpos($howto, '2. Stop after 7 days') !== false && strpos($howto, '3. Wait 6 to 8 weeks before repeating') !== false && strpos($howto, 'Take for no more than 7 days continuously') !== false);
sp_check('no daily-routine or thirty-day step is left on it', strpos($page, 'Thirty days') === false && strpos($page, 'Give it 30 days') === false && strpos($page, 'Give it thirty days') === false && strpos($page, 'Same time every day') === false && strpos($page, 'class="expect-steps"') === false && strpos($page, '2 capsules daily with food') === false);
sp_check('the label\'s schedule is given once, in its own section, and "Good to know" no longer repeats it', strpos($page, 'A short program: no more than') !== false && strpos($page, 'Good to know') === false);
sp_check('the sticky bar carries no "a day"', strpos(sp_between($page, 'id="pdSticky"', '</div>'), ' a day') === false && strpos(sp_between($page, 'id="pdSticky"', '</div>'), 'SPTEST Cleanse') !== false);

$dailyPage = sp_page(SP_DAILY);
$dailyBuy = sp_between($dailyPage, '<h1>SPTEST Daily</h1>', '</div></section>');
sp_check('a daily bottle keeps its page: per-day price, Smartship first, the thirty-day steps', strpos($dailyBuy, '$1.00 a day') !== false && strpos($dailyBuy, 'Smartship, delivered every '.smartship_interval_days().' days') !== false && strpos($dailyBuy, 'Subscribe &amp; save 10%') !== false && strpos($dailyBuy, 'name="sub" value="1" checked') !== false
    && strpos($dailyBuy, 'Start my Smartship') !== false && strpos($dailyBuy, 'class="pd-guar"') !== false && strpos($dailyBuy, '<b>30-day money-back guarantee.</b>') !== false && strpos($dailyPage, 'Three steps. Thirty days.') === false && strpos($dailyPage, 'Your first thirty days, step by step.') !== false
    && strpos($dailyPage, '<tr><td>Every ingredient with its amount</td><td class="y">Printed, line by line</td>') !== false && strpos($dailyPage, 'Smartship: skip, pause or cancel in one tap') !== false);
sp_check('a daily bottle keeps its supply ladder and the strip under it', strpos($dailyBuy, 'Choose your supply') !== false && strpos($dailyBuy, 'Most chosen') === false && strpos($dailyBuy, 'Best value') !== false && strpos($dailyBuy, '<span class="days">30 days</span>') !== false
    && strpos($dailyPage, 'Build a routine') !== false && strpos($dailyPage, 'Bottles that go with this one') !== false);

$flagPage = sp_page(SP_FLAGSHIP);
$cards = sp_between($flagPage, 'aria-label="Ingredient highlights"', 'class="pd-facts-grid"');
sp_check('the flagship page: no highlight card shows 465 mg (a blend total) as glutathione\'s amount', $cards !== '' && strpos($cards, '<span class="hl-amt">') === false && strpos($cards, 'Glutathione (Opitac® + Emothion®)</b></div><span class="hl-amt hl-in" style="white-space:normal">In the 465 mg Tri-Glutathione Antioxidant Blend</span>') !== false);
sp_check('the flagship page: the comparison row is true of a label with blends', strpos($flagPage, '<tr><td>Every ingredient named</td><td class="y">Printed on the label, each blend with its total</td><td>Varies</td></tr>') !== false && strpos($flagPage, 'Printed, line by line') === false && strpos($flagPage, 'Every ingredient with its amount') === false);
sp_check('a bottle with nothing to add after its lead prints no filler line about a review still to come', strpos($page.$dailyPage.$flagPage, 'label and claims review') === false && strpos($page, '<details class="pd-more"') !== false);
/* llms.txt, the list AI tools read first: the one line for a short-program bottle carries the label's limit */
$llms = sp_page(0, 'llms.php'); $llmsLine = static function (string $name) use ($llms): string { foreach (explode("\n", $llms) as $ln) if (strpos($ln, '- ['.$name.'](') === 0) return $ln; return ''; };
sp_check('llms.txt gives a short-program bottle its limit instead of a count of servings, and a daily bottle its servings', strpos($llmsLine('MaxDetox'), '60 capsules. Take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating.') !== false
    && strpos($llmsLine('MaxDetox'), 'servings') === false && strpos($llmsLine('CardioFlow'), '60 capsules, 30 servings.') !== false, $llmsLine('MaxDetox'));
@unlink($runner);

/* ---- cards and quiz answers, in this process */
ob_start(); pcard($cleanse); $cleanseCard = (string)ob_get_clean();
ob_start(); pcard($daily); $dailyCard = (string)ob_get_clean();
sp_check('the shop card of a short-program bottle has no per-day price; a daily bottle\'s has', strpos($cleanseCard, 'SPTEST Cleanse') !== false && strpos($cleanseCard, 'class="pday"') === false && strpos($cleanseCard, ' a day') === false && strpos($dailyCard, '<div class="pday">$1.00 a day</div>') !== false);
[$liveLine] = line_live_bottles([['row' => $cleanse, 'entry' => product_lineup_entry($cleanse)], ['row' => $daily, 'entry' => product_lineup_entry($daily)]]);
$bySku = []; foreach ($liveLine as $x) $bySku[$x['sku']] = $x;
$cleanseFeat = line_feature_card_html($bySku['UPW-MAXDETOX-60'], false, 'USD'); $dailyFeat = line_feature_card_html($bySku['UPW-CARDIOFLOW-60'], false, 'USD');
sp_check('the detailed line card shows the program instead of a per-day price and days of supply', (float)$bySku['UPW-MAXDETOX-60']['perDay'] === 0.0 && strpos($cleanseFeat, ' a day') === false && strpos($cleanseFeat, '-day supply') === false && strpos($cleanseFeat, 'program of up to 7 days') !== false
    && strpos($dailyFeat, ' a day') !== false && strpos($dailyFeat, '30-day supply') !== false);
$recCleanse = ['entry' => ['name' => 'SPTEST Cleanse'], 'primary' => $cleanse, 'facts' => supplement_facts('UPW-MAXDETOX-60'), 'doses' => [['Cascara sagrada', '35 mg']], 'saving' => '', 'money_back' => '30-day money-back guarantee'];
$recDaily = ['entry' => ['name' => 'SPTEST Daily'], 'primary' => $daily, 'facts' => supplement_facts('UPW-CARDIOFLOW-60'), 'doses' => [['Nattokinase', '2,000 FU']], 'saving' => '', 'money_back' => '30-day money-back guarantee'];
$quizBad = [];
foreach (['notsure', 'price', 'pills', 'forget', 'new'] as $o) { [$h, $p] = quiz_objection_answer($o, $recCleanse); if ($h === '' || strlen($p) < 40) $quizBad[] = $o.': empty'; foreach (['Smartship', 'every day', '30 days', ' a day', 'Try it for'] as $bad) if (stripos($p, $bad) !== false) $quizBad[] = $o.': '.$bad; }
sp_check('the quiz answers for a short-program bottle give the label\'s schedule: no Smartship, no "every day", no thirty days, no per-day price', !$quizBad
    && strpos(quiz_objection_answer('forget', $recCleanse)[1], 'no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating') !== false, implode(' | ', $quizBad));
sp_check('the quiz answers for a daily bottle are as before', strpos(quiz_objection_answer('forget', $recDaily)[1], 'Smartship delivers every '.smartship_interval_days().' days') !== false && strpos(quiz_objection_answer('price', $recDaily)[1], 'works out at $1.00 a day') !== false && strpos(quiz_objection_answer('new', $recDaily)[1], 'for 30 days') !== false);

/* ---- the whole quiz result (reviewers, 2026-11-12): the answer above was right while the lines around it still sold a
   thirty-day routine. /m/quiz.php is posted to in a child process and every sentence it returns is held to the label. */
$quizRunner = sys_get_temp_dir().'/short_program_quiz_'.getmypid().'.php';
file_put_contents($quizRunner, '<?php $_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["REQUEST_URI"] = "/m/quiz.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.11"; $_SERVER["HTTP_HOST"] = "upward.test";'
    .' require dirname((string)getenv("SP_SCRIPT"))."/inc/auth.php"; $_SESSION["m_csrf"] = "sp-token"; $_POST = (json_decode((string)getenv("SP_POST"), true) ?: []) + ["csrf" => "sp-token", "skip" => "1"];'
    .' require (string)getenv("SP_SCRIPT");');
function sp_quiz(array $post): array {
    global $quizRunner; putenv('SP_SCRIPT='.dirname(__DIR__).'/m/quiz.php'); putenv('SP_POST='.json_encode($post));
    $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($quizRunner).' 2>&1', $out); $raw = implode("\n", $out); $json = json_decode($raw, true);
    return is_array($json) ? $json + ['raw' => $raw] : ['ok' => false, 'raw' => $raw];
}
$rule = 'Take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating.';
$qz = sp_quiz(['goal' => 'cleanse', 'detail' => 'morning', 'outcome' => 'routine', 'tried' => 'nothing', 'objection' => 'forget', 'start' => 'routine', 'who' => 'me']);
$said = ['echo' => (string)($qz['echo'] ?? ''), 'why' => (string)($qz['primary']['why'] ?? ''), 'pair' => (string)($qz['pair']['why'] ?? ''), 'answer' => (string)($qz['objection_p'] ?? '')];
$quizBad = [];
foreach ($said as $part => $text) { if ($text === '') $quizBad[] = $part.': empty'; foreach (['30 days', 'thirty days', 'every morning', 'every day', 'routine', 'take beside', 'every order', 'Smartship', ' a day'] as $bad) if (stripos($text, $bad) !== false) $quizBad[] = $part.': '.$bad; }
sp_check('the quiz result for a short-program bottle is posted back as a short program, with no per-day price', ($qz['ok'] ?? null) === true && ($qz['program'] ?? null) === true && (int)($qz['primary']['id'] ?? 0) === SP_CLEANSE && (string)($qz['primary']['per_day'] ?? 'x') === '', substr((string)$qz['raw'], 0, 300));
sp_check('no line of it sells a thirty-day routine: not the echo, the reason, the pair line or the answer', !$quizBad, implode(' | ', $quizBad));
sp_check('the echo and the reason give the label\'s schedule instead', $said['echo'] === 'You told us bloating and sluggish digestion. One bottle is built for that, as a short program. '.$rule
    && substr($said['why'], -strlen($rule)) === $rule && strpos($said['why'], 'is the one bottle built for bloating and sluggish digestion. On the label: Psyllium husk 200 mg, Cascara sagrada 35 mg, Fennel seed 380 mg.') !== false, json_encode($said));
sp_check('the pair is a separate bottle, and the saving is on the order', strpos($said['pair'], ' is a separate bottle with its own label and directions. Two bottles together save') !== false && substr($said['pair'], -14) === ' on the order.', $said['pair']);
$quizPage = (string)file_get_contents(dirname(__DIR__).'/m/quiz.php');
sp_check('the result page titles it without "routine" and its button reads "Add to bag"', strpos($quizPage, "(d.program ? ' match' : ' routine')") !== false && strpos($quizPage, "(d.program ? 'Add to bag' : 'Add my routine to bag')") !== false && strpos($quizPage, "'program'=>!empty(\$rec['program'])") !== false);
$qzFlag = sp_quiz(['goal' => 'cellular', 'detail' => 'week', 'outcome' => 'myself', 'tried' => 'nothing', 'objection' => 'notsure', 'start' => 'one', 'who' => 'me']);
sp_check('the quiz card of a blend label lists each ingredient in its named blend, never with an amount of its own and never a bare "in the blend"',
    ($qzFlag['primary']['doses'] ?? null) === [['Glutathione (Opitac® + Emothion®)', 'in the 465 mg Tri-Glutathione Antioxidant Blend'], ['NMN', 'in the 455 mg NAD+ StemGen Blend'], ['N-Acetyl-L-Cysteine (NAC)', 'in the 465 mg Tri-Glutathione Antioxidant Blend']]
    && strpos((string)$qzFlag['raw'], 'in the blend') === false, substr((string)$qzFlag['raw'], 0, 400));
sp_check('its "not sure" answer does not say the label prints "the amounts the published research used"; a daily result keeps its thirty-day echo', strpos((string)($qzFlag['objection_p'] ?? ''), 'amounts the published research used') === false
    && strpos((string)($qzFlag['objection_p'] ?? ''), 'Clinically studied ingredients, every one named on the label.') === 0 && strpos((string)($qzFlag['objection_p'] ?? ''), ' in the 465 mg Tri-Glutathione Antioxidant Blend') !== false
    && strpos((string)($qzFlag['objection_p'] ?? ''), 'The ingredient guide covers each one and links the published research.') !== false
    && ($qzFlag['program'] ?? null) === false && strpos((string)($qzFlag['echo'] ?? ''), 'In 30 days you want to feel more like yourself.') !== false, (string)($qzFlag['objection_p'] ?? ''));
@unlink($quizRunner);
/* the same rules in this process, for the labels and pairs the fixture does not put on sale */
$recThrive = quiz_recommend(['goal' => 'daily', 'detail' => 'skip']); $recHeart = quiz_recommend(['goal' => 'heart', 'detail' => 'stairs']);
sp_check('a blend that is a call-out in its own right keeps its printed total (Thrive, 210 mg), and that label makes no research-amount claim either', ($recThrive['doses'][2] ?? null) === ['42-fruit & vegetable blend', '210 mg']
    && strpos(quiz_objection_answer('notsure', $recThrive)[1], 'amounts the published research used') === false && strpos(quiz_objection_answer('notsure', $recThrive)[1], '42-fruit & vegetable blend 210 mg') !== false);
sp_check('a label with no blend leads its answer with the science and its own printed doses, and keeps its reason as before', strpos(quiz_objection_answer('notsure', $recHeart)[1], 'CardioFlow leads with Nattokinase 2,000 FU') !== false && strpos(quiz_objection_answer('notsure', $recHeart)[1], 'Clinically studied ingredients, every one named on the label.') === 0
    && strpos($recHeart['why_primary'], 'the kind that shows up on stairs and walks') !== false && substr($recHeart['why_primary'], -32) === 'One job, every ingredient named.' && $recHeart['program'] === null);
sp_check('two daily bottles are still paired as before', $recHeart['pair'] !== null && (int)$recHeart['pair']['product_id'] === SP_FLAGSHIP && strpos($recHeart['why_pair'], 'SPTEST Flagship is the bottle people most often take beside CardioFlow.') !== false && substr($recHeart['why_pair'], -16) === ' on every order.', (string)$recHeart['why_pair']);
sp_sql($db, "UPDATE eshop_products SET status='0' WHERE product_id=".SP_FLAGSHIP);
$recBeside = quiz_recommend(['goal' => 'heart', 'detail' => 'stairs']);
sp_sql($db, "UPDATE eshop_products SET status='1' WHERE product_id=".SP_FLAGSHIP);
sp_check('a short-program bottle offered as the pair is not "taken beside" a daily bottle either', $recBeside['pair'] !== null && (int)$recBeside['pair']['product_id'] === SP_CLEANSE && strpos($recBeside['why_pair'], 'take beside') === false && strpos($recBeside['why_pair'], 'every order') === false
    && strpos($recBeside['why_pair'], 'SPTEST Cleanse is a separate bottle with its own label and directions.') !== false, (string)$recBeside['why_pair']);

/* ---- the server: /m/add.php in a child process with its own session, as a hand-made request would reach it */
$addRunner = sys_get_temp_dir().'/short_program_add_'.getmypid().'.php';
file_put_contents($addRunner, '<?php $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/add.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; $_SERVER["HTTP_HOST"] = "upward.test";'
    .' require dirname((string)getenv("SP_SCRIPT"))."/inc/auth.php"; foreach ((json_decode((string)getenv("SP_SESSION"), true) ?: []) as $k => $v) $_SESSION[$k] = $v; $_SESSION["m_csrf"] = "sp-token";'
    .' $_GET = json_decode((string)getenv("SP_GET"), true) ?: [];'
    .' register_shutdown_function(static function () { echo "\nSP_STATE=".json_encode(["mcart" => $_SESSION["mcart"] ?? [], "msub" => $_SESSION["msub"] ?? [], "refused" => $_SESSION["msub_refused"]["id"] ?? 0]); });'
    .' require (string)getenv("SP_SCRIPT");');
function sp_add(array $get, array $session = []): array {
    global $addRunner; putenv('SP_SCRIPT='.dirname(__DIR__).'/m/add.php'); putenv('SP_GET='.json_encode($get)); putenv('SP_SESSION='.json_encode($session));
    $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($addRunner).' 2>&1', $out); $raw = implode("\n", $out);
    $pos = strrpos($raw, 'SP_STATE='); $state = $pos === false ? null : json_decode(substr($raw, $pos + 9), true);
    return ['raw' => $raw, 'body' => $pos === false ? $raw : trim(substr($raw, 0, $pos)), 'state' => is_array($state) ? $state : ['mcart' => null, 'msub' => null, 'refused' => null]];
}
$refused = sp_add(['id' => SP_CLEANSE, 'qty' => 1, 'sub' => '1', 't' => 'sp-token']);
sp_check('a Smartship add of a short-program bottle is refused: nothing in the bag, no Smartship line, the refusal remembered for its page', $refused['state']['mcart'] === [] && $refused['state']['msub'] === [] && (int)$refused['state']['refused'] === SP_CLEANSE, $refused['raw']);
$refusedAjax = sp_add(['id' => SP_CLEANSE, 'qty' => 2, 'sub' => '1', 't' => 'sp-token', 'ajax' => 1]);
$refusedJson = json_decode($refusedAjax['body'], true);
sp_check('the same request through the bag drawer is refused in plain words', $refusedAjax['state']['mcart'] === [] && is_array($refusedJson) && ($refusedJson['ok'] ?? null) === false && (int)($refusedJson['count'] ?? -1) === 0
    && strpos((string)($refusedJson['message'] ?? ''), 'SPTEST Cleanse is not sent on Smartship. Its label sets a short program: take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating. Nothing was added to your bag.') === 0, $refusedAjax['raw']);
$inBag = sp_add(['id' => SP_CLEANSE, 'qty' => 1, 'sub' => '1', 't' => 'sp-token'], ['mcart' => [SP_CLEANSE => 1], 'msub' => [SP_CLEANSE => 1]]);
sp_check('a line already in the bag cannot be switched to Smartship, and a Smartship choice left on it is cleared', $inBag['state']['mcart'] == [SP_CLEANSE => 1] && $inBag['state']['msub'] === []);
$plain = sp_add(['id' => SP_CLEANSE, 'qty' => 1, 't' => 'sp-token'], ['msub' => [SP_CLEANSE => 1]]);
sp_check('a one-time add of it works, and clears a Smartship choice kept from before', $plain['state']['mcart'] == [SP_CLEANSE => 1] && $plain['state']['msub'] === [] && (int)$plain['state']['refused'] === 0, $plain['raw']);
$dailySub = sp_add(['id' => SP_DAILY, 'qty' => 1, 'sub' => '1', 't' => 'sp-token']);
sp_check('a daily bottle still goes on Smartship from the same request', $dailySub['state']['mcart'] == [SP_DAILY => 1] && $dailySub['state']['msub'] == [SP_DAILY => 1], $dailySub['raw']);
@unlink($addRunner);

/* ---- the bag, the checkout totals and the drawer: a Smartship line that reached the session some other way */
$_SESSION['mcart'] = [SP_CLEANSE => 1, SP_DAILY => 1];
$_SESSION['msub'] = [SP_CLEANSE => 1, SP_DAILY => 1];
unset($_SESSION['msub_dropped']);
$t = cart_compute();
$line = []; foreach ($t['items'] as $it) $line[(int)$it['product_id']] = $it;
sp_check('the bag prices it as a one-time line and keeps the daily bottle on Smartship', (int)($line[SP_CLEANSE]['sub'] ?? -1) === 0 && (int)($line[SP_DAILY]['sub'] ?? -1) === 1 && (float)$t['savings'] > 0
    && abs((float)$t['savings'] - round((float)$line[SP_DAILY]['price'] * 0.10, 2)) < 0.011 && (string)$line[SP_CLEANSE]['price_channel'] !== (string)$line[SP_DAILY]['price_channel'], json_encode([$t['savings'], $line]));
sp_check('the Smartship choice is gone from the session, so the checkout and the order see a one-time line', !isset($_SESSION['msub'][SP_CLEANSE]) && isset($_SESSION['msub'][SP_DAILY]));
$note = smartship_bag_note();   /* read before the drawer is drawn: the drawer shows this note too, and showing it uses it up */
$drawer = cart_drawer_html();
sp_check('the drawer shows it without a Smartship tag', strpos(sp_between($drawer, 'SPTEST Cleanse</b>', '</div>'), 'Smartship') === false && strpos(sp_between($drawer, 'SPTEST Daily</b>', '</div>'), 'Smartship') !== false);
sp_check('the bag says so once, in plain words', strpos($note, 'SPTEST Cleanse is not sent on Smartship. Its label sets a short program: take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating. It is in your bag as a one-time purchase.') === 0 && smartship_bag_note() === '', $note);
$_SESSION['mcart'] = []; $_SESSION['msub'] = [];
/* the bag page itself, in a child process whose session carries the Smartship choice (as a reorder of an old order would) */
$bagRunner = sys_get_temp_dir().'/short_program_bag_'.getmypid().'.php';
file_put_contents($bagRunner, '<?php $_GET = []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/cart.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; $_SERVER["HTTP_HOST"] = "upward.test";'
    .' require dirname((string)getenv("SP_SCRIPT"))."/inc/auth.php"; foreach ((json_decode((string)getenv("SP_SESSION"), true) ?: []) as $k => $v) $_SESSION[$k] = $v; require (string)getenv("SP_SCRIPT");');
putenv('SP_SCRIPT='.dirname(__DIR__).'/m/cart.php'); putenv('SP_SESSION='.json_encode(['mcart' => [SP_CLEANSE => 1, SP_DAILY => 1], 'msub' => [SP_CLEANSE => 1, SP_DAILY => 1]]));
$out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($bagRunner).' 2>&1', $out); $bagPage = implode("
", $out);
@unlink($bagRunner);
$cleanseLine = sp_between($bagPage, '<div class="nm">SPTEST Cleanse</div>', '<div class="pr">'); $dailyLine = sp_between($bagPage, '<div class="nm">SPTEST Daily</div>', '<div class="pr">');
sp_check('the bag page shows it as a one-time line, keeps the daily bottle on Smartship, and prints the message', $cleanseLine !== '' && strpos($cleanseLine, 'Smartship') === false && strpos($dailyLine, 'Smartship') !== false
    && strpos($bagPage, 'SPTEST Cleanse is not sent on Smartship. Its label sets a short program: take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating. It is in your bag as a one-time purchase.') !== false, substr($bagPage, 0, 300));

/* ---- a Smartship made or changed on the account page */
$actor = ['owner_kind' => 'customer', 'user_id' => 'SP-BUYER', 'email' => 'short-program-buyer@example.test', 'name' => 'Short Program Buyer'];
$profile = ['name' => 'Short Program Buyer', 'phone' => '2145550100', 'address' => '1 Test Way'];
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$no = smartship_create($db, $actor, [['product_id' => SP_CLEANSE, 'qty' => 1]], 'paypal', $tomorrow, $profile);
$mixed = smartship_create($db, $actor, [['product_id' => SP_DAILY, 'qty' => 1], ['product_id' => SP_CLEANSE, 'qty' => 1]], 'paypal', $tomorrow, $profile);
sp_check('a Smartship cannot be made with a short-program bottle, alone or beside another, and says why', empty($no['ok']) && empty($mixed['ok']) && strpos((string)$no['message'], 'SPTEST Cleanse is not sent on Smartship.') === 0 && strpos((string)$no['message'], 'Order it one-time from its product page.') !== false
    && (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE email='short-program-buyer@example.test'") === 0, json_encode([$no, $mixed]));
$yes = smartship_create($db, $actor, [['product_id' => SP_DAILY, 'qty' => 1]], 'paypal', $tomorrow, $profile);
$sid = (int)($yes['id'] ?? 0);
sp_check('a Smartship with a daily bottle is made as before', !empty($yes['ok']) && $sid > 0, json_encode($yes));
$change = smartship_change_items($db, $sid, $actor, [['product_id' => SP_CLEANSE, 'qty' => 1]]);
sp_check('an existing Smartship cannot be changed to carry it', empty($change['ok']) && strpos((string)$change['message'], 'SPTEST Cleanse is not sent on Smartship.') === 0 && (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscription_items WHERE subscription_id={$sid} AND product_id=".SP_CLEANSE) === 0
    && (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscription_items WHERE subscription_id={$sid} AND product_id=".SP_DAILY) === 1, json_encode($change));

/* ---- a renewal never ships it, even from a Smartship row written before this rule */
sp_sql($db, "INSERT INTO m_subscription_items (subscription_id,product_id,qty) VALUES ({$sid},".SP_CLEANSE.",1)");
$totals = smartship_build_totals($db, smartship_subscription($db, $sid));
sp_check('a renewal leaves it out of the order it builds', array_map('intval', array_column($totals['items'], 'product_id')) === [SP_DAILY], json_encode(array_column($totals['items'], 'product_id')));
sp_sql($db, "DELETE FROM m_subscription_items WHERE subscription_id={$sid} AND product_id=".SP_DAILY);
sp_sql($db, "UPDATE m_subscriptions SET product_id=".SP_CLEANSE." WHERE id={$sid}");
$threw = '';
try { smartship_build_totals($db, smartship_subscription($db, $sid)); } catch (Throwable $e) { $threw = $e->getMessage(); }
sp_check('a Smartship holding nothing else builds no renewal at all', $threw === 'smartship_items_missing', $threw);

/* ---- a paid order whose lines say Smartship (written by hand, or placed before this rule) */
$order = static function (string $ref, array $lines) use ($db): void {
    sp_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,payment_provider,total,currency,country_code,user_id) VALUES ('{$ref}','short-program-order@example.test','Short Program Order','paid','captured','paypal',65.78,'USD','US','SP-ORDER-".substr($ref, -1)."')");
    $oid = (int)sp_scalar($db, "SELECT id FROM m_orders WHERE ref='{$ref}'");
    foreach ($lines as $pid => $name) sp_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub) VALUES ({$oid},{$pid},'{$name}',1,30,1)");
};
$order('UP-SPTEST1', [SP_CLEANSE => 'SPTEST Cleanse']);
$none = smartship_start_from_order($db, 'UP-SPTEST1');
sp_check('an order with only that line starts no Smartship', $none === null && (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE source_order_ref='UP-SPTEST1'") === 0);
$order('UP-SPTEST2', [SP_CLEANSE => 'SPTEST Cleanse', SP_DAILY => 'SPTEST Daily']);
$started = (int)smartship_start_from_order($db, 'UP-SPTEST2');
sp_check('an order with it beside a daily bottle starts a Smartship for the daily bottle only', $started > 0 && (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscription_items WHERE subscription_id={$started}") === 1
    && (int)sp_scalar($db, "SELECT product_id FROM m_subscription_items WHERE subscription_id={$started}") === SP_DAILY && (int)sp_scalar($db, "SELECT product_id FROM m_subscriptions WHERE id={$started}") === SP_DAILY);
sp_check('no Smartship row anywhere carries the short-program bottle except the one this test wrote by hand', (int)sp_scalar($db, "SELECT COUNT(*) FROM m_subscription_items WHERE product_id=".SP_CLEANSE) === 1 && (int)sp_scalar($db, "SELECT subscription_id FROM m_subscription_items WHERE product_id=".SP_CLEANSE) === $sid);

/* ---- the reorder reminder (reviewers, 2026-11-12; an email series since feat/emails G3): about a week before a bottle of a
   one-time order runs out, the reorder series mails "Running low on <the bottle>?". A short-program bottle is inside the
   label's wait, so the mail never names one, and an order holding nothing else gets no reminder. */
$reorder = static function (string $ref, string $who, array $lines) use ($db): int {
    sp_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,payment_provider,total,amount_captured,currency,country_code,user_id,is_subscription,paid_at,created_at)
      VALUES ('{$ref}','short-program-reorder-{$who}@example.test','Reorder {$who}','paid','captured','bank_transfer',65.78,65.78,'USD','US','SP-RE-{$who}',0,NOW()-INTERVAL 30 DAY,NOW()-INTERVAL 30 DAY)");
    $oid = (int)sp_scalar($db, "SELECT id FROM m_orders WHERE ref='{$ref}'");
    foreach ($lines as [$pid, $name, $price]) sp_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub) VALUES ({$oid},{$pid},'{$name}',1,{$price},0)");
    return $oid;
};
$oidOnly = $reorder('UP-SPTEST3', 'a', [[SP_CLEANSE, 'SPTEST Cleanse', 35.78]]);
$oidMixed = $reorder('UP-SPTEST4', 'b', [[SP_CLEANSE, 'SPTEST Cleanse', 35.78], [SP_DAILY, 'SPTEST Daily', 30.00]]);
$oidDaily = $reorder('UP-SPTEST5', 'c', [[SP_DAILY, 'SPTEST Daily', 30.00]]);
$oidGone = $reorder('UP-SPTEST6', 'd', [[999999, 'MaxDetox', 35.78]]);
$oidEmpty = $reorder('UP-SPTEST7', 'e', []);
sp_check('the item a reminder names: never the short-program bottle, even as the dearest line or after its product row is gone',
    replenishment_item($db, $oidOnly) === null && replenishment_item($db, $oidMixed) === 'SPTEST Daily' && replenishment_item($db, $oidDaily) === 'SPTEST Daily' && replenishment_item($db, $oidGone) === null && replenishment_item($db, $oidEmpty) === '');
foreach (['a', 'b', 'c', 'd'] as $who) consent_record('short-program-reorder-'.$who.'@example.test', true, 'short-program-test');
putenv('APPROVED_MARKETING_PROGRAMS=replenishment_v1'); putenv('LIFECYCLE_SCANS=1');
$scanLog = []; journeys_scan($db, $scanLog); journey_tick($db, $scanLog);
putenv('APPROVED_MARKETING_PROGRAMS'); putenv('LIFECYCLE_SCANS');
$queued = static fn(string $who): int => (int)sp_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='replenishment' AND to_email='short-program-reorder-{$who}@example.test'");
$mixedMail = (string)sp_scalar($db, "SELECT html FROM m_email_queue WHERE flow='replenishment' AND to_email='short-program-reorder-b@example.test' ORDER BY id DESC LIMIT 1");
sp_check('the scan sends no reminder for an order holding only a short-program bottle', $queued('a') === 0 && $queued('d') === 0, implode(' / ', $scanLog));
sp_check('a mixed order is reminded of its daily bottle, and a daily order as before', $queued('b') === 1 && $queued('c') === 1 && strpos($mixedMail, 'Running low on SPTEST Daily?') !== false && strpos($mixedMail, 'SPTEST Cleanse') === false, implode(' / ', $scanLog));

/* ---- clean up */
$cleanup();
if (function_exists('catalog_publications')) catalog_publications(true);
echo $failures === 0 ? "\nSHORT PROGRAM PASS\n" : "\nSHORT PROGRAM FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
