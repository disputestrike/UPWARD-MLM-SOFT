<?php
declare(strict_types=1);

/*
 * The Brand Partner program stays inside the countries that run it (go-live audit 2026-11-12: #28, #59, #77, #78, #79).
 *
 * 1. The Terms and Returns policy pages are brought to the built-in text (m/inc/content.php), where the Brand Partner
 *    paragraphs now sit between {{program_only}} and {{/program_only}} and are printed only where the program runs.
 *    A page is changed only where it still reads exactly as last seeded (the sha256 of the stored body); a page an
 *    operator has edited in Admin > Content is left alone. Each change writes a version, like any other save.
 * 2. The Brand Partner Agreement said "There is no purchase requirement to join". Joining means buying one pack, so
 *    that one sentence is corrected where the page still carries it. Nothing else in the agreement changes.
 * 3. PV follows the program. An order in a country that does not run the program earns no PV when it is paid, and from
 *    now on stores none (order_insert()). Orders already stored there are brought in line: their PV becomes 0 unless
 *    the commission engine credited PV for them (a sale made while the program ran in that country keeps its figure).
 *
 * Safe to run again: every step looks at what is stored and changes only what still needs changing.
 */

return [
    'version' => '20261201_055',
    'description' => 'program: Brand Partner wording and PV only where the program runs; the agreement says joining means one pack',
    'up' => static function (mysqli $db): void {
        /* ---- 1 and 2: policy pages ---- */
        if (migration_table_exists($db, 'm_content_pages')) {
            $appRoot = dirname(__DIR__, 2);
            if (!function_exists('content_builtin_pages')) require_once $appRoot.'/m/inc/content.php';
            $builtins = function_exists('content_builtin_pages') ? content_builtin_pages() : [];
            $hasVersions = migration_table_exists($db, 'm_content_page_versions');
            $read = $db->prepare('SELECT id,title,body_html,current_version FROM m_content_pages WHERE slug=? LIMIT 1');
            $write = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by='migration:050' WHERE id=?");
            $version = $hasVersions ? $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,?,?,?,'published','migration:050',?)") : null;
            if (!$read || !$write || ($hasVersions && !$version)) throw new RuntimeException('policy update could not be prepared: '.$db->error);
            $save = static function (array $row, string $slug, string $body, string $note) use ($write, $version): void {
                $pageId = (int)$row['id']; $next = (int)$row['current_version'] + 1; $title = (string)$row['title'];
                $write->bind_param('sii', $body, $next, $pageId);
                if (!$write->execute()) throw new RuntimeException('policy update failed: '.$slug);
                if ($version) {
                    $version->bind_param('iissss', $pageId, $next, $slug, $title, $body, $note);
                    if (!$version->execute()) throw new RuntimeException('policy version failed: '.$slug);
                }
            };
            $previous = [   /* sha256 of the stored body as last seeded (021 for terms, 046 for returns) */
                'terms' => 'ffe8b39622c6a67cbf2629ff0e15deda798aa2760986684c29ce69bf777d3e18',
                'returns' => '2c3a592f8c954946e06fb4cbc482cd5c465c529c6030f50859a4d447f4e2838d',
            ];
            foreach ($previous as $slug => $hash) {
                if (!isset($builtins[$slug])) continue;
                $read->bind_param('s', $slug); $read->execute();
                $row = $read->get_result()->fetch_assoc();
                if (!$row || !hash_equals($hash, hash('sha256', (string)$row['body_html']))) continue;
                $body = trim((string)$builtins[$slug]['body_html']);
                if ($body === '' || $body === (string)$row['body_html']) continue;
                $save($row, $slug, $body, 'Brand Partner paragraphs shown only where the program runs');
            }

            $slug = 'partner-agreement';
            $old = 'There is no purchase requirement to join or to stay a Brand Partner.';
            $new = 'You join by buying one pack. After that there is no purchase requirement to stay a Brand Partner.';
            $read->bind_param('s', $slug); $read->execute();
            $row = $read->get_result()->fetch_assoc();
            if ($row && strpos((string)$row['body_html'], $old) !== false) {
                $save($row, $slug, str_replace($old, $new, (string)$row['body_html']), 'Joining means buying one pack');
            }
        }

        /* ---- 3: stored PV on orders outside program countries ---- */
        if (!migration_table_exists($db, 'm_orders') || !migration_table_exists($db, 'm_countries')
            || !migration_column_exists($db, 'm_countries', 'brand_partner_program') || !migration_column_exists($db, 'm_orders', 'commissionable_bv')) return;
        $codes = [];
        $res = $db->query('SELECT country_code FROM m_countries WHERE brand_partner_program=0 OR enabled=0');
        if (!$res) throw new RuntimeException('countries could not be read: '.$db->error);
        while ($row = $res->fetch_row()) if (preg_match('/^[A-Z]{2}$/', (string)$row[0])) $codes[] = "'".$row[0]."'";
        if (!$codes) return;
        $in = implode(',', $codes);
        $credited = migration_table_exists($db, 'm_compensation_events')
            ? ' AND NOT EXISTS (SELECT 1 FROM m_compensation_events e WHERE e.order_ref=o.ref AND e.commissionable_bv>0)' : '';
        if (migration_table_exists($db, 'm_order_items') && migration_column_exists($db, 'm_order_items', 'line_bv')) {
            if (!$db->query("UPDATE m_order_items i JOIN m_orders o ON o.id=i.order_id SET i.unit_bv=0,i.line_bv=0
                WHERE o.country_code IN ({$in}) AND (i.unit_bv>0 OR i.line_bv>0){$credited}")) {
                throw new RuntimeException('order line PV could not be updated: '.$db->error);
            }
        }
        if (!$db->query("UPDATE m_orders o SET o.commissionable_bv=0 WHERE o.country_code IN ({$in}) AND o.commissionable_bv>0{$credited}")) {
            throw new RuntimeException('order PV could not be updated: '.$db->error);
        }
    },
];
