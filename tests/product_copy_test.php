<?php
declare(strict_types=1);

/*
 * The product copy: the nine Seed-style descriptions migration 20261204_064 writes (database/seed/product_copy_064.php,
 * which replaced the copy council's 063 text), OnFire's weight-loss lines, and each bottle's own page blocks
 * (database/seed/product_pages.php: the "How it works" headline, "What to expect", the story, the comparison rows and
 * the studies behind the story). The owner's complaint was weak copy; the owner's standing rule is that the site says
 * only what the printed labels support. This test holds both:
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

$copy = require $root.'/database/seed/product_copy_064.php';
/* migration 20261208_095 corrects three of the nine (the live-copy fixes the owner approved on 2026-12-08); every check
   below reads the text a shopper now sees */
$copy095 = require $root.'/database/seed/product_copy_095.php';
foreach ($copy095['text'] as $sku => $t) $copy['text'][$sku] = $t;
foreach ($copy095['was'] as $sku => $list) foreach ($list as $h) if (!preg_match('/^[0-9a-f]{64}$/', $h)) pc("a 095 digest for {$sku} is a sha256", false, $h);
/* and migration 20261208_097 writes the outcome pages' descriptions, one bottle at a time: each new text is held to the
   same rules as the text it replaces */
$copy097 = require $root.'/database/seed/product_copy_097.php';
foreach ($copy097['text'] as $sku => $t) $copy['text'][$sku] = $t;
foreach ($copy097['was'] as $sku => $list) foreach ($list as $h) if (!preg_match('/^[0-9a-f]{64}$/', $h)) pc("a 097 digest for {$sku} is a sha256", false, $h);
/* 097 is applied once (bin/migrate.php records it after its first run, and the deploy runs it), so it must not reach main
   before every bottle's text is in its seed: a reminder in every run until then, for the lead's merge checklist */
$lineup097 = ['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60', 'UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60'];
$missing097 = array_values(array_diff($lineup097, array_keys($copy097['text'])));
if ($missing097) echo 'NOTE - migration 097 holds '.(9 - count($missing097)).' of the 9 bottle texts; do not merge to main until it holds all nine (missing: '.implode(', ', $missing097).")
";
$skus =['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60', 'UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60'];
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
    /* "synergistic" is the formulator's own word for CellifeIQ (owner, 2026-12-04) and only there */
    $hits = []; foreach ($banned as $b) if (str_contains($body, strtolower($b)) && !($b === 'synergistic' && $sku === 'UPW-CELLIFEIQ-60')) $hits[] = $b;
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
/* the outcome page (approved 2026-12-08) tells the antioxidant chain as its fifth outcome section, so the chain's parts
   and the trademark line moved from 'story' into that section of 'does' */
$cellDoes = (array)product_outcome('UPW-CELLIFEIQ-60')['does'];
$cellChain = (array)(array_values(array_filter($cellDoes, static fn($d) => is_array($d) && !empty($d['tm'])))[0] ?? []);
pc('CellifeIQ: the formulator\'s branded forms by name, Opitac®, Emothion® and TetraSOD®, in the text, the antioxidant chain and the lead',
    str_contains($cell, 'Opitac®') && str_contains($cell, 'Emothion®') && str_contains($cell, 'TetraSOD®')
    && str_contains(json_encode($cellChain['parts'] ?? [], JSON_UNESCAPED_UNICODE), 'Opitac®') && ($cellChain['diagram'] ?? '') === 'relay'
    && str_contains(product_outcome('UPW-CELLIFEIQ-60')['lead'], 'Opitac®') && str_contains(product_outcome('UPW-CELLIFEIQ-60')['lead'], '465 mg antioxidant blend'));
pc('CellifeIQ: the trademark line names each owner once, under the antioxidant chain, and no other section repeats it',
    str_contains((string)($cellChain['tm'] ?? ''), 'Mitsubishi Corporation Life Sciences') && str_contains((string)($cellChain['tm'] ?? ''), 'Gnosis') && str_contains((string)($cellChain['tm'] ?? ''), 'Fitoplancton Marino')
    && count(array_filter($cellDoes, static fn($d) => is_array($d) && !empty($d['tm']))) === 1);
pc('OnFire: the pitch opens with the label\'s weight-loss claim and its condition', str_starts_with($on, 'Supports weight loss as part of a diet and exercise program'));
pc('OnFire: no caffeine on its label, so the copy may say so', !preg_match('/caffeine|guarana|coffee|green tea/i', $labelText('UPW-ONFIRE-60')) && str_contains($on, 'There is no caffeine in the formula.'));
pc('PrimeMax: red ginseng is 12% ginsenosides, as printed (the old text said 10%)', str_contains($copy['text']['UPW-PRIMEMAX-60'], '12% ginsenosides') && !str_contains($copy['text']['UPW-PRIMEMAX-60'], '10% ginsenosides'));
pc('Thrive: three amino acid chelates named, not "most minerals as chelates"; the facility line as printed ("may also process")',
    str_contains($copy['text']['UPW-THRIVE-60'], 'magnesium, zinc and selenium as amino acid chelates') && !str_contains($copy['text']['UPW-THRIVE-60'], 'most as chelates') && str_contains($copy['text']['UPW-THRIVE-60'], 'may also process'));
