<?php
declare(strict_types=1);

/*
 * More demo sales for a local or staging database seeded by tools/dev_seed.php, so a commission week can be run end to
 * end by hand: every partner of the demo team reorders and the demo customer orders, once in each finished week that has
 * not been calculated yet and once in the current week. Paid bank-transfer orders in naira, the same shape dev_seed
 * writes. Safe to run again (each order has a fixed reference). Refuses to run in production.
 *
 *   php tools/dev_demo_week.php
 *   (in the local container: docker exec -u www-data upward-preview php tools/dev_demo_week.php, so the web server can
 *   open the sample KYC files it stores)
 */
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/compensation_close.php';

if (app_is_production()) { fwrite(STDERR, "Refused: dev_demo_week never runs in production.\n"); exit(1); }
$db = db();
if (!$db) { fwrite(STDERR, "Database unavailable.\n"); exit(1); }
if ((int)($db->query("SELECT COUNT(*) FROM m_people WHERE legacy_distributor_id='UP1001'")->fetch_row()[0] ?? 0) === 0) { fwrite(STDERR, "Run tools/dev_seed.php first.\n"); exit(1); }

$team = ['UP1001' => ['Ada Okafor', 'COMPANY'], 'UP1002' => ['Chidi Eze', 'UP1001'], 'UP1003' => ['Funke Adeyemi', 'UP1001'], 'UP1004' => ['Musa Bello', 'UP1002'],
    'UP1005' => ['Ngozi Nwosu', 'UP1002'], 'UP1006' => ['Tunde Bakare', 'UP1003'], 'UP1007' => ['Amaka Obi', 'UP1003']];
$capsules = [9101, 9102, 9103, 9104, 9105, 9106];
$customer = $db->query("SELECT user_id FROM guest_registration WHERE email='customer@demo.test' LIMIT 1")->fetch_row()[0] ?? '';

/* the weeks: each finished week after the last calculated one, then the current week */
$last = $db->query("SELECT ends_at FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' ORDER BY ends_at DESC LIMIT 1")->fetch_row()[0] ?? '';
[$curStart, $curEnd] = comp_week_bounds_containing(time());
$weeks = [];
$cursor = $last !== '' ? (string)$last : comp_last_completed_week()[0];
while (strtotime($cursor) <= strtotime($curStart)) { $weeks[] = comp_week_bounds_containing(strtotime($cursor) + 3600); $cursor = end($weeks)[1]; }

$placed = 0;
$order = static function (string $ref, string $buyer, string $name, string $email, string $userId, string $personRef, string $sponsor, int $productId, int $qty, string $channel, string $at) use ($db, &$placed): void {
    $exists = $db->prepare('SELECT 1 FROM m_orders WHERE ref=?'); $exists->bind_param('s', $ref); $exists->execute();
    if ($exists->get_result()->fetch_row()) return;
    $p = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
    $usd = $channel === 'retail' ? (float)$p['price'] : (float)$p['dp'];
    $unit = round($usd * 1500, 2); $line = round($unit * $qty, 2); $bv = (float)$p['bv'] * $qty; $vat = round($line * 0.075, 2); $ship = 3000.0; $total = $line + $vat + $ship;
    $sponsorCol = $personRef === '' ? $sponsor : '';
    $payRef = 'DEMO-'.$ref;
    $st = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,commissionable_subtotal,commissionable_bv,shipping,tax,total,currency,status,payment_status,payment_provider,payment_reference,
        amount_expected,amount_captured,commission_rate,sales_rate,country_code,price_channel,user_id,purchaser_person_ref,compensation_sponsor_id,stock_applied,paid_at,created_at)
        VALUES (?,?,?,'08030000000','12 Allen Avenue, Ikeja, Lagos',?,?,?,?,?,?,'NGN','delivered','captured','bank_transfer',?,?,?,1000,1500,'NG',?,?,?,?,1,?,?)");
    $st->bind_param('sssddddddsddssssss', $ref, $email, $name, $line, $line, $bv, $ship, $vat, $total, $payRef, $total, $total, $channel, $userId, $personRef, $sponsorCol, $at, $at);
    $st->execute();
    $oid = (int)$db->insert_id;
    $it = $db->prepare("INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel) VALUES (?,?,?,?,?,?,?,?,0,0,?)");
    $unitBv = (float)$p['bv'];
    $it->bind_param('iisidddds', $oid, $productId, $p['product_name'], $qty, $unit, $unitBv, $bv, $line, $channel);
    $it->execute();
    $event = compensation_ref('SALE', $ref);
    compensation_insert_event_tx($db, $event, $ref, $buyer, $sponsor, 'product_sale', $line, $bv, 'NGN', '', hash('sha256', $event), $at);
    $placed++;
};

