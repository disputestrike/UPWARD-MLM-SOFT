<?php
declare(strict_types=1);
/* Admin Countries & rates: each country's currency, sales rate (local per $1 of price),
   commission rate (local per point of pay), payout minimum, shipping, VAT, whether shoppers
   can choose it and which country is the default. Every change needs a reason and is written
   to m_country_rate_history with the rates in force, the previous rates and each changed field. */
require_once __DIR__.'/inc.php';
admin_guard();

$db = db(); $message = ''; $error = '';
$canEdit = admin_role_allows(['finance','admin']) || !admin_operator_auth_requested();
$editCode = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($_GET['code'] ?? '')));
$new = isset($_GET['new']);
$posted = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $posted = $_POST;
  $isNew = (string)($_POST['mode'] ?? '') === 'add';
  if (!$canEdit) $error = 'Your role cannot change countries or rates.';
  elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (!$db) $error = 'The database is unavailable.';
  else {
    $result = pricing_country_save($db, $_POST, admin_operator_id() ?: 'legacy-admin', (string)($_POST['reason'] ?? ''), $isNew);
    if ($result['ok']) { header('Location: /m/admin/countries.php?saved='.rawurlencode(strtoupper((string)($_POST['country_code'] ?? ''))).(empty($result['changes']) ? '&nochange=1' : '')); exit; }
    $error = $result['message'];
  }
  $editCode = $isNew ? '' : strtoupper((string)($_POST['country_code'] ?? ''));
  $new = $isNew;
}
if (isset($_GET['saved'])) $message = isset($_GET['nochange']) ? 'No changes to save.' : 'Country '.strtoupper(preg_replace('/[^A-Za-z]/', '', (string)$_GET['saved'])).' saved.';

$csrf = csrf_token();
$countries = countries_all(false, true);
$defaultCode = strtoupper((string)setting('default_country', 'US'));

/* A stored decimal without trailing zeros: 1500.0000 -> 1500, 7.500 -> 7.5. */
function countries_num($value): string {
  $text = (string)$value;
  return strpos($text, '.') === false ? $text : rtrim(rtrim($text, '0'), '.');
}
function countries_field(array $row, array $posted, string $field, string $fallback = ''): string {
  if (array_key_exists($field, $posted)) return (string)$posted[$field];
  return array_key_exists($field, $row) ? (string)$row[$field] : $fallback;
}

admin_head('Countries & rates', 'countries');

