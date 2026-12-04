<?php
declare(strict_types=1);

/*
 * The street address comes off the website (owner, 2026-12-04). Seed, IM8 and UMZU show no address on their pages: a
 * contact form, an email and a phone. The Privacy Policy and the Terms of Service ended with a contact line that
 * printed the company address ({{address}}); each now points to the support email and the contact form, as the
 * built-in text in m/inc/content.php does. The Privacy Policy's payment line loses its em dash the same way.
 *
 * A page is changed only where it still carries the exact contact line migration 021 wrote (055 kept the same line
 * in the Terms), so a page an operator has rewritten is left alone; content_render() prints no address for an
 * {{address}} left anywhere else. Each change writes a version, like any other save. The address itself stays in Site
 * settings: transactional and marketing emails still print it, as CAN-SPAM asks. Safe to run again: the second run
 * finds nothing to change.
 */

return [
    'version' => '20261204_066',
    'description' => 'no street address on the website: the Privacy and Terms contact lines point to the support email and the contact form',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_content_pages')) return;
        $lines = [
            'privacy' => [
                ['<p>{{legal_name}}, {{address}} — <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>',
                 '<p>Questions about this policy or your information: email <a href="mailto:{{support_email}}">{{support_email}}</a> or use the <a href="/m/contact.php">contact form</a>.</p>'],
                ['<li><b>Payment:</b> processed by our PCI-compliant payment providers — we never see or store your full card number.</li>',
                 '<li><b>Payment:</b> processed by our PCI-compliant payment providers. We never see or store your full card number.</li>'],
            ],
            'terms' => [
                ['<p><a href="mailto:{{support_email}}">{{support_email}}</a> · {{address}}.</p>',
                 '<p>Email <a href="mailto:{{support_email}}">{{support_email}}</a> or use the <a href="/m/contact.php">contact form</a>.</p>'],
            ],
        ];
        $hasVersions = migration_table_exists($db, 'm_content_page_versions');
        $read = $db->prepare('SELECT id,title,body_html,status,current_version FROM m_content_pages WHERE slug=? LIMIT 1');
        $write = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by='migration:066' WHERE id=?");
        $version = $hasVersions ? $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,?,?,?,?,'migration:066','No street address on the website')") : null;
        if (!$read || !$write || ($hasVersions && !$version)) throw new RuntimeException('policy update could not be prepared: '.$db->error);
        foreach ($lines as $slug => $pairs) {
            $read->bind_param('s', $slug); $read->execute();
            $row = $read->get_result()->fetch_assoc();
            if (!$row) continue;
            $body = (string)$row['body_html'];
            foreach ($pairs as [$from, $to]) $body = str_replace($from, $to, $body);
            if ($body === (string)$row['body_html']) continue;
            $pageId = (int)$row['id']; $next = (int)$row['current_version'] + 1;
            $title = (string)$row['title']; $status = (string)$row['status'];
            $db->begin_transaction();
            try {
                $write->bind_param('sii', $body, $next, $pageId);
                if (!$write->execute()) throw new RuntimeException('policy update failed: '.$slug);
                if ($version) {
                    $version->bind_param('iissss', $pageId, $next, $slug, $title, $body, $status);
                    if (!$version->execute()) throw new RuntimeException('policy version failed: '.$slug);
                }
                $db->commit();
            } catch (Throwable $e) { $db->rollback(); throw $e; }
        }
    },
];
