<?php
declare(strict_types=1);
/*
 * Admin > Campaigns: the seasonal and one-off emails (m/inc/campaigns.php). The list; the editor (words with merge tags,
 * hero picture, button, the code or bundle it is built around, who it goes to); the preview at desktop and phone width
 * with the plain-text version, for a reader in the US or Nigeria; a test send; scheduling in US Central time with a
 * confirm step that shows the audience and the send time; "Send now" behind typing SEND; cancel. Drafts never send.
 * Every action is written to the campaign log and the settings audit. Marketing and admin roles only.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
require_once __DIR__.'/../inc/campaigns.php';
admin_guard();
if (!admin_role_allows(['marketing', 'admin'])) { http_response_code(403); exit('Marketing or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$ready = campaigns_ready($db);
$msg = ''; $error = ''; $errors = []; $confirm = null; $form = null;

/* ---------- choices the editor offers ---------- */
$liveCodes = [];
if ($db) {
    $q = @$db->query("SELECT code, kind, value, ends_at FROM m_promos WHERE active=1 AND (starts_at IS NULL OR starts_at<=NOW()+INTERVAL 60 DAY)
        AND (ends_at IS NULL OR ends_at>=NOW()) AND first_order_only=0 AND COALESCE(assigned_email,'')='' AND single_use=0 ORDER BY code");
    if ($q) while ($r = $q->fetch_assoc()) {
        $what = (string)$r['kind'] === 'freeship' ? 'free shipping' : (int)$r['value'].'% off';
        $liveCodes[strtoupper((string)$r['code'])] = strtoupper((string)$r['code']).' ('.$what.(!empty($r['ends_at']) ? ', ends '.email_date((string)$r['ends_at']) : '').')';
    }
}
$bundles = [];
if ($db) {
    $q = @$db->query('SELECT product_id, product_name, status FROM eshop_products WHERE is_pack=1 AND product_type=3 ORDER BY product_id');
    if ($q) while ($r = $q->fetch_assoc()) $bundles[(int)$r['product_id']] = (string)$r['product_name'].((string)$r['status'] === '0' ? ' (not published)' : '');
}
$catalog = [];
if ($db) {
    $q = @$db->query('SELECT product_id, product_name FROM eshop_products WHERE is_pack=0 ORDER BY product_name');
    if ($q) while ($r = $q->fetch_assoc()) $catalog[(int)$r['product_id']] = (string)$r['product_name'];
}
$countryList = [];
if (function_exists('countries_all')) foreach (countries_all(false) as $c) $countryList[(string)$c['country_code']] = (string)$c['name'];
$heroes = campaign_hero_images();

/* the form as a campaign row; $bad lists what is wrong */
$readForm = static function (array $src, array &$bad) use ($liveCodes, $bundles, $catalog, $countryList, $heroes): array {
    $text = static function (string $key, int $max, string $label, bool $required = false) use ($src, &$bad): string {
        $v = trim(str_replace("\r\n", "\n", (string)($src[$key] ?? '')));
        if ($required && $v === '') $bad[] = 'Add the '.$label.'.';
        if (mb_strlen($v) > $max) $bad[] = 'The '.$label.' is longer than '.$max.' characters.';
        return $v;
    };
    $row = [
        'name' => $text('name', 120, 'campaign name', true),
        'subject' => $text('subject', 160, 'subject'),
        'preheader' => $text('preheader', 190, 'preheader'),
        'eyebrow' => $text('eyebrow', 80, 'eyebrow'),
        'heading' => $text('heading', 160, 'heading'),
        'body_html' => $text('body_html', 20000, 'message'),
        'cta_label' => $text('cta_label', 60, 'button label'),
        'cta_url' => $text('cta_url', 255, 'button link'),
    ];
    $hero = basename(trim((string)($src['hero_image'] ?? '')));
    if ($hero !== '' && !in_array($hero, $heroes, true)) { $bad[] = 'Pick a hero picture from the list.'; $hero = ''; }
    $row['hero_image'] = $hero;
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($src['promo_code'] ?? '')));
    $keep = strtoupper((string)($src['promo_code_was'] ?? ''));
    if ($code !== '' && !isset($liveCodes[$code]) && $code !== $keep) { $bad[] = 'Pick a live code from the list (Admin > Promos makes them).'; $code = ''; }
    $row['promo_code'] = $code !== '' ? $code : null;
    $bundle = (int)($src['bundle_product_id'] ?? 0);
    if ($bundle > 0 && !isset($bundles[$bundle])) { $bad[] = 'Pick a bundle from the list.'; $bundle = 0; }
    $row['bundle_product_id'] = $bundle > 0 ? $bundle : null;
    $row['promo_required'] = !empty($src['promo_required']) ? 1 : 0;
    $segment = (string)($src['segment'] ?? 'all');
    if (!isset(campaign_segments()[$segment])) $segment = 'all';
    $countries = array_values(array_filter((array)($src['countries'] ?? []), static fn($cc) => isset($countryList[(string)$cc])));
    $products = $segment === 'bought' ? array_values(array_filter(array_map('intval', (array)($src['product_ids'] ?? [])), static fn($pid) => isset($catalog[$pid]))) : [];
    $row['segment_json'] = campaign_segment_json($segment, $countries, $products);
    return $row;
};

