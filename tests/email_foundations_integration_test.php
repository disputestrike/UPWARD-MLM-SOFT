<?php
declare(strict_types=1);

/*
 * Email foundations (feat/emails, group 1) against a real database: the flow registry, the layout and its footnotes,
 * tracked links, the reader's morning and quiet hours, the marketing frequency cap, send-time checks, priority, test
 * sends, consent, the welcome and win-back rules, the quiz follow-up price, engagement from the webhook and from clicks,
 * the contact form, every rewritten email in the house style, and Admin > Emails.
 * Nothing reaches the email service: sends go through the $GLOBALS['upward_resend_transport'] hook. Every address the
 * test writes starts with 'emf-test-', and the test removes its own rows at the start and the end.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=emf-ci-secret-0123456789abcdefghijklmnop');   /* 40 characters */
putenv('EMAIL_SENDING_ENABLED=1');
putenv('RESEND_API_KEY=test');
putenv('RESEND_FROM=Upward <hello@upward.test>');
putenv('APPROVED_MARKETING_PROGRAMS=brand_welcome_v1,broadcast_v1,winback_v1,quiz_followup_v1');
putenv('BROADCASTS_ENABLED=1');
putenv('OWNER_ALERT_EMAIL=emf-test-owner@example.test');
foreach (['LIFECYCLE_SCANS', 'PARTNER_EMAIL_ENABLED', 'PUBLIC_PRODUCT_IDS', 'COMMISSIONS_ENABLED'] as $__name) putenv($__name);
$_SERVER['REMOTE_ADDR'] = '203.0.113.91';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/order_mail.php';
require_once __DIR__.'/../m/inc/notify.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/stockists.php';
require_once __DIR__.'/../m/inc/commission.php';
require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/quiz_engine.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function emf_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n";
    if (!$ok) $failures++;
}
function emf_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function emf_rows(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function emf_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function emf_addr(string $tag): string { return 'emf-test-'.$tag.'@example.test'; }

/* every send is caught here */
$sent = [];
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $ref) use (&$sent): array {
    $sent[] = ['to' => $to, 'subject' => $subject, 'ref' => $ref];
    return [true, 'emf_'.bin2hex(random_bytes(6))];
};
/* no quiet hours unless a check pins its own */
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];

/* products table as the other tests make it (a fresh test database has none) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");

$cleanup = static function () use ($db): void {
    $db->query("DELETE FROM m_email_queue WHERE to_email LIKE 'emf-test-%' OR (flow='account_contact_message' AND subject LIKE '%EMF Tester%')");
    $db->query("DELETE FROM m_marketing_consent_events WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_suppress WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_crm_contacts WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_lifecycle_enrollments WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_lifecycle_events WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_email_verify WHERE email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM m_orders WHERE ref LIKE 'UP-EMF%')");
    $db->query("DELETE FROM m_orders WHERE ref LIKE 'UP-EMF%' OR email LIKE 'emf-test-%'");
    $db->query("DELETE FROM m_account_claim_tokens WHERE person_ref='PER-EMF-T1'");
    $db->query("DELETE FROM m_people WHERE legacy_distributor_id='EMF-T1'");
    $db->query('DELETE FROM eshop_products WHERE product_id IN (905101,905201)');
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'email-test:emf-op-%' OR rkey LIKE 'contact-form:203.0.113.91%' OR rkey LIKE 'contact-email:%'");
};
$cleanup();
$db->query("INSERT INTO eshop_products (product_id,product_name,price,qty,status) VALUES (905101,'EMF Sold Out Bottle',30,0,'1'),(905201,'GlucoseMax',30,50,'1')");

/* the cap settings this test relies on (the defaults), put back at the end */
$keptSettings = [];
foreach (['email.cap_day' => 1, 'email.cap_week' => 3] as $key => $value) {
    $keptSettings[$key] = emf_scalar($db, 'SELECT value_json FROM m_settings WHERE setting_key='.emf_q($db, $key));
    setting_save($db, $key, $value, 'emf-test', 'email foundations test');
}

$consent = static function (string $email): void { consent_record($email, true, 'emf-test'); };
$paidOrder = static function (string $ref, string $email) use ($db): void {
    $db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel)
        VALUES (".emf_q($db, $ref).",".emf_q($db, $email).",'EMF Buyer','paid','captured',30,30,1,'USD',NOW(),NOW(),'retail')");
};
$queueRows = static fn(string $email): array => emf_rows($db, 'SELECT * FROM m_email_queue WHERE to_email='.emf_q($db, $email).' ORDER BY id');
$layoutHtml = email_render(['heading' => 'Sale', 'blocks' => [eui_p('Shop '.eui_link('the shop', app_url().'/m/shop.php').' or open your '.eui_link('receipt', app_url().'/m/receipt.php?o=1&x=2&s=3').'.')]]);

