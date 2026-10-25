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

/* the Science page (2026-10-25): ingredient evidence, honestly framed, from the owner's own material */
$ev = evidence_for('UPW-CARDIOFLOW-60');
$complete = $ev !== null && count($ev['studies']) === 5;
foreach (($ev['studies'] ?? []) as $st) foreach (['ingredient', 'h', 'design', 'dose', 'finding', 'ours', 'cite', 'doi'] as $k) if (trim((string)($st[$k] ?? '')) === '') $complete = false;
lc('CardioFlow\'s five ingredient studies each carry the design, the amount, the finding, our amount and a reference with a DOI', $complete);
$cfLabel = implode(' ', array_map(static fn($r) => ($r['n'] ?? '').' '.($r['a'] ?? ''), supplement_facts('UPW-CARDIOFLOW-60')['rows']));
$oursText = implode(' ', array_column($ev['studies'] ?? [], 'ours'));
$match = true;
foreach (['200 mg', '100 mg', '2,000 FU', '300 mg', '250 mg'] as $amt) if (strpos($cfLabel, $amt) === false || strpos($oursText, $amt) === false) $match = false;
lc('the CardioFlow amounts quoted beside the studies are the ones on its printed label', $match);
lc('every study is framed as ingredient-level, not a test of the bottle, and the page draws the medical line', str_contains((string)$ev['note'], 'has not been tested as a finished formulation') && str_contains((string)$ev['boundary'], 'does not dissolve clots'));
$sci = (string)file_get_contents($root.'/m/standard.php');
lc('the Science page leads with the science and says the bottles themselves have not been tested', str_contains($sci, 'The science is in the ingredients.') && str_contains($sci, 'have not been tested as finished products') && str_contains($sci, "evidence_for('UPW-CARDIOFLOW-60')") && str_contains($sci, 'learn_research_excerpt('));
$evSrc = (string)file_get_contents($root.'/database/seed/evidence.php');
lc('the evidence file holds no mortality claim and only the references in the owner\'s material', stripos($evSrc, 'mortality') === false && substr_count($evSrc, "'doi' =>") === 7);

echo $fails === 0 ? "\nLABEL CLAIMS PASS\n" : "\n{$fails} LABEL CLAIMS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
