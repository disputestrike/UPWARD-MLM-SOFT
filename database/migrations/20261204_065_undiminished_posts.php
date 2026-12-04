<?php
declare(strict_types=1);

/*
 * The owner, 4 December 2026: "Stop diminishing this website in any way, form, and shape", with Seed, IM8 and UMZU as
 * the model. Eleven of the twelve seeded blog posts carried hedges and caveats (a blend total explained away, "an
 * honest answer" that argued against the bottle, "nothing dramatic", dose-matching tests). They are brought to
 * database/seed/blog_posts.php, which now leads each post with what the research found. The post that argued against
 * proprietary blends ("why-we-print-every-amount", put back to draft by 052 for that reason) now celebrates how the
 * formulas are built, every ingredient named, and is published again if it is still the draft 052 left. Its old
 * address said "every amount", so it moves to inside-our-formulas (the seed's slug), unless that slug is taken.
 *
 * A post is changed only where it still reads exactly as a seed or migration wrote it: the digests below are
 * sha256(title."\n".summary."\n".stored body) of every earlier seed text (039 as first written, 043, 044, 052's
 * one-sentence cut, and the seed as it stood before this change), the stored body being content_body_from_input()
 * of the seed. A post an operator has edited in Admin > Blog is left alone. The seed's byline ("The Upward team")
 * replaces 039's default ("The Upward label team") on those posts. Safe to run again: the second run changes nothing.
 * The digests sit inside a closure so that loading this file defines no global variable.
 */

