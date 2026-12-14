<?php
declare(strict_types=1);

/*
 * The customer Smartship saving is for the United States only (owner, 14 December 2026: "the 10% off Smart Ship is on
 * the US side only ... Nigerian side don't see that"). The countries are the setting pricing.customer_smartship_countries
 * (Admin > Pricing; the United States while never saved), so nothing here changes a price.
 *
 * The Promotions policy said "The Smartship saving applies to every delivery" to every reader. Its built-in text
 * (m/inc/content.php) now names the saving and where it applies through the {{smartship_saving_line}} placeholder, worked
 * out from the saved percent and countries. The stored page is brought to that text only where it still reads exactly as
 * 046 left it (the sha256 below); a page an operator has edited in Admin > Content is left alone. The change writes a
 * version, like any other save. Safe to run again: the second run finds nothing to change.
 */

return [
    'version' => '20261214_097',
    'description' => 'Promotions policy: the customer Smartship saving named only where it applies (the United States)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_pages')) return;
        $appRoot = dirname(__DIR__, 2);
        if (!function_exists('content_builtin_pages')) require_once $appRoot.'/m/inc/content.php';
        if (!function_exists('content_builtin_pages')) return;
        $builtins = content_builtin_pages();
        if (!isset($builtins['promotions'])) return;
        $previous = '44b37fc2cc25eae471fdd0e7a218cd269a3b6bc1b2e8b18bb3e8c9e92b4977f3';   /* sha256 of the Promotions body as 046 wrote it */
        $read = $db->prepare("SELECT id,title,body_html,current_version FROM m_content_pages WHERE slug='promotions' LIMIT 1");
        $write = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by='migration:097' WHERE id=?");
        $hasVersions = migration_table_exists($db, 'm_content_page_versions');
        $version = $hasVersions ? $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,'promotions',?,?,'published','migration:097','Smartship saving named only where it applies')") : null;
        if (!$read || !$write || ($hasVersions && !$version)) throw new RuntimeException('promotions policy update could not be prepared: '.$db->error);
        if (!$read->execute()) throw new RuntimeException('promotions policy could not be read: '.$db->error);
        $row = $read->get_result()->fetch_assoc();
        if (!$row || !hash_equals($previous, hash('sha256', (string)$row['body_html']))) return;
        $body = trim((string)$builtins['promotions']['body_html']);
        if ($body === '' || $body === (string)$row['body_html']) return;
        $pageId = (int)$row['id']; $next = (int)$row['current_version'] + 1; $title = (string)$row['title'];
        $write->bind_param('sii', $body, $next, $pageId);
        if (!$write->execute()) throw new RuntimeException('promotions policy update failed: '.$db->error);
        if ($version) {
            $version->bind_param('iiss', $pageId, $next, $title, $body);
            if (!$version->execute()) throw new RuntimeException('promotions policy version failed: '.$db->error);
        }
    },
];
