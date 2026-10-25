<?php
declare(strict_types=1);

/*
 * The owner, 25 October: "across this app it seems like you keep discounting us and discrediting us". Three blog posts
 * carried self-undercutting lines ("None of this is medicine", "Where we fall short, and say so", "the one line we
 * would rather were longer"). They are brought to database/seed/blog_posts.php, only where they still read exactly as
 * the previous seed (043 or 039) stored them; a post an operator has edited in Admin > Blog is left alone.
 */

return [
    'version' => '20261025_044',
    'description' => 'blog: three posts reworded with confidence (only posts still as last seeded)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_news')) return;
        $appRoot = dirname(__DIR__, 2);
        if (!function_exists('content_body_from_input')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_body_from_input')) return;
        $previous = [   /* sha256 of title, summary and stored body as last seeded */
            'glutathione-amount-matters' => '62b2dbbe564c77c254c92851a56a5c2c45db9f61641725c3427bbbfd9bcde5f5',
            'why-we-print-every-amount' => 'fb149f31f776b0b3169c43e62ed3b558c837fb3fc600a95de99d33a52695dda3',
            'what-is-in-onfire' => '3d14155e8bd5b01624a4c46fc495c59c23cd152d07a77149c2866aa6b8bd87f5',
        ];
        $posts = [];
        foreach ((array)require $appRoot.'/database/seed/blog_posts.php' as $p) $posts[(string)($p['slug'] ?? '')] = $p;
        $read = $db->prepare('SELECT title,summary,body_html FROM m_content_news WHERE slug=? LIMIT 1');
        $write = $db->prepare("UPDATE m_content_news SET title=?,summary=?,body_html=?,updated_by='migration:044',updated_at=NOW() WHERE slug=?");
        if (!$read || !$write) throw new RuntimeException('blog update could not be prepared: '.$db->error);
        foreach ($previous as $slug => $hash) {
            if (!isset($posts[$slug])) continue;
            $read->bind_param('s', $slug); $read->execute();
            $row = $read->get_result()->fetch_assoc();
            if (!$row || !hash_equals($hash, hash('sha256', $row['title']."\n".$row['summary']."\n".$row['body_html']))) continue;
            $p = $posts[$slug];
            $title = (string)$p['title']; $summary = (string)($p['summary'] ?? ''); $body = content_body_from_input((string)$p['body_html']);
            if ($body === '') continue;
            $write->bind_param('ssss', $title, $summary, $body, $slug);
            if (!$write->execute()) throw new RuntimeException('blog update failed: '.$slug.' '.$db->error);
        }
    },
];
