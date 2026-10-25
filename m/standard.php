<?php
/* The Science page, presented the way Seed, UMZU and IM8 present science (read 2026-10-25): a confident headline and
   the numbers up front, the flagship's ingredient science, the research behind CardioFlow as headline results with the
   study details one tap away (database/seed/evidence.php, from the owner's evidence deck), every other bottle's key
   ingredients as dose-and-benefit cards, then how every bottle is made. The FDA statement and the study footnote sit at
   the foot of the page, where those brands put theirs. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/trust.php';
require_once __DIR__.'/inc/facts.php';
require_once __DIR__.'/inc/learn.php';
@include_once __DIR__.'/inc/ingredient_icons.php';
$ACTIVE = 'standard';
$PTITLE = 'The science';
$PDESC = 'The science behind Upward: clinically studied ingredients, the research behind each formula, and how every bottle is made, labelled and approved.';
$reports = lab_reports_published();
$byProduct = [];
foreach ($reports as $r) $byProduct[(string)$r['product_sku']][] = $r;
$lineup = product_lineup();
$guarantee = money_back_days();
$advisors = content_page('advisors');
$buzz = function_exists('buzz_ingredients') ? buzz_ingredients() : [];
$cvEv = evidence_for('UPW-CARDIOFLOW-60');
$learnCount = count(learn_index()['ingredient']);
/* the blend an ingredient sits in, by the label's own name and total ("Tri-Glutathione Antioxidant Blend · 465 mg") */
$inBlend = static function (string $sku, string $key): string {
    $f = supplement_facts($sku); if (!$f) return '';
    foreach ($f['rows'] as $r) {
        if (!empty($r['hr']) || empty($r['parts'])) continue;
        foreach (preg_split('/,\s*(?![^()]*\))/', rtrim((string)$r['parts'], '.')) as $part) { $m = ingredient_find((string)$part); if ($m && $m['key'] === $key) return (string)$r['n'].' · '.(string)$r['a']; }
    }
    return '';
};
require_once __DIR__.'/inc/header.php';
?>
<!-- 1. the science, up front -->
<section class="band band-dark sci-hero"><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Science</div>
  <p class="eyebrow">The science</p>
  <h1>The science behind Upward.</h1>
  <p class="sci-lead">Every Upward formula is built around clinically studied ingredients, chosen from the research for one job, and named in full on the label.</p>
  <div class="mk-acts"><a class="btn btn-light" href="#research">See the research</a><a class="sd-link" href="/m/ingredients.php">Explore every ingredient <span aria-hidden="true">&rarr;</span></a></div>
  <ul class="sci-stats">
    <?php if ($learnCount > 0): ?><li><b><?= (int)$learnCount ?></b><span>ingredients researched and explained</span></li><?php endif; ?>
    <?php if ($cvEv): ?><li><b><?= count($cvEv['studies']) ?></b><span>clinical studies behind CardioFlow</span></li><?php endif; ?>
    <li><b>2,000 FU</b><span>nattokinase, the amount used in clinical research</span></li>
    <li><b>2 forms</b><span>of glutathione in CellifeIQ, with NAC</span></li>
  </ul>
</div></section>

