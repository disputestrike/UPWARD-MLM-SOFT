<?php
declare(strict_types=1);

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/admin/inc.php';
$db = db(); if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function reports_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function reports_col(mysqli $db, string $table, string $name, string $definition): void {
  $t = $db->real_escape_string($table); $n = $db->real_escape_string($name);
  $r = $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}' AND COLUMN_NAME='{$n}'");
  if ((int)$r->fetch_row()[0] === 0 && !$db->query("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}")) throw new RuntimeException($db->error);
}
function reports_blank(string $type): string { return in_array($type, ['int','bigint','tinyint','smallint','mediumint','float','double','decimal'], true) ? '0' : (in_array($type, ['date'], true) ? '1970-01-01' : (in_array($type, ['datetime','timestamp'], true) ? date('Y-m-d H:i:s') : '')); }
function reports_product(mysqli $db, int $id, string $name, int $qty): void {
  $db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
  foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '1'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''"] as $col=>$def) reports_col($db, 'eshop_products', $col, $def);
  $vals = [];
  $q = $db->query("SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE '%auto_increment%'");
  while ($row = $q->fetch_assoc()) $vals[$row['COLUMN_NAME']] = reports_blank(strtolower($row['DATA_TYPE']));
  $vals = array_merge($vals, ['product_id'=>(string)$id,'product_name'=>$name,'qty'=>(string)$qty,'price'=>'30','points'=>'25','bv'=>'25','status'=>'1','sku'=>'RST-'.$id]);
  $cols = array_keys($vals); $sql = "REPLACE INTO eshop_products (`".implode('`,`', $cols)."`) VALUES (".implode(',', array_fill(0, count($cols), '?')).")";
  $stmt = $db->prepare($sql); $types = str_repeat('s', count($cols)); $params = array_values($vals); $stmt->bind_param($types, ...$params); $stmt->execute();
}
function reports_order(mysqli $db, string $ref, int $pid, string $user, string $email, string $name, string $currency, string $country, float $rate, float $total, string $channel, string $status='captured'): int {
  $paid = date('Y-m-d H:i:s', strtotime('-2 days'));
  $stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,subtotal,commissionable_subtotal,commissionable_bv,discount,shipping,tax,total,currency,amount_expected,amount_captured,payment_status,paid_at,status,country_code,sales_rate,commission_rate,price_channel,source) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'test')");
  $sub = $total - 5; $bv = 25.0; $discount = 0.0; $shipping = 0.0; $tax = 5.0; $expected = $total; $captured = $total; $orderStatus = $status === 'unpaid' ? 'reserved' : 'paid'; $commissionRate = 1.0;
  $stmt->bind_param('ssssdddddddsddssssdds', $ref, $user, $email, $name, $sub, $sub, $bv, $discount, $shipping, $tax, $total, $currency, $expected, $captured, $status, $paid, $orderStatus, $country, $rate, $commissionRate, $channel);
  $stmt->execute(); $oid = $stmt->insert_id;
  $item = $db->prepare('INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub) VALUES (?,?,?,?,?,?,?,?,0)');
  $qty = 1; $price = $sub; $itemName = 'Reports Product'; $item->bind_param('iisidddd', $oid, $pid, $itemName, $qty, $price, $bv, $bv, $sub); $item->execute();
  return $oid;
}

$prefix = 'RST-';
$db->query("DELETE oi FROM m_order_items oi JOIN m_orders o ON o.id=oi.order_id WHERE o.ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_payment_adjustments WHERE order_ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_orders WHERE ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_stock_movements WHERE product_id IN (990020,990021)");
$db->query("DELETE FROM m_stock_receipts WHERE receipt_ref LIKE '{$prefix}%'");
$db->query("DELETE FROM eshop_products WHERE product_id IN (990020,990021)");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id IN ('RSTBP1','RSTBP2','RSTBP3')");
$db->query("DELETE FROM m_legacy_record_versions WHERE run_ref='rst-test'");
$db->query("DELETE FROM m_volume_events WHERE volume_ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_compensation_awards WHERE award_ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_compensation_periods WHERE period_ref LIKE '{$prefix}%'");
$db->query("DELETE FROM m_compensation_payout_requests WHERE request_ref LIKE '{$prefix}%'");
$db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('stock.low_threshold','20','reports-test') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)");

