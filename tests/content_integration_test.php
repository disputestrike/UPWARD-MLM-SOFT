<?php
declare(strict_types=1);

/*
 * CONTENT package against a real MySQL: seeded policy pages, page versions and restore, the
 * HTML sanitiser, the legal-page fallback, the income disclosure (nothing invented), the
 * contact form (CSRF, honeypot, rate limits, queued email), banners, FAQ, news, company
 * settings, footer links and admin permissions. Public pages are rendered in a child PHP
 * process so the real templates are exercised.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/mailer.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function content_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function content_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException($db->error); }
function content_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error); $row = $r->fetch_row(); return $row[0] ?? null; }
function content_throws(callable $fn): bool { try { $fn(); return false; } catch (InvalidArgumentException $e) { return true; } }

$runner = sys_get_temp_dir().'/content_render_'.getmypid().'.php';
file_put_contents($runner, '<?php $_GET = json_decode((string)getenv("CT_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = (string)getenv("CT_URI"); $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; require (string)getenv("CT_SCRIPT");');
function content_render_page(string $page, array $get = []): string {
    global $runner;
    putenv('CT_SCRIPT='.dirname(__DIR__).'/m/'.$page);
    putenv('CT_GET='.json_encode($get));
    putenv('CT_URI=/m/'.$page);
    $out = [];
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out);
    return implode("\n", $out);
}
function content_section(string $html, string $open, string $close): string {
    $start = strpos($html, $open);
    if ($start === false) return '';
    $end = strpos($html, $close, $start + strlen($open));
    return $end === false ? substr($html, $start) : substr($html, $start, $end - $start);
}

/* ---- interfaces (BUILD-SPEC section 4) */
$sig = static function (string $fn): string {
    $r = new ReflectionFunction($fn);
    $params = array_map(static fn($p) => (string)$p->getType().' $'.$p->getName().($p->isOptional() ? '=' . var_export($p->getDefaultValue(), true) : ''), $r->getParameters());
    return $fn.'('.implode(', ', $params).'): '.(string)$r->getReturnType();
};
content_check('content_page(string $slug): ?array', $sig('content_page') === 'content_page(string $slug): ?array');
content_check('content_site_banner_html(): string', $sig('content_site_banner_html') === 'content_site_banner_html(): string');
content_check("company_setting(string \$key, string \$default=''): string", $sig('company_setting') === "company_setting(string \$key, string \$default=''): string");

