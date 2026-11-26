<?php
declare(strict_types=1);

/*
 * Stored content brought in line with the site audit of 2026-11-27. Only text that still reads as first written is
 * changed (each change is a REPLACE of one exact sentence), so anything an operator has since rewritten is left alone.
 *
 *   - "How much is shipping?" and the Shipping Policy led with "Delivery is priced from your address" beside a header
 *     that says every US order ships free. They now lead with the free-shipping line.
 *   - The post "Why we print every amount" argues against proprietary blends while four bottles in the line carry
 *     one. It goes back to draft; an operator can rewrite and republish it.
 *   - "How to read a Supplement Facts label" loses the sentence saying a label at a tenth of the studied amount "is
 *     selling you the name of the ingredient": the line's own labels include such amounts.
 */

return [
    'version' => '20261127_052',
    'description' => 'site audit: shipping answers lead with free shipping; one post back to draft; one sentence removed',
    'up' => static function (mysqli $db): void {
        $q = static fn(string $s): string => "'".$db->real_escape_string($s)."'";
        if (migration_table_exists($db, 'm_content_faq')) {
            migration_exec($db, 'UPDATE m_content_faq SET answer_html=REPLACE(answer_html,'
                .$q('Delivery is priced from your address and shown in your bag and at checkout before you pay. {{free_shipping_line}}').','
                .$q('{{free_shipping_line}} Where delivery is charged, its price is shown in your bag and at checkout before you pay.').')');
        }
        if (migration_table_exists($db, 'm_content_pages')) {
            /* a policy page keeps its history: the change is saved as the page's next version */
            $from = 'Delivery is priced from your address (state, ZIP code or city) and shown in your bag and at checkout before you pay. {{free_shipping_line}}';
            $to = '{{free_shipping_line}} Where delivery is charged, it is priced from your address (state, ZIP code or city) and shown in your bag and at checkout before you pay.';
            $page = $db->query("SELECT id,title,body_html,current_version FROM m_content_pages WHERE slug='shipping' LIMIT 1");
            $page = $page ? $page->fetch_assoc() : null;
            if ($page && strpos((string)$page['body_html'], $from) !== false) {
                $body = str_replace($from, $to, (string)$page['body_html']);
                $next = (int)$page['current_version'] + 1; $pageId = (int)$page['id'];
                $db->begin_transaction();
                try {
                    if (migration_table_exists($db, 'm_content_page_versions')) {
                        migration_exec($db, 'INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES ('
                            .$pageId.','.$next.",'shipping',".$q((string)$page['title']).','.$q($body).",'published','migration:052','Leads with free shipping')");
                    }
                    migration_exec($db, 'UPDATE m_content_pages SET body_html='.$q($body).',current_version='.$next.",updated_by='migration:052' WHERE id=".$pageId);
                    $db->commit();
                } catch (Throwable $e) { $db->rollback(); throw $e; }
            }
        }
        if (migration_table_exists($db, 'm_content_news')) {
            migration_exec($db, "UPDATE m_content_news SET status='draft', updated_by='migration:052' WHERE slug='why-we-print-every-amount' AND status='published'");
            migration_exec($db, 'UPDATE m_content_news SET body_html=REPLACE(body_html,'
                .$q(' A label whose numbers are a tenth of the studied amount is selling you the name of the ingredient, not the ingredient.').",'')"
                ." WHERE slug='read-a-supplement-facts-label'");
        }
    },
];