<?php /* 2. the flagship: CellifeIQ and glutathione */
$cfSku = 'UPW-CELLIFEIQ-60'; $cfHl = product_highlights($cfSku, 4); ?>
<?php if ($cfHl): ?>
<section class="sd-band sd-light sci-flag" id="cellifeiq" aria-labelledby="sci-cf-h"><div class="wrap">
  <div class="sd-head2"><div><p class="eyebrow">The flagship &middot; CellifeIQ</p><h2 id="sci-cf-h">Two forms of glutathione. The body's master antioxidant.</h2></div><div class="sd-head2-r"><p>L-glutathione and S-acetyl-glutathione with NAC, the building block cells make their own from, in the 465 mg Tri-Glutathione Antioxidant Blend, and NMN, the precursor of cellular energy, in the 455 mg NAD+ StemGen Blend.</p><a class="sd-link" href="/m/learn.php?topic=cellifeiq-story">The CellifeIQ story <span aria-hidden="true">&rarr;</span></a></div></div>
  <div class="ev-grid">
    <?php foreach ($cfHl as $hl): $la = learn_for_ingredient($hl['key']); $chip = $inBlend($cfSku, $hl['key']); $ex = $la ? learn_research_excerpt($la) : ''; ?>
    <article class="ev-card">
      <p class="ev-ing"><?= esc((string)$hl['name']) ?></p>
      <?php if ($chip !== ''): ?><p class="ev-chip">In CellifeIQ &middot; <?= esc($chip) ?></p><?php endif; ?>
      <?php if (!empty($hl['why'])): ?><p class="ev-why"><?= esc((string)$hl['why']) ?></p><?php endif; ?>
      <?php if ($ex !== ''): ?><p><?= esc($ex) ?></p><?php endif; ?>
      <?php if ($la): ?><a class="sd-link" href="<?= esc(learn_url($la['slug'])) ?>">Read the research <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php /* 3. the research behind CardioFlow: headline results, details one tap away */ ?>
<?php if ($cvEv): ?>
<section class="std-sec sci-ev" id="research" aria-labelledby="sci-cv-h"><div class="wrap" id="cardioflow">
  <div class="band-head"><p class="eyebrow">CardioFlow &middot; clinical research</p><h2 id="sci-cv-h"><?= esc((string)$cvEv['title']) ?></h2><p class="sci-note"><?= esc((string)$cvEv['lead']) ?></p></div>
  <div class="ev-results">
    <?php foreach ($cvEv['studies'] as $st): ?>
    <article class="ev-result">
      <p class="ev-big"><?= esc((string)$st['stat']) ?></p>
      <p class="ev-big-l"><?= esc((string)$st['stat_label']) ?></p>
      <h3><?= esc((string)$st['h']) ?><sup>&dagger;</sup></h3>
      <p class="ev-ing"><?= esc((string)$st['ingredient']) ?></p>
      <details class="ev-more"><summary>Study details</summary>
        <dl>
          <dt>The study</dt><dd><?= esc((string)$st['design']) ?></dd>
          <dt>The amount</dt><dd><?= esc((string)$st['dose']) ?></dd>
          <dt>What it found</dt><dd><?= esc((string)$st['finding']) ?></dd>
          <dt>In CardioFlow</dt><dd><?= esc((string)$st['ours']) ?></dd>
        </dl>
        <p class="ev-cite"><?= esc((string)$st['cite']) ?><?php if (!empty($st['doi'])): ?> <a href="https://doi.org/<?= esc((string)$st['doi']) ?>" target="_blank" rel="noopener">doi:<?= esc((string)$st['doi']) ?></a><?php endif; ?></p>
      </details>
    </article>
    <?php endforeach; ?>
  </div>
  <div class="mk-acts" style="margin-top:22px"><?php foreach (products(" where product_name='CardioFlow' and status<>'0' and price>0 ") as $__cv): ?><a class="btn" href="/m/product.php?id=<?= (int)$__cv['product_id'] ?>">Shop CardioFlow</a><?php break; endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php /* 4. every other bottle: its key ingredients, by dose and benefit */ ?>
<section class="sd-band sd-light sci-all" aria-labelledby="sci-all-h"><div class="wrap">
  <div class="sd-head2"><div><p class="eyebrow">Every bottle</p><h2 id="sci-all-h">Clinically studied ingredients, one job per bottle.</h2></div><div class="sd-head2-r"><a class="sd-link" href="/m/ingredients.php">The full ingredient guide <span aria-hidden="true">&rarr;</span></a></div></div>
  <div class="sci-bottles">
    <?php foreach ($lineup as $entry): if (in_array($entry['sku'], ['UPW-CELLIFEIQ-60', 'UPW-CARDIOFLOW-60'], true)) continue;
      $hls = product_highlights($entry['sku'], 3); if (!$hls) continue; ?>
    <article class="sci-bottle" style="--pc:<?= esc((string)$entry['color']) ?>">
      <h3><?= esc((string)$entry['name']) ?></h3>
      <ul>
        <?php foreach ($hls as $hl): $amt = ingredient_amount_in($entry['sku'], $hl['key']); $la = learn_for_ingredient($hl['key']); ?>
        <li><?php if ($amt !== ''): ?><span class="sci-amt"><?= esc($amt) ?></span><?php endif; ?><b><?= esc((string)$hl['name']) ?></b><?php if (!empty($hl['why'])): ?><span><?= esc((string)$hl['why']) ?></span><?php endif; ?><?php if ($la): ?><a class="sd-link" href="<?= esc(learn_url($la['slug'])) ?>">The research <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </article>
    <?php endforeach; ?>
  </div>