pc('MaxDetox: the pitch says the 7-day limit and the 6 to 8 week break', str_contains(strtok($copy['text']['UPW-MAXDETOX-60'], "\n"), '7-day') && str_contains(strtok($copy['text']['UPW-MAXDETOX-60'], "\n"), '6 to 8 weeks off'));

/* OnFire is the weight-loss bottle everywhere the line shows */
$lib = (string)file_get_contents($root.'/m/inc/lib.php');
$o = product_outcome('UPW-ONFIRE-60');
pc('OnFire\'s outcome line is the label\'s own claims, weight loss first', $o['outcome'] === 'Supports weight loss, metabolism & energy as part of a diet and exercise program' && in_array('Supports weight loss as part of a diet and exercise program', supplement_facts('UPW-ONFIRE-60')['claims'], true));
pc('OnFire\'s lead names the diet and exercise program; its goal reads Weight Loss & Metabolism in the menu',
    stripos($o['lead'], 'as part of a diet and exercise program') !== false && str_contains($lib, "'metabolism'=>'Weight Loss & Metabolism'") && !str_contains($lib, "'Metabolism & Energy'"));
/* the search result and browser tab lead with weight loss (OnFire's approved outcome title, 2026-12-08); the bottle's printed front line stays in the facts */
$pdp = (string)file_get_contents(__DIR__.'/../m/product.php');
/* CellifeIQ's outcome page has its own approved title (2026-12-08), "CellifeIQ: Glutathione + NAD+ for Skin, Energy & Renewal",
   and each converted bottle has its own approved title (2026-12-08), as written in its proposal's "Search title" */
pc('every bottle\'s page title in search and the browser tab is its approved title; OnFire leads with weight loss and keeps its printed front line in the facts',
    product_outcome('UPW-ONFIRE-60')['seo'] === 'Weight Loss Support, Fewer Cravings & Steady Energy' && (string)(supplement_facts('UPW-ONFIRE-60')['line'] ?? '') === 'Metabolic & Energy Support'
    && str_contains($pdp, 'product_outcome($__seoSku)[\'seo\']')
    && product_outcome('UPW-CELLIFEIQ-60')['seo'] === 'Glutathione + NAD+ for Skin, Energy & Renewal'
    && product_outcome('UPW-CARDIOFLOW-60')['seo'] === 'Nattokinase, Garlic & CoQ10 for Circulation'
    && product_outcome('UPW-PRESSBALANCE-60')['seo'] === 'Healthy Blood Pressure, Calm & Circulation'
    && product_outcome('UPW-UROBALANCE-60')['seo'] === 'High-PAC Cranberry for Urinary & Kidney Health'
    && product_outcome('UPW-GLUCOSEMAX-60')['seo'] === 'Dihydroberberine for Healthy Blood Sugar'
    && product_outcome('UPW-MAXDETOX-60')['seo'] === '7-Night Herbal Colon Cleanse & Regularity Support'
    && product_outcome('UPW-PRIMEMAX-60')['seo'] === 'Testosterone, Drive & Stamina Support for Men'
    && product_outcome('UPW-THRIVE-60')['seo'] === 'Thrive Multivitamin: Daily Energy & Immune Support');
/* an approved title is the whole title (each approved page: the title "plus ' · Upward'"). The capsule count joins only the
   label's own short line (re-verify, 2026-12-09), and a title that already starts with the name (Thrive's) gets no
   "Thrive: " before it. The page and the catalog feed agree. */
$feedSrc = (string)file_get_contents($root.'/m/inc/catalog_feed.php');
pc('an approved search title prints as written, with no capsule count and no doubled name; a label line of 42 characters or fewer keeps its count, on the page and in the feed',
    str_contains($pdp, '$__seoOwn = $__seoLine !== \'\';') && str_contains($pdp, '(!$__seoOwn && $__seoCount !== \'\' && strlen($__seoLine) <= 42 ?')
    && str_contains($pdp, "(str_starts_with(\$__seoLine, \$p['product_name'].' ') ? '' : \$p['product_name'].': ')")
    && str_contains($feedSrc, '$own = $line !== \'\';') && str_contains($feedSrc, '$count = $own ? \'\' : trim(') && str_contains($feedSrc, '$count !== \'\' && strlen($line) <= 42')
    && str_contains($feedSrc, "(str_starts_with(\$line, \$name.' ') ? '' : \$name.': ')"));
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
/* a bottle's five-stage timeline (product_pages.php 'timeline', the outcome pages) takes the place of 'expect' on its page,
   a short program's included, and keeps the same rules: its own studies' time points, never a result for the bottle */
