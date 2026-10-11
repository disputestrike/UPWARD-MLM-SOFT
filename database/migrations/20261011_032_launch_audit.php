<?php
declare(strict_types=1);

/*
 * Launch audit follow-ups (2026-10-11):
 *  - m_sessions: sessions live in the database so a deploy does not sign everyone out or empty bags.
 *  - m_leads: where a sign-up came from (campaign, landing page, referrer), like orders already record.
 *  - m_bp_agreements: a Brand Partner's acceptance of the Brand Partner Agreement (version, time, address).
 *  - m_payout_profiles.tax_id_enc: a US partner's taxpayer number for the yearly 1099, stored encrypted.
 *  - comp.hold_days starts at 30 so a refund can still be recovered before money is withdrawn (editable in the plan editor).
 *  - the Brand Partner Agreement page, seeded only when no page with that slug exists.
 */

return [
    'version' => '20261011_032',
    'description' => 'database sessions, lead attribution, partner agreement acceptance, payout tax id, 30-day hold',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_sessions (
  id VARCHAR(128) NOT NULL PRIMARY KEY,
  data MEDIUMBLOB NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_sessions_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_leads')) {
            migration_add_column($db, 'm_leads', 'utm_source', "VARCHAR(120) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_leads', 'utm_medium', "VARCHAR(120) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_leads', 'utm_campaign', "VARCHAR(120) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_leads', 'referrer', "VARCHAR(300) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_leads', 'landing', "VARCHAR(200) NOT NULL DEFAULT ''");
        }

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_bp_agreements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  person_ref VARCHAR(80) NOT NULL,
  member_id VARCHAR(40) NOT NULL DEFAULT '',
  version VARCHAR(40) NOT NULL,
  accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ip_hash CHAR(64) NOT NULL DEFAULT '',
  UNIQUE KEY uq_bp_agreement (person_ref, version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_payout_profiles')) {
            migration_add_column($db, 'm_payout_profiles', 'tax_id_enc', 'VARBINARY(255) NULL');
            migration_add_column($db, 'm_payout_profiles', 'tax_id_last4', "VARCHAR(4) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_payout_profiles', 'tax_id_kind', "VARCHAR(8) NOT NULL DEFAULT ''");
        }

        if (migration_table_exists($db, 'm_settings')) {
            $has = $db->prepare('SELECT 1 FROM m_settings WHERE setting_key=? LIMIT 1');
            $key = 'comp.hold_days';
            $has->bind_param('s', $key); $has->execute();
            if (!$has->get_result()->fetch_row()) {
                $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('comp.hold_days','30','launch-audit')");
                if (migration_table_exists($db, 'm_settings_audit')) {
                    $db->query("INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES ('comp.hold_days',NULL,'30','launch-audit','Commissions are held 30 days after posting so a refund can be recovered before money is withdrawn. Change in Admin > Plan editor.')");
                }
            }
        }

        if (migration_table_exists($db, 'm_content_pages') && migration_table_exists($db, 'm_content_page_versions')) {
            $slug = 'partner-agreement';
            $find = $db->prepare('SELECT id FROM m_content_pages WHERE slug=? LIMIT 1');
            $find->bind_param('s', $slug); $find->execute();
            if (!$find->get_result()->fetch_row()) {
                $title = 'Brand Partner Agreement';
                $body = trim(<<<'HTML'
<p>This agreement is between you and {{legal_name}} ("Upward"). It applies when you join, or are carried over, as an Upward Brand Partner. Read it with the <a href="/m/legal.php?doc=terms">Terms of Service</a>, the <a href="/m/legal.php?doc=privacy">Privacy Policy</a> and the <a href="/m/income-disclosure.php">Income Disclosure</a>.</p>
<h2>1. What a Brand Partner is</h2>
<p>A Brand Partner is an independent contractor who buys Upward products at the member price and may earn commissions under the Upward compensation plan shown in your Business Center. You are not an employee, agent or franchisee of Upward. You pay your own taxes and costs.</p>
<h2>2. Joining and keeping your account</h2>
<ul><li>You must be 18 or older and give true contact details. One person, one account. Accounts held in another person's name, or several accounts held by one person, may be closed and their earnings withheld.</li><li>You may cancel at any time from your Business Center or by emailing <a href="mailto:{{support_email}}">{{support_email}}</a>. Upward may close an account that breaks this agreement, after notice where the law requires it.</li></ul>
<h2>3. Buying products</h2>
<ul><li>There is no purchase requirement to join or to stay a Brand Partner. Buy what you and your customers will use.</li><li>Every product has the same money-back guarantee customers get. A refund reverses the volume and any commission paid on that order.</li></ul>
<h2>4. Earnings</h2>
<ul><li>Commissions are paid only under the compensation plan published in the Business Center, on products that customers and partners pay for. Upward may change the plan with 30 days' notice.</li><li>Commissions are held for a short period after each weekly close so refunds can be recovered, then become available for payout to a verified bank account in your name.</li><li>Before any payout you must complete identity verification and give the tax details the law requires (in the United States, a taxpayer identification number; Upward files the yearly information return when your payouts reach the legal threshold).</li></ul>
<h2>5. How you may promote Upward</h2>
<ul><li>Use only product statements that appear on the current Upward product pages. Never say a product treats, cures or prevents any disease, or replaces medical care.</li><li>Never state or imply what someone can earn. The only earnings information you may share is the published Income Disclosure.</li><li>Say clearly that you are an Upward Brand Partner and may earn a commission whenever you recommend a product or share a link, including on social media.</li><li>No spam, no unsolicited messages to people who have not asked for them, no use of the Upward name in paid search without written permission, no selling on third-party marketplaces.</li></ul>
<h2>6. Privacy</h2>
<p>You will see limited information about your customers and team (names, member IDs, order status). Use it only to serve them, keep it safe, and never sell or share it.</p>
<h2>7. Changes, disputes and governing law</h2>
<p>Upward may update this agreement; the version shown in your Business Center is the one in force, and continuing to use the Business Center after a change means you accept it. This agreement is governed by the laws of the State of Texas, United States, without regard to its conflict-of-law rules, except where the law of your own country gives you rights that cannot be waived.</p>
<p>Questions: <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML);
                $by = 'launch-audit';
                $page = $db->prepare("INSERT INTO m_content_pages (slug,title,body_html,status,current_version,updated_by) VALUES (?,?,?,'published',1,?)");
                $page->bind_param('ssss', $slug, $title, $body, $by);
                if ($page->execute()) {
                    $pageId = (int)$db->insert_id;
                    $ver = $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,1,?,?,?,'published',?,'Brand Partner Agreement, first version')");
                    $ver->bind_param('issss', $pageId, $slug, $title, $body, $by);
                    $ver->execute();
                }
            }
        }
    },
];