$slugFor = static function (mysqli $db, string $name): string {
    $base = trim((string)preg_replace('/[^a-z0-9]+/', '_', strtolower($name)), '_');
    $base = substr($base !== '' ? $base : 'campaign', 0, 48);
    for ($n = 1; $n < 200; $n++) {
        $slug = $n === 1 ? $base : $base.'_'.$n;
        $find = $db->prepare('SELECT 1 FROM m_email_campaigns WHERE slug=? LIMIT 1');
        $find->bind_param('s', $slug);
        $find->execute();
        if (!$find->get_result()->fetch_row()) return $slug;
    }
    return $base.'_'.bin2hex(random_bytes(3));
};

$sample = static fn(string $cc): array => ['email' => 'ada@example.test', 'first' => 'Ada', 'country' => $cc];

/* ---------- actions ---------- */
$view = isset($_GET['new']) || isset($_GET['edit']) ? 'edit' : (isset($_GET['preview']) ? 'preview' : 'list');
$id = (int)($_GET['edit'] ?? ($_GET['preview'] ?? 0));
$cc = strtoupper((string)($_GET['cc'] ?? 'US')) === 'NG' ? 'NG' : 'US';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $cc = strtoupper((string)($_POST['cc'] ?? 'US')) === 'NG' ? 'NG' : 'US';
    $view = 'preview';
    $campaign = ($db && $ready && $id > 0) ? campaign_get($db, $id) : null;
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$db || !$ready) {
        $error = 'The database is not reachable (or migration 093 has not run), so nothing was saved.';
    } elseif ($action !== 'save' && !$campaign) {
        $error = 'That campaign was not found.'; $view = 'list';
    } elseif ($action === 'save') {
        $bad = [];
        $row = $readForm($_POST, $bad);
        if ($campaign && (string)$campaign['status'] !== 'draft') $bad[] = 'Only a draft can be edited. Cancel the schedule first.';
        if ($bad) {
            $errors = $bad; $view = 'edit'; $form = $row + ['id' => $id, 'status' => $campaign['status'] ?? 'draft', 'slug' => $campaign['slug'] ?? ''];
        } else {
            $cols = ['name', 'subject', 'preheader', 'eyebrow', 'heading', 'body_html', 'hero_image', 'cta_label', 'cta_url', 'promo_code', 'bundle_product_id', 'promo_required', 'segment_json'];
            $types = 'ssssssssssiis';
            $values = array_map(static fn($k) => $row[$k], $cols);
            if ($campaign) {
                $changed = array_values(array_filter($cols, static fn($k) => (string)($campaign[$k] ?? '') !== (string)($row[$k] ?? '')));
                $stmt = $db->prepare('UPDATE m_email_campaigns SET '.implode(',', array_map(static fn($k) => $k.'=?', $cols)).", updated_by=? WHERE id=? AND status='draft'");
                $bind = array_merge($values, [$operator, $id]);
                $stmt->bind_param($types.'si', ...$bind);
                if ($stmt->execute()) {
                    campaign_record($db, $campaign, $operator, 'saved', $changed ? 'changed: '.implode(', ', $changed) : 'no change',
                        array_intersect_key($campaign, array_flip($changed)), array_intersect_key($row, array_flip($changed)));
                    $msg = 'Saved. It stays a draft until you schedule it.';
                } else { $error = 'The campaign could not be saved. Try again.'; $view = 'edit'; $form = $row + ['id' => $id, 'status' => 'draft', 'slug' => $campaign['slug']]; }
            } else {
                $slug = $slugFor($db, $row['name']);
                $stmt = $db->prepare('INSERT INTO m_email_campaigns (slug,'.implode(',', $cols).",status,created_by,updated_by) VALUES (?,".implode(',', array_fill(0, count($cols), '?')).",'draft',?,?)");
                $bind = array_merge([$slug], $values, [$operator, $operator]);
                $stmt->bind_param('s'.$types.'ss', ...$bind);
                if ($stmt->execute()) {
                    $id = (int)$db->insert_id;
                    $created = campaign_get($db, $id);
                    if ($created) campaign_record($db, $created, $operator, 'created', 'new draft', null, ['status' => 'draft', 'name' => $row['name']]);
                    $msg = 'Draft created. It does not send until you schedule it.';
                } else { $error = 'The campaign could not be created. Try again.'; $view = 'edit'; $form = $row + ['id' => 0, 'status' => 'draft', 'slug' => '']; }
            }
        }
    } elseif ($action === 'duplicate') {
        $slug = $slugFor($db, (string)$campaign['slug'].'_copy');
        $name = mb_substr('Copy of '.(string)$campaign['name'], 0, 120);
        $stmt = $db->prepare("INSERT INTO m_email_campaigns (slug,name,status,subject,preheader,eyebrow,heading,body_html,hero_image,cta_label,cta_url,promo_code,bundle_product_id,promo_required,segment_json,suggested_at,send_zone,created_by,updated_by)
            SELECT ?,?,'draft',subject,preheader,eyebrow,heading,body_html,hero_image,cta_label,cta_url,promo_code,bundle_product_id,promo_required,segment_json,suggested_at,send_zone,?,? FROM m_email_campaigns WHERE id=?");
        $stmt->bind_param('ssssi', $slug, $name, $operator, $operator, $id);
        if ($stmt->execute() && $db->insert_id > 0) {
            $newId = (int)$db->insert_id;
            $copy = campaign_get($db, $newId);
            if ($copy) campaign_record($db, $copy, $operator, 'created', 'copy of '.$campaign['slug'], null, ['status' => 'draft', 'copy_of' => $campaign['slug']]);
            campaign_log($db, $id, $operator, 'duplicated', 'as '.$slug);
            $id = $newId; $view = 'edit';
            $msg = 'Copied as a new draft. Change what you need and save.';
        } else { $error = 'The copy could not be made. Try again.'; $view = 'list'; }
    } elseif ($action === 'cancel') {
        $result = campaign_cancel($db, $id, $operator);
        if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    } elseif ($action === 'test') {
        [$subject, $html, $renderError] = campaign_render($campaign, $sample($cc));
        if ($renderError !== '') {
            $error = 'The test was not sent: '.$renderError;
        } else {
            [$ok, $result] = mail_send_test((string)($_POST['test_to'] ?? ''), campaign_flow($campaign), $subject, $html, $operator);
            if ($ok) {
                campaign_record($db, $campaign, $operator, 'test_send', 'to '.email_mask(strtolower(trim((string)$_POST['test_to']))).' ('.$cc.' reader)');
                $msg = $result.' '.email_test_sends_left($operator).' test sends left this hour.';
            } else { $error = $result; }
        }
    } elseif ($action === 'schedule_check' || $action === 'schedule_confirm') {
        $local = trim((string)($_POST['send_date'] ?? '')).' '.trim((string)($_POST['send_time'] ?? ''));
        $at = campaign_parse_local($local, CAMPAIGN_ZONE);
        if (!$at) {
            $errors = ['Enter the send date and time (US Central).'];
        } elseif ($action === 'schedule_check') {
            $errors = campaign_validate($db, $campaign, $at, true);
            if (!$errors) $confirm = ['local' => $at->format('Y-m-d H:i'), 'count' => campaign_count($db, $campaign), 'at' => $at];
        } else {
            $result = campaign_schedule($db, $id, $at->format('Y-m-d H:i'), CAMPAIGN_ZONE, $operator);
            if ($result['ok']) $msg = 'Scheduled for '.campaign_time_text($result['send_at']).'. It is checked again just before it sends.';
            else $errors = $result['errors'];
        }
    } elseif ($action === 'send_now') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'SEND') {
            $errors = ['Type SEND in capitals to send this campaign now.'];
        } else {
            $result = campaign_send_now($db, $id, $operator);
            if ($result['ok']) $msg = 'Sending. The first '.CAMPAIGN_BATCH.' are queued; the rest follow every 15 minutes.';
            else $errors = $result['errors'];
        }
    } else {
        $error = 'Unknown action.';
    }
}

