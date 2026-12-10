<?php
/* The Science page, built the way Seed builds its science page and IM8 its clinical page (owner, 2026-12-04: Seed is the
   model, made better). One story, top to bottom:
     1. a results-first hero: the big study numbers, each linked to its study;
     2. five numbered steps from the research to the bottle;
     3. CellifeIQ, the synergistic formula, part by part;
     4. the research over time, from the first hours to six months;
     5. every bottle with the studied forms inside it and its headline study;
     6. what the studies found: two result charts, then every study as a card, grouped by bottle, with what it found and
        its PubMed record;
     7. formulation and quality; 8. how Upward compares; 9. the ingredients people ask about; 10. who formulates;
     11. every label; 12. questions; 13. the shop button and the trademark line.
   Studies are read at runtime from database/seed/ingredient_studies.php (through ingredient_studies_all()) and the
   CardioFlow deck (database/seed/evidence.php). A fixed headline figure on this page (the hero, the timeline, the bottle
   cards) is the PubMed-verified figure from the 2026-12-04 science review. The styles are in m/inc/science.css. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/trust.php';
require_once __DIR__.'/inc/facts.php';
require_once __DIR__.'/inc/learn.php';
require_once __DIR__.'/inc/relay_figure.php';
@include_once __DIR__.'/inc/ingredient_icons.php';
$ACTIVE = 'standard';
$PTITLE = 'The science';
$PDESC = 'The science behind Upward: clinically studied ingredients in branded, standardized forms, CellifeIQ\'s synergistic formula, and the published human research with what each study found.';
$EXTRA_CSS = '/m/inc/science.css?v='.(int)@filemtime(__DIR__.'/inc/science.css');
$nums = brand_numbers();
$guarantee = money_back_days();
$reports = lab_reports_published();
$advisors = content_page('advisors');
$buzz = function_exists('buzz_ingredients') ? buzz_ingredients() : [];
$cvEv = evidence_for('UPW-CARDIOFLOW-60');
$heroPhoto = people_photo('ingredients-hero');
$facts = facts_all();
$cfSku = 'UPW-CELLIFEIQ-60';

/* a bottle's product page, by its name in the label file ('' when it is not on sale) */
$shopUrl = static function (string $name): string {
    static $seen = [];
    $name = (string)preg_replace('/[^A-Za-z0-9 ]/', '', $name);
    if (isset($seen[$name])) return $seen[$name];
    foreach (products(" where product_name='".$name."' and status<>'0' and price>0 ") as $p) return $seen[$name] = '/m/product.php?id='.(int)$p['product_id'];
    return $seen[$name] = '';
};
$slugOf = static fn(string $name): string => strtolower((string)preg_replace('/[^a-z0-9]/i', '', $name));
$words = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'];
$pubmed = static fn(int $pmid): string => 'https://pubmed.ncbi.nlm.nih.gov/'.$pmid.'/';
/* a journal whose name carries a condition is cited by its year alone (the PubMed link carries the rest) */
$journalShown = static fn(string $j): string => journal_shown($j);   /* m/inc/facts.php, shared with the product page */
/* an ingredient's name without its label detail: "Glutathione (L- and S-acetyl)" reads "Glutathione"; a marker in
   capitals stays ("Aged garlic extract (SAC)") */
$plainName = static fn(string $n): string => trim((string)preg_replace('/\s*\((?![A-Z0-9%]+\))[^)]*\)/', '', $n));

/* the bottles, flagship first */
$weightSkus = ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60'];   /* the two bottles whose label speaks to weight */
$order = array_values(array_filter(['UPW-CELLIFEIQ-60', 'UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-PRIMEMAX-60', 'UPW-UROBALANCE-60', 'UPW-THRIVE-60', 'UPW-ONFIRE-60', 'UPW-MAXDETOX-60'], static fn($s) => isset($facts[$s])));
foreach (array_keys($facts) as $s) if (!in_array($s, $order, true)) $order[] = (string)$s;
$bottle = [];
foreach ($order as $sku) {
    $name = (string)$facts[$sku]['name'];
    $outcome = trim((string)(product_outcome($sku)['outcome'] ?? ''));
    if ($outcome !== '' && stripos($outcome, 'weight') !== false && stripos($outcome, 'diet and exercise') === false) $outcome .= ', as part of a diet and exercise program';
    $bottle[$sku] = ['name' => $name, 'slug' => $slugOf($name), 'url' => $shopUrl($name), 'outcome' => $outcome, 'line' => (string)$facts[$sku]['line'],
        'art' => product_lineup_art(product_lineup_entry(['sku' => $sku]))];
}
/* which bottles carry each ingredient: its place among a bottle's highlights (0, 1, ...), 100 for its own printed line,
   200 when it is only listed inside a blend */
$carry = [];
foreach ($order as $sku) {
    foreach (array_values((array)($facts[$sku]['highlights'] ?? [])) as $i => $k) $carry[(string)$k][$sku] = $i;
    foreach (product_ingredient_guide($sku) as $gRow) {
        if (empty($gRow['entry'])) continue;
        $k = (string)$gRow['entry']['key'];
        if (!isset($carry[$k][$sku])) $carry[$k][$sku] = $gRow['amount'] !== '' ? 100 : 200;
    }
}
/* each label's printed text, to find the bottles that print a study's own form ("Curcumin Phospholipid", "Zinc Bisglycinate") */
$labelText = [];
foreach ($order as $sku) $labelText[$sku] = strtolower(implode(' ', array_map(static fn($r) => (string)($r['n'] ?? '').' '.(string)($r['parts'] ?? ''), (array)$facts[$sku]['rows'])));
/* the bottles a study is shown with: where the ingredient is a highlight or has its own line (a blend when that is the
   only place it is); a study of one form goes with the bottles that print that form; a study that measured weight or
   food intake goes only with the bottles whose label speaks to weight */