if ($new || ($editCode !== '' && isset($countries[$editCode]))) {
  $row = $new ? [] : $countries[$editCode];
  $isDefault = !$new && $defaultCode === $editCode;
  admin_pagehead($new ? 'Add a country' : 'Edit '.$row['name'].' ('.$editCode.')', 'Rates are the owner\'s policy numbers, not exchange-rate feeds. Orders already placed keep the rates frozen on them.');
  if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
  $checked = function(string $field, bool $default) use ($row, $posted): string {
    if ($posted) return !empty($posted[$field]) ? ' checked' : '';
    if ($field === 'is_default') return $default ? ' checked' : '';
    return array_key_exists($field, $row) ? ((int)$row[$field] === 1 ? ' checked' : '') : ($default ? ' checked' : '');
  };
  ?>
  <div class="adm-panel adm-form"><form method="post" action="/m/admin/countries.php<?= $new ? '?new=1' : '?code='.esc($editCode) ?>">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="mode" value="<?= $new ? 'add' : 'edit' ?>">
    <div class="field-row">
      <label class="field"><span>Country code (2 letters)</span><input name="country_code" maxlength="2" pattern="[A-Za-z]{2}" value="<?= esc(countries_field($row, $posted, 'country_code')) ?>" required<?= $new ? '' : ' readonly' ?>></label>
      <label class="field"><span>Country name</span><input name="name" maxlength="80" value="<?= esc(countries_field($row, $posted, 'name')) ?>" required></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Currency (3 letters)</span><input name="currency" maxlength="3" pattern="[A-Za-z]{3}" value="<?= esc(countries_field($row, $posted, 'currency')) ?>" required></label>
      <label class="field"><span>Currency symbol</span><input name="currency_symbol" maxlength="8" value="<?= esc(countries_field($row, $posted, 'currency_symbol')) ?>"></label>
      <label class="field"><span>Order in lists</span><input type="number" name="sort_order" min="0" max="100000" value="<?= esc(countries_field($row, $posted, 'sort_order', '100')) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Sales rate <span class="adm-muted">local currency per $1 of price</span></span><input type="number" name="sales_rate" min="0.0001" step="0.0001" value="<?= esc(countries_field($row, $posted, 'sales_rate')) ?>" required></label>
      <label class="field"><span>Commission rate <span class="adm-muted">local currency per point of pay</span></span><input type="number" name="commission_rate" min="0.0001" step="0.0001" value="<?= esc(countries_field($row, $posted, 'commission_rate')) ?>" required></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Payout minimum <span class="adm-muted">local currency</span></span><input type="number" name="payout_minimum_local" min="0" step="0.01" value="<?= esc(countries_field($row, $posted, 'payout_minimum_local', '0')) ?>" required></label>
      <label class="field"><span>VAT % <span class="adm-muted">added to the discounted product total, not shipping</span></span><input type="number" name="vat_rate" min="0" max="100" step="0.001" value="<?= esc(countries_field($row, $posted, 'vat_rate', '0')) ?>" required></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Flat shipping <span class="adm-muted">local currency per order</span></span><input type="number" name="shipping_flat_local" min="0" step="0.01" value="<?= esc(countries_field($row, $posted, 'shipping_flat_local', '0')) ?>" required></label>
      <label class="field"><span>Free shipping from <span class="adm-muted">local order value; 0 = never free</span></span><input type="number" name="free_shipping_threshold_local" min="0" step="0.01" value="<?= esc(countries_field($row, $posted, 'free_shipping_threshold_local', '0')) ?>" required></label>
    </div>
    <p class="adm-muted" style="margin:0 0 12px">A US-dollar country at a sales rate of 1 with both shipping numbers at 0 keeps the SHIPPING_FLAT_RATE and FREE_SHIPPING_THRESHOLD environment values. Any other country with both at 0 ships free.</p>
    <label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="enabled" value="1" style="width:auto"<?= $checked('enabled', false) ?>> <span>Enabled: shoppers can choose this country and see its prices</span></label>
    <label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="is_default" value="1" style="width:auto"<?= $checked('is_default', $isDefault) ?>> <span>Default country for new visitors</span></label>
    <label class="field"><span>Reason for the change (required, kept in the rate history)</span><input name="reason" maxlength="255" required></label>
    <?php if ($canEdit): ?><button class="btn btn-teal" type="submit"><?= $new ? 'Add country' : 'Save country' ?></button><?php endif; ?> <a class="btn btn-out" href="/m/admin/countries.php">Back</a>
  </form></div>
  <?php if (!$new): $history = pricing_country_history($editCode, 50); ?>
  <div class="adm-panel"><h2 class="adm-panel-h">History for <?= esc($editCode) ?></h2>
    <table class="adm-table"><thead><tr><th>When</th><th class="r">Sales rate</th><th class="r">Commission rate</th><th>Changed</th><th>By</th><th>Reason</th></tr></thead><tbody>
    <?php if (!$history): ?><tr><td colspan="6" class="adm-empty">No changes recorded since the country was set up.</td></tr><?php else: foreach ($history as $h): $changes = json_decode((string)($h['changes_json'] ?? ''), true); ?>
      <tr><td><?= esc($h['changed_at']) ?></td>
        <td class="r"><?= $h['old_sales_rate'] !== null && abs((float)$h['old_sales_rate'] - (float)$h['sales_rate']) > 0.00001 ? esc(countries_num($h['old_sales_rate'])).' &rarr; ' : '' ?><?= esc(countries_num($h['sales_rate'])) ?></td>
        <td class="r"><?= $h['old_commission_rate'] !== null && abs((float)$h['old_commission_rate'] - (float)$h['commission_rate']) > 0.00001 ? esc(countries_num($h['old_commission_rate'])).' &rarr; ' : '' ?><?= esc(countries_num($h['commission_rate'])) ?></td>
        <td><?php if (is_array($changes)) { $parts = []; foreach ($changes as $field => $change) $parts[] = $field.': '.(is_scalar($change['old'] ?? null) ? (string)$change['old'] : '—').' → '.(is_scalar($change['new'] ?? null) ? (string)$change['new'] : '—'); echo esc(implode('; ', $parts)); } ?></td>
        <td><?= esc($h['changed_by']) ?></td><td><?= esc($h['reason']) ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
  <?php endif;
  admin_foot(); exit;
}