$campaign = ($db && $ready && $id > 0) ? campaign_get($db, $id) : null;
if ($view !== 'list' && !$campaign && !($view === 'edit' && $id === 0)) $view = 'list';

admin_head('Campaigns', 'campaigns');
admin_pagehead('Campaigns', 'Seasonal and one-off emails. Drafts never send until you schedule them. Times are US Central.');
if ($msg !== '') echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error !== '') echo '<div class="auth-alert">'.esc($error).'</div>';
if ($errors) {
    echo '<div class="auth-alert"><b>Fix these first:</b><ul style="margin:6px 0 0 18px">';
    foreach ($errors as $e) echo '<li>'.esc($e).'</li>';
    echo '</ul></div>';
}
if (!$ready) { echo '<div class="adm-panel"><p>Campaigns are not set up yet: migration 093 has not run on this database.</p></div>'; admin_foot(); exit; }
$csrf = csrf_token();
$statusWords = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'sending' => 'Sending', 'sent' => 'Sent', 'cancelled' => 'Canceled'];
?>
<div class="adm-filters">
  <a href="/m/admin/campaigns.php"<?= $view === 'list' ? ' class="on"' : '' ?>>All campaigns</a>
  <a href="/m/admin/campaigns.php?new=1"<?= $view === 'edit' && !$campaign ? ' class="on"' : '' ?>>New campaign</a>
  <a href="/m/admin/emails.php">Emails</a>
  <a href="/m/admin/broadcast.php">Quick broadcast</a>
