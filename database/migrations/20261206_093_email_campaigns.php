<?php
declare(strict_types=1);

/*
 * Campaigns: the seasonal and one-off emails the owner schedules from Admin > Campaigns (owner, 2026-12-05: "you see
 * what all these other companies are doing", holidays and sales included).
 *
 * m_email_campaigns holds one campaign each: its words (subject, preheader, eyebrow, heading, body with merge tags),
 * the hero picture, the button, an optional promo code or bundle it is built around (promo_required: it may not be
 * scheduled without one that is live), who it goes to (segment_json: {"segment":"all|leads|customers|lapsed|bought|
 * partners","countries":[],"product_ids":[]}), the suggested send time shown to the owner (suggested_at, plain text),
 * the time it is scheduled for (send_at, in the database's own clock zone, as the email queue reads it) and the zone
 * the owner typed it in, how many emails it has queued and the address it stopped at (last_email: the job queues the
 * audience in address order, 500 a run, and picks up after it).
 * m_email_campaign_log keeps every action on a campaign: who, what and when.
 *
 * The drafts below are seeded with INSERT IGNORE by slug, as drafts with no send time: nothing sends until the owner
 * schedules one. The three Christmas Trio drafts are built around the bundle migration 067 created (sku
 * UPW-BUNDLE-CHRISTMAS); where it does not exist yet the bundle is left empty and the owner picks it in the editor.
 */