/* ---------- 1. the registry knows every flow the code sends ---------- */
$targets = ['mail_enqueue' => 2, 'notify_send' => 2, 'support_notify_member' => 2, 'mail_send_test' => 1];
$literals = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/m', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->getExtension() !== 'php') continue;
    $tokens = token_get_all((string)file_get_contents($file->getPathname()));
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_STRING || !isset($targets[$tokens[$i][1]])) continue;
        $prev = $i - 1;
        while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) $prev--;
        if ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) continue;
        $j = $i + 1;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
        if (($tokens[$j] ?? null) !== '(') continue;
        $depth = 0; $args = [[]];
        for ($k = $j + 1; $k < $count; $k++) {
            $t = $tokens[$k];
            $text = is_array($t) ? $t[1] : $t;
            if (in_array($text, ['(', '[', '{'], true) || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) $depth++;
            elseif (in_array($text, [')', ']', '}'], true)) { if ($depth === 0) break; $depth--; }
            elseif ($text === ',' && $depth === 0) { $args[] = []; continue; }
            if (!(is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true))) $args[count($args) - 1][] = $t;
        }
        $arg = $args[$targets[$tokens[$i][1]]] ?? [];
        if (count($arg) === 1 && is_array($arg[0]) && $arg[0][0] === T_CONSTANT_ENCAPSED_STRING) {
            $literals[trim($arg[0][1], '\'"')][] = basename($file->getPathname());
        }
    }
}
$fields = array_keys(email_flow_defaults());
$missing = [];
foreach ($literals as $flow => $where) {
    $entry = email_flow((string)$flow);
    if (!$entry || array_diff($fields, array_keys($entry)) || !in_array($entry['kind'], ['transactional', 'marketing', 'requested', 'partner'], true)) $missing[] = $flow.' ('.implode(',', array_unique($where)).')';
}
emf_check('1: every flow named in a send call in m/ is registered with every field and a valid kind ('.count($literals).' flows; mail_send_now takes a message ref, not a flow)', count($literals) > 20 && !$missing, implode('; ', $missing));

/* ---------- 2. programs and kinds come from the registry ---------- */
emf_check('2: welcome is brand_welcome v1 day_0 and the contact copy is transactional', email_program_for('welcome') === ['brand_welcome', 'v1', 'day_0']
    && mail_is_transactional('account_contact_received') && email_flow_kind('account_contact_received') === 'transactional');

/* ---------- 3. the layout ---------- */
$layout = email_layout('Hi &mdash; there', '<p>x</p>', ['label' => 'Go', 'url' => 'https://upward.test/x']);
emf_check('3: the layout has no dash in any form, the site palette, presentation tables 600 wide and the button, and none of the old marks',
    preg_match('/\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;|&#x2014;|&#x2013;/iu', $layout) === 0 && strpos($layout, '#3b2a0a') !== false && strpos($layout, '#ecd27a') !== false
    && strpos($layout, 'role="presentation"') !== false && strpos($layout, 'width="600"') !== false && strpos($layout, '>Go<') !== false
    && strpos($layout, '#1c1a16') === false && strpos($layout, '&#9728;') === false && strpos($layout, '#6e776e') === false);
/* on a phone each two-column cell becomes a full-width row: its padding must stay inside the card (border-box), or the
   product card's text runs past its right border */
$cardHtml = email_render(['heading' => 'x', 'blocks' => [eui_product(['name' => 'GlucoseMax', 'url' => '/m/shop.php', 'img' => '', 'promise' => 'Steady sugar.', 'price_text' => '$30'])]]);
preg_match('/\.eu-col\{([^}]*)\}/', $cardHtml, $colRule);
emf_check('3: the phone rule that stacks the columns keeps their padding inside the card (box-sizing:border-box)',
    strpos($cardHtml, 'class="eu-col"') !== false && strpos((string)($colRule[1] ?? ''), 'width:100%!important') !== false && strpos((string)($colRule[1] ?? ''), 'box-sizing:border-box!important') !== false,
    (string)($colRule[0] ?? 'no .eu-col rule'));
/* Outlook for Windows ignores padding on a link: the button cell carries it for Outlook, the link keeps it elsewhere */
$button = eui_button('Pay for your order', '/m/shop.php');
emf_check('3: the main button cell carries its padding for Outlook (mso-padding-alt) and the link keeps its own for every other app',
    preg_match('/<td [^>]*style="[^"]*mso-padding-alt:14px 28px[^"]*"/', $button) === 1 && preg_match('/<a [^>]*style="[^"]*padding:14px 28px/', $button) === 1, $button);

/* ---------- 4. footnotes ---------- */
$fdaWords = 'These statements have not been evaluated by the Food and Drug Administration.';
$withDagger = email_render(['heading' => 'x', 'blocks' => [eui_p('Supports steady energy.&dagger;'), eui_p('Supports focus.&dagger;')]]);
$noDagger = email_render(['heading' => 'x', 'blocks' => [eui_p('A plain note.')]]);
$weight = email_render(['heading' => 'x', 'blocks' => [eui_p('OnFire supports weight management.&dagger;')]]);
emf_check('4: a dagger adds the FDA sentence once, none without one, and OnFire with weight adds the diet and exercise line',
    substr_count($withDagger, $fdaWords) === 1 && substr_count($noDagger, $fdaWords) === 0 && strpos($weight, 'diet and exercise program') !== false && strpos($noDagger, 'diet and exercise') === false);

/* ---------- 5. tracked links ---------- */
$e5 = emf_addr('utm');
$consent($e5);
mail_enqueue($e5, 'Ada', 'broadcast', 'Sale', $layoutHtml, 'emf-b5:'.$e5);
$row5 = $queueRows($e5)[0] ?? [];
$token5 = (string)($row5['click_token'] ?? '');
$html5 = (string)($row5['html'] ?? '');
preg_match_all('~href="([^"]+)"~', $html5, $hrefs5);
$shop5 = array_values(array_filter($hrefs5[1], static fn($h) => strpos($h, '/m/shop.php') !== false))[0] ?? '';
$receipt5 = array_values(array_filter($hrefs5[1], static fn($h) => strpos($h, '/m/receipt.php') !== false))[0] ?? '';
queue_password_reset($e5, 'Ada', app_url().'/m/reset.php?t=emf');
$reset5 = array_values(array_filter($queueRows($e5), static fn($r) => $r['flow'] === 'password_reset'))[0]['html'] ?? 'missing';
emf_check('5: a broadcast tags the shop link (source, medium, campaign, click token) and not the receipt link; a password reset carries no tags',
    preg_match('/^[a-f0-9]{12}$/', $token5) === 1 && strpos($shop5, 'utm_source=email&amp;utm_medium=campaign&amp;utm_campaign=broadcast&amp;utm_content='.$token5) !== false
    && $receipt5 !== '' && strpos($receipt5, 'utm_') === false && strpos($reset5, 'utm_') === false, $shop5.' | '.$receipt5);