reports_product($db, 990020, 'Reports Stock A', 5);
reports_product($db, 990021, 'Reports Stock B', 30);

try { stock_movement_record($db, 990020, -99, 'oversell-test', 'reports-test', 'RST-BAD'); reports_check('stock_movement_record rejects below zero', false); }
catch (Throwable $e) { reports_check('stock_movement_record rejects below zero', $e->getMessage() === 'stock_below_zero'); }
stock_movement_record($db, 990020, -2, 'sale-test', 'reports-test', 'RST-SALE');
stock_receive($db, 990020, 10, 'Fixture Supplier', 'B1', date('Y-m-d', strtotime('+1 year')), 'reports-test', 'RST-GRN');
stock_adjust($db, 990020, -3, 'cycle count', 'reports-test', 'RST-ADJ');
$qty = (int)$db->query('SELECT qty FROM eshop_products WHERE product_id=990020')->fetch_row()[0];
$moves = (int)$db->query('SELECT COUNT(*) FROM m_stock_movements WHERE product_id=990020')->fetch_row()[0];
reports_check('goods in and adjustment update stock and log movements', $qty === 10 && $moves === 3);
reports_check('low stock returns product under threshold', count(array_filter(stock_low_items($db), fn($r) => (int)$r['product_id'] === 990020)) === 1);

$sourceHash = str_repeat('a', 64);
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256,created_at) VALUES ('RSTP1','distributor','RSTBP1','bp1@example.test',SHA2('bp1@example.test',256),'Report BP One',1,'active','source_verified',?,NOW())");
$stmt->bind_param('s', $sourceHash); $stmt->execute();
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256,created_at) VALUES ('RSTP2','distributor','RSTBP2','bp2@example.test',SHA2('bp2@example.test',256),'Report BP Two',1,'active','source_verified',?,NOW())");
$stmt->bind_param('s', $sourceHash); $stmt->execute();
/* a second member ID on BP One's email (IDs by owner), and the original software naming RSTBP1 as RSTBP2's master account */
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256,created_at) VALUES ('RSTP3','distributor','RSTBP3','bp1@example.test',SHA2('bp1@example.test',256),'Report BP Three',1,'active','source_verified',?,NOW())");
$stmt->bind_param('s', $sourceHash); $stmt->execute();
foreach ([['rst-1', 'RSTBP1', ''], ['rst-2', 'RSTBP2', 'RSTBP1']] as [$pk, $member, $master]) {
  $payload = json_encode(['user_id' => $member, 'master_account' => $master]); $sha = hash('sha256', (string)$payload);
  $stmt = $db->prepare("INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('rst-test','user_registration',?,?,?,?)");
  $stmt->bind_param('ssss', $pk, $member, $sha, $payload); $stmt->execute();
}
$oid1 = reports_order($db, 'RST-USD', 990020, 'RSTBP1', 'owner@example.test', 'Owner Customer', 'USD', 'US', 1, 100, 'retail');
$oid2 = reports_order($db, 'RST-NGN', 990020, 'RSTBP1', 'buyer@example.test', 'Naira Buyer', 'NGN', 'NG', 1500, 150000, 'member_online');
$oid3 = reports_order($db, 'RST-REF', 990021, '', 'refund@example.test', 'Refund Buyer', 'USD', 'US', 1, 50, 'retail', 'refunded');
$db->query("UPDATE m_orders SET amount_refunded=20,payment_status='refunded' WHERE ref='RST-REF'");
$db->query("INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency) VALUES ('RST-REF','test','RST-EVT','RST-ADJ','refund',20,'USD')");
$db->query("INSERT INTO m_volume_events (volume_ref,source_event_ref,participant_id,source_participant_id,volume_type,leg,bv,status,occurred_at) VALUES ('RST-VOL','RST-EVT','RSTBP1','RSTBP2','team','L',75,'captured',NOW())");
$db->query("INSERT INTO m_compensation_periods (period_ref,starts_at,ends_at,plan_version,status) VALUES ('RST-WEEK',DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_ADD(NOW(),INTERVAL 4 DAY),'test','posted')");
$db->query("INSERT INTO m_compensation_awards (award_ref,period_ref,participant_id,bonus_type,gross_amount,status) VALUES ('RST-AWARD','RST-WEEK','RSTBP1','customer',12.50,'posted')");
$db->query("INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,currency,status,requested_by,requested_at) VALUES ('RST-PAYOUT','RSTBP1',10,'USD','requested','reports-test',NOW())");

