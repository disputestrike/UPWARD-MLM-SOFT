<?php
declare(strict_types=1);
/*
 * Printable shipping labels, 4 x 6 inches, one per page: the size thermal label printers and most couriers use.
 * Each label carries what a courier or dispatch rider needs and nothing more: who it is from (company name, ship-from
 * address and phone), who it goes to (name, address, phone), the order number and the carrier's tracking number, each
 * with a scannable barcode, the number of pieces and a "paid, collect nothing" line.
 *
 *   /m/admin/label.php?ref=UP-XXXX            one order (Admin > Orders > Print shipping label)
 *   /m/admin/label.php?refs=UP-A,UP-B,...     up to 50 at once (Admin > Warehouse > Print labels for packed orders)
 *
 * Only paid orders that have not been delivered, canceled or refunded get a label. A stockist prints only orders routed
 * to its own depot. Nigerian orders use the Nigerian ship-from address from Site settings when one is set.
 */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/orders.php';

if (!(admin_role_allows(['fulfilment', 'stockist', 'admin']) || !admin_operator_auth_requested())) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Fulfillment, stockist, or admin role required.');
}
$depotOnly = admin_operator_role() === 'stockist';
$depot = $depotOnly ? admin_operator_warehouse_scope() : '';
if ($depotOnly && $depot === '') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('No depot is set for this stockist sign-in. An admin sets it in Admin > Admin users.');
}

$refs = [];
foreach (preg_split('/[\s,]+/', strtoupper((string)($_GET['ref'] ?? '').','.(string)($_GET['refs'] ?? ''))) ?: [] as $ref) {
    if (preg_match('/^[A-Z0-9-]{4,40}$/', $ref)) $refs[$ref] = true;
}
$refs = array_slice(array_keys($refs), 0, 50);

$db = db();
if (!$db) { http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); exit('Database unavailable.'); }

$labels = []; $skipped = [];
$stmt = $db->prepare('SELECT o.*,(SELECT COALESCE(SUM(i.qty),0) FROM m_order_items i WHERE i.order_id=o.id) AS pieces FROM m_orders o WHERE o.ref=? LIMIT 1');
foreach ($refs as $ref) {
    $order = null;
    if ($stmt) { $stmt->bind_param('s', $ref); if ($stmt->execute()) $order = $stmt->get_result()->fetch_assoc() ?: null; }
    if (!$order || ($depotOnly && !hash_equals($depot, (string)$order['fulfillment_location']))) { $skipped[] = $ref.': no such order'; continue; }
    if (!in_array((string)$order['payment_status'], ['captured', 'partially_refunded'], true)) { $skipped[] = $ref.': not paid, so no label'; continue; }
    if (!in_array((string)$order['status'], ['paid', 'processing', 'shipped', 'out_for_delivery'], true)) { $skipped[] = $ref.': '.order_status_label((string)$order['status']).', so no label'; continue; }
    $labels[] = $order;
}

