<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_SECRET=fixes-integration-secret-000000000000');
putenv('APP_URL=http://localhost:8080');
putenv('SMS_PROVIDER=log');

require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/reviews.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function fixes_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function fixes_scalar(mysqli $db, string $sql): string { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return (string)($row[0] ?? ''); }
function fixes_columns(mysqli $db, string $table, array $columns): bool {
  $safe = $db->real_escape_string($table);
  $found = [];
  $r = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$safe}'");
  if ($r) while ($row = $r->fetch_assoc()) $found[$row['COLUMN_NAME']] = true;
  foreach ($columns as $column) if (!isset($found[$column])) return false;
  return true;
}

$ids = [923001,923002,923003];
$db->query('DELETE FROM m_offers WHERE trigger_product IN (923001,923002,923003) OR target_product IN (923001,923002,923003)');
$db->query('DELETE FROM m_reviews WHERE product_id IN (923001,923002,923003)');
$db->query('DELETE FROM m_claims WHERE product_id IN (0,923001,923002,923003) AND category="fixes-test"');
$db->query('DELETE FROM m_landing WHERE slug="fixes-test"');
$db->query('DELETE FROM eshop_products WHERE product_id IN (923001,923002,923003)');
$db->query("INSERT INTO eshop_products (product_id,product_name,price,points,bv,image,description,category,status,qty,sku) VALUES
  (923001,'Fixes Base',20,20,20,'','Base','test','1',10,'FIX-BASE'),
  (923002,'Fixes Target',15,15,15,'','Target','other','1',10,'FIX-TARGET'),
  (923003,'Fixes Third',10,10,10,'','Third','third','1',10,'FIX-THIRD')");

fixes_check('fixes tables have required columns',
  fixes_columns($db, 'm_landing', ['slug','title','headline','subhead','hero_image','product_id','cta','status','created_at'])
  && fixes_columns($db, 'm_reviews', ['product_id','name','email','rating','title','body','status','verified','created_at'])
  && fixes_columns($db, 'm_claims', ['claim','product_id','category','evidence','placement','status','reviewer','reviewed_at'])
  && fixes_columns($db, 'm_offers', ['type','name','trigger_product','target_product','discount_pct','min_qty','active'])
);

$stmt = $db->prepare("INSERT INTO m_landing (slug,title,headline,subhead,product_id,cta,status) VALUES ('fixes-test','Fixes','Hello','Sub',923001,'Shop','published')");
$stmt->execute();
fixes_check('landing table accepts and returns published page rows', fixes_scalar($db, "SELECT headline FROM m_landing WHERE slug='fixes-test' AND status='published'") === 'Hello');

$stmt = $db->prepare("INSERT INTO m_offers (type,name,trigger_product,target_product,discount_pct,min_qty,active) VALUES ('cross_sell','Pair',923001,923002,10,0,1),('qty_break','Bulk',923001,0,15,3,1)");
$stmt->execute();
$xs = cross_sell_for(923001);
$qb = qty_break(923001, 3);
$xsRows = _offers_rows('cross_sell', 923001); $xsLegacy = _offers_rows('cross-sell', 923001);
fixes_check('cross_sell offer evaluates with normalized type', isset($xsRows[0], $xsLegacy[0]) && (int)$xsRows[0]['target_product'] === 923002 && (int)$xsLegacy[0]['target_product'] === 923002 && is_array($xs));
fixes_check('qty_break offer evaluates with normalized type', is_array($qb) && (int)$qb['min_qty'] === 3 && (int)$qb['discount_pct'] === 15);

$db->query("INSERT INTO m_claims (claim,product_id,category,evidence,placement,status) VALUES
  ('approved claim',923001,'fixes-test','note','pdp','approved'),
  ('pending claim',923001,'fixes-test','note','pdp','pending')");
$claims = claims_approved(923001, 'pdp', 10);
fixes_check('only approved claims are returned', count($claims) === 1 && $claims[0]['claim'] === 'approved claim');

$db->query("INSERT INTO m_reviews (product_id,name,email,rating,title,body,status,verified) VALUES
  (923001,'A','a@example.test',5,'Good','Approved body','approved',1),
  (923001,'B','b@example.test',1,'No','Pending body','pending',0)");
$reviews = reviews_for(923001);
fixes_check('review helpers read approved reviews only', count($reviews) === 1 && $reviews[0]['body'] === 'Approved body');

$phone = sms_normalize_phone('08031234567');
fixes_check('Nigerian phone normalisation returns E.164', $phone === '+2348031234567');
$db->query("DELETE FROM m_sms_log WHERE phone='".$db->real_escape_string($phone)."'");
fixes_check('sms_send log driver succeeds', sms_send($phone, 'Your code is 123456', 'otp'));
$redacted = fixes_scalar($db, "SELECT message_redacted FROM m_sms_log WHERE phone='".$db->real_escape_string($phone)."' ORDER BY id DESC LIMIT 1");
fixes_check('sms_send redacts otp digit sequences', strpos($redacted, '123456') === false && strpos($redacted, '[redacted]') !== false);

$otpPhone = '+2348031234568';
$db->query("DELETE FROM m_otp_codes WHERE phone='".$db->real_escape_string($otpPhone)."'");
fixes_check('otp issue succeeds', otp_issue($db, $otpPhone, 'phone_register'));
$code = $GLOBALS['upward_last_otp'][$otpPhone]['phone_register'] ?? '';
fixes_check('otp verify succeeds with issued code', $code !== '' && otp_verify($db, $otpPhone, 'phone_register', $code));
fixes_check('otp is single use', !otp_verify($db, $otpPhone, 'phone_register', $code));
fixes_check('otp wrong code fails', otp_issue($db, $otpPhone, 'phone_register') && !otp_verify($db, $otpPhone, 'phone_register', '000000'));
$hash = otp_hash($otpPhone, 'phone_register', '111111');
$db->query("INSERT INTO m_otp_codes (phone,purpose,code_hash,expires_at,attempts) VALUES ('{$otpPhone}','phone_register','{$hash}',NOW()-INTERVAL 1 MINUTE,0)");
fixes_check('otp expiry fails verification', !otp_verify($db, $otpPhone, 'phone_register', '111111'));
$hash = otp_hash($otpPhone, 'phone_register', '222222');
$db->query("INSERT INTO m_otp_codes (phone,purpose,code_hash,expires_at,attempts) VALUES ('{$otpPhone}','phone_register','{$hash}',NOW()+INTERVAL 10 MINUTE,5)");
fixes_check('otp attempts limit blocks verification', !otp_verify($db, $otpPhone, 'phone_register', '222222'));
$ratePhone = '+2348031234569';
$db->query("DELETE FROM m_otp_codes WHERE phone='{$ratePhone}'");
$r1 = otp_issue($db, $ratePhone, 'phone_register'); $r2 = otp_issue($db, $ratePhone, 'phone_register'); $r3 = otp_issue($db, $ratePhone, 'phone_register'); $r4 = otp_issue($db, $ratePhone, 'phone_register');
fixes_check('otp rate limit blocks fourth issue in 15 minutes', $r1 && $r2 && $r3 && !$r4);

$dupPhone = '+2348031234570';
$db->query("DELETE FROM m_verified_phones WHERE phone='{$dupPhone}'");
$stmt = $db->prepare("INSERT INTO m_verified_phones (phone,user_id,verified_at) VALUES (?, 'FIXES-U1', NOW())");
$stmt->bind_param('s', $dupPhone); $stmt->execute();
$stmt = $db->prepare("INSERT IGNORE INTO m_verified_phones (phone,user_id,verified_at) VALUES (?, 'FIXES-U2', NOW())");
$stmt->bind_param('s', $dupPhone); $stmt->execute();
fixes_check('one account per verified phone is enforced', (int)fixes_scalar($db, "SELECT COUNT(*) FROM m_verified_phones WHERE phone='{$dupPhone}'") === 1);

$orderRef = 'UP-F1E2D3C4';
$db->query("DELETE FROM m_email_queue WHERE dedupe_key='payment-link:{$orderRef}'");
$db->query("DELETE FROM m_orders WHERE ref='{$orderRef}'");
$db->query("INSERT INTO m_orders (ref,email,name,status,payment_status,total,currency,amount_expected) VALUES ('{$orderRef}','paylink@example.test','Pay Link','reserved','unpaid',42.00,'USD',42.00)");
fixes_check('payment link email enqueues once', order_payment_link_email($db, $orderRef) && !order_payment_link_email($db, $orderRef) && (int)fixes_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key='payment-link:{$orderRef}'") === 1);

echo $failures === 0 ? "\nFIXES INTEGRATION PASS\n" : "\n{$failures} FIXES INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
