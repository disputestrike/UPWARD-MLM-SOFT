<?php
/* Admin (admin role only): company details used across the site and in policy pages, and
   the footer "Help" links. Every change is audited with the operator and reason. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$errors = [];
$posted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $errors[] = 'Your session expired. Please try again.';
  } elseif (!$db) {
    $errors[] = 'The database is not available.';
  } else {
    try {
      $errors = content_site_settings_save($db, $_POST, content_operator());
    } catch (InvalidArgumentException|RuntimeException $failure) {
      $errors[] = $failure->getMessage();
    }
    if (!$errors) { header('Location: /m/admin/site-settings.php?saved=1'); exit; }
  }
  $posted = $_POST;
}

$company = [];
foreach (['legal_name','address','support_email','phone','whatsapp','ship_from_ng','ship_phone_ng','statement','instagram','facebook','tiktok','youtube','x','pinterest','linkedin'] as $key) $company[$key] = $posted !== null ? trim((string)($posted[$key] ?? '')) : company_setting($key);
if ($posted !== null) {
  $links = [];
  foreach ((array)($posted['footer_label'] ?? []) as $i => $label) $links[] = ['label'=>(string)$label, 'url'=>(string)(((array)($posted['footer_url'] ?? []))[$i] ?? '')];
} else {
  $links = content_footer_links();
}
$links = array_values(array_filter($links, static fn($l) => trim($l['label']) !== '' || trim($l['url']) !== ''));
for ($i = 0; $i < 3; $i++) $links[] = ['label'=>'', 'url'=>''];

$csrf = csrf_token();
admin_head('Site settings', 'site-settings');
admin_pagehead('Site settings', 'Company details shown in the footer, on the contact page and in policy pages ({{legal_name}}, {{support_email}}, {{phone}}), and the footer Help links. The street address is printed in emails only.');
if (isset($_GET['saved'])) echo '<div class="auth-alert adm-ok">Saved.</div>';
if ($errors) echo '<div class="auth-alert">'.implode('<br>', array_map('esc', $errors)).'</div>';
?>
<form method="post" action="/m/admin/site-settings.php">
  <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
  <div class="adm-panel adm-form">
    <h2 class="adm-panel-h">Company details</h2>
    <div class="field-row">
      <label class="field"><span>Legal name</span><input type="text" name="legal_name" maxlength="190" required value="<?= esc($company['legal_name']) ?>"></label>
      <label class="field"><span>Support email (contact form messages go here)</span><input type="email" name="support_email" maxlength="190" required value="<?= esc($company['support_email']) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Address</span><input type="text" name="address" maxlength="255" value="<?= esc($company['address']) ?>"></label>
      <label class="field"><span>Phone (optional; hidden when blank)</span><input type="text" name="phone" maxlength="40" value="<?= esc($company['phone']) ?>"></label>
      <label class="field"><span>Ship-from address on Nigerian shipping labels</span><input type="text" name="ship_from_ng" maxlength="255" value="<?= esc($company['ship_from_ng']) ?>"></label>
      <label class="field"><span>Ship-from phone on Nigerian shipping labels</span><input type="text" name="ship_phone_ng" maxlength="40" value="<?= esc($company['ship_phone_ng']) ?>"></label>
    </div>
  </div>

  <div class="adm-panel adm-form">
    <h2 class="adm-panel-h">Contact, card statement and social</h2>
    <p class="adm-muted" style="font-size:.85rem">The street address stays off the website, as Seed, IM8 and UMZU do (it is printed in every email, as the law asks). WhatsApp adds a button to the chat widget and the contact page. The statement name is what shoppers see on their card statement.</p>
    <div class="field-row">
      <label class="field"><span>WhatsApp number (optional)</span><input type="text" name="whatsapp" maxlength="24" value="<?= esc($company['whatsapp']) ?>" placeholder="+1 972 555 0100"></label>
      <label class="field"><span>Card statement name</span><input type="text" name="statement" maxlength="40" value="<?= esc($company['statement']) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Instagram</span><input type="url" name="instagram" maxlength="255" value="<?= esc($company['instagram']) ?>" placeholder="https://instagram.com/..."></label>
      <label class="field"><span>Facebook</span><input type="url" name="facebook" maxlength="255" value="<?= esc($company['facebook']) ?>" placeholder="https://facebook.com/..."></label>
    </div>
    <div class="field-row">
      <label class="field"><span>TikTok</span><input type="url" name="tiktok" maxlength="255" value="<?= esc($company['tiktok']) ?>" placeholder="https://tiktok.com/@..."></label>
      <label class="field"><span>YouTube</span><input type="url" name="youtube" maxlength="255" value="<?= esc($company['youtube']) ?>" placeholder="https://youtube.com/@..."></label>
    </div>
    <div class="field-row">
      <label class="field"><span>X</span><input type="url" name="x" maxlength="255" value="<?= esc($company['x']) ?>" placeholder="https://x.com/..."></label>
      <label class="field"><span>Pinterest</span><input type="url" name="pinterest" maxlength="255" value="<?= esc($company['pinterest']) ?>" placeholder="https://pinterest.com/..."></label>
    </div>
    <div class="field-row">
      <label class="field"><span>LinkedIn</span><input type="url" name="linkedin" maxlength="255" value="<?= esc($company['linkedin']) ?>" placeholder="https://linkedin.com/company/..."></label>
    </div>
  </div>

  <div class="adm-panel adm-form">
    <h2 class="adm-panel-h">Footer Help links</h2>
    <p class="adm-muted" style="font-size:.85rem">Shown in this order. Use a page on this site (/m/faq.php) or an http(s), mailto: or tel: address. Clear both boxes to remove a link; remove them all to hide the column. Privacy and Terms always stay in the bottom line of the footer.</p>
    <table class="adm-table">
      <thead><tr><th style="width:36%">Label</th><th>Link</th></tr></thead>
      <tbody>
      <?php foreach ($links as $link): ?>
        <tr><td><input type="text" name="footer_label[]" maxlength="60" value="<?= esc($link['label']) ?>" style="width:100%"></td><td><input type="text" name="footer_url[]" maxlength="255" value="<?= esc($link['url']) ?>" style="width:100%"></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="adm-panel adm-form">
    <label class="field"><span>Reason for this change (kept in the audit log)</span><input type="text" name="reason" maxlength="255" required value="<?= esc((string)($posted['reason'] ?? '')) ?>"></label>
    <div class="adm-form-actions"><button class="btn" type="submit">Save settings</button></div>
  </div>
</form>

<?php $audit = settings_audit_recent(25, 'content.'); ?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Recent changes</h2>
  <table class="adm-table">
    <thead><tr><th>When</th><th>Setting</th><th>By</th><th>Reason</th><th>New value</th></tr></thead>
    <tbody>
    <?php if (!$audit): ?>
      <tr><td colspan="5" class="adm-empty">No changes recorded yet.</td></tr>
    <?php else: foreach ($audit as $row): ?>
      <tr><td class="adm-muted"><?= esc($row['changed_at']) ?></td><td><code class="adm-code"><?= esc($row['setting_key']) ?></code></td><td><?= esc($row['changed_by']) ?></td><td><?= esc($row['reason']) ?></td><td class="adm-muted" style="max-width:340px;word-break:break-word"><?= esc(mb_strimwidth((string)$row['new_value_json'], 0, 160, '…')) ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
