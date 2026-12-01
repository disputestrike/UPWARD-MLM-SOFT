<?php
/* The Science page, laid out the way LiveMax (Max International) lays out its science page, with the confidence of
   Seed, UMZU and IM8 (read 2026-10-25): one story, top to bottom. Rebuilt 2026-12-01 as "the science of living
   upward": a photo hero with a short headline and the page's numbers; the approach and how a formula earns its place;
   the body systems and the bottle built for each; the human research, every study named and linked; every Supplement
   Facts panel; the flagship's science in plain words; a row of proof badges; the ingredients people ask about; who
   formulates; six questions to ask of any supplement; a short FAQ; the shop button; the FDA statement. How a bottle is
   made is on the Story page (#made) and the lab reports on the Quality page, so this page stays on the science. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/trust.php';
require_once __DIR__.'/inc/facts.php';
require_once __DIR__.'/inc/learn.php';
@include_once __DIR__.'/inc/ingredient_icons.php';
$ACTIVE = 'standard';
$PTITLE = 'The science';
$PDESC = 'The science of living upward: the body systems each Upward bottle supports, how a formula earns its place, clinically studied ingredients, and the published research you can read yourself.';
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
/* Living upward, inside the body: the systems the line supports, each with the bottles built for it. The sentence is
   plain physiology; what each bottle is for is its own outcome line (database/seed/outcomes.php) and its lead
   ingredients are read from its label, so nothing here can drift from the bottle. */
$facts = facts_all();
$systems = [];
foreach ([
    ['Circulation and blood pressure', 'Blood carries oxygen and nutrients to every cell. Relaxed, open vessels keep it moving.', ['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60']],
    ['Blood sugar and metabolism', 'How steadily the body turns food into fuel shapes your energy from breakfast to evening.', ['UPW-GLUCOSEMAX-60', 'UPW-ONFIRE-60']],
    ['Cellular energy and antioxidant defense', 'Every cell makes its own antioxidant, glutathione, and its own energy molecule, NAD+.', ['UPW-CELLIFEIQ-60']],
    ['Vitality and urinary comfort', 'Drive, stamina and everyday comfort are part of feeling like yourself.', ['UPW-PRIMEMAX-60', 'UPW-UROBALANCE-60']],
    ['The foundation, and the reset', 'Daily vitamins and minerals are the base the rest stands on. A short cleanse is for the occasional reset.', ['UPW-THRIVE-60', 'UPW-MAXDETOX-60']],
] as [$sysTitle, $sysLine, $sysSkus]) {
    $bottles = [];
    foreach ($sysSkus as $sysSku) {
        if (empty($facts[$sysSku])) continue;
        $o = function_exists('product_outcome') ? product_outcome($sysSku) : [];
        $lead = [];
        foreach (product_highlights($sysSku, 3) as $hl) $lead[] = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$hl['name']));
        $bottles[] = ['name' => (string)$facts[$sysSku]['name'], 'outcome' => (string)($o['outcome'] ?? ''), 'lead' => $lead, 'url' => $shopUrl((string)$facts[$sysSku]['name'])];
    }
    if ($bottles) $systems[] = ['title' => $sysTitle, 'line' => $sysLine, 'bottles' => $bottles];
}
/* The human research on this page. Every study shown beside a bottle was run in people who were not being treated for
   a condition, and each trial is counted once. Trials run in patients stay in database/seed/evidence.php and off this
   page: beside a Shop button they read as disease claims for the bottle.
   1. Studies run at about the amount in a bottle (database/seed/ingredient_studies.php, each checked against PubMed).
      Where the owner's evidence deck holds a study in healthy adults at the bottle's own amount, that one is shown. */
$lower = static fn(string $t): string => (strlen($t) > 1 && ctype_upper($t[1])) ? $t : lcfirst($t);
$studyLink = static fn(array $st): array => !empty($st['pmid'])
    ? ['https://pubmed.ncbi.nlm.nih.gov/'.(int)$st['pmid'].'/', 'Read the study on PubMed']
    : ['https://doi.org/'.(string)($st['doi'] ?? ''), 'Read the published study'];