$bottlesFor = static function (string $ing, string $text, string $form = '') use ($carry, $order, $weightSkus, $labelText): array {
    $in = $carry[$ing] ?? [];
    if ($form !== '') {
        $byForm = [];
        foreach ($labelText as $sku => $t) if (str_contains($t, strtolower($form))) $byForm[$sku] = $in[$sku] ?? 200;
        if ($byForm) $in = $byForm;
    }
    $main = array_filter($in, static fn($r) => $r < 200);
    $in = $main ?: $in;
    if (preg_match('/weight|food intake|overweight|\bBMI\b|body fat|appetite|hunger/i', $text)) $in = array_intersect_key($in, array_flip($weightSkus));
    $byPage = array_intersect_key(array_flip($order), $in);
    uksort($in, static fn($a, $b) => [$in[$a], $byPage[$a]] <=> [$in[$b], $byPage[$b]]);
    return $in;   /* sku => rank, the bottle it leads first */
};
/* a few studies are named by what they truly are: the brand's form, or its maker, never "a study of" a brand it did not name */
$nameFix = [
    24791752 => 'Reduced glutathione, the form Opitac® supplies',
    25685110 => 'Glutathione, with Opitac®\'s maker',
    43047195 => 'Emothion® S-acetyl glutathione',   /* the trial names Emothion® itself */
    40298824 => 'SOD-rich Tetraselmis chuii, from TetraSOD®\'s maker',
    32635494 => 'Tetraselmis chuii marine microalgae',
];
/* a few studies stay with the bottle whose page they were added for, where the rule above would file them with another
   bottle that ranks the ingredient higher and so change that bottle's group (OnFire's outcome page, 2026-12-09: Thrive
   and MaxDetox keep their studies as they were) */
$homeFix = [
    26051494 => 'UPW-ONFIRE-60',   /* inositol in a carob drink: in OnFire's group since it was added; inositol is no longer an OnFire call-out */
    26888417 => 'UPW-ONFIRE-60',   /* spirulina and fatigue: OnFire's energy section (spirulina is in OnFire's blend, a Thrive call-out) */
    27166077 => 'UPW-ONFIRE-60',   /* psyllium and fullness: OnFire's cravings section (psyllium is in OnFire's blend, MaxDetox's lead) */
];
/* a multivitamin or whole-formula trial (a 'formula' study) belongs to no one ingredient: it goes with the bottle whose own
   page names it, as a study card ('science') or line by line ("(PMID n)"), so that page's "Every <Name> study, on the
   Science page" holds (Thrive's outcome page, 2026-12-10: its five multivitamin cards were on no group) */
$formulaHome = [];
foreach ($order as $sku) {
    $fPage = product_outcome($sku); $fText = [];
    array_walk_recursive($fPage, static function ($v) use (&$fText): void { if (is_string($v)) $fText[] = $v; });
    foreach (ingredient_studies_all() as $fKey => $fs) {
        if (!is_array($fs) || ($fs['ingredient'] ?? '') !== 'formula' || empty($fs['pmid']) || isset($formulaHome[$fKey])) continue;
        if (in_array((string)$fKey, $fText, true) || preg_match('/\b'.(int)$fs['pmid'].'\b/', implode("\n", $fText))) $formulaHome[$fKey] = [$sku => 100];
    }
}

/* ---- the studies on this page, one card per study ---- */
$cards = [];
$storyFirst = ['glutathione' => 0, 'superoxide-dismutase' => 1, 'nac' => 2, 'nmn' => 3];   /* CellifeIQ's relay leads its group */
$n = 0;
foreach (ingredient_studies_all() as $sKey => $s) {
    if (!study_shown($s)) continue;   /* never a null result, never a study run in patients (study_shown() in m/inc/facts.php) */
    if (!empty($s['context'])) continue;   /* a record a page's copy links for one fact, never a card: not human research of an ingredient */
    $pmid = (int)$s['pmid'];
    if (isset($cards[$pmid])) continue;
    $ing = (string)($s['ingredient'] ?? $sKey);
    $found = trim((string)($s['found'] ?? ''));
    $in = $bottlesFor($ing, $found.' '.(string)($s['measured'] ?? ''), !empty($s['name']) ? $plainName((string)$s['name']) : '');
    if (isset($homeFix[$pmid], $bottle[$homeFix[$pmid]], $carry[$ing][$homeFix[$pmid]])) $in = [$homeFix[$pmid] => (int)$carry[$ing][$homeFix[$pmid]]] + $in;   /* its home first; the others print as "Also in" */
    if ($ing === 'formula') $in = $formulaHome[$sKey] ?? [];   /* the bottle whose page names it (above) */
    if (!$in) continue;
    $guide = ingredients_all()[$ing] ?? [];
    $name = $nameFix[$pmid] ?? (!empty($s['name']) ? (string)$s['name'] : $plainName((string)($guide['name'] ?? $ing)));
    $journal = $journalShown((string)($s['journal'] ?? ''));
    $cards[$pmid] = ['pmid' => $pmid, 'ing' => $ing, 'name' => $plainName($name),
        'found' => $found, 'design' => (string)($s['design'] ?? ''), 'participants' => (string)($s['participants'] ?? ''), 'dose' => (string)($s['dose'] ?? ''),
        'duration' => (string)($s['duration'] ?? ''), 'measured' => (string)($s['measured'] ?? ''),
        'cites' => [[trim($journal.($journal !== '' ? ', ' : '').(int)($s['year'] ?? 0)), $pubmed($pmid), $pmid]],
        'in' => $in, 'home' => (string)array_key_first($in), 'primary' => !isset($s['ingredient']) || $sKey === $ing, 'n' => $n++];
}
/* the owner's CardioFlow deck: studies run in people being treated for a condition stay in the file, two reports of one
   trial are one card (the first report leads), and a study already in the study file is shown once */
$deckTrials = [];
foreach ((array)($cvEv['studies'] ?? []) as $dRow) {
    if (!empty($dRow['patients']) || empty($dRow['pmid']) || empty($dRow['key'])) continue;
    $deckTrials[(string)($dRow['trial'] ?? $dRow['pmid'])][] = $dRow;
}
foreach ($deckTrials as $dReports) {
    $dPmids = array_map(static fn($r) => (int)$r['pmid'], $dReports);
    if (array_intersect($dPmids, array_keys($cards))) continue;
    $dLead = $dReports[0];
    $in = $bottlesFor((string)$dLead['key'], '');
    if (!isset($in['UPW-CARDIOFLOW-60'])) continue;   /* the deck is CardioFlow's */
    $cites = [];
    foreach ($dReports as $dr) { $j = $journalShown((string)($dr['page']['journal'] ?? '')); $cites[] = [trim($j.($j !== '' ? ', ' : '').(int)($dr['page']['year'] ?? 0)), $pubmed((int)$dr['pmid']), (int)$dr['pmid']]; }
    $cards[(int)$dLead['pmid']] = ['pmid' => (int)$dLead['pmid'], 'ing' => (string)$dLead['key'], 'name' => str_replace(' + ', ' with ', (string)$dLead['ingredient']),
        'found' => implode(' ', array_map(static fn($r) => trim((string)$r['finding']), $dReports)), 'design' => (string)$dLead['design'],
        'participants' => (string)($dLead['page']['participants'] ?? ''), 'dose' => (string)$dLead['dose'], 'duration' => (string)($dLead['page']['duration'] ?? ''),
        'measured' => '', 'cites' => $cites, 'in' => $in, 'home' => 'UPW-CARDIOFLOW-60', 'primary' => true, 'n' => $n++];
}
/* grouped by bottle, in page order; in each group the lead study of each ingredient comes first. On a phone only the
   first study of each bottle shows and the other two leads join the rest behind "More ... studies" (the script at the
   end moves them): the full lists made the page 41 screens on a phone (mobile build, 2026-12-07). */