/* ---------- 6. the reader's morning ---------- */
$GLOBALS['upward_email_quiet_hours'] = [21, 8, 9];
$us = email_next_send_at('US', new DateTimeImmutable('2026-12-07 23:30', new DateTimeZone('America/Chicago')))->setTimezone(new DateTimeZone('America/Chicago'))->format('Y-m-d H:i');
$ng = email_next_send_at('NG', new DateTimeImmutable('2026-12-07 23:30', new DateTimeZone('Africa/Lagos')))->setTimezone(new DateTimeZone('Africa/Lagos'))->format('Y-m-d H:i');
emf_check('6: 11:30 PM in Chicago moves to 9:00 AM the next day there; Nigeria uses Lagos time', $us === '2026-12-08 09:00' && email_country_zone('NG') === 'Africa/Lagos' && $ng === '2026-12-08 09:00', $us.' / '.$ng);
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];

/* ---------- 7. the marketing frequency cap ---------- */
$e7 = emf_addr('cap');
$consent($e7);
mail_enqueue($e7, 'Ada', 'broadcast', 'First', $layoutHtml, 'emf-b7a:'.$e7);
mail_enqueue($e7, 'Ada', 'broadcast', 'Second', $layoutHtml, 'emf-b7b:'.$e7);
$log = []; mail_process_queue(100, $log, ['broadcast']);
$rows7 = $queueRows($e7);
$sent7 = array_values(array_filter($rows7, static fn($r) => $r['status'] === 'sent'));
$held7 = array_values(array_filter($rows7, static fn($r) => $r['status'] === 'queued'));
$gap7 = ($sent7 && $held7) ? (int)emf_scalar($db, 'SELECT TIMESTAMPDIFF(SECOND,'.emf_q($db, (string)$sent7[0]['sent_at']).','.emf_q($db, (string)$held7[0]['scheduled_at']).')') : -1;
emf_check('7: of two broadcasts one is sent and one waits as capped: deferred, at least 24 hours after the first', count($sent7) === 1 && count($held7) === 1 && $held7[0]['error'] === 'capped: deferred' && $gap7 >= 86399, json_encode([array_column($rows7, 'status'), array_column($rows7, 'error'), $gap7]));
$db->query('UPDATE m_email_queue SET expires_at=NOW()-INTERVAL 1 MINUTE,scheduled_at=NOW() WHERE to_email='.emf_q($db, $e7)." AND status='queued'");
$log = []; mail_process_queue(100, $log, ['broadcast']);
$capped7 = array_values(array_filter($queueRows($e7), static fn($r) => $r['status'] === 'capped'));
emf_check('7: once its expiry has passed the held broadcast is dropped as capped', count($capped7) === 1 && $capped7[0]['error'] === 'frequency cap: expired');
queue_welcome($e7, 'Ada', 'footer');
$welcome7 = array_values(array_filter($queueRows($e7), static fn($r) => $r['flow'] === 'welcome'));
emf_check('7: the welcome email still goes the same day', count($welcome7) === 1 && $welcome7[0]['status'] === 'sent');

/* ---------- 8. send-time checks ---------- */
$e8a = emf_addr('nobuy'); $e8b = emf_addr('stock'); $e8c = emf_addr('promo');
foreach ([$e8a, $e8c] as $e) $consent($e);
mail_enqueue($e8a, 'Ada', 'winback', 'Come back', $layoutHtml, 'emf-nb:'.$e8a, 0, ['check_ref' => 'nobuy']);
$paidOrder('UP-EMFNB001', $e8a);
mail_enqueue($e8b, '', 'back_in_stock', 'It is back', $layoutHtml, 'emf-st:'.$e8b, 0, ['check_ref' => 'stock:905101']);
$codeHtml = email_render(['heading' => 'Code', 'blocks' => [eui_p('Your code:'), eui_code('NOPE', 'Ten percent off')]]);
mail_enqueue($e8c, 'Ada', 'winback', 'Your code', $codeHtml, 'emf-pr:'.$e8c, 0, ['check_ref' => 'promo:NOPE']);
$log = []; mail_process_queue(100, $log, ['winback', 'back_in_stock']);
$nb = $queueRows($e8a)[0] ?? []; $st = $queueRows($e8b)[0] ?? []; $pr = $queueRows($e8c)[0] ?? [];
emf_check('8: a no-purchase email is skipped once the person has paid', ($nb['status'] ?? '') === 'skipped' && strpos((string)$nb['error'], 'check failed: bought') === 0, json_encode([$nb['status'] ?? null, $nb['error'] ?? null]));
emf_check('8: a restock notice is skipped while the product has none in stock', ($st['status'] ?? '') === 'skipped' && strpos((string)$st['error'], 'check failed: product 905101') === 0, json_encode([$st['status'] ?? null, $st['error'] ?? null]));
emf_check('8: an ended code is taken out of the email and the email still goes', ($pr['status'] ?? '') === 'sent' && strpos((string)$pr['html'], '<!--eu:code-->') === false && strpos((string)$pr['html'], 'NOPE') === false, json_encode([$pr['status'] ?? null, $pr['error'] ?? null]));

