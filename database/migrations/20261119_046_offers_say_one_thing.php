<?php
declare(strict_types=1);

/*
 * Offers say one thing, and the engine does it (go-live audit 2026-11-12: #4, #22, #26, #27, #102, #143).
 *
 * 1. Smartship renews every 30 days, the number the site has always printed. The setting moves from 28 to 30 only
 *    where it is still 28 (an owner who chose another number keeps it), and existing Smartships take the 30-day step
 *    for their FOLLOWING renewals: next_run_at and next_ship are not touched, so every customer keeps the date they
 *    were given.
 * 2. The Promotions and Returns policy pages are brought to the built-in text (m/inc/content.php) only where they
 *    still read exactly as last seeded (the sha256 of the stored body); a page an operator has edited in
 *    Admin > Content is left alone. Each change writes a version, like any other save. The Shipping policy needs no
 *    change here: its free-shipping sentence is the {{free_shipping_line}} placeholder, reworded in the code.
 */

return [
    'version' => '20261119_046',
    'description' => 'offers: Smartship every 30 days; Promotions and Returns policies match what the bag does',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_settings')) {
            if (!$db->query("UPDATE m_settings SET value_json='30',updated_by='migration-20261119_046' WHERE setting_key='smartship.interval_days' AND value_json IN ('28','\"28\"')")) {
                throw new RuntimeException('smartship interval setting could not be updated: '.$db->error);
            }
        }
        if (migration_table_exists($db, 'm_subscriptions') && migration_column_exists($db, 'm_subscriptions', 'interval_days')) {
            /* the interval only; the next date each customer was given stays as it is */
            if (!$db->query('UPDATE m_subscriptions SET interval_days=30 WHERE interval_days=28')) {
                throw new RuntimeException('smartship intervals could not be updated: '.$db->error);
            }
        }

        if (!migration_table_exists($db, 'm_content_pages')) return;
        $appRoot = dirname(__DIR__, 2);
        if (!function_exists('content_builtin_pages')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_builtin_pages')) return;
        $builtins = content_builtin_pages();
        $previous = [   /* sha256 of the stored body as last seeded (038 for promotions, 029 for returns) */
            'promotions' => '28553965d215d84797c44d419e64f1fcb1423c7139597a99cc7e0a20e4e54e8b',
            'returns' => 'fd3ab54c1129931fc924b6e6d4173c5523846863190c857df6f8eabb895141c3',
        ];
        $read = $db->prepare('SELECT id,title,body_html,current_version FROM m_content_pages WHERE slug=? LIMIT 1');
        $write = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by='migration:046' WHERE id=?");
        $hasVersions = migration_table_exists($db, 'm_content_page_versions');
        $version = $hasVersions ? $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,?,?,?,'published','migration:046','Offers say one thing')") : null;
        if (!$read || !$write || ($hasVersions && !$version)) throw new RuntimeException('policy update could not be prepared: '.$db->error);
        foreach ($previous as $slug => $hash) {
            if (!isset($builtins[$slug])) continue;
            $read->bind_param('s', $slug); $read->execute();
            $row = $read->get_result()->fetch_assoc();
            if (!$row || !hash_equals($hash, hash('sha256', (string)$row['body_html']))) continue;
            $body = trim((string)$builtins[$slug]['body_html']);
            if ($body === '' || $body === (string)$row['body_html']) continue;
            $pageId = (int)$row['id']; $next = (int)$row['current_version'] + 1; $title = (string)$row['title'];
            $write->bind_param('sii', $body, $next, $pageId);
            if (!$write->execute()) throw new RuntimeException('policy update failed: '.$slug.' '.$db->error);
            if ($version) {
                $version->bind_param('iisss', $pageId, $next, $slug, $title, $body);
                if (!$version->execute()) throw new RuntimeException('policy version failed: '.$slug.' '.$db->error);
            }
        }
    },
];
