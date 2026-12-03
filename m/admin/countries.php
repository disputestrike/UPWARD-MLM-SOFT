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
  elseif ((string)($_POST['act'] ?? '') === 'commission_decide') {
    /* a second finance or admin person decides a waiting commission rate change (pricing_commission_rate_decide) */
    $result = pricing_commission_rate_decide($db, (string)($_POST['country_code'] ?? ''), admin_operator_id(), (string)($_POST['decision'] ?? '') === 'approve');
    if ($result['ok']) { header('Location: /m/admin/countries.php?decided='.rawurlencode((string)$result['message'])); exit; }
    $error = $result['message'];
  } else {
    $result = pricing_country_save($db, $_POST, admin_operator_id() ?: 'legacy-admin', (string)($_POST['reason'] ?? ''), $isNew);
    if ($result['ok'] && isset($result['changes']['commission_rate_pending'])) { header('Location: /m/admin/countries.php?decided='.rawurlencode((string)$result['message'])); exit; }
    if ($result['ok']) { header('Location: /m/admin/countries.php?saved='.rawurlencode(strtoupper((string)($_POST['country_code'] ?? ''))).(empty($result['changes']) ? '&nochange=1' : '')); exit; }
    $error = $result['message'];
  }
  $editCode = $isNew ? '' : strtoupper((string)($_POST['country_code'] ?? ''));
  $new = $isNew;
}
if (isset($_GET['decided'])) $message = substr((string)$_GET['decided'], 0, 200);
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
    if ($field === 'enabled' && isset($_GET['approve'])) return ' checked';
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
    <?php /* Delivery is edited in one place. Once a country has delivery zones (Admin > Shipping) the zones decide what
             checkout charges, so the two numbers here are kept as they are and not offered for editing: changing them
             did nothing (go-live audit 2026-11-12, #109). */
    $zoneCount = (!$new && function_exists('shipping_zones_for')) ? count(shipping_zones_for($editCode)) : 0;
    if ($zoneCount > 0): ?>
    <input type="hidden" name="shipping_flat_local" value="<?= esc(countries_field($row, $posted, 'shipping_flat_local', '0')) ?>">
    <input type="hidden" name="free_shipping_threshold_local" value="<?= esc(countries_field($row, $posted, 'free_shipping_threshold_local', '0')) ?>">
    <p class="adm-muted" style="margin:0 0 12px"><b>Delivery prices:</b> set in <a class="adm-link" href="/m/admin/shipping.php?c=<?= esc($editCode) ?>">Admin &gt; Shipping</a> (<?= (int)$zoneCount ?> delivery zone<?= $zoneCount === 1 ? '' : 's' ?> for this country, each with its own price and free-delivery level).</p>
    <?php else: ?>
    <div class="field-row">
      <label class="field"><span>Flat shipping <span class="adm-muted">local currency per order</span></span><input type="number" name="shipping_flat_local" min="0" step="0.01" value="<?= esc(countries_field($row, $posted, 'shipping_flat_local', '0')) ?>" required></label>
      <label class="field"><span>Free shipping from <span class="adm-muted">local order value; 0 = never free</span></span><input type="number" name="free_shipping_threshold_local" min="0" step="0.01" value="<?= esc(countries_field($row, $posted, 'free_shipping_threshold_local', '0')) ?>" required></label>
    </div>
    <p class="adm-muted" style="margin:0 0 12px">These two numbers apply while the country has no delivery zones. Add zones in Admin &gt; Shipping to price delivery by state, city or ZIP code; from then on the zones decide. A country with both numbers at 0 and no zones ships free.</p>
    <?php endif; ?>
    <label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="enabled" value="1" style="width:auto"<?= $checked('enabled', false) ?>> <span>Enabled: shoppers can choose this country and see its prices</span></label>
    <label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="brand_partner_program" value="1" style="width:auto"<?= $checked('brand_partner_program', false) ?>> <span>Brand Partner program (MLM): people here can join, enroll and earn, and see the program on the website. Off = retail only: sales here earn no PV or commission.</span></label>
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