/* ---------- 9. priority ---------- */
$e9 = emf_addr('priority');
$later = email_now()->modify('+1 hour');
mail_enqueue($e9, 'Ada', 'account_payment_review', 'Priority six', $layoutHtml, 'emf-p6:'.$e9, 0, ['priority' => 6, 'scheduled_at' => $later]);
mail_enqueue($e9, 'Ada', 'account_payment_review', 'Priority one', $layoutHtml, 'emf-p1:'.$e9, 0, ['priority' => 1, 'scheduled_at' => $later]);
$db->query('UPDATE m_email_queue SET scheduled_at=NOW() WHERE to_email='.emf_q($db, $e9));
$sent = [];
$log = []; mail_process_queue(100, $log, ['account_payment_review']);
$order9 = array_values(array_map(static fn($s) => $s['subject'], array_filter($sent, static fn($s) => $s['to'] === $e9)));
emf_check('9: of two rows queued together, priority 1 goes before priority 6', $order9 === ['Priority one', 'Priority six'], json_encode($order9));

/* ---------- 10. test sends ---------- */
$e10 = emf_addr('noconsent');
$operator = 'emf-op-'.bin2hex(random_bytes(3));
$sent = [];
[$ok10, $msg10] = mail_send_test($e10, 'broadcast', 'Hello', $layoutHtml, $operator);
$test10 = $queueRows($e10)[0] ?? [];
emf_check('10: a test reaches an address with no consent at once, marked [TEST], with the marketing footer',
    $ok10 && in_array(['to' => $e10, 'subject' => '[TEST] Hello'], array_map(static fn($s) => ['to' => $s['to'], 'subject' => $s['subject']], $sent), true)
    && strpos((string)($test10['html'] ?? ''), 'You are getting this because you signed up for Upward email.') !== false, $msg10);
for ($i = 2; $i <= 20; $i++) mail_send_test($e10, 'broadcast', 'Hello '.$i, $layoutHtml, $operator);
[$ok21, $msg21] = mail_send_test($e10, 'broadcast', 'Hello 21', $layoutHtml, $operator);
emf_check('10: the 21st test in an hour is refused', !$ok21 && strpos($msg21, '20 tests') !== false, $msg21);

/* ---------- 11. consent ---------- */
$e11 = emf_addr('consent');
$consent($e11);
consent_record($e11, false, 'checkout');
$afterCheckout = consent_ok($e11);
consent_record($e11, false, 'unsubscribe');
emf_check('11: an unticked box at checkout keeps the subscription; the unsubscribe link ends it', $afterCheckout && !consent_ok($e11));
/* main's m/save-bag.php records a consent when the checkout box is ticked for an address that had none, and takes it back
   on an untick ('checkout_untick'). An order placed with the box unticked takes back that same consent of this visit even
   when the untick never reached save-bag.php; an order placed with the box ticked makes it the shopper's own, so a later
   unticked box in the visit keeps it. Neither touches a subscriber who had said yes before (save-bag's granted false). */
$latest11 = static fn(string $email): string => (string)emf_scalar($db, "SELECT CONCAT(action,'/',source) FROM m_marketing_consent_events WHERE email=".emf_q($db, $email).' ORDER BY id DESC LIMIT 1');
$e11u = emf_addr('untick');
consent_record($e11u, true, 'checkout_email'); $_SESSION['m_bag_saved'] = ['email' => $e11u, 'granted' => true];
consent_record($e11u, false, 'checkout');
$untick11 = [consent_ok($e11u), $latest11($e11u), isset($_SESSION['m_bag_saved'])];
$e11t = emf_addr('ticked');
consent_record($e11t, true, 'checkout_email'); $_SESSION['m_bag_saved'] = ['email' => $e11t, 'granted' => true];
consent_record($e11t, true, 'checkout');
consent_record($e11t, false, 'checkout');
$ticked11 = [consent_ok($e11t), $latest11($e11t), $_SESSION['m_bag_saved'] ?? null];
$e11s = emf_addr('subscriber');
$consent($e11s); $_SESSION['m_bag_saved'] = ['email' => $e11s, 'granted' => false];
consent_record($e11s, false, 'checkout');
$sub11 = consent_ok($e11s);
unset($_SESSION['m_bag_saved']);
emf_check('11: an order placed with the box unticked takes back only the consent save-bag recorded in this visit; a ticked order or an earlier yes keeps it',
    $untick11 === [false, 'withdrawn/checkout_untick', false] && $ticked11 === [true, 'granted/checkout', ['email' => $e11t, 'granted' => false]] && $sub11,
    json_encode([$untick11, $ticked11, $sub11]));

/* ---------- 12. and 13. the welcome series ---------- */
$e12 = emf_addr('checkout'); $e12b = emf_addr('buyer');
$consent($e12); $consent($e12b);
queue_welcome($e12, 'Ada', 'checkout');
$paidOrder('UP-EMFPD001', $e12b);
queue_welcome($e12b, 'Ada', 'footer');
emf_check('12: a checkout sign-up gets no welcome, and neither does an address with a paid order', $queueRows($e12) === [] && $queueRows($e12b) === []);
$e13 = emf_addr('quiz');
$consent($e13);
queue_welcome($e13, '', 'quiz');
$flows13 = array_column($queueRows($e13), 'flow');
/* group 2: the later emails come from the welcome series (m/inc/journeys.php); a quiz sign-up runs its quiz branch */
$branch13 = (string)emf_scalar($db, "SELECT branch FROM m_lifecycle_enrollments WHERE email=".emf_q($db, $e13)." AND program_key='brand_welcome' AND status='active'");
$steps13 = array_column(journey_definitions()['brand_welcome']['branches'][$branch13 !== '' ? $branch13 : 'generic'] ?? [], 0);
emf_check('13: a quiz sign-up gets the welcome and the quiz branch of the series, never the take-the-quiz email', $flows13 === ['welcome'] && $branch13 === 'quiz'
    && !in_array('welcome_find', $steps13, true) && !in_array('welcome2', $flows13, true) && !in_array('welcome3', $flows13, true), json_encode([$flows13, $branch13]));