$deckStudies = (array)($cvEv['studies'] ?? []);
$matched = []; $deckUsed = [];
foreach ($facts as $mSku => $mFact) foreach (product_research((string)$mSku, 2) as $mRow) {
    foreach ($deckStudies as $dI => $dRow) if (($dRow['key'] ?? '') === (string)$mRow['entry']['key'] && !empty($dRow['page']) && empty($dRow['patients'])) { $mRow['study'] = $dRow['page'] + ['doi' => (string)($dRow['doi'] ?? '')]; $deckUsed[$dI] = true; }
    $matched[] = $mRow + ['product' => (string)$mFact['name'], 'url' => $shopUrl((string)$mFact['name'])];
}
/* 2. the human studies on the flagship's ingredients */
$cfStudies = [];
foreach ($cfHl as $cfHlRow) { $cfStudy = ingredient_study((string)$cfHlRow['key']); if ($cfStudy) $cfStudies[] = ['name' => trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$cfHlRow['name'])), 'study' => $cfStudy]; }
/* 3. the rest of the owner's CardioFlow deck: two reports of one trial are one study */
$deckTrials = [];
foreach ($deckStudies as $dI => $dRow) {
    if (!empty($dRow['patients']) || isset($deckUsed[$dI])) continue;
    $dKey = (string)($dRow['trial'] ?? $dRow['doi'] ?? $dRow['cite']);
    if (!isset($deckTrials[$dKey])) $deckTrials[$dKey] = ['trial' => (string)($dRow['trial'] ?? ''), 'ingredient' => (string)$dRow['ingredient'], 'design' => (string)$dRow['design'], 'dose' => (string)$dRow['dose'], 'ours' => (string)$dRow['ours'], 'cites' => []];
    $deckTrials[$dKey]['cites'][] = ['cite' => (string)$dRow['cite'], 'doi' => (string)($dRow['doi'] ?? '')];
}
$studyCount = count($matched) + count($cfStudies) + count($deckTrials);
/* the bottles whose label carries a blend: every ingredient in it is named, under one total */
$blendNames = [];
foreach ($facts as $bFact) if (facts_has_blend($bFact)) $blendNames[] = (string)$bFact['name'];
$blendList = count($blendNames) > 1 ? implode(', ', array_slice($blendNames, 0, -1)).' and '.end($blendNames) : implode('', $blendNames);
/* every printed Supplement Facts panel, for the label wall (m/assets/products/<slug>-facts.jpg, drawn from the label seed) */
$labels = [];
foreach ($facts as $lSku => $lFact) {
    $lArt = product_lineup_art(product_lineup_entry(['sku' => $lSku]), 'facts');
    if ($lArt !== '') $labels[] = ['name' => (string)$lFact['name'], 'line' => (string)$lFact['line'], 'img' => $lArt, 'url' => $shopUrl((string)$lFact['name'])];
}
$sciNums = [[count($facts), 'bottles, one job each']];
if ($labels) $sciNums[] = [count($labels), 'Supplement Facts panels on this page'];
if ($learnCount > 0) $sciNums[] = [(int)$learnCount, 'ingredient guides'];
if ($studyCount > 0) $sciNums[] = [(int)$studyCount, 'human studies, named and linked'];
if ($guarantee > 0) $sciNums[] = [(int)$guarantee, 'day money-back guarantee'];
require_once __DIR__.'/inc/header.php';
?>
<!-- 1. the headline -->
<section class="sci-dark sci-hero<?= $heroPhoto !== '' ? ' has-photo' : '' ?>"<?= $heroPhoto !== '' ? ' style="--sci-photo:url(\''.esc($heroPhoto).'\')"' : '' ?>><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Science</div>
  <p class="eyebrow">The science</p>
  <h1>The science of living upward.</h1>
  <p class="sci-lead"><b>Clinically studied ingredients. Clearly labeled.</b> Every Upward bottle is built for one job, around ingredients tested in human research, with every ingredient named on the label.</p>
  <div class="mk-acts"><a class="btn btn-light" href="#research">See the research</a><?php if ($labels): ?><a class="sci-hero-link" href="#labels">Read every label <span aria-hidden="true">&rarr;</span></a><?php else: ?><a class="sci-hero-link" href="/m/ingredients.php">The ingredient guides <span aria-hidden="true">&rarr;</span></a><?php endif; ?></div>
  <ul class="sci-nums" aria-label="Upward in numbers">
    <?php foreach ($sciNums as [$sn, $sl]): ?><li><b><?= (int)$sn ?></b><span><?= esc($sl) ?></span></li><?php endforeach; ?>
  </ul>