admin_pagehead('Countries & rates', count($countries).' countries. Sales rate converts catalogue prices; commission rate converts points at payout. Orders freeze both.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<?php if ($canEdit): ?><p><a class="btn btn-teal" href="?new=1">Add country</a></p><?php endif; ?>
<div class="adm-panel"><table class="adm-table"><thead><tr><th>Country</th><th>Currency</th><th class="r">Sales rate</th><th class="r">Commission rate</th><th class="r">Payout minimum</th><th class="r">Shipping</th><th class="r">VAT</th><th>Status</th><th></th></tr></thead><tbody>
<?php if (!$countries): ?><tr><td colspan="9" class="adm-empty">No countries. Run the database migrations.</td></tr><?php else: foreach ($countries as $code => $c): $cur = (string)$c['currency']; ?>
  <tr><td><?= esc($c['name']) ?> <span class="adm-muted"><?= esc((string)$code) ?></span><?= $defaultCode === (string)$code ? ' <span class="apill ok">default</span>' : '' ?></td>
    <td><?= esc($cur.' '.$c['currency_symbol']) ?></td>
    <td class="r"><?= esc(countries_num($c['sales_rate'])) ?></td>
    <td class="r"><?= esc(countries_num($c['commission_rate'])) ?></td>
    <td class="r"><?= esc(money_in((float)$c['payout_minimum_local'], $cur)) ?></td>
    <td class="r"><?php if (pricing_country_shipping_configured($c)): ?><?= esc(money_in((float)$c['shipping_flat_local'], $cur)) ?><?= (float)$c['free_shipping_threshold_local'] > 0 ? '<br><span class="adm-muted">free from '.esc(money_in((float)$c['free_shipping_threshold_local'], $cur)).'</span>' : '' ?><?php elseif (pricing_country_uses_env_shipping($c)): ?><span class="adm-muted">environment rate</span><?php else: ?>free<?php endif; ?></td>
    <td class="r"><?= esc(countries_num(number_format((float)$c['vat_rate'], 3))) ?>%</td>
    <td><?= a_pill((int)$c['enabled'] === 1 ? 'active' : 'disabled') ?></td>
    <td><a class="adm-link" href="?code=<?= esc((string)$code) ?>"><?= $canEdit ? 'Edit' : 'View' ?></a></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<?php $recent = pricing_country_history('', 20); ?>
<div class="adm-panel"><h2 class="adm-panel-h">Recent rate history</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>Country</th><th class="r">Sales rate</th><th class="r">Commission rate</th><th>By</th><th>Reason</th></tr></thead><tbody>
  <?php if (!$recent): ?><tr><td colspan="6" class="adm-empty">No changes yet.</td></tr><?php else: foreach ($recent as $h): ?>
    <tr><td><?= esc($h['changed_at']) ?></td><td><?= esc($h['country_code']) ?></td><td class="r"><?= esc(countries_num($h['sales_rate'])) ?></td><td class="r"><?= esc(countries_num($h['commission_rate'])) ?></td><td><?= esc($h['changed_by']) ?></td><td><?= esc($h['reason']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
<?php admin_foot(); ?>