/* ---------- 14. one win-back per last order ---------- */
$e14 = emf_addr('winback');
$consent($e14);
queue_winback($e14, 'Ada', 'UP-EMFWB001');
queue_winback($e14, 'Ada', 'UP-EMFWB001');
$once14 = count($queueRows($e14));
queue_winback($e14, 'Ada', 'UP-EMFWB002');
emf_check('14: the same last order gets one win-back whenever it is asked; a new last order gets another', $once14 === 1 && count($queueRows($e14)) === 2);

/* ---------- 15. the quiz follow-up price in the reader's currency ---------- */
$e15 = emf_addr('naira');
$ngBefore = $db->query("SELECT enabled FROM m_countries WHERE country_code='NG'")->fetch_assoc();
$db->query("UPDATE m_countries SET enabled=1 WHERE country_code='NG'");
countries_all(false, true);
crm_sync_contact($e15, 'Ngozi', 'emf-test');
$db->query("UPDATE m_crm_contacts SET country_code='NG' WHERE email=".emf_q($db, $e15));
$rec15 = quiz_recommend(['goal' => 'sugar', 'detail' => 'afternoon']);
$rec15['primary'] = product_row(905201);
[, $html15] = tpl_quiz_followup(['goal' => 'sugar', 'detail' => 'afternoon', 'email' => $e15, 'id' => 1], $rec15);
emf_check('15: the quiz follow-up for a contact in Nigeria shows the naira price and no dollar sign', strpos($html15, '₦') !== false && strpos($html15, '$') === false);
if ($ngBefore) { $db->query('UPDATE m_countries SET enabled='.(int)$ngBefore['enabled']." WHERE country_code='NG'"); countries_all(false, true); }

/* ---------- 16. and 17. engagement ---------- */
$e16 = emf_addr('opened');
crm_sync_contact($e16, 'Ada', 'emf-test');
mail_enqueue($e16, 'Ada', 'account_payment_review', 'Opened', $layoutHtml, 'emf-op16:'.$e16);
$row16 = $queueRows($e16)[0] ?? [];
$provider16 = (string)($row16['provider_id'] ?? '');
resend_webhook_process((string)json_encode(['type' => 'email.opened', 'created_at' => date('c'), 'data' => ['email_id' => $provider16]]), 'emf-svix-'.bin2hex(random_bytes(6)));
$after16 = $queueRows($e16)[0] ?? [];
$engaged16 = emf_scalar($db, 'SELECT last_engaged_at FROM m_crm_contacts WHERE email='.emf_q($db, $e16));
resend_webhook_process((string)json_encode(['type' => 'email.something_new', 'created_at' => date('c'), 'data' => ['email_id' => $provider16]]), 'emf-svix-'.bin2hex(random_bytes(6)));
$unknown16 = $queueRows($e16)[0] ?? [];
emf_check('16: an open keeps the delivery status and marks the contact engaged; an unknown event keeps it too',
    $provider16 !== '' && ($after16['delivery_status'] ?? '') === 'submitted' && $engaged16 !== null && ($unknown16['delivery_status'] ?? '') === 'submitted', json_encode([$row16['delivery_status'] ?? null, $after16['delivery_status'] ?? null, $engaged16, $unknown16['delivery_status'] ?? null]));
$e17 = emf_addr('clicked');
crm_sync_contact($e17, 'Ada', 'emf-test');
mail_enqueue($e17, 'Ada', 'account_payment_review', 'Clicked', $layoutHtml, 'emf-cl17:'.$e17);
$token17 = (string)(($queueRows($e17)[0] ?? [])['click_token'] ?? '');
$db->query('UPDATE m_crm_contacts SET last_engaged_at=NULL WHERE email='.emf_q($db, $e17));
email_record_click($token17);
emf_check('17: a tracked click marks the contact engaged', emf_scalar($db, 'SELECT last_engaged_at FROM m_crm_contacts WHERE email='.emf_q($db, $e17)) !== null);

/* ---------- 18. the contact form ---------- */
$e18 = emf_addr('contact');
$_SESSION['m_csrf'] = 'emf-test-csrf';
$contact = content_contact_submit(['csrf' => 'emf-test-csrf', 'name' => 'EMF Tester', 'email' => $e18, 'topic' => 'order', 'order_ref' => '', 'message' => 'Where is my order? It has been a week since I paid.']);
$toSupport = emf_rows($db, "SELECT to_email,subject,reply_to,html FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%EMF Tester%' ORDER BY id DESC LIMIT 1")[0] ?? [];
$toSender = array_values(array_filter($queueRows($e18), static fn($r) => $r['flow'] === 'account_contact_received'));
emf_check('18: the contact form queues the message to support with the sender as reply-to, and a copy to the sender',
    !empty($contact['ok']) && ($toSupport['reply_to'] ?? '') === $e18 && strpos((string)($toSupport['subject'] ?? ''), 'Website message from EMF Tester: ') === 0 && count($toSender) === 1
    && strpos((string)$toSender[0]['html'], 'A person on our team will reply to this address.') !== false, json_encode([$contact, $toSupport['subject'] ?? null]));
/* nothing proves the sender owns the address, so their copy carries none of the words they typed (a forged
   submission must not put a stranger's text or link in our email): no message, no name, the topic from our list only */
$senderHtml = (string)($toSender[0]['html'] ?? '');
emf_check('18: the copy to the sender quotes none of their words: no message, no name in the greeting or the To line, only the topic',
    $senderHtml !== '' && strpos($senderHtml, 'Where is my order') === false && strpos($senderHtml, 'EMF Tester') === false && strpos($senderHtml, 'Hi EMF') === false
    && (string)($toSender[0]['to_name'] ?? 'x') === '' && strpos($senderHtml, 'An order or delivery') !== false, substr(strip_tags($senderHtml), 0, 400));

