<?php
declare(strict_types=1);

/*
 * What a shopper can rely on, and what they save.
 *
 *  - m_lab_reports: independent laboratory reports, uploaded in Admin > Lab reports and shown on the
 *    public quality page only once published. Nothing is claimed on the site until one is.
 *  - Routine savings: mix any products, 2 units save 5%, 3 save 10%, 4 or more save 15% (retail prices,
 *    applied in the bag). Rows in m_offers of type 'routine'; edit or switch them off in Admin > Offers.
 *    Only added when no routine row exists, so an owner's own tiers are never overwritten.
 *  - The money-back guarantee is written into the Returns & Refunds page and three FAQ answers. The
 *    returns page is rewritten only while it is still the first seeded text (a page the owner has edited
 *    is left alone). The number of days is the MONEY_BACK_DAYS setting (default 30), printed through
 *    the {{money_back_days}} placeholder, so changing it changes every place it appears.
 */

return [
    'version' => '20261011_029',
    'description' => 'lab reports, routine savings tiers, money-back guarantee wording',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_lab_reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_sku VARCHAR(64) NOT NULL DEFAULT '',
  batch_code VARCHAR(64) NOT NULL DEFAULT '',
  lab_name VARCHAR(160) NOT NULL DEFAULT '',
  tested_on DATE NULL,
  result_note VARCHAR(255) NOT NULL DEFAULT '',
  file_name VARCHAR(190) NOT NULL DEFAULT '',
  stored_name VARCHAR(80) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'hidden',
  uploaded_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_lab_public (status, product_sku, tested_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* ---- routine savings ---- */
        if (migration_table_exists($db, 'm_offers')) {
            $has = $db->query("SELECT 1 FROM m_offers WHERE type='routine' LIMIT 1");
            if ($has && !$has->fetch_row()) {
                $ins = $db->prepare("INSERT INTO m_offers (type,name,trigger_product,target_product,discount_pct,min_qty,active) VALUES ('routine',?,0,0,?,?,1)");
                if (!$ins) throw new RuntimeException('routine tiers could not be prepared');
                foreach ([['Mix any 2 products', 5, 2], ['Mix any 3 products', 10, 3], ['Mix 4 or more products', 15, 4]] as [$name, $pct, $min]) {
                    $ins->bind_param('sii', $name, $pct, $min);
                    if (!$ins->execute()) throw new RuntimeException('routine tier failed: '.$name);
                }
            }
        }

        /* ---- guarantee wording ---- */
        if (migration_table_exists($db, 'm_content_pages') && migration_table_exists($db, 'm_content_page_versions')) {
            $body = <<<'HTML'
<h2>Money-back guarantee</h2>
<p>If an Upward product is not right for you, tell us within {{money_back_days}} days of delivery and we will refund what you paid for the product. You do not need to send it back unless we ask. Shipping is refunded only when we sent the wrong item or it arrived damaged.</p>
<h2>How to ask for a refund</h2>
<ul><li>Email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference.</li><li>Tell us what did not work for you. It helps us improve the product.</li><li>We aim to reply within two business days. Approved refunds go to the original payment method; your bank or payment provider may take a few days to show it.</li></ul>
<h2>Subscriptions</h2>
<p>When subscriptions are offered, future renewals can be managed from the account before the next charge. A cancellation does not automatically refund an order already processed.</p>
<h2>Damaged or wrong items</h2>
<p>If an order arrives damaged or incorrect, contact support promptly with the order reference and photos when available so the team can review it.</p>
<h2>Brand Partner orders</h2>
<p>The guarantee covers Brand Partner purchases too. A refund also reverses the volume and any commission earned on that order.</p>
<p>This policy does not limit rights that cannot be waived under applicable law.</p>
HTML;
            $body = trim($body);
            $upd = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=2,updated_by='system' WHERE slug='returns' AND current_version=1 AND body_html LIKE '%The return window, product eligibility, and any condition requirements%'");
            if (!$upd) throw new RuntimeException('returns page update could not be prepared');
            $upd->bind_param('s', $body);
            $upd->execute();
            if ($upd->affected_rows === 1) {
                $row = $db->query("SELECT id,title FROM m_content_pages WHERE slug='returns' LIMIT 1")->fetch_assoc();
                $ver = $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,2,'returns',?,?,'published','system','Money-back guarantee added')");
                if (!$ver) throw new RuntimeException('returns page version could not be prepared');
                $pid = (int)$row['id']; $title = (string)$row['title'];
                $ver->bind_param('iss', $pid, $title, $body);
                $ver->execute();
            }
        }

        if (migration_table_exists($db, 'm_content_faq')) {
            $find = $db->prepare('SELECT 1 FROM m_content_faq WHERE question=? LIMIT 1');
            $add = $db->prepare("INSERT INTO m_content_faq (group_name,question,answer_html,sort_order,status,updated_by) VALUES (?,?,?,?,'published','system')");
            if (!$find || !$add) throw new RuntimeException('FAQ rows could not be prepared');
            $faq = [
                ['Returns and refunds', 'Is there a money-back guarantee?', '<p>Yes. Tell us within {{money_back_days}} days of delivery and we refund the price of the product. The details are in the <a href="/m/legal.php?doc=returns">returns policy</a>.</p>', 35],
                ['Quality', 'Can I see independent lab results?', '<p>Laboratory reports are published on the <a href="/m/quality.php">quality page</a> as each batch is tested and released.</p>', 70],
                ['Orders and shipping', 'How do I save when I buy more than one product?', '<p>Add several products to your bag. The saving appears as its own line in your bag and at checkout, and grows with the number of products you take. The current savings are listed on the <a href="/m/shop.php">shop page</a>.</p>', 25],
            ];
            foreach ($faq as [$group, $question, $answer, $sort]) {
                $find->bind_param('s', $question);
                $find->execute();
                if ($find->get_result()->fetch_row()) continue;
                $add->bind_param('sssi', $group, $question, $answer, $sort);
                if (!$add->execute()) throw new RuntimeException('FAQ row failed: '.$question);
            }
        }
    },
];