$groups = [];
foreach ($cards as $c) $groups[$c['home']][] = $c;
foreach ($groups as $gSku => &$g) {
    usort($g, static function ($a, $b) use ($gSku, $storyFirst) {
        $ra = $gSku === 'UPW-CELLIFEIQ-60' && isset($storyFirst[$a['ing']]) ? $storyFirst[$a['ing']] - 10 : (int)($a['in'][$gSku] ?? 300);
        $rb = $gSku === 'UPW-CELLIFEIQ-60' && isset($storyFirst[$b['ing']]) ? $storyFirst[$b['ing']] - 10 : (int)($b['in'][$gSku] ?? 300);
        return [$ra, $a['primary'] ? 0 : 1, $a['n']] <=> [$rb, $b['primary'] ? 0 : 1, $b['n']];
    });
    $lead = []; $more = []; $seenIng = [];
    foreach ($g as $c) { if (!isset($seenIng[$c['ing']]) && count($lead) < 3) { $lead[] = $c; $seenIng[$c['ing']] = true; } else $more[] = $c; }
    $g = ['lead' => $lead, 'more' => $more];
}
unset($g);
$groups = array_intersect_key(array_merge(array_flip($order), $groups), $groups);
$studyCount = count($cards);
$studyHref = static fn(int $pmid): string => isset($cards[$pmid]) ? '#study-'.$pmid : '#research';

/* the result charts: the CardioFlow deck's results in healthy adults */
$charts = [];
foreach ((array)($cvEv['studies'] ?? []) as $dRow) if (!empty($dRow['chart']) && empty($dRow['patients'])) $charts[] = $dRow;

/* 1. the hero: four results, each a PubMed-verified figure */
$heroStats = [
    ['Up to 35%', 'more glutathione in red cells, immune cells and plasma after six months of oral glutathione, 1,000 mg a day', $studyHref(24791752)],
    ['+31%', 'glutathione after eight days of NAC', $studyHref(20354834)],
    /* cardioflow.md (approved 2026-12-08): the study's two blood-marker percentages are internal only, never printed (the
       record keeps them in database/seed/evidence.php); the approved wording is "raised markers of the body's natural
       fibrinolytic activity 4 to 8 hours later. Every value stayed in the normal range." */
    ['4 to 8 hours', 'after one 2,000 FU dose of nattokinase, markers of the body\'s natural fibrinolytic activity rose, every value in the normal range', $studyHref(26109079)],
];
$trust = [];
if ($nums['orders'] >= 100) $trust[] = number_format((int)$nums['orders']).'+ orders';
if ($nums['customers'] >= 100 && $nums['repeat_rate'] >= 20) $trust[] = (int)$nums['repeat_rate'].'% of customers order again';
if ($guarantee > 0) $trust[] = (int)$guarantee.'-day money-back guarantee';

/* 3. CellifeIQ: the blends by their label names and totals, read from the label */
$cfBlends = [];
foreach ((array)($facts[$cfSku]['rows'] ?? []) as $r) if (empty($r['hr']) && !empty($r['parts'])) $cfBlends[] = 'the '.$r['a'].' '.$r['n'];
$cfParts = [
    ['TetraSOD®', 'Meets the first spark', 'superoxide-dismutase', 'Superoxide dismutase-rich Tetraselmis chuii, a marine microalga from Fitoplancton Marino in Spain. In a randomized, double-blind trial, 25 mg a day of the company\'s SOD-rich microalga for two weeks raised muscle expression of NRF2, glutathione peroxidase and glutathione reductase compared with placebo.', 40298824],
    ['Opitac® and Emothion®', 'Glutathione, two ways', 'glutathione', 'Opitac® is reduced L-glutathione, the active form cells use, made by fermentation. Emothion® is S-acetyl-L-glutathione: an acetyl group shields it through digestion and comes off inside the cell. In a six-month randomized trial, oral reduced glutathione raised glutathione in red cells, immune cells and plasma by up to 35%.', 24791752],
    ['NAC', 'Refills from within', 'nac', 'N-acetyl-L-cysteine supplies cysteine, the building block cells run short of when they make glutathione. In a randomized trial in healthy men, eight days of NAC raised glutathione 31% and lowered markers of oxidative damage by more than 30%.', 20354834],
    ['NMN', 'Recharges the cell', 'nmn', 'NMN is the direct precursor of NAD+, which every cell uses to turn food into energy. NAD+ is also the parent of NADPH, which keeps glutathione active. In a 60-day randomized trial in 80 healthy middle-aged adults, NMN raised blood NAD at every dose tested.', 36482258],
];

/* 4. the research over time: what the studies measured, from the first hours to six months */
$timeline = [
    ['4 to 8 hours', [['Nattokinase', 'One 2,000 FU dose raised markers of the body\'s natural fibrinolytic activity 4 to 8 hours later. Every value stayed in the normal range.', 26109079]]],
    ['8 days', [['NAC', '1,200 mg a day raised glutathione 31% and cut markers of oxidative damage by more than 30%.', 20354834]]],
    ['2 weeks', [
        ['SOD-rich microalga', 'Tetraselmis chuii from TetraSOD®\'s maker raised antioxidant gene expression in muscle compared with placebo, and peak oxygen uptake rose.', 40298824],
        ['Glutathione', 'At 1 g a day, glutathione lowered blood lactate and fatigue after an hour of cycling.', 25685110],
        ['Tongkat ali', 'Testosterone and free testosterone rose in healthy young men.', 33559971]]],
    ['30 days', [['NMN', 'Blood NAD rose at every dose, and distance in a six-minute walk test rose more than with placebo.', 36482258]]],
    ['60 days', [['Ashwagandha', 'At 240 mg a day, ashwagandha lowered morning cortisol, the body\'s main stress hormone, more than placebo.', 31517876]]],
    ['12 weeks', [['Maca', 'Gelatinized maca improved self-reported sexual desire from week eight.', 12472620]]],
    ['6 months', [['Glutathione', 'Daily oral glutathione raised glutathione in red cells, immune cells and plasma, by 30 to 35% at 1,000 mg a day.', 24791752]]],
];