</div></section>

<!-- 2. the approach -->
<section class="sci-intro"><div class="wrap sci-intro-in">
  <h2>Chosen from the research, one job at a time.</h2>
  <div>
    <p>Each Upward formula starts with one job: healthy blood pressure, steady blood sugar, healthy circulation, antioxidant defense.&dagger; We choose ingredients human studies have tested for that job, bring them together in one formula, and print every one on the label.</p>
    <p><?= $learnCount > 0 ? 'The '.(int)$learnCount.' ingredients that lead our formulas each have a guide: what it is, what the human research tested, and the references.' : 'The ingredients that lead our formulas each have a guide, with the references.' ?></p>
    <a class="sd-link" href="/m/ingredients.php">The ingredient guides <span aria-hidden="true">&rarr;</span></a>
  </div>
</div>
<div class="wrap sci-method" id="method">
  <h3>How a formula earns its place</h3>
  <ol>
    <li><b>One job.</b><span>Each bottle is built for one thing, so every ingredient in it is there for the same reason.</span></li>
    <li><b>Studied in people.</b><span>We choose ingredients tested in human research and read each study: who took part, how much they took, and for how long.</span></li>
    <li><b>The form is named.</b><span>Garlic can be fresh, powdered or aged, and each is a different ingredient. Our labels say which: aged garlic extract standardized to 1% S-allyl cysteine, tongkat ali to 1% eurycomanone, gymnema to 25% gymnemic acids. You can hold the label against the study.</span></li>
    <li><b>Named on the label.</b><span>Every ingredient is printed on the bottle and shown on its page before you buy.</span></li>
  </ol>
</div></section>

<?php /* 3. living upward, inside the body: the systems, and the bottle built for each */ ?>
<?php if ($systems): ?>
<section class="sci-systems" id="systems" aria-labelledby="sci-sys-h"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Living upward, inside the body</p><h2 id="sci-sys-h">A few systems decide how a day feels. Each bottle supports one.</h2></div>
  <div class="sci-sys-grid">
    <?php foreach ($systems as $sys): ?>
    <article class="sci-sys">
      <h3><?= esc($sys['title']) ?></h3>
      <p class="sci-sys-line"><?= esc($sys['line']) ?></p>
      <ul>
        <?php foreach ($sys['bottles'] as $bt): ?>
        <li><?php if ($bt['url'] !== ''): ?><a href="<?= esc($bt['url']) ?>"><b><?= esc($bt['name']) ?></b></a><?php else: ?><b><?= esc($bt['name']) ?></b><?php endif; ?><?php if ($bt['outcome'] !== ''): ?><span><?= esc($bt['outcome']) ?>.&dagger;</span><?php endif; ?><?php if ($bt['lead']): ?><small><?= implode(' &middot; ', array_map('esc', $bt['lead'])) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php /* 4. the human research: studies run in people, each named and linked, and each trial counted once. The sources
        are the verified study file (ingredient_studies.php) and the owner's CardioFlow deck (evidence.php). */ ?>
