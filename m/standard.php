<?php
/* The Science page, laid out the way LiveMax (Max International) lays out its science page, with the confidence of
   Seed, UMZU and IM8 (read 2026-10-25): one story, top to bottom. A photo hero with a short headline; the approach in
   one paragraph; the flagship's science in plain words; a row of proof badges; the human research behind CardioFlow
   drawn as results against placebo or baseline, the study details in one footnote and every study one tap away; the
   ingredients people ask about; a short FAQ; the shop button; the FDA statement. How a bottle is made is on the Story
   page (#made) and the lab reports on the Quality page, so this page stays on the science. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/trust.php';
require_once __DIR__.'/inc/facts.php';
require_once __DIR__.'/inc/learn.php';
@include_once __DIR__.'/inc/ingredient_icons.php';
$ACTIVE = 'standard';
$PTITLE = 'The science';
$PDESC = 'The science behind Upward supplements: clinically studied ingredients, the amounts on every label, and the published research you can read yourself.';
$nums = brand_numbers();
$guarantee = money_back_days();
$reports = lab_reports_published();
$advisors = content_page('advisors');
$buzz = function_exists('buzz_ingredients') ? buzz_ingredients() : [];
$cvEv = evidence_for('UPW-CARDIOFLOW-60');
$learnCount = count(learn_index()['ingredient']);
$heroPhoto = people_photo('ingredients-hero');
/* a bottle's product page, by its name in this file ('' when it is not on sale) */
$shopUrl = static function (string $name): string {
    $name = (string)preg_replace('/[^A-Za-z0-9 ]/', '', $name);
    foreach (products(" where product_name='".$name."' and status<>'0' and price>0 ") as $p) return '/m/product.php?id='.(int)$p['product_id'];
    return '';
};
$cfSku = 'UPW-CELLIFEIQ-60';
$cfHl = product_highlights($cfSku, 4);
$cfArt = product_lineup_art(product_lineup_entry(['sku' => $cfSku]));
$cfBlends = [];   /* "the 465 mg Tri-Glutathione Antioxidant Blend", from the printed label */
foreach ((supplement_facts($cfSku)['rows'] ?? []) as $r) if (!empty($r['parts']) && empty($r['hr'])) $cfBlends[] = 'the '.$r['a'].' '.$r['n'];
/* The result charts (percent changes against placebo, from trials in patients at other doses) are not drawn: beside a
   Shop button they read as disease claims for the bottle. The studies stay listed below with their references. */
$charts = [];
require_once __DIR__.'/inc/header.php';
?>
<!-- 1. the headline -->
<section class="sci-dark sci-hero<?= $heroPhoto !== '' ? ' has-photo' : '' ?>"<?= $heroPhoto !== '' ? ' style="--sci-photo:url(\''.esc($heroPhoto).'\')"' : '' ?>><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Science</div>
  <p class="eyebrow">The science</p>
  <h1>Clinically studied. Clearly labeled.</h1>
  <p class="sci-lead">Every Upward bottle is built for one job, around ingredients tested in human research, with every ingredient named on the label.</p>
  <div class="mk-acts"><a class="btn btn-light" href="#research">See the research</a><a class="sci-hero-link" href="/m/ingredients.php">Explore every ingredient <span aria-hidden="true">&rarr;</span></a></div>
</div></section>

<!-- 2. the approach -->
<section class="sci-intro"><div class="wrap sci-intro-in">
  <h2><?= $learnCount > 0 ? (int)$learnCount.' ingredients, chosen from the research.' : 'Ingredients chosen from the research.' ?></h2>
  <div>
    <p>Each Upward formula starts with one job: healthy blood pressure, steady blood sugar, healthy circulation, antioxidant defense. We choose the ingredients human studies have tested for that job, bring them together in one daily formula, and print every one on the label.</p>
    <p>Every ingredient has its own article on what the research found, with the references.</p>
    <a class="sd-link" href="/m/ingredients.php">Explore every ingredient <span aria-hidden="true">&rarr;</span></a>
  </div>
</div></section>

