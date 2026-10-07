<?php
declare(strict_types=1);
/* A printable certificate for a title the partner has reached (their own only). */
$PTITLE = 'Rank certificate';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$requested = isset($_GET['rank']) && ctype_digit((string)$_GET['rank']) ? (int)$_GET['rank'] : null;
$error = '';
try { $result = backoffice_certificate($db, $person, $requested); } catch (Throwable $e) { $result = ['allowed' => false, 'reason' => 'Your certificate cannot be prepared right now. Please try again shortly.', 'titles' => []]; }
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<style>
.bo-cert{max-width:900px;margin:0 auto 14px;aspect-ratio:1.414/1;border:6px double #b99a5a;border-radius:6px;background:#fffdf8;padding:clamp(18px,5vw,56px);text-align:center;display:flex;flex-direction:column;justify-content:center;gap:clamp(6px,1.6vw,16px);color:#2a2018}
.bo-cert .k{font-size:clamp(.62rem,1.6vw,.8rem);letter-spacing:.22em;text-transform:uppercase;color:#9c7414}
.bo-cert h2{font-family:Fraunces,Georgia,serif;font-size:clamp(1.4rem,5vw,2.8rem);margin:0;line-height:1.1;overflow-wrap:anywhere}
.bo-cert .r{font-family:Fraunces,Georgia,serif;font-size:clamp(1.1rem,3.6vw,2rem);color:#9c2c20}
.bo-cert p{margin:0;font-size:clamp(.78rem,2vw,1rem)}
@media print{.bo-cert{aspect-ratio:auto;min-height:180mm;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Rank certificate', 'Print a certificate for any title you have reached.', $result['allowed'] ? '<button class="btn btn-teal bo-noprint" type="button" onclick="window.print()">Print certificate</button>' : '') ?>
  <?= backoffice_nav('certificate', $person) ?>
  <?php if (!$result['allowed']): ?><div class="bo-alert"><span><?= esc($result['reason']) ?></span><a class="btn btn-out bo-sm" href="/m/business-plan.php">How ranks work</a></div><?php endif; ?>
  <?php if (count($result['titles']) > 1): ?>
    <form method="get" action="/m/business-certificate.php" class="bo-filters bo-noprint"><div><label for="cert-rank">Title</label><select id="cert-rank" name="rank" onchange="this.form.submit()"><?php foreach ($result['titles'] as $r => $name): ?><option value="<?= (int)$r ?>"<?= isset($result['certificate']) && (int)$result['certificate']['rank'] === (int)$r ? ' selected' : '' ?>><?= esc($name) ?></option><?php endforeach; ?></select></div><noscript><div><button class="btn btn-out bo-sm">Show</button></div></noscript></form>
  <?php endif; ?>
  <?php if ($result['allowed']): $c = $result['certificate']; ?>
    <div class="bo-cert">
      <div class="k"><?= esc($c['company']) ?></div>
      <p>This certificate recognises</p>
      <h2><?= esc($c['name']) ?></h2>
      <p>Brand Partner <?= esc($c['member_id']) ?>, on reaching the title of</p>
      <div class="r"><?= esc($c['rank_name']) ?></div>
      <?php if ($c['achieved'] !== ''): ?><p>Title reached <?= esc($c['achieved']) ?></p><?php endif; ?>
    </div>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