foreach ($weeks as [$start]) {
    $tag = date('ymd', strtotime($start));
    $i = 0;
    foreach ($team as $id => [$name, $sponsor]) {
        $personRef = (string)($db->query("SELECT person_ref FROM m_people WHERE legacy_distributor_id='{$id}'")->fetch_row()[0] ?? '');
        $email = strtolower(str_replace(' ', '.', $name)).'@demo.test';
        /* mid-week, never in the future */
        $at = date('Y-m-d H:i:s', min(time() - 3600, strtotime($start) + (2 * 86400) + $i * 3 * 3600));
        $order('UP-WK'.$tag.substr($id, -2), $id, $name, $email, $id, $personRef, $sponsor, $capsules[($i + (int)$tag) % 6], 2 + $i % 2, 'member_online', $at);
        $i++;
    }
    if ($customer !== '') $order('UP-WK'.$tag.'C1', (string)$customer, 'Kemi Lawal', 'customer@demo.test', (string)$customer, '', 'UP1001', $capsules[(int)$tag % 6], 3, 'retail', date('Y-m-d H:i:s', min(time() - 3600, strtotime($start) + 3 * 86400)));
    echo 'week of ', substr($start, 0, 10), ': orders in place', "\n";
}
echo $placed, " new paid orders.\n";

/* Payouts need approved KYC and a verified bank account. Submit sample KYC documents for UP1001 and UP1002 (a generated
   "SAMPLE" image, pending review), so the office can run the real steps: approve KYC in Admin > KYC, the partner adds a
   bank account, one operator checks it and a second verifies it, then the partner requests a payout. */
require_once __DIR__.'/../m/inc/support.php';
require_once __DIR__.'/../m/inc/kyc.php';
foreach (['UP1001', 'UP1002'] as $id) {
    $personRef = (string)($db->query("SELECT person_ref FROM m_people WHERE legacy_distributor_id='{$id}'")->fetch_row()[0] ?? '');
    if ($personRef === '' || kyc_status($db, $personRef) !== 'none') continue;
    foreach (kyc_required_types() as $type) {
        $img = imagecreatetruecolor(640, 400);
        imagefill($img, 0, 0, imagecolorallocate($img, 245, 240, 230));
        imagestring($img, 5, 40, 40, 'SAMPLE '.strtoupper(str_replace('_', ' ', $type)).' - DEMO DATA', imagecolorallocate($img, 40, 40, 40));
        imagestring($img, 5, 40, 80, $team[$id][0].' ('.$id.')', imagecolorallocate($img, 40, 40, 40));
        $tmp = tempnam(sys_get_temp_dir(), 'kyc');
        imagepng($img, $tmp);
        [$ok, $file] = support_store_upload($db, ['tmp_name' => $tmp, 'name' => 'sample-'.$type.'.png', 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)], 'kyc', $personRef, $personRef, false);
        @unlink($tmp);
        if (!$ok) { echo "KYC sample for {$id}: {$file}\n"; continue; }
        $subtype = array_key_first(KYC_DOC_TYPES[$type]['subtypes']);
        $result = kyc_submit_document($db, $personRef, $type, $subtype, $file);
        echo 'KYC sample for ', $id, ': ', $result['message'], "\n";
    }
}