<?php /* 3. the flagship, in plain words */ ?>
<?php if ($cfHl): $cfUrl = $shopUrl('CellifeIQ'); ?>
<section class="sci-flag" id="cellifeiq" aria-labelledby="sci-cf-h"><div class="wrap sci-flag-in">
  <?php if ($cfArt !== ''): ?><figure class="sci-flag-pic"><img src="<?= esc($cfArt) ?>" alt="CellifeIQ bottle and box" width="900" height="900" loading="lazy"></figure><?php endif; ?>
  <div class="sci-flag-copy">
    <p class="eyebrow">The flagship &middot; CellifeIQ</p>
    <h2 id="sci-cf-h">Glutathione, the body's master antioxidant. NMN, for cellular energy.</h2>
    <p>Glutathione is the antioxidant every cell makes for itself. It defends cells against oxidative stress, supports the liver's natural detoxification pathways and supports immune resilience.&dagger; CellifeIQ delivers it in two forms, L-glutathione and S-acetyl-glutathione, with NAC, the building block the body uses to make its own.</p>
    <p>CellifeIQ adds NMN, the precursor of NAD+, the molecule every cell uses to turn food into energy. Antioxidant defense and cellular energy, in one daily formula.&dagger;</p>
    <ul class="sci-flag-ings">
      <?php foreach ($cfHl as $hl): $la = learn_for_ingredient($hl['key']); ?>
      <li><b><?= esc((string)$hl['name']) ?></b><?php if (!empty($hl['why'])): ?><span><?= esc((string)$hl['why']) ?></span><?php endif; ?><?php if ($la): ?><a class="sd-link" href="<?= esc(learn_url($la['slug'])) ?>">The research <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($cfBlends): ?><p class="sci-flag-label">On the label: <?= esc(implode(' and ', $cfBlends)) ?>, every ingredient named.</p><?php endif; ?>
    <div class="mk-acts"><?php if ($cfUrl !== ''): ?><a class="btn" href="<?= esc($cfUrl) ?>">Shop CellifeIQ</a><?php endif; ?><a class="sd-link" href="/m/learn.php?topic=cellifeiq-story">The CellifeIQ story <span aria-hidden="true">&rarr;</span></a></div>
  </div>
</div></section>
<?php endif; ?>

<!-- 4. the proof, at a glance -->
<section class="sci-badges" aria-label="Upward at a glance"><div class="wrap"><ul>
  <?php
  $badges = ['Clinically studied ingredients', 'Made in cGMP facilities', 'Every ingredient on the label'];
  if ($reports) $badges[] = 'Independent batch reports';
  if ($nums['orders'] >= 100) $badges[] = number_format((int)$nums['orders']).'+ orders shipped';
  if ($nums['customers'] >= 100 && $nums['repeat_rate'] >= 20) $badges[] = (int)$nums['repeat_rate'].'% of customers order again';
  if ($guarantee > 0) $badges[] = (int)$guarantee.'-day money-back guarantee';
  foreach (array_slice($badges, 0, 6) as $b): ?>
  <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= esc($b) ?></span></li>
  <?php endforeach; ?>
</ul></div></section>

