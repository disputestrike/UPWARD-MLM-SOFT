<?php
declare(strict_types=1);

/*
 * The blog. Posts (m_content_news, written in Admin > Content > Blog posts) gain a category, an author line, a
 * picture, the bottle the post is about and a reading time, and the first twelve posts are seeded from
 * database/seed/blog_posts.php. A post whose slug already exists (an operator wrote it first) is left alone.
 */

return [
    'version' => '20261013_039',
    'description' => 'blog: category, author, picture, bottle and reading time on posts; the first twelve posts',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_news')) return;
        $columns = [];
        $r = $db->query('SHOW COLUMNS FROM m_content_news');
        while ($r && ($row = $r->fetch_assoc())) $columns[(string)$row['Field']] = true;
        foreach ([
            'category' => "VARCHAR(40) NOT NULL DEFAULT ''",
            'author' => "VARCHAR(80) NOT NULL DEFAULT ''",
            'image' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'product_sku' => "VARCHAR(40) NOT NULL DEFAULT ''",
            'read_minutes' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
        ] as $column => $definition) {
            if (isset($columns[$column])) continue;
            if (!$db->query("ALTER TABLE m_content_news ADD COLUMN `{$column}` {$definition}")) throw new RuntimeException('blog column failed: '.$column.' '.$db->error);
        }
        $idx = $db->query("SHOW INDEX FROM m_content_news WHERE Key_name='idx_news_category'");
        if ($idx && $idx->num_rows === 0) $db->query('ALTER TABLE m_content_news ADD INDEX idx_news_category (category, published_at)');

        $appRoot = dirname(__DIR__, 2);
        $seedFile = $appRoot.'/database/seed/blog_posts.php';
        if (!is_file($seedFile)) return;
        if (!function_exists('content_body_from_input')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_body_from_input')) return;
        $posts = (array)require $seedFile;
        $has = $db->prepare('SELECT 1 FROM m_content_news WHERE slug=? LIMIT 1');
        /* created/updated carry the publish date, so a seeded post does not show "Updated" on the day it was seeded */
        $ins = $db->prepare("INSERT INTO m_content_news (slug,title,summary,body_html,status,published_at,updated_by,category,author,image,product_sku,read_minutes,created_at,updated_at) VALUES (?,?,?,?,'published',?,?,?,?,?,?,?,?,?)");
        if (!$has || !$ins) throw new RuntimeException('blog seed could not be prepared');
        $by = 'blog-seed-039';
        foreach ($posts as $post) {
            $slug = (string)($post['slug'] ?? ''); if ($slug === '') continue;
            $has->bind_param('s', $slug); $has->execute();
            if ($has->get_result()->fetch_row()) continue;
            $body = content_body_from_input((string)($post['body_html'] ?? ''));
            if ($body === '') continue;
            $title = (string)$post['title']; $summary = (string)($post['summary'] ?? ''); $at = (string)($post['published_at'] ?? date('Y-m-d H:i:s'));
            $category = (string)($post['category'] ?? ''); $author = (string)($post['author'] ?? 'The Upward label team'); $image = (string)($post['image'] ?? ''); $sku = (string)($post['product_sku'] ?? '');
            $minutes = max(1, (int)ceil(str_word_count(strip_tags($body)) / 200));
            $ins->bind_param('ssssssssssiss', $slug, $title, $summary, $body, $at, $by, $category, $author, $image, $sku, $minutes, $at, $at);
            if (!$ins->execute()) throw new RuntimeException('blog seed failed: '.$slug.' '.$db->error);
        }
    },
];
