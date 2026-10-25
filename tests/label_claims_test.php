<?php
declare(strict_types=1);

/*
 * The site says only what the labels print (owner-approved accuracy fixes, 2026-10-21, from the Upward-vs-Seed review):
 *  - a blend's total is never presented as one ingredient's amount ("465 mg of glutathione": the 465 mg is a
 *    twenty-ingredient blend);
 *  - "every amount printed" / "no blends" claims about the whole line are gone: four bottles (CellifeIQ, MaxDetox,
 *    OnFire, Thrive) carry blends;
 *  - the home page's dose showcase lists only bottles whose labels print every active on its own;
 *  - one hero (the flagship), one product section on the home page; the moved sections live on the shop and Science pages.
 */
require_once __DIR__.'/../m/inc/facts.php';

$fails = 0;
function lc(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$root = dirname(__DIR__);
/* the labels */
$blends = [];
foreach (['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60', 'UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60'] as $sku) {
    $f = supplement_facts($sku);
    if ($f && facts_has_blend($f)) $blends[] = $f['name'];
}
sort($blends);
lc('the labels: CellifeIQ, MaxDetox, OnFire and Thrive carry blends; the other five print every active on its own', $blends === ['CellifeIQ', 'MaxDetox', 'OnFire', 'Thrive'], implode(',', $blends));

/* the amount lookup */
lc('glutathione in CellifeIQ has no amount of its own (it sits in a 465 mg blend)', ingredient_amount_in('UPW-CELLIFEIQ-60', 'glutathione') === '');
lc('an ingredient printed on its own keeps its amount (nattokinase in CardioFlow)', ingredient_amount_in('UPW-CARDIOFLOW-60', 'nattokinase') !== '');
$lead = product_lead_dose('UPW-CELLIFEIQ-60');
lc('CellifeIQ\'s headline dose is the blend, by the label\'s own name and total', $lead !== null && $lead['blend'] === true && $lead['name'] === 'Tri-Glutathione Antioxidant Blend' && $lead['amount'] === '465 mg', json_encode($lead));
$cf = product_lead_dose('UPW-CARDIOFLOW-60');
lc('a fully printed bottle\'s headline dose is an ingredient with its own amount', $cf !== null && $cf['blend'] === false);
$out = product_outcome('UPW-CELLIFEIQ-60');
lc('the CellifeIQ lead line names the blend and claims no glutathione amount', stripos($out['lead'], 'glutathione') !== false && stripos($out['lead'], '465 mg antioxidant blend') !== false && stripos($out['lead'], 'mg of glutathione') === false && stripos($out['lead'], 'amount the research used') === false);

/* the words on the site and in the seeded content */
$banned = ['mg of glutathione a day', 'No blends, no fillers', 'every dose printed', 'six newer formulas is listed', 'Ours says how much', 'three forms of glutathione', 'every one with an amount', 'our six newest formulas', 'Each ingredient at the amount the research used', 'Every amount printed. Every step'];
$files = array_merge(glob($root.'/m/*.php') ?: [], glob($root.'/m/inc/*.php') ?: [], glob($root.'/database/seed/*.php') ?: [], glob($root.'/database/seed/learn/*.php') ?: []);
$hits = [];
foreach ($files as $file) {
    if (basename($file) === 'facts.php') continue;   /* its comment quotes the old claim to explain the fix */
    $src = (string)file_get_contents($file);
    foreach ($banned as $b) if (stripos($src, $b) !== false) $hits[] = basename($file).': '.$b;
}
lc('no page or seeded text makes a whole-line claim the labels do not support', !$hits, implode(' | ', $hits));
$general = 0;
foreach ([$root.'/m/index.php', $root.'/m/story.php', $root.'/m/press.php', $root.'/m/standard.php', $root.'/m/inc/mailer.php', $root.'/m/inc/quiz_engine.php'] as $file) $general += substr_count(strtolower((string)file_get_contents($file)), 'every amount printed');
lc('"every amount printed" is no longer said of the whole line on the home, story, press, Science pages, welcome email or quiz', $general === 0, (string)$general);

/* the home page */
$home = (string)file_get_contents($root.'/m/index.php');
lc('the dose showcase lists only bottles without a blend line', str_contains($home, "if (!\$x['facts'] || facts_has_blend(\$x['facts'])) continue;"));
lc('one hero: the flagship', str_contains($home, '$heroSlides = array_slice($heroSlides, 0, 1);'));
lc('one product section on the home page: the detailed cards moved to the shop, the ingredient cards to the Science page',
    !str_contains($home, 'sd-feats-sec') && !str_contains($home, 'id="buzz-h"')
    && str_contains((string)file_get_contents($root.'/m/shop.php'), 'line_feature_section_html(') && str_contains((string)file_get_contents($root.'/m/standard.php'), 'id="buzz-h"'));
lc('each card in the strip shows its supply in days', str_contains($home, "-day supply"));

/* the Science page (2026-10-25, laid out the way LiveMax lays out its science page, with the confidence of Seed, UMZU and
   IM8): one story, the owner's own evidence drawn as results, the study footnote and the FDA statement at the foot */
$ev = evidence_for('UPW-CARDIOFLOW-60');
$complete = $ev !== null && count($ev['studies']) === 6;
foreach (($ev['studies'] ?? []) as $st) foreach (['ingredient', 'stat', 'stat_label', 'h', 'design', 'dose', 'finding', 'ours', 'cite', 'doi'] as $k) if (trim((string)($st[$k] ?? '')) === '') $complete = false;
lc('CardioFlow\'s six study highlights each carry a headline number and result, the design, the amount, the finding, our amount and a reference with a DOI', $complete);
$cfLabel = implode(' ', array_map(static fn($r) => ($r['n'] ?? '').' '.($r['a'] ?? ''), supplement_facts('UPW-CARDIOFLOW-60')['rows']));
$oursText = implode(' ', array_column($ev['studies'] ?? [], 'ours'));
$match = true;
foreach (['200 mg', '100 mg', '2,000 FU', '300 mg', '250 mg'] as $amt) if (strpos($cfLabel, $amt) === false || strpos($oursText, $amt) === false) $match = false;
lc('the CardioFlow amounts quoted beside the studies are the ones on its printed label', $match);
lc('the study footnote and the medication caution stay, small, at the foot of the page', str_contains((string)$ev['footnote'], 'evaluated CardioFlow\'s ingredients') && str_contains((string)$ev['caution'], 'ask your doctor'));
$sci = (string)file_get_contents($root.'/m/standard.php');
lc('the Science page tells one story: the headline, the approach, the flagship, the proof badges, the research drawn as results, the questions and the FDA statement at the foot', str_contains($sci, 'Clinically studied. Clearly labeled.') && str_contains($sci, 'id="cellifeiq"') && str_contains($sci, 'class="sci-badges"') && str_contains($sci, "evidence_for('UPW-CARDIOFLOW-60')") && str_contains($sci, 'class="sci-chart"') && str_contains($sci, 'class="std-sec sci-faq"') && str_contains($sci, 'These statements have not been evaluated by the Food and Drug Administration'));
lc('the Science page stays on the science: no per-capsule dose grid, no factory steps (they are on the Story page), no repeated checklist (it is on the Quality page)', !str_contains($sci, 'sci-bottles') && !str_contains($sci, 'std-steps') && !str_contains($sci, 'std-check') && str_contains((string)file_get_contents($root.'/m/story.php'), 'id="made"'));
$chartsOk = 0;
foreach (($ev['studies'] ?? []) as $st) {
    $c = $st['chart'] ?? null; if (!$c) continue;
    $okc = trim((string)($c['big'] ?? '')) !== '' && trim((string)($c['caption'] ?? '')) !== '' && trim((string)($c['note'] ?? '')) !== '' && count((array)($c['bars'] ?? [])) >= 2;
    foreach ((array)($c['bars'] ?? []) as $bar) if (!is_array($bar) || count($bar) !== 3 || !is_numeric($bar[1]) || (float)$bar[1] <= 0) $okc = false;
    if ($okc) $chartsOk++;
}
lc('three CardioFlow results are drawn to scale, each with its bars, what they measure and the study note for the footnote', $chartsOk === 3, (string)$chartsOk);
lc('the dark bands set their own heading colour (the site turns every h1/h2 brand brown with :not(#_))', str_contains($sci, '.sci-dark h1:not(#_),.sci-dark h2:not(#_){color:#fff}') && !str_contains($sci, 'band-dark'));
$evSrc = (string)file_get_contents($root.'/database/seed/evidence.php');
lc('the evidence file holds no mortality claim and only studies from the owner\'s deck', stripos($evSrc, 'mortality') === false && substr_count($evSrc, "'doi' =>") === 6);

/* the owner, 2026-10-25: "across this app it seems like you keep discounting us and discrediting us". No page, article or
   seeded post undercuts the brand; the FDA statement and safety notes stay. */
$weak = ['not been tested as', 'none is claimed', 'we do not claim', 'fall short', 'none of this is medicine', 'unproven', 'not settled', 'industry-funded', 'trials are small', 'trials were small', 'still young', 'we would rather', 'not pretend', 'a few did not', 'promising but', 'recent and smaller', 'uneven quality', 'genuinely mixed', 'evidence gets mixed', 'not a test of the bottle', 'does not promise the same result'];
$weakHits = [];
foreach (array_merge(glob($root.'/m/*.php') ?: [], glob($root.'/m/inc/*.php') ?: [], glob($root.'/database/seed/*.php') ?: [], glob($root.'/database/seed/learn/*.php') ?: []) as $file) {
    $src = strtolower((string)file_get_contents($file));
    foreach ($weak as $w) if (str_contains($src, $w)) $weakHits[] = basename($file).': '.$w;
}
lc('nothing on the site undercuts the brand ("not tested", "fall short", "unproven", "trials were small", ...)', !$weakHits, implode(' | ', $weakHits));
$home = (string)file_get_contents($root.'/m/index.php');
lc('the home page shows the repeat-purchase percentage, not a raw customer count', str_contains($home, "% of customers order again") && str_contains((string)file_get_contents($root.'/m/inc/trust.php'), "\$n['repeat_rate']"));

echo $fails === 0 ? "\nLABEL CLAIMS PASS\n" : "\n{$fails} LABEL CLAIMS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
