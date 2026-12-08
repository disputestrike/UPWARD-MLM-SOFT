<?php
declare(strict_types=1);

/*
 * The live-copy fixes of 2026-12-08 carried into the blog (migration 20261208_096) against a real MySQL. Production holds
 * the posts as 065 wrote them; five of them still said what the product pages no longer say (gymnema for sugar
 * metabolism, chromium "the mineral insulin works with", the aged garlic trial's VO2max and arterial flexibility, night
 * trips and "not quite finishing" beside UroBalance, LactoSpore® "built to reach the gut alive"). The migration must give
 * each post still as seeded its new text, leave a post an operator edited alone, leave every other post, byline and
 * status as they were, and change nothing on a second run. Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/content.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function lp_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function lp_row(mysqli $db, string $slug): array { $st = $db->prepare('SELECT * FROM m_content_news WHERE slug=? LIMIT 1'); $st->bind_param('s', $slug); $st->execute(); return $st->get_result()->fetch_assoc() ?: []; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}

$file = __DIR__.'/../database/migrations/20261208_096_live_copy_posts.php';
$migration = require $file;
lp_check('migration 096 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261208_096' && str_starts_with(basename($file), '20261208_096_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);
lp_check('loading 096 defines no global variable (the digests sit inside a closure)', !array_key_exists('earlier', $GLOBALS));

$earlier = (array)$migration['earlier'];
$m065 = require __DIR__.'/../database/migrations/20261204_065_undiminished_posts.php';
$seed = []; foreach ((array)require __DIR__.'/../database/seed/blog_posts.php' as $p) $seed[(string)$p['slug']] = $p;
$digest = static fn(string $title, string $summary, string $body): string => hash('sha256', $title."\n".$summary."\n".$body);
$seedDigest = static fn(array $p): string => $digest((string)$p['title'], (string)($p['summary'] ?? ''), content_body_from_input((string)$p['body_html']));
$fixed = ['the-3pm-crash', 'blood-pressure-support-ingredients', 'urinary-comfort-after-40', 'do-you-need-a-multivitamin', 'what-is-in-onfire', 'thirty-day-routine'];
lp_check('096 covers the six posts that carried the removed claims, and only those', array_keys($earlier) === $fixed);
$missing = [];
foreach ($fixed as $slug) foreach ((array)($m065['earlier'][$slug] ?? []) as $h) if (!in_array($h, (array)$earlier[$slug], true)) $missing[] = $slug;
lp_check('every text 065 recognised for those posts is one 096 recognises too', !$missing, implode(',', $missing));
$own = array_values(array_filter($fixed, static fn($s) => in_array($seedDigest($seed[$s]), (array)$earlier[$s], true)));
lp_check('096 never lists the new seed text as one to replace (a second run must find nothing)', !$own, implode(',', $own));

/* the text 065 wrote, rebuilt from the seed: each sentence the fixes replaced, put back */
$was = [
    'the-3pm-crash' => [
        ['Gymnema, an Ayurvedic vine called gurmar, was studied for the sweet tooth.†', 'Gymnema has been used for centuries against sweet cravings and supports healthy sugar metabolism.†'],
        ['Chromium contributes to the maintenance of normal blood glucose levels.† Every one of them', 'Chromium is the mineral insulin works with. Every one of them'],
    ],
    'blood-pressure-support-ingredients' => [
        ['those on aged garlic extract held 11.8 more watts at their lactate threshold than the placebo group, and recovered from exercise 0.6 days sooner.†', 'aged garlic extract raised VO2max and lactate threshold and improved arterial flexibility versus placebo.†'],
    ],
    'urinary-comfort-after-40' => [
        ['Comfortable days, healthy flow and kidney support, for women and men. UroBalance pairs', 'Night trips and the feeling of not quite finishing are common after forty. UroBalance pairs'],
        ['<p>For women, urinary comfort means a urinary tract that stays comfortable through the day. For men past fifty, it also means looking after the prostate. Both are common, both are worth talking about, and both respond to good habits.</p>', '<p>Somewhere after forty the bathroom starts to run the schedule. One trip at night becomes two. A long drive needs planning. You go, and you are not sure you finished. Most men never mention it, and most of them could do something about it.</p>'],
        ['it supports prostate wellness.†</p>', 'it supports prostate wellness and normal urinary flow.†</p>'],
        ['Take your two capsules with breakfast or lunch, every day.</p>', 'Take it every day and keep a simple tally on your phone of nights interrupted per week, so you are tracking a number.</p>'],
        ['two capsules a day with breakfast or lunch. A new change', 'two capsules a day, and the tally. A new change'],
    ],
    'do-you-need-a-multivitamin' => [
        ['a spore-form probiotic. In lab tests its spores held up to heat and simulated stomach acid better than common Lactobacillus strains.</p>', 'a spore-form probiotic built to reach the gut alive.</p>'],
    ],
    'what-is-in-onfire' => [
        ['Niacin-bound chromium supports normal macronutrient metabolism and healthy blood sugar levels.†', 'The mineral insulin works with. It supports healthy sugar metabolism, which is the first thing a slow afternoon is about.†'],
    ],
    'thirty-day-routine' => [
        ['A number your doctor watches, or an afternoon that falls apart. Pick', 'A number your doctor watches, an afternoon that falls apart, a night that keeps interrupting itself. Pick'],
        ['Choose the measure before day one. The reading', 'Choose the measure before day one. Nights interrupted per week. The reading'],
    ],
];
$old = [];
foreach ($fixed as $slug) {
    $old[$slug] = [];
    $t = (string)$seed[$slug]['title']; $s = (string)($seed[$slug]['summary'] ?? ''); $b = content_body_from_input((string)$seed[$slug]['body_html']);
    foreach ($was[$slug] as [$new, $before]) { $s = str_replace($new, $before, $s, $n1); $b = str_replace($new, $before, $b, $n2); if ($n1 + $n2 !== 1) $old[$slug]['bad'] = true; }
    $old[$slug] += ['title' => $t, 'summary' => $s, 'body' => $b];
}
$rebuilt = array_values(array_filter($fixed, static fn($slug) => empty($old[$slug]['bad']) && in_array($digest($old[$slug]['title'], $old[$slug]['summary'], $old[$slug]['body']), (array)$earlier[$slug], true)));
lp_check('(fixture) the text 065 wrote is rebuilt exactly, and 096 recognises each one', $rebuilt === $fixed, implode(',', array_diff($fixed, $rebuilt)));

