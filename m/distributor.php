<?php
declare(strict_types=1);
$PTITLE = 'Business Center';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];

function business_one(mysqli $db, string $sql, string $memberId): ?array {
  $stmt=$db->prepare($sql); $stmt->bind_param('s',$memberId); $stmt->execute(); return $stmt->get_result()->fetch_assoc()?:null;
}
function business_rows(mysqli $db, string $sql, string $memberId): array {
  $stmt=$db->prepare($sql); $stmt->bind_param('s',$memberId); $stmt->execute(); $rows=[];$result=$stmt->get_result();while($row=$result->fetch_assoc())$rows[]=$row;return $rows;
}
$balance = business_one($db,"SELECT held,available,reserved,lifetime_earned,lifetime_reversed,lifetime_paid FROM m_compensation_balances WHERE participant_id=? LIMIT 1",$memberId)
  ?: ['held'=>0,'available'=>0,'reserved'=>0,'lifetime_earned'=>0,'lifetime_reversed'=>0,'lifetime_paid'=>0];
$legacyBalance = business_one($db,"SELECT amount,legacy_status FROM m_legacy_balances WHERE participant_id=? AND balance_type='payout' ORDER BY id DESC LIMIT 1",$memberId) ?: ['amount'=>0,'legacy_status'=>''];
$legacyLedger = business_rows($db,"SELECT entry_type,credit_amount,debit_amount,legacy_status,occurred_at FROM m_legacy_financial_entries WHERE participant_id=? ORDER BY occurred_at DESC,id DESC LIMIT 20",$memberId);
$sponsor = business_one($db,"SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id=? LIMIT 1",$memberId);
$directs = business_rows($db,"SELECT relationship.member_id,person.display_name,person.current_rank,person.status
  FROM m_sponsor_relationships relationship LEFT JOIN m_people person ON person.legacy_distributor_id=relationship.member_id
  WHERE relationship.sponsor_id=? ORDER BY relationship.imported_at,relationship.member_id LIMIT 100",$memberId);
$binary = business_rows($db,"SELECT position.member_id,position.leg,person.display_name,person.current_rank,person.status
  FROM m_binary_positions position LEFT JOIN m_people person ON person.legacy_distributor_id=position.member_id
  WHERE position.parent_id=? ORDER BY position.leg,position.imported_at LIMIT 20",$memberId);
$weekVolume = business_one($db,"SELECT
  COALESCE(SUM(CASE WHEN volume_type='personal' THEN bv ELSE 0 END),0) personal_bv,
  COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='L' THEN bv ELSE 0 END),0) left_bv,
  COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='R' THEN bv ELSE 0 END),0) right_bv
  FROM m_volume_events WHERE participant_id=? AND occurred_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)",$memberId) ?: ['personal_bv'=>0,'left_bv'=>0,'right_bv'=>0];