<?php if ($studyCount > 0): ?>
<section class="std-sec sci-ev" id="research" aria-labelledby="sci-research-h"><div class="wrap" id="cardioflow">
  <div class="band-head"><p class="eyebrow">In human research&dagger;</p><h2 id="sci-research-h">Studied in people. Named and linked.</h2><p class="sci-note">Each study below was run in people, on an ingredient in these bottles. We give who took part, how much they took and for how long, and link the published record so you can read it yourself.</p></div>
  <?php if ($matched): ?>
  <h3 class="sci-sub">The amount in the bottle, beside the amount in the study</h3>
  <div class="sci-match">
    <?php foreach ($matched as $mt): $st = $mt['study']; $mName = trim((string)preg_replace('/\s*\(.*?\)/', '', (string)$mt['entry']['name'])); [$stUrl, $stText] = $studyLink($st); ?>
    <article class="sci-match-card">
      <p class="sci-chart-ing"><?= esc($mName) ?> &middot; in <?= esc($mt['product']) ?></p>
      <p class="sci-chart-big"><?= esc($mt['amount'] !== '' ? $mt['amount'] : (string)$st['dose']) ?></p>
      <p class="sci-chart-say"><?php if ($mt['amount'] !== ''): ?><?= esc($mt['product']) ?> carries <?= esc($mt['amount']) ?> of <?= esc($lower($mName)) ?> in every serving. The study used <?= esc($lower((string)$st['dose'])) ?>.<?php else: ?>A human study of <?= esc($lower($mName)) ?> at <?= esc($lower((string)$st['dose'])) ?>.<?php endif; ?></p>
      <?php if (!empty($st['unit'])): ?><p class="sci-chart-unit"><?= esc((string)$st['unit']) ?></p><?php endif; ?>
      <ul class="sci-match-facts">
        <li><b><?= esc((string)$st['design']) ?></b></li>
        <li><?= esc((string)$st['participants']) ?></li>
        <li><?php if ((string)$st['duration'] !== ''): ?><?= esc(ucfirst((string)$st['duration'])) ?> &middot; measured: <?= esc($lower((string)$st['measured'])) ?><?php else: ?>Measured: <?= esc($lower((string)$st['measured'])) ?><?php endif; ?></li>
      </ul>
      <p class="sci-chart-cap"><?= esc((string)$st['journal']) ?>, <?= (int)$st['year'] ?>. <a href="<?= esc($stUrl) ?>" target="_blank" rel="noopener nofollow"><?= esc($stText) ?></a><?php if ($mt['url'] !== ''): ?> &middot; <a href="<?= esc($mt['url']) ?>"><?= esc($mt['product']) ?></a><?php endif; ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($cfStudies || $deckTrials): $cfName = (string)($facts[$cfSku]['name'] ?? 'CellifeIQ'); ?>
  <h3 class="sci-sub" id="studies"><?= $matched ? 'More human studies on what is in the bottles' : 'Human studies on what is in the bottles' ?></h3>
  <ol class="sci-lib">
    <?php foreach ($cfStudies as $cs): $st = $cs['study']; [$stUrl, $stText] = $studyLink($st); ?>
    <li>
      <p class="sci-chart-ing"><?= esc($cs['name']) ?> &middot; in <?= esc($cfName) ?></p>
      <p><b><?= esc((string)$st['design']) ?></b> in <?= esc($lower((string)$st['participants'])) ?>.</p>
      <p><?= esc(ucfirst((string)$st['dose'])) ?><?= (string)$st['duration'] !== '' ? ' for '.esc($lower((string)$st['duration'])) : '' ?>. Measured: <?= esc($lower((string)$st['measured'])) ?>.</p>
      <p class="ev-cite"><?= esc((string)$st['journal']) ?>, <?= (int)$st['year'] ?>. <a href="<?= esc($stUrl) ?>" target="_blank" rel="noopener nofollow"><?= esc($stText) ?></a></p>
    </li>
    <?php endforeach; ?>
    <?php foreach ($deckTrials as $dt): ?>
    <li>
      <p class="sci-chart-ing"><?= esc(str_replace(' + ', ' with ', $dt['ingredient'])) ?> &middot; in CardioFlow</p>
      <p><?php if ($dt['trial'] !== ''): ?><b>The <?= esc($dt['trial']) ?> trial.</b> <?php endif; ?><?= esc($dt['design']) ?></p>
      <p><?= esc($dt['dose']) ?> <?= esc($dt['ours']) ?></p>
      <?php foreach ($dt['cites'] as $ct): ?><p class="ev-cite"><?= esc($ct['cite']) ?><?php if ($ct['doi'] !== ''): ?> <a href="https://doi.org/<?= esc($ct['doi']) ?>" target="_blank" rel="noopener nofollow">doi:<?= esc($ct['doi']) ?></a><?php endif; ?></p><?php endforeach; ?>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
  <?php if ($charts): /* result charts are not drawn (see $charts above); the markup stays for the day a study of the bottle itself exists */ ?>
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
  <div class="mk-acts" style="margin-top:28px"><a class="btn" href="/m/shop.php">Shop the line</a><a class="sd-link" href="/m/ingredients.php">The research on each ingredient <span aria-hidden="true">&rarr;</span></a></div>