/* ---- seeded policy pages: the built-in text, company corrected */
$builtins = content_builtin_pages();
$seedOk = count($builtins) === 12;   /* seven at launch, five more in migration 038 (prop65, privacy choices, financial incentive, promotions, accessibility) */
foreach ($builtins as $slug => $builtin) {
    $stmt = $db->prepare("SELECT v.body_html,p.status FROM m_content_pages p JOIN m_content_page_versions v ON v.page_id=p.id AND v.version_no=p.current_version WHERE p.slug=?");   /* returns (migration 029) and shipping (033) were rewritten as version 2; 046 brought returns to version 3 and promotions to version 2 */
    $stmt->bind_param('s', $slug); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc();
    $seedOk = $seedOk && $row && $row['body_html'] === trim($builtin['body_html']);
}
content_check('the twelve policy pages are live with the built-in text (the current version of each page, on a new database and on an upgraded one)', $seedOk);
content_check('seeded policy pages are published', (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_pages WHERE status='published' AND slug IN ('privacy','terms','challenge-privacy','challenge-terms','partner-disclosure','returns','shipping')") === 7);
$allText = implode("\n", array_column($builtins, 'body_html'))."\n".implode("\n", array_column(content_rows($db, 'SELECT body_html FROM m_content_page_versions WHERE version_no=1'), 'body_html'));
content_check('no seeded or built-in text names the old entity or Frisco address', stripos($allText, 'Biotechnology') === false && stripos($allText, 'Frisco') === false);
$privacy = content_page('privacy');
content_check('published privacy page names Upward Biotechnology International and gives the email and the contact form, with no street address (owner, 2026-12-04)', $privacy !== null && strpos($privacy['body_html'], 'Upward Biotechnology International') !== false && strpos($privacy['body_html'], '/m/contact.php') !== false && strpos($privacy['body_html'], 'Las Colinas') === false && strpos($privacy['body_html'], 'Irving') === false && strpos($privacy['body_html'], '{{') === false);
$terms = content_page('terms');
content_check('published terms page gives the email and the contact form, with no street address', $terms !== null && strpos($terms['body_html'], '/m/contact.php') !== false && strpos($terms['body_html'], 'Las Colinas') === false && strpos($terms['body_html'], '{{') === false);
content_check('an {{address}} left in a page prints no address on the website', strpos(content_render('<p>{{legal_name}}, {{address}} — <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>'), 'Las Colinas') === false && strpos(content_render('<p>{{legal_name}}, {{address}} — x</p>'), ', ') === false);
content_check('company settings were seeded', company_setting('legal_name') === 'Upward Biotechnology International' && company_setting('address') === '391 E. Las Colinas Blvd, Irving, TX 75039' && filter_var(company_setting('support_email'), FILTER_VALIDATE_EMAIL) !== false);
content_check('a blank company setting falls back to the caller default', company_setting('phone') === '' && company_setting('phone', '+1 000') === '+1 000');

/* ---- page versions and restore */
$testSlug = 'content-integration-test';
content_exec($db, "DELETE v FROM m_content_page_versions v JOIN m_content_pages p ON p.id=v.page_id WHERE p.slug IN ('{$testSlug}','content-integration-test-2')");
content_exec($db, "DELETE FROM m_content_pages WHERE slug IN ('{$testSlug}','content-integration-test-2')");
$v1 = content_page_save($db, ['id'=>0, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>"First version.\n\nSecond paragraph.", 'status'=>'published'], 'content:test', 'first');
$pageId = (int)$v1['id'];
$firstBody = (string)content_scalar($db, "SELECT body_html FROM m_content_pages WHERE id={$pageId}");
content_check('new page is version 1 with plain text turned into paragraphs', $v1['version'] === 1 && $firstBody === '<p>First version.</p><p>Second paragraph.</p>');
$v2 = content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>'<p>Second version.</p>', 'status'=>'published'], 'content:test', 'second');
content_check('each save creates a new version', $v2['version'] === 2 && $v2['changed'] && (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_page_versions WHERE page_id={$pageId}") === 2);
$same = content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>'<p>Second version.</p>', 'status'=>'published'], 'content:test');
content_check('a save that changes nothing writes no version', !$same['changed'] && $same['version'] === 2 && (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_page_versions WHERE page_id={$pageId}") === 2);
content_check('the live page shows the latest version', (content_page($testSlug)['body_html'] ?? '') === '<p>Second version.</p>');
$restored = content_page_restore($db, $pageId, 1, 'content:restorer');
$v3 = content_page_version($db, $pageId, 3);
content_check('restoring version 1 saves it as version 3', $restored['version'] === 3 && $v3 && $v3['body_html'] === $firstBody && (int)$v3['restored_from'] === 1 && $v3['saved_by'] === 'content:restorer' && $v3['note'] === 'Restored version 1');
content_check('restore keeps the full history (version 2 still exists)', content_page_version($db, $pageId, 2) !== null && (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_page_versions WHERE page_id={$pageId}") === 3);
content_check('the live page now shows the restored text', (content_page($testSlug)['body_html'] ?? '') === $firstBody);
content_check('a page cannot take another page\'s address', content_throws(fn() => content_page_save($db, ['id'=>0, 'slug'=>'privacy', 'title'=>'Clash', 'body'=>'x', 'status'=>'draft'], 'content:test')));
content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>$firstBody, 'status'=>'draft'], 'content:test');
content_check('a draft page is not public', content_page($testSlug) === null);
$rendered404 = content_render_page('page.php', ['slug'=>$testSlug]);
content_check('page.php does not show a draft page', strpos($rendered404, 'Page not found') !== false && strpos($rendered404, 'First version.') === false);
content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>$firstBody, 'status'=>'published'], 'content:test');
$renderedPage = content_render_page('page.php', ['slug'=>$testSlug]);
content_check('page.php shows a published page', strpos($renderedPage, '<h1>Test page</h1>') !== false && strpos($renderedPage, 'First version.') !== false);

/* ---- sanitiser */
$dirty = '<p onclick="steal()">Hello <b>world</b></p><script>alert(1)</script><img src="/m/img.php?f=a.png" onerror="alert(2)" style="x:y"><a href="javascript:alert(3)">bad link</a>'
    .'<a href=" jav&#x09;ascript:alert(4)">bad2</a><a href="data:text/html;base64,PHNjcmlwdD4=">bad3</a><iframe src="https://evil.test"></iframe><img src="data:image/png;base64,AAAA">'
    .'<svg onload="alert(5)"><script>alert(6)</script></svg><style>body{display:none}</style><a href="https://example.test/x" target="_blank">ok</a><a href="mailto:a@example.test">mail</a>';
