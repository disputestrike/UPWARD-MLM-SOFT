<?php
declare(strict_types=1);
/* Printable Brand Partner ID card (credit-card size, 86 x 54 mm). Shows only what the card
   needs: name, member ID, rank, country, joined date and sponsor ID. A card for an account
   that is not active is marked so it cannot pass as current. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
members_page_guard();

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$member = members_require_visible(member_get($db, trim((string)($_GET['id'] ?? ''))));
$memberId = (string)$member['member_id'];
$company = function_exists('company_setting') ? (string)company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International';
$support = function_exists('company_setting') ? (string)company_setting('support_email', '') : '';
$country = $member['country_code'] !== '' ? (string)((country_get((string)$member['country_code']) ?? [])['name'] ?? $member['country_code']) : '';
$active = (string)$member['status'] === 'active';
try {
    members_audit($db, 'member', $memberId, 'id_card_printed', ['status' => (string)$member['status']], 'ID card opened for printing', members_operator());
} catch (Throwable $e) {
    http_response_code(503);
    exit('The ID card could not be recorded in the audit trail, so it was not opened.');
}

admin_head('ID card '.$memberId, 'members');
echo members_admin_styles();
admin_pagehead('Brand Partner ID card', 'Print at 100% scale on card stock, or save as PDF.');
?>
<p class="mnoprint" style="display:flex;gap:.5rem;margin-bottom:1rem">
  <button class="btn btn-teal" type="button" onclick="window.print()">Print card</button>
  <a class="btn btn-out" href="/m/admin/member.php?id=<?= rawurlencode($memberId) ?>">Back to the admin record</a>
</p>
<?php if (!$active): ?><p class="auth-alert mnoprint">This account is <?= esc((string)$member['status']) ?>. The card is marked NOT ACTIVE.</p><?php endif; ?>
<div style="display:flex;gap:8mm;flex-wrap:wrap">
  <div class="mcard" aria-label="ID card front">
    <div style="display:flex;justify-content:space-between;align-items:flex-start">
      <div style="font-weight:700;letter-spacing:.14em;font-size:3.4mm">▲ UPWARD</div>
      <div style="font-size:2.4mm;text-transform:uppercase;letter-spacing:.12em;color:#3d5a4e">Brand Partner</div>
    </div>
    <div>
      <div style="font-family:var(--font);font-size:5.2mm;font-weight:600;line-height:1.1"><?= esc($member['display_name'] ?: $memberId) ?></div>
      <div style="font-size:3mm;margin-top:1mm;color:#3d5a4e"><?= esc(member_rank_name((int)$member['current_rank'])) ?></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1mm 4mm;font-size:2.5mm">
      <div><span style="color:#5d7469;display:block">Member ID</span><b style="font-size:3.2mm;letter-spacing:.04em"><?= esc($memberId) ?></b></div>
      <div><span style="color:#5d7469;display:block">Joined</span><b><?= esc(members_date($member['joined_at'])) ?></b></div>
      <div><span style="color:#5d7469;display:block">Country</span><b><?= esc($country ?: '—') ?></b></div>
      <div><span style="color:#5d7469;display:block">Sponsor ID</span><b><?= esc($member['sponsor_id'] ?: '—') ?></b></div>
    </div>
    <?php if (!$active): ?><div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;transform:rotate(-18deg);font-size:8mm;font-weight:800;color:rgba(180,30,30,.35);letter-spacing:.1em">NOT ACTIVE</div><?php endif; ?>
  </div>
  <div class="mcard" aria-label="ID card back" style="justify-content:center;gap:2.5mm;font-size:2.5mm;line-height:1.45">
    <div style="font-weight:700;font-size:3mm"><?= esc($company) ?></div>
    <div>This card identifies an independent Brand Partner of <?= esc($company) ?>.</div>
    <div>Check that a card is current by asking the company<?= $support !== '' ? ' at '.esc($support) : '' ?> with the member ID.</div>
    <div style="color:#5d7469">Printed <?= esc(date('Y-m-d')) ?></div>
  </div>
</div>
<?php admin_foot();