/* ---------- 19. the activity reminder ---------- */
$comp = (string)file_get_contents(dirname(__DIR__).'/m/inc/compensation_v2.php');
/* the sender (compensation_v2_activity_reminders) and the builder it calls (compensation_v2_activity_reminder_email) */
$body19 = '';
foreach (['function compensation_v2_activity_reminders(', 'function compensation_v2_activity_reminder_email('] as $fn19) {
    $start = strpos($comp, $fn19);
    $body19 .= $start === false ? '' : substr($comp, $start, (int)strpos($comp, "\n}\n", $start) - $start);
}
emf_check('19: the activity reminder is built in the shared layout (#3b2a0a) with links from app_url() (rendered with partner fixtures in tests/program_fix2_integration_test.php)',
    strpos($body19, 'email_render(') !== false && strpos($body19, 'app_url()') !== false && strpos($body19, 'email_layout(') === false && strpos(email_render(['heading' => 'x']), '#3b2a0a') !== false);

/* ---------- 20. crm reads the approved programs one way ---------- */
emf_check('20: Admin > CRM no longer reads APPROVED_MARKETING_PROGRAMS from the environment itself', strpos((string)file_get_contents(dirname(__DIR__).'/m/admin/crm.php'), "getenv('APPROVED_MARKETING_PROGRAMS')") === false);

/* ---------- 21. every rewritten email in the house style ---------- */
$e21 = emf_addr('buyer21');
$orders21 = [
    ['UP-EMF0001A', 'paid', 'captured', ''],
    ['UP-EMF0002B', 'reserved', 'unpaid', 'bank_transfer'],
    ['UP-EMF0003C', 'cancelled', 'unpaid', 'bank_transfer'],
    ['UP-EMF0004D', 'cancelled', 'unpaid', ''],
];
foreach ($orders21 as [$ref, $status, $payment, $source]) {
    $db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,amount_captured,sales_rate,currency,country_code,source,payment_provider,paid_at,created_at,price_channel)
        VALUES (".emf_q($db, $ref).",".emf_q($db, $e21).",'ada lovelace',".emf_q($db, $status).",".emf_q($db, $payment).",60,60,".($payment === 'captured' ? 60 : 0).",1,'USD','US',".emf_q($db, $source).",'paypal',".($payment === 'captured' ? 'NOW()' : 'NULL').",NOW()-INTERVAL 2 DAY,'retail')");
    $oid = (int)$db->insert_id;
    $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$oid},905201,'GlucoseMax',2,30)");
}
$items21 = [['name' => 'GlucoseMax', 'qty' => 2, 'line' => 60, 'sub' => 1]];
$totals21 = ['subtotal' => 60, 'savings' => 6, 'qty_savings' => 0, 'discount' => 5, 'code' => 'emfcode', 'shipping' => 0, 'tax' => 3.2, 'tax_state' => 'TX', 'total' => 52.2, 'currency' => 'USD'];
queue_order_confirmation($e21, 'ada lovelace', 'UP-EMF0001A', $items21, $totals21, true, 'emf-oc-paid');
queue_order_confirmation($e21, 'ada lovelace', 'UP-EMF0002B', $items21, $totals21, false, 'emf-oc-unpaid');
order_payment_link_email($db, 'UP-EMF0002B');
order_cancelled_email($db, 'UP-EMF0003C', 'unpaid');
order_cancelled_email($db, 'UP-EMF0004D', 'staff');
$shipped = ['ref' => 'UP-EMF0001A', 'email' => $e21, 'name' => 'ada lovelace', 'carrier' => 'UPS', 'tracking_number' => '1Z999AA10123456784', 'country_code' => 'US'];
order_shipped_email($shipped);
order_out_for_delivery_email($shipped);
notify_order_delivered($db, 'UP-EMF0001A');
notify_proof_rejected($db, 'UP-EMF0002B', 'The amount did not match the order', 'emf');
notify_payment_under_review($e21, 'ada lovelace', 'UP-EMF0002B', '$52.20');
stockist_handover_send_code(['ref' => 'UP-EMF0001A', 'email' => $e21, 'name' => 'ada lovelace', 'phone' => ''], ['name' => 'Ikeja Stockist', 'city' => 'Ikeja'], '123456', 30);
queue_verify($e21, 'ada lovelace');
partner_payout_request_notice($e21, 'RQ-EMF-1', 20, 'USD', 'pay@example.test');
owner_alert('emf-test-'.bin2hex(random_bytes(4)), 'Test alert', "The first line.\n\nThe second line.", '/m/admin/emails.php');
$partner21 = emf_addr('partner21');
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PER-EMF-T1','distributor','EMF-T1',?,?,'NGOZI PARTNER','active','x')");
$hash21 = hash('sha256', $partner21);
$stmt->bind_param('ss', $partner21, $hash21);
$stmt->execute();
business_claim_request('EMF-T1', $partner21);
business_welcome_invite('EMF-T1', $partner21, 'Sponsor Person', app_url().'/m/business-pay.php?e=emf');
$rendered = [];
foreach (array_merge($queueRows($e21), $queueRows($partner21), $queueRows(emf_addr('owner')), $toSender) as $row) $rendered[$row['flow'].' '.$row['subject']] = (string)$row['html'];
if ($toSupport) $rendered['account_contact_message'] = (string)$toSupport['html'];
[, $rendered['tpl_password_reset']] = tpl_password_reset('ada', app_url().'/m/reset.php?t=emf');
[, $rendered['tpl_back_in_stock']] = tpl_back_in_stock('GlucoseMax', 905201, $e21);
$rendered['broadcast_html'] = broadcast_html('A note from Upward', broadcast_body_html("First paragraph.\n\nSecond paragraph."));
$expected21 = ['order_confirmation', 'order_reserved', 'account_payment_link', 'shipping', 'account_order_delivered', 'account_payment_proof_rejected', 'account_payment_review',
    'account_handover_code', 'verify', 'payout', 'account_ops_alert', 'business_claim', 'account_contact_received'];