/* 5. every bottle: the studied forms inside it (as its label prints them) and its headline study */
$lineup = [
    'UPW-CELLIFEIQ-60' => [['Opitac® reduced L-glutathione', 'Emothion® S-acetyl-L-glutathione', 'TetraSOD® superoxide dismutase', 'NAC', 'NMN', 'Sulforaphane'], 'Oral reduced glutathione raised glutathione in red cells, immune cells and plasma over six months.', 'European Journal of Nutrition, 2015', 24791752],
    'UPW-CARDIOFLOW-60' => [['Nattokinase 2,000 FU', 'SAC-standardized aged garlic extract', 'High-allicin-yield garlic', 'Citrus bergamot polyphenolic fraction', 'CoQ10'], 'One 2,000 FU dose of nattokinase raised markers of the body\'s natural fibrinolytic activity 4 to 8 hours later.', 'Scientific Reports, 2015', 26109079],
    'UPW-PRESSBALANCE-60' => [['Aged garlic extract, 1% SAC', 'Hibiscus', 'Olive leaf', 'Nitrate-standardized beetroot', 'L-theanine', 'Microencapsulated CoQ10'], 'Six weeks of aged garlic extract helped healthy adults\' arteries keep their ability to widen under strain, versus placebo.', 'The Journal of Nutrition, 2006', 16484556],
    'UPW-GLUCOSEMAX-60' => [['Dihydroberberine', 'Gymnema, 25% gymnemic acids', 'Benfotiamine', 'Alpha lipoic acid', 'White mulberry, 1% DNJ', 'Chromium picolinate'], '100 mg of dihydroberberine put more berberine into the blood than 500 mg of plain berberine.', 'Nutrients, 2021', 35010998],
    'UPW-PRIMEMAX-60' => [['Tongkat ali, 1% eurycomanone', 'Ashwagandha', 'Gelatinized maca 20:1', 'Korean red ginseng, 12% ginsenosides', 'Pine bark, 95% OPC', 'Zinc bisglycinate'], 'Tongkat ali raised testosterone and free testosterone in healthy young men within two weeks.', 'Andrologia, 2021', 33559971],
    'UPW-UROBALANCE-60' => [['High-PAC cranberry', 'Cat\'s whiskers', 'Horsetail', 'Pumpkin seed', 'Nettle', 'Dandelion', 'Corn silk'], 'Horsetail extract shifted 24-hour fluid balance 322 mL toward urine over four days in healthy men.', 'Evidence-Based Complementary and Alternative Medicine, 2014', 24723963],
    'UPW-THRIVE-60' => [['Methylcobalamin B12', 'LactoSpore® probiotic with plant enzymes', 'Spirulina', '42-fruit & vegetable blend'], 'Against placebo, spirulina extended running time to fatigue and raised blood glutathione in trained men.', 'Medicine and Science in Sports and Exercise, 2010', 20010119],
    'UPW-ONFIRE-60' => [['Garcinia cambogia, 50% HCA', 'Chromium polynicotinate', 'Inositol', 'L-carnitine', 'MCT'], 'Taken with carbohydrate for 24 weeks, L-carnitine raised muscle carnitine by about a fifth, and work output rose.', 'The Journal of Physiology, 2011', 21224234],
    'UPW-MAXDETOX-60' => [['Cascara sagrada', 'Psyllium', 'Fennel', 'Ginger'], '', '', 0],
];
$lineup = array_intersect_key($lineup, $bottle);

/* 7. quality: the seals, read from the labels */
$sealBottles = []; $sealSet = [];
foreach ($order as $sku) { $seals = (array)($facts[$sku]['seals'] ?? []); if (in_array('HACCP certified', $seals, true)) { $sealBottles[] = $bottle[$sku]['name']; if (!$sealSet) $sealSet = $seals; } }
$listOf = static fn(array $xs): string => count($xs) > 1 ? implode(', ', array_slice($xs, 0, -1)).' and '.end($xs) : (string)($xs[0] ?? '');
/* "Third-party lab tested" stands only on a published report (owner, 2026-12-08): every line below that says it waits for one */
$labOk = lab_tested_claim_ok();
$badges = array_values(array_filter(['Clinically studied ingredients', $labOk ? 'Third-party lab tested' : '', 'cGMP · HACCP · ISO 22000:2018', 'FDA-registered facility', 'Non-GMO', 'Formulated in the USA']));
if ($nums['orders'] >= 100) $badges[] = number_format((int)$nums['orders']).'+ orders';
if ($guarantee > 0) $badges[] = (int)$guarantee.'-day money-back guarantee';

/* 8. how Upward compares */
$compare = [
    ['Branded ingredient forms', 'Opitac®, Emothion®, TetraSOD®, LactoSpore®', 'Rarely named'],
    ['Standardized extracts', 'SAC, 1% eurycomanone, 25% gymnemic acids, 12% ginsenosides and 1% DNJ, printed on the label', 'Often unstandardized'],
    ['Published human research', 'Named on this page, with what each study found, linked to PubMed', 'Rarely cited'],
    ['Facility certifications', 'GMP on every label, with HACCP and ISO 22000:2018 on six', 'Varies'],
    ['Full Supplement Facts before you buy', 'On every product page', 'Not always'],
];
if ($labOk) array_splice($compare, 4, 0, [['Third-party lab testing', 'Every formula', 'Varies']]);
if ($guarantee > 0) $compare[] = ['Money-back guarantee', (int)$guarantee.' days', 'Varies'];