return (static function (): array {
    $earlier = [
        'how-much-nattokinase-per-day' => ['91e6b98d73db475ef434a904516135e05e114a2f4228338cff0e7f6060c5055e'],
        'the-3pm-crash' => ['dc983b4327347829fda11332eb968e02338fb87b0b054c0af0c4a88030789323'],
        'glutathione-amount-matters' => [
            '1568375ac883fe1903dadf54e8156db9a75d867489ea4939d27a41243d595389',   /* 039 */
            '62b2dbbe564c77c254c92851a56a5c2c45db9f61641725c3427bbbfd9bcde5f5',   /* 043 */
            '743dc947553e0618ef3c41d2a7187a43c27d90024448565a9dbf929503bb7493',   /* 044, and the seed before this change */
        ],
        'blood-pressure-support-ingredients' => ['a70523d1cf9525d9c3ca3561db64fd6ebe957d17f6822fda502b035d492807ee'],
        'urinary-comfort-after-40' => ['1daf6c47fec49f11e3adeefc493987aa0df43173917026f7270743a6127e9ccb'],
        'tongkat-ali-vs-maca' => ['9bd1f7a9a77260fc0fb52d9258b7fca2d8622c11cf24417d071ff7be29fc8f5c'],
        'seven-day-cleanse-that-fits-a-work-week' => ['31392cca1f52d1ee1380664ffef4ce762b486ec7bc439755ff1df2b23ef54678'],
        'do-you-need-a-multivitamin' => [
            'bc4b01c6a17201426c824435667fa772a8504b6632595ae705092a39b9861480',   /* 039 */
            '8fb5e93bcb00dc0f15e6b547eef58ce5656b5b25cfd21f5b60fdef0dc61db881',   /* 043, and the seed before this change */
        ],
        'what-is-in-onfire' => [
            '3d14155e8bd5b01624a4c46fc495c59c23cd152d07a77149c2866aa6b8bd87f5',   /* 039 */
            '48195eb949bf048ffbc51b22224397d053449dde1cc61b65207f751390b5a140',   /* 044, and the seed before this change */
        ],
        'read-a-supplement-facts-label' => [
            '2e84bc90c3cff9c55f8866729521b778dec0fa14d8dcc93e45d4913bacbaa043',   /* 039 */
            '71e57f1d4f9c53fc3b0439ee96f5cd209d5279daf80823dda0c9ff375407be92',   /* 039 less 052's sentence, and the seed before this change */
        ],
        'why-we-print-every-amount' => [
            '65c832a3356bb2ea683038e46a20027ea3281e1c023247098a0f39f64e919d70',   /* 039 */
            'fb149f31f776b0b3169c43e62ed3b558c837fb3fc600a95de99d33a52695dda3',   /* 043 */
            '910de68cae1582f5a9190f2bcc549a1fbdf591268677a7c2afd08e8b66c2b4cb',   /* 044, and the seed before this change */
        ],
        'thirty-day-routine' => ['0fc922fe054f8bbe1f0331b6cd1d17f297d366efc0bc86fc333978611a41f0ac'],   /* text unchanged; byline only */
    ];

    return [
        'version' => '20261204_065',
        'description' => 'blog: eleven posts lead with what the research found, no hedges; the blend post celebrates how the formulas are built and is published again (only posts still as seeded)',
        'earlier' => $earlier,
        'up' => static function (mysqli $db) use ($earlier): void {
            if (!migration_table_exists($db, 'm_content_news')) return;
            if (!migration_column_exists($db, 'm_content_news', 'author') || !migration_column_exists($db, 'm_content_news', 'read_minutes')) return;
            $appRoot = dirname(__DIR__, 2);
            if (!function_exists('content_body_from_input')) require_once $appRoot.'/m/inc/content.php';
            if (!function_exists('content_body_from_input')) return;
            $oldByline = 'The Upward label team';
            $read = $db->prepare('SELECT title,summary,body_html,status,updated_by,author FROM m_content_news WHERE slug=? LIMIT 1');
            $write = $db->prepare("UPDATE m_content_news SET title=?,summary=?,body_html=?,author=?,read_minutes=?,status=?,updated_by='migration:065',updated_at=NOW() WHERE slug=?");
            $touch = $db->prepare("UPDATE m_content_news SET author=?,status=?,updated_by='migration:065',updated_at=updated_at WHERE slug=?");
            $has = $db->prepare('SELECT 1 FROM m_content_news WHERE slug=? LIMIT 1');
            $rename = $db->prepare('UPDATE m_content_news SET slug=?,updated_at=updated_at WHERE slug=?');
            if (!$read || !$write || !$touch || !$has || !$rename) throw new RuntimeException('blog update could not be prepared: '.$db->error);
            $moved = ['inside-our-formulas' => 'why-we-print-every-amount'];   /* the seed's slug => the slug 039 stored */
            foreach ((array)require $appRoot.'/database/seed/blog_posts.php' as $p) {
                $slug = (string)($p['slug'] ?? '');
                $stored = $moved[$slug] ?? $slug;
                if ($slug === '' || !isset($earlier[$stored])) continue;
                $title = (string)$p['title']; $summary = (string)($p['summary'] ?? ''); $body = content_body_from_input((string)$p['body_html']);
                if ($body === '') continue;
                $read->bind_param('s', $stored); $read->execute();
                $row = $read->get_result()->fetch_assoc();
                if (!$row) continue;   /* never seeded here, or removed by an operator */
                $now = hash('sha256', $row['title']."\n".$row['summary']."\n".$row['body_html']);
                $isSeed = hash_equals(hash('sha256', $title."\n".$summary."\n".$body), $now);
                $isEarlier = in_array($now, $earlier[$stored], true);
                if (!$isSeed && !$isEarlier) continue;   /* an operator's own words */
                $author = (string)$row['author'] === $oldByline ? (string)($p['author'] ?? $oldByline) : (string)$row['author'];
                $status = (string)$row['status'];
                /* 052 drafted the old blend post for arguing against blends; the rewrite celebrates them, so it goes back up
                   unless someone has saved the post since */
                if ($stored === 'why-we-print-every-amount' && $status === 'draft' && (string)$row['updated_by'] === 'migration:052') $status = 'published';
                if ($isEarlier && !$isSeed) {
                    $minutes = max(1, (int)ceil(str_word_count(strip_tags($body)) / 200));
                    $write->bind_param('ssssiss', $title, $summary, $body, $author, $minutes, $status, $stored);
                    if (!$write->execute()) throw new RuntimeException('blog update failed: '.$slug.' '.$db->error);
                } elseif ($author !== (string)$row['author'] || $status !== (string)$row['status']) {
                    $touch->bind_param('sss', $author, $status, $stored);
                    if (!$touch->execute()) throw new RuntimeException('blog update failed: '.$slug.' '.$db->error);
                }
                if ($stored !== $slug) {
                    $has->bind_param('s', $slug); $has->execute();
                    if (!$has->get_result()->fetch_row()) {
                        $rename->bind_param('ss', $slug, $stored);
                        if (!$rename->execute()) throw new RuntimeException('blog rename failed: '.$slug.' '.$db->error);
                    }
                }
            }
        },
    ];
})();