return [
    'version' => '20261206_093',
    'description' => 'emails: campaigns, campaign log, holiday drafts',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_email_campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT '',
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  subject VARCHAR(160) NOT NULL DEFAULT '',
  preheader VARCHAR(190) NOT NULL DEFAULT '',
  eyebrow VARCHAR(80) NOT NULL DEFAULT '',
  heading VARCHAR(160) NOT NULL DEFAULT '',
  body_html MEDIUMTEXT NULL,
  hero_image VARCHAR(190) NOT NULL DEFAULT '',
  cta_label VARCHAR(60) NOT NULL DEFAULT '',
  cta_url VARCHAR(255) NOT NULL DEFAULT '',
  promo_code VARCHAR(40) NULL,
  bundle_product_id INT NULL,
  promo_required TINYINT(1) NOT NULL DEFAULT 0,
  segment_json TEXT NOT NULL,
  suggested_at VARCHAR(40) NOT NULL DEFAULT '',
  send_at DATETIME NULL,
  send_zone VARCHAR(40) NOT NULL DEFAULT 'America/Chicago',
  queued_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_email VARCHAR(190) NOT NULL DEFAULT '',
  created_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_campaign_slug (slug),
  KEY k_email_campaign_due (status, send_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_email_campaign_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id BIGINT UNSIGNED NOT NULL,
  actor VARCHAR(110) NOT NULL DEFAULT '',
  action VARCHAR(40) NOT NULL DEFAULT '',
  detail TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_email_campaign_log (campaign_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* the Christmas Trio of migration 067, when it is there */
        $trio = null;
        if (migration_table_exists($db, 'eshop_products') && migration_column_exists($db, 'eshop_products', 'sku')) {
            $found = $db->query("SELECT product_id FROM eshop_products WHERE sku='UPW-BUNDLE-CHRISTMAS' ORDER BY product_id LIMIT 1");
            if (!$found) throw new RuntimeException('the Christmas Trio could not be looked up (MySQL errno '.$db->errno.')');
            $row = $found->fetch_row();
            if ($row) $trio = (int)$row[0];
        }

        $all = '{"segment":"all","countries":[],"product_ids":[]}';
        $drafts = [
            ['trio_launch', 'Christmas Trio: launch', 'Tue, Dec 8, 2026, 10:00 AM CT',
                'The Christmas Trio: {pct}% off three formulas', 'CellifeIQ, GlucoseMax and CardioFlow together, through {ends}.', 'The Christmas Trio', 'Three formulas, one gift',
                "This season we put three of our formulas together in one box: CellifeIQ, GlucoseMax and CardioFlow. In the Trio, each one is {pct}% off its usual price, through {ends}.\n\n{trio_cards}\n\nGive it, or keep it for yourself.",
                'xmas-trio.jpg', 'Shop the Trio', '{bundle_url}', $trio, 1],
            ['trio_mid', 'Christmas Trio: days left', 'Tue, Dec 15, 2026, 10:00 AM CT',
                '{days_left} days left on the Christmas Trio', '{pct}% off CellifeIQ, GlucoseMax and CardioFlow together.', 'The Christmas Trio', '{days_left} days left',
                "The Christmas Trio is {pct}% off each formula until {ends}. After that, the three are sold as single bottles at their usual prices.\n\n{trio_cards}",
                'xmas-trio.jpg', 'Shop the Trio', '{bundle_url}', $trio, 1],
            ['trio_last', 'Christmas Trio: last day', 'Fri, Dec 25, 2026, 8:00 AM CT',
                'Last day for the Christmas Trio', 'The offer ends tonight at 11:59 PM CT.', 'The Christmas Trio', 'Ends tonight',
                "Merry Christmas from all of us at Upward.\n\nToday is the last day to get the Christmas Trio at {pct}% off each formula. It ends at 11:59 PM CT.",
                'xmas-trio.jpg', 'Shop the Trio', '{bundle_url}', $trio, 1],
            ['new_year', 'New year routine', 'Tue, Jan 5, 2027, 10:00 AM CT',
                'A simple routine for the new year', 'Pick one goal, take it daily, and save when you mix.', 'New year', 'Start the year with one good habit',
                "New year plans work best when they are simple. Pick one goal you care about and take the formula built for it every day.\n\n{goal_grid}\n\n{routine_line}\n\nNot sure which one? The quiz takes 60 seconds.",
                'people-home-hero.jpg', 'Find my formula', '/m/quiz.php', null, 0],
            ['valentines', "Valentine's Day", 'Tue, Feb 9, 2027, 10:00 AM CT',
                'For someone you love, and for you', "Valentine's Day is Sunday, Feb 14.", "Valentine's Day", 'A gift that supports them',
                "Valentine's Day is Sunday, Feb 14. If someone you love has a health goal, a formula built for it is a thoughtful gift.\n\n{product:cardioflow} {product:pressbalance}\n\nDelivery times are shown at checkout.",
                'people-story.jpg', 'Shop gifts', '/m/shop.php', null, 0],
            ['mothers_day', "Mother's Day", 'Tue, May 4, 2027, 10:00 AM CT',
                "Mother's Day is Sunday, May 9", 'A gift that fits her routine.', "Mother's Day", 'For Mom',
                "Mother's Day is Sunday, May 9. Pick the formula that fits her goals.\n\n{goal_grid}\n\nDelivery times are shown at checkout.",
                'people-story-hero.jpg', 'Shop for Mom', '/m/shop.php', null, 0],
            ['fathers_day', "Father's Day", 'Tue, Jun 15, 2027, 10:00 AM CT',
                "Father's Day is Sunday, June 20", 'Formulas built for goals many men share.', "Father's Day", 'For Dad',
                "Father's Day is Sunday, June 20. Here are formulas built for goals many men share:\n\n{product:primemax} {product:urobalance} {product:cardioflow}\n\nDelivery times are shown at checkout.",
                'people-quality.jpg', 'Shop for Dad', '/m/shop.php', null, 0],
            ['black_friday', 'Black Friday', 'Fri, Nov 26, 2027, 8:00 AM CT',
                'Black Friday at Upward: {promo_line}', 'Use code {code} for {promo_line}.', '', 'Black Friday',
                "Our Black Friday offer is on: use code {code} for {promo_line}.\n\n{goal_grid}",
                'hero-group.jpg', 'Shop the sale', '/m/shop.php', null, 1],
            ['cyber_monday', 'Cyber Monday', 'Mon, Nov 29, 2027, 8:00 AM CT',
                'Cyber Monday: last day for {promo_line}', 'Code {code} ends tonight.', '', 'Cyber Monday',
                "Today is the last day: use code {code} for {promo_line}.\n\n{goal_grid}",
                'hero-group.jpg', 'Shop the sale', '/m/shop.php', null, 1],
        ];
        $insert = $db->prepare("INSERT IGNORE INTO m_email_campaigns
            (slug,name,status,subject,preheader,eyebrow,heading,body_html,hero_image,cta_label,cta_url,promo_code,bundle_product_id,promo_required,segment_json,suggested_at,send_at,send_zone,created_by,updated_by)
            VALUES (?,?,'draft',?,?,?,?,?,?,?,?,NULL,?,?,?,?,NULL,'America/Chicago','migration 093','migration 093')");
        if (!$insert) throw new RuntimeException('the campaign drafts could not be prepared (MySQL errno '.$db->errno.')');
        foreach ($drafts as [$slug, $name, $suggested, $subject, $preheader, $eyebrow, $heading, $body, $hero, $label, $url, $bundle, $required]) {
            $insert->bind_param('ssssssssssiiss', $slug, $name, $subject, $preheader, $eyebrow, $heading, $body, $hero, $label, $url, $bundle, $required, $all, $suggested);
            if (!$insert->execute()) throw new RuntimeException('the campaign draft '.$slug.' could not be saved (MySQL errno '.$db->errno.')');
        }
    },
];