</div></section>
<?php endif; ?>

<?php /* 5. every label, on one screen: select one to read it large */ ?>
<?php if ($labels): ?>
<section class="sci-labels" id="labels" aria-labelledby="sci-labels-h"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Every label</p><h2 id="sci-labels-h">Read every label before you buy.</h2><p class="sci-note">The Supplement Facts panel of all <?= count($labels) ?> bottles, set from the printed label. Select a label to read it full size. The directions and warnings are on each product page.</p></div>
  <div class="sci-label-grid">
    <?php foreach ($labels as $lb): ?>
    <figure class="sci-label"><img src="<?= esc($lb['img']) ?>" alt="Supplement Facts panel for <?= esc($lb['name']) ?>" width="1200" height="1200" loading="lazy"><figcaption><?php if ($lb['url'] !== ''): ?><a href="<?= esc($lb['url']) ?>"><b><?= esc($lb['name']) ?></b></a><?php else: ?><b><?= esc($lb['name']) ?></b><?php endif; ?><span><?= esc($lb['line']) ?>&dagger;</span><small>Enlarge to read</small></figcaption></figure>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php /* 6. the flagship, in plain words */ ?>
<?php if ($cfHl): $cfUrl = $shopUrl('CellifeIQ'); ?>
<section class="sci-flag" id="cellifeiq" aria-labelledby="sci-cf-h"><div class="wrap sci-flag-in">
  <?php if ($cfArt !== ''): ?><figure class="sci-flag-pic"><img src="<?= esc($cfArt) ?>" alt="CellifeIQ bottle and box" width="900" height="900" loading="lazy"></figure><?php endif; ?>
  <div class="sci-flag-copy">
    <p class="eyebrow">The flagship &middot; CellifeIQ</p>
    <h2 id="sci-cf-h">Glutathione, the body's master antioxidant. NMN, for cellular energy.&dagger;</h2>
    <p>Glutathione is the antioxidant every cell makes for itself. It defends cells against oxidative stress, supports the liver's natural detoxification pathways and supports immune resilience.&dagger; CellifeIQ delivers it in two forms, L-glutathione and S-acetyl-glutathione, with NAC, the building block the body uses to make its own.</p>
    <p>CellifeIQ adds NMN, the precursor of NAD+, the molecule every cell uses to turn food into energy. Antioxidant defense and cellular energy, in one daily formula.&dagger;</p>
    <ul class="sci-flag-ings">
      <?php foreach ($cfHl as $hl): $la = learn_for_ingredient($hl['key']); ?>
      <li><b><?= esc((string)$hl['name']) ?></b><?php if (!empty($hl['why'])): ?><span><?= esc((string)$hl['why']) ?></span><?php endif; ?><?php if ($la): ?><a class="sd-link" href="<?= esc(learn_url($la['slug'])) ?>">The research <span aria-hidden="true">&rsaquo;</span></a><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($cfBlends): ?><p class="sci-flag-label">On the label: <?= esc(implode(' and ', $cfBlends)) ?>, every ingredient named.</p><?php endif; ?>
    <div class="mk-acts"><?php if ($cfUrl !== ''): ?><a class="btn" href="<?= esc($cfUrl) ?>">Shop CellifeIQ</a><?php endif; ?><?php if ($cfStudies): ?><a class="sd-link" href="#studies">The human studies on these ingredients <span aria-hidden="true">&rarr;</span></a><?php endif; ?><a class="sd-link" href="/m/learn.php?topic=cellifeiq-story">The CellifeIQ story <span aria-hidden="true">&rarr;</span></a></div>
  </div>
</div></section>
<?php endif; ?>