</div>

<?php if ($view === 'list'):
    $rows = $db->query("SELECT * FROM m_email_campaigns ORDER BY FIELD(status,'sending','scheduled','draft','sent','cancelled'), id")->fetch_all(MYSQLI_ASSOC); ?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Campaign</th><th>Status</th><th>Who gets it</th><th>Audience now</th><th>Send time (CT)</th><th>Queued</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): $open = in_array($row['status'], ['draft', 'scheduled', 'sending'], true); ?>
      <tr>
        <td><b><?= esc((string)$row['name']) ?></b><br><span class="adm-muted"><?= esc((string)$row['subject']) ?></span></td>
        <td><?= a_pill($statusWords[(string)$row['status']] ?? (string)$row['status']) ?></td>
        <td><?= esc(campaign_segment_words($row)) ?></td>
        <td><?= $open ? number_format(campaign_count($db, $row)) : '&nbsp;' ?></td>
        <td><?php if (!empty($row['send_at'])): ?><?= esc(campaign_time_text((string)$row['send_at'])) ?><?php elseif ((string)$row['suggested_at'] !== ''): ?><span class="adm-muted">Suggested: <?= esc((string)$row['suggested_at']) ?></span><?php endif; ?></td>
        <td><?= (int)$row['queued_count'] ?></td>
        <td style="white-space:nowrap">
          <?php if ($row['status'] === 'draft'): ?><a href="/m/admin/campaigns.php?edit=<?= (int)$row['id'] ?>">Edit</a> &middot; <?php endif; ?>
          <a href="/m/admin/campaigns.php?preview=<?= (int)$row['id'] ?>">Preview</a> &middot;
          <form method="post" action="/m/admin/campaigns.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn-link" name="action" value="duplicate" style="background:none;border:0;padding:0;color:inherit;text-decoration:underline;cursor:pointer">Duplicate</button></form>
          <?php if (in_array($row['status'], ['scheduled', 'sending'], true)): ?> &middot;
          <form method="post" action="/m/admin/campaigns.php" style="display:inline" onsubmit="return confirm('Cancel this campaign?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button name="action" value="cancel" style="background:none;border:0;padding:0;color:inherit;text-decoration:underline;cursor:pointer">Cancel</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="adm-muted">No campaigns yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <p class="adm-muted" style="margin-top:14px;font-size:.85rem">A campaign goes out as a marketing email: only to people who said yes to email, with an unsubscribe link and our postal address, and never more often than the limits in Admin &gt; Emails &gt; Settings. It needs the broadcast_v1 switch in Admin &gt; Emails &gt; Switches (Brand Partner campaigns need PARTNER_EMAIL_ENABLED).</p>
