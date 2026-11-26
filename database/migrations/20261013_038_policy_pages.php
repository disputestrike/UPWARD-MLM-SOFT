<?php
declare(strict_types=1);

/*
 * The five policy pages a US supplement store carries beside the terms and the privacy policy, seeded once
 * from the built-in text so they can be edited in Admin > Content > Pages: Proposition 65, Your privacy
 * choices, Notice of financial incentive, Promotional details, Accessibility. A page that already exists
 * (an operator wrote it first) is left alone.
 */

return [
    'version' => '20261013_038',
    'description' => 'policy pages: Prop 65, privacy choices, financial incentive, promotions, accessibility',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_pages') || !migration_table_exists($db, 'm_content_page_versions')) return;
        $appRoot = dirname(__DIR__, 2);
        if (!function_exists('content_builtin_pages')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_builtin_pages')) return;
        $builtins = content_builtin_pages();
        $has = $db->prepare('SELECT 1 FROM m_content_pages WHERE slug=? LIMIT 1');
        $page = $db->prepare("INSERT INTO m_content_pages (slug,title,body_html,status,current_version,updated_by) VALUES (?,?,?,'published',1,?)");
        $ver = $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,1,?,?,?,'published',?,'Policy page, first version')");
        if (!$has || !$page || !$ver) throw new RuntimeException('policy pages could not be prepared');
        $by = 'policy-pages-038';
        foreach (['prop65', 'privacy-choices', 'financial-incentive', 'promotions', 'accessibility'] as $slug) {
            if (!isset($builtins[$slug])) continue;
            $has->bind_param('s', $slug); $has->execute();
            if ($has->get_result()->fetch_row()) continue;
            $title = (string)$builtins[$slug]['title']; $body = trim((string)$builtins[$slug]['body_html']);
            $page->bind_param('ssss', $slug, $title, $body, $by);
            if (!$page->execute()) throw new RuntimeException('policy page failed: '.$slug);
            $pageId = (int)$db->insert_id;
            $ver->bind_param('issss', $pageId, $slug, $title, $body, $by);
            if (!$ver->execute()) throw new RuntimeException('policy page version failed: '.$slug);
        }
    },
];