<?php /* 5. the human research behind CardioFlow, drawn the way LiveMax draws its study */ ?>
<?php if ($cvEv): $cvUrl = $shopUrl('CardioFlow'); ?>
<section class="std-sec sci-ev" id="research" aria-labelledby="sci-cv-h"><div class="wrap" id="cardioflow">
  <div class="band-head"><p class="eyebrow">In human research&dagger;</p><h2 id="sci-cv-h"><?= esc((string)$cvEv['title']) ?></h2><p class="sci-note"><?= esc((string)$cvEv['lead']) ?></p></div>
  <?php if ($charts): ?>
  <div class="sci-charts">
    <?php foreach ($charts as $st): $c = $st['chart']; $max = max(array_map(static fn($b) => (float)$b[1], $c['bars'])) ?: 1; ?>
    <article class="sci-chart">
      <p class="sci-chart-ing"><?= esc((string)$st['ingredient']) ?></p>
      <p class="sci-chart-big"><?= esc((string)$c['big']) ?><sup>&dagger;</sup></p>
      <p class="sci-chart-say"><?= esc((string)$c['say']) ?></p>
      <?php if (!empty($c['match'])): ?><p class="sci-chart-match"><?= esc((string)$c['match']) ?></p><?php endif; ?>
      <div class="sci-bars">
        <?php foreach ($c['bars'] as $i => $bar): ?>
        <div class="sci-bar<?= $i === 0 ? ' is-lead' : '' ?>"><span class="sci-bar-l"><?= esc((string)$bar[0]) ?></span><span class="sci-bar-t"><i style="width:<?= max(1.5, round(100 * (float)$bar[1] / $max, 1)) ?>%"></i></span><b><?= esc((string)$bar[2]) ?></b></div>
        <?php endforeach; ?>
      </div>
      <p class="sci-chart-cap"><?= esc((string)$c['caption']) ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="sci-ev-foot">&dagger;<?= esc(implode(' ', array_map(static fn($s) => (string)$s['chart']['note'], $charts))) ?></p>
  <?php endif; ?>
  <details class="sci-all"><summary>All <?= count($cvEv['studies']) ?> CardioFlow studies, with references</summary>
    <ol>
      <?php foreach ($cvEv['studies'] as $st): ?>
      <li>
        <p class="sci-chart-ing"><?= esc((string)$st['ingredient']) ?></p>
        <p><?= esc((string)$st['design']) ?> <?= esc((string)$st['dose']) ?></p>
        <p><b><?= esc((string)$st['ours']) ?></b></p>
        <p class="ev-cite"><?= esc((string)$st['cite']) ?><?php if (!empty($st['doi'])): ?> <a href="https://doi.org/<?= esc((string)$st['doi']) ?>" target="_blank" rel="noopener">doi:<?= esc((string)$st['doi']) ?></a><?php endif; ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </details>
  <?php if ($cvUrl !== ''): ?><div class="mk-acts" style="margin-top:24px"><a class="btn" href="<?= esc($cvUrl) ?>">Shop CardioFlow</a></div><?php endif; ?>
</div></section>
<?php endif; ?>

  <!-- 6. the ingredients people are asking about: moved here from the home page (owner-approved 2026-10-21) -->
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

<!-- 7. questions -->
<section class="std-sec sci-faq" aria-labelledby="sci-faq-h"><div class="wrap sci-faq-in">
  <div><p class="eyebrow">Questions</p><h2 id="sci-faq-h">About the science</h2></div>
  <div class="sci-faq-list">
    <details><summary>What does "clinically studied ingredient" mean?</summary><p>The ingredient itself has been tested in human clinical research: a study with participants, a set daily amount and measured results, like the CardioFlow studies above. Upward formulas are built from these ingredients, and the Supplement Facts panel is on every product page so you can set it beside the research.</p></details>
    <details><summary>Where can I read the studies?</summary><p>Each study above links to its published paper. Every ingredient has its own article with the research summarized and referenced, in the <a href="/m/ingredients.php">ingredient guide</a>.</p></details>
    <details><summary>How is every bottle made?</summary><p>In cGMP facilities, with every ingredient and amount printed on the label and shown on the product page before you buy. <a href="/m/story.php#made">How a bottle gets made</a> walks through each step, and independent batch reports go on the <a href="/m/quality.php">Quality page</a> as each is released.</p></details>
    <?php if ($cvEv && !empty($cvEv['caution'])): ?><details><summary>Can I take CardioFlow with my medication?</summary><p><?= esc((string)$cvEv['caution']) ?></p></details><?php endif; ?>
  </div>
</div></section>

<?php if ($advisors): ?>
<section class="std-sec" style="padding-top:0"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Who checks our work</p><h2><?= esc($advisors['title']) ?></h2></div>
  <div class="legal-body" style="max-width:760px"><?= $advisors['body_html'] /* sanitised on save */ ?></div>
</div></section>
<?= content_body_css() ?>
<?php endif; ?>