/* 11. every label, as printed: the Supplement Facts panels, drawn from the label file */
$labels = [];
foreach ($order as $lSku) $labels[] = ['sku' => $lSku, 'name' => $bottle[$lSku]['name'], 'line' => $bottle[$lSku]['line'], 'url' => $bottle[$lSku]['url'], 'slug' => $bottle[$lSku]['slug']];
$cfUrl = $bottle[$cfSku]['url'] ?? '';
$cfArt = $bottle[$cfSku]['art'] ?? '';
require_once __DIR__.'/inc/header.php';
?>
<!-- 1. the headline: results first -->
<section class="sci-dark sci-hero<?= $heroPhoto !== '' ? ' has-photo' : '' ?>"<?= $heroPhoto !== '' ? ' style="--sci-photo:url(\''.esc($heroPhoto).'\')"' : '' ?>><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Science</div>
  <p class="eyebrow">The science of living upward</p>
  <h1>Science that starts inside the cell.</h1>
  <p class="sci-lead">Clinically studied ingredients, in named and standardized forms, combined for one job per bottle. The research behind them is on this page, with what each study found and a link to the published record.<sup>&dagger;</sup></p>
  <ul class="sci-stats" aria-label="What the studies found">
    <?php foreach ($heroStats as [$hsBig, $hsSay, $hsHref]): ?><li><a href="<?= esc($hsHref) ?>"><b><?= esc($hsBig) ?></b><span><?= esc($hsSay) ?><sup>&dagger;</sup></span></a></li><?php endforeach; ?>
    <?php if ($studyCount > 0): ?><li><a href="#research"><b><?= (int)$studyCount ?></b><span>published human studies, each linked to PubMed</span></a></li><?php endif; ?>
  </ul>
  <div class="mk-acts"><a class="btn btn-light" href="#research">See what the studies found</a><a class="sci-hero-link" href="#cellifeiq">Inside CellifeIQ <span aria-hidden="true">&rarr;</span></a></div>
  <?php if ($trust): ?><p class="sci-trust"><?= esc(implode(' · ', $trust)) ?></p><?php endif; ?>
</div></section>

<!-- 2. the approach, in five numbered steps -->
<section class="sci-approach" id="approach" aria-labelledby="sci-approach-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">Our scientific approach</p><h2 id="sci-approach-h">Five steps from the research to the bottle.</h2></div>
  <ol class="sci-steps">
    <li><span class="sci-step-n">01</span><h3>Start with the cell.</h3><p>Each formula begins with one job and the biology behind it: the enzymes and molecules your body relies on for energy, circulation, steady blood sugar and antioxidant defense.<sup>&dagger;</sup></p></li>
    <li><span class="sci-step-n">02</span><h3>Choose the studied form.</h3><p>Form decides what the body can absorb and use, so we name it. Opitac® supplies reduced glutathione, Emothion® supplies S-acetyl-L-glutathione and TetraSOD® supplies superoxide dismutase. Dihydroberberine is the form of berberine the body takes up far better.</p></li>
    <li><span class="sci-step-n">03</span><h3>Build for synergy.</h3><p>Ingredients that work the same pathway from different sides go in together, so each supplies what the next one needs. In CellifeIQ, the SOD enzyme, glutathione delivered two ways and NAC cover each step of the cell's antioxidant relay.<sup>&dagger;</sup></p></li>
    <li><span class="sci-step-n">04</span><h3>Standardize what matters.</h3><p>We standardize key extracts to the compound the research measures: aged garlic to S-allyl-L-cysteine, tongkat ali to 1% eurycomanone, gymnema to 25% gymnemic acids, Korean red ginseng to 12% ginsenosides and white mulberry to 1% DNJ.</p></li>
    <li><span class="sci-step-n">05</span><h3>Make it right. Show the research.</h3><p>Every formula is <?= $labOk ? 'third-party lab tested and ' : '' ?>made to GMP standards. The studies behind our ingredients are on this page, each linked to PubMed.</p></li>
  </ol>
</div></section>

<?php /* 3. the flagship: CellifeIQ, one synergistic formula */ ?>
<?php if (isset($bottle[$cfSku])): ?>
<section class="sci-flag" id="cellifeiq" aria-labelledby="sci-cf-h"><div class="wrap">
  <div class="sci-flag-in">
    <?php if ($cfArt !== ''): ?><figure class="sci-flag-pic"><img src="<?= esc($cfArt) ?>" alt="CellifeIQ bottle" width="800" height="800" loading="lazy"></figure><?php endif; ?>
    <div class="sci-flag-copy">
      <p class="eyebrow">The flagship &middot; CellifeIQ</p>
      <h2 id="sci-cf-h">One synergistic formula for the cell's own defense and energy.</h2>
      <p>Every cell runs an antioxidant relay. Superoxide, the first spark of oxidative stress, is turned into hydrogen peroxide by the enzyme superoxide dismutase. Glutathione then works with the enzyme glutathione peroxidase to turn that peroxide into water. The cell keeps its glutathione active with NADPH, a molecule built from NAD+.</p>
      <p>CellifeIQ supplies every leg of that relay in one daily formula. TetraSOD® brings the SOD enzyme. Opitac® and Emothion® deliver glutathione two ways. NAC gives cells the building block to make their own. NMN refuels NAD+. Sulforaphane from broccoli sprout turns on Nrf2, the body's switch for its own antioxidant enzymes.<sup>&dagger;</sup></p>
    </div>
  </div>
  <?= relay_figure_html($studyHref) ?>
  <ol class="sci-parts">
    <?php foreach ($cfParts as $pi => [$pBrand, $pTitle, $pKey, $pText, $pPmid]): $pLearn = learn_for_ingredient($pKey); ?>
    <li class="sci-part">
      <span class="sci-part-n"><?= sprintf('%02d', $pi + 1) ?></span>
      <p class="sci-part-brand"><?= esc($pBrand) ?></p>
      <h3><?= esc($pTitle) ?></h3>
      <p><?= esc($pText) ?><sup>&dagger;</sup></p>
      <p class="sci-part-links"><a href="<?= esc($studyHref($pPmid) !== '#research' ? $studyHref($pPmid) : $pubmed($pPmid)) ?>">The study</a><?php if ($pLearn): ?> &middot; <a href="<?= esc(learn_url($pLearn['slug'])) ?>">The ingredient guide</a><?php endif; ?></p>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php if ($cfBlends): ?><p class="sci-flag-label">On the label: <?= esc($listOf($cfBlends)) ?>, with vitamins C, D3 and E, selenium and zinc.</p><?php endif; ?>
  <div class="mk-acts"><?php if ($cfUrl !== ''): ?><a class="btn" href="<?= esc($cfUrl) ?>">Shop CellifeIQ</a><?php endif; ?><a class="sd-link" href="/m/learn.php?topic=cellifeiq-story">The CellifeIQ story <span aria-hidden="true">&rarr;</span></a><?php if (!empty($groups[$cfSku])): ?><a class="sd-link" href="#studies-<?= esc($bottle[$cfSku]['slug']) ?>">Every CellifeIQ study <span aria-hidden="true">&rarr;</span></a><?php endif; ?></div>
</div></section>
<?php endif; ?>