</div>

<?php elseif ($view === 'edit'):
    $f = $form ?? ($campaign ?: ['id' => 0, 'status' => 'draft', 'slug' => '', 'name' => '', 'subject' => '', 'preheader' => '', 'eyebrow' => '', 'heading' => '', 'body_html' => "Hi {first},\n\n", 'hero_image' => '',
        'cta_label' => 'Shop now', 'cta_url' => '/m/shop.php', 'promo_code' => null, 'bundle_product_id' => null, 'promo_required' => 0, 'segment_json' => '{"segment":"all","countries":[],"product_ids":[]}']);
    $seg = campaign_segment($f);
    $editable = (string)($f['status'] ?? 'draft') === 'draft'; ?>
<div class="adm-panel adm-form">
  <?php if (!$editable): ?><p><b>This campaign is <?= esc($statusWords[(string)$f['status']] ?? (string)$f['status']) ?>.</b> Only a draft can be edited<?= in_array($f['status'], ['scheduled', 'sending'], true) ? ': cancel the schedule first' : ': duplicate it to make a new one' ?>.</p><?php endif; ?>
  <form method="post" action="/m/admin/campaigns.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
    <input type="hidden" name="promo_code_was" value="<?= esc((string)($campaign['promo_code'] ?? '')) ?>">
    <label class="field"><span>Campaign name (only you see it)</span><input type="text" name="name" value="<?= esc((string)$f['name']) ?>" maxlength="120" required></label>
    <div class="field-row">
      <label class="field"><span>Subject</span><input type="text" name="subject" value="<?= esc((string)$f['subject']) ?>" maxlength="160"></label>
      <label class="field"><span>Preheader (the line after the subject in the inbox)</span><input type="text" name="preheader" value="<?= esc((string)$f['preheader']) ?>" maxlength="190"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Eyebrow (small line above the heading, optional)</span><input type="text" name="eyebrow" value="<?= esc((string)$f['eyebrow']) ?>" maxlength="80"></label>
      <label class="field"><span>Heading</span><input type="text" name="heading" value="<?= esc((string)$f['heading']) ?>" maxlength="160"></label>
    </div>
    <label class="field"><span>Message (plain text; a blank line starts a new paragraph. The email starts with "Hi {first}," and ends with "The Upward team".)</span>
      <textarea name="body_html" rows="12"><?= esc((string)$f['body_html']) ?></textarea></label>
    <details style="margin:-6px 0 14px"><summary class="adm-muted">Merge tags you can use</summary>
      <table class="adm-table" style="margin-top:8px"><tbody>
      <?php foreach (campaign_merge_tags() as $tag => $what): ?><tr><td><code><?= esc($tag) ?></code></td><td><?= esc($what) ?></td></tr><?php endforeach; ?>
      </tbody></table></details>
    <div class="field-row">
      <label class="field"><span>Hero picture</span><select name="hero_image"><option value="">None</option>
        <?php foreach ($heroes as $file): ?><option value="<?= esc($file) ?>"<?= (string)$f['hero_image'] === $file ? ' selected' : '' ?>><?= esc($file) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Button label</span><input type="text" name="cta_label" value="<?= esc((string)$f['cta_label']) ?>" maxlength="60"></label>
      <label class="field"><span>Button link (a page on this site, or {bundle_url})</span><input type="text" name="cta_url" value="<?= esc((string)$f['cta_url']) ?>" maxlength="255"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Promo code</span><select name="promo_code"><option value="">None</option>
        <?php $current = strtoupper((string)($f['promo_code'] ?? ''));
        if ($current !== '' && !isset($liveCodes[$current])): ?><option value="<?= esc($current) ?>" selected><?= esc($current) ?> (not live)</option><?php endif;
        foreach ($liveCodes as $code => $label): ?><option value="<?= esc($code) ?>"<?= $current === $code ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Bundle</span><select name="bundle_product_id"><option value="0">None</option>
        <?php foreach ($bundles as $pid => $label): ?><option value="<?= (int)$pid ?>"<?= (int)($f['bundle_product_id'] ?? 0) === $pid ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>&nbsp;</span><span><input type="checkbox" name="promo_required" value="1"<?= !empty($f['promo_required']) ? ' checked' : '' ?>> Needs a live code or bundle to be scheduled</span></label>
    </div>
    <label class="field"><span>Who gets it</span><select name="segment">
      <?php foreach (campaign_segments() as $key => $label): ?><option value="<?= esc($key) ?>"<?= $seg['segment'] === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
    <fieldset class="field"><span>Only these countries (none ticked: every country)</span>
      <div style="display:flex;flex-wrap:wrap;gap:6px 16px">
      <?php foreach ($countryList as $code => $name): ?><label><input type="checkbox" name="countries[]" value="<?= esc($code) ?>"<?= in_array($code, $seg['countries'], true) ? ' checked' : '' ?>> <?= esc($name) ?></label><?php endforeach; ?>
      </div></fieldset>
    <fieldset class="field"><span>Products, for "People who bought one of the products I pick"</span>
      <div style="display:flex;flex-wrap:wrap;gap:6px 16px">
      <?php foreach ($catalog as $pid => $name): ?><label><input type="checkbox" name="product_ids[]" value="<?= (int)$pid ?>"<?= in_array($pid, $seg['product_ids'], true) ? ' checked' : '' ?>> <?= esc($name) ?></label><?php endforeach; ?>
      </div></fieldset>
    <?php if ($editable): ?><div class="adm-form-actions"><button class="btn btn-teal">Save draft</button></div><?php endif; ?>
  </form>
  <p class="adm-muted" style="margin-top:14px;font-size:.85rem">Saving keeps it a draft. Words about the Brand Partner program, long dashes and cure, treat, prevent or diagnose are stopped when you schedule.</p>
