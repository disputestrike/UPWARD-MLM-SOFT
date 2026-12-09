<?php
declare(strict_types=1);

/*
 * The site says only what the labels print (owner-approved accuracy fixes, 2026-10-21, from the Upward-vs-Seed review):
 *  - a blend's total is never presented as one ingredient's amount ("465 mg of glutathione": the 465 mg is a
 *    twenty-ingredient blend);
 *  - "every amount printed" / "no blends" claims about the whole line are gone: four bottles (CellifeIQ, MaxDetox,
 *    OnFire, Thrive) carry blends;
 *  - the home page's dose showcase lists every bottle, the flagship included (owner, 2026-12-04), each by its lead dose:
 *    an ingredient with its own printed amount, or a blend by its printed name and total (product_lead_dose());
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
/* the same claim in other word orders ("every amount is printed on the label", "prints every amount", "Every amount is on
   it") passed the count above while four labels carry blends (reviewers, 2026-11-12). The Story page's "every amount
   verified against the formula" is about the making, not about what the label prints, and stays. */
$anyOrder = [];
foreach (['m/index.php', 'm/story.php', 'm/press.php', 'm/standard.php', 'm/quality.php', 'm/quiz.php', 'm/llms.php', 'm/inc/mailer.php', 'm/inc/quiz_engine.php'] as $file) {
    $src = strtolower((string)file_get_contents($root.'/'.$file));
    $n = substr_count($src, 'every amount') - substr_count($src, 'every amount verified against the formula');
    if ($n !== 0) $anyOrder[] = $file.': '.$n;
}
lc('no page or email says of the whole line that every amount is printed, in any word order', !$anyOrder, implode(' | ', $anyOrder));

/* the home page */
$home = (string)file_get_contents($root.'/m/index.php');
lc('the dose showcase lists every bottle, the flagship included, by its lead dose in the label\'s own terms (never a blend total as one ingredient\'s amount)',
    str_contains($home, "\$lead = product_lead_dose(\$x['sku']);") && !str_contains($home, "facts_has_blend(\$x['facts'])) continue;"));
lc('one hero: the flagship', str_contains($home, '$heroSlides = array_slice($heroSlides, 0, 1);'));
lc('one product section on the home page: the detailed cards moved to the shop, the ingredient cards to the Science page',
    !str_contains($home, 'sd-feats-sec') && !str_contains($home, 'id="buzz-h"')
    && str_contains((string)file_get_contents($root.'/m/shop.php'), 'line_feature_section_html(') && str_contains((string)file_get_contents($root.'/m/standard.php'), 'id="buzz-h"'));
lc('each card in the strip shows its supply in days', str_contains($home, "-day supply"));

/* the Science page (rebuilt 2026-12-04 to Seed's level, owner: "our science is very weak, only talking about
   ingredients"): results first, the numbered approach, CellifeIQ's synergistic formula, the research over time, every
   bottle, what each study found (charts, then cards with the PubMed record), quality, the comparison and the questions */