lp_check('m_content_news exists with its blog columns (migrations 021 and 039)', migration_table_exists($db, 'm_content_news') && migration_column_exists($db, 'm_content_news', 'read_minutes') && migration_column_exists($db, 'm_content_news', 'author'));
$present = array_values(array_filter($fixed, static fn($slug) => lp_row($GLOBALS['db'], $slug) !== []));
lp_check('(fixture) the migrations seeded all six posts', $present === $fixed, implode(',', $present));

$db->begin_transaction();
try {
    /* production: five posts read as 065 wrote them; the OnFire post was edited by the owner after that */
    $set = $db->prepare("UPDATE m_content_news SET title=?,summary=?,body_html=?,author='The Upward team',status='published',updated_by='migration:065' WHERE slug=?");
    foreach ($fixed as $slug) {
        $body = $old[$slug]['body'];
        if ($slug === 'what-is-in-onfire') $body .= '<p>The owner added this line in Admin.</p>';
        $set->bind_param('ssss', $old[$slug]['title'], $old[$slug]['summary'], $body, $slug);
        if (!$set->execute()) throw new RuntimeException('fixture failed: '.$db->error);
    }
    $db->query("UPDATE m_content_news SET author='Our own byline', status='draft' WHERE slug='urinary-comfort-after-40'");
    $untouched = ['tongkat-ali-vs-maca', 'how-much-nattokinase-per-day', 'what-is-in-onfire'];
    $before = []; foreach ($untouched as $slug) $before[$slug] = lp_row($db, $slug);

    $migration['up']($db);

    $now = []; foreach ($fixed as $slug) $now[$slug] = lp_row($db, $slug);
    $rewritten = ['the-3pm-crash', 'blood-pressure-support-ingredients', 'urinary-comfort-after-40', 'do-you-need-a-multivitamin', 'thirty-day-routine'];
    $atSeed = array_values(array_filter($rewritten,
        static fn($slug) => $digest((string)$now[$slug]['title'], (string)$now[$slug]['summary'], (string)$now[$slug]['body_html']) === $seedDigest($seed[$slug]) && $now[$slug]['updated_by'] === 'migration:096'));
    lp_check('the five posts still as 065 wrote them now read as the seed, marked migration:096', $atSeed === $rewritten, implode(',', $atSeed));
    $text = ''; foreach ($fixed as $slug) if ($slug !== 'what-is-in-onfire') $text .= $now[$slug]['title']."\n".$now[$slug]['summary']."\n".$now[$slug]['body_html']."\n";
    lp_check('the claims the fixes removed are gone from those posts (summary included, which the feed prints)',
        !preg_match('/VO2 ?max|arterial flexibility|insulin works with|sugar metabolism|night trips|trip at night|not quite finishing|not sure you finished|nights interrupted|night that keeps|the tally|gut alive|normal urinary flow/i', $text),
        (string)(preg_match('/.{0,40}(VO2 ?max|arterial flexibility|insulin works with|sugar metabolism|night trips|trip at night|not quite finishing|not sure you finished|nights interrupted|night that keeps|the tally|gut alive|normal urinary flow).{0,40}/i', $text, $mm) ? $mm[0] : ''));
    lp_check('the new lines are there: the sweet tooth, the EU chromium wording, 11.8 watts and 0.6 days, prostate wellness, the lab-tested spores',
        str_contains($text, 'studied for the sweet tooth') && str_contains($text, 'Chromium contributes to the maintenance of normal blood glucose levels') && str_contains($text, '11.8 more watts') && str_contains($text, '0.6 days sooner')
        && str_contains($text, 'Comfortable days, healthy flow and kidney support, for women and men.') && str_contains($text, 'simulated stomach acid'));
    $minutes = max(1, (int)ceil(str_word_count(strip_tags(content_body_from_input((string)$seed['the-3pm-crash']['body_html']))) / 200));
    lp_check('the reading time follows the new text', (int)$now['the-3pm-crash']['read_minutes'] === $minutes, $now['the-3pm-crash']['read_minutes'].' vs '.$minutes);
    lp_check('a byline and status the owner set are kept', $now['urinary-comfort-after-40']['author'] === 'Our own byline' && $now['urinary-comfort-after-40']['status'] === 'draft');
    $after = []; foreach ($untouched as $slug) $after[$slug] = lp_row($db, $slug);
    lp_check('the post the owner edited and the posts 096 does not cover are left exactly as they were', $after == $before, json_encode(array_keys(array_filter($untouched, static fn($s) => $after[$s] != $before[$s]))));

    /* a second run changes nothing */
    $snapshot = []; foreach ($fixed as $slug) $snapshot[$slug] = lp_row($db, $slug);
    $migration['up']($db);
    $again = []; foreach ($fixed as $slug) $again[$slug] = lp_row($db, $slug);
    lp_check('a second run changes nothing', $again == $snapshot);
} finally {
    $db->rollback();
}

echo $failures === 0 ? "\nLIVE COPY POSTS INTEGRATION PASS\n" : "\nLIVE COPY POSTS INTEGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
