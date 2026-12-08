<?php
declare(strict_types=1);

/*
 * The live-copy fixes the owner approved on 2026-12-08 ("all approved - proceed"), carried into the six blog posts that
 * still said what the product pages no longer say. The posts live in m_content_news, so the seed alone never reaches
 * them (039 inserts a post once; 043, 044 and 065 bring a post up to the seed only where it still reads as seeded):
 *   - the-3pm-crash: gymnema credited with the sweet tooth, never "healthy sugar metabolism"; chromium in the EU register's
 *     words, never "the mineral insulin works with";
 *   - blood-pressure-support-ingredients: the aged garlic athletes trial says what its tables show (11.8 more watts at
 *     the lactate threshold, recovery 0.6 days sooner), never "raised VO2max" or "improved arterial flexibility";
 *   - urinary-comfort-after-40: no night trips, no "not quite finishing", no tally of interrupted nights; the opening is
 *     the approved Learn guide paragraph, and pumpkin seed is credited with prostate wellness only;
 *   - do-you-need-a-multivitamin: LactoSpore® credited with what its lab test showed, never "built to reach the gut alive";
 *   - what-is-in-onfire: chromium in the approved OnFire wording, never "the mineral insulin works with";
 *   - thirty-day-routine: no "night that keeps interrupting itself" beside "pick the bottle built for that job", and no
 *     "nights interrupted per week" as the way to judge a bottle (the same pairing the Learn guide lost).
 * The new text is database/seed/blog_posts.php, as 065 reads it.
 *
 * A post is changed only where it still reads exactly as a seed or migration wrote it: the digests below are
 * sha256(title."\n".summary."\n".stored body) of the seed as it stood before this change (the text 065 wrote) and of every
 * earlier text 065 itself recognised, the stored body being content_body_from_input() of the seed. A post an operator
 * has edited in Admin > Blog is left alone, and its byline, status and dates are never touched. Safe to run again: the
 * second run finds every post already at the seed and changes nothing. The digests sit inside a closure so that loading
 * this file defines no global variable.
 */

return (static function (): array {
    $earlier = [
        'the-3pm-crash' => [
            '20f89a00cc03b82cd8944e4f8ce96cb46f1e91d61ccf50128aa9adcaa2bfbde7',   /* 065, and the seed before this change */
            'dc983b4327347829fda11332eb968e02338fb87b0b054c0af0c4a88030789323',   /* 039 */
        ],
        'blood-pressure-support-ingredients' => [
            'c9869ed0cc85b2976729070f8f718d73f17d3e35f0659c1146eb775dd1d6368b',   /* 065, and the seed before this change */
            'a70523d1cf9525d9c3ca3561db64fd6ebe957d17f6822fda502b035d492807ee',   /* 039 */
        ],
        'urinary-comfort-after-40' => [
            '4548445d1c83c55d6da9f146943fed28905730f01db269106617ab5b29a55f1d',   /* 065, and the seed before this change */
            '1daf6c47fec49f11e3adeefc493987aa0df43173917026f7270743a6127e9ccb',   /* 039 */
        ],
        'do-you-need-a-multivitamin' => [
            '98765f87203e187aafb1db076998d660c429f9c6db9d283f7e7ce02c93680714',   /* 065, and the seed before this change */
            'bc4b01c6a17201426c824435667fa772a8504b6632595ae705092a39b9861480',   /* 039 */
            '8fb5e93bcb00dc0f15e6b547eef58ce5656b5b25cfd21f5b60fdef0dc61db881',   /* 043 */
        ],
        'what-is-in-onfire' => [
            'c45fe24655bf9fcb120d54aa6e8418d786e4c4ef824960f41994442843c4dbf8',   /* 065, and the seed before this change */
            '3d14155e8bd5b01624a4c46fc495c59c23cd152d07a77149c2866aa6b8bd87f5',   /* 039 */
            '48195eb949bf048ffbc51b22224397d053449dde1cc61b65207f751390b5a140',   /* 044 */
        ],
        'thirty-day-routine' => [
            '0fc922fe054f8bbe1f0331b6cd1d17f297d366efc0bc86fc333978611a41f0ac',   /* 039, 065, and the seed before this change */
        ],
    ];

    return [
        'version' => '20261208_096',
        'description' => 'blog: six posts lose the claims the 2026-12-08 live-copy fixes removed (gymnema, chromium, aged garlic, night trips, LactoSpore), only posts still as seeded',
        'earlier' => $earlier,
        'up' => static function (mysqli $db) use ($earlier): void {
            if (!migration_table_exists($db, 'm_content_news')) return;
            if (!migration_column_exists($db, 'm_content_news', 'read_minutes')) return;
            $appRoot = dirname(__DIR__, 2);
            if (!function_exists('content_body_from_input')) require_once $appRoot.'/m/inc/content.php';
            if (!function_exists('content_body_from_input')) return;
            $read = $db->prepare('SELECT title,summary,body_html FROM m_content_news WHERE slug=? LIMIT 1');
            $write = $db->prepare("UPDATE m_content_news SET title=?,summary=?,body_html=?,read_minutes=?,updated_by='migration:096',updated_at=NOW() WHERE slug=?");
            if (!$read || !$write) throw new RuntimeException('blog update could not be prepared: '.$db->error);
            foreach ((array)require $appRoot.'/database/seed/blog_posts.php' as $p) {
                $slug = (string)($p['slug'] ?? '');
                if ($slug === '' || !isset($earlier[$slug])) continue;
                $title = (string)$p['title']; $summary = (string)($p['summary'] ?? ''); $body = content_body_from_input((string)$p['body_html']);
                if ($body === '') continue;
                $read->bind_param('s', $slug); $read->execute();
                $row = $read->get_result()->fetch_assoc();
                if (!$row) continue;   /* never seeded here, or removed by an operator */
                $now = hash('sha256', $row['title']."\n".$row['summary']."\n".$row['body_html']);
                if (hash_equals(hash('sha256', $title."\n".$summary."\n".$body), $now)) continue;   /* already the seed */
                if (!in_array($now, $earlier[$slug], true)) continue;   /* an operator's own words */
                $minutes = max(1, (int)ceil(str_word_count(strip_tags($body)) / 200));
                $write->bind_param('sssis', $title, $summary, $body, $minutes, $slug);
                if (!$write->execute()) throw new RuntimeException('blog update failed: '.$slug.' '.$db->error);
            }
        },
    ];
})();