<!-- 4. the research, over time -->
<section class="sci-time" aria-labelledby="sci-time-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">The research, over time</p><h2 id="sci-time-h">What the studies measured, from the first hours to six months.</h2></div>
  <ol class="sci-tl">
    <?php foreach ($timeline as [$tWhen, $tItems]): ?>
    <li class="sci-tl-step">
      <p class="sci-tl-when"><?= esc($tWhen) ?></p>
      <?php foreach ($tItems as [$tIng, $tText, $tPmid]): ?>
      <p class="sci-tl-item"><b><?= esc($tIng) ?></b> <?= esc($tText) ?><sup>&dagger;</sup> <a href="<?= esc($studyHref($tPmid) !== '#research' ? $studyHref($tPmid) : $pubmed($tPmid)) ?>" aria-label="The study: <?= esc($tIng) ?>, <?= esc($tWhen) ?>">The study</a></p>
      <?php endforeach; ?>
    </li>
    <?php endforeach; ?>
  </ol>
</div></section>

<!-- 5. clinically studied ingredients, bottle by bottle -->
<section class="sci-line" id="bottles" aria-labelledby="sci-line-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">Clinically studied ingredients, bottle by bottle</p><h2 id="sci-line-h"><?= esc(ucfirst($words[count($lineup)] ?? (string)count($lineup))) ?> formulas. The studied forms inside each.</h2></div>
  <div class="sci-line-grid">
    <?php foreach ($lineup as $lSku => [$lInside, $lFound, $lCite, $lPmid]): $b = $bottle[$lSku]; $gCount = isset($groups[$lSku]) ? count($groups[$lSku]['lead']) + count($groups[$lSku]['more']) : 0; ?>
    <article class="sci-bt">
      <div class="sci-bt-top">
        <?php if ($b['art'] !== ''): ?><?= function_exists('img_html') ? img_html($b['art'], ['kind' => 'tight', 'alt' => $b['name'].' bottle', 'sizes' => '64px', 'width' => 800, 'height' => 800]) : '<img src="'.esc($b['art']).'" alt="'.esc($b['name']).' bottle" width="800" height="800" loading="lazy">' ?><?php endif; ?>
        <div><h3><?php if ($b['url'] !== ''): ?><a href="<?= esc($b['url']) ?>"><?= esc($b['name']) ?></a><?php else: ?><?= esc($b['name']) ?><?php endif; ?></h3><?php if ($b['outcome'] !== ''): ?><p class="sci-bt-out"><?= esc($b['outcome']) ?>.<sup>&dagger;</sup></p><?php endif; ?></div>
      </div>
      <p class="sci-bt-k">Inside</p>
      <ul class="sci-bt-in"><?php foreach ($lInside as $li): ?><li><?= esc($li) ?></li><?php endforeach; ?></ul>
      <?php if ($lFound !== ''): ?>
      <p class="sci-bt-k">The research</p>
      <p class="sci-bt-found"><?= esc($lFound) ?><sup>&dagger;</sup> <span><?= esc($lCite) ?>.</span></p>
      <p class="sci-bt-more"><a href="<?= esc($studyHref($lPmid) !== '#research' ? $studyHref($lPmid) : $pubmed($lPmid)) ?>">The study</a><?php if ($gCount > 1): ?> &middot; <a href="#studies-<?= esc($b['slug']) ?>"><?= $gCount === 2 ? 'Both' : 'All '.(int)$gCount ?> <?= esc($b['name']) ?> studies</a><?php endif; ?></p>
      <?php else: ?>
      <p class="sci-bt-more"><a href="/m/ingredients.php">The ingredient guides <span aria-hidden="true">&rarr;</span></a></p>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</div></section>

<?php /* 6. what the studies found: the result charts, then every study as a card, grouped by bottle */ ?>
<?php if ($studyCount > 0): ?>
<section class="std-sec sci-ev" id="research" aria-labelledby="sci-research-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">In human research&dagger;</p><h2 id="sci-research-h">What the studies found.</h2><p class="sci-note">Randomized trials, crossover studies and meta-analyses, published in journals from the European Journal of Nutrition to Scientific Reports. Each card gives the finding, who took part, the amount and the length, with a link to the PubMed record.</p></div>
  <?php if ($charts): ?>
  <div class="sci-charts">
    <?php foreach ($charts as $st): $c = $st['chart']; ?>
    <article class="sci-chart" id="chart-<?= esc((string)$st['key']) ?>">
      <p class="sci-chart-ing"><?= esc(str_replace(' + ', ' with ', (string)$st['ingredient'])) ?></p>
      <p class="sci-chart-big"><?= esc((string)$c['big']) ?><sup>&dagger;</sup></p>
      <p class="sci-chart-say"><?= esc((string)$c['say']) ?></p>
      <?php if (!empty($c['bars'])): $max = max(array_map(static fn($b) => (float)$b[1], $c['bars'])) ?: 1; ?>
      <div class="sci-bars">
        <?php foreach ($c['bars'] as $i => $bar): ?>
        <div class="sci-bar<?= $i === 0 ? ' is-lead' : '' ?>"><span class="sci-bar-l"><?= esc((string)$bar[0]) ?></span><span class="sci-bar-t"><i style="width:<?= max(1.5, round(100 * (float)$bar[1] / $max, 1)) ?>%"></i></span><b><?= esc((string)$bar[2]) ?></b></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php foreach ((array)($c['also'] ?? []) as [$aBig, $aSay]): ?><p class="sci-chart-also"><b><?= esc((string)$aBig) ?></b><span><?= esc((string)$aSay) ?></span></p><?php endforeach; ?>
      <p class="sci-chart-cap"><?= esc((string)$c['caption']) ?></p>
      <p class="sci-chart-note"><?= esc((string)$c['note']) ?> <a href="<?= esc($pubmed((int)$st['pmid'])) ?>" target="_blank" rel="noopener nofollow">Read the study on PubMed</a></p>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php foreach ($groups as $gSku => $grp): $b = $bottle[$gSku]; $gAll = count($grp['lead']) + count($grp['more']); ?>
  <div class="sci-group" id="studies-<?= esc($b['slug']) ?>">
    <div class="sci-group-head">
      <h3<?= $b['slug'] !== 'cellifeiq' ? ' id="'.esc($b['slug']).'"' : '' ?>><?= esc($b['name']) ?></h3>
      <p><?= (int)$gAll ?> <?= $gAll === 1 ? 'study' : 'studies' ?><?php if ($b['url'] !== ''): ?> &middot; <a href="<?= esc($b['url']) ?>">Shop <?= esc($b['name']) ?></a><?php endif; ?></p>
    </div>
    <?php foreach (['lead', 'more'] as $part): if (!$grp[$part]) continue; ?>
    <?php if ($part === 'more'): ?><details class="sci-more"><summary>More <?= esc($b['name']) ?> studies (<span class="sci-more-n"><?= count($grp['more']) ?></span>)</summary><?php endif; ?>
    <div class="sci-cards">
      <?php foreach ($grp[$part] as $c): $also = array_values(array_diff(array_keys($c['in']), [$gSku])); ?>
      <article class="sci-card" id="study-<?= (int)$c['pmid'] ?>">
        <?php foreach (array_slice($c['cites'], 1) as $ct): ?><span class="sci-anchor" id="study-<?= (int)$ct[2] ?>"></span><?php endforeach; ?>
        <p class="sci-card-ing"><?= esc($c['name']) ?></p>
        <?php if ($c['found'] !== ''): ?><p class="sci-card-found"><?= esc($c['found']) ?><sup>&dagger;</sup></p><?php endif; ?>
        <dl class="sci-card-facts">
          <?php if ($c['design'] !== ''): ?><div><dt>Study</dt><dd><?= esc($c['design']) ?></dd></div><?php endif; ?>
          <?php if ($c['participants'] !== ''): ?><div><dt>Who took part</dt><dd><?= esc($c['participants']) ?></dd></div><?php endif; ?>
          <?php if ($c['dose'] !== ''): ?><div><dt>Amount</dt><dd><?= esc($c['dose']) ?></dd></div><?php endif; ?>
          <?php if ($c['duration'] !== ''): ?><div><dt>Length</dt><dd><?= esc($c['duration']) ?></dd></div><?php endif; ?>
          <?php if ($c['found'] === '' && $c['measured'] !== ''): ?><div><dt>Measured</dt><dd><?= esc($c['measured']) ?></dd></div><?php endif; ?>
        </dl>
        <p class="sci-card-ref"><?php foreach ($c['cites'] as $ci => [$ctLabel, $ctUrl]): ?><?= $ci > 0 ? '<br>' : '' ?><?= esc($ctLabel) ?> &middot; <a href="<?= esc($ctUrl) ?>" target="_blank" rel="noopener nofollow">PubMed</a><?php endforeach; ?></p>
        <?php if ($also): ?><p class="sci-card-in">Also in <?= esc($listOf(array_map(static fn($s) => $bottle[$s]['name'], $also))) ?></p><?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if ($part === 'more'): ?></details><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <div class="mk-acts sci-ev-acts"><a class="btn" href="/m/shop.php">Shop the line</a><a class="sd-link" href="/m/ingredients.php">The research on each ingredient <span aria-hidden="true">&rarr;</span></a></div>