$clean = content_sanitize_html($dirty);
content_check('sanitiser removes script and style elements with their content', stripos($clean, '<script') === false && stripos($clean, 'alert(1)') === false && stripos($clean, 'alert(6)') === false && stripos($clean, 'display:none') === false);
content_check('sanitiser removes event handler attributes', !preg_match('/\son[a-z]+\s*=/i', $clean));
content_check('sanitiser removes javascript: and data: URLs, including obfuscated ones', stripos($clean, 'javascript') === false && stripos($clean, 'data:') === false && strpos($clean, 'bad link') !== false);
content_check('sanitiser removes iframes, svg and style attributes', stripos($clean, '<iframe') === false && stripos($clean, '<svg') === false && stripos($clean, 'style=') === false);
content_check('sanitiser keeps safe markup, links and images', strpos($clean, '<p>Hello <b>world</b></p>') !== false && strpos($clean, '<img src="/m/img.php?f=a.png">') !== false && strpos($clean, '<a href="https://example.test/x" target="_blank" rel="noopener noreferrer">ok</a>') !== false && strpos($clean, '<a href="mailto:a@example.test">mail</a>') !== false);
content_check('sanitiser output is stable when sanitised again', content_sanitize_html($clean) === $clean);
$saved = content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>$dirty, 'status'=>'published'], 'content:test');
$storedBody = (string)content_scalar($db, "SELECT body_html FROM m_content_pages WHERE id={$pageId}");
$storedVersion = (string)content_scalar($db, "SELECT body_html FROM m_content_page_versions WHERE page_id={$pageId} AND version_no=".(int)$saved['version']);
content_check('saved page bodies and versions are stored sanitised', $storedBody === $clean && $storedVersion === $clean);
content_check('an all-script body is refused as empty', content_throws(fn() => content_page_save($db, ['id'=>$pageId, 'slug'=>$testSlug, 'title'=>'Test page', 'body'=>'<script>alert(1)</script>', 'status'=>'published'], 'content:test')));

/* ---- legal pages: published page first, built-in text when it is missing */
$privacyStatus = (string)content_scalar($db, "SELECT status FROM m_content_pages WHERE slug='privacy'");
content_exec($db, "UPDATE m_content_pages SET status='draft' WHERE slug='privacy'");
$fallback = content_page_or_builtin('privacy');
content_check('an unpublished policy page falls back to the built-in text', content_page('privacy') === null && $fallback !== null && $fallback['builtin'] === true && strpos($fallback['body_html'], 'Information we collect') !== false && strpos($fallback['body_html'], 'Upward Biotechnology International') !== false);
$legalFallback = content_render_page('legal.php', ['doc'=>'privacy']);
$legalBody = content_section($legalFallback, '<div class="legal-body">', '</section>');
content_check('legal.php shows the built-in privacy text when the page is unpublished', strpos($legalBody, 'Information we collect') !== false && strpos($legalBody, 'Upward Biotechnology International') !== false);
content_exec($db, "UPDATE m_content_pages SET status='".$db->real_escape_string($privacyStatus)."' WHERE slug='privacy'");
$termsId = (int)content_scalar($db, "SELECT id FROM m_content_pages WHERE slug='challenge-terms'");
$termsRow = content_page_find($db, $termsId);
content_page_save($db, ['id'=>$termsId, 'slug'=>'challenge-terms', 'title'=>$termsRow['title'], 'body'=>'<p>Edited challenge terms for the integration test.</p>', 'status'=>'published'], 'content:test');
$legalEdited = content_render_page('legal.php', ['doc'=>'challenge-terms']);
content_check('legal.php shows the edited published page', strpos($legalEdited, 'Edited challenge terms for the integration test.') !== false && strpos($legalEdited, 'No commission for participation') === false);
content_page_save($db, ['id'=>$termsId, 'slug'=>'challenge-terms', 'title'=>$termsRow['title'], 'body'=>$termsRow['body_html'], 'status'=>$termsRow['status']], 'content:test', 'integration test put the text back');
content_check('legal page text is back to its original after the test', (string)content_scalar($db, "SELECT body_html FROM m_content_pages WHERE id={$termsId}") === content_sanitize_html($termsRow['body_html']) || (string)content_scalar($db, "SELECT body_html FROM m_content_pages WHERE id={$termsId}") === $termsRow['body_html']);