<!-- 7. the proof, at a glance -->
<section class="sci-badges" aria-label="Upward at a glance"><div class="wrap"><ul>
  <?php
  $badges = ['Clinically studied ingredients', 'Made in cGMP facilities', 'Every ingredient on the label'];
  if ($reports) $badges[] = 'Independent batch reports';
  if ($nums['orders'] >= 100) $badges[] = number_format((int)$nums['orders']).'+ orders';
  if ($nums['customers'] >= 100 && $nums['repeat_rate'] >= 20) $badges[] = (int)$nums['repeat_rate'].'% of customers order again';
  if ($guarantee > 0) $badges[] = (int)$guarantee.'-day money-back guarantee';
  foreach (array_slice($badges, 0, 6) as $b): ?>
  <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= esc($b) ?></span></li>
  <?php endforeach; ?>
</ul></div></section>

  <!-- 8. the ingredients people are asking about: moved here from the home page (owner-approved 2026-10-21) -->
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

<?php /* 9. the person behind the formulas (his story is on the Story page) */ ?>
<section class="sci-person" aria-labelledby="sci-person-h"><div class="wrap sci-person-in">
  <?php if (people_photo('founder') !== ''): ?><div class="sci-person-pic"><img src="<?= esc(people_photo('founder')) ?>" alt="Benjamin Peter, Ph.D., founder and master formulator of Upward" width="720" height="946" loading="lazy"></div><?php endif; ?>
  <div>
    <p class="eyebrow">Who formulates Upward</p>
    <h2 id="sci-person-h">Formulated by Benjamin Peter, Ph.D.</h2>
    <p>Benjamin Peter is Upward's founder, chief executive and master formulator. He was vice president at Max International and president for Europe, the Middle East and Africa at Puregen before he developed his own line.</p>
    <a class="sd-link" href="/m/story.php#founder">Read his story <span aria-hidden="true">&rarr;</span></a>
  </div>
</div></section>

<?php /* 10. six questions to ask of any supplement, answered for ours */ ?>
<section class="sci-ask" aria-labelledby="sci-ask-h"><div class="wrap">
  <div class="band-head"><p class="eyebrow">Check us</p><h2 id="sci-ask-h">Six questions to ask of any supplement. Ask them of ours first.</h2></div>
  <ol class="sci-ask-list">
    <li><b>Can I read the label before I pay?</b><span>Yes. <?= $labels ? 'All '.count($labels).' Supplement Facts panels are <a href="#labels">on this page</a>, and each one is on its product page.' : 'The Supplement Facts panel is on every product page.' ?></span></li>
    <li><b>Is every ingredient named?</b><span>Yes. Every ingredient in every bottle is on the label<?= $blendList !== '' ? ', including each ingredient inside the blends in '.esc($blendList) : '' ?>.</span></li>
    <li><b>Have the ingredients been studied in people?</b><span>Yes, ingredient by ingredient. <?= $studyCount > 0 ? 'The human studies are <a href="#research">named and linked on this page</a>, and the rest of the research is in the' : 'The research is in the' ?> <a href="/m/ingredients.php">ingredient guides</a>.</span></li>
    <li><b>Who stands behind the formula?</b><span>Benjamin Peter, Ph.D., founder and master formulator. <a href="/m/story.php#founder">His story</a>.</span></li>
    <li><b>Can I take it with my medication?</b><span>Ask your doctor first, above all if you take blood-pressure medicine, a blood thinner or aspirin. The cautions are printed on every label and shown on every product page.</span></li>
    <li><b>What if it is not for me?</b><span><?= $guarantee > 0 ? 'Every bottle carries the '.(int)$guarantee.'-day money-back guarantee. If it is not right for you, tell us and we refund the product.' : 'Tell us, and we will make it right.' ?><?php if (function_exists('challenges_enabled') && challenges_enabled()): ?> Join the <a href="/m/challenge.php">free 30-day challenge</a> and keep your own record, day by day.<?php endif; ?></span></li>
  </ol>
</div></section>

