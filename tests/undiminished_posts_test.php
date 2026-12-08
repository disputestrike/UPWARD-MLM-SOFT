<?php
declare(strict_types=1);

/*
 * The owner, 4 December 2026: "Stop diminishing this website in any way, form, and shape", with Seed, IM8 and UMZU as
 * the model, and no street address or place story anywhere. This checks the blog seed, the Learn articles and the
 * migration that brings live posts up to the seed (065):
 *  - the posts and articles lead with what the research found and carry none of the old hedges;
 *  - the rules that do not move: structure/function wording, weight loss only "as part of a diet and exercise
 *    program", the branded forms marked ® at first mention, glutathione "two ways" (never "three forms");
 *  - 065 changes a post only where it still reads as a seed or migration wrote it, and knows every earlier text.
 * Static: no database needed.
 */
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/facts.php';

$fails = 0;
function up(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$root = dirname(__DIR__);
$posts = (array)require $root.'/database/seed/blog_posts.php';
$learn = (array)require $root.'/database/seed/learn.php';
$m065 = require $root.'/database/migrations/20261204_065_undiminished_posts.php';
$leak = array_key_exists('earlier', $GLOBALS);
$m096 = require $root.'/database/migrations/20261208_096_live_copy_posts.php';
$leak096 = array_key_exists('earlier', $GLOBALS);

/* ---- migration 065 */
up('065 loads as a migration: version, a description that fits the 190-character column, and an up() step',
    is_array($m065) && ($m065['version'] ?? '') === '20261204_065' && strlen((string)($m065['description'] ?? '')) <= 190 && is_callable($m065['up'] ?? null),
    (string)strlen((string)($m065['description'] ?? '')));
$earlier = (array)($m065['earlier'] ?? []);
up('loading 065 defines no global variable (the digests sit inside a closure)', !$leak);
$missing = [];
foreach (['20261021_043_label_accurate_posts.php', '20261025_044_confident_posts.php'] as $old) {
    preg_match_all("~'([a-z0-9-]+)'\s*=>\s*'([0-9a-f]{64})'~", (string)file_get_contents($root.'/database/migrations/'.$old), $mm, PREG_SET_ORDER);
    foreach ($mm as $x) if (!in_array($x[2], (array)($earlier[$x[1]] ?? []), true)) $missing[] = $old.': '.$x[1];
}
up('every text 043 and 044 recognised is one 065 recognises too', !$missing, implode(' | ', $missing));
$slugs = array_map(static fn($p) => (string)$p['slug'], $posts);
sort($slugs); $known = array_map(static fn($k) => $k === 'why-we-print-every-amount' ? 'inside-our-formulas' : $k, array_keys($earlier)); sort($known);
up('065 knows every seeded post, and only those', $slugs === $known, implode(',', array_diff($slugs, $known)).' / '.implode(',', array_diff($known, $slugs)));
$unchanged = []; $sameAsBefore = [];
$e096 = (array)($m096['earlier'] ?? []);
foreach ($posts as $p) {
    /* the seed as 065 wrote it: for a post 096 has since moved on, the first text 096 lists (the seed before 096) */
    $h = isset($e096[$p['slug']]) ? (string)$e096[$p['slug']][0] : hash('sha256', $p['title']."\n".($p['summary'] ?? '')."\n".content_body_from_input((string)$p['body_html']));
    if (in_array($h, (array)($earlier[$p['slug'] === 'inside-our-formulas' ? 'why-we-print-every-amount' : $p['slug']] ?? []), true)) $unchanged[] = $p['slug'];
}
up('eleven posts are rewritten; only the thirty-day routine keeps its text (its byline changes)', $unchanged === ['thirty-day-routine'], implode(',', $unchanged));
$src065 = (string)file_get_contents($root.'/database/migrations/20261204_065_undiminished_posts.php');
up('065 leaves an operator\'s own words alone and is safe to run twice', str_contains($src065, 'if (!$isSeed && !$isEarlier) continue;') && str_contains($src065, 'if ($isEarlier && !$isSeed)') && str_contains($src065, 'updated_at=updated_at'));
up('065 republishes the blend post only if it is still the draft 052 left', str_contains($src065, "\$status === 'draft' && (string)\$row['updated_by'] === 'migration:052'"));

/* ---- migration 096: the live-copy fixes of 2026-12-08, carried into six posts */
up('096 loads as a migration: version, a description that fits the 190-character column, and an up() step; it defines no global variable',
    is_array($m096) && ($m096['version'] ?? '') === '20261208_096' && strlen((string)($m096['description'] ?? '')) <= 190 && is_callable($m096['up'] ?? null) && !$leak096);
$miss096 = []; $own096 = [];
foreach ($e096 as $slug => $list) foreach ((array)($earlier[$slug] ?? []) as $h) if (!in_array($h, (array)$list, true)) $miss096[] = $slug;
foreach ($posts as $p) if (isset($e096[$p['slug']]) && in_array(hash('sha256', $p['title']."\n".($p['summary'] ?? '')."\n".content_body_from_input((string)$p['body_html'])), (array)$e096[$p['slug']], true)) $own096[] = $p['slug'];
up('096 knows every text 065 knew for its six posts, and never lists a post\'s new seed text (a second run changes nothing)', count($e096) === 6 && !$miss096 && !$own096, implode(',', $miss096).' / '.implode(',', $own096));
$src096 = (string)file_get_contents($root.'/database/migrations/20261208_096_live_copy_posts.php');
up('096 leaves an operator\'s own words, bylines and status alone', str_contains($src096, 'if (!in_array($now, $earlier[$slug], true)) continue;') && !preg_match('/SET [^"]*\b(author|status)=/', $src096));

/* ---- the blog seed */
$disease = '/\b(cure|cures|treat|treats|treatment|prevent|prevents|disease|diabetes|hypertension|cancer|stroke|lowers? blood pressure|lowers? blood sugar|clinically proven|guaranteed)\b/i';
$bad = [];
foreach ($posts as $p) {
    if (mb_strlen((string)$p['title']) > 190) $bad[] = $p['slug'].': title over 190';
    if (mb_strlen((string)($p['summary'] ?? '')) > 400) $bad[] = $p['slug'].': summary over 400';
    if (($p['author'] ?? '') !== 'The Upward team') $bad[] = $p['slug'].': byline';
    if (preg_match($disease, strip_tags($p['title'].' '.$p['summary'].' '.$p['body_html']), $dm)) $bad[] = $p['slug'].': '.$dm[0];
}
up('every post fits its columns, carries the byline "The Upward team" and uses structure/function words only', !$bad, implode(' | ', $bad));
/* the live-copy fixes of 2026-12-08: what the product pages and the Learn guide lost, the posts lose too */
$lost = [];
foreach ($posts as $p) if (preg_match('/VO2 ?max|arterial flexibility|insulin works with|healthy sugar metabolism|night trips|trip at night|night that keeps|nights interrupted|not quite finishing|not sure you finished|gut alive|prostate wellness and normal urinary flow/i', strip_tags($p['title'].' '.$p['summary'].' '.$p['body_html']), $lm)) $lost[] = $p['slug'].': '.$lm[0];
up('no post says what the 2026-12-08 fixes removed: VO2max or arterial flexibility, chromium as "the mineral insulin works with", gymnema for sugar metabolism, night trips, "not finishing", LactoSpore® "built to reach the gut alive"', !$lost, implode(' | ', $lost));
$natto = array_values(array_filter($posts, static fn($p) => $p['slug'] === 'how-much-nattokinase-per-day'))[0] ?? [];
up('the nattokinase post still gives CardioFlow\'s printed 2,000 FU', str_contains((string)($natto['body_html'] ?? ''), '2,000 FU'));
$blend = array_values(array_filter($posts, static fn($p) => $p['slug'] === 'inside-our-formulas'))[0] ?? [];
up('the blend post celebrates how the formulas are built', ($blend['title'] ?? '') === 'Inside our formulas: every ingredient named' && stripos((string)$blend['body_html'], 'hides') === false);
up('m/blog.php falls back to the same byline', str_contains((string)file_get_contents($root.'/m/blog.php'), "'The Upward team'") && !str_contains((string)file_get_contents($root.'/m/blog.php'), 'The Upward label team'));

/* ---- the Learn articles */
$ingNoStudy = []; $oldHead = []; $deadFaq = [];
foreach ($learn as $slug => $a) {
    $heads = array_map(static fn($s) => (string)$s['h'], (array)($a['sections'] ?? []));
    if (in_array('What the research has looked at', $heads, true)) $oldHead[] = $slug;
    if (($a['kind'] ?? '') === 'ingredient' && (trim((string)($a['studied'] ?? '')) === '' || !in_array('What the research found', $heads, true))) $ingNoStudy[] = $slug;
    foreach ((array)($a['faq'] ?? []) as $q) if (!faq_shopper_ok((string)$q['q'], (string)$q['a'])) $deadFaq[] = $slug.': '.$q['q'];
}
up('every ingredient article has a "What the research found" section and a findings line beside its bottles', !$ingNoStudy, implode(',', $ingNoStudy));
up('no article keeps the old "What the research has looked at" heading', !$oldHead, implode(',', $oldHead));
up('no article carries a question the page would hide (medicines, conditions, hangovers, hay fever, monitors)', !$deadFaq, implode(' | ', $deadFaq));
$page = (string)file_get_contents($root.'/m/learn.php');
up('the Learn page prints every findings line, under "What the research found", with no filter that drops some', str_contains($page, '<b>What the research found.</b>') && !str_contains($page, 'not at this amount|') && !str_contains($page, 'The dose, in context.'));

/* ---- words: in every post and article, and on the blog and Learn pages */
$texts = [];
foreach ($posts as $p) $texts['post '.$p['slug']] = $p['title']."\n".$p['summary']."\n".$p['body_html'];
foreach ($learn as $slug => $a) {
    $t = $a['title']."\n".$a['summary'];
    foreach ((array)($a['sections'] ?? []) as $s) $t .= "\n".$s['h']."\n".$s['p'];
    $t .= "\n".($a['studied'] ?? '');
    foreach ((array)($a['faq'] ?? []) as $q) $t .= "\n".$q['q']."\n".$q['a'];
    $texts['learn '.$slug] = $t;
}
$pages = [];
foreach (['m/blog.php', 'm/learn.php', 'm/inc/learn.php'] as $f) $pages[$f] = (string)file_get_contents($root.'/'.$f);
$hedges = ['part of a blend', 'the label gives the blend', 'blend total', 'not a study of this bottle', 'single-ingredient study', 'about the amount in this bottle', 'studied separately',
    'results may vary', 'results vary', 'may help', 'limited evidence', 'small study', 'pilot', 'modest', 'the amount the studies used', 'below the studied', 'honest', 'thought to',
    'a fraction', 'three forms of glutathione', 'when to see a doctor', 'most searched', 'show the arithmetic', 'show the sums', 'show the totals', 'nothing dramatic',
    /* the reworded dose matches (a bottle's amount tied to a study's amount) */
    'amount behind', 'figure behind', 'gives exactly', 'carries exactly', 'number on our label', 'leading human studies used'];
$hits = [];
foreach ($texts + $pages as $where => $t) foreach ($hedges as $w) if (stripos($t, $w) !== false) $hits[] = $where.': '.$w;
up('no post, article or page hedges, apologises for a blend or argues against the bottle', !$hits, implode(' | ', $hits));
/* a study run in patients is never described in a post or article: each marked study's tell-tale detail stays out */
$patientTells = [18971533 => '86 adults', 27785095 => '79 North American', 32010328 => '21.6%', 36251526 => '14 randomized trials', 20018807 => 'three cups',
    26049866 => '124 men', 36862903 => '8.9 to 3.1', 23927572 => 'salivary IgA', 15056124 => '5 to 6%', 22858191 => '1.21 m/s'];
$told = [];
foreach ($texts as $where => $t) foreach ($patientTells as $pmid => $w) if (stripos($t, $w) !== false || str_contains($t, (string)$pmid)) $told[] = $where.': '.$pmid;
up('no post or article describes a study run in patients', !$told, implode(' | ', $told));
$voice = [];
foreach ($texts + $pages as $where => $t) {
    if (str_contains($t, "\u{2014}")) $voice[] = $where.': em dash';
    if (preg_match('/\b(unlock\w*|elevate[sd]?|revolutionary|game-changer|supercharg\w*|cutting-edge|harness\w*|holistic|clinically proven)\b/i', $t, $vm)) $voice[] = $where.': '.$vm[0];
}
up('the house voice: no em dashes and none of the banned words', !$voice, implode(' | ', $voice));
$place = [];
foreach ($texts + $pages as $where => $t) if (preg_match('/irving|texas|las colinas|75039|\bnigeria\w*/i', $t, $pm)) $place[] = $where.': '.$pm[0];
up('no street address, no place story', !$place, implode(' | ', $place));
$weight = [];
foreach ($texts as $where => $t) {
    foreach (preg_split('/(?<=[.!?†])\s+/', strip_tags($t)) as $sentence) {
        if (str_ends_with(trim($sentence), '?')) continue;   /* a question; its answer is checked as its own sentence */
        if (preg_match('/weight[- ]loss|lose weight/i', $sentence) && stripos($sentence, 'diet and exercise program') === false) $weight[] = $where.': '.mb_substr($sentence, 0, 80);
    }
}
up('weight loss is only ever "as part of a diet and exercise program"', !$weight, implode(' | ', $weight));
$marks = [];
foreach ($texts as $where => $t) {
    foreach (['Opitac', 'Emothion', 'TetraSOD', 'LactoSpore'] as $mk) {
        $at = strpos($t, $mk);
        if ($at !== false && substr($t, $at + strlen($mk), 2) !== '®') $marks[] = $where.': '.$mk;
    }
}
up('each branded form carries ® where a post or article first names it', !$marks, implode(' | ', $marks));
$cell = $learn['cellifeiq-story'] ?? [];
up('the CellifeIQ story: a synergistic formula, glutathione two ways, its branded forms named', str_contains($texts['learn cellifeiq-story'] ?? '', 'synergistic') && str_contains($texts['learn cellifeiq-story'] ?? '', 'two ways') && str_contains($texts['learn cellifeiq-story'] ?? '', 'TetraSOD®') && !str_contains($texts['learn cellifeiq-story'] ?? '', '$'));

echo $fails === 0 ? "\nUNDIMINISHED POSTS PASS\n" : "\n{$fails} UNDIMINISHED POSTS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