$from = date('Y-m-d', strtotime('-7 days')); $to = date('Y-m-d', strtotime('+1 day')); $filters = ['from'=>$from,'to'=>$to];
foreach (array_keys(reports_catalog()) as $type) reports_check("report helper {$type} returns rows", count(report_rows($db, $type, $filters)) > 0);
/* Scoped to this test's Brand Partner so orders from other suites in the window cannot change it:
   $100 in USD plus NGN 150,000 at a frozen 1,500 = $200. */
$partner = array_values(array_filter(report_rows($db, 'partner-sales', $filters), fn($r) => $r['member_id'] === 'RSTBP1'));
$usdTotal = array_sum(array_map(fn($r) => (float)$r['usd_total'], $partner));
reports_check('mixed currencies convert through frozen sales_rate', count($partner) === 2 && abs($usdTotal - 200.0) < 0.01);
$csv = report_csv_string(report_columns('sales-country'), report_rows($db, 'sales-country', $filters));
reports_check('CSV output has header and rows', substr_count(trim($csv), "\n") >= 1 && str_starts_with($csv, 'country_code,currency'));
$orders = reports_orders_query($db, ['q'=>'owner','status'=>'paid','payment_status'=>'captured','country'=>'US','channel'=>'retail','from'=>$from,'to'=>$to,'per_page'=>25]);
reports_check('orders search/filter/pagination helper finds owner order', $orders['total'] === 1 && $orders['rows'][0]['ref'] === 'RST-USD' && $orders['pages'] === 1);
reports_check('invoice access allows owning customer', invoice_order_access_allowed(['user_id'=>'CUST1','email'=>'owner@example.test'], ['user_id'=>'CUST1','email'=>'owner@example.test'], null, '') === true);
reports_check('invoice access rejects other customer', invoice_order_access_allowed(['user_id'=>'CUST1','email'=>'owner@example.test'], ['user_id'=>'CUST2','email'=>'other@example.test'], null, '') === false);
putenv('ADMIN_OPERATORS_JSON=[{"id":"rep-op","role":"stockist"}]');
$_SESSION['m_admin_operator_id']='rep-op';$_SESSION['m_admin_role']='stockist';
reports_check('stockist operators cannot open commission or payout reports', !report_allowed_for_role('commission-stream') && !report_allowed_for_role('payouts') && report_allowed_for_role('low-stock'));
$_SESSION['m_admin_role']='finance';
reports_check('finance operators can open commission reports', report_allowed_for_role('commission-stream'));
unset($_SESSION['m_admin_operator_id'],$_SESSION['m_admin_role']);putenv('ADMIN_OPERATORS_JSON');
$_SESSION['m_admin']=1;$_SESSION['m_admin_last_seen']=time()-4000;$_SESSION['m_admin_authenticated_at']=time()-4000;
reports_check('an expired admin session does not unlock invoices', !invoice_admin_session_ok());
$_SESSION['m_admin_last_seen']=time();$_SESSION['m_admin_authenticated_at']=time();
reports_check('a live admin session unlocks invoices', invoice_admin_session_ok());
unset($_SESSION['m_admin'],$_SESSION['m_admin_last_seen'],$_SESSION['m_admin_authenticated_at']);


/* Country limits on the Joining report. A partner with no profile country is placed by their own verified payout
   account. The scope column was unqualified, so inside the payout subquery it bound to m_people's own column and
   took the newest verified payout account of ANY partner. */