/* ---- income disclosure: only figures the owner entered */
content_exec($db, "DELETE FROM m_income_disclosure_statements WHERE title LIKE 'CONTENT TEST%'");
content_check('fresh database has no published income disclosure statement', (int)content_scalar($db, "SELECT COUNT(*) FROM m_income_disclosure_statements WHERE status='published'") === 0 && content_income_statement_published() === null);
/* the page is shown only where the Brand Partner program runs (a retail visitor is sent to the shop), so the country
   these renders see runs the program for this section; it is put back below */
$incomeCountry = (string)(country_default()['country_code'] ?? 'US');
$incomeProgram = (int)content_scalar($db, "SELECT brand_partner_program FROM m_countries WHERE country_code='".$db->real_escape_string($incomeCountry)."'");
content_exec($db, "UPDATE m_countries SET brand_partner_program=1 WHERE country_code='".$db->real_escape_string($incomeCountry)."'");
$prepared = content_section(content_render_page('income-disclosure.php'), '<div class="legal-body">', '</section>');
content_check('with nothing published the page says in plain words what to expect, and that no figures are published yet', strpos($prepared, 'earn little or nothing') !== false && strpos($prepared, 'No earnings figures have been published yet') !== false && strpos($prepared, 'being prepared') === false);
content_check('with nothing published the page shows no figures at all', $prepared !== '' && !preg_match('/\d/', strip_tags($prepared)));
$rows = content_income_rows_from_input(['row_label'=>['CONTENT TEST Star', '', 'CONTENT TEST Manager'], 'row_partners'=>['12', '', '3'], 'row_share'=>['3.5', '', ''], 'row_average'=>['1,234.56', '', ''], 'row_median'=>['', '', '880'], 'row_low'=>['', '', ''], 'row_high'=>['', '', '']]);
content_check('blank rows are ignored and blank cells stay empty', count($rows) === 2 && $rows[0]['partners'] === 12 && $rows[0]['median'] === null && $rows[1]['median'] === 880.0);
content_check('negative or non-numeric figures are refused', content_throws(fn() => content_income_rows_from_input(['row_label'=>['X'], 'row_average'=>['-5']])) && content_throws(fn() => content_income_rows_from_input(['row_label'=>['X'], 'row_average'=>['about 500']])));
$statementId = content_income_statement_save($db, ['title'=>'CONTENT TEST statement 2027', 'period_start'=>'2027-01-01', 'period_end'=>'2027-12-31', 'currency'=>'USD', 'total_partners'=>'', 'notes'=>'Figures from the test fixture.'], $rows, 'content:finance');
content_check('a draft statement is not shown', content_income_statement_published() === null && strpos(content_render_page('income-disclosure.php'), 'CONTENT TEST statement') === false);
$emptyId = content_income_statement_save($db, ['title'=>'CONTENT TEST empty', 'period_start'=>'2027-01-01', 'period_end'=>'2027-12-31', 'currency'=>'USD'], [], 'content:finance');
content_check('a statement without figures cannot be published', content_throws(fn() => content_income_statement_set_status($db, $emptyId, 'publish', 'content:finance')));
content_income_statement_set_status($db, $statementId, 'publish', 'content:finance');
$live = content_render_page('income-disclosure.php');
$table = content_section($live, '<table class="income-table">', '</table>');
preg_match_all('/\d[\d,]*(?:\.\d+)?/', strip_tags($table), $numbers);
content_check('the published statement shows exactly the figures entered', $table !== '' && strpos($table, '1,234.56') !== false && strpos($table, '3.5%') !== false && strpos($table, '880.00') !== false && strpos($table, '&mdash;') !== false);
content_check('the published table contains no figure that was not entered', array_diff($numbers[0], ['12', '3.5', '1,234.56', '3', '880.00']) === []);
content_check('a published statement cannot be edited in place', content_throws(fn() => content_income_statement_save($db, ['id'=>$statementId, 'title'=>'CONTENT TEST changed', 'period_start'=>'2027-01-01', 'period_end'=>'2027-12-31', 'currency'=>'USD'], $rows, 'content:finance')));
$copyId = content_income_statement_copy($db, $statementId, 'content:finance');
content_check('copying a published statement makes an editable draft', (content_income_statement_find($db, $copyId)['status'] ?? '') === 'draft');
content_income_statement_set_status($db, $statementId, 'withdraw', 'content:finance');
content_check('a withdrawn statement is no longer shown', content_income_statement_published() === null && strpos(content_render_page('income-disclosure.php'), 'No earnings figures have been published yet') !== false);
content_exec($db, "DELETE FROM m_income_disclosure_statements WHERE title LIKE 'CONTENT TEST%'");
content_exec($db, "UPDATE m_countries SET brand_partner_program={$incomeProgram} WHERE country_code='".$db->real_escape_string($incomeCountry)."'");
$retailVisitor = content_render_page('income-disclosure.php');
content_check('where the program does not run the income disclosure page prints nothing (the visitor is sent to the shop)', $incomeProgram === 1 || strpos($retailVisitor, 'legal-body') === false);

