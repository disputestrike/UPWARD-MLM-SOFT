<?php
declare(strict_types=1);
/* The partner's own printable ID card (credit-card size). Only their own card, and only once
   their identity documents are approved, because the card identifies them as a Brand Partner. */
$PTITLE = 'ID card';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$card = backoffice_id_card($db, $person);
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<style>
.bo-idcard{width:86mm;max-width:100%;aspect-ratio:86/54;border:1px solid #c9bda6;border-radius:3.2mm;padding:4mm;background:linear-gradient(135deg,#fffdf8,#f3e8d6);display:flex;flex-direction:column;justify-content:space-between;color:#2a2018;position:relative;overflow:hidden}
.bo-idcard .t{display:flex;justify-content:space-between;align-items:flex-start;font-size:2.6mm;letter-spacing:.12em;text-transform:uppercase}
.bo-idcard .n{font-family:Fraunces,Georgia,serif;font-size:5mm;font-weight:600;line-height:1.1;overflow-wrap:anywhere}
.bo-idcard .g{display:grid;grid-template-columns:1fr 1fr;gap:1mm 4mm;font-size:2.5mm}.bo-idcard .g span{display:block;color:#6e6353}
.bo-cards{display:flex;flex-wrap:wrap;gap:8mm;margin:0 0 14px}
@media print{.bo-idcard{break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
<main class="bo"><div class="wrap">
  <?= backoffice_top('ID card', 'Print at 100% scale on card stock, or save as PDF.', $card['allowed'] ? '<button class="btn btn-teal bo-noprint" type="button" onclick="window.print()">Print card</button>' : '') ?>
  <?= backoffice_nav('card', $person) ?>
  <?php if (!$card['allowed']): ?>
    <div class="bo-alert"><span><?= esc($card['reason']) ?></span><a class="btn btn-out bo-sm" href="/m/business-kyc.php">Verification</a></div>
  <?php else: $c = $card['card']; ?>
    <div class="bo-cards">
      <div class="bo-idcard" aria-label="ID card front">
        <div class="t"><b>&#9650; Upward</b><span>Brand Partner</span></div>
        <div><div class="n"><?= esc($c['name']) ?></div><div style="font-size:3mm;margin-top:1mm"><?= esc($c['title']) ?></div></div>
        <div class="g">
          <div><span>Member ID</span><b><?= esc($c['member_id']) ?></b></div>
          <div><span>Joined</span><b><?= esc($c['joined'] !== '' ? $c['joined'] : '—') ?></b></div>
          <div><span>Country</span><b><?= esc($c['country'] !== '' ? $c['country'] : '—') ?></b></div>
          <div><span>Sponsor ID</span><b><?= esc($c['sponsor_id'] !== '' ? $c['sponsor_id'] : '—') ?></b></div>
        </div>
      </div>
      <div class="bo-idcard" aria-label="ID card back" style="justify-content:center;gap:2.5mm;font-size:2.6mm;line-height:1.45">
        <b style="font-size:3mm"><?= esc($c['company']) ?></b>
        <div>This card identifies an independent Brand Partner of <?= esc($c['company']) ?>. Identity verified by the company.</div>
        <div>To check that a card is current, contact the company<?= $c['support'] !== '' ? ' at '.esc($c['support']) : '' ?> with the member ID.</div>
        <div style="color:#6e6353">Printed <?= esc(date('j M Y')) ?></div>
      </div>
    </div>
    <p class="bo-muted bo-small bo-noprint">Your card shows your current title. Print a new one after a promotion.</p>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
