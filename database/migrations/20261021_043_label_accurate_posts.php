<?php
declare(strict_types=1);

/*
 * Three blog posts said more than the labels do (owner-approved accuracy fixes, 2026-10-21): CellifeIQ was described as
 * printing every amount with no blend lines and as carrying "three forms" of glutathione, and Thrive as printing every
 * amount, while CellifeIQ carries two blends and Thrive two. The posts are brought to database/seed/blog_posts.php, but
 * only where they still read exactly as first seeded: a post an operator has edited in Admin > Blog is left alone.
 * The body is compared and written the way 039 stored it (content_body_from_input).
 */

return [
    'version' => '20261021_043',
    'description' => 'blog: three posts corrected to what the labels print (only posts still as first seeded)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_news')) return;
        $appRoot = dirname(__DIR__, 2);
        if (!function_exists('content_body_from_input')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_body_from_input')) return;
        $seeded = [   /* sha256 of title, summary and stored body as first seeded */
            'glutathione-amount-matters' => '1568375ac883fe1903dadf54e8156db9a75d867489ea4939d27a41243d595389',
            'why-we-print-every-amount' => '65c832a3356bb2ea683038e46a20027ea3281e1c023247098a0f39f64e919d70',
            'do-you-need-a-multivitamin' => 'bc4b01c6a17201426c824435667fa772a8504b6632595ae705092a39b9861480',
        ];
        $posts = [];
        foreach ((array)require $appRoot.'/database/seed/blog_posts.php' as $p) $posts[(string)($p['slug'] ?? '')] = $p;
        $read = $db->prepare('SELECT title,summary,body_html FROM m_content_news WHERE slug=? LIMIT 1');
        $write = $db->prepare("UPDATE m_content_news SET title=?,summary=?,body_html=?,updated_by='migration:043',updated_at=NOW() WHERE slug=?");
        if (!$read || !$write) throw new RuntimeException('blog correction could not be prepared: '.$db->error);
        foreach ($seeded as $slug => $hash) {
            if (!isset($posts[$slug])) continue;
            $read->bind_param('s', $slug); $read->execute();
            $row = $read->get_result()->fetch_assoc();
            if (!$row || !hash_equals($hash, hash('sha256', $row['title']."\n".$row['summary']."\n".$row['body_html']))) continue;
            $p = $posts[$slug];
            $title = (string)$p['title']; $summary = (string)($p['summary'] ?? ''); $body = content_body_from_input((string)$p['body_html']);
            if ($body === '') continue;
            $write->bind_param('ssss', $title, $summary, $body, $slug);
            if (!$write->execute()) throw new RuntimeException('blog correction failed: '.$slug.' '.$db->error);
        }
    },
];
