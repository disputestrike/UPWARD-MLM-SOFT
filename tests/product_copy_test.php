<?php
declare(strict_types=1);

/*
 * The product copy the copy council settled (2026-12-03): the nine descriptions migration 20261203_063 writes
 * (database/seed/product_copy_063.php), OnFire's weight-loss lines, and each bottle's own "How it works" headline and
 * "What to expect" steps (database/seed/outcomes.php). The owner's complaint was weak copy; the owner's standing rule is
 * that the site says only what the printed labels support. This test holds both:
 *   - every pitch leads with the outcome and checkable facts, never "X is a daily dietary supplement for";
 *   - every amount, percentage, ratio and ingredient count in the copy is the label's (database/seed/supplement_facts.php);
 *   - weight loss only on the two bottles whose labels print it, and in descriptions always "as part of a diet and
 *     exercise program";
 *   - none of the words the owner ruled out, and no bottle's page names another bottle;
 *   - each page builds what it should from the text: a pitch of at most 200 characters, four or five benefits, four cards.
 */
$root = dirname(__DIR__);
require_once $root.'/m/inc/facts.php';

$fails = 0;
function pc(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$copy = require $root.'/database/seed/product_copy_063.php';
$skus = ['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60', 'UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60'];
pc('the migration has a text and the digests it may replace for each of the nine bottles, and nothing else',
    array_keys($copy['text']) == $skus || (count($copy['text']) === 9 && !array_diff($skus, array_keys($copy['text'])) && !array_diff($skus, array_keys($copy['was']))));
foreach ($copy['was'] as $sku => $list) foreach ($list as $h) if (!preg_match('/^[0-9a-f]{64}$/', $h)) pc("a digest for {$sku} is a sha256", false, $h);

$names = []; foreach ($skus as $sku) $names[$sku] = (string)supplement_facts($sku)['name'];
/* what the label prints: amounts, percentages and ratios, from every row, standardization note and Daily Value */
$labelText = static function (string $sku): string {
    $f = supplement_facts($sku); $t = [];
    foreach ($f['rows'] as $r) $t[] = ($r['n'] ?? '').' '.($r['a'] ?? '').' '.($r['note'] ?? '').' '.($r['dv'] ?? '');
    return strtolower(implode(' | ', $t));
};
/* how many ingredients the label names: each row with an amount, a blend counted by its parts */
$labelCount = static function (string $sku): int {
    $n = 0;
    foreach (supplement_facts($sku)['rows'] as $r) {
        if (!isset($r['a'])) continue;
        $n += isset($r['parts']) ? count(array_filter(array_map('trim', preg_split('/,\s*(?:and\s+)?|\s+and\s+(?=[A-Z])/', rtrim((string)$r['parts'], '. '))))) : 1;
    }
    return $n;
};
$words = ['five' => 5, 'six' => 6, 'seven' => 7, 'nine' => 9, 'eleven' => 11, 'sixteen' => 16, 'twenty' => 20];

$banned = ['synergistic', 'unlock', 'elevate', 'game-changer', 'supercharge', 'holistic', 'clinically proven', 'clinically', 'made in the usa',
    'mg of glutathione', 'three forms of glutathione', 'three glutathione', 'every amount printed', 'every dose printed', 'no blends', 'every one with an amount',
    'fat burner', 'burn calories', 'calorie burning', 'burns fat', 'melt', 'suppress', 'jitter', 'vegan', 'cure', 'treat', 'prevent ', 'disease', 'diabet', 'hypertens',
    'may help', 'results vary', 'not tested', 'fall short', 'trials were small', 'third-party tested', 'research-backed', "it's not", '—', ' – '];

foreach ($skus as $sku) {
    $name = $names[$sku];
    $text = (string)$copy['text'][$sku];
    $label = $labelText($sku);
    /* the selling text: up to the label's own warnings ("If you are diabetic" is the label's caution, not a claim) and never the FDA statement, which itself says "treat, cure, or prevent" */
    $body = strtolower(substr($text, 0, (int)strpos($text, "
## Warnings
")));

    /* what the page builds from it */
    $parts = product_copy_parts($text);
    $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), 'strlen'));
    pc("{$name}: the pitch is the first line, at most 200 characters, and the story is never joined to it",
        $parts['pitch'] !== '' && strlen($parts['pitch']) <= 200 && $parts['pitch'] === rtrim($lines[0], '*'), strlen($parts['pitch']).': '.$parts['pitch']);
    pc("{$name}: the pitch leads with the outcome and the facts, not \"{$name} is a daily dietary supplement\"",
        !preg_match('/\bis an? (daily )?(dietary|herbal|metabolic)\b/i', $parts['pitch']) && stripos($parts['pitch'], $name) === false);
    pc("{$name}: four or five benefits under the buy button, each a claim with its dagger",
        count($parts['supports']) >= 4 && count($parts['supports']) <= 5 && preg_match_all('/^- .*\*$/m', (string)preg_replace('/^.*?## What it supports\n(.*?)\n\n## .*$/s', '$1', $text)) === count($parts['supports']), json_encode($parts['supports']));
    pc("{$name}: four How it works cards, a title and a sentence each, with no milligram amounts (those are in What's inside)",
        count($parts['cards']) === 4 && !preg_match('/\d\s?(mg|mcg)\b/i', json_encode($parts['cards'])), json_encode($parts['cards']));
    pc("{$name}: the About keeps the story, the core ingredients, the directions, the warnings and the FDA statement",
        str_contains($text, "\n## Core ingredients\n") && (str_contains($text, "\n## Suggested use\n")) && str_contains($text, "\n## Warnings\n") && str_ends_with(trim($text), 'cure, or prevent any disease.') && strlen($lines[1]) > 300);

    /* every amount, percentage and ratio is the label's */
    preg_match_all('/(\d[\d,]*(?:\.\d+)?)\s?(mg|mcg|iu|fu)\b/i', $text, $m);
    $off = [];
    foreach ($m[0] as $i => $whole) { $a = strtolower($m[1][$i].' '.$m[2][$i]); if (!str_contains($label, $a)) $off[] = $whole; }
    pc("{$name}: every amount quoted is one the label prints", !$off, implode(', ', array_unique($off)));
    preg_match_all('/(\d+(?:\.\d+)?%|\d+:1)/', $text, $m);
    $offPct = array_values(array_filter(array_unique($m[1]), static fn($p) => !str_contains($label, strtolower($p))));
    pc("{$name}: every percentage and extract ratio quoted is one the label prints", !$offPct, implode(', ', $offPct));
    /* ingredient counts */
    $counted = [];
    if (preg_match_all('/\b(\d+)[- ]ingredient|\b(\d+) ingredients\b/i', $text, $c)) foreach ($c[0] as $i => $_) $counted[] = (int)($c[1][$i] !== '' ? $c[1][$i] : $c[2][$i]);
    if (preg_match_all('/\b(Five|Six|Seven|Nine|Eleven|Sixteen) (ingredients|botanicals)\b/', $text, $c)) foreach ($c[1] as $w) $counted[] = $words[strtolower($w)];
    $total = $labelCount($sku);
    $badCount = array_values(array_filter($counted, static fn($n) => $n !== $total));
    pc("{$name}: an ingredient count, where given, is the label's ({$total})", !$badCount, implode(', ', $badCount));

    /* the words */
    $hits = []; foreach ($banned as $b) if (str_contains($body, strtolower($b))) $hits[] = $b;
    pc("{$name}: none of the words the owner ruled out", !$hits, implode(' | ', $hits));
    $others = array_values(array_filter($names, static fn($n) => $n !== $name && preg_match('/\b'.preg_quote($n, '/').'\b/i', $text)));
    pc("{$name}: names no other bottle", !$others, implode(', ', $others));

    /* weight loss: only where the label prints it, and with the label's condition */
    $wl = preg_grep('/weight[- ]loss/i', explode("\n", $text));
    if (in_array($sku, ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60'], true)) {
        $bare = array_values(array_filter($wl, static fn($l) => stripos($l, 'as part of a diet and exercise program') === false));
        pc("{$name}: every weight-loss line says \"as part of a diet and exercise program\"", $wl && !$bare, implode(' | ', $bare));
    } else {
        pc("{$name}: no weight-loss claim (the label prints none)", !$wl && stripos($text, 'weight') === false);
    }

    /* directions as printed */
    $use = (string)supplement_facts($sku)['use'];
    if (str_starts_with($use, 'Adults take two capsules daily') || $sku === 'UPW-CELLIFEIQ-60') pc("{$name}: the directions are the label's, word for word", str_contains($text, $use), $use);
}

/* the claims the owner asked for, and the corrections against the labels */
$cell = $copy['text']['UPW-CELLIFEIQ-60']; $on = $copy['text']['UPW-ONFIRE-60'];
pc('CellifeIQ: two forms of glutathione plus NAC, 31 ingredients, and the blends by their label names and totals',
    str_contains($cell, 'Two forms of glutathione') && str_contains($cell, '31-ingredient') && str_contains($cell, '**Tri-Glutathione Antioxidant Blend**, 465 mg') && str_contains($cell, '**NAD+ StemGen Blend**, 455 mg') && $labelCount('UPW-CELLIFEIQ-60') === 31);
pc('CellifeIQ: "with or without food", as the label says (the old text said "with food")', str_contains($cell, 'with or without food') && !str_contains($cell, 'daily with food'));
pc('OnFire: the pitch opens with the label\'s weight-loss claim and its condition', str_starts_with($on, 'Supports weight loss as part of a diet and exercise program'));
pc('OnFire: no caffeine on its label, so the copy may say so', !preg_match('/caffeine|guarana|coffee|green tea/i', $labelText('UPW-ONFIRE-60')) && str_contains($on, 'There is no caffeine in the formula.'));
pc('PrimeMax: red ginseng is 12% ginsenosides, as printed (the old text said 10%)', str_contains($copy['text']['UPW-PRIMEMAX-60'], '12% ginsenosides') && !str_contains($copy['text']['UPW-PRIMEMAX-60'], '10% ginsenosides'));
pc('Thrive: three amino acid chelates named, not "most minerals as chelates"; the facility line as printed ("may also process")',
    str_contains($copy['text']['UPW-THRIVE-60'], 'magnesium, zinc and selenium as amino acid chelates') && !str_contains($copy['text']['UPW-THRIVE-60'], 'most as chelates') && str_contains($copy['text']['UPW-THRIVE-60'], 'may also process'));
pc('MaxDetox: the pitch says the 7-day limit and the 6 to 8 week break', str_contains(strtok($copy['text']['UPW-MAXDETOX-60'], "\n"), '7-day') && str_contains(strtok($copy['text']['UPW-MAXDETOX-60'], "\n"), '6 to 8 weeks off'));

/* OnFire is the weight-loss bottle everywhere the line shows */
$lib = (string)file_get_contents($root.'/m/inc/lib.php');
$o = product_outcome('UPW-ONFIRE-60');
pc('OnFire\'s outcome line is the label\'s own claims, weight loss first', $o['outcome'] === 'Supports weight loss, metabolism & energy' && in_array('Supports weight loss', supplement_facts('UPW-ONFIRE-60')['claims'], true));
pc('OnFire\'s lead names the diet and exercise program; its goal reads Weight Loss & Metabolism in the menu',
    stripos($o['lead'], 'as part of a diet and exercise program') !== false && str_contains($lib, "'metabolism'=>'Weight Loss & Metabolism'") && !str_contains($lib, "'Metabolism & Energy'"));
/* the search result and browser tab: the label's three claims, weight loss first; the bottle's printed front line stays in the facts */
$pdp = (string)file_get_contents(__DIR__.'/../m/product.php');
pc('OnFire\'s page title in search and the browser tab leads with weight loss; every other bottle keeps its label line',
    product_outcome('UPW-ONFIRE-60')['seo'] === 'Weight Loss, Metabolism & Energy Support' && (string)(supplement_facts('UPW-ONFIRE-60')['line'] ?? '') === 'Metabolic & Energy Support'
    && str_contains($pdp, 'product_outcome($__seoSku)[\'seo\']') && product_outcome('UPW-CELLIFEIQ-60')['seo'] === '' && product_outcome('UPW-PRIMEMAX-60')['seo'] === '');
pc('the old OnFire lines are gone from the seeds and the quiz', !str_contains((string)file_get_contents($root.'/database/seed/outcomes.php'), 'Energy for the work ahead') && !str_contains((string)file_get_contents($root.'/m/inc/quiz_engine.php'), 'Energy for the work ahead'));

/* each daily bottle's own What to expect; MaxDetox shows its label program instead */
foreach ($skus as $sku) {
    $p = product_outcome($sku); $name = $names[$sku];
    if ($sku === 'UPW-MAXDETOX-60') { pc('MaxDetox has no thirty-day timeline (its label program is shown instead)', empty($p['expect'])); continue; }
    $ex = (array)$p['expect'];
    $ok = isset($ex['week'][0], $ex['week'][1], $ex['month'][0], $ex['month'][1]);
    $all = $ok ? implode(' ', [$ex['week'][0], $ex['week'][1], $ex['month'][0], $ex['month'][1]]) : '';
    $others = array_values(array_filter($names, static fn($n) => $n !== $name && preg_match('/\b'.preg_quote($n, '/').'\b/i', $all)));
    pc("{$name}: its own first week and first month, from its label routine, naming no other bottle and promising no result",
        $ok && !$others && !preg_match('/\b(you will feel|you\'ll feel|notice|results?|guarantee|cure|treat|diabet|hypertens|clinically)\b/i', $all), $all);
}
pc('the What to expect steps differ from bottle to bottle', count(array_unique(array_map(static fn($s) => json_encode(product_outcome($s)['expect']), $skus))) === 9);
$page = (string)file_get_contents($root.'/m/product.php');
pc('the product page reads the bottle\'s own headline and steps, and falls back to the shared ones',
    str_contains($page, "\$__bline = trim((string)(\$__po['band'] ?? ''));") && str_contains($page, "\$__ex1 = (array)(\$__ex['week'] ?? [])") && str_contains($page, "'Build the habit.'") && str_contains($page, 'Stay consistent: the same serving, every day.'));

/* the ingredient guide: no bottle's page names another bottle (CellifeIQ once said "PrimeMax uses zinc bisglycinate") */
$leak = [];
foreach ($skus as $sku) foreach (product_ingredient_guide($sku) as $row) foreach (['what', 'why'] as $k) {
    $t = ingredient_text_for((string)($row[$k] ?? ''), $names[$sku]);
    foreach ($names as $n) if ($n !== $names[$sku] && preg_match('/\b'.preg_quote($n, '/').'\b/i', $t)) $leak[] = $names[$sku].'/'.$row['key'].': '.$n;
}
pc('no ingredient text on a bottle\'s page names another bottle', !$leak, implode(' | ', $leak));
$zinc = ingredient_text_for((string)(require $root.'/database/seed/ingredients.php')['zinc']['why'], 'CellifeIQ');
pc('zinc on CellifeIQ speaks of immune health and skin, not testosterone', stripos($zinc, 'testosterone') === false && stripos($zinc, 'immune') !== false);

echo $fails === 0 ? "\nPRODUCT COPY PASS\n" : "\n{$fails} PRODUCT COPY FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