$approvedCount = count(array_filter($countries, static fn($c) => (int)$c['enabled'] === 1));
admin_pagehead('Countries & rates', count($countries).' countries listed, '.$approvedCount.' approved. Only approved countries show local prices and convert; everyone else sees the default country\'s prices (US dollars). To approve a country: open it, tick Approved, set the sales and commission rates, give a reason and save. Orders freeze both rates.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
foreach ($countries as $pc => $prow) { $pend = pricing_commission_rate_pending((string)$pc); if (!$pend) continue; ?>
<div class="adm-panel" style="border-color:var(--gold,#b8862b)"><b>Commission rate change waiting for approval: <?= esc((string)$prow['name']) ?> (<?= esc((string)$pc) ?>)</b>
  <p class="adm-muted" style="margin:.3rem 0 .6rem"><?= esc(countries_num($prow['commission_rate'])) ?> &rarr; <b><?= esc(countries_num($pend['rate'])) ?></b>, asked for by <?= esc((string)$pend['by']) ?> on <?= esc((string)$pend['at']) ?>: <?= esc((string)$pend['reason']) ?>. A different finance or admin person decides it.</p>
  <?php if ($canEdit): ?><form method="post" style="display:flex;gap:8px;margin:0"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="commission_decide"><input type="hidden" name="country_code" value="<?= esc((string)$pc) ?>"><button class="btn btn-teal" name="decision" value="approve">Approve</button><button class="btn btn-out" name="decision" value="reject">Reject</button></form><?php endif; ?>
</div>
<?php } ?>
<?php
/* Partners per country (their profile), so it is clear which countries matter first. */
$partnerCounts = [];
if ($db && ($pc = $db->query("SELECT country_code,COUNT(*) n FROM m_member_profiles WHERE country_code<>'' GROUP BY country_code"))) while ($r = $pc->fetch_assoc()) $partnerCounts[(string)$r['country_code']] = (int)$r['n'];
uasort($countries, static function ($x, $y) use ($partnerCounts) {
  return [-(int)$x['enabled'], -($partnerCounts[(string)$x['country_code']] ?? 0), (string)$x['name']] <=> [-(int)$y['enabled'], -($partnerCounts[(string)$y['country_code']] ?? 0), (string)$y['name']];
});
$showAll = isset($_GET['all']);
?>
<p style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
  <input id="country-search" type="search" placeholder="Search all <?= count($countries) ?> countries" style="padding:.55rem .8rem;border:1px solid var(--line);border-radius:8px;min-width:260px" aria-label="Search countries">
  <a class="btn btn-out" href="?<?= $showAll ? '' : 'all=1' ?>"><?= $showAll ? 'Show approved only' : 'Show all countries' ?></a>
  <?php if ($canEdit): ?><a class="btn btn-teal" href="?new=1">Add a country not in the list</a><?php endif; ?>
</p>
<div class="adm-panel"><table class="adm-table" id="country-table"><thead><tr><th>Country</th><th>Currency</th><th class="r">Partners</th><th class="r">Sales rate</th><th class="r">Commission rate</th><th class="r">Payout minimum</th><th class="r">Shipping</th><th class="r">VAT</th><th>Status</th><th></th></tr></thead><tbody>
<?php if (!$countries): ?><tr><td colspan="10" class="adm-empty">No countries. Run the database migrations.</td></tr><?php else: foreach ($countries as $code => $c): $cur = (string)$c['currency']; $on = (int)$c['enabled'] === 1; ?>
  <tr data-name="<?= esc(mb_strtolower($c['name'].' '.$code.' '.$cur)) ?>" data-on="<?= $on ? '1' : '0' ?>"<?= (!$on && !$showAll) ? ' hidden' : '' ?>><td><?= esc($c['name']) ?> <span class="adm-muted"><?= esc((string)$code) ?></span><?= $defaultCode === (string)$code ? ' <span class="apill ok">default</span>' : '' ?></td>
    <td><?= esc(trim($cur.' '.$c['currency_symbol'])) ?></td>
    <td class="r"><?= ($partnerCounts[(string)$code] ?? 0) > 0 ? esc(number_format($partnerCounts[(string)$code])) : '<span class="adm-muted">0</span>' ?></td>
    <?php if ($on): ?>
    <td class="r"><?= esc(countries_num($c['sales_rate'])) ?></td>
    <td class="r"><?= esc(countries_num($c['commission_rate'])) ?></td>
    <td class="r"><?= esc(money_in((float)$c['payout_minimum_local'], $cur)) ?></td>
    <td class="r"><?php if (function_exists('shipping_zones_for') && ($zoneRows = shipping_zones_for((string)$code))): ?><a class="adm-link" href="/m/admin/shipping.php?c=<?= esc((string)$code) ?>"><?= count($zoneRows) ?> zone<?= count($zoneRows) === 1 ? '' : 's' ?></a><br><span class="adm-muted">set in Shipping</span><?php elseif (pricing_country_shipping_configured($c)): ?><?= esc(money_in((float)$c['shipping_flat_local'], $cur)) ?><?= (float)$c['free_shipping_threshold_local'] > 0 ? '<br><span class="adm-muted">free from '.esc(money_in((float)$c['free_shipping_threshold_local'], $cur)).'</span>' : '' ?><?php else: ?><span class="adm-muted">not set</span><?php endif; ?></td>
    <td class="r"><?= esc(countries_num(number_format((float)$c['vat_rate'], 3))) ?>%</td>
    <?php else: ?><td colspan="4" class="adm-muted r">not set up</td><?php endif; ?>
    <td><?= a_pill($on ? 'active' : 'disabled') ?></td>
    <td><?php if ($canEdit && !$on): ?><a class="adm-link" href="?code=<?= esc((string)$code) ?>&approve=1"><b>Approve</b></a><?php else: ?><a class="adm-link" href="?code=<?= esc((string)$code) ?>"><?= $canEdit ? 'Edit' : 'View' ?></a><?php endif; ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<script>
(function(){
  var box=document.getElementById('country-search'), rows=[].slice.call(document.querySelectorAll('#country-table tbody tr[data-name]')), all=<?= $showAll ? 'true' : 'false' ?>;
  box.addEventListener('input',function(){
    var q=box.value.trim().toLowerCase();
    rows.forEach(function(r){ var hit=q===''?(all||r.getAttribute('data-on')==='1'):r.getAttribute('data-name').indexOf(q)!==-1; r.hidden=!hit; });
  });
})();
</script>
<?php $recent = pricing_country_history('', 20); ?>
<div class="adm-panel"><h2 class="adm-panel-h">Recent rate history</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>Country</th><th class="r">Sales rate</th><th class="r">Commission rate</th><th>By</th><th>Reason</th></tr></thead><tbody>
  <?php if (!$recent): ?><tr><td colspan="6" class="adm-empty">No changes yet.</td></tr><?php else: foreach ($recent as $h): ?>
    <tr><td><?= esc($h['changed_at']) ?></td><td><?= esc($h['country_code']) ?></td><td class="r"><?= esc(countries_num($h['sales_rate'])) ?></td><td class="r"><?= esc(countries_num($h['commission_rate'])) ?></td><td><?= esc($h['changed_by']) ?></td><td><?= esc($h['reason']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
<?php admin_foot(); ?>
