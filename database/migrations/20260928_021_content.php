<?php
declare(strict_types=1);

/*
 * Website content management (package CONTENT).
 *
 * m_content_pages            editable pages (legal and policy pages included); the live copy
 * m_content_page_versions    every save of a page, so any earlier version can be restored
 * m_content_faq              FAQ entries, grouped
 * m_content_news             public news posts with a publish date
 * m_content_banners          homepage banners with image, link, schedule and order
 * m_income_disclosure_statements  income disclosure statements; figures are entered by the
 *                            owner only, a published statement is never edited in place
 *
 * Seeds: the seven legal/policy pages from the text that was hard-coded in m/legal.php, with
 * the company corrected to Upward International LLC (placeholders such as {{legal_name}} are
 * filled from the company settings when a page is shown); company details and footer links
 * in m_settings; a handful of FAQ answers restated from those same policies.
 */

return [
    'version' => '20260928_021',
    'description' => 'content pages with versions, faq, news, banners, income disclosure, company settings',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_content_pages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(190) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  current_version INT UNSIGNED NOT NULL DEFAULT 0,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_content_page_slug (slug),
  KEY k_content_page_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_content_page_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_id INT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(190) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  status VARCHAR(16) NOT NULL,
  saved_by VARCHAR(110) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  restored_from INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_content_page_version (page_id,version_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_content_faq (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  group_name VARCHAR(80) NOT NULL,
  question VARCHAR(255) NOT NULL,
  answer_html TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 100,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_content_faq_public (status,group_name,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_content_news (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(100) NOT NULL,
  title VARCHAR(190) NOT NULL,
  summary VARCHAR(400) NOT NULL DEFAULT '',
  body_html MEDIUMTEXT NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_content_news_slug (slug),
  KEY k_content_news_public (status,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_content_banners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  headline VARCHAR(140) NOT NULL,
  subline VARCHAR(255) NOT NULL DEFAULT '',
  image VARCHAR(190) NOT NULL DEFAULT '',
  image_alt VARCHAR(190) NOT NULL DEFAULT '',
  link_url VARCHAR(255) NOT NULL DEFAULT '',
  link_label VARCHAR(60) NOT NULL DEFAULT '',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  sort_order INT NOT NULL DEFAULT 100,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_content_banner_live (status,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_income_disclosure_statements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  total_partners INT UNSIGNED NULL,
  notes_html TEXT NOT NULL,
  rows_json MEDIUMTEXT NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  created_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  published_by VARCHAR(110) NOT NULL DEFAULT '',
  published_at DATETIME NULL,
  withdrawn_by VARCHAR(110) NOT NULL DEFAULT '',
  withdrawn_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_income_disclosure_public (status,period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        $by = 'migration-20260928_021';

        /* Company details and footer links (m_settings stores JSON). Existing values are kept. */
        $settings = [
            'content.company.legal_name' => 'Upward International LLC',
            'content.company.address' => '391 E. Las Colinas Blvd, Irving, TX 75039',
            'content.company.support_email' => 'support@upwardint.com',
            'content.company.phone' => '',
            'content.footer_links' => [
                ['label' => 'Contact us', 'url' => '/m/contact.php'],
                ['label' => 'FAQ', 'url' => '/m/faq.php'],
                ['label' => 'News', 'url' => '/m/news.php'],
                ['label' => 'Shipping', 'url' => '/m/legal.php?doc=shipping'],
                ['label' => 'Returns', 'url' => '/m/legal.php?doc=returns'],
                ['label' => 'Partner disclosure', 'url' => '/m/legal.php?doc=partner-disclosure'],
                ['label' => 'Income disclosure', 'url' => '/m/income-disclosure.php'],
            ],
        ];
        $setting = $db->prepare('INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by) VALUES (?,?,?)');
        if (!$setting) throw new RuntimeException('Content settings seed could not be prepared.');
        foreach ($settings as $key => $value) {
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $setting->bind_param('sss', $key, $json, $by);
            if (!$setting->execute()) throw new RuntimeException('Content settings seed failed.');
        }

        /* The legal and policy pages, from the text previously hard-coded in m/legal.php. */
        $pages = [
            'privacy' => ['Privacy Policy', <<<'HTML'
<p>This Privacy Policy explains how {{legal_name}} ("Upward", "we", "us") collects, uses, and protects your information when you visit our store and buy our products.</p>
<h2>Information we collect</h2>
<ul>
<li><b>You give us:</b> name, email, phone, shipping address, and order details when you create an account, subscribe, or check out.</li>
<li><b>Automatically:</b> device/browser data, pages viewed, and cookies/pixels for analytics and advertising (only after you consent).</li>
<li><b>Payment:</b> processed by our PCI-compliant payment providers — we never see or store your full card number.</li>
</ul>
<h2>How we use it</h2>
<ul><li>To process and ship orders, manage subscriptions, and provide support.</li><li>To send transactional email (confirmations, shipping, receipts).</li><li>To send marketing email/SMS <b>only with your consent</b>, which you can withdraw anytime.</li><li>To measure and improve the store, and (with consent) for advertising.</li></ul>
<h2>Cookies &amp; tracking</h2>
<p>We use essential cookies to run the cart and your session. Analytics and advertising cookies (Google Analytics, Meta Pixel) load <b>only after you accept</b> via our cookie banner. You can change your choice anytime by clearing the <code>upw_consent</code> cookie.</p>
<h2>Your rights</h2>
<p>Depending on where you live (GDPR/UK GDPR, CCPA/CPRA), you may access, correct, delete, or port your data, and opt out of sale/sharing. To exercise any right, email <a href="mailto:{{support_email}}">{{support_email}}</a>. We do not sell your personal information.</p>
<h2>Data retention &amp; security</h2>
<p>We keep order records as required for tax/legal purposes and otherwise only as long as needed. Passwords are hashed (bcrypt); data is transmitted over HTTPS.</p>
<h2>Challenge information</h2>
<p>If you use Upward Challenges, we process your check-ins, optional measurements, cohort posts, reactions, reports, and result-publication choices to operate the program. Measurements are private by default. Approved partners do not receive your challenge health or measurement data.</p>
<h2>Contact</h2>
<p>{{legal_name}}, {{address}} — <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
            'terms' => ['Terms of Service', <<<'HTML'
<p>By using this store you agree to these Terms. Please read them with our Privacy Policy.</p>
<h2>Orders &amp; pricing</h2>
<p>All orders are subject to acceptance and availability. Prices are shown in the currency of the country you shop in and may change. We may cancel or refuse any order (e.g., suspected fraud or pricing errors).</p>
<h2>Subscriptions</h2>
<p>Subscriptions are offered only when the subscription feature is active. Before enrollment, the checkout must show the exact price, renewal interval, cancellation method, and any applicable savings. Changes apply to future orders.</p>
<h2>Approved partner program</h2>
<p>Customer or Brand Partner status does not create a commission entitlement. Only a separately approved partner who accepted the current partner terms and disclosure policy may receive attribution. Refunds, fraud, self-referrals, and disqualified transactions do not earn commission.</p>
<h2>Challenges</h2>
<p>Challenge participation is available without a purchase. Participation, posting, inviting, or reporting a result never creates a commission. Challenge content is educational and motivational, not medical care or a promise of results.</p>
<h2>Dietary-supplement notice</h2>
<p><b>*These statements have not been evaluated by the Food and Drug Administration. Our products are not intended to diagnose, treat, cure, or prevent any disease.</b> Consult your healthcare provider before use, especially if pregnant, nursing, taking medication, or managing a medical condition.</p>
<h2>Intellectual property &amp; acceptable use</h2>
<p>All content and trademarks are owned by {{legal_name}}. Don't copy, resell, or misuse the site or attempt to disrupt it.</p>
<h2>Limitation of liability</h2>
<p>To the extent permitted by law, Upward is not liable for indirect or consequential damages. Nothing here limits rights you have under applicable consumer law.</p>
<h2>Contact</h2>
<p><a href="mailto:{{support_email}}">{{support_email}}</a> · {{address}}.</p>
HTML],
            'challenge-privacy' => ['Challenge Privacy', <<<'HTML'
<p>This notice adds to our general Privacy Policy and explains the information used by Upward Challenges.</p>
<h2>What you choose to record</h2>
<p>You may record meals, water check-ins, movement, steps, personal development, gratitude, routine adherence, weight, body fat, clothing size, and body measurements. Measurements are optional and private by default.</p>
<h2>Community information</h2>
<p>Your challenge display name, cohort posts, comments, and reactions are visible to other enrolled members of that cohort. Your email, private measurements, order information, and commission status are not shown to the cohort. Use report, mute, and block controls to manage interactions.</p>
<h2>Public Results Leaderboard</h2>
<p>A result is public only when you affirmatively opt in and a moderator approves it. The board may show your chosen display name, challenge, participant-reported weight change, percentage change, and days completed. It does not show product use. You can withdraw a public result from your progress page.</p>
<h2>Partners and product sales</h2>
<p>An approved partner referral may be recorded as attribution if you arrived through a partner link, but partners cannot access your challenge health, measurement, post-report, or private progress data. Challenge participation alone never creates commission.</p>
<h2>Retention and requests</h2>
<p>We retain challenge records while your account or the operational and safety need remains active, subject to legal requirements. Request access, correction, deletion, or withdrawal by emailing <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
            'challenge-terms' => ['Challenge & Community Terms', <<<'HTML'
<p>Upward Challenges are free educational and accountability experiences for adults 18 and older. No purchase or product use is required.</p>
<h2>Not medical care</h2>
<p>The challenge, food guide, trackers, leaderboard, and community are not medical advice, diagnosis, treatment, or a substitute for a qualified professional. Choose food, water, movement, and products appropriate for you. Stop and seek qualified care if you feel unwell.</p>
<h2>Community rules</h2>
<ul><li>Be respectful, supportive, and honest.</li><li>Do not harass, shame, threaten, spam, or pressure anyone to buy or join.</li><li>Do not post medical instructions, guaranteed results, fabricated testimonials, disease claims, product-causation claims, or another person’s private information.</li><li>Use report, mute, and block controls when needed. Upward may review, limit, or remove content and accounts to protect the community.</li></ul>
<h2>Results and leaderboard</h2>
<p>Measurements and results must be your own, accurately reported, and may be reviewed. Public display is opt-in. Publication is not endorsement, verification by a clinician, evidence that a product caused the result, or a promise that others will obtain the same result. You may withdraw your result.</p>
<h2>Accountability and safety</h2>
<p>Buddies and cohort members are peers, not medical professionals or crisis monitors. Do not use the community for emergency help. Contact local emergency services when immediate help is needed.</p>
<h2>No commission for participation</h2>
<p>Joining, posting, inviting someone, completing check-ins, or reporting a result does not create cash commission. A later eligible product order may be attributed only under the separately approved partner program and its terms.</p>
HTML],
            'partner-disclosure' => ['Partner Disclosure Policy', <<<'HTML'
<p>Approved Upward partners must make their relationship clear before or with every endorsement, recommendation, referral link, or other promotional communication.</p>
<h2>Clear and conspicuous disclosure</h2>
<p>Use plain language a reasonable customer will notice and understand, such as “I may earn a commission if you buy through this link.” Place it with the recommendation—not behind a profile, at the end of a long caption, or only on another page.</p>
<h2>Approved statements only</h2>
<p>Partners may use only current Upward-approved product, price, availability, quality, and company language. Do not make disease, treatment, guaranteed-outcome, unsupported manufacturing, environmental, or income claims. Do not alter or hide required product notices.</p>
<h2>Honest experience</h2>
<p>Endorsements must reflect the partner’s honest experience. Material connections, free product, discounts, gifts, commissions, and other incentives must be disclosed. Reviews and testimonials may not be fabricated, purchased, or presented as typical without approved evidence.</p>
<h2>Program controls</h2>
<p>Self-referrals, cookie stuffing, impersonation, spam, misleading urgency, trademark bidding without written permission, and recruiting claims are prohibited. Upward may suspend attribution while investigating a violation. Refunds, fraud, and disqualified transactions reverse related commission.</p>
<h2>Version and contact</h2>
<p>The version shown in the application controls acceptance. Questions or potential violations should be sent to <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
            'returns' => ['Returns & Refunds', <<<'HTML'
<h2>Return eligibility</h2>
<p>The return window, product eligibility, and any condition requirements shown at checkout and in the order confirmation control the purchase. Contact support with the order reference before sending an item back. This policy does not limit rights that cannot be waived under applicable law.</p>
<h2>How to start a return</h2>
<ul><li>Email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference.</li><li>Wait for return instructions before shipping anything.</li><li>Approved refunds are sent to the original payment method; provider processing time may vary.</li></ul>
<h2>Subscriptions</h2>
<p>When subscriptions are offered, future renewals can be managed from the account before the next charge. A cancellation does not automatically refund an order already processed.</p>
<h2>Damaged or wrong items</h2>
<p>If an order arrives damaged or incorrect, contact support promptly with the order reference and photos when available so the team can review it.</p>
HTML],
            'shipping' => ['Shipping Policy', <<<'HTML'
<h2>Where we ship</h2>
<p>Available destinations are shown during an enabled checkout. Do not assume an order can be shipped until the destination and rate are accepted at checkout.</p>
<h2>Rates</h2>
<p>The exact shipping charge and any active, approved shipping promotion are shown before payment.</p>
<h2>Processing &amp; delivery</h2>
<p>Processing and carrier estimates are displayed with the order when available. Delivery estimates are not guarantees. A tracking link is provided after shipment when the carrier supports tracking.</p>
<h2>Tracking your order</h2>
<p>Open any order in <a href="/m/account.php">your account</a> to see a live status timeline (placed → processing → shipped → delivered) and your carrier tracking number.</p>
HTML],
        ];
        $find = $db->prepare('SELECT id FROM m_content_pages WHERE slug=? LIMIT 1');
        $page = $db->prepare("INSERT INTO m_content_pages (slug,title,body_html,status,current_version,updated_by) VALUES (?,?,?,'published',1,?)");
        $version = $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,1,?,?,?,'published',?,'Seeded from the built-in policy text')");
        if (!$find || !$page || !$version) throw new RuntimeException('Content page seed could not be prepared.');
        foreach ($pages as $slug => [$title, $body]) {
            $slug = (string)$slug;
            $body = trim($body);
            $find->bind_param('s', $slug);
            $find->execute();
            if ($find->get_result()->fetch_row()) continue;
            $page->bind_param('ssss', $slug, $title, $body, $by);
            if (!$page->execute()) throw new RuntimeException('Content page seed failed.');
            $pageId = (int)$db->insert_id;
            $version->bind_param('issss', $pageId, $slug, $title, $body, $by);
            if (!$version->execute()) throw new RuntimeException('Content page version seed failed.');
        }

        /* FAQ answers restated from the policies above, only into an empty table. */
        $count = $db->query('SELECT COUNT(*) FROM m_content_faq');
        if ($count && (int)$count->fetch_row()[0] === 0) {
            $faq = [
                ['Orders and shipping', 'Where is my order?', '<p>Open the order in <a href="/m/account.php">your account</a>. It shows the status (placed, processing, shipped, delivered) and the carrier tracking number once the order ships.</p>', 10],
                ['Orders and shipping', 'How much is shipping?', '<p>The exact shipping charge, and any approved shipping promotion, is shown at checkout before you pay.</p>', 20],
                ['Returns and refunds', 'How do I start a return?', '<p>Email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference and wait for return instructions before sending anything back. Approved refunds go to the original payment method.</p>', 30],
                ['Returns and refunds', 'My order arrived damaged or wrong. What do I do?', '<p>Contact support with the order reference, and photos if you have them, so the team can review it.</p>', 40],
                ['Challenges', 'Do I have to buy anything to join a challenge?', '<p>No. Upward Challenges are free for adults 18 and older and need no purchase or product use.</p>', 50],
                ['Privacy', 'Do you sell my personal information?', '<p>No. The <a href="/m/legal.php?doc=privacy">Privacy Policy</a> explains what we collect and how to access, correct or delete it.</p>', 60],
            ];
            $insert = $db->prepare("INSERT INTO m_content_faq (group_name,question,answer_html,sort_order,status,updated_by) VALUES (?,?,?,?,'published',?)");
            if (!$insert) throw new RuntimeException('FAQ seed could not be prepared.');
            foreach ($faq as [$group, $question, $answer, $sort]) {
                $insert->bind_param('sssis', $group, $question, $answer, $sort, $by);
                if (!$insert->execute()) throw new RuntimeException('FAQ seed failed.');
            }
        }
    },
];
