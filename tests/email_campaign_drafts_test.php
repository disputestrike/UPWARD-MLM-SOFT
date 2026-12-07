<?php
declare(strict_types=1);

/*
 * The holiday campaign drafts that migration 093 seeds, checked without a database: every {product:SLUG} names a
 * product in product_lineup(), every suggested send time is a real date with the weekday it claims, every holiday date
 * the copy states is the one the calendar gives (worked out here with PHP date math, never typed in), each suggestion
 * comes before its holiday, and the copy follows the house rules (no long dashes, no Brand Partner words, no disease
 * words, every merge tag one the campaign engine knows, a block tag on its own line).
 */
$fails = 0;
function ecd(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$root = dirname(__DIR__);
$source = str_replace("\r\n", "\n", (string)file_get_contents($root.'/database/migrations/20261206_093_email_campaigns.php'));
ecd('migration 093 is there to read', $source !== '');

/* the drafts: each starts with ['slug', 'name', 'suggested', subject, preheader, eyebrow, heading, body, hero, label, url, bundle, required] */
preg_match('/\$drafts = \[(.*?)\n        \];/s', $source, $block);
$tokens = token_get_all('<?php '.($block[1] ?? ''));
$drafts = []; $current = null; $depth = 0;
foreach ($tokens as $t) {
    if ($t === '[') { $depth++; if ($depth === 1) $current = []; continue; }
    if ($t === ']') { if ($depth === 1 && $current !== null) $drafts[$current[0]] = $current; $depth--; continue; }
    if ($depth === 1 && is_array($t) && $t[0] === T_CONSTANT_ENCAPSED_STRING) {
        $raw = $t[1];
        $current[] = $raw[0] === '"' ? stripcslashes(substr($raw, 1, -1)) : str_replace(["\\'", '\\\\'], ["'", '\\'], substr($raw, 1, -1));
    }
}
$expected = ['trio_launch', 'trio_mid', 'trio_last', 'new_year', 'valentines', 'mothers_day', 'fathers_day', 'black_friday', 'cyber_monday'];
ecd('the nine drafts are seeded', array_keys($drafts) === $expected, implode(',', array_keys($drafts)));

/* every product a draft shows is in the line */
$lib = (string)file_get_contents($root.'/m/inc/lib.php');
preg_match('/function product_lineup\(\)\{(.*?)\n\}/s', $lib, $lineup);
preg_match_all("/'slug'=>'([a-z0-9]+)'/", $lineup[1] ?? '', $slugs);
$slugs = $slugs[1];
$missing = [];
foreach ($drafts as $slug => $d) {
    preg_match_all('/\{product:([a-z0-9_-]+)\}/', implode("\n", $d), $m);
    foreach ($m[1] as $p) if (!in_array($p, $slugs, true)) $missing[] = $slug.':'.$p;
}
ecd('every {product:SLUG} in the drafts is a product in product_lineup()', count($slugs) >= 9 && !$missing, implode(', ', $missing));

/* every suggested time is a real moment with the weekday it names */
$chicago = new DateTimeZone('America/Chicago');
$suggested = []; $bad = [];
foreach ($drafts as $slug => $d) {
    $text = (string)($d[2] ?? '');
    $at = DateTimeImmutable::createFromFormat('D, M j, Y, g:i A', preg_replace('/ CT$/', '', $text), $chicago);
    if (!$at || $at->format('D, M j, Y, g:i A').' CT' !== $text) { $bad[] = $slug.': '.$text; continue; }
    $suggested[$slug] = $at;
}
ecd('every suggested send time is a real date and time with the right weekday', !$bad && count($suggested) === 9, implode('; ', $bad));

/* the holidays, from the calendar */
$day = static fn(string $words): DateTimeImmutable => new DateTimeImmutable($words, $chicago);
$christmas = $day('2026-12-25');
$valentines = $day('2027-02-14');
$mothers = $day('second sunday of may 2027');
$fathers = $day('third sunday of june 2027');
$thanksgiving = $day('fourth thursday of november 2027');
$blackFriday = $thanksgiving->modify('+1 day');
$cyberMonday = $thanksgiving->modify('+4 days');
ecd('Christmas 2026 is a Friday', $christmas->format('D') === 'Fri');
ecd("Valentine's Day 2027 is Sunday, Feb 14", $valentines->format('l, M j') === 'Sunday, Feb 14');
ecd("Mother's Day 2027 is Sunday, May 9", $mothers->format('l, M j') === 'Sunday, May 9', $mothers->format('l, M j'));
ecd("Father's Day 2027 is Sunday, June 20", $fathers->format('l, F j') === 'Sunday, June 20', $fathers->format('l, F j'));
ecd('Black Friday 2027 is Friday, Nov 26 and Cyber Monday is Monday, Nov 29', $blackFriday->format('l, M j') === 'Friday, Nov 26' && $cyberMonday->format('l, M j') === 'Monday, Nov 29',
    $blackFriday->format('l, M j').' / '.$cyberMonday->format('l, M j'));

/* the copy states those dates, and each suggestion is before (or on) its day */
$all = static fn(string $slug): string => implode("\n", $drafts[$slug] ?? []);
ecd("the Valentine's draft says Sunday, Feb 14 and is suggested before it", strpos($all('valentines'), 'Sunday, Feb 14') !== false && $suggested['valentines'] < $valentines);
ecd("the Mother's Day draft says Sunday, May 9 and is suggested before it", strpos($all('mothers_day'), 'Sunday, May 9') !== false && $suggested['mothers_day'] < $mothers);
ecd("the Father's Day draft says Sunday, June 20 and is suggested before it", strpos($all('fathers_day'), 'Sunday, June 20') !== false && $suggested['fathers_day'] < $fathers);
ecd('the Black Friday and Cyber Monday drafts are suggested on those days', $suggested['black_friday']->format('Y-m-d') === $blackFriday->format('Y-m-d') && $suggested['cyber_monday']->format('Y-m-d') === $cyberMonday->format('Y-m-d'));
ecd('the last Christmas Trio draft is suggested on Christmas morning, and the Trio drafts run in order', $suggested['trio_last']->format('Y-m-d H:i') === '2026-12-25 08:00'
    && $suggested['trio_launch'] < $suggested['trio_mid'] && $suggested['trio_mid'] < $suggested['trio_last']);
ecd('the new year draft is suggested in the first week of January 2027', $suggested['new_year']->format('Y-m') === '2027-01' && (int)$suggested['new_year']->format('j') <= 7);

/* house rules */
$known = '/^(first|code|promo_line|pct|ends|days_left|routine_line|bundle_url|goal_grid|trio_cards|product:[a-z0-9_-]+)$/';
$problems = [];
foreach ($drafts as $slug => $d) {
    $words = array_slice($d, 3, 5);   /* subject, preheader, eyebrow, heading, body */
    $words[] = (string)($d[9] ?? '');   /* button label */
    $text = implode("\n", $words);
    if (preg_match('/\x{2014}|\x{2013}|&mdash;|&ndash;/u', $text)) $problems[] = $slug.': a long dash';
    if (preg_match('/\b(brand partners?|compensation|income|downline|sponsor\w*)\b/i', $text, $m)) $problems[] = $slug.': '.$m[1];
    if (preg_match('/\b(cur(?:e|es|ed|ing)|treat\w*|prevent\w*|diagnos\w*)\b/i', $text, $m)) $problems[] = $slug.': '.$m[1];
    if (preg_match('/\b(thrilled|elevate[sd]?|unlock(s|ed|ing)?|journey|game-changer|dive in|supercharge[sd]?)\b/i', $text, $m)) $problems[] = $slug.': '.$m[1];
    preg_match_all('/\{([^{}]*)\}/', implode("\n", array_slice($d, 3)), $tags);
    foreach ($tags[1] as $tag) if (!preg_match($known, $tag)) $problems[] = $slug.': unknown tag {'.$tag.'}';
    foreach (preg_split('/\n\s*\n/', (string)($d[7] ?? '')) as $para) {
        if (preg_match('/\{(goal_grid|trio_cards|product:[a-z0-9_-]+)\}/', $para) && !preg_match('/^(\s*\{(goal_grid|trio_cards|product:[a-z0-9_-]+)\}\s*)+$/', $para)) $problems[] = $slug.': a block tag shares a line with words';
    }
    if (mb_strlen((string)$d[3]) > 78) $problems[] = $slug.': subject over 78 characters';
}
ecd('the drafts follow the house rules (no long dash, no Brand Partner or disease words, no filler, known tags, block tags alone, short subjects)', !$problems, implode('; ', $problems));
ecd('the drafts are seeded as drafts with no send time', strpos($source, "VALUES (?,?,'draft',") !== false && strpos($source, ",NULL,'America/Chicago'") !== false);

echo $fails === 0 ? "\nEMAIL CAMPAIGN DRAFTS PASS\n" : "\n{$fails} EMAIL CAMPAIGN DRAFTS FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