$legal = company_setting('legal_name');
/* the return address and phone for one order: Nigerian orders ship from the Nigerian address when Site settings has one */
$shipFrom = static function (array $order): array {
    $country = strtoupper((string)($order['ship_country'] ?: $order['country_code']));
    if ($country === 'NG' && company_setting('ship_from_ng') !== '') return [company_setting('ship_from_ng'), company_setting('ship_phone_ng') ?: company_setting('phone')];
    return [company_setting('address'), company_setting('phone')];
};
$addressLines = static function (array $order): array {
    $lines = array_values(array_filter(array_map('trim', explode(',', (string)$order['address'])), static fn($line) => $line !== ''));
    return array_slice($lines, 0, 6);
};

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Shipping label<?= count($labels) === 1 ? ' '.esc((string)$labels[0]['ref']) : 's' ?></title>
<style>
@page{size:4in 6in;margin:0}
*{box-sizing:border-box}
body{margin:0;background:#e9e6df;color:#000;font-family:Arial,Helvetica,sans-serif}
.bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;padding:14px 16px;background:#fff;border-bottom:1px solid #ccc;font-size:14px}
.bar button,.bar a{font:inherit;padding:8px 14px;border-radius:6px;text-decoration:none}
.bar button{border:0;background:#1f3d33;color:#fff;cursor:pointer}
.bar a{border:1px solid #1f3d33;color:#1f3d33}
.skip{margin:0;padding:10px 16px;background:#fff4df;border-bottom:1px solid #e4c88f;font-size:13px}
.sheet{display:flex;flex-wrap:wrap;gap:16px;padding:16px;justify-content:center}
.label{width:4in;height:6in;background:#fff;border:1px solid #000;padding:.16in;display:flex;flex-direction:column;gap:.07in;overflow:hidden;break-after:page;page-break-after:always}
.part{border-bottom:2px solid #000;padding-bottom:.07in}
.part:last-child{border-bottom:0}
.k{font-size:7.5pt;font-weight:700;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.03in}
.from{font-size:8.5pt;line-height:1.3}
.name{font-size:18pt;font-weight:700;line-height:1.15}
.addr{font-size:13pt;line-height:1.3}
.tel{font-size:13pt;font-weight:700;margin-top:.04in}
.note{font-size:9.5pt}
.ref{font-family:"Courier New",Courier,monospace;font-size:19pt;font-weight:700}
.trk{font-family:"Courier New",Courier,monospace;font-size:12pt;font-weight:700}
.bc{display:block;width:100%;height:.55in;margin-top:.04in}
.meta{display:flex;justify-content:space-between;gap:.1in;font-size:9pt;margin-top:auto}
.paid{font-size:10pt;font-weight:700;text-align:center;border:2px solid #000;padding:.04in}
.empty{padding:40px 16px;text-align:center;font-size:15px}
@media print{body{background:#fff}.bar,.skip{display:none}.sheet{display:block;padding:0}.label{border:0}}
</style></head><body>
<div class="bar">
  <?php if ($labels): ?><button type="button" onclick="window.print()">Print <?= count($labels) === 1 ? 'label' : count($labels).' labels' ?></button><?php endif; ?>
  <a href="/m/admin/<?= count($refs) === 1 ? 'orders.php?id='.rawurlencode($refs[0]) : 'warehouse.php' ?>">Back</a>
  <span>4 x 6 inch labels. Print at 100% scale.</span>
</div>
<?php foreach ($skipped as $line): ?><p class="skip"><?= esc($line) ?></p><?php endforeach; ?>
<?php if (!$labels): ?><p class="empty">No label to print. Open an order in Admin &gt; Orders and choose Print shipping label.</p><?php endif; ?>
<div class="sheet">
<?php foreach ($labels as $order):
    [$fromAddress, $fromPhone] = $shipFrom($order);
    $country = strtoupper((string)($order['ship_country'] ?: $order['country_code']));
    $countryName = $country !== '' && function_exists('country_get') ? (string)((country_get($country) ?? [])['name'] ?? $country) : '';
    $lines = $addressLines($order);
    if ($countryName !== '' && $lines && strcasecmp(end($lines), $countryName) !== 0) $lines[] = $countryName;
    $tracking = trim((string)$order['tracking_number']); $carrier = trim((string)$order['carrier']);
    $pickup = str_starts_with((string)$order['fulfillment_location'], 'stockist:');
?>
  <section class="label" aria-label="Shipping label <?= esc((string)$order['ref']) ?>">
    <div class="part from"><div class="k">From</div><b><?= esc($legal) ?></b><?php if ($fromAddress !== ''): ?><br><?= esc($fromAddress) ?><?php endif; ?><?php if ($fromPhone !== ''): ?><br>Tel <?= esc($fromPhone) ?><?php endif; ?></div>
    <div class="part">
      <div class="k">Ship to</div>
      <div class="name"><?= esc((string)($order['name'] ?: $order['email'])) ?></div>
      <div class="addr"><?php foreach ($lines as $line): ?><?= esc($line) ?><br><?php endforeach; ?></div>
      <?php if (trim((string)$order['phone']) !== ''): ?><div class="tel">Tel <?= esc((string)$order['phone']) ?></div><?php endif; ?>
      <?php if ($pickup): ?><div class="tel">Buyer collects at the stockist</div><?php endif; ?>
    </div>
    <div class="part"><div class="k">Order</div><div class="ref"><?= esc((string)$order['ref']) ?></div><?= code128_svg((string)$order['ref']) ?></div>
    <div class="part"><div class="k">Carrier &amp; tracking</div>
      <?php if ($tracking !== ''): ?><div class="trk"><?= esc(trim($carrier.' '.$tracking)) ?></div><?= code128_svg($tracking) ?>
      <?php else: ?><div class="note">Add the carrier and tracking number on the order, then print again.</div><?php endif; ?>
    </div>
    <div class="meta"><span>Pieces: <b><?= (int)$order['pieces'] ?></b></span><span>Ordered <?= esc(date('M j, Y', strtotime((string)$order['created_at']) ?: time())) ?></span></div>
    <div class="paid">PAID IN FULL. Collect no money on delivery.</div>
  </section>
<?php endforeach; ?>
</div>
</body></html>