foreach ($skus as $sku) {
    $tl = (array)(product_outcome($sku)['timeline'] ?? []); $name = $names[$sku];
    if (!$tl) continue;
    $all = implode(' ', array_map(static fn($s) => is_array($s) ? implode(' ', array_map('strval', $s)) : (string)$s, $tl));
    $others = array_values(array_filter($names, static fn($n) => $n !== $name && preg_match('/\b'.preg_quote($n, '/').'\b/i', $all)));
    pc("{$name}: its timeline names no other bottle and promises no result (no notice, results, you'll feel, guarantee, treat or clinically)",
        count($tl) === 5 && !$others && !preg_match('/\b(you will feel|you\'ll feel|notice|results?|guarantee|cure|treat|diabet|hypertens|clinically)\b/i', $all),
        (string)(preg_match('/.{0,40}\b(you will feel|you\'ll feel|notice|results?|guarantee|cure|treat|diabet|hypertens|clinically)\b.{0,20}/i', $all, $mm) ? $mm[0] : implode(', ', $others)));
}
/* each bottle's story (the way Seed tells DS-01's), its comparison rows and the studies behind it */
$studies = require $root.'/database/seed/ingredient_studies.php';
foreach ($skus as $sku) {
    $p = product_outcome($sku); $name = $names[$sku]; $st = (array)($p['story'] ?? []);
    $doesParts = array_values(array_filter((array)($p['does'] ?? []), static fn($d) => is_array($d) && !empty($d['parts'])));
    if (!$st && $doesParts) {
        /* an outcome page tells its story in its outcome sections ('does'): each section with numbered parts names three
           or more, each a title and a text, and the checks below read every section. A study's own amount may stand only
           in a study line (a big number's sentence, a "More proof" line), and only in the sentence that carries its
           PubMed marker (the studied dose, never the bottle's); the story, headline, label, "Ingredients behind it", the
           big figure itself and the parts are held to the label word for word. */
        $flat = static function ($v) use (&$flat): array { if (is_string($v)) return [$v]; $o = []; if (is_array($v)) foreach ($v as $x) $o = array_merge($o, $flat($x)); return $o; };
        $doesStrings = $flat($p['does']);
        $storyText = implode(' ', $doesStrings);
        /* a marker inside a sentence cites that sentence; one standing on its own after the full stop ("... They felt
           just as full. (PMID 12037659)") cites the two sentences before it at most, back to the previous marker; a
           sentence about the bottle itself (its name, "each capsule", "per serving", "this bottle") is never a study
           sentence and is held to the label (re-check, 2026-12-09: "OnFire gives 77 mg of CLA." ahead of a marker passed) */
        $aboutBottle = '/\b(?:each|per|every|one|two) (?:capsule|serving)s?\b|\b(?:this|the) bottle\b|\bthis formula\b|\b'.preg_quote($name, '/').'\b/iu';
        $uncited = static function (string $t) use ($aboutBottle): string {
            $pieces = preg_split('/(?<=[.!?])†?\s+/u', $t) ?: [$t]; $keep = []; $covers = 0;
            for ($i = count($pieces) - 1; $i >= 0; $i--) {
                $x = $pieces[$i];
                if (preg_match('/^\((?:[^()]*?,\s*)?PMIDs? \d[\d,;\s]*(?:,[^()]*)?\)[†.]*$/u', trim($x))) { $covers = 2; continue; }   /* "(PMID 1)" or "(J Nutr 2001, PMID 1)" on its own */
                $inline = preg_match('/\((?:[^()]*?,\s*)?PMIDs? \d/', $x) === 1;
                $cited = $inline || $covers > 0;
                $covers = $inline ? 0 : max(0, $covers - 1);
                if (!$cited || preg_match($aboutBottle, $x)) array_unshift($keep, $x);
            }
            return implode(' ', $keep);
        };
        $amountParts = [];
        foreach ((array)$p['does'] as $d) {
            if (!is_array($d)) continue;
            $study = array_merge(array_map(static fn($x) => is_array($x) ? (string)($x['t'] ?? '') : '', (array)($d['big'] ?? [])), array_map('strval', array_filter((array)($d['more'] ?? []), 'is_string')));
            foreach ($study as $t) $amountParts[] = $uncited($t);
            $rest = $d; unset($rest['more']); $rest['big'] = array_map(static fn($x) => is_array($x) ? (string)($x['n'] ?? '') : '', (array)($d['big'] ?? []));
            $amountParts = array_merge($amountParts, $flat($rest));
        }
        $storyAmountText = implode(' ', $amountParts);
        pc("{$name}: its outcome sections tell the story: each section with parts names three to six, each a title and a text",
            !array_filter($doesParts, static fn($d) => count((array)$d['parts']) < 3 || count((array)$d['parts']) > 6
                || array_filter((array)$d['parts'], static fn($x) => !is_array($x) || count($x) !== 2 || trim((string)$x[0]) === '' || trim((string)$x[1]) === '')));
    } else {
    $storyText = implode(' ', array_merge([(string)($st['eyebrow'] ?? ''), (string)($st['h'] ?? ''), (string)($st['p'] ?? '')], array_map(static fn($x) => implode(' ', (array)$x), (array)($st['parts'] ?? []))));
    $storyAmountText = $storyText;
    pc("{$name}: a story with its eyebrow, headline, lead and three to five named parts",
        trim((string)($st['eyebrow'] ?? '')) !== '' && trim((string)($st['h'] ?? '')) !== '' && strlen((string)($st['p'] ?? '')) > 80
        && count((array)($st['parts'] ?? [])) >= 3 && count((array)$st['parts']) <= 5 && !array_filter((array)$st['parts'], static fn($x) => !is_array($x) || count($x) !== 2 || trim((string)$x[0]) === '' || trim((string)$x[1]) === ''));
    }
    $rows = (array)($p['compare'] ?? []);
    /* a no-break space that keeps an amount with its unit ("28 mg", PrimeMax) reads as a space, so the label check still sees the amount */
    $cmpText = str_replace("\u{00A0}", ' ', implode(' ', array_map(static fn($r) => implode(' ', (array)$r), $rows)));
    pc("{$name}: three to six comparison rows, each [what, this bottle, a typical bottle]", count($rows) >= 3 && count($rows) <= 6 && !array_filter($rows, static fn($r) => !is_array($r) || count($r) !== 3));
    $all = strtolower($storyText.' '.$cmpText);
    $hits = []; foreach ($banned as $b) if (str_contains($all, strtolower($b)) && !($b === 'synergistic' && $sku === 'UPW-CELLIFEIQ-60')) $hits[] = $b;
    pc("{$name}: the story and comparison use none of the words the owner ruled out", !$hits, implode(' | ', $hits));
    $others = array_values(array_filter($names, static fn($n) => $n !== $name && preg_match('/\b'.preg_quote($n, '/').'\b/i', $storyText.' '.$cmpText)));
    pc("{$name}: the story and comparison name no other bottle", !$others, implode(', ', $others));
    preg_match_all('/(\d[\d,]*(?:\.\d+)?)\s?(mg|mcg|iu|fu)\b/i', $storyAmountText.' '.$cmpText, $m);
    $off = []; foreach ($m[0] as $i => $whole) if (!str_contains($labelText($sku), strtolower($m[1][$i].' '.$m[2][$i]))) $off[] = $whole;
    pc("{$name}: every amount in the story and comparison is one the label prints", !$off, implode(', ', array_unique($off)));
    if (!in_array($sku, ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60'], true)) pc("{$name}: the story makes no weight claim", stripos($storyText.' '.$cmpText, 'weight') === false);
    /* a flat list of study keys, or (the outcome pages) a map of outcome => keys, each outcome a heading over its cards */
    $sciRaw = (array)($p['science'] ?? []);
    $sci = array_is_list($sciRaw) ? $sciRaw : array_merge(...array_values(array_map(static fn($x) => (array)$x, $sciRaw ?: [[]])));
    $bad = array_is_list($sciRaw) ? [] : array_map(static fn($g) => '"'.$g.'" (a group needs a name and studies)', array_keys(array_filter($sciRaw, static fn($x, $g) => !is_string($g) || trim($g) === '' || !is_array($x) || !$x, ARRAY_FILTER_USE_BOTH)));
    foreach ($sci as $key) {
        $s = $studies[$key] ?? null;
        if (!is_array($s) || !empty($s['null']) || !empty($s['patients']) || trim((string)($s['found'] ?? '')) === '') { $bad[] = $key.' (no shown study)'; continue; }
        $ing = (string)($s['ingredient'] ?? $key);
        /* on the label: a guide row, or a named blend row ("Enzyme Complex", whose parts are listed one by one) */
        $onLabel = array_map(static fn($r) => (string)($r['entry']['key'] ?? ''), product_ingredient_guide($sku));
        foreach (supplement_facts($sku)['rows'] as $r) if (!empty($r['n']) && ($fe = ingredient_find((string)$r['n']))) $onLabel[] = (string)$fe['key'];
        /* a multivitamin trial is a 'formula' card (SPEC), labelled as the multivitamin it studied, never as one ingredient */
        if ($ing === 'formula' ? trim((string)($s['name'] ?? '')) === '' : !in_array($ing, $onLabel, true)) $bad[] = $key.' ('.$ing.' is not on the label)';
    }
    pc("{$name}: two to eighteen studies on the page, flat or grouped by outcome, each a shown study of an ingredient on this label", count($sci) >= 2 && count($sci) <= 18 && count(array_unique($sci)) === count($sci) && !$bad, implode(', ', $bad));
    $rows = product_research($sku, 6);
    pc("{$name}: the page prints every one of them, under its group", count($rows) === count($sci) && array_map(static fn($r) => (string)$r['study']['pmid'], $rows) === array_map(static fn($k) => (string)$studies[$k]['pmid'], $sci)
        && (array_is_list($sciRaw) ? !array_filter(array_column($rows, 'group')) : !array_diff(array_unique(array_column($rows, 'group')), array_map('trim', array_keys($sciRaw)))));
}

pc('the What to expect steps differ from bottle to bottle', count(array_unique(array_map(static fn($s) => json_encode(product_outcome($s)['expect']), $skus))) === 9);
$page = (string)file_get_contents($root.'/m/product.php');
pc('the product page reads the bottle\'s own headline and steps, and falls back to the shared ones',
    str_contains($page, "\$__bline = trim((string)(\$__po['band'] ?? ''));") && str_contains($page, "\$__ex1 = (array)(\$__ex['week'] ?? [])") && str_contains($page, "'Build the habit.'") && str_contains($page, 'Stay consistent: the same serving, every day.'));

/* the ingredient guide: no bottle's page names another bottle (CellifeIQ once said "PrimeMax uses zinc bisglycinate") */
$leak = [];
foreach ($skus as $sku) foreach (product_ingredient_guide($sku) as $row) foreach (['what', 'why'] as $k) {
    $t = ingredient_text_for((string)($row['entry'][$k] ?? ''), $names[$sku]);   /* a row's text is its guide entry's */
    foreach ($names as $n) if ($n !== $names[$sku] && preg_match('/\b'.preg_quote($n, '/').'\b/i', $t)) $leak[] = $names[$sku].'/'.($row['entry']['key'] ?? $row['printed']).': '.$n;
}
pc('no ingredient text on a bottle\'s page names another bottle', !$leak, implode(' | ', $leak));
$zinc = ingredient_text_for((string)(require $root.'/database/seed/ingredients.php')['zinc']['why'], 'CellifeIQ');
pc('zinc on CellifeIQ speaks of immune health and skin, not testosterone', stripos($zinc, 'testosterone') === false && stripos($zinc, 'immune') !== false);

/* the product page's first screen (gap plan, pdp_first_screen): an outcome headline and three to five benefits per bottle
   (five on an outcome page), written only from the printed label and the approved copy (database/seed/product_pages.php
   pd_head and pd_points). The page adds the dagger; the home page, tiles and emails keep the 'outcome' and 'promise' lines
   of outcomes.php. */
$pages = require $root.'/database/seed/product_pages.php';
foreach ($skus as $sku) {
    $p = product_outcome($sku); $name = $names[$sku]; $label = $labelText($sku);
    $head = (string)($p['pd_head'] ?? ''); $pts = $p['pd_points'] ?? null;
    pc("{$name}: a first-screen headline, at most 90 characters", trim($head) !== '' && mb_strlen($head) <= 90 && $head === (string)($pages[$sku]['pd_head'] ?? ''), mb_strlen($head).': '.$head);
    pc("{$name}: three to five first-screen benefits, each at most 140 characters, with no trailing period and no dagger",
        is_array($pts) && count($pts) >= 3 && count($pts) <= 5 && !array_filter($pts, static fn($x) => !is_string($x) || trim($x) === '' || mb_strlen($x) > 140 || str_ends_with(rtrim($x), '.') || str_contains($x, '†') || str_contains($x, '&dagger;') || str_contains($x, '*')),
        json_encode($pts, JSON_UNESCAPED_UNICODE));
    $lines = array_merge([$head], array_map('strval', (array)$pts));
    /* a no-break space that keeps an amount with its unit (Thrive's bullets) reads as a space, so the label check still sees it */
    $all = str_replace("\u{00A0}", ' ', implode("\n", $lines));
    preg_match_all('/(\d[\d,]*(?:\.\d+)?)\s?(mg|mcg|iu|fu)\b/i', $all, $m);
    $off = []; foreach ($m[0] as $i => $whole) if (!str_contains($label, strtolower($m[1][$i].' '.$m[2][$i]))) $off[] = $whole;
    pc("{$name}: every amount in the first screen is one its label prints", !$off, implode(', ', array_unique($off)));
    preg_match_all('/(\d+(?:\.\d+)?%|\d+:1)/', $all, $m);
    $offPct = array_values(array_filter(array_unique($m[1]), static fn($x) => !str_contains($label, strtolower($x))));
    pc("{$name}: every percentage and extract ratio in the first screen is one its label prints", !$offPct, implode(', ', $offPct));
    /* a blend's total is only ever given as the blend's ("a 210 mg blend"), never as one ingredient's amount */
    $blendBad = [];
    foreach (supplement_facts($sku)['rows'] as $r) if (isset($r['parts'], $r['a']) && preg_match('/'.preg_quote((string)$r['a'], '/').'(?! blend)/i', $all)) $blendBad[] = (string)$r['a'];
    pc("{$name}: no blend total is quoted as an ingredient's amount", !$blendBad, implode(', ', $blendBad));
    $hits = []; foreach ($banned as $b) if (str_contains(strtolower($all), strtolower($b))) $hits[] = $b;
    pc("{$name}: the first screen uses none of the words the owner ruled out", !$hits, implode(' | ', $hits));
    pc("{$name}: the first screen never says \" mg of glutathione\"", stripos($all, ' mg of glutathione') === false);
    $others = array_values(array_filter($names, static fn($n) => $n !== $name && preg_match('/\b'.preg_quote($n, '/').'\b/i', $all)));
    pc("{$name}: the first screen names no other bottle", !$others, implode(', ', $others));
    $weightLines = array_values(array_filter($lines, static fn($l) => stripos($l, 'weight') !== false));
    if (in_array($sku, ['UPW-ONFIRE-60', 'UPW-MAXDETOX-60'], true)) {
        $bare = array_values(array_filter($weightLines, static fn($l) => stripos($l, 'as part of a diet and exercise program') === false));
        pc("{$name}: its first-screen weight-loss line carries \"as part of a diet and exercise program\"", $weightLines && !$bare, implode(' | ', $bare));
    } else {
        pc("{$name}: no weight wording in the first screen (its label prints none)", !$weightLines, implode(' | ', $weightLines));
    }
}
/* an amount names what the label prints with that amount: CardioFlow's label prints "Citrus Bergamot Polyphenolic
   Fraction, 300 mg" (a fraction of the fruit, not 300 mg of polyphenols) */
$cardioRows = array_column(supplement_facts('UPW-CARDIOFLOW-60')['rows'], 'a', 'n');
$cardioPts = implode("\n", (array)product_outcome('UPW-CARDIOFLOW-60')['pd_points']);
pc('CardioFlow: the first screen says "300 mg of citrus bergamot polyphenolic fraction", as the label prints it, never "300 mg of citrus bergamot polyphenols"',
    ($cardioRows['Citrus Bergamot Polyphenolic Fraction'] ?? '') === '300 mg' && str_contains($cardioPts, '300 mg of citrus bergamot polyphenolic fraction') && !preg_match('/\d\s?mg of [^,\n]*polyphenols\b/i', $cardioPts), $cardioPts);
pc('PressBalance: beetroot is named without an amount until the owner confirms the printed 100 mg',str_contains(implode(' ', (array)product_outcome('UPW-PRESSBALANCE-60')['pd_points']), 'nitrate-standardized beetroot')
    && !preg_match('/beetroot[^,]*\d/i', implode(' ', (array)product_outcome('UPW-PRESSBALANCE-60')['pd_points'])));
/* the home page reads outcomes.php 'products' (promise, outcome, lead) and 'goals': none of it moved */
$outcomeSnapshot = [
    'UPW-CARDIOFLOW-60' => 'Support healthy circulation & blood flow',
    'UPW-PRESSBALANCE-60' => 'Blood pressure support, in the healthy range',
    'UPW-GLUCOSEMAX-60' => 'Steady blood sugar, steadier afternoons',
    'UPW-CELLIFEIQ-60' => 'Antioxidant, immune & cellular support',
    'UPW-UROBALANCE-60' => 'Urinary comfort & prostate wellness',   /* the approved outcome page's tile (2026-12-08) */
    'UPW-PRIMEMAX-60' => 'Drive, stamina & daily energy',
    'UPW-MAXDETOX-60' => 'A seven-day cleanse for a sluggish gut',
    'UPW-ONFIRE-60' => 'Supports weight loss, metabolism & energy as part of a diet and exercise program',
    'UPW-THRIVE-60' => 'Daily vitamins, minerals & 42 fruits and vegetables',
];
$outcomeNow = []; foreach ($skus as $sku) $outcomeNow[$sku] = product_outcome($sku)['outcome'];
pc('home guard: the nine outcome lines the home page and tiles show are unchanged', $outcomeNow == $outcomeSnapshot, json_encode(array_diff_assoc($outcomeNow, $outcomeSnapshot)));
pc('home guard: CellifeIQ\'s promise is still "Feel like yourself again."', product_outcome('UPW-CELLIFEIQ-60')['promise'] === 'Feel like yourself again.');
$outcomesSeed = require $root.'/database/seed/outcomes.php';
pc('home guard: the first-screen lines live with the product page blocks only, never in outcomes.php products or goals',
    !array_filter((array)$outcomesSeed['products'], static fn($b) => isset($b['pd_head']) || isset($b['pd_points'])) && !str_contains(json_encode($outcomesSeed['goals']), 'pd_'));

/* the live-copy fixes the owner approved on 2026-12-08: what was live and wrong stays gone */
$learn = require $root.'/database/seed/learn.php';
$learnText = static function (string $slug) use ($learn): string { return json_encode($learn[$slug] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); };
$guideText = static function (string $sku) use ($names): string {
    $t = []; foreach (product_ingredient_guide($sku) as $row) if ($row['entry']) $t[] = $row['entry']['name'].' '.ingredient_text_for((string)$row['entry']['what'], $names[$sku]).' '.ingredient_text_for((string)$row['entry']['why'], $names[$sku]);
    return implode("\n", $t);
};
$guideKey = static function (string $sku, string $printed): string { foreach (product_ingredient_guide($sku) as $row) if (strcasecmp($row['printed'], $printed) === 0) return (string)($row['entry']['key'] ?? ''); return '(no row)'; };
$uroAll = $copy['text']['UPW-UROBALANCE-60'].json_encode(product_outcome('UPW-UROBALANCE-60'), JSON_UNESCAPED_UNICODE).$guideText('UPW-UROBALANCE-60').$learnText('urinary-comfort').(string)file_get_contents($root.'/m/story.php');
pc('UroBalance (fixes 1-3): no bladder lining, no flush, no settled nights, no night trips or "not finishing", no nettle-root answer, no "richest" resveratrol',
    !preg_match('/lining|flush|settled|night trips|trips at night|not finishing|nettle side|richest natural source of resveratrol/i', $uroAll), (string)(preg_match('/.{0,60}(lining|flush|settled|night trips|trips at night|not finishing|nettle side|richest natural source of resveratrol).{0,60}/i', $uroAll, $mm) ? $mm[0] : ''));
pc('UroBalance: the flow botanicals are "traditionally used to increase the amount of urine", and men get prostate wellness only',
    str_contains($copy['text']['UPW-UROBALANCE-60'], 'increasing the amount of urine') && str_contains($learnText('urinary-comfort'), 'Pumpkin seed adds prostate wellness for men'));
$ingUro = require $root.'/database/seed/ingredients.php';
pc('UroBalance: pumpkin seed is credited with prostate wellness only, never bladder or urinary comfort for men, and flow is never tied to men in the guide',
    $ingUro['pumpkin-seed']['why'] === 'Supports prostate wellness.†' && !preg_match('/pumpkin seed[^.\n]*bladder comfort|men\\\\?\'s urinary comfort|men\\\\?\'s comfort|for men, a brisk walk|help the flow|front-to-back/i', $uroAll)
    && in_array(['Men\'s support', 'Pumpkin seed, for prostate wellness', 'Rarely included'], (array)product_outcome('UPW-UROBALANCE-60')['compare'], true),
    (string)(preg_match('/.{0,40}(pumpkin seed[^.\n]*bladder comfort|men\\\\?\'s urinary comfort|men\\\\?\'s comfort|for men, a brisk walk|help the flow|front-to-back).{0,40}/i', $uroAll, $mm) ? $mm[0] : ''));
pc('UroBalance: cranberry is the berry "cranberry research centers on", with no link to a page about urinary tract infections, and the claim headline ends in its dagger',
    !isset($ingUro['cranberry']['ref']) && !str_contains($uroAll, 'urinary-tract research') && !str_contains($uroAll, 'urinary research centers on') && str_contains($ingUro['cranberry']['what'], 'the compounds cranberry research centers on')
    && str_ends_with((string)product_outcome('UPW-UROBALANCE-60')['story']['h'], '†') && str_contains($page, 'str_ends_with($__sh, \'†\')'));
pc('UroBalance and the Story page: no night that keeps interrupting itself beside "the one bottle for it", and dandelion leaf credited with its EU monograph, never called a diuretic',
    !preg_match('/night that keeps|interrupting itself|diuretic/i', $uroAll)
    && $ingUro['dandelion']['what'] === "The common dandelion, eaten as a bitter green. A European Union herbal monograph recognizes the leaf's traditional use in increasing the amount of urine.",
    (string)(preg_match('/.{0,40}(night that keeps|interrupting itself|diuretic).{0,40}/i', $uroAll, $mm) ? $mm[0] : ''));
$onfire = product_outcome('UPW-ONFIRE-60');
$ino = $studies['inositol-26051494'] ?? [];
$homa = array_keys(array_filter($studies, static fn($s) => study_shown($s) && preg_match('/HOMA/i', (string)($s['found'] ?? '').' '.(string)($s['measured'] ?? ''))));
pc('OnFire (fix 4): the inositol card is off its page, and no shown study, on any page, names insulin from it or HOMA-IR',
    !in_array('inositol-26051494', (array)$onfire['science'], true) && !preg_match('/insulin|HOMA/i', (string)($ino['found'] ?? '').' '.(string)($ino['measured'] ?? '')) && !$homa, implode(', ', $homa));
$ing = require $root.'/database/seed/ingredients.php';
pc('kelp, bladderwrack and nori (fix 5): a plain "what" line, no iodine or thyroid claim (no iodine amount is printed)',
    !preg_match('/iodine|thyroid/i', json_encode([$ing['kelp'], $ing['bladderwrack'], $ing['nori']])) && $ing['kelp']['why'] === '' && $ing['bladderwrack']['why'] === '' && $ing['nori']['why'] === '');
$gluAll = $copy['text']['UPW-GLUCOSEMAX-60'].json_encode(product_outcome('UPW-GLUCOSEMAX-60'), JSON_UNESCAPED_UNICODE).$guideText('UPW-GLUCOSEMAX-60').$learnText('healthy-blood-sugar').$learnText('chromium').$learnText('gymnema').$learnText('alpha-lipoic-acid');
/* the outcome page's approved pitch (2026-12-08) lists the formula's outcomes after its ingredients, "with mulberry leaf,
   gymnema and benfotiamine, for steady sugar after meals, fewer cravings and steadier afternoons": that exact clause
   credits the formula, not gymnema, so it alone is set aside before the gymnema check; any other line that puts gymnema
   with sugar after meals still fails */
$gluFix6 = str_replace('with mulberry leaf, gymnema and benfotiamine, for steady sugar after meals, fewer cravings and steadier afternoons', '', $gluAll);
pc('GlucoseMax (fix 6): chromium in the EU register\'s words, never "the normal action of insulin"; no "sensitivity"; gymnema for the sweet tooth, never for sugar after meals or "in the gut"; the meal FAQ names mulberry only',
    !preg_match('/action of insulin|sensitivity|food in your stomach|gymnema[^."\n]*(after meals|sugar metabolism)|act in the gut|in the gut they|in the gut: white mulberry and gymnema/i', $gluFix6)
    && str_contains($gluAll, 'contributes to the maintenance of normal blood glucose levels') && str_contains($ing['gymnema']['why'], 'sweet tooth'),
    (string)(preg_match('/.{0,60}(action of insulin|sensitivity|food in your stomach|gymnema[^."\n]*(after meals|sugar metabolism)|act in the gut|in the gut they|in the gut: white mulberry and gymnema).{0,30}/i', $gluFix6, $mm) ? $mm[0] : ''));
$garlic = (string)($studies['aged-garlic-40084199']['found'] ?? '').$learnText('aged-garlic');
pc('aged garlic (fix 7): the athletes trial shows what its tables show, 11.8 watts at the lactate threshold and recovery 0.6 days sooner, never "raised VO2max" or arterial flexibility',
    !preg_match('/VO2 ?max|arterial flexibility/i', $garlic) && str_contains($garlic, '11.8 more watts') && str_contains($garlic, '0.6 days sooner'));
pc('CardioFlow (fix 8): bergamot is named as the label prints it, the polyphenolic fraction', $ing['citrus-bergamot']['name'] === 'Citrus bergamot polyphenolic fraction');
$detox = $copy['text']['UPW-MAXDETOX-60'];
pc('MaxDetox (fix 9): the Warnings print the label caution word for word, and nothing the label does not print',
    str_contains($detox, "## Warnings\n".supplement_facts('UPW-MAXDETOX-60')['caution'].' Keep out of the reach of children.') && !str_contains($detox, 'Stop use and consult'));
pc('MaxDetox (fix 9): prune is its own row with its own guide line, never under the probiotic, and the aloe line is MaxDetox\'s 200:1 leaf extract, not CellifeIQ\'s gel',
    $guideKey('UPW-MAXDETOX-60', 'Lactobacillus acidophilus') === 'acidophilus' && $guideKey('UPW-MAXDETOX-60', 'Prune Fruit Powder') === 'prune' && $guideKey('UPW-MAXDETOX-60', 'Aloe Vera Leaf (200:1 Extract)') === 'aloe-vera-leaf'
    && !preg_match('/inner leaf gel|polymannose/i', $guideText('UPW-MAXDETOX-60')) && product_label_ingredient_count('UPW-MAXDETOX-60') === 16 && $guideKey('UPW-CELLIFEIQ-60', 'Aloe Vera Extract') === 'aloe-vera');
pc('Thrive (fix 10): broccoli, dandelion root, blueberry, pomegranate and grape seed read as its label prints them; CellifeIQ keeps its own entries',
    $guideKey('UPW-THRIVE-60', 'Broccoli (floret & stalk)') === 'broccoli' && $guideKey('UPW-THRIVE-60', 'Dandelion Root') === 'dandelion-root' && $guideKey('UPW-THRIVE-60', 'Blueberry Fruit') === 'blueberry-fruit'
    && $guideKey('UPW-THRIVE-60', 'Pomegranate Fruit') === 'pomegranate-fruit' && $guideKey('UPW-THRIVE-60', 'Grape Seed') === 'grape-seed-whole' && !preg_match('/diuretic|sprout|extract/i', implode(' ', array_map(static fn($k) => json_encode($ing[$k]), ['broccoli', 'dandelion-root', 'blueberry-fruit', 'pomegranate-fruit', 'grape-seed-whole'])))
    && $guideKey('UPW-CELLIFEIQ-60', 'Sulforaphane (Broccoli Sprout Extract)') === 'sulforaphane' && $guideKey('UPW-CELLIFEIQ-60', 'Grape Seed Extract') === 'grape-seed' && $guideKey('UPW-CELLIFEIQ-60', 'Blueberry Extract') === 'blueberry');
pc('Thrive (fix 10): the overlap answer names more than zinc, D3 and chromium; LactoSpore® is credited with what its trial showed, not "reaches the gut alive" or named gut bacteria',
    str_contains(json_encode($learn, JSON_UNESCAPED_UNICODE), 'including zinc, vitamin D3, vitamin B6, vitamin C and chromium') && !str_contains(json_encode($learn, JSON_UNESCAPED_UNICODE), 'The overlaps are zinc, vitamin D3 and chromium')
    && !preg_match('/gut alive|Faecalibacterium|Ruminococcus|fullness and comfort after meals|survives stomach acid|germinate|healthy flora/i', $learnText('enzymes-probiotic')) && str_contains($learnText('enzymes-probiotic'), "main bacterial groups in balance")
    && str_contains($learnText('enzymes-probiotic'), 'In lab tests its spores held up to heat and simulated stomach acid better than common Lactobacillus strains.'));
/* fix 11: "Third-party lab tested" and every line like it stand only on a published report; each place the site can say it
   asks lab_tested_claim_ok() (or the product page's own published reports, $__labs) on the same line */
$ungated = [];
/* the comment lines that name the claim without printing it, by file and their opening words; nothing else is exempt */
$claimComments = ['product.php' => '<?php /* next to the price:', 'quality.php' => '<?php /* no "third-party lab tested" headline', 'standard.php' => '/* "Third-party lab tested" stands only on a published report', 'trust.php' => '/* May the site say "Third-party lab tested"'];
foreach (array_merge(glob($root.'/m/*.php') ?: [], glob($root.'/m/inc/*.php') ?: []) as $f) foreach (file($f) ?: [] as $i => $line) {
    if (!preg_match('/third-party(\s|<[^>]+>)*lab test|lab tested by|tested by an independent|third-party tested/i', $line)) continue;
    if (isset($claimComments[basename($f)]) && str_starts_with(ltrim($line), $claimComments[basename($f)])) continue;
    if (!preg_match('/lab_tested_claim_ok\(|\$__labs|\$labOk/', $line)) $ungated[] = basename($f).':'.($i + 1);
}
pc('fix 11: every "Third-party lab tested" line on the site waits for a published lab report', !$ungated, implode(', ', $ungated));
$trustSrc = (string)file_get_contents($root.'/m/inc/trust.php');
pc('fix 11: the helper reads only published reports, per bottle and for the range', str_contains($trustSrc, 'function lab_tested_claim_ok(?string $sku = null): bool')
    && str_contains($trustSrc, 'return trim($sku) !== \'\' && lab_reports_published($sku) !== [];') && !str_contains($trustSrc, 'return lab_report_count() > 0;')
    && str_contains($trustSrc, 'foreach (product_lineup() as $e) if (empty($covered[(string)$e[\'sku\']])) return false;'));
pc('fix 11: a product row with no SKU never borrows another bottle\'s report (lab_reports_published(\'\') is every report)',
    str_contains($page, '$__labs = $__labSku !== \'\' ? lab_reports_published($__labSku) : [];') && !str_contains($page, '$__labs = lab_reports_published((string)($p[\'sku\'] ?? \'\'));'));

echo $fails === 0 ? "\nPRODUCT COPY PASS\n" : "\n{$fails} PRODUCT COPY FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