$db->query("DELETE pp FROM m_payout_profiles pp JOIN m_people p ON p.person_ref=pp.person_ref WHERE p.legacy_distributor_id LIKE 'RSTJ%'");
$db->query("DELETE FROM m_member_profiles WHERE member_id LIKE 'RSTJ%'");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id LIKE 'RSTJ%'");
$db->query("DELETE FROM m_admin_operators WHERE operator_id IN ('rstj-ng','rstj-us')");
$jPerson = static function (string $id) use ($db): string {
  $ref = 'PRSTJ-'.$id; $sha = hash('sha256', $id); $name = 'Joining '.$id;
  $st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,display_name,status,source_record_sha256) VALUES (?,'distributor',?,?,'active',?)");
  $st->bind_param('ssss', $ref, $id, $name, $sha); $st->execute();
  return $ref;
};
$jPay = static function (string $personRef, string $country, string $tag) use ($db): void {
  $pref = 'PP-RSTJ'.$tag;
  $st = $db->prepare("INSERT INTO m_payout_profiles (profile_ref,person_ref,country_code,bank_name,account_name,account_number,status) VALUES (?,?,?,'Test Bank','Joining Test','0123456789','verified')");
  $st->bind_param('sss', $pref, $personRef, $country); $st->execute();
};
$jPay($jPerson('RSTJA'), 'US', 'A');   // A: no profile country, their own verified payout account in the US
$jPerson('RSTJC');                     // C: no country anywhere
$jPay($jPerson('RSTJB'), 'NG', 'B');   // B: the newest verified payout account of anyone, in Nigeria
foreach ([['rstj-ng', 'NG'], ['rstj-us', 'US']] as [$jOp, $jCc]) {
  $jEmail = $jOp.'@example.test';
  $st = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,password_hash,role,warehouse_scope,status,mfa_secret_encrypted,session_version,invited_by,country_scope) VALUES (?,?,'set','finance','','active','',1,'test-reports',?)");
  $st->bind_param('sss', $jOp, $jEmail, $jCc); $st->execute();
}
$jSeen = static function (string $op) use ($db, $filters): array {
  if ($op === '') unset($_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role']);
  else { $_SESSION['m_admin_operator_id'] = $op; $_SESSION['m_admin_role'] = 'finance'; members_operator_row($db, $op, true); }
  $ids = array_values(array_filter(array_column(report_rows($db, 'joining', $filters), 'member_id'), static fn ($m) => str_starts_with((string)$m, 'RSTJ')));
  sort($ids, SORT_STRING);
  return $ids;
};
$jNg = $jSeen('rstj-ng'); $jUs = $jSeen('rstj-us'); $jAll = $jSeen('');
reports_check('Joining report, country limits: a partner with no profile country is in the country of their own verified payout account, never another partner\'s (Nigeria sees B only, the US sees A only, nobody limited sees C, no limit sees all three) '.json_encode([$jNg, $jUs, $jAll]),
  $jNg === ['RSTJB'] && $jUs === ['RSTJA'] && $jAll === ['RSTJA', 'RSTJB', 'RSTJC']);
$jThrows = static function (string $col): bool { try { admin_member_country_sql($col); return false; } catch (InvalidArgumentException $e) { return true; } };
reports_check('the member country filter refuses a column without its table (it would bind inside its own subqueries) and takes alias.column or a ? placeholder',
  $jThrows('legacy_distributor_id') && $jThrows('participant_id') && $jThrows('member_id') && !$jThrows('jp.legacy_distributor_id') && !$jThrows('?'));
$db->query("DELETE pp FROM m_payout_profiles pp JOIN m_people p ON p.person_ref=pp.person_ref WHERE p.legacy_distributor_id LIKE 'RSTJ%'");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id LIKE 'RSTJ%'");
$db->query("DELETE FROM m_admin_operators WHERE operator_id IN ('rstj-ng','rstj-us')");

echo $failures === 0 ? "\nREPORTS INTEGRATION PASS\n" : "\n{$failures} REPORTS INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