$carry = business_one($db,"SELECT carry.closing_left_bv,carry.closing_right_bv,period.ends_at
  FROM m_binary_carry carry JOIN m_compensation_periods period ON period.period_ref=carry.period_ref
  WHERE carry.participant_id=? AND period.status IN ('posted','closed') ORDER BY period.ends_at DESC LIMIT 1",$memberId)
  ?: ['closing_left_bv'=>0,'closing_right_bv'=>0,'ends_at'=>null];
$awards = business_rows($db,"SELECT award.bonus_type,award.bonus_level,award.gross_amount,award.status,award.created_at,award.period_ref
  FROM m_compensation_awards award WHERE award.participant_id=? ORDER BY award.id DESC LIMIT 25",$memberId);
$legacyOrders = business_rows($db,"SELECT order_ref,legacy_invoice_no,total_amount,total_bv,payment_status,fulfillment_status,tracking_number,purchased_at
  FROM m_legacy_orders WHERE purchaser_id=? ORDER BY purchased_at DESC,id DESC LIMIT 15",$memberId);
$modernOrders = business_rows($db,"SELECT ref,total,commissionable_bv,payment_status,status,tracking_number,created_at
  FROM m_orders WHERE user_id=? ORDER BY id DESC LIMIT 15",$memberId);
$descendantRow = business_one($db,"SELECT COUNT(DISTINCT member_id) descendants FROM m_sponsor_closure WHERE ancestor_id=?",$memberId);
$binaryRow = business_one($db,"SELECT COUNT(DISTINCT member_id) descendants FROM m_binary_closure WHERE ancestor_id=?",$memberId);
$descendantCount = (int)($descendantRow['descendants'] ?? 0);
$binaryCount = (int)($binaryRow['descendants'] ?? 0);
$ACTIVE='business';
require __DIR__.'/inc/header.php';
?>
<style>
.biz{padding:34px 0 70px}.biz-hero{display:flex;justify-content:space-between;gap:20px;align-items:end;margin-bottom:22px}.biz-hero h1{font-family:Fraunces,serif;font-size:clamp(2rem,5vw,3.5rem);margin:.2rem 0}.biz-id{font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.biz-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}.biz-stat,.biz-panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:18px}.biz-stat span{display:block;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.05em}.biz-stat b{display:block;font-family:Fraunces,serif;font-size:1.75rem;margin-top:.25rem}.biz-panels{display:grid;grid-template-columns:1.1fr .9fr;gap:18px;margin-top:18px}.biz-panel h2{font-family:Fraunces,serif;font-size:1.25rem;margin:0 0 12px}.biz-table{width:100%;border-collapse:collapse;font-size:.84rem}.biz-table th{text-align:left;color:var(--muted);font-size:.67rem;text-transform:uppercase;padding:.45rem;border-bottom:1px solid var(--line)}.biz-table td{padding:.6rem .45rem;border-bottom:1px solid var(--line)}.biz-table tr:last-child td{border:0}.biz-r{text-align:right!important}.biz-pill{padding:.2rem .5rem;border-radius:999px;background:var(--bone);font-size:.7rem;text-transform:capitalize}.biz-empty{color:var(--muted);font-size:.88rem}.biz-split{display:grid;grid-template-columns:1fr 1fr;gap:10px}.biz-leg{background:var(--bone);padding:13px;border-radius:12px}.biz-leg strong{display:block;font-family:Fraunces,serif;font-size:1.2rem}.biz-welcome{padding:12px 15px;background:#e8f4ed;border:1px solid #b7dac5;border-radius:12px;color:var(--forest);margin-bottom:18px}@media(max-width:900px){.biz-grid{grid-template-columns:1fr 1fr}.biz-panels{grid-template-columns:1fr}}@media(max-width:560px){.biz-grid{grid-template-columns:1fr}.biz-hero{display:block}.biz-split{grid-template-columns:1fr}}
</style>
<main class="biz"><div class="wrap">
  <?php if(isset($_GET['welcome'])): ?><div class="biz-welcome">Business Center access is active. Your original member ID and structure are preserved.</div><?php endif; ?>
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Welcome, <?= esc($person['display_name']?:$memberId) ?></h1><div class="biz-id">Member <?= esc($memberId) ?> &nbsp;&middot;&nbsp; Sponsor <?= esc($sponsor['sponsor_id']??'Company') ?></div></div><div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-teal" href="/m/shop.php">Enter a personal order</a><a class="btn btn-out" href="/m/business-enroll.php">Enroll distributor</a><a class="btn btn-out" href="/m/business-tree.php">View full trees</a><a class="btn btn-out" href="/m/business-payout.php">Payouts</a></div></div>
  <div class="biz-grid">
    <div class="biz-stat"><span>Current rank</span><b>Rank <?= (int)$person['current_rank'] ?></b></div>
    <div class="biz-stat"><span>Available balance</span><b><?= money($balance['available']) ?></b></div>
    <div class="biz-stat"><span>Held for returns</span><b><?= money($balance['held']) ?></b></div>
    <div class="biz-stat"><span>Lifetime earned</span><b><?= money($balance['lifetime_earned']) ?></b></div>
  </div>
  <div class="biz-panel" style="margin-bottom:18px"><h2>Preserved legacy financial record</h2><div class="biz-split"><div class="biz-leg"><span class="biz-id">Legacy payout-wallet value</span><strong><?= money($legacyBalance['amount']) ?></strong><small>Reported from the original wallet; preserved for reconciliation, not automatically payout-ready.</small></div><div class="biz-leg"><span class="biz-id">Modern payout-ready value</span><strong><?= money($balance['available']) ?></strong><small>Only approved, posted, return-cleared awards become available here.</small></div></div>
  <?php if($legacyLedger): ?><table class="biz-table" style="margin-top:12px"><thead><tr><th>Original entry</th><th>Status</th><th class="biz-r">Credit</th><th class="biz-r">Debit</th><th class="biz-r">Date</th></tr></thead><tbody><?php foreach($legacyLedger as $entry): ?><tr><td><?= esc($entry['entry_type']) ?></td><td><span class="biz-pill"><?= esc($entry['legacy_status']) ?></span></td><td class="biz-r"><?= money($entry['credit_amount']) ?></td><td class="biz-r"><?= money($entry['debit_amount']) ?></td><td class="biz-r"><?= $entry['occurred_at']?esc(date('M j, Y',strtotime($entry['occurred_at']))):'&mdash;' ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
  <div class="biz-grid">
    <div class="biz-stat"><span>7-day personal BV</span><b><?= number_format((float)$weekVolume['personal_bv'],2) ?></b></div>
    <div class="biz-stat"><span>7-day left BV</span><b><?= number_format((float)$weekVolume['left_bv'],2) ?></b></div>
    <div class="biz-stat"><span>7-day right BV</span><b><?= number_format((float)$weekVolume['right_bv'],2) ?></b></div>
    <div class="biz-stat"><span>Sponsor / binary network</span><b><?= number_format($descendantCount) ?> / <?= number_format($binaryCount) ?></b></div>
  </div>

  <div class="biz-panels">
    <section class="biz-panel"><h2>Commission statement</h2>
      <?php if(!$awards): ?><p class="biz-empty">No modern weekly awards have posted yet. Historical wallet and close records remain preserved while reconciliation is completed.</p><?php else: ?>
      <table class="biz-table"><thead><tr><th>Bonus</th><th>Status</th><th class="biz-r">Amount</th><th class="biz-r">Posted</th></tr></thead><tbody><?php foreach($awards as $award): ?><tr><td><?= esc(str_replace('_',' ',ucwords($award['bonus_type'],'_'))) ?><?= (int)$award['bonus_level']>0?' L'.(int)$award['bonus_level']:'' ?></td><td><span class="biz-pill"><?= esc($award['status']) ?></span></td><td class="biz-r"><?= money($award['gross_amount']) ?></td><td class="biz-r"><?= esc(date('M j',strtotime($award['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
    </section>
    <section class="biz-panel"><h2>Binary position &amp; carry</h2><div class="biz-split">
      <div class="biz-leg"><span class="biz-id">Left carry</span><strong><?= number_format((float)$carry['closing_left_bv'],2) ?> BV</strong><?php foreach($binary as $child)if($child['leg']==='L'): ?><small><?= esc($child['display_name']?:$child['member_id']) ?></small><?php endif; ?></div>
      <div class="biz-leg"><span class="biz-id">Right carry</span><strong><?= number_format((float)$carry['closing_right_bv'],2) ?> BV</strong><?php foreach($binary as $child)if($child['leg']==='R'): ?><small><?= esc($child['display_name']?:$child['member_id']) ?></small><?php endif; ?></div>
    </div><p class="biz-empty" style="margin-top:12px">Carry is consumed only by an approved, posted weekly close. Refund reversals reduce the same source volume.</p></section>
  </div>

  <div class="biz-panels">
    <section class="biz-panel"><h2>Personally sponsored team</h2><?php if(!$directs): ?><p class="biz-empty">No direct team records found.</p><?php else: ?><table class="biz-table"><thead><tr><th>Member</th><th>Name</th><th>Rank</th><th>Status</th></tr></thead><tbody><?php foreach($directs as $direct): ?><tr><td><?= esc($direct['member_id']) ?></td><td><?= esc($direct['display_name']?:'Member') ?></td><td><?= (int)$direct['current_rank'] ?></td><td><span class="biz-pill"><?= esc($direct['status']?:'preserved') ?></span></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></section>
    <section class="biz-panel"><h2>Order history &amp; tracking</h2>
      <?php if(!$modernOrders&&!$legacyOrders): ?><p class="biz-empty">No linked orders found.</p><?php else: ?><table class="biz-table"><thead><tr><th>Order</th><th>Status</th><th>Tracking</th><th class="biz-r">Total</th></tr></thead><tbody>
      <?php foreach($modernOrders as $order): ?><tr><td><?= esc($order['ref']) ?><br><small>Modern &middot; <?= esc(date('M j, Y',strtotime($order['created_at']))) ?></small></td><td><span class="biz-pill"><?= esc($order['status']) ?></span></td><td><?= esc($order['tracking_number']?:'Not shipped') ?></td><td class="biz-r"><?= money($order['total']) ?></td></tr><?php endforeach; ?>
      <?php foreach($legacyOrders as $order): ?><tr><td><?= esc($order['legacy_invoice_no']) ?><br><small>Preserved<?= $order['purchased_at']?' &middot; '.esc(date('M j, Y',strtotime($order['purchased_at']))):'' ?></small></td><td><span class="biz-pill"><?= esc($order['fulfillment_status']) ?></span></td><td><?= esc($order['tracking_number']?:'No tracking recorded') ?></td><td class="biz-r"><?= money($order['total_amount']) ?></td></tr><?php endforeach; ?>
      </tbody></table><?php endif; ?>
    </section>
  </div>
  <p style="margin-top:24px"><a href="/m/logout.php" style="color:var(--muted)">Sign out of Business Center</a></p>
</div></main>
<?php require __DIR__.'/inc/footer.php'; ?>