$flowsSeen = array_unique(array_map(static fn($k) => explode(' ', $k)[0], array_keys($rendered)));
emf_check('21: every rewritten builder rendered with fixture data ('.count($rendered).' emails)', !array_diff($expected21, $flowsSeen), implode(',', array_diff($expected21, $flowsSeen)));
$problems = []; $greeted = 0;
foreach ($rendered as $label => $html) {
    $html = str_replace(['{{FOOTER_NOTICE}}', '{{UNSUB}}'], '', $html);
    $text = mail_html_to_text($html);
    $heading = preg_match('~<h1[^>]*>(.*?)</h1>~s', $html, $h) ? trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    if (preg_match('/\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;|&#x2014;|&#x2013;/iu', $html)) $problems[] = $label.': a dash';
    if (strpos($html, 'FREE') !== false) $problems[] = $label.': FREE';
    foreach (['#1c1a16', '#6e776e', '#175c43', '&#9728;', 'Georgia'] as $old) if (stripos($html, $old) !== false) $problems[] = $label.': '.$old;
    if (strpos($text, '{') !== false) $problems[] = $label.': an unreplaced {';
    if (preg_match('/^Hi (?:there|[^\s,]+),[ \t]*\n\s*(\S)/mu', $text, $g)) { $greeted++; if (!preg_match('/^\p{Lu}/u', $g[1])) $problems[] = $label.': greeting not followed by a capital'; }
    if (strpos($text, '&zwnj;') !== false || strpos($text, "\u{034F}") !== false) $problems[] = $label.': spacer characters in the text part';
    if ($heading === '' || strpos(ltrim($text), $heading) !== 0) $problems[] = $label.': the text part does not start with the heading';
}
emf_check('21: no dash, no FREE, no old colors or serif, no unreplaced {, a capital after the greeting, and a clean text part that starts with the heading', !$problems && $greeted >= 15, implode('; ', $problems).' greeted='.$greeted);
$delivered21 = array_values(array_filter($queueRows($e21), static fn($r) => $r['flow'] === 'account_order_delivered'))[0]['html'] ?? '';
/* main (PR 65, reviews_ready) links the signed review form from the delivered email; the merge keeps that live link, so
   the delivered email carries the label directions and exactly one review ask: the signed form, never the product page */
emf_check('21: the delivered email carries the label directions and one signed review link, never the product page', $delivered21 !== '' && strpos($delivered21, 'as printed on its label') !== false
    && substr_count($delivered21, '/m/review.php?id=905201&amp;o=UP-EMF0001A&amp;t=') === 1 && strpos($delivered21, '/m/product.php') === false);
$confirmed21 = array_values(array_filter($queueRows($e21), static fn($r) => $r['flow'] === 'order_confirmation'))[0]['html'] ?? '';
emf_check('21: the order confirmation shows Free shipping, the discount with its code and a receipt link', strpos($confirmed21, '>Free<') !== false && strpos($confirmed21, 'Discount (EMFCODE)') !== false && strpos($confirmed21, '/m/receipt.php?o=UP-EMF0001A') !== false);

/* ---------- 22. Admin > Emails ---------- */
$hashAdmin = password_hash('emf-admin-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = (string)json_encode([
    ['id' => 'emf-marketing', 'email' => 'emf-marketing@example.test', 'password_hash' => $hashAdmin, 'role' => 'marketing'],
    ['id' => 'emf-support', 'email' => 'emf-support@example.test', 'password_hash' => $hashAdmin, 'role' => 'support'],
], JSON_UNESCAPED_SLASHES);
$session = static fn(string $id, string $role): array => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id, 'm_admin_role' => $role,
    'm_admin_email' => $id.'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => 'emfcsrf0123456789abcdef0123456789'];
$page = static function (string $page, array $session, array $get = []) use ($operatorsJson): string {
    $root = dirname(__DIR__);
    $spec = ['root' => $root, 'page' => $page, 'session' => $session, 'get' => $get, 'post' => [],
        'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operatorsJson]];
    $specFile = tempnam(sys_get_temp_dir(), 'emfspec');
    file_put_contents($specFile, json_encode($spec, JSON_UNESCAPED_SLASHES));
    $harness = sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-foundations-harness-'.getmypid().'.php';
    if (!is_file($harness)) {
        file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/'.$spec['page'];
$_SERVER['PHP_SELF'] = '/'.$spec['page'];
$_SERVER['REQUEST_URI'] = '/'.$spec['page'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $spec['get'];
$_POST = [];
$_REQUEST = $_GET;
$_FILES = [];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($spec['root'].'/'.$spec['page']));
require $spec['root'].'/'.$spec['page'];
PHP);
    }
    $out = []; exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($specFile).' 2>&1', $out);
    @unlink($specFile);
    return implode("\n", $out);
};
register_shutdown_function(static function (): void { @unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.'email-foundations-harness-'.getmypid().'.php'); });
$asSupport = $page('m/admin/emails.php', $session('emf-support', 'support'));
$asMarketing = $page('m/admin/emails.php', $session('emf-marketing', 'marketing'), ['tab' => 'flows']);
emf_check('22: Admin > Emails refuses a support operator', strpos($asSupport, 'Every email Upward sends') === false, substr($asSupport, 0, 200));
$listed = true; $why = '';
foreach (email_flows() as $key => $flow) {
    if (!empty($flow['retired'])) continue;
    $status = email_flow_status((string)$key);
    if (strpos($asMarketing, '>'.esc((string)$key).'<') === false || (!$status['on'] && strpos($asMarketing, esc((string)$status['reason'])) === false)) { $listed = false; $why = (string)$key; break; }
}
emf_check('22: Admin > Emails opens for marketing and lists every flow with its exact on or off reason', strpos($asMarketing, 'Every email Upward sends, who gets it, and whether it is on.') !== false && $listed, $why !== '' ? 'missing '.$why : substr(strip_tags($asMarketing), 0, 300));