$ev = evidence_for('UPW-CARDIOFLOW-60');
$complete = $ev !== null && count($ev['studies']) === 6;
foreach (($ev['studies'] ?? []) as $st) foreach (['ingredient', 'stat', 'stat_label', 'h', 'design', 'dose', 'finding', 'cite', 'doi', 'pmid'] as $k) if (trim((string)($st[$k] ?? '')) === '') $complete = false;
lc('CardioFlow\'s six study highlights each carry a headline number and result, the design, the amount, the finding and a reference with a DOI and a PMID', $complete);
$oursLeft = 0;
foreach (($ev['studies'] ?? []) as $st) if (isset($st['ours']) || isset($st['higher_dose'])) $oursLeft++;
$sci = (string)file_get_contents($root.'/m/standard.php');
lc('no dose bookkeeping: the deck keeps no "CardioFlow carries" line and no higher-dose exclusion, and the page sets no bottle amount beside a study amount', $oursLeft === 0 && !str_contains($sci, "higher_dose") && !str_contains($sci, 'The study used') && !str_contains($sci, 'The amount in the bottle, beside the amount in the study'));
lc('the "Individual results vary" footnote is gone and the medication caution stays (in the questions)', empty($ev['footnote']) && str_contains((string)$ev['caution'], 'ask your doctor') && stripos($sci, 'results vary') === false && str_contains($sci, 'Can I take these with my medication?'));
$sciCss = (string)@file_get_contents($root.'/m/inc/science.css');
lc('the Science page tells one story: results first, the approach, the flagship, the timeline, every bottle, the charts and study cards, the proof badges, the comparison and the questions', str_contains($sci, 'Science that starts inside the cell.') && str_contains($sci, 'class="sci-stats"') && str_contains($sci, 'class="sci-steps"') && str_contains($sci, 'id="cellifeiq"') && str_contains($sci, 'class="sci-tl"') && str_contains($sci, 'id="bottles"') && str_contains($sci, 'id="research"') && str_contains($sci, 'class="sci-badges"') && str_contains($sci, "evidence_for('UPW-CARDIOFLOW-60')") && str_contains($sci, 'class="sci-chart"') && str_contains($sci, 'class="sci-card"') && str_contains($sci, 'How Upward compares') && str_contains($sci, 'class="std-sec sci-faq"') && str_contains($sci, "ingredient_studies_all()"));
lc('the FDA statement is printed once per page, by the site footer, not again by the Science page', !str_contains($sci, 'These statements have not been evaluated by the Food and Drug Administration') && str_contains((string)file_get_contents($root.'/m/inc/footer.php'), 'These statements have not been evaluated by the Food and Drug Administration'));
lc('CellifeIQ on the Science page: a synergistic formula, its branded forms named, glutathione two ways (never "three forms"), its blends only by label name and total', str_contains($sci, 'One synergistic formula') && str_contains($sci, 'Opitac®') && str_contains($sci, 'Emothion®') && str_contains($sci, 'TetraSOD®') && str_contains($sci, 'Glutathione, two ways') && stripos($sci, 'three forms') === false && str_contains($sci, "\$cfBlends[] = 'the '.\$r['a'].' '.\$r['n']"));
lc('the Science page shows no street address and tells no place story', !preg_match('/irving|texas|las colinas|\bTX\b|75039/i', $sci) && !preg_match('/irving|texas|las colinas/i', $sciCss));
lc('the Science page prints each study\'s finding and never captions a study as one of a brand it did not name', str_contains($sci, "\$s['found']") && str_contains($sci, "'SOD-rich Tetraselmis chuii, from TetraSOD®\\'s maker'") && str_contains($sci, "'Glutathione, with Opitac®\\'s maker'"));
lc('weight wording goes only with the bottles whose label speaks to weight, always as part of a diet and exercise program', str_contains($sci, "\$weightSkus = ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60']") && str_contains($sci, "', as part of a diet and exercise program'"));
/* 2026-12-01: "Clinically studied." alone read as a claim about the bottles, and no bottle has its own trial. Studies run
   in patients stay in the evidence file and off the page (beside a Shop button they read as disease claims), two reports
   of one trial are one study, and 38 is the number of ingredient guides, not of ingredients. */
