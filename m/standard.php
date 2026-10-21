<?php
/* Our standard: the Science page in Seed's numbered format. The five steps between the studies and the door, the
   independent batch reports as each is published (Admin > Lab reports), what you can check before you pay, and a
   slot for named advisors that stays hidden until a content page with the slug "advisors" is published. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/trust.php';
require_once __DIR__.'/inc/facts.php';
require_once __DIR__.'/inc/learn.php';
@include_once __DIR__.'/inc/ingredient_icons.php';
$ACTIVE = 'standard';
$PTITLE = 'Our standard';
$PDESC = 'How an Upward bottle is made: the ingredients and the research behind them, the making, the printed label, the approvals, and the batch reports as each is published.';
$reports = lab_reports_published();
$byProduct = [];
foreach ($reports as $r) $byProduct[(string)$r['product_sku']][] = $r;
$lineup = product_lineup();
$guarantee = money_back_days();
$advisors = content_page('advisors');
$buzz = function_exists('buzz_ingredients') ? buzz_ingredients() : [];
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Our standard</div><h1>Every ingredient named. Every step on the record.</h1>
  <p class="pagehead-lead">A supplement is a promise about what is in the capsule. Here is how we keep it, from the studies to your door, and where to check for yourself.</p></div></div>

<section class="std-sec"><div class="wrap">
  <ol class="std-steps">
    <li><span class="std-n">01</span><div><p class="eyebrow">The formula</p><h2>Headline ingredients, chosen from the research.</h2><p>One job per bottle. The headline ingredients are chosen for that job from the published research, and each one's article shows what the studies used beside what the label prints. Nothing is added to pad the label.</p><a class="textlink" href="/m/ingredients.php">Every ingredient and the studies <span aria-hidden="true">&rarr;</span></a></div></li>
    <li><span class="std-n">02</span><div><p class="eyebrow">The making</p><h2>Made in cGMP facilities.</h2><p>Every amount is verified against the formula before a label is printed. Five bottles list every ingredient with its own amount. CellifeIQ, MaxDetox, Thrive and OnFire also carry blends, and their labels name every ingredient in each blend, with the blend's total.</p></div></li>
    <li><span class="std-n">03</span><div><p class="eyebrow">The label</p><h2>The printed label is the product page.</h2><p>The Supplement Facts panel is transcribed line by line: every ingredient, the amount per serving, the directions and the warnings, on the page before you pay. If it is not on the label, it is not in the ad.</p><a class="textlink" href="/m/shop.php">See a label <span aria-hidden="true">&rarr;</span></a></div></li>
    <li><span class="std-n">04</span><div><p class="eyebrow">The approvals</p><h2>Nothing goes on sale unrecorded.</h2><p>A bottle is published only after the product, its claims, its price and its fulfilment have each been approved and the approval reference is on file. The same gate holds the website and the ordering engine.</p></div></li>
    <li><span class="std-n">05</span><div><p class="eyebrow">The reports</p><h2>Independent batch reports, as each is released.</h2><p>Laboratory results are published here by batch, one for each bottle it covers. Until a report is published, we do not claim it.</p>
      <?php if (!$reports): ?>
      <div class="std-none">None is published yet, so none is claimed. The first appears here the day the laboratory releases it, and on the page of the bottle it covers.</div>
      <?php else: ?>
      <div class="qrep">
        <?php foreach (array_merge([['sku' => '', 'name' => 'All products']], array_map(static fn($e) => ['sku' => $e['sku'], 'name' => $e['name']], $lineup)) as $prod):
            $list = $byProduct[$prod['sku']] ?? []; if (!$list) continue; ?>
        <h3><?= esc($prod['name']) ?></h3>
        <ul>
          <?php foreach ($list as $r): ?>
          <li><a href="/m/lab-report.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener"><b><?= $r['batch_code'] !== '' ? 'Batch '.esc($r['batch_code']) : 'Laboratory report' ?></b></a><span><?= esc($r['lab_name']) ?> &middot; tested <?= esc(date('j F Y', strtotime((string)$r['tested_on']))) ?></span><?php if ($r['result_note'] !== ''): ?><small><?= esc($r['result_note']) ?></small><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div></li>
  </ol>
</div></section>

  <!-- the ingredients people are asking about: moved here from the home page (owner-approved 2026-10-21) -->
  <?php if ($buzz): ?>
  <section class="sd-band sd-light band-ask" aria-labelledby="buzz-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about.</h2></div><div class="sd-head2-r"><p>Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, named on the panel, with what the studies used in each ingredient's article.</p><a class="sd-link" href="/m/ingredients.php">The full ingredient guide <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="ask-grid">
        <?php foreach (array_slice($buzz, 0, 6) as $b): $la = learn_for_ingredient($b['key']); ?>
        <a class="ask-card" href="<?= esc($la ? learn_url($la['slug']) : '/m/ingredients.php#ing-'.$b['key']) ?>">
          <?= ingredient_card_picture_html($b['key'], $b['name'], 'ask-pic') ?>
          <b><?= esc($b['name']) ?></b>
          <p><?= esc($b['why']) ?></p>
          <small>In <?= esc(implode(', ', array_map(static fn($x) => $x['name'], $b['in']))) ?></small>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

<section class="band band-dark std-check"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Before you pay</p><h2>What you can check on every bottle.</h2></div>
  <div class="std-grid">
    <div><b>The label</b><p>Ingredients with amounts, directions, warnings and the FDA statement, on the product page, before you add it to your bag.</p></div>
    <div><b>The price where you are</b><p>Set by your location and shown before checkout, the same bottle at the same price everywhere.</p></div>
    <?php if ($guarantee > 0): ?><div><b>A <?= (int)$guarantee ?>-day money-back guarantee</b><p>Not right for you? We refund the bottle. The <a href="/m/legal.php?doc=returns">returns policy</a> has the details.</p></div><?php endif; ?>
    <div><b>Reviews from buyers only</b><p>A star appears when a customer gives it, and a review is published as written.</p></div>
  </div>
</div></section>

<?php if ($advisors): ?>
<section class="std-sec"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Who checks our work</p><h2><?= esc($advisors['title']) ?></h2></div>
  <div class="legal-body" style="max-width:760px"><?= $advisors['body_html'] /* sanitised on save */ ?></div>