</div></section>
<?php endif; ?>

<!-- 7. formulation and quality -->
<section class="sci-quality" aria-labelledby="sci-q-h"><div class="wrap sci-quality-in">
  <div>
    <p class="eyebrow">Formulation and quality</p>
    <h2 id="sci-q-h">Made to a standard you can read on the label.</h2>
  </div>
  <div>
    <p>Every Upward formula is <?= $labOk ? 'third-party lab tested, ' : '' ?>made to GMP standards, Non-GMO and formulated in the USA.<?php if ($sealBottles && $sealSet): ?> <?= esc($listOf($sealBottles)) ?> carry the full set of seals on the label: <?= esc($listOf($sealSet)) ?>.<?php endif; ?></p>
    <p>Branded ingredients, from the companies behind them: Opitac® from Mitsubishi Corporation Life Sciences, Emothion® from Gnosis by Lesaffre, TetraSOD® from Fitoplancton Marino and LactoSpore® from Sabinsa.</p>
    <?php if ($reports): ?><a class="sd-link" href="/m/quality.php">Independent batch reports <span aria-hidden="true">&rarr;</span></a><?php endif; ?>
  </div>
</div></section>
<section class="sci-badges" aria-label="Upward at a glance"><div class="wrap"><ul>
  <?php foreach (array_slice($badges, 0, 8) as $bd): ?>
  <li><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= esc($bd) ?></span></li>
  <?php endforeach; ?>
</ul></div></section>

<!-- 8. how Upward compares -->
<section class="sci-compare" aria-labelledby="sci-cmp-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">Side by side</p><h2 id="sci-cmp-h">How Upward compares</h2></div>
  <table class="sci-cmp">
    <thead><tr><th scope="col"><span class="sr-only">What to look for</span></th><th scope="col">Upward</th><th scope="col">A typical supplement</th></tr></thead>
    <tbody>
      <?php foreach ($compare as [$cmpK, $cmpUs, $cmpThem]): ?>
      <tr><th scope="row"><?= esc($cmpK) ?></th><td data-k="Upward"><?= esc($cmpUs) ?></td><td data-k="A typical supplement"><?= esc($cmpThem) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div></section>

  <!-- 9. the ingredients people are asking about: moved here from the home page (owner-approved 2026-10-21) -->
  <?php if ($buzz): ?>
  <section class="sd-band sd-light band-ask" aria-labelledby="buzz-h">
    <div class="wrap">
      <div class="sd-head2"><div><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about.</h2></div><div class="sd-head2-r"><p>Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, named on the panel, each with its own article on the research.</p><a class="sd-link" href="/m/ingredients.php">The full ingredient guide <span aria-hidden="true">&rarr;</span></a></div></div>
      <div class="ask-grid">
        <?php foreach (array_slice($buzz, 0, 6) as $bz): $la = learn_for_ingredient($bz['key']); ?>
        <a class="ask-card" href="<?= esc($la ? learn_url($la['slug']) : '/m/ingredients.php#ing-'.$bz['key']) ?>">
          <?= ingredient_card_picture_html($bz['key'], $bz['name'], 'ask-pic', true) /* a 64 px square on a phone (upward.css section 36) */ ?>
          <b><?= esc($bz['name']) ?></b>
          <p><?= esc($bz['why']) ?></p>
          <small>In <?= esc(implode(', ', array_map(static fn($x) => $x['name'], $bz['in']))) ?></small>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

<?php /* 10. the people behind the formulas, as a group (their story is on the Story page) */ ?>
<section class="sci-person" aria-labelledby="sci-person-h"><div class="wrap sci-person-in">
  <p class="eyebrow">Who formulates Upward</p>
  <h2 id="sci-person-h">Formulated by our founders and scientists.</h2>
  <p>Every Upward formula is developed by our founders, scientists and product team. We start from the published research, choose the form it studied, and build each bottle for one job.</p>
  <a class="sd-link" href="/m/story.php#founders">The people behind Upward <span aria-hidden="true">&rarr;</span></a>
</div></section>