</div>

<?php else:
    $c = $campaign;
    $flow = campaign_flow($c);
    $kind = email_flow_kind($flow);
    [$subject, $html, $renderError, $preheader] = campaign_render($c, $sample($cc));
    $footer = email_footer_notice($flow, $kind, 'ada@example.test', app_url().'/unsubscribe.php');
    $shown = str_replace(['{{FOOTER_NOTICE}}', '{{UNSUB}}'], [$footer, app_url().'/unsubscribe.php'], $html);
    $flowStatus = email_flow_status($flow);
    $suggested = null;
    if ((string)$c['suggested_at'] !== '') $suggested = DateTimeImmutable::createFromFormat('D, M j, Y, g:i A', preg_replace('/ CT$/', '', (string)$c['suggested_at']), new DateTimeZone(CAMPAIGN_ZONE)) ?: null;
    $logRows = $db->query('SELECT * FROM m_email_campaign_log WHERE campaign_id='.(int)$c['id'].' ORDER BY id DESC LIMIT 20')->fetch_all(MYSQLI_ASSOC); ?>
<div class="adm-panel">
  <p><b><?= esc((string)$c['name']) ?></b> &middot; <?= a_pill($statusWords[(string)$c['status']] ?? (string)$c['status']) ?> &middot; <?= esc(campaign_segment_words($c)) ?>
    <?php if (!empty($c['send_at'])): ?> &middot; <?= esc(campaign_time_text((string)$c['send_at'])) ?><?php endif; ?>
    <?php if ($c['status'] === 'draft'): ?> &middot; <a href="/m/admin/campaigns.php?edit=<?= (int)$c['id'] ?>">Edit</a><?php endif; ?></p>
  <?php if (!$flowStatus['on']): ?><p class="adm-muted">Right now this email cannot go out: <?= esc((string)$flowStatus['reason']) ?> A scheduled campaign waits for it.</p><?php endif; ?>
  <div class="adm-filters">
    <a href="/m/admin/campaigns.php?preview=<?= (int)$c['id'] ?>&amp;cc=US"<?= $cc === 'US' ? ' class="on"' : '' ?>>Reader in the US</a>
    <a href="/m/admin/campaigns.php?preview=<?= (int)$c['id'] ?>&amp;cc=NG"<?= $cc === 'NG' ? ' class="on"' : '' ?>>Reader in Nigeria</a>
  </div>
  <?php if ($renderError !== ''): ?>
    <p class="auth-alert">This campaign cannot be shown yet: <?= esc($renderError) ?></p>
  <?php else: ?>
    <table class="adm-table"><tbody>
      <tr><td>Subject</td><td><b><?= esc($subject) ?></b></td></tr>
      <tr><td>Preheader</td><td><?= esc($preheader) ?></td></tr>
      <tr><td>Kind</td><td><?= esc(email_kind_words($kind)) ?> (sent as <?= esc($flow) ?>)</td></tr>
      <tr><td>Sample reader</td><td>Ada, ada@example.test, <?= $cc === 'NG' ? 'Nigeria' : 'United States' ?></td></tr>
    </tbody></table>
    <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:flex-start;margin-top:14px">
      <div><div class="adm-muted">Desktop, 600 px</div><iframe title="Desktop preview" srcdoc="<?= esc($shown) ?>" style="width:640px;height:900px;border:1px solid #ddd;background:#fff"></iframe></div>
      <div><div class="adm-muted">Phone, 375 px</div><iframe title="Phone preview" srcdoc="<?= esc($shown) ?>" style="width:375px;height:900px;border:1px solid #ddd;background:#fff"></iframe></div>
    </div>
    <details style="margin-top:14px"><summary>Plain-text version</summary><pre style="white-space:pre-wrap;font-size:.85rem"><?= esc(mail_html_to_text($shown)) ?></pre></details>
  <?php endif; ?>