<!-- 11. questions -->
<section class="std-sec sci-faq" aria-labelledby="sci-faq-h"><div class="wrap sci-faq-in">
  <div><p class="eyebrow">Questions</p><h2 id="sci-faq-h">About the science</h2></div>
  <div class="sci-faq-list">
    <details><summary>What does "clinically studied ingredient" mean?</summary><p>The ingredient itself has been tested in human clinical research: a study with participants, a set amount and measured results, like the studies above. Upward formulas are built around these ingredients, and the Supplement Facts panel is on every product page so you can set it beside the research.</p></details>
    <details><summary>Where can I read the studies?</summary><p>Each study above links to its published record. The ingredients that lead our formulas each have a guide, with the research summarized and referenced, in the <a href="/m/ingredients.php">ingredient guide</a>.</p></details>
    <details><summary>How is every bottle made?</summary><p>In cGMP facilities. Every ingredient is named on the label, and the Supplement Facts panel is on the product page before you buy. <a href="/m/story.php#made">How a bottle gets made</a> walks through each step, and independent batch reports go on the <a href="/m/quality.php">Quality page</a> as each is released.</p></details>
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

<!-- 12. the shop button -->
<section class="sci-dark sci-cta"><div class="wrap">
  <h2>One job per bottle. Find yours.</h2>
  <p>Answer a few questions and we match you to the formula built for your goal.</p>
  <div class="mk-acts"><a class="btn btn-light" href="/m/quiz.php">Find your bottle</a><a class="sci-hero-link" href="/m/shop.php">Shop the line <span aria-hidden="true">&rarr;</span></a></div>
</div></section>

<section class="sci-foot-wrap"><div class="wrap">
  <p class="sci-foot"><?= $cvEv ? esc((string)$cvEv['footnote']).' '.esc((string)$cvEv['caution']).' ' : '' ?>&dagger;These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