</div></section>

  <!-- the ingredients people are asking about: moved here from the home page (owner-approved 2026-10-21) -->
  <?php if ($buzz): ?>
  <section class="sd-band sd-light band-ask" aria-labelledby="buzz-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about.</h2></div><div class="sd-head2-r"><p>Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, named on the panel, each with its own article on the research.</p><a class="sd-link" href="/m/ingredients.php">The full ingredient guide <span aria-hidden="true">&rarr;</span></a></div></div>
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

<?php /* 5. how every bottle is made */ ?>
<section class="std-sec"><div class="wrap">
  <div class="band-head"><p class="eyebrow">How every bottle is made</p><h2>Every ingredient named. Every step on the record.</h2></div>
  <ol class="std-steps">
    <li><span class="std-n">01</span><div><p class="eyebrow">The formula</p><h2>Research-led formulas.</h2><p>One job per bottle. Every headline ingredient is chosen for that job from published clinical and mechanistic research, and each has its own article on what the studies found. Nothing is added to pad the label.</p><a class="textlink" href="/m/ingredients.php">Every ingredient and the studies <span aria-hidden="true">&rarr;</span></a></div></li>
    <li><span class="std-n">02</span><div><p class="eyebrow">The making</p><h2>Made in cGMP facilities.</h2><p>Every amount is verified against the formula before a label is printed. Each label names every ingredient, with the amount of each ingredient or blend.</p></div></li>
    <li><span class="std-n">03</span><div><p class="eyebrow">The label</p><h2>The printed label is the product page.</h2><p>The Supplement Facts panel is transcribed line by line: every ingredient, the amount per serving, the directions and the warnings, on the page before you pay. If it is not on the label, it is not in the ad.</p><a class="textlink" href="/m/shop.php">See a label <span aria-hidden="true">&rarr;</span></a></div></li>
    <li><span class="std-n">04</span><div><p class="eyebrow">The approvals</p><h2>Approved before it goes on sale.</h2><p>A bottle is published only after the product, its claims, its price and its fulfilment have each been approved and the approval reference is on file. The same gate holds the website and the ordering engine.</p></div></li>
    <li><span class="std-n">05</span><div><p class="eyebrow">The reports</p><h2>Independent batch reports.</h2><p>Laboratory results are published here by batch, one for each bottle it covers, and on that bottle's page.</p>
      <?php if ($reports): ?>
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
  <p class="sci-foot"><?= $cvEv ? esc((string)$cvEv['footnote']).' '.esc((string)$cvEv['caution']).' ' : '' ?>&dagger;These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