/* ---- contact form */
$_SESSION['m_csrf'] = 'content-test-csrf';
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
$support = company_setting('support_email');
$tester = 'content.tester@example.test';
content_exec($db, "DELETE FROM m_rate WHERE rkey LIKE 'contact-form:203.0.113.77' OR rkey LIKE 'contact-email:%'");
content_exec($db, "DELETE FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Content Tester%'");
$post = ['csrf'=>'content-test-csrf', 'name'=>'Content Tester', 'email'=>$tester, 'topic'=>'order', 'order_ref'=>'UPW-TEST-1', 'message'=>'Where is my order? <script>alert(1)</script>'];
$queued = static fn(): int => (int)content_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Content Tester%'");
$bad = content_contact_submit(['csrf'=>'wrong'] + $post);
content_check('contact form rejects a missing or wrong CSRF token', !$bad['ok'] && $queued() === 0);
$invalid = content_contact_submit(['email'=>'not-an-email'] + $post);
content_check('contact form reports invalid fields', !$invalid['ok'] && isset($invalid['errors']['email']) && $queued() === 0);
$sent = content_contact_submit($post);
$mail = $db->query("SELECT * FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Content Tester%' ORDER BY id DESC LIMIT 1")->fetch_assoc();
content_check('a valid message queues one transactional email to the support address', $sent['ok'] && $queued() === 1 && $mail && $mail['to_email'] === $support && $mail['message_kind'] === 'transactional');
content_check('the queued email carries the message escaped, with the sender to reply to', $mail && strpos($mail['html'], '&lt;script&gt;') !== false && strpos($mail['html'], '<script>') === false && strpos($mail['html'], $tester) !== false && strpos($mail['html'], 'UPW-TEST-1') !== false);
$again = content_contact_submit($post);
content_check('sending the same message twice queues it once', $again['ok'] && $queued() === 1);
$honeypot = content_contact_submit(['website'=>'http://spam.test', 'message'=>'Buy links now please, honeypot message'] + $post);
content_check('a filled honeypot looks accepted but queues nothing', $honeypot['ok'] && $queued() === 1);
$third = content_contact_submit(['message'=>'A second, different question about the order.'] + $post);
$fourth = content_contact_submit(['message'=>'A third, different question about the order.'] + $post);
content_check('one email address is limited to three messages an hour', $third['ok'] && !$fourth['ok'] && $queued() === 2);
$ipBlockedAt = 0;
for ($i = 1; $i <= 6; $i++) {
    $result = content_contact_submit(['email'=>"content.tester{$i}@example.test", 'message'=>"Distinct message number {$i} for the limit."] + $post);
    if (!$result['ok']) { $ipBlockedAt = $i; break; }
}
content_check('one connection is limited to eight attempts an hour', $ipBlockedAt === 4);
content_exec($db, "DELETE FROM m_rate WHERE rkey LIKE 'contact-form:203.0.113.77' OR rkey LIKE 'contact-email:%'");
content_exec($db, "DELETE FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Content Tester%'");
$contactPage = content_render_page('contact.php');
content_check('contact page shows the company details and a CSRF-protected form', strpos($contactPage, esc($support)) !== false && strpos($contactPage, 'Upward Biotechnology International') !== false && strpos($contactPage, 'name="csrf"') !== false && strpos($contactPage, 'name="website"') !== false);