</div></section>
<style>
.sci-lead b{color:#fff;font-weight:600}
.sci-nums{list-style:none;margin:40px auto 0;padding:26px 0 0;border-top:1px solid rgba(255,255,255,.22);display:flex;flex-wrap:wrap;justify-content:center;gap:14px 44px;max-width:1040px}
.sci-nums li{display:flex;flex-direction:column;align-items:center;gap:4px;min-width:120px}
.sci-nums b{font-family:var(--font-display);font-size:clamp(2rem,3.6vw,2.8rem);line-height:1;color:#fff;font-weight:600;letter-spacing:-.02em}
.sci-nums span{font-size:.9rem;color:#e6dcc8;line-height:1.3;max-width:16ch;text-align:center}
.sci-labels{padding:72px 0;background:var(--tile)}
.sci-label-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:28px}
.sci-label{margin:0;background:#fff;border:1px solid var(--line);border-radius:20px;padding:16px;display:flex;flex-direction:column;gap:12px}
.sci-label img{display:block;width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;background:#fff;border-radius:10px;cursor:zoom-in}
.sci-label figcaption{display:grid;gap:2px}.sci-label figcaption a{color:var(--ink);text-decoration:underline;text-underline-offset:3px}
.sci-label figcaption span{color:var(--muted);font-size:.88rem;line-height:1.35}
.sci-label figcaption small{color:var(--gold-d);font-size:.78rem;font-weight:600;letter-spacing:.02em;margin-top:2px}
.sci-ask{padding:72px 0;background:var(--tile)}
.sci-ask-list{list-style:none;counter-reset:q;margin:28px 0 0;padding:0;display:grid;gap:0;max-width:900px}
.sci-ask-list li{counter-increment:q;display:grid;grid-template-columns:44px minmax(0,5fr) minmax(0,7fr);gap:6px 22px;align-items:start;padding:20px 0;border-top:1px solid rgba(28,26,22,.15)}
.sci-ask-list li:last-child{border-bottom:1px solid rgba(28,26,22,.15)}
.sci-ask-list li::before{content:counter(q);display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:var(--ink);color:#fff;font-weight:700;font-size:.95rem}
.sci-ask-list b{font-size:1.12rem;line-height:1.35}.sci-ask-list span{color:var(--ink);line-height:1.6}.sci-ask-list a{color:var(--ink);text-decoration:underline;text-underline-offset:3px}
@media(max-width:900px){.sci-label-grid{grid-template-columns:1fr 1fr}.sci-ask-list li{grid-template-columns:44px minmax(0,1fr)}.sci-ask-list span{grid-column:2}}
@media(max-width:520px){.sci-label-grid{grid-template-columns:1fr 1fr;gap:10px}.sci-label{padding:10px;border-radius:14px;gap:8px}.sci-label figcaption span{font-size:.8rem}.sci-labels,.sci-ask{padding:48px 0}.sci-nums{gap:14px 26px}}
.sci-method{margin-top:44px;padding-top:36px;border-top:1px solid var(--line)}
.sci-method h3{font-size:1.5rem;margin:0 0 20px}
.sci-method ol{list-style:none;counter-reset:m;margin:0;padding:0;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px}
.sci-method li{counter-increment:m;display:grid;gap:6px;align-content:start}
.sci-method li::before{content:counter(m);display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:var(--ink);color:#fff;font-weight:700;font-size:.95rem;margin-bottom:6px}
.sci-method b{font-size:1.1rem}.sci-method span{color:var(--muted);line-height:1.55}
.sci-systems{padding:72px 0;background:var(--tile)}
.sci-sys-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:18px;margin-top:28px}
.sci-sys{grid-column:span 2}.sci-sys:nth-child(4),.sci-sys:nth-child(5){grid-column:span 3}
.sci-sys{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;display:flex;flex-direction:column;gap:8px}
.sci-sys h3{font-size:1.25rem;margin:0;line-height:1.2}
.sci-sys-line{color:var(--muted);line-height:1.55;margin:0 0 6px}
.sci-sys ul{list-style:none;margin:auto 0 0;padding:0;display:grid;gap:12px}
.sci-sys li{display:grid;gap:2px;border-top:1px solid var(--line);padding-top:12px}
.sci-sys li a{color:var(--ink);text-decoration:underline;text-underline-offset:3px}
.sci-sys li span{line-height:1.45}.sci-sys li small{color:var(--muted);font-size:.85rem;line-height:1.4}
.sci-sub{font-size:1.35rem;line-height:1.25;margin:40px 0 0;scroll-margin-top:96px}
.sci-chart-unit{margin:-4px 0 12px;font-size:.85rem;line-height:1.45;color:var(--muted)}
.sci-lib{list-style:none;margin:16px 0 0;padding:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 32px;border-bottom:1px solid var(--line)}
.sci-lib li{padding:18px 0;border-top:1px solid var(--line)}
.sci-lib li p{margin:0 0 6px;color:var(--muted);font-size:.95rem;line-height:1.5}.sci-lib li p b{color:var(--ink);font-weight:600}
@media(max-width:800px){.sci-lib{grid-template-columns:1fr}}
.sci-match{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:16px 0 8px}
.sci-match-card{border:1px solid var(--line);border-radius:20px;padding:26px;background:#fff}
.sci-match-facts{list-style:none;margin:6px 0 0;padding:0;display:grid;gap:6px;color:var(--ink);line-height:1.45}
.sci-match-facts li{border-top:1px solid var(--line);padding-top:8px}
.sci-person{padding:72px 0}
.sci-person-in{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,8fr);gap:48px;align-items:center}
.sci-person-pic{background:var(--tile);border-radius:24px;overflow:hidden;padding:20px 20px 0;display:flex;align-items:flex-end;justify-content:center}
.sci-person-pic img{display:block;width:100%;max-width:300px;height:auto}
.sci-person h2{font-size:clamp(1.8rem,3.4vw,2.6rem);line-height:1.12;margin:8px 0 14px}
.sci-person p{font-size:1.1rem;line-height:1.6;max-width:62ch;margin:0 0 14px}
@media(max-width:980px){.sci-method ol{grid-template-columns:1fr 1fr}.sci-sys-grid{grid-template-columns:1fr 1fr}.sci-sys:not(#_){grid-column:auto}.sci-sys:last-child:not(#_){grid-column:1/-1}}
@media(max-width:640px){.sci-sys:last-child:not(#_){grid-column:auto}.sci-method ol,.sci-sys-grid,.sci-match{grid-template-columns:1fr}.sci-person-in{grid-template-columns:1fr;gap:24px}.sci-person-pic{max-width:300px}.sci-systems,.sci-person{padding:48px 0}}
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