$evPatients = 0; $evTrials = [];
foreach (($ev['studies'] ?? []) as $st) { if (!empty($st['patients'])) $evPatients++; if (!empty($st['trial'])) $evTrials[(string)$st['trial']] = ($evTrials[(string)$st['trial']] ?? 0) + 1; }
lc('the headline says the ingredients are clinically studied, not the bottles', !str_contains($sci, '<b>Clinically studied. Clearly labeled.</b>'));
lc('the five CardioFlow deck reports run in patients are marked (both FAITH reports enrolled people with coronary calcium), and the Science page leaves them off', $evPatients === 5 && str_contains($sci, "!empty(\$dRow['patients'])") && !str_contains($sci, "count(\$cvEv['studies']) ?> CardioFlow studies"));
lc('the two reports of the FAITH trial are counted as one study', $evTrials === ['FAITH' => 2] && str_contains($sci, "\$dRow['trial'] ??"));
lc('the Science page counts guides as guides and does not say every ingredient has an article', !str_contains($sci, 'ingredients, chosen from the research') && !str_contains($sci, 'Every ingredient has its own article') && !str_contains($sci, 'full labels on this page'));
$storySrc = (string)file_get_contents($root.'/m/story.php');
lc('the Story page does not tell every customer to take a serving every day for thirty days (MaxDetox is a seven-day program)', !str_contains($storySrc, 'Take any product for up to') && !str_contains($storySrc, 'One serving, every day') && !str_contains($storySrc, 'One serving a day, and'));
lc('the Science page stays on the science: no per-capsule dose grid, no factory steps (they are on the Story page), no repeated checklist (it is on the Quality page)', !str_contains($sci, 'sci-bottles') && !str_contains($sci, 'std-steps') && !str_contains($sci, 'std-check') && str_contains((string)file_get_contents($root.'/m/story.php'), 'id="made"'));
$chartsOk = 0; $chartsOff = 0; $chartsOn = 0; $evPrinted = '';
foreach (($ev['studies'] ?? []) as $st) {
    if (empty($st['patients'])) $evPrinted .= json_encode([$st['stat'] ?? '', $st['stat_label'] ?? '', $st['h'] ?? '', $st['finding'] ?? '', $st['chart'] ?? null], JSON_UNESCAPED_UNICODE);
    $c = $st['chart'] ?? null; if (!$c) continue;
    if (!empty($st['patients'])) { $chartsOff++; continue; }
    $chartsOn++;
    $okc =trim((string)($c['big'] ?? '')) !== '' && trim((string)($c['say'] ?? '')) !== '' && trim((string)($c['caption'] ?? '')) !== '' && trim((string)($c['note'] ?? '')) !== '' && (count((array)($c['bars'] ?? [])) >= 2 || count((array)($c['also'] ?? [])) >= 1);
    foreach ((array)($c['bars'] ?? []) as $bar) if (!is_array($bar) || count($bar) !== 3 || !is_numeric($bar[1]) || (float)$bar[1] <= 0) $okc = false;
    if ($okc) $chartsOk++;
}
$evText = strtolower(json_encode($ev, JSON_UNESCAPED_UNICODE) ?: '');
lc('every chart the Science page draws is a CardioFlow result in healthy adults, drawn in full; the FAITH chart stays in the record and off the page with its trial, and no coronary-calcium chart', $chartsOn === $chartsOk && $chartsOff === 1 && str_contains($sci, "if (!empty(\$dRow['chart']) && empty(\$dRow['patients']))") && !str_contains($evText, '45% less') && !str_contains($evText, 'coronary calcium'), $chartsOk.' of '.$chartsOn);
/* cardioflow.md (approved 2026-12-08): the nattokinase study's two blood-marker percentages are "Internal only ... Never print
   these two numbers", and the first marker's name is on its words-to-avoid list. The record keeps them in a source comment;
   the Science page and every deck line it can print (headline, finding, chart) use the approved wording instead. */
lc('the nattokinase blood-marker figures stay internal: no Science page line and no printable deck line carries them or the marker\'s name', !preg_match('/d-dimer|44\.5|21\.2/i', $sci) && !preg_match('/d-dimer|44\.5|21\.2/i', $evPrinted), (string)(preg_match('/.{0,40}(?:d-dimer|44\.5|21\.2).{0,20}/i', $sci.$evPrinted, $ddm) ? $ddm[0] : ''));
lc('the dark bands set their own heading colour (the site turns every h1/h2 brand brown with :not(#_))', str_contains($sciCss, '.sci-dark h1:not(#_),.sci-dark h2:not(#_){color:#fff}') && str_contains($sci, "\$EXTRA_CSS = '/m/inc/science.css") && !str_contains($sci, 'band-dark'));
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