/* ---- banners */
content_exec($db, "DELETE FROM m_content_banners WHERE headline LIKE 'CONTENT TEST%'");
$tomorrow = date('Y-m-d H:i', strtotime((string)content_db_now($db)) + 86400);
$yesterday = date('Y-m-d H:i', strtotime((string)content_db_now($db)) - 86400);
content_banner_save($db, ['headline'=>'CONTENT TEST second <b>live</b>', 'link_url'=>'/m/shop.php', 'link_label'=>'Shop', 'sort_order'=>'7', 'status'=>'published'], 'content:test', 'banner_test.webp');
content_banner_save($db, ['headline'=>'CONTENT TEST first live', 'sort_order'=>'3', 'status'=>'published', 'starts_at'=>$yesterday], 'content:test');
content_banner_save($db, ['headline'=>'CONTENT TEST future', 'sort_order'=>'1', 'status'=>'published', 'starts_at'=>$tomorrow], 'content:test');
content_banner_save($db, ['headline'=>'CONTENT TEST expired', 'sort_order'=>'1', 'status'=>'published', 'ends_at'=>$yesterday], 'content:test');
content_banner_save($db, ['headline'=>'CONTENT TEST draft', 'sort_order'=>'1', 'status'=>'draft'], 'content:test');
$bannerHtml = content_site_banner_html();
content_check('only published banners inside their schedule are shown', strpos($bannerHtml, 'CONTENT TEST first live') !== false && strpos($bannerHtml, 'CONTENT TEST second') !== false && strpos($bannerHtml, 'CONTENT TEST future') === false && strpos($bannerHtml, 'CONTENT TEST expired') === false && strpos($bannerHtml, 'CONTENT TEST draft') === false);
content_check('banners follow their sort order', strpos($bannerHtml, 'CONTENT TEST first live') < strpos($bannerHtml, 'CONTENT TEST second'));
content_check('banner text is escaped and the image is served like product photos', strpos($bannerHtml, '&lt;b&gt;live&lt;/b&gt;') !== false && strpos($bannerHtml, '/m/img.php?f=banner_test.webp') !== false && strpos($bannerHtml, 'href="/m/shop.php"') !== false);
content_check('a banner cannot link to javascript:', content_throws(fn() => content_banner_save($db, ['headline'=>'CONTENT TEST bad', 'link_url'=>'javascript:alert(1)', 'status'=>'draft'], 'content:test')));
content_check('a banner end must come after its start', content_throws(fn() => content_banner_save($db, ['headline'=>'CONTENT TEST bad', 'starts_at'=>$tomorrow, 'ends_at'=>$yesterday, 'status'=>'draft'], 'content:test')));
content_exec($db, "DELETE FROM m_content_banners WHERE headline LIKE 'CONTENT TEST%'");
content_check('with no live banner the banner HTML is empty', (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_banners WHERE status='published'") > 0 || content_site_banner_html() === '');

/* ---- FAQ and news */
$faq = content_faq_published();
$faqText = json_encode($faq);
content_check('seeded FAQ is grouped and fills the support email', isset($faq['Returns and refunds']) && strpos((string)$faqText, '{{') === false && strpos((string)$faqText, $support) !== false);
content_exec($db, "DELETE FROM m_content_faq WHERE question LIKE 'CONTENT TEST%'");
$faqId = content_faq_save($db, ['group_name'=>'CONTENT TEST group', 'question'=>'CONTENT TEST question?', 'answer'=>'<p>Answer</p><script>alert(1)</script>', 'sort_order'=>'5', 'status'=>'draft'], 'content:test');
content_check('a draft FAQ entry is not public and its answer is sanitised', !isset(content_faq_published()['CONTENT TEST group']) && content_faq_find($db, $faqId)['answer_html'] === '<p>Answer</p>');
content_faq_save($db, ['id'=>$faqId, 'group_name'=>'CONTENT TEST group', 'question'=>'CONTENT TEST question?', 'answer'=>'<p>Answer</p>', 'sort_order'=>'5', 'status'=>'published'], 'content:test');
content_check('faq.php shows published entries under their group', strpos(content_render_page('faq.php'), 'CONTENT TEST question?') !== false);
content_exec($db, "DELETE FROM m_content_faq WHERE question LIKE 'CONTENT TEST%'");
content_exec($db, "DELETE FROM m_content_news WHERE slug LIKE 'content-test-%'");
content_news_save($db, ['title'=>'CONTENT TEST past', 'slug'=>'content-test-past', 'summary'=>'Past post', 'body'=>'Body of the past post.', 'status'=>'published', 'published_at'=>$yesterday], 'content:test');
content_news_save($db, ['title'=>'CONTENT TEST future', 'slug'=>'content-test-future', 'body'=>'Future body.', 'status'=>'published', 'published_at'=>$tomorrow], 'content:test');
content_news_save($db, ['title'=>'CONTENT TEST draft', 'slug'=>'content-test-draft', 'body'=>'Draft body.', 'status'=>'draft'], 'content:test');
$titles = array_column(content_news_published(100), 'title');
content_check('news shows posts whose publish date has passed, not future or draft posts', in_array('CONTENT TEST past', $titles, true) && !in_array('CONTENT TEST future', $titles, true) && !in_array('CONTENT TEST draft', $titles, true));
content_check('a scheduled post cannot be opened before its date', content_news_published_one('content-test-future') === null && content_news_published_one('content-test-past') !== null);
$newsPage = content_render_page('blog.php', ['post'=>'content-test-past']);
content_check('blog.php shows a published post', strpos($newsPage, 'CONTENT TEST past') !== false && strpos($newsPage, 'Body of the past post.') !== false);
content_check('news.php sends old links to the blog', strpos((string)file_get_contents(dirname(__DIR__).'/m/news.php'), 'Location: \'.$to') !== false && strpos((string)file_get_contents(dirname(__DIR__).'/m/news.php'), '/m/blog.php') !== false);
content_check('posts carry a category, an author, a picture, a bottle and a reading time (migration 039)', content_news_blog_columns($db));
content_news_save($db, ['title'=>'CONTENT TEST heart', 'slug'=>'content-test-heart', 'summary'=>'Heart post', 'body'=>str_repeat('Word ', 450), 'status'=>'published', 'published_at'=>$yesterday, 'category'=>'heart', 'author'=>'Test author', 'product_sku'=>'UPW-CARDIOFLOW-60'], 'content:test');
$heart = content_news_published_one('content-test-heart');
content_check('a post keeps its category, author, bottle and a reading time from its length', $heart && $heart['category'] === 'heart' && $heart['author'] === 'Test author' && $heart['product_sku'] === 'UPW-CARDIOFLOW-60' && (int)$heart['read_minutes'] === 3);
content_check('the category filter returns only that category', in_array('CONTENT TEST heart', array_column(content_news_published(100, 0, 'heart'), 'title'), true) && !in_array('CONTENT TEST past', array_column(content_news_published(100, 0, 'heart'), 'title'), true) && content_news_published_count('heart') >= 1);
content_check('a post refuses an unknown category or bottle', content_throws(static fn() => content_news_save($db, ['title'=>'x', 'slug'=>'content-test-bad', 'body'=>'b', 'status'=>'draft', 'category'=>'nope'], 'content:test')) && content_throws(static fn() => content_news_save($db, ['title'=>'x', 'slug'=>'content-test-bad2', 'body'=>'b', 'status'=>'draft', 'product_sku'=>'UPW-NOPE'], 'content:test')));
$blogList = content_render_page('blog.php', []);
content_check('the blog lists posts with their category and date', strpos($blogList, 'CONTENT TEST heart') !== false && strpos($blogList, 'Heart &amp; circulation') !== false && strpos($blogList, 'blog-card') !== false);
$heartPage = content_render_page('blog.php', ['post'=>'content-test-heart']);
content_check('a post page shows the byline, the bottle beside it and BlogPosting data', strpos($heartPage, 'By Test author') !== false && strpos($heartPage, 'BlogPosting') !== false && strpos($heartPage, 'Keep reading') !== false);
content_check('the seeded posts are published (one went back to draft in migration 052)', (int)content_scalar($db, "SELECT COUNT(*) FROM m_content_news WHERE updated_by='blog-seed-039' AND status='published'") >= 11);
$seeded = content_news_published_one('how-much-nattokinase-per-day');
content_check('a seeded post carries its bottle, category and the label amounts', $seeded && $seeded['product_sku'] === 'UPW-CARDIOFLOW-60' && $seeded['category'] === 'heart' && strpos($seeded['body_html'], '2,000 FU') !== false);
$seedBodies = content_rows($db, "SELECT title, body_html FROM m_content_news WHERE updated_by='blog-seed-039'");
$diseaseWords = '/\\b(cure|cures|treat|treats|treatment|prevent|prevents|disease|diabetes|hypertension|cancer|stroke|lowers? blood pressure|lowers? blood sugar|clinically proven|guaranteed)\\b/i';
$seedClean = true; foreach ($seedBodies as $sb) if (preg_match($diseaseWords, strip_tags($sb['body_html']).' '.$sb['title'])) { $seedClean = false; fwrite(STDERR, 'disease word in '.$sb['title'].PHP_EOL); }
content_check('no seeded post makes a disease claim', $seedClean && count($seedBodies) >= 11);
content_exec($db, "DELETE FROM m_content_news WHERE slug LIKE 'content-test-%'");

/* ---- site settings and footer */
$original = ['legal_name'=>company_setting('legal_name'), 'address'=>company_setting('address'), 'support_email'=>company_setting('support_email'), 'phone'=>company_setting('phone')];
$originalLinks = content_footer_links();
$errors = content_site_settings_save($db, $original + ['reason'=>''], 'content:admin');
content_check('site settings need a reason', $errors !== []);
$errors = content_site_settings_save($db, ['support_email'=>'nope', 'reason'=>'test'] + $original, 'content:admin');
content_check('site settings refuse an invalid support email and save nothing', $errors !== [] && company_setting('support_email') === $original['support_email']);
$errors = content_site_settings_save($db, $original + ['reason'=>'test', 'footer_label'=>['Bad'], 'footer_url'=>['javascript:alert(1)']], 'content:admin');
content_check('footer links refuse javascript: URLs', $errors !== []);
$errors = content_site_settings_save($db, ['legal_name'=>'Upward International LLC (test)', 'phone'=>'+1 (214) 555-0100', 'reason'=>'integration test', 'footer_label'=>['Contact us', 'Test link'], 'footer_url'=>['/m/contact.php', '/m/page.php?slug=content-integration-test']] + $original, 'content:admin');
content_check('site settings save company details and footer links', $errors === [] && company_setting('legal_name') === 'Upward International LLC (test)' && company_setting('phone') === '+1 (214) 555-0100' && count(content_footer_links()) === 2);
content_check('site setting changes are audited with operator and reason', (int)content_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='content.company.legal_name' AND changed_by='content:admin' AND reason='integration test'") >= 1);
$footerPage = content_render_page('faq.php');
$footer = content_section($footerPage, '<footer>', '</footer>');
content_check('footer uses the company name and the editable links', strpos($footer, 'Upward International LLC (test)') !== false && strpos($footer, 'Test link') !== false && strpos($footer, 'Biotechnology') === false);
content_check('footer keeps the supplement disclaimer and privacy/terms links', strpos($footer, 'not intended to diagnose, treat, cure, or prevent any disease') !== false && strpos($footer, '/m/legal.php?doc=privacy') !== false && strpos($footer, '/m/legal.php?doc=terms') !== false);
$restoreLabels = array_column($originalLinks, 'label');
$restoreUrls = array_column($originalLinks, 'url');
$errors = content_site_settings_save($db, $original + ['reason'=>'integration test restore', 'footer_label'=>$restoreLabels, 'footer_url'=>$restoreUrls], 'content:admin');
content_check('site settings restored after the test', $errors === [] && company_setting('legal_name') === $original['legal_name'] && content_footer_links() === $originalLinks);

/* ---- admin permissions */
content_check('marketing can open the content editors', admin_operator_route_allowed('content-pages.php', 'marketing') && admin_operator_route_allowed('content-faq.php', 'marketing') && admin_operator_route_allowed('content-news.php', 'marketing') && admin_operator_route_allowed('content-banners.php', 'marketing'));
content_check('only admin opens site settings', admin_operator_route_allowed('site-settings.php', 'admin') && !admin_operator_route_allowed('site-settings.php', 'marketing') && !admin_operator_route_allowed('site-settings.php', 'finance') && !admin_operator_route_allowed('site-settings.php', 'support'));
content_check('finance enters income disclosure figures; marketing cannot', admin_operator_route_allowed('content-income.php', 'finance') && !admin_operator_route_allowed('content-income.php', 'marketing'));
content_check('other roles cannot open content editors', !admin_operator_route_allowed('content-pages.php', 'viewer') && !admin_operator_route_allowed('content-pages.php', 'support') && !admin_operator_route_allowed('content-banners.php', 'fulfilment') && !admin_operator_route_allowed('content-faq.php', 'stockist'));
$module = admin_modules()['content'] ?? [];
content_check('content module registers six menu items', count($module['items'] ?? []) === 6);
$guarded = true;
foreach (['content-pages.php', 'content-faq.php', 'content-news.php', 'content-banners.php', 'content-income.php', 'site-settings.php'] as $file) {
    $source = (string)file_get_contents(__DIR__.'/../m/admin/'.$file);
    $guarded = $guarded && preg_match('/^<\?php\b.*?require_once __DIR__\.\'\/inc\.php\';\s*admin_guard\(\);/s', $source) === 1 && substr_count($source, "\$_SERVER['REQUEST_METHOD'] === 'POST'") === 1 && strpos($source, "csrf_ok(\$_POST['csrf']") !== false;
}
content_check('every content admin page is guarded and checks CSRF on POST', $guarded);

/* ---- clean up the test page */
content_exec($db, "DELETE FROM m_content_page_versions WHERE page_id={$pageId}");
content_exec($db, "DELETE FROM m_content_pages WHERE id={$pageId}");
@unlink($runner);

echo $failures === 0 ? "\nCONTENT INTEGRATION PASS\n" : "\n{$failures} CONTENT INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