<?php if ($advisors): ?>
<section class="std-sec sci-advisors"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">Who checks our work</p><h2><?= esc($advisors['title']) ?></h2></div>
  <div class="legal-body" style="max-width:760px"><?= $advisors['body_html'] /* sanitised on save */ ?></div>
</div></section>
<?= content_body_css() ?>
<?php endif; ?>

<?php /* 11. every label, one click away: the Supplement Facts panels as printed */ ?>
<?php if ($labels): ?>
<section class="sci-labels" id="labels" aria-labelledby="sci-labels-h"><div class="wrap">
  <div class="sci-head"><p class="eyebrow">Every label</p><h2 id="sci-labels-h">Every label, one click away.</h2><p class="sci-note">All <?= count($labels) ?> Supplement Facts panels, as printed.</p></div>
  <details class="sci-label-all">
    <summary>Show all <?= count($labels) ?> labels</summary>
    <div class="sci-label-grid">
      <?php foreach ($labels as $lb): $lf = supplement_facts($lb['sku']); if (!$lf) continue; ?>
      <figure class="sci-label"><figcaption><?php if ($lb['url'] !== ''): ?><a href="<?= esc($lb['url']) ?>"><b><?= esc($lb['name']) ?></b></a><?php else: ?><b><?= esc($lb['name']) ?></b><?php endif; ?><span><?= esc($lb['line']) ?>&dagger;</span></figcaption><?= facts_panel_html($lf, 'sf-'.$lb['slug']) ?></figure>
      <?php endforeach; ?>
    </div>
  </details>
</div></section>
<?php endif; ?>

<!-- 12. questions -->
<section class="std-sec sci-faq" aria-labelledby="sci-faq-h"><div class="wrap sci-faq-in">
  <div><p class="eyebrow">Questions</p><h2 id="sci-faq-h">About the science</h2></div>
  <div class="sci-faq-list">
    <details><summary>What does "clinically studied ingredient" mean?</summary><p>An ingredient tested in published human research: a trial with participants, a set amount, a set length and measured results. Every study on this page links to its PubMed record, and the <a href="/m/ingredients.php">ingredient guides</a> go deeper on each one.</p></details>
    <details><summary>Why do the forms on your labels matter?</summary><p>Form decides what your body absorbs and uses. In a crossover trial, 100 mg of dihydroberberine put more berberine into the blood than 500 mg of plain berberine. Emothion® carries glutathione through digestion under a protective acetyl group, and Opitac® supplies the reduced form cells use directly. That is why our labels name forms and standardizations.</p></details>
    <details><summary>How do CellifeIQ's ingredients work together?</summary><p>TetraSOD® SOD meets superoxide first and turns it into hydrogen peroxide. Glutathione from Opitac® and Emothion® helps clear that peroxide. NAC supplies the cysteine cells need to make more glutathione, and NMN feeds NAD+, the parent of the NADPH that keeps glutathione active. Each ingredient supports the next step.<sup>&dagger;</sup></p></details>
    <details><summary>When will I feel something?</summary><p>The studies on our ingredients measured changes from the first hours with nattokinase, through the first week with NAC, to six months with glutathione. Take your formula as the label directs, and give a daily formula a month.<?= $guarantee > 0 ? ' Every bottle carries our '.(int)$guarantee.'-day money-back guarantee.' : '' ?></p></details>
    <details><summary>Can I take these with my medication?</summary><p>Ask your doctor first, above all if you take blood-pressure medicine, a blood thinner, an antiplatelet medicine or aspirin, or have surgery planned. Each bottle's cautions are printed on the label and shown on its product page.</p></details>
    <details><summary>How is every bottle made?</summary><p>To GMP standards<?= $labOk ? ' and third-party lab tested' : '' ?>, with every ingredient named on the Supplement Facts panel, which is on each product page before you buy. <a href="/m/story.php#made">How a bottle gets made</a> walks through each step, and independent batch reports go on the <a href="/m/quality.php">Quality page</a> as each is released.</p></details>
  </div>
</div></section>

<!-- 13. the shop button -->
<section class="sci-dark sci-cta"><div class="wrap">
  <h2>One job per bottle. Find yours.</h2>
  <p>Answer a few questions and we match you to the formula built for your goal.</p>
  <div class="mk-acts"><a class="btn btn-light" href="/m/quiz.php">Find your bottle</a><a class="sci-hero-link" href="/m/shop.php">Shop the line <span aria-hidden="true">&rarr;</span></a></div>
</div></section>

<section class="sci-foot-wrap"><div class="wrap">
  <p class="sci-foot">Opitac® is a trademark of Mitsubishi Corporation Life Sciences. Emothion® is a trademark of Gnosis by Lesaffre. TetraSOD® is a trademark of Fitoplancton Marino. LactoSpore® is a registered trademark of Sabinsa Corporation.</p>
</div></section>
<script>/* on a phone each bottle shows its first study; its other studies sit behind one "More ... studies" fold (the extra
   leads go to the top of it, and a bottle with no fold gets one) */(function(){if(!(window.matchMedia&&matchMedia('(max-width: 600px)').matches))return;[].forEach.call(document.querySelectorAll('.sci-group'),function(g){var lead=g.querySelector(':scope>.sci-cards');if(!lead||lead.children.length<2)return;var extra=[].slice.call(lead.children,1),d=g.querySelector(':scope>details.sci-more');if(!d){var h=g.querySelector('.sci-group-head h3');d=document.createElement('details');d.className='sci-more';d.innerHTML='<summary>More <span></span> '+(extra.length===1?'study':'studies')+' (<span class="sci-more-n">0</span>)</summary><div class="sci-cards"></div>';d.querySelector('summary span').textContent=h?h.textContent:'';g.appendChild(d);}var more=d.querySelector('.sci-cards'),n=d.querySelector('.sci-more-n');for(var i=extra.length-1;i>=0;i--)more.insertBefore(extra[i],more.firstChild);n.textContent=String(parseInt(n.textContent,10)+extra.length);});})();</script>
<script>/* a link to a study, or to #labels, opens what holds it; a plain visit keeps the extra studies and the labels folded */(function(){function o(){var h=location.hash.slice(1);if(!h)return;var t=document.getElementById(h);if(!t)return;var opened=false;for(var p=t.parentElement;p;p=p.parentElement){if(p.tagName==='DETAILS'&&!p.open){p.open=true;opened=true;}}var d=t.querySelector&&t.querySelector('details.sci-label-all');if(d&&!d.open){d.open=true;}if(opened&&t.scrollIntoView)t.scrollIntoView();}o();addEventListener('hashchange',o);})();</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