<!-- 8. the shop button -->
<section class="sci-dark sci-cta"><div class="wrap">
  <h2>One job per bottle. Find yours.</h2>
  <p>Answer a few questions and we match you to the formula built for your goal.</p>
  <div class="mk-acts"><a class="btn btn-light" href="/m/quiz.php">Find your bottle</a><a class="sci-hero-link" href="/m/shop.php">Shop the line <span aria-hidden="true">&rarr;</span></a></div>
</div></section>

<section class="sci-foot-wrap"><div class="wrap">
  <p class="sci-foot"><?= $cvEv ? esc((string)$cvEv['footnote']).' '.esc((string)$cvEv['caution']).' ' : '' ?>&dagger;These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
</div></section>
<style>
.std-sec{padding:72px 0}
/* the dark bands: the site sets every h1/h2 to the brand brown with :not(#_), so these carry the same weight */
.sci-dark:not(#_){background-color:var(--brand);color:var(--band-ink)}
.sci-dark h1:not(#_),.sci-dark h2:not(#_){color:#fff}
.sci-dark .eyebrow:not(#_){color:var(--gold)}
.sci-hero{position:relative;overflow:hidden;padding:88px 0 96px;text-align:center}
.sci-hero.has-photo:not(#_){background:var(--brand) var(--sci-photo) center/cover no-repeat}
.sci-hero.has-photo::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(28,20,6,.78),rgba(28,20,6,.62))}
.sci-hero .wrap{position:relative;z-index:1}
.sci-hero .crumb{margin-bottom:22px;color:#cbbfa6;font-size:.9rem}.sci-hero .crumb a{color:#f3ebdc}
.sci-hero h1{font-size:clamp(2.4rem,6vw,4.4rem);line-height:1.04;letter-spacing:-.02em;margin:8px auto 18px;color:#fff;text-wrap:balance;max-width:18ch}
.sci-lead{max-width:56ch;margin:0 auto 28px;font-size:1.2rem;line-height:1.55;color:#e6dcc8}
.sci-hero .mk-acts,.sci-cta .mk-acts{justify-content:center;align-items:center}
.sci-hero-link{color:#f3ebdc;font-weight:600;text-decoration:underline;text-underline-offset:4px}.sci-hero-link:hover{color:var(--gold)}
.sci-intro{padding:80px 0 64px}
.sci-intro-in{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:start}
.sci-intro h2{font-size:clamp(2rem,4vw,3rem);line-height:1.08;margin:0;text-wrap:balance}
.sci-intro p{font-size:1.15rem;line-height:1.65;color:var(--ink);margin:0 0 14px;max-width:58ch}
.sci-flag{background:var(--tile);padding:80px 0}
.sci-flag-in{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:56px;align-items:center}
.sci-flag-pic{margin:0;border-radius:24px;overflow:hidden;background:#fff}.sci-flag-pic img{display:block;width:100%;height:auto}
.sci-flag-copy h2{font-size:clamp(1.8rem,3.4vw,2.6rem);line-height:1.12;margin:8px 0 18px;text-wrap:balance}
.sci-flag-copy>p{font-size:1.08rem;line-height:1.65;margin:0 0 14px;max-width:62ch}
.sci-flag-ings{list-style:none;margin:22px 0 12px;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:18px 28px}
.sci-flag-ings li{display:grid;gap:4px;border-top:1px solid rgba(28,26,22,.15);padding-top:12px}
.sci-flag-ings b{font-size:1.02rem}.sci-flag-ings span{color:var(--muted);font-size:.95rem;line-height:1.5}
.sci-flag-label{font-size:.9rem;color:var(--muted);margin:6px 0 20px}
.sci-badges{background:var(--ink);color:#f3ebdc;padding:28px 0}
.sci-badges ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(6,1fr);gap:18px}
.sci-badges li{display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;font-weight:600;font-size:.98rem;line-height:1.3}
.sci-badges svg{color:var(--gold)}
.sci-note{max-width:62ch;color:var(--muted);font-size:1.1rem;line-height:1.55}
.sci-charts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px;margin-top:28px}
.sci-chart{border:1px solid var(--line);border-radius:20px;padding:26px;background:#fff;display:flex;flex-direction:column}
.sci-chart-ing{font-family:var(--mono);font-size:.78rem;letter-spacing:.07em;text-transform:uppercase;color:var(--gold-d);margin:0 0 6px}
.sci-chart-big{font-family:var(--font-display);font-size:clamp(2.8rem,5vw,4rem);line-height:1;margin:4px 0 10px;color:var(--ink);font-weight:600;letter-spacing:-.02em}
.sci-chart-big sup{font-size:.35em;vertical-align:super;font-weight:400}
.sci-chart-say{font-size:1.08rem;line-height:1.45;margin:0 0 12px}
.sci-chart-match{align-self:flex-start;background:var(--tile);border-radius:999px;padding:5px 12px;font-size:.85rem;font-weight:600;margin:0 0 12px}
.sci-bars{display:grid;gap:12px;margin:auto 0 0;padding-top:10px}
.sci-bar{display:grid;grid-template-columns:1fr auto;gap:5px 12px;align-items:center}
.sci-bar-l{grid-column:1/-1;font-size:.88rem;color:var(--muted)}
.sci-bar-t{height:14px;border-radius:999px;background:#f1ece2;overflow:hidden}
.sci-bar-t i{display:block;height:100%;border-radius:999px;background:#a8a092}
.sci-bar.is-lead .sci-bar-t i{background:var(--gold-d)}
.sci-bar b{font-variant-numeric:tabular-nums;font-size:.95rem;min-width:4.5ch;text-align:right}
.sci-chart-cap{margin:14px 0 0;font-size:.85rem;line-height:1.45;color:var(--muted)}
.sci-ev-foot{margin:18px 0 0;font-size:.82rem;line-height:1.55;color:var(--muted);max-width:110ch}
.sci-all{margin-top:22px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);padding:14px 0}
.sci-all summary{cursor:pointer;font-weight:600}
.sci-all ol{list-style:none;margin:8px 0 0;padding:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 32px}
.sci-all li{padding:18px 0;border-top:1px solid var(--line)}
.sci-all h3{font-size:1.08rem;line-height:1.35;margin:0 0 8px}
.sci-all li p{margin:0 0 6px;color:var(--muted);font-size:.93rem;line-height:1.5}.sci-all li p b{color:var(--ink);font-weight:600}
.ev-cite{font-size:.85rem}.ev-cite a{color:var(--ink);text-decoration:underline}
.sci-faq-in{display:grid;grid-template-columns:minmax(0,4fr) minmax(0,8fr);gap:48px}
.sci-faq h2{font-size:clamp(1.8rem,3.2vw,2.4rem);margin:6px 0 0}
.sci-faq-list details{border-top:1px solid var(--line);padding:18px 0}.sci-faq-list details:last-child{border-bottom:1px solid var(--line)}
.sci-faq-list summary{cursor:pointer;font-weight:600;font-size:1.08rem}
.sci-faq-list p{margin:12px 0 0;color:var(--muted);line-height:1.6;max-width:66ch}.sci-faq-list a{color:var(--ink);text-decoration:underline}
.sci-cta{padding:72px 0;text-align:center}
.sci-cta h2{font-size:clamp(2rem,4vw,3rem);margin:0 0 12px;text-wrap:balance}
.sci-cta p{color:#e6dcc8;font-size:1.12rem;margin:0 auto 24px;max-width:52ch}
.sci-foot-wrap{padding:28px 0 40px}
.sci-foot{margin:0;color:var(--muted);font-size:.82rem;line-height:1.55;max-width:110ch}
@media(max-width:1000px){.sci-badges ul{grid-template-columns:repeat(3,1fr)}.sci-charts{grid-template-columns:1fr}.sci-chart{max-width:640px}}
@media(max-width:800px){.sci-intro-in,.sci-flag-in,.sci-faq-in{grid-template-columns:1fr;gap:28px}.sci-flag-pic{max-width:420px}.sci-all ol{grid-template-columns:1fr}.sci-hero{padding:64px 0 72px}}
@media(max-width:520px){.sci-badges ul{grid-template-columns:1fr 1fr}.sci-flag-ings{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