</div>

<div class="adm-panel adm-form">
  <h3>Send a test</h3>
  <form method="post" action="/m/admin/campaigns.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="cc" value="<?= esc($cc) ?>">
    <div class="field-row" style="align-items:end">
      <label class="field"><span>Send to</span><input type="email" name="test_to" placeholder="you@example.com" required></label>
      <div class="adm-form-actions"><button class="btn btn-out" name="action" value="test">Send test (<?= $cc === 'NG' ? 'Nigeria' : 'US' ?> reader)</button></div>
    </div>
  </form>
  <p class="adm-muted" style="font-size:.85rem">The subject starts with [TEST]. <?= email_test_sends_left($operator) ?> test sends left this hour.</p>
</div>

<?php if ($c['status'] === 'draft'): ?>
<div class="adm-panel adm-form">
  <h3>Schedule</h3>
  <?php if ($confirm): ?>
    <p>This goes to <b><?= number_format((int)$confirm['count']) ?></b> <?= (int)$confirm['count'] === 1 ? 'person' : 'people' ?> (<?= esc(campaign_segment_words($c)) ?>) on <b><?= esc(campaign_time_text($confirm['at'])) ?></b>. <?= esc(campaign_estimate((int)$confirm['count'])) ?></p>
    <form method="post" action="/m/admin/campaigns.php">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <input type="hidden" name="send_date" value="<?= esc($confirm['at']->format('Y-m-d')) ?>"><input type="hidden" name="send_time" value="<?= esc($confirm['at']->format('H:i')) ?>">
      <button class="btn btn-teal" name="action" value="schedule_confirm">Schedule for <?= esc($confirm['at']->format('D, M j, Y')) ?> at <?= esc($confirm['at']->format('g:i A')) ?> CT</button>
      <a href="/m/admin/campaigns.php?preview=<?= (int)$c['id'] ?>" style="margin-left:12px">Change the time</a>
    </form>
  <?php else: ?>
    <form method="post" action="/m/admin/campaigns.php">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <div class="field-row" style="align-items:end">
        <label class="field"><span>Date (US Central)</span><input type="date" name="send_date" value="<?= esc($suggested ? $suggested->format('Y-m-d') : '') ?>" required></label>
        <label class="field"><span>Time (US Central)</span><input type="time" name="send_time" value="<?= esc($suggested ? $suggested->format('H:i') : '10:00') ?>" required></label>
        <div class="adm-form-actions"><button class="btn btn-teal" name="action" value="schedule_check">Check and schedule</button></div>
      </div>
    </form>
    <?php if ((string)$c['suggested_at'] !== ''): ?><p class="adm-muted" style="font-size:.85rem">Suggested: <?= esc((string)$c['suggested_at']) ?>.</p><?php endif; ?>
  <?php endif; ?>
  <h3 style="margin-top:18px">Send now</h3>
  <form method="post" action="/m/admin/campaigns.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
    <div class="field-row" style="align-items:end">
      <label class="field"><span>Type SEND to send it now</span><input type="text" name="confirm_word" autocomplete="off" required></label>
      <div class="adm-form-actions"><button class="btn btn-out" name="action" value="send_now">Send now</button></div>
    </div>
  </form>
</div>
<?php elseif (in_array($c['status'], ['scheduled', 'sending'], true)): ?>
<div class="adm-panel adm-form">
  <form method="post" action="/m/admin/campaigns.php" onsubmit="return confirm('Cancel this campaign?')">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
    <p><?= $c['status'] === 'sending' ? (int)$c['queued_count'].' queued so far. Canceling takes the emails that have not gone yet off the queue.' : 'Canceling makes it a draft again.' ?></p>
    <button class="btn btn-out" name="action" value="cancel">Cancel this campaign</button>
  </form>
</div>
<?php endif; ?>

<div class="adm-panel">
  <h3>History</h3>
  <table class="adm-table"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Detail</th></tr></thead><tbody>
  <?php foreach ($logRows as $l): ?><tr><td><?= esc(campaign_time_text((string)$l['created_at'])) ?></td><td><?= esc((string)$l['actor']) ?></td><td><?= esc((string)$l['action']) ?></td><td><?= esc((string)$l['detail']) ?></td></tr><?php endforeach; ?>
  <?php if (!$logRows): ?><tr><td colspan="4" class="adm-muted">Nothing yet.</td></tr><?php endif; ?>
  </tbody></table>
</div>
<?php endif; ?>
<?php admin_foot(); ?>