/* ---------- 23. main's abandoned-bag reminders and review request keep main's timing ----------
   On main (PR 64, PR 65) they go out on the next queue run once consent and the program switch pass. Since the merge the
   frequency cap never holds or drops them and quiet hours never move them (docs/email-after-merge.md); they still count
   toward the cap for the other marketing emails, so a broadcast queued beside them waits. */
putenv('APPROVED_MARKETING_PROGRAMS=brand_welcome_v1,broadcast_v1,winback_v1,quiz_followup_v1,abandoned_cart_v1,review_request_v1');
$e23 = emf_addr('mainflows');
$consent($e23);
/* the week so far: the welcome 74 hours ago, bag reminder 1 72 hours ago, bag reminder 2 48 hours ago */
foreach ([['welcome', 74], ['abandoned_cart', 72], ['abandoned_cart2', 48]] as [$flow23, $hours23]) {
    mail_enqueue($e23, 'Ada', $flow23, 'Week: '.$flow23, $layoutHtml, 'emf-23:'.$flow23.':'.$e23);
    $db->query("UPDATE m_email_queue SET status='sent',delivery_status='submitted',sent_at=NOW()-INTERVAL {$hours23} HOUR,created_at=NOW()-INTERVAL {$hours23} HOUR,scheduled_at=NOW()-INTERVAL {$hours23} HOUR
        WHERE dedupe_key=".emf_q($db, 'emf-23:'.$flow23.':'.$e23));
}
mail_enqueue($e23, 'Ada', 'abandoned_cart3', 'Bag reminder 3', $layoutHtml, 'emf-23:bag3:'.$e23);
mail_enqueue($e23, 'Ada', 'review_request', 'Review request', $layoutHtml, 'emf-23:review:'.$e23);
mail_enqueue($e23, 'Ada', 'broadcast', 'Broadcast', $layoutHtml, 'emf-23:broadcast:'.$e23, 0, ['expires_at' => email_now()->modify('+10 days')]);
$log = []; mail_process_queue(100, $log, ['abandoned_cart3', 'review_request', 'broadcast']);
$by23 = static function (string $email) use ($queueRows): array { $out = []; foreach ($queueRows($email) as $r) $out[$r['subject']] = [$r['status'], (string)$r['error']]; return $out; };
$week23 = $by23($e23);
emf_check('23: three marketing emails already this week: bag reminder 3 and the review request still go on the next run; a broadcast waits for the cap',
    ($week23['Bag reminder 3'] ?? null) === ['sent', ''] && ($week23['Review request'] ?? null) === ['sent', ''] && ($week23['Broadcast'] ?? null) === ['queued', 'capped: deferred'], json_encode($week23));
/* every hour quiet: the bag reminder 2 hours after the bag was saved and the review request go on the next run anyway */
$GLOBALS['upward_email_quiet_hours'] = [0, 24, 9];
$e23q = emf_addr('mainquiet');
$consent($e23q);
mail_enqueue($e23q, 'Ada', 'abandoned_cart', 'Bag reminder 1 at night', $layoutHtml, 'emf-23q:bag1:'.$e23q);
mail_enqueue($e23q, 'Ada', 'review_request', 'Review request at night', $layoutHtml, 'emf-23q:review:'.$e23q);
mail_enqueue($e23q, 'Ada', 'broadcast', 'Broadcast at night', $layoutHtml, 'emf-23q:broadcast:'.$e23q);
$log = []; mail_process_queue(100, $log, ['abandoned_cart', 'review_request', 'broadcast']);
$GLOBALS['upward_email_quiet_hours'] = [0, 0, 9];
$quiet23 = $by23($e23q);
emf_check('23: in quiet hours bag reminder 1 and the review request still go on the next run; a broadcast waits for the morning',
    ($quiet23['Bag reminder 1 at night'][0] ?? '') === 'sent' && ($quiet23['Review request at night'][0] ?? '') === 'sent' && ($quiet23['Broadcast at night'][0] ?? '') === 'queued', json_encode($quiet23));
$main23 = ['abandoned_cart', 'abandoned_cart2', 'abandoned_cart3', 'review_request'];
$registry23 = [];
foreach ($main23 as $flow23) { $entry23 = email_flow($flow23) ?? []; $registry23[$flow23] = [!empty($entry23['cap_exempt']), (string)($entry23['window'] ?? '')]; }
emf_check('23: in the registry the three bag reminders and the review request are cap-exempt and go whatever the hour (window none)',
    $registry23 === array_fill_keys($main23, [true, 'none']), json_encode($registry23));
putenv('APPROVED_MARKETING_PROGRAMS=brand_welcome_v1,broadcast_v1,winback_v1,quiz_followup_v1');

/* ---------- clean up ---------- */
$cleanup();
foreach ($keptSettings as $key => $json) {
    if ($json === null) $db->query('DELETE FROM m_settings WHERE setting_key='.emf_q($db, $key));
    else $db->query('UPDATE m_settings SET value_json='.emf_q($db, (string)$json).' WHERE setting_key='.emf_q($db, $key));
}
settings_all(true);

echo $failures === 0 ? "\nEMAIL FOUNDATIONS PASS\n" : "\n{$failures} EMAIL FOUNDATIONS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