/* ---- the rendered highlight card (go-live audit 2026-11-12). The lookup above was already right, and this suite
   passed, while the card on the product page used a lookup of its own and printed "Glutathione (L- and S-acetyl)
   465 mg". So the card itself is checked: what a shopper reads, on all nine labels. */
$card = highlights_html('UPW-CELLIFEIQ-60', 4);
preg_match_all('~<span class="hl-amt">([^<]*)</span>~', $card, $ownSpans);
lc('no CellifeIQ highlight card gives an ingredient a blend total as its own amount (no "465 mg" beside glutathione)', $card !== '' && $ownSpans[1] === [], implode(',', $ownSpans[1]));
/* the outcome page (approved 2026-12-08): glutathione, NMN, AFA blue-green algae and NAC, two from each blend */
lc('the CellifeIQ cards name the blend each ingredient sits in, with the blend\'s printed total', substr_count($card, 'In the 465 mg Tri-Glutathione Antioxidant Blend') === 2 && substr_count($card, 'In the 455 mg NAD+ StemGen Blend') === 2);
lc('highlight_amount(): own line, inside a blend, a blend in its own right, not on the label',
    highlight_amount('UPW-CARDIOFLOW-60', 'nattokinase') === ['2,000 FU', '']
    && highlight_amount('UPW-CELLIFEIQ-60', 'glutathione') === ['', 'In the 465 mg Tri-Glutathione Antioxidant Blend']
    && highlight_amount('UPW-MAXDETOX-60', 'acidophilus') === ['', 'In the 100.2 mg Proprietary Blend']
    && highlight_amount('UPW-THRIVE-60', 'fruit-veg-blend') === ['210 mg', '']
    && highlight_amount('UPW-THRIVE-60', 'spirulina') === ['333 mg', '']
    && highlight_amount('UPW-CARDIOFLOW-60', 'glutathione') === ['', '']);
