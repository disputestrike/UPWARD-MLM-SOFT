<?php
declare(strict_types=1);
/*
 * Email Brand Partners: choose who (country, whether they have set up their Business Center),
 * download the list as a spreadsheet, send yourself a test, then queue the email to everyone chosen.
 * Each partner gets their own copy, with their own name, member ID and, if you use {setup_link}, their
 * own one-click link to set a password. Sending runs from the email queue; "Send the next batch now"
 * pushes it along without waiting for the scheduler. Anyone who unsubscribes is skipped from then on.
 * Switched on with PARTNER_EMAIL_ENABLED=1 (and RESEND_API_KEY + EMAIL_SENDING_ENABLED=1 to deliver).
 * The list starts on the countries that run the Brand Partner program; "All countries" is a choice the sender makes.
 * One click of "Send the next batch now" sends at most PE_BATCH_MAX emails, the same number a scheduler run sends
 * (go-live audit 2026-11-12, #68).
 */
const PE_BATCH_MAX = 100;
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
require_once __DIR__.'/../inc/person_auth.php';
admin_guard();
if (!admin_role_allows(['marketing', 'admin'])) { http_response_code(403); exit('Marketing or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$enabled = ops_flag('PARTNER_EMAIL_ENABLED');

/* ---------- audience ---------- */
function pe_filters(array $src): array
{
    /* country: 'program' (the countries that run the Brand Partner program, the default), 'all', or one country code */
    $raw = strtolower(trim((string)($src['country'] ?? 'program')));
    $code = strtoupper(preg_replace('/[^A-Za-z]/', '', $raw));
    $country = $raw === 'all' ? 'all' : (strlen($code) === 2 ? $code : 'program');
    $setup = in_array((string)($src['setup'] ?? ''), ['yes', 'no'], true) ? (string)$src['setup'] : '';
    return ['country' => $country, 'setup' => $setup, 'one_per_address' => isset($src['filters_set']) ? !empty($src['one_per_address']) : true];   /* on unless the form says otherwise */
}

/* The countries that run the Brand Partner program: [code => name]. */
function pe_program_countries(): array
{
    $out = [];
    foreach (countries_all(true) as $c) if (country_mlm((string)$c['country_code'])) $out[(string)$c['country_code']] = (string)$c['name'];
    return $out;
}

/* Active Brand Partners with a valid email, newest filter applied, unsubscribed addresses removed. */
function pe_audience(mysqli $db, array $f): array
{
    $sql = "SELECT p.person_ref,p.legacy_distributor_id id,p.display_name name,p.canonical_email email,p.current_rank,
              COALESCE(prof.country_code,'') country,(c.person_ref IS NOT NULL) setup
            FROM m_people p
            LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id
            LEFT JOIN m_account_credentials c ON c.person_ref=p.person_ref AND c.status='active'
            WHERE p.account_kind='distributor' AND p.status='active' AND p.canonical_email<>''";
    $types = ''; $params = [];
    if ($f['country'] === 'program') {
        $codes = array_keys(pe_program_countries());
        if (!$codes) $sql .= ' AND 1=0';
        else { $sql .= ' AND prof.country_code IN ('.implode(',', array_fill(0, count($codes), '?')).')'; $types .= str_repeat('s', count($codes)); array_push($params, ...$codes); }
    } elseif ($f['country'] !== 'all') { $sql .= ' AND prof.country_code=?'; $types .= 's'; $params[] = $f['country']; }
    if ($f['setup'] === 'yes') $sql .= ' AND c.person_ref IS NOT NULL';
    if ($f['setup'] === 'no') $sql .= ' AND c.person_ref IS NULL';
    $sql .= ' ORDER BY p.legacy_distributor_id';
    $stmt = $db->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $out = []; $seen = []; $skipped = ['bad_address' => 0, 'unsubscribed' => 0, 'shared' => 0];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $email = strtolower(trim((string)$row['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $skipped['bad_address']++; continue; }
        if (is_suppressed($email)) { $skipped['unsubscribed']++; continue; }
        if ($f['one_per_address'] && isset($seen[$email])) { $skipped['shared']++; continue; }
        $seen[$email] = true;
        $row['email'] = $email;
        $out[] = $row;
    }
    return ['rows' => $out, 'skipped' => $skipped];
}

$filters = pe_filters($_POST ?: $_GET);
$audience = $db ? pe_audience($db, $filters) : ['rows' => [], 'skipped' => []];

/* ---------- spreadsheet ---------- */
if (($_GET['csv'] ?? '') === '1' && $db) {
    $rows = array_map(static fn($r) => [
        'Member ID' => $r['id'], 'Name' => $r['name'], 'Email' => $r['email'], 'Country' => $r['country'],
        'Rank' => function_exists('backoffice_rank_name') ? backoffice_rank_name((int)$r['current_rank']) : (string)$r['current_rank'],
        'Business Center set up' => $r['setup'] ? 'Yes' : 'No',
    ], $audience['rows']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-partners-'.date('Y-m-d').'.csv"');
    echo "\xEF\xBB\xBF".report_csv_string(['Member ID', 'Name', 'Email', 'Country', 'Rank', 'Business Center set up'], $rows);   /* the BOM makes Excel read accents and symbols correctly */
    exit;
}

/* ---------- compose and send ---------- */
/* the default is a plain account notice: it reads the same to a partner in any country */
$form = ['subject' => 'Your Upward account has moved: set your new password', 'body' =>
"Hi {first_name},\n\nUpward has a new website, and your account has moved to it. Your member ID ({member_id}) is the same and your records came with you.\n\nFor your security, passwords from the old site do not carry over. Set a new one here:\n{setup_link}\n\nThe link works for 7 days. After that, use \"First time since the move? Set your password\" on the sign-in page.\n\nQuestions? Just reply to this email.",
    'test_email' => ''];
$message = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $default) $form[$key] = trim((string)($_POST[$key] ?? $default));
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!$enabled) $error = 'Partner email is switched off. Set PARTNER_EMAIL_ENABLED=1 on the server first.';
    elseif ($act === 'batch') {
        $deadline = microtime(true) + 40; $sent = 0; $failed = 0; $held = 0; $log = [];
        while (microtime(true) < $deadline && $sent + $failed + $held < PE_BATCH_MAX) {
            [$s, $fl, $h] = mail_process_queue(min(25, PE_BATCH_MAX - ($sent + $failed + $held)), $log, ['partner_notice']);
            $sent += $s; $failed += $fl; $held += $h;
            if ($s + $fl + $h === 0 || $h > 0) break;
        }
        $message = "Sent $sent in this batch".($failed ? ", $failed failed (they retry)" : '').($held ? '. Delivery is not set up on this server (RESEND_API_KEY and EMAIL_SENDING_ENABLED=1), so nothing was sent' : '').'.';
    }
    elseif ($form['subject'] === '' || $form['body'] === '') $error = 'Add a subject and a message.';
    else {
        /* {setup_link} on a line of its own becomes the button 'Set my new password'; inside a sentence it becomes the
           words 'set your new password', linked. Plain text keeps its paragraphs (a blank line starts a new one). */
        $render = static function (array $r, string $setupLink) use ($form): array {
            $first = notify_first_name((string)$r['name']) ?: 'there';
            $values = ['first_name' => $first, 'member_id' => (string)$r['id']];
            $button = eui_button('Set my new password', $setupLink);
            $inline = eui_link('set your new password', $setupLink);
            if (strpos($form['body'], '<') !== false) {
                $body = $form['body'];
                foreach ($values as $k => $v) $body = str_replace('{'.$k.'}', esc($v), $body);
                $body = (string)preg_replace('~<p\b[^>]*>\s*\{setup_link\}\s*</p>~i', $button, $body);
                $body = str_replace('{setup_link}', $inline, $body);
            } else {
                $blocks = [];
                $lines = [];
                $flush = static function () use (&$lines, &$blocks, $values, $inline): void {
                    if (!$lines) return;
                    $text = nl2br(esc(implode("\n", $lines)), false);
                    foreach ($values as $k => $v) $text = str_replace('{'.$k.'}', esc($v), $text);
                    $blocks[] = eui_p(str_replace('{setup_link}', $inline, $text));
                    $lines = [];
                };
                foreach (preg_split('/\R/', $form['body']) as $line) {
                    if (trim($line) === '{setup_link}') { $flush(); $blocks[] = $button; continue; }
                    if (trim($line) === '') { $flush(); continue; }
                    $lines[] = rtrim($line);
                }
                $flush();
                $body = implode('', $blocks);
            }
            $subject = str_replace(array_map(static fn($k) => '{'.$k.'}', array_keys($values)), array_values($values), $form['subject']);
            return [$subject, email_render(['heading' => $subject, 'blocks' => [$body], 'kind' => 'partner'])];
        };
        $base = rtrim(canonical_base_url(), '/');
        if ($act === 'test') {
            $te = strtolower($form['test_email']);
            if (!filter_var($te, FILTER_VALIDATE_EMAIL)) $error = 'Enter your own email address to send a test.';
            else {
                [$subject, $html] = $render(['name' => 'Test Partner', 'id' => 'NG123456'], $base.'/m/business-claim.php?t=TEST-LINK-ONLY');
                /* a test reaches any typed address at once (mail_send_test()) */
                [$ok, $testMessage] = mail_send_test($te, 'partner_notice', $subject, $html, $operator !== '' ? $operator : 'admin');
                $message = $ok ? $testMessage.' The setup link in a test does not work.' : $testMessage;
                if (!$ok) { $error = $message; $message = ''; }
            }
        } elseif ($act === 'queue') {
            /* The batch is named from the message alone, never from the clock. Pressing Queue again for the same message
               (a double click, a retry after a slow page, "to be sure") queues nobody a second time, and a partner who is
               already queued keeps the link they were sent: a new link, which would cancel the earlier one, is issued
               only for someone who is about to be queued (readiness check 2026-12-02). */
            $tag = substr(hash('sha256', $form['subject']."\0".$form['body']), 0, 16);
            $already = [];
            $had = $db->prepare("SELECT dedupe_key FROM m_email_queue WHERE flow='partner_notice' AND dedupe_key LIKE ?");
            if ($had) { $like = 'pn:'.$tag.':%'; $had->bind_param('s', $like); $had->execute(); $hr = $had->get_result(); while ($hr && ($h = $hr->fetch_row())) $already[(string)$h[0]] = true; }
            $queued = 0; $notQueued = 0; $alreadyQueued = 0;
            foreach ($audience['rows'] as $r) {
                if (isset($already['pn:'.$tag.':'.$r['id']])) { $alreadyQueued++; continue; }
                $link = $base.'/m/business-login.php';
                /* an address on more than two accounts is set up through support (business_needs_setup()): it gets the sign-in page */
                if (strpos($form['body'], '{setup_link}') !== false && !$r['setup'] && business_email_account_count($db, (string)$r['email']) <= 2) {
                    $issued = business_claim_token_issue($db, (string)$r['person_ref'], 7 * 86400);
                    if ($issued) $link = $base.'/m/business-claim.php?t='.$issued[0];
                }
                [$subject, $html] = $render($r, $link);
                if (mail_enqueue($r['email'], (string)$r['name'], 'partner_notice', $subject, $html, 'pn:'.$tag.':'.$r['id'])) $queued++; else $notQueued++;
            }
            $message = "Queued $queued emails".($notQueued ? " ($notQueued could not be queued)" : '').($alreadyQueued ? ". $alreadyQueued partners already had this exact message queued or sent and were left alone" : '').'. Use "Send the next batch now" to send them, or leave it to the scheduler (100 every 15 minutes).';
            if ($operator !== '' && function_exists('log_error')) @log_error('partner_email_queued', $operator.' queued '.$queued.' ('.$tag.')');
        }
    }
}

$queueLeft = 0;
if ($db && ($qr = $db->query("SELECT COUNT(*) FROM m_email_queue WHERE flow='partner_notice' AND status='queued'"))) $queueLeft = (int)$qr->fetch_row()[0];
$countryRows = [];
if ($db && ($cr = $db->query("SELECT prof.country_code c, COALESCE(MAX(k.name),prof.country_code) name, COUNT(*) n FROM m_member_profiles prof JOIN m_people p ON p.legacy_distributor_id=prof.member_id AND p.account_kind='distributor' AND p.status='active' LEFT JOIN m_countries k ON k.country_code=prof.country_code WHERE prof.country_code<>'' GROUP BY prof.country_code ORDER BY n DESC"))) $countryRows = $cr->fetch_all(MYSQLI_ASSOC);

$csrf = csrf_token();
admin_head('Email partners', 'partner-email');
admin_pagehead('Email Brand Partners', 'Pick who, check the list, send yourself a test, then send. Each partner gets their own copy. Anyone who unsubscribes is never emailed again.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
if (!$enabled) echo '<div class="auth-alert">Partner email is <b>switched off</b>. You can pick people and download the list now. To send, set <code>PARTNER_EMAIL_ENABLED=1</code> (and the email keys) on the server.</div>';
$count = count($audience['rows']);
$qs = http_build_query(array_filter(['country' => $filters['country'], 'setup' => $filters['setup'], 'one_per_address' => $filters['one_per_address'] ? '1' : ''], static fn($v) => $v !== ''));
$programNames = pe_program_countries();
if (!function_exists('mail_can_send') || !mail_can_send()) echo '<div class="auth-alert">Email cannot leave the site yet: the email keys (RESEND_API_KEY, RESEND_FROM) or the sending switch (EMAIL_SENDING_ENABLED) are not set. Anything queued here waits, and a setup link that waits longer than 7 days stops working.</div>';
?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">1. Who</h2>
  <form method="get" action="/m/admin/partner-email.php" class="field-row" style="align-items:end">
    <label class="field"><span>Country</span><select name="country"><option value="program"<?= $filters['country'] === 'program' ? ' selected' : '' ?>>Brand Partner program countries<?= $programNames ? ' ('.esc(implode(', ', $programNames)).')' : '' ?></option>
      <?php foreach ($countryRows as $cr): ?><option value="<?= esc($cr['c']) ?>"<?= $filters['country'] === $cr['c'] ? ' selected' : '' ?>><?= esc($cr['name']) ?> (<?= (int)$cr['n'] ?>)</option><?php endforeach; ?>
      <option value="all"<?= $filters['country'] === 'all' ? ' selected' : '' ?>>All countries</option></select>
      <span class="adm-muted" style="font-size:.82rem">All countries: Sends to every country. Use it only for account notices, never for business opportunity content.</span></label>
    <label class="field"><span>Business Center</span><select name="setup">
      <option value="">Everyone</option><option value="no"<?= $filters['setup'] === 'no' ? ' selected' : '' ?>>Not set up yet</option><option value="yes"<?= $filters['setup'] === 'yes' ? ' selected' : '' ?>>Already set up</option></select></label>
    <label class="field" style="flex-direction:row;gap:.5rem;align-items:center"><input type="hidden" name="filters_set" value="1"><input type="checkbox" name="one_per_address" value="1" style="width:auto"<?= $filters['one_per_address'] ? ' checked' : '' ?>><span>One email per address</span></label>
    <button class="btn btn-out" type="submit">Update the list</button>
  </form>
  <p style="margin:.8rem 0 0"><b><?= number_format($count) ?></b> partners will get this email.
    <span class="adm-muted"><?= (int)($audience['skipped']['unsubscribed'] ?? 0) ?> unsubscribed, <?= (int)($audience['skipped']['bad_address'] ?? 0) ?> with no usable address<?= !empty($audience['skipped']['shared']) ? ', '.(int)$audience['skipped']['shared'].' sharing an address' : '' ?> are left out.</span>
    <a class="btn btn-out bo-sm" href="/m/admin/partner-email.php?csv=1<?= $qs !== '' ? '&amp;'.esc($qs) : '' ?>">Download this list (Excel)</a></p>
</div>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">2. What to say</h2>
  <form method="post" action="/m/admin/partner-email.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="country" value="<?= esc($filters['country']) ?>"><input type="hidden" name="setup" value="<?= esc($filters['setup']) ?>"><input type="hidden" name="filters_set" value="1"><?php if ($filters['one_per_address']): ?><input type="hidden" name="one_per_address" value="1"><?php endif; ?>
    <label class="field"><span>Subject</span><input name="subject" value="<?= esc($form['subject']) ?>" required></label>
    <label class="field"><span>Message <span class="adm-muted">Plain text, or paste HTML. These fill in for each person: <code>{first_name}</code> <code>{member_id}</code> <code>{setup_link}</code> (their own link to set a password, valid 7 days; people already set up get the sign-in page instead). The Upward header, address and unsubscribe link are added.</span></span>
      <textarea name="body" rows="12" required><?= esc($form['body']) ?></textarea></label>
    <div class="field-row" style="align-items:end">
      <label class="field"><span>3. Send yourself a test first</span><input type="email" name="test_email" value="<?= esc($form['test_email']) ?>" placeholder="you@example.com"></label>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn-out" type="submit" name="act" value="test">Send a test</button>
        <button class="btn" type="submit" name="act" value="queue" onclick="return confirm('Queue this email for <?= $count ?> partners?')">4. Queue for <?= number_format($count) ?> partners</button>
      </div>
    </div>
  </form>
</div>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">5. Send</h2>
  <p><b><?= number_format($queueLeft) ?></b> partner emails are waiting to be sent.</p>
  <form method="post" action="/m/admin/partner-email.php"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="batch">
    <button class="btn btn-out" type="submit"<?= $queueLeft === 0 ? ' disabled' : '' ?>>Send the next batch now</button>
    <span class="adm-muted">At most <?= PE_BATCH_MAX ?> emails per click. The scheduler also sends up to 100 every 15 minutes by itself.</span></form>
</div>
<?php admin_foot(); ?>
