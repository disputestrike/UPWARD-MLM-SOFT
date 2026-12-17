<?php
declare(strict_types=1);
/*
 * Partner facts for the Reward Plan (m/inc/partner_facts.php, migration 20261217_100): who joined when, who has bought a
 * pack (old system, old mark only, or this site), the first pack on this site, and each customer's first order. Every case
 * runs inside one transaction that is rolled back, so the database is left as it was; the job's own run at the end is
 * emptied again if the tables were empty before it.
 */
putenv('APP_ENV=test'); putenv('APP_SECRET=partner-facts-test-secret-at-least-32-characters'); putenv('APP_URL=https://upward.test');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_SERVER['REQUEST_URI'] = '/';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/partner_facts.php';

$failures = 0; $passes = 0;
function pf_ok(string $label, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS - ' : 'FAIL - ').$label.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; $ok ? $passes++ : $failures++; }
function pf_run(mysqli $db, string $sql): int { if (!$db->query($sql)) { fwrite(STDERR, 'FAIL - fixture: '.$db->error.' :: '.substr($sql, 0, 200)."\n"); exit(1); } return (int)$db->insert_id; }
function pf_one(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

/* ---------- 1. the migration ---------- */
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}
$migration = require __DIR__.'/../database/migrations/20261217_100_partner_facts.php';
$shape = static fn(): string => json_encode([$db->query('SHOW COLUMNS FROM m_partner_facts')->fetch_all(), $db->query('SHOW COLUMNS FROM m_customer_first_orders')->fetch_all()]);
$before = $shape(); $again = ''; try { $migration['up']($db); } catch (Throwable $error) { $again = $error->getMessage(); }
pf_ok('migration 100 made both tables and is safe to run again', partner_facts_ready($db) && $again === '' && $shape() === $before, $again);

/* ---------- 2. the small rules ---------- */
pf_ok('a UTC time becomes its Lagos date: 11:30 pm UTC is the next day in Lagos', partner_facts_lagos_date('2026-12-10 23:30:00') === '2026-12-11' && partner_facts_lagos_date('2026-12-10 22:59:59') === '2026-12-10');
pf_ok('no time, a zero time or nonsense gives no date', partner_facts_lagos_date('') === '' && partner_facts_lagos_date(null) === '' && partner_facts_lagos_date('0000-00-00 00:00:00') === '' && partner_facts_lagos_date('not a time') === '');
pf_ok('an old date is read with or without its time, and a date that does not exist is refused', partner_facts_old_date('2024-03-07') === '2024-03-07' && partner_facts_old_date('2024-03-07 10:11:12') === '2024-03-07'
    && partner_facts_old_date('2024-02-30') === '' && partner_facts_old_date('0000-00-00') === '' && partner_facts_old_date('') === '' && partner_facts_old_date('07/03/2024') === '');
$newBuyer = ['first_pack_where' => 'new', 'first_pack_at' => '2026-12-12 10:00:00'];
pf_ok('bought a pack before a time: an old buyer always; a new buyer only strictly before; never and nothing do not count',
    partner_facts_bought_pack(['first_pack_where' => 'old'], '2020-01-01 00:00:00') && partner_facts_bought_pack(['first_pack_where' => 'old_mark'], '2020-01-01 00:00:00')
    && !partner_facts_bought_pack($newBuyer, '2026-12-12 10:00:00') && partner_facts_bought_pack($newBuyer, '2026-12-12 10:00:01')
    && !partner_facts_bought_pack(['first_pack_where' => null], '2030-01-01 00:00:00') && !partner_facts_bought_pack(null, '2030-01-01 00:00:00'));

/* ---------- 3. the old pack records, made here when this database has none (a table, so before the transaction) ---------- */
$madeOldPacks = !partner_facts_has_columns($db, 'lifejacket_subscription', ['id', 'user_id', 'date']);
if ($madeOldPacks) pf_run($db, "CREATE TABLE lifejacket_subscription (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(255) NULL, package VARCHAR(100) NOT NULL DEFAULT '', `date` DATE NULL)");
/* whatever happens below, the made-up table and the one committed partner (section 8) do not stay behind */
register_shutdown_function(static function () use ($db, $madeOldPacks): void {
    if ($madeOldPacks) @$db->query('DROP TABLE IF EXISTS lifejacket_subscription');
    @$db->query("DELETE FROM m_partner_facts WHERE member_id='PF-JOBCHECK'");
    @$db->query("DELETE FROM m_legacy_record_versions WHERE run_ref='pf-job'");
    @$db->query("DELETE FROM m_people WHERE person_ref='PFREF-PF-JOBCHECK'");
});
$facts0 = (int)pf_one($db, 'SELECT COUNT(*) FROM m_partner_facts'); $firsts0 = (int)pf_one($db, 'SELECT COUNT(*) FROM m_customer_first_orders');

$db->begin_transaction();
$baseline = partner_facts_refresh($db);   /* whatever partners this database already holds: the cases below are counted on top */

$person = static function (string $id, string $createdAt) use ($db): void {
    pf_run($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256,created_at)
        VALUES ('PFREF-{$id}','distributor','{$id}','".strtolower($id)."@facts.test','".hash('sha256', $id)."','Facts {$id}','active','".hash('sha256', 'pf'.$id)."','{$createdAt}')");
};
$oldRecord = static function (string $id, array $payload, string $pk = '') use ($db): void {
    $json = $db->real_escape_string(json_encode($payload));
    pf_run($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json)
        VALUES ('pf-run','user_registration','".($pk !== '' ? $pk : $id)."','{$id}','".hash('sha256', $json)."','{$json}')");
};
$oldPack = static fn(string $userId, ?string $date): int => pf_run($db, "INSERT INTO lifejacket_subscription (user_id,package,`date`) VALUES ('".$db->real_escape_string($userId)."','5',".($date === null ? 'NULL' : "'{$date}'").')');
$orderAs = static function (string $ref, string $userId, string $email, string $status, ?string $paidAt, string $createdAt, bool $pack = true) use ($db): void {
    $id = pf_run($db, "INSERT INTO m_orders (ref,email,user_id,status,payment_status,total,paid_at,created_at) VALUES ('{$ref}','".$db->real_escape_string($email)."','{$userId}','paid','{$status}',120,"
        .($paidAt === null ? 'NULL' : "'{$paidAt}'").",'{$createdAt}')");
    pf_run($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_pack) VALUES ({$id},0,'".($pack ? 'Standard Pack' : 'One bottle')."',1,120,".($pack ? 1 : 0).')');
};
$order = static fn(string $ref, string $userId, string $status, ?string $paidAt, string $createdAt, bool $pack = true) => $orderAs($ref, $userId, strtolower($userId).'@facts.test', $status, $paidAt, $createdAt, $pack);
$sale = static function (string $purchaser, string $orderRef, string $at, string $type = 'product_sale', string $sponsor = 'PF-SPONSOR') use ($db): void {
    $ref = 'PFEV-'.$type.'-'.$orderRef.'-'.substr(hash('sha256', $purchaser.$at), 0, 8);
    pf_run($db, "INSERT INTO m_compensation_events (event_ref,order_ref,purchaser_id,sponsor_id,event_type,commissionable_sales,commissionable_bv,source_digest,occurred_at)
        VALUES ('{$ref}','{$orderRef}','{$purchaser}','{$sponsor}','{$type}',36,25,'".hash('sha256', $ref)."','{$at}')");
};

/* old members */
$person('PF-OLDPACK', '2026-11-25 09:00:00'); $oldRecord('PF-OLDPACK', ['user_plan' => '5', 'registration_date' => '2024-03-07']);
$firstPack = $oldPack('PF-OLDPACK', '2024-03-08'); $oldPack('PF-OLDPACK', '2024-09-01');
$person('PF-OLDMARK', '2026-11-25 09:00:00'); $oldRecord('PF-OLDMARK', ['user_plan' => '5', 'registration_date' => '2024-05-01']);
$person('PF-RESET', '2026-11-25 09:00:00'); $oldRecord('PF-RESET', ['user_plan' => '0', 'registration_date' => '2024-06-01']); $oldPack('PF-RESET', '2024-06-02');
$person('PF-FREE', '2026-11-25 09:00:00'); $oldRecord('PF-FREE', ['user_plan' => '0', 'registration_date' => '2025-01-15']);
$person('PF-MULTI', '2026-11-25 09:00:00'); $oldRecord('PF-MULTI', ['user_plan' => '5', 'registration_date' => '2023-01-01'], 'PF-MULTI-a'); $oldRecord('PF-MULTI', ['user_plan' => '0', 'registration_date' => '2023-02-02'], 'PF-MULTI-b');
$person('PF-BADDATE', '2026-11-25 23:30:00'); $oldRecord('PF-BADDATE', ['user_plan' => 'x', 'registration_date' => 'soon']);
$person('PF-CASE', '2026-11-25 09:00:00'); $oldRecord('PF-CASE', ['user_plan' => '3', 'registration_date' => '2024-07-07']); $casePack = $oldPack(' pf-case ', '2024-07-08');
$person('PF-NODATE', '2026-11-25 09:00:00'); $oldRecord('PF-NODATE', ['user_plan' => '5', 'registration_date' => '2024-08-08']); $noDatePack = $oldPack('PF-NODATE', null);
$person('PF-OLDSITE', '2026-11-25 09:00:00'); $oldRecord('PF-OLDSITE', ['user_plan' => '5', 'registration_date' => '2024-04-04']); $oldPack('PF-OLDSITE', '2024-04-05');
$order('PF-O-OS1', 'PF-OLDSITE', 'captured', '2026-12-14 08:00:00', '2026-12-14 07:59:00');
/* members who joined on this site */
$person('PF-NEW', '2026-12-10 23:30:00');
$person('PF-NEWPACK', '2026-12-01 10:00:00');
$order('PF-O-NP0', 'PF-NEWPACK', 'unpaid', null, '2026-12-02 09:00:00');                         /* never paid */
$order('PF-O-NP1', 'PF-NEWPACK', 'refunded', '2026-12-03 09:00:00', '2026-12-03 08:59:00');       /* paid, then fully refunded */
$order('PF-O-NP2', 'PF-NEWPACK', 'captured', '2026-12-12 10:00:00', '2026-12-12 09:59:00', false); /* paid, no pack in it */
$order('PF-O-NP3', 'PF-NEWPACK', 'partially_refunded', '2026-12-12 23:15:00', '2026-12-12 23:14:00');
$order('PF-O-NP4', 'PF-NEWPACK', 'captured', '2026-12-13 10:00:00', '2026-12-13 09:59:00');
$person('PF-NOPAID', '2026-12-01 10:00:00');
$order('PF-O-NOP', 'PF-NOPAID', 'captured', null, '2026-12-05 12:00:00');                         /* no paid time: the order's own time */
/* customers and the first order of each */
$sale('EMAIL-PFCUST1', 'PF-C1-A', '2026-12-01 10:00:00'); $sale('EMAIL-PFCUST1', 'PF-C1-B', '2026-12-08 10:00:00');
$sale('EMAIL-PFCUST2', 'PF-C2-A', '2026-12-01 10:00:00'); $sale('EMAIL-PFCUST2', 'PF-C2-A', '2026-12-04 10:00:00', 'refund_full'); $sale('EMAIL-PFCUST2', 'PF-C2-B', '2026-12-09 10:00:00');
$sale('PF-CUST3', 'PF-C3-A', '2026-12-02 10:00:00', 'product_sale', 'PF-NEWPACK');
$sale('PF-NEWPACK', 'PF-NP-OWN', '2026-12-02 11:00:00');   /* a partner's own order is not a customer's */
$sale('EMAIL-PFCUST4', 'PF-C4-A', '2026-12-05 10:00:00', 'refund_full');   /* only a refund: no first order */
/* rows that no longer belong */
pf_run($db, "INSERT INTO m_partner_facts (member_id,person_id,origin,signed_up_on) VALUES ('PF-GONE',0,'new','2026-01-01')");
pf_run($db, "INSERT INTO m_customer_first_orders (customer_id,order_ref,ordered_at) VALUES ('EMAIL-PFGONE','PF-X','2026-01-01 00:00:00')");

$s = partner_facts_refresh($db);
$f = static fn(string $id): array => partner_facts_get($db, $id) ?? [];
$d = static fn(string $k) => $s[$k] - $baseline[$k];

/* ---------- 4. the partners ---------- */
pf_ok('an old buyer with pack records: old, their sign-up date, the earliest pack record and its date',
    ($o = $f('PF-OLDPACK')) && $o['origin'] === 'old' && $o['signed_up_on'] === '2024-03-07' && $o['signed_up_at'] === null && $o['first_pack_where'] === 'old'
    && $o['first_pack_ref'] === 'lifejacket_subscription:'.$firstPack && $o['first_pack_on'] === '2024-03-08' && $o['first_pack_at'] === null && $o['site_first_pack_at'] === null, json_encode($f('PF-OLDPACK')));
pf_ok('an old buyer with no pack record counts as bought, as old mark only', ($o = $f('PF-OLDMARK')) && $o['first_pack_where'] === 'old_mark' && $o['first_pack_ref'] === '' && $o['first_pack_on'] === null, json_encode($f('PF-OLDMARK')));
pf_ok('a pack record on an account the old office reset to Free User does not count', ($o = $f('PF-RESET')) && $o['origin'] === 'old' && $o['first_pack_where'] === null && $o['first_pack_ref'] === '', json_encode($f('PF-RESET')));
pf_ok('an old Free User has never bought, and keeps the old sign-up date', ($o = $f('PF-FREE')) && $o['first_pack_where'] === null && $o['signed_up_on'] === '2025-01-15');
pf_ok('marked as bought on any kept copy counts; the sign-up date comes from the latest copy', ($o = $f('PF-MULTI')) && $o['first_pack_where'] === 'old_mark' && $o['signed_up_on'] === '2023-02-02', json_encode($f('PF-MULTI')));
pf_ok('an unreadable old date falls back to the Lagos date the account was made here, and a plan that is not a number is not a pack',
    ($o = $f('PF-BADDATE')) && $o['signed_up_on'] === '2026-11-26' && $o['first_pack_where'] === null, json_encode($f('PF-BADDATE')));
pf_ok('a pack record matches its member whatever the case or spaces', ($o = $f('PF-CASE')) && $o['first_pack_where'] === 'old' && $o['first_pack_ref'] === 'lifejacket_subscription:'.$casePack, json_encode($f('PF-CASE')));
pf_ok('a pack record with no date still counts, with no date', ($o = $f('PF-NODATE')) && $o['first_pack_where'] === 'old' && $o['first_pack_ref'] === 'lifejacket_subscription:'.$noDatePack && $o['first_pack_on'] === null, json_encode($f('PF-NODATE')));
pf_ok('an old buyer who buys a pack here stays an old buyer, and the pack here is kept for Superstar',
    ($o = $f('PF-OLDSITE')) && $o['first_pack_where'] === 'old' && $o['site_first_pack_ref'] === 'PF-O-OS1' && $o['site_first_pack_at'] === '2026-12-14 08:00:00', json_encode($f('PF-OLDSITE')));
pf_ok('a new partner: new, the exact sign-up time, its Lagos date (11:30 pm UTC is the next day), never bought',
    ($o = $f('PF-NEW')) && $o['origin'] === 'new' && $o['signed_up_at'] === '2026-12-10 23:30:00' && $o['signed_up_on'] === '2026-12-11' && $o['first_pack_where'] === null, json_encode($f('PF-NEW')));
pf_ok('a new buyer\'s first pack is the first one paid and not fully refunded: not the unpaid, the refunded or the one with no pack',
    ($o = $f('PF-NEWPACK')) && $o['first_pack_where'] === 'new' && $o['first_pack_ref'] === 'PF-O-NP3' && $o['first_pack_at'] === '2026-12-12 23:15:00' && $o['first_pack_on'] === '2026-12-13'
    && $o['site_first_pack_ref'] === 'PF-O-NP3', json_encode($f('PF-NEWPACK')));
pf_ok('a paid pack with no paid time counts from the order\'s own time', ($o = $f('PF-NOPAID')) && $o['first_pack_where'] === 'new' && $o['first_pack_at'] === '2026-12-05 12:00:00', json_encode($f('PF-NOPAID')));
pf_ok('the counts add up: 12 partners more, 9 old and 3 new; bought 8 (4 old record, 2 old mark, 2 here), never 4; one reset record noted; one unreadable date',
    $d('partners') === 12 && $d('old') === 9 && $d('new') === 3 && $d('bought') === 8 && $d('old_pack') === 4 && $d('old_mark') === 2 && $d('new_pack') === 2 && $d('never') === 4
    && $d('old_reset') === 1 && $d('old_date_unknown') === 1 && $s['old_pack_records'] === 'present', json_encode(array_map(static fn($k) => $s[$k] - $baseline[$k], array_diff(array_keys($s), ['old_pack_records']))));

/* ---------- 5. the customers ---------- */
$first = static fn(string $id): array => $db->query("SELECT order_ref,ordered_at,sponsor_id FROM m_customer_first_orders WHERE customer_id='{$id}'")->fetch_assoc() ?: [];
pf_ok('a customer\'s first order is their earliest sale', $first('EMAIL-PFCUST1') === ['order_ref' => 'PF-C1-A', 'ordered_at' => '2026-12-01 10:00:00', 'sponsor_id' => 'PF-SPONSOR']);
pf_ok('an order fully refunded is not the first: the next one is', ($first('EMAIL-PFCUST2')['order_ref'] ?? '') === 'PF-C2-B');
pf_ok('a customer with a member ID keeps the partner who brought them', $first('PF-CUST3') === ['order_ref' => 'PF-C3-A', 'ordered_at' => '2026-12-02 10:00:00', 'sponsor_id' => 'PF-NEWPACK']);
pf_ok('a partner\'s own order makes no customer row, and a refund alone makes none', $first('PF-NEWPACK') === [] && $first('EMAIL-PFCUST4') === []);
pf_ok('rows that no longer belong are removed', partner_facts_get($db, 'PF-GONE') === null && $first('EMAIL-PFGONE') === [] && $s['removed'] >= 2 && $d('customers') === 3, (string)$s['removed']);

/* ---------- 6. run again ---------- */
$s2 = partner_facts_refresh($db);
pf_ok('run again with nothing changed, it writes and removes nothing', $s2['written'] === 0 && $s2['removed'] === 0 && $s2['partners'] === $s['partners'], json_encode([$s2['written'], $s2['removed']]));
pf_run($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PF-O-NP3'");
$s3 = partner_facts_refresh($db);
pf_ok('a first pack refunded in full later moves the first pack to the next paid one', ($f('PF-NEWPACK')['first_pack_ref'] ?? '') === 'PF-O-NP4' && $s3['written'] >= 1);
pf_run($db, "INSERT INTO lifejacket_subscription (user_id,package,`date`) VALUES ('PF-OLDMARK','5','2024-05-02')");
partner_facts_refresh($db);
pf_ok('an old mark becomes an old record when the record turns up', ($f('PF-OLDMARK')['first_pack_where'] ?? '') === 'old');

/* ---------- 6b. the same answers as the shop, and the harder orderings ---------- */
$before6 = partner_facts_refresh($db);
/* a pack paid on the partner's own email before they had an ID here, or on an ID that is nobody's member ID, is theirs */
$person('PF-GUESTPACK', '2026-12-01 10:00:00'); $orderAs('PF-O-GP1', '', 'PF-GuestPack@facts.test', 'captured', '2026-12-06 10:00:00', '2026-12-06 09:59:00');
$person('PF-SHOPACCT', '2026-12-01 10:00:00'); $orderAs('PF-O-SA1', 'NG900001', 'pf-shopacct@facts.test', 'captured', '2026-12-07 10:00:00', '2026-12-07 09:59:00');
/* an order carrying another partner's ID is that partner's, even on this partner's email */
$person('PF-SHARED', '2026-12-01 10:00:00'); $orderAs('PF-O-SH1', 'PF-NEW', 'pf-shared@facts.test', 'captured', '2026-12-08 10:00:00', '2026-12-08 09:59:00');
/* the earlier of a guest pack on their email and their own pack */
$person('PF-EARLYGUEST', '2026-12-01 10:00:00'); $order('PF-O-EG1', 'PF-EARLYGUEST', 'captured', '2026-12-10 10:00:00', '2026-12-10 09:59:00');
$orderAs('PF-O-EG0', '', 'pf-earlyguest@facts.test', 'captured', '2026-12-04 10:00:00', '2026-12-04 09:59:00');
/* first paid, not first ordered: a transfer ordered on the 1st and paid on the 10th, a card order paid on the 5th */
$person('PF-PAIDORDER', '2026-11-30 10:00:00'); $order('PF-O-PO1', 'PF-PAIDORDER', 'captured', '2026-12-10 10:00:00', '2026-12-01 09:00:00');
$order('PF-O-PO2', 'PF-PAIDORDER', 'captured', '2026-12-05 10:00:00', '2026-12-05 09:59:00');
/* old pack records: the earliest date wins over the earliest row; no date and a zero date go last */
$person('PF-LATEKEY', '2026-11-25 09:00:00'); $oldRecord('PF-LATEKEY', ['user_plan' => '5', 'registration_date' => '2024-01-01']);
$oldPack('PF-LATEKEY', '2024-09-01'); $lateKey = $oldPack('PF-LATEKEY', '2024-03-08');
$person('PF-NULLFIRST', '2026-11-25 09:00:00'); $oldRecord('PF-NULLFIRST', ['user_plan' => '5', 'registration_date' => '2024-01-01']);
$oldPack('PF-NULLFIRST', null); $nullFirst = $oldPack('PF-NULLFIRST', '2024-02-02');
$person('PF-ZERODATE', '2026-11-25 09:00:00'); $oldRecord('PF-ZERODATE', ['user_plan' => '5', 'registration_date' => '2024-01-01']);
$zeroDated = $oldPack('PF-ZERODATE', '2024-03-08');
$mode = (string)pf_one($db, 'SELECT @@SESSION.sql_mode'); pf_run($db, "SET SESSION sql_mode=''");
pf_run($db, "INSERT INTO lifejacket_subscription (user_id,package,`date`) VALUES ('PF-ZERODATE','5','0000-00-00')");
pf_run($db, "SET SESSION sql_mode='".$db->real_escape_string($mode)."'");
/* the old "bought" mark, read exactly as the shop reads it */
$plans = ['PF-UP1' => ' 5', 'PF-UP2' => '5.0', 'PF-UP3' => '12', 'PF-UP4' => 'x', 'PF-UP5' => '', 'PF-UP6' => '0'];
foreach ($plans as $id => $plan) { $person($id, '2026-11-25 09:00:00'); $oldRecord($id, ['user_plan' => $plan, 'registration_date' => '2024-01-01']); }
/* customers: one person who bought as a guest, then signed in; an order refunded in full with no full-refund record; a
   partner's own guest order on their email */
$orderAs('PF-C5-A', '', 'same.person@facts.test', 'captured', '2026-12-01 10:00:00', '2026-12-01 09:59:00', false); $sale('EMAIL-PFSAME', 'PF-C5-A', '2026-12-01 10:00:00');
$orderAs('PF-C5-B', 'NG900005', 'Same.Person@facts.test', 'captured', '2026-12-08 10:00:00', '2026-12-08 09:59:00', false); $sale('NG900005', 'PF-C5-B', '2026-12-08 10:00:00');
$orderAs('PF-C6-A', '', 'cust6@facts.test', 'refunded', '2026-12-01 10:00:00', '2026-12-01 09:59:00', false); $sale('EMAIL-PFCUST6', 'PF-C6-A', '2026-12-01 10:00:00'); $sale('EMAIL-PFCUST6', 'PF-C6-A', '2026-12-02 10:00:00', 'refund_partial');
$orderAs('PF-C6-B', '', 'cust6@facts.test', 'captured', '2026-12-09 10:00:00', '2026-12-09 09:59:00', false); $sale('EMAIL-PFCUST6', 'PF-C6-B', '2026-12-09 10:00:00');
$orderAs('PF-C7-A', '', 'pf-new@facts.test', 'captured', '2026-12-03 10:00:00', '2026-12-03 09:59:00', false); $sale('EMAIL-PFNEWGUEST', 'PF-C7-A', '2026-12-03 10:00:00');
$s6 = partner_facts_refresh($db);
pf_ok('a pack paid as a guest on the partner\'s email counts for them, and is their first pack here',
    ($o = $f('PF-GUESTPACK')) && $o['first_pack_where'] === 'new' && $o['first_pack_ref'] === 'PF-O-GP1' && $o['site_first_pack_ref'] === 'PF-O-GP1', json_encode($f('PF-GUESTPACK')));
pf_ok('a pack paid on the partner\'s email under an ID that is nobody\'s member ID counts for them', ($f('PF-SHOPACCT')['first_pack_ref'] ?? '') === 'PF-O-SA1', json_encode($f('PF-SHOPACCT')));
pf_ok('a pack carrying another partner\'s ID is that partner\'s, even on this partner\'s email',
    array_key_exists('first_pack_where', $f('PF-SHARED')) && $f('PF-SHARED')['first_pack_where'] === null && ($f('PF-NEW')['first_pack_ref'] ?? '') === 'PF-O-SH1', json_encode([$f('PF-SHARED'), $f('PF-NEW')]));
pf_ok('the earlier of a guest pack on their email and their own pack is the first', ($f('PF-EARLYGUEST')['first_pack_ref'] ?? '') === 'PF-O-EG0' && ($f('PF-EARLYGUEST')['first_pack_at'] ?? '') === '2026-12-04 10:00:00', json_encode($f('PF-EARLYGUEST')));
pf_ok('the first pack is the first one paid, not the first one ordered', ($f('PF-PAIDORDER')['first_pack_ref'] ?? '') === 'PF-O-PO2' && ($f('PF-PAIDORDER')['first_pack_at'] ?? '') === '2026-12-05 10:00:00', json_encode($f('PF-PAIDORDER')));
pf_ok('the old pack record with the earliest date is the first, whatever order the rows were kept in',
    ($f('PF-LATEKEY')['first_pack_ref'] ?? '') === 'lifejacket_subscription:'.$lateKey && ($f('PF-LATEKEY')['first_pack_on'] ?? '') === '2024-03-08', json_encode($f('PF-LATEKEY')));
pf_ok('an old pack record with no date, or a zero date, goes after one with a real date',
    ($f('PF-NULLFIRST')['first_pack_ref'] ?? '') === 'lifejacket_subscription:'.$nullFirst && ($f('PF-NULLFIRST')['first_pack_on'] ?? '') === '2024-02-02'
    && ($f('PF-ZERODATE')['first_pack_ref'] ?? '') === 'lifejacket_subscription:'.$zeroDated && ($f('PF-ZERODATE')['first_pack_on'] ?? '') === '2024-03-08', json_encode([$f('PF-NULLFIRST'), $f('PF-ZERODATE')]));
$planAnswers = []; foreach ($plans as $id => $plan) $planAnswers[$id] = [($f($id)['first_pack_where'] ?? null) !== null, pack_bought_in_old_system($id)];
pf_ok('the old "bought" mark is read as the shop reads it: " 5", "5.0" and "12" count; "x", "" and "0" do not',
    array_map(static fn(array $a): bool => $a[0], $planAnswers) === ['PF-UP1' => true, 'PF-UP2' => true, 'PF-UP3' => true, 'PF-UP4' => false, 'PF-UP5' => false, 'PF-UP6' => false]
    && array_filter($planAnswers, static fn(array $a): bool => $a[0] !== $a[1]) === [], json_encode($planAnswers));
$disagree = [];
foreach ($db->query("SELECT legacy_distributor_id id, canonical_email email FROM m_people WHERE person_ref LIKE 'PFREF-%'")->fetch_all(MYSQLI_ASSOC) as $p) {
    $facts = ($f((string)$p['id'])['first_pack_where'] ?? null) !== null;
    if ($facts !== pack_bought_before((string)$p['email'], (string)$p['id'])) $disagree[] = $p['id'].($facts ? ' facts: bought' : ' facts: never');
}
pf_ok('for every partner in this test, "has bought a pack" here is the shop\'s own answer (pack_bought_before)', $disagree === [], implode(', ', $disagree));
pf_ok('one person who bought as a guest and then signed in is one customer: both IDs name the guest order as the first',
    $first('EMAIL-PFSAME') === ['order_ref' => 'PF-C5-A', 'ordered_at' => '2026-12-01 10:00:00', 'sponsor_id' => 'PF-SPONSOR'] && $first('NG900005') === $first('EMAIL-PFSAME'), json_encode([$first('EMAIL-PFSAME'), $first('NG900005')]));
pf_ok('an order refunded in full is not the first even when no full-refund record was written (the order says refunded)', ($first('EMAIL-PFCUST6')['order_ref'] ?? '') === 'PF-C6-B', json_encode($first('EMAIL-PFCUST6')));
pf_ok('a partner\'s own guest order on their email makes no customer', $first('EMAIL-PFNEWGUEST') === []);
pf_ok('the counts: 14 partners more, 2 customers more on 3 IDs', $s6['partners'] - $before6['partners'] === 14 && $s6['customers'] - $before6['customers'] === 2 && $s6['customer_ids'] - $before6['customer_ids'] === 3,
    json_encode([$s6['partners'] - $before6['partners'], $s6['customers'] - $before6['customers'], $s6['customer_ids'] - $before6['customer_ids']]));

/* the shop's whole history of sales is read one row at a time: 30,000 sales by 300 customers (each 100 orders; every
   second one shares an order email with the next) must not cost memory sale by sale */
$cust = static fn(int $c): string => sprintf('PF-BULK%03d', $c);
for ($c = 0; $c < 300; $c += 2) {
    foreach ([$c, $c + 1] as $k) $orderAs('PF-BULKO-'.$k, $cust($k), 'pfbulk'.$c.'@facts.test', 'captured', '2026-11-01 09:00:00', '2026-11-01 09:00:00', false);
}
for ($n = 0; $n < 30000; $n += 1000) {
    $rows = [];
    for ($i = $n; $i < $n + 1000; $i++) {
        $c = $i % 300; $ref = 'PFBULK-'.$i; $at = date('Y-m-d H:i:s', strtotime('2026-11-01 10:00:00') + $i * 60);
        $rows[] = "('{$ref}','".($i < 300 ? 'PF-BULKO-'.$c : 'PF-BULKR-'.$i)."','".$cust($c)."','PF-SPONSOR','product_sale',36,25,'".hash('sha256', $ref)."','{$at}')";
    }
    pf_run($db, 'INSERT INTO m_compensation_events (event_ref,order_ref,purchaser_id,sponsor_id,event_type,commissionable_sales,commissionable_bv,source_digest,occurred_at) VALUES '.implode(',', $rows));
}
gc_collect_cycles(); memory_reset_peak_usage(); $memBefore = memory_get_usage();
$sBulk = partner_facts_refresh($db);
$memUsed = memory_get_peak_usage() - $memBefore;
pf_ok('30,000 sales by 300 customers: 150 people (the shared emails join them), each first order their first sale, in '.round($memUsed / 1048576, 1).' MB (under 6 MB)',
    $sBulk['customers'] - $s6['customers'] === 150 && $sBulk['customer_ids'] - $s6['customer_ids'] === 300 && $memUsed < 6 * 1048576
    && $first($cust(7)) === ['order_ref' => 'PF-BULKO-6', 'ordered_at' => '2026-11-01 10:06:00', 'sponsor_id' => 'PF-SPONSOR'] && $first($cust(6)) === $first($cust(7)),
    json_encode([$sBulk['customers'] - $s6['customers'], $sBulk['customer_ids'] - $s6['customer_ids'], $memUsed, $first($cust(7)), $first($cust(6))]));
$caught = '';
try { partner_facts_memory_check(1); } catch (RuntimeException $e) { $caught = $e->getMessage(); }
$quiet = true;
try { partner_facts_memory_check(1 << 40); } catch (RuntimeException $e) { $quiet = false; }
pf_ok('past 80% of the memory limit the refresh stops with an error the job can catch, not a fatal one', str_starts_with($caught, 'partner_facts_memory: ') && $quiet, $caught);
$db->rollback();
pf_ok('rolled back, nothing of this test is left', (int)pf_one($db, "SELECT COUNT(*) FROM m_people WHERE person_ref LIKE 'PFREF-%'") === 0 && (int)pf_one($db, "SELECT COUNT(*) FROM m_partner_facts WHERE member_id LIKE 'PF-%'") === 0
    && (int)pf_one($db, 'SELECT COUNT(*) FROM m_partner_facts') === $facts0 && (int)pf_one($db, 'SELECT COUNT(*) FROM m_customer_first_orders') === $firsts0);

/* ---------- 7. no old pack records in this database ---------- */
if ($madeOldPacks) {
    pf_run($db, 'DROP TABLE lifejacket_subscription');
    $db->begin_transaction();
    $person('PF-OLDPACK', '2026-11-25 09:00:00'); $oldRecord('PF-OLDPACK', ['user_plan' => '5', 'registration_date' => '2024-03-07']);
    $m = partner_facts_refresh($db);
    pf_ok('without the old pack records, an old buyer still counts as bought, as old mark only, and the count says why', ($f('PF-OLDPACK')['first_pack_where'] ?? '') === 'old_mark' && $m['old_pack_records'] === 'missing');
    $db->rollback();
} else {
    echo "SKIP - this database has its own old pack records, so the check without them cannot run here\n";
}

/* ---------- 8. the scheduler job ---------- */
/* one partner committed for real (removed again below, and at exit if this test dies), so the job has something to keep */
$person('PF-JOBCHECK', '2026-11-25 09:00:00');
pf_run($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json)
    VALUES ('pf-job','user_registration','PF-JOBCHECK','PF-JOBCHECK','".hash('sha256', 'pf-job')."','{\"user_plan\":\"5\",\"registration_date\":\"2024-01-02\"}')");
$job = require __DIR__.'/../m/cron.d/47-partner-facts.php';
$log = []; $job($log);
$jc = $f('PF-JOBCHECK');
pf_ok('the job runs in one go, logs the counts and keeps what it worked out', count($log) === 1 && str_starts_with($log[0], 'Partner facts: ') && str_contains($log[0], 'never')
    && ($jc['origin'] ?? '') === 'old' && ($jc['signed_up_on'] ?? '') === '2024-01-02' && in_array($jc['first_pack_where'] ?? '', ['old_mark', 'old'], true), implode(' | ', $log).' '.json_encode($jc));
$db->begin_transaction(); $after = partner_facts_refresh($db); $db->rollback();
preg_match('/^Partner facts: (\d+) partners .* never (\d+);/', $log[0] ?? '', $logged);
pf_ok('and it filled the table for every partner: the logged counts are the true ones, and working it out again changes nothing',
    (int)pf_one($db, 'SELECT COUNT(*) FROM m_partner_facts') === $after['partners'] && (int)($logged[1] ?? -1) === $after['partners'] && (int)($logged[2] ?? -1) === $after['never']
    && $after['written'] === 0 && $after['removed'] === 0, json_encode([$logged, $after['partners'], $after['never'], $after['written'], $after['removed']]));
pf_run($db, "DELETE FROM m_partner_facts WHERE member_id='PF-JOBCHECK'"); pf_run($db, "DELETE FROM m_legacy_record_versions WHERE run_ref='pf-job'"); pf_run($db, "DELETE FROM m_people WHERE person_ref='PFREF-PF-JOBCHECK'");
require_once __DIR__.'/../m/inc/cron_runner.php';
$listed = array_column(cron_job_list(), 'about', 'file');
pf_ok('the admin page describes the job in plain words, and a refresh that fails counts as a failed run (an owner alert)', str_starts_with((string)($listed['47-partner-facts.php'] ?? ''), 'Keeps the Reward Plan')
    && cron_failure_lines(['Partner facts: not updated (partner_facts_query_failed: x)', 'Partner facts: database unavailable', 'Partner facts: waiting for migration 20261217_100']) === ['Partner facts: not updated (partner_facts_query_failed: x)', 'Partner facts: database unavailable']);
if ($facts0 === 0) pf_run($db, 'DELETE FROM m_partner_facts');
if ($firsts0 === 0) pf_run($db, 'DELETE FROM m_customer_first_orders');

echo $failures === 0 ? "\nPARTNER FACTS PASS ({$passes})\n" : "\nPARTNER FACTS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