/* the rule, worked out here from the label rows alone and held against every rendered card */
$cardFaults = []; $cardsSeen = 0;
foreach (array_keys(facts_all()) as $sku) {
    $f = supplement_facts($sku);
    $cards = array_slice(explode('<div class="hl-card', highlights_html($sku, 6)), 1);
    foreach (product_highlights($sku, 6) as $i => $hl) {
        $html = (string)($cards[$i] ?? ''); $cardsSeen++;
        $own = preg_match('~<span class="hl-amt">([^<]*)</span>~', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '';
        $words = array_map('strtolower', (array)$hl['match']);
        $has = static function (string $text) use ($words): bool { foreach ($words as $w) if ($w !== '' && strpos(' '.strtolower($text).' ', $w) !== false) return true; return false; };
        $ownRow = null; $blendRow = null;
        foreach ($f['rows'] as $r) {
            if (!empty($r['hr'])) continue;
            if (empty($r['parts']) && $ownRow === null && $has((string)$r['n'])) $ownRow = $r;
            if (!empty($r['parts']) && $blendRow === null && $has((string)$r['parts'])) $blendRow = $r;
        }
        if ($ownRow !== null) { if ($own !== (string)$ownRow['a']) $cardFaults[] = $sku.' '.$hl['key'].': shows "'.$own.'", the label prints '.$ownRow['a']; continue; }
        if ($blendRow !== null) {
            if ($own !== '') $cardFaults[] = $sku.' '.$hl['key'].': shows "'.$own.'" but sits inside '.$blendRow['n'];
            if (!str_contains(html_entity_decode($html, ENT_QUOTES, 'UTF-8'), 'In the '.$blendRow['a'].' '.$blendRow['n'])) $cardFaults[] = $sku.' '.$hl['key'].': does not name its blend';
        }
    }
}
lc('on all nine labels a highlight card shows an ingredient\'s own printed amount, or the named blend it sits in, never a blend total as its own', $cardsSeen >= 40 && !$cardFaults, implode(' | ', $cardFaults));
$productSrc = (string)file_get_contents($root.'/m/product.php');
lc('the product page\'s comparison row says "every ingredient with its amount" only of a label without a blend',
    str_contains($productSrc, "<?php if (facts_has_blend(\$__facts)):") && str_contains($productSrc, '<tr><td>Every ingredient named</td><td class="y">Printed on the label, each blend with its total</td><td>Varies</td></tr>')
    && strpos($productSrc, '<tr><td>Every ingredient named</td>') < strpos($productSrc, 'Every ingredient with its amount'));
lc('the ingredient guide page gives an ingredient inside a blend no amount of its own either', str_contains((string)file_get_contents($root.'/m/ingredients.php'), "blend_lists(\$r, \$e['key'])"));

/* ---- a short program on a label (go-live audit 2026-11-12). MaxDetox's label says no more than 7 days, then 6 to 8
   weeks before repeating; the site sold it as a daily thirty-day routine on monthly Smartship. One field on the label
   record marks such a bottle and one helper answers for it, so no page names the product. */
require_once $root.'/m/inc/line_cards.php';
$program = product_program('UPW-MAXDETOX-60');
$mdx = supplement_facts('UPW-MAXDETOX-60'); $daily = supplement_facts('UPW-CARDIOFLOW-60');
lc('MaxDetox carries the short program its label prints', $program === ['max_days' => 7, 'wait' => '6 to 8 weeks', 'take' => '1 to 2 capsules at bedtime with 8 ounces of water'], json_encode($program));
lc('every part of the program field is in the label\'s own directions', str_contains($mdx['use'], 'Take for no more than 7 days continuously') && str_contains($mdx['use'], 'Do not repeat the cleansing program for at least 6 to 8 weeks') && str_contains($mdx['use'], '1 to 2 capsules taken at bedtime with 8 ounces of water'));
$programSkus = []; $unmarked = [];
foreach (facts_all() as $sku => $f) {
    if (product_program($sku)) $programSkus[] = $sku;
    elseif (preg_match('/no more than \d+ days|for up to \d+ days|do not repeat/i', (string)$f['use'])) $unmarked[] = $sku;
}
lc('it is the only short-program bottle, and no label that limits the days of use is left unmarked', $programSkus === ['UPW-MAXDETOX-60'] && !$unmarked, implode(',', $programSkus).' / '.implode(',', $unmarked));
lc('the helper answers the same for a label record, a SKU and a catalogue row, and null for a daily bottle',
    product_program($mdx) === $program && product_program(['sku' => 'UPW-MAXDETOX-60', 'product_name' => 'Anything']) === $program && product_program(['product_name' => 'MaxDetox']) === $program
    && product_program($daily) === null && product_program(['sku' => 'UPW-CARDIOFLOW-60']) === null && product_program(null) === null && product_program('') === null && product_program(['product_name' => 'Not in the line']) === null);
lc('a short-program bottle has no per-day price; a daily bottle keeps its own', price_per_day(35.78, $mdx) === '' && price_per_day(30.0, $daily) === '$1.00 a day');
lc('a short-program bottle is not a supply of days; a daily bottle keeps its own', line_supply_days($mdx) === 'program of up to 7 days' && line_supply_days($daily) === '30-day supply');
lc('the label\'s schedule in one plain sentence', program_rule($program) === 'Take it for no more than 7 days in a row, then wait at least 6 to 8 weeks before repeating.');
$named = [];
foreach (['m/product.php', 'm/shop.php', 'm/index.php', 'm/add.php', 'm/cart.php', 'm/subscription.php', 'm/inc/line_cards.php', 'm/inc/smartship.php', 'm/inc/orders.php', 'm/inc/quiz_engine.php', 'm/inc/drawer.php'] as $file) if (stripos((string)file_get_contents($root.'/'.$file), 'maxdetox') !== false) $named[] = $file;
lc('no page, card or Smartship rule names the product: each asks product_program() or smartship_eligible()', !$named, implode(',', $named));
$ss = (string)file_get_contents($root.'/m/inc/smartship.php'); $addSrc = (string)file_get_contents($root.'/m/add.php');
lc('Smartship is offered on the product page only for a bottle that may be on it, and the daily steps only for a daily bottle',
    str_contains($productSrc, '$__sub = smartship_offered($shopCountry) && !$isPack && smartship_eligible($p);') && str_contains($productSrc, '$program = $isPack ? null : product_program($p);')
    && str_contains($productSrc, '<?php if ($program): /* the label\'s own schedule') && str_contains($productSrc, 'if (!$isPack && !$program && !$memberPricing && $stk > 0'));
lc('the server refuses it too: the add, the bag, an order\'s Smartship lines, a Smartship made or changed on the account, and every renewal',
    str_contains($addSrc, "(\$_GET['sub'] ?? '') === '1' && !smartship_eligible(\$row)") && str_contains($addSrc, 'http_response_code(409);')
    && str_contains((string)file_get_contents($root.'/m/inc/orders.php'), '$subs=subscriptions_enabled() ? smartship_bag_lines() : [];')
    && substr_count($ss, '!smartship_eligible($lineProduct)') === 3 && str_contains($ss, 'product_is_pack($product) || !smartship_eligible($product)) continue;')
    && str_contains((string)file_get_contents($root.'/m/subscription.php'), '!product_is_pack($p) && smartship_eligible($p)'));
lc('the home and shop cards drop the per-day price, the days of supply and the Smartship line for a short program',
    str_contains($home, "\$__prog = product_program(\$x['facts']);") && str_contains($home, "(\$x['perDay'] > 0 && !\$__prog)") && str_contains($home, '$__sub && !$__prog &&')
    && str_contains((string)file_get_contents($root.'/m/inc/line_cards.php'), '!product_program($f) &&'));

/* ---- second pass (reviewers, 2026-11-12): the surfaces the first pass left */
$quizEngine = (string)file_get_contents($root.'/m/inc/quiz_engine.php'); $quizPage = (string)file_get_contents($root.'/m/quiz.php');
lc('the quiz lists a blend label\'s ingredients in their named blends, and a blend call-out with its own total',
    product_doses('UPW-CELLIFEIQ-60', 3) === [['Glutathione (Opitac® + Emothion®)', 'in the 465 mg Tri-Glutathione Antioxidant Blend'], ['NMN', 'in the 455 mg NAD+ StemGen Blend'], ['AFA blue-green algae', 'in the 455 mg NAD+ StemGen Blend']]
    && product_doses('UPW-THRIVE-60', 3) === [['Vitamin B12 (methylcobalamin)', '67 mcg'], ['Vitamin D3', '6.7 mcg'], ['42-fruit & vegetable blend', '210 mg']]
    && product_doses('UPW-CARDIOFLOW-60', 1) === [['Nattokinase', '2,000 FU']] && product_doses('UPW-NOT-A-LABEL', 3) === []);
$doseFaults = [];
foreach (array_keys(facts_all()) as $sku) foreach (product_doses($sku, 6) as [$doseName, $doseText]) {
    [$own, $in] = highlight_amount($sku, array_values(array_filter(product_highlights($sku, 6), static fn($h) => $h['name'] === $doseName))[0]['key']);
    if ($doseText === '' || $doseText === 'in the blend' || $doseText !== ($own !== '' ? $own : lcfirst($in))) $doseFaults[] = $sku.' '.$doseName.': '.$doseText;
}
lc('on all nine labels a quiz dose is the ingredient\'s own printed amount or its named blend, never a bare "in the blend"', !$doseFaults, implode(' | ', $doseFaults));
lc('the quiz result and its card both read their doses from that one list', str_contains($quizEngine, "\$out['doses'] = product_doses(\$sku, 3);") && str_contains($quizPage, '$doses = $f ? product_doses($sku, 3) : [];')
    && !str_contains($quizEngine, "'in the blend'") && !str_contains($quizPage, "'in the blend'") && !str_contains($quizPage, 'ingredient_amount_in('));
lc('the quiz answers "not sure it works" with the science and the label\'s own doses, and never says each ingredient has its own amount (four labels carry blends)',
    str_contains($quizEngine, "\$science = 'Clinically studied ingredients, every one named on the label.'") && !str_contains($quizEngine, 'each ingredient is listed with its own amount'));
lc('the quiz result of a short-program bottle carries the label\'s schedule in its reason, its echo, its title and its button',
    str_contains($quizEngine, "\$program = \$out['program'] = product_program(\$out['facts']);") && str_contains($quizEngine, "(\$program ? program_rule(\$program) : 'One job, every ingredient named.')")
    && str_contains($quizEngine, "\$clause = \$program ? '' : quiz_detail_clause(") && str_contains($quizEngine, "\$apart = \$program || product_program(\$out['pair']);")
    && str_contains($quizPage, "if (!empty(\$rec['program'])) \$echo = ") && str_contains($quizPage, "(d.program ? ' match' : ' routine')") && str_contains($quizPage, "(d.program ? 'Add to bag' : 'Add my routine to bag')"));
$mailer = (string)file_get_contents($root.'/m/inc/mailer.php');
$journeysSrc = (string)file_get_contents($root.'/m/inc/journeys.php');
/* the reorder reminders are an email series since feat/emails G3 (journey_scan_replenishment() in m/inc/journeys.php):
   each order line carries product_program(), the scan skips a short-program line, and replenishment_item() is unchanged */
lc('the reorder reminder asks which line to name, and is not sent when an order holds only short-program bottles',
    str_contains($mailer, 'function replenishment_item(mysqli $l, int $orderId): ?string') && str_contains($mailer, 'if (!product_program($line)) return (string)$line[\'line_name\'];')
    && str_contains($journeysSrc, "'program' => function_exists('product_program') ? product_program(\$line) : null")
    && preg_match('/function journey_scan_replenishment\(.*?as \$line\) \{\s*if \(\$line\[\'program\'\]\) continue;/s', $journeysSrc) === 1
    && preg_match('/function journey_reorder_line\(.*?!\$line\[\'program\'\]\) return \$line;\s*return null;/s', $journeysSrc) === 1
    && str_contains($mailer, 'if (!$row || product_program($row)) return false;'));
$llmsSrc = (string)file_get_contents($root.'/m/llms.php');
lc('llms.txt gives a short-program bottle the label\'s limit in place of a count of servings', str_contains($llmsSrc, '$g = product_program($f);') && str_contains($llmsSrc, "(\$g ? '. '.program_rule(\$g) : ', '.(int)\$f['servings'].' servings.')"));
lc('a short-program bottle has no supply ladder, and the strips under it do not build a routine around it',
    str_contains($productSrc, '<?php if ($program): /* nothing is taken with a short program, or built into a routine around it */ ?><p class="sub">The Upward line</p><h2 class="h2">Other bottles in the line</h2><?php else: ?><p class="sub">Build a routine</p>')
    && !str_contains($productSrc, 'render_cross_sell('));   /* the second "complete your routine" row is gone from every product page */
lc('a product page prints no filler line about a label review still to come', stripos($productSrc, 'label and claims review') === false && stripos($productSrc, 'will be published after') === false);
$named2 = [];
foreach (['m/quiz.php', 'm/llms.php', 'm/inc/mailer.php', 'm/inc/facts.php'] as $file) if (stripos((string)file_get_contents($root.'/'.$file), 'maxdetox') !== false) $named2[] = $file;
lc('none of these names the product either', !$named2, implode(',', $named2));

echo $fails === 0 ? "\nLABEL CLAIMS PASS\n" : "\n{$fails} LABEL CLAIMS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