</div></section>
<style>
.std-sec{padding:64px 0}
.sci-hero{padding:56px 0 64px}
.sci-hero .crumb{margin-bottom:18px}
.sci-hero h1{font-size:clamp(2.2rem,5vw,3.6rem);margin:6px 0 14px;color:#fff;text-wrap:balance}
.sci-lead{max-width:60ch;font-size:1.15rem;line-height:1.55;color:var(--band-muted);margin:0 0 22px}
.sci-stats{list-style:none;margin:36px 0 0;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.sci-stats li{border-top:1px solid rgba(243,235,220,.25);padding-top:14px}
.sci-stats b{display:block;font-size:clamp(1.8rem,3.4vw,2.6rem);font-weight:500;color:#fff;line-height:1.1}
.sci-stats span{color:var(--band-muted);font-size:.95rem}
.ev-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:20px}
.ev-card{border:1px solid var(--line);border-radius:16px;padding:18px;background:#fff;display:flex;flex-direction:column;gap:8px}
.ev-card p{margin:0;color:var(--muted);line-height:1.55}
.ev-ing{font-family:var(--mono);font-size:.8rem;letter-spacing:.06em;text-transform:uppercase;color:var(--gold-d)!important;margin:0}
.ev-chip{font-size:.85rem;color:var(--ink)!important;font-weight:600}
.ev-why{color:var(--ink)!important;font-weight:500}
.sci-note{max-width:70ch;color:var(--muted);font-size:1.05rem}
.ev-results{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:24px}
.ev-result{border:1px solid var(--line);border-radius:18px;padding:22px;background:#fff;display:flex;flex-direction:column;gap:6px}
.ev-big{font-size:clamp(2rem,3.6vw,2.8rem);line-height:1.05;margin:0;color:var(--ink);font-weight:500}
.ev-big-l{margin:0 0 6px;color:var(--muted);font-size:.9rem}
.ev-result h3{margin:4px 0 2px;font-size:1.15rem;line-height:1.35}
.ev-more{margin-top:8px;border-top:1px solid var(--line);padding-top:10px}
.ev-more summary{cursor:pointer;font-weight:600;font-size:.92rem}
.ev-more dl{display:grid;grid-template-columns:120px 1fr;gap:6px 14px;margin:12px 0 0}
.ev-more dt{font-weight:600;font-size:.9rem}.ev-more dd{margin:0;color:var(--muted);font-size:.92rem;line-height:1.5}
.ev-cite{margin:10px 0 0;font-size:.85rem;color:var(--muted)}.ev-cite a{color:var(--ink);text-decoration:underline}
.sci-bottles{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:20px}
.sci-bottle{border:1px solid var(--line);border-top:4px solid var(--pc);border-radius:16px;padding:18px;background:#fff}
.sci-bottle h3{margin:0 0 10px}.sci-bottle ul{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.sci-bottle li{display:grid;gap:3px}.sci-bottle li span{color:var(--muted);line-height:1.5}
.sci-amt{font-size:1.35rem;font-weight:500;color:var(--ink)!important}
.sci-foot{margin:28px 0 0;color:var(--muted);font-size:.82rem;line-height:1.5;max-width:100ch}
.std-steps{list-style:none;margin:0;padding:0;display:grid;gap:0}
.std-steps li{display:grid;grid-template-columns:120px 1fr;gap:24px;padding:40px 0;border-top:1px solid var(--line)}
.std-steps li:first-child{border-top:0;padding-top:8px}
.std-n{font-family:var(--mono);font-size:2rem;color:var(--gold-d);line-height:1}
.std-steps h2{font-size:clamp(1.5rem,2.8vw,2rem);margin:6px 0 10px}
.std-steps p{max-width:62ch;color:var(--muted);margin:0 0 10px}
.qrep h3{font-size:1.05rem;margin:18px 0 6px}.qrep ul{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
.qrep li{display:flex;flex-wrap:wrap;gap:4px 14px;align-items:baseline;padding:12px 2px;border-bottom:1px solid var(--line)}.qrep li span{color:var(--muted);font-size:.92rem}.qrep li small{flex-basis:100%;color:var(--ink)}
.std-check{padding:80px 0}
.std-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.std-grid>div{border:1px solid rgba(243,235,220,.2);border-radius:16px;padding:18px}
.std-grid b{display:block;font-weight:500;font-size:1.1rem;color:#fff;margin-bottom:6px}
.std-grid p{margin:0;color:var(--band-muted);font-size:.93rem;line-height:1.5}
.std-grid a{color:#fff;text-decoration:underline}
@media(max-width:900px){.sci-stats{grid-template-columns:1fr 1fr}.std-steps li{grid-template-columns:64px 1fr;gap:14px;padding:28px 0}.std-n{font-size:1.4rem}.std-grid{grid-template-columns:1fr 1fr}.ev-more dl{grid-template-columns:1fr}}
@media(max-width:560px){.std-grid{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