</div></section>
<?= content_body_css() ?>
<?php endif; ?>

<section class="std-sec" style="padding-top:0"><div class="wrap">
  <div class="mk-acts"><a class="btn" href="/m/shop.php">Shop the line</a><a class="btn btn-out" href="/m/story.php">Our story</a></div>
</div></section>
<style>
.std-sec{padding:64px 0}
.std-steps{list-style:none;margin:0;padding:0;display:grid;gap:0}
.std-steps li{display:grid;grid-template-columns:120px 1fr;gap:24px;padding:40px 0;border-top:1px solid var(--line)}
.std-steps li:first-child{border-top:0;padding-top:8px}
.std-n{font-family:var(--mono);font-size:2rem;color:var(--gold-d);line-height:1}
.std-steps h2{font-size:clamp(1.5rem,2.8vw,2rem);margin:6px 0 10px}
.std-steps p{max-width:62ch;color:var(--muted);margin:0 0 10px}
.std-none{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px 18px;color:var(--muted);max-width:62ch}
.qrep h3{font-size:1.05rem;margin:18px 0 6px}.qrep ul{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
.qrep li{display:flex;flex-wrap:wrap;gap:4px 14px;align-items:baseline;padding:12px 2px;border-bottom:1px solid var(--line)}.qrep li span{color:var(--muted);font-size:.92rem}.qrep li small{flex-basis:100%;color:var(--ink)}
.std-check{padding:80px 0}
.std-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.std-grid>div{border:1px solid rgba(243,235,220,.2);border-radius:16px;padding:18px}
.std-grid b{display:block;font-weight:500;font-size:1.1rem;color:#fff;margin-bottom:6px}
.std-grid p{margin:0;color:var(--band-muted);font-size:.93rem;line-height:1.5}
.std-grid a{color:#fff;text-decoration:underline}
@media(max-width:900px){.std-steps li{grid-template-columns:64px 1fr;gap:14px;padding:28px 0}.std-n{font-size:1.4rem}.std-grid{grid-template-columns:1fr 1fr}}
@media(max-width:560px){.std-grid{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
