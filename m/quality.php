<?php
declare(strict_types=1);
/*
 * Quality and lab reports. States only what is true today: the label and doses are on every product page,
 * the guarantee is whatever MONEY_BACK_DAYS says, and a laboratory report appears here once it has been
 * uploaded and published in Admin > Lab reports. With none published the page says so plainly.
 */
require_once __DIR__.'/inc/lib.php';
$ACTIVE = 'quality';
$PTITLE = 'Quality and lab reports';
$PDESC = 'Read every Upward label before you buy, and every batch lab report as it is published.';
$reports = lab_reports_published();
$byProduct = [];
foreach ($reports as $r) $byProduct[(string)$r['product_sku']][] = $r;
$lineup = product_lineup();
$guarantee = money_back_days();
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead<?= people_photo('quality') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Quality</div><h1>Read the label. Then read the lab report.</h1><p class="pagehead-lead">Every amount is printed on the bottle and shown on its page before you pay. Independent batch reports go here as each one is released.</p></div><?= people_photo_html('quality', 'A woman reading the label on a supplement bottle at home') ?></div></div>
<section><div class="wrap" style="max-width:860px">
  <p style="font-size:1.05rem;line-height:1.6;margin:0 0 6px">Every product page shows the ingredients, the amount of each, the directions and the warnings beside the price. The reports below are the independent laboratory results, one for each batch, in the order they are published. <a href="/m/story.php#made">How a bottle gets made</a> explains the five steps between the studies and your door.</p>

  <?php if (!$reports): ?>
  <div class="mk-none" style="margin:28px 0">
    <h2 style="margin:0">Batch reports go up as the laboratory releases them</h2>
    <p style="margin:0">None is published yet, so none is claimed. When a report is added, it appears here and on the page of the bottle it covers.</p>
  </div>
  <?php else: ?>
  <div class="qrep">
    <?php foreach (array_merge([['sku' => '', 'name' => 'All products']], array_map(static fn($e) => ['sku' => $e['sku'], 'name' => $e['name']], $lineup)) as $prod):
        $list = $byProduct[$prod['sku']] ?? []; if (!$list) continue; ?>
    <h2><?= esc($prod['name']) ?></h2>
    <ul>
      <?php foreach ($list as $r): ?>
      <li>
        <a href="/m/lab-report.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener"><b><?= $r['batch_code'] !== '' ? 'Batch '.esc($r['batch_code']) : 'Laboratory report' ?></b></a>
        <span><?= esc($r['lab_name']) ?> &middot; tested <?= esc(date('j F Y', strtotime((string)$r['tested_on']))) ?></span>
        <?php if ($r['result_note'] !== ''): ?><small><?= esc($r['result_note']) ?></small><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h2 style="margin-top:36px">What you can check before you pay</h2>
  <ul class="qlist">
    <li><b>The label.</b> Ingredients with doses, directions, warnings and the FDA statement, on the product page, before you add it to your bag.</li>
    <li><b>The price in your currency.</b> Set by where you are, shown before checkout, the same bottle at the same price everywhere.</li>
    <?php if ($guarantee > 0): ?><li><b>A <?= $guarantee ?>-day money-back guarantee.</b> If a product is not right for you, we refund it. The <a href="/m/legal.php?doc=returns">returns policy</a> has the details.</li><?php endif; ?>
    <li><b>Reviews from buyers only.</b> A star appears when a customer gives it, and a review is published as written.</li>
  </ul>
  <p style="margin-top:22px"><a class="btn" href="/m/shop.php">Shop the line</a> <a class="btn btn-out" href="/m/contact.php">Ask us a question</a></p>
</div></section>
<style>
.qrep h2{font-size:1.15rem;margin:26px 0 8px}
.qrep ul{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
.qrep li{display:flex;flex-wrap:wrap;gap:4px 14px;align-items:baseline;padding:12px 2px;border-bottom:1px solid var(--line)}
.qrep li a{color:var(--link)}
.qrep li span{color:var(--muted);font-size:.92rem}
.qrep li small{flex-basis:100%;color:var(--ink)}
.qlist{margin:10px 0 0 1.1rem;display:grid;gap:10px}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
