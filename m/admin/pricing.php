<?php
declare(strict_types=1);
/* Admin Pricing: the channel discount percentages, the countries where the customer Smartship saving applies, and whether
   retail customers may buy at the member price. Every change is saved through setting_save() with the operator and reason. */
require_once __DIR__.'/inc.php';
admin_guard();

$db = db(); $message = ''; $error = '';
$canEdit = admin_role_allows(['finance','admin']) || !admin_operator_auth_requested();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$canEdit) $error = 'Your role cannot change prices.';
  elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (!$db) $error = 'The database is unavailable.';
  else {
    $input = [];
    foreach (array_keys(pricing_percent_settings()) as $key) $input[$key] = (string)($_POST[str_replace('.', '_', $key)] ?? '');
    $input['pricing.retail_member_price_allowed'] = (string)($_POST['pricing_retail_member_price_allowed'] ?? '') === '1';
    /* the countries where the customer Smartship saving applies: the form always sends the list (no box ticked = none) */
    if ((string)($_POST['customer_smartship_countries_sent'] ?? '') === '1') {
      $__cc = $_POST['pricing_customer_smartship_countries'] ?? [];
      $input['pricing.customer_smartship_countries'] = is_array($__cc) ? array_values(array_map('strval', $__cc)) : [(string)$__cc];
    }
    /* the Reward Plan's shop rules: the lowest bottle price and the offers switch (inc/plan_shop.php) */
    if (isset($_POST['plan_bottle_floor_usd'])) {
      $input['plan.bottle_floor_usd'] = (string)$_POST['plan_bottle_floor_usd'];
      $input['plan.retail_offers'] = (string)($_POST['plan_retail_offers'] ?? '') === '1';
    }
    $result = pricing_settings_save($db, $input, admin_operator_id() ?: 'legacy-admin', (string)($_POST['reason'] ?? ''));
    if ($result['ok']) $message = $result['message']; else $error = $result['message'];
  }
}

$csrf = csrf_token();
$defaultCountry = country_default();
/* A worked example on the launch price ($30 retail, $25 member) or the first live product. */
$live = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by product_id limit 1 ");
$example = $live[0] ?? ['product_id'=>0,'product_name'=>'Example bottle','price'=>30,'dp'=>25,'bv'=>25,'points'=>25];
$audit = array_merge(settings_audit_recent(30, 'pricing.'), settings_audit_recent(10, 'plan.'));
usort($audit, static fn($a, $b) => strcmp((string)$b['changed_at'], (string)$a['changed_at']));

admin_head('Pricing', 'pricing');
admin_pagehead('Pricing', 'Channel discounts on the US-dollar catalog price. Local prices follow each country\'s sales rate (Countries & rates).');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Discounts by channel</h2>
  <form method="post" action="/m/admin/pricing.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <?php foreach (pricing_percent_settings() as $key => $meta):
      /* the customer Smartship percent is never filled in from the code default: it stays empty until the owner saves one */
      $__unset = $meta['channel'] === 'customer_smartship' && !pricing_discount_saved('customer_smartship'); ?>
      <label class="field"><span><?= esc($meta['label']) ?> (%) <span class="adm-muted"><?= esc($meta['help']) ?><?= $__unset ? '' : ' Default '.esc(number_format((float)$meta['default'], 0)).'.' ?></span></span>
        <?php if ($__unset): ?>
        <input type="number" name="<?= esc(str_replace('.', '_', $key)) ?>" min="0" max="50" step="0.01" value="" placeholder="Not set"<?= $canEdit ? '' : ' disabled' ?>></label>
        <p class="adm-muted" data-smartship-unsaved>Not saved yet. Smartship stays off until you enter and save a percent.</p>
        <?php else: ?>
        <input type="number" name="<?= esc(str_replace('.', '_', $key)) ?>" min="0" max="50" step="0.01" value="<?= esc((string)pricing_discount_percent($meta['channel'])) ?>" required<?= $canEdit ? '' : ' disabled' ?>></label>
        <?php endif; ?>
        <?php if ($meta['channel'] === 'customer_smartship'):
          /* where the customer Smartship saving applies (owner, 14 December 2026: the United States only); Smartship stays
             offered everywhere it can renew, at the retail price outside these countries */
          $__ssCountries = pricing_customer_smartship_countries(); $__ssNames = [];
          foreach (countries_all(true) as $__c) if (in_array(strtoupper((string)$__c['country_code']), $__ssCountries, true)) $__ssNames[] = (string)$__c['name']; ?>
        <fieldset class="field" data-smartship-countries style="border:0;padding:0;margin:0 0 14px">
          <legend><span>Countries that get the Customer Smartship discount <span class="adm-muted">Customers in other countries can still choose Smartship, at the retail price, with no saving shown. Brand Partner Smartship is not affected.</span></span></legend>
          <input type="hidden" name="customer_smartship_countries_sent" value="1">
          <?php foreach (countries_all(true) as $__c): $__code = strtoupper((string)$__c['country_code']); ?>
          <label style="display:inline-flex;gap:.4rem;align-items:center;margin-right:1.2rem"><input type="checkbox" name="pricing_customer_smartship_countries[]" value="<?= esc($__code) ?>" style="width:auto"<?= in_array($__code, $__ssCountries, true) ? ' checked' : '' ?><?= $canEdit ? '' : ' disabled' ?>> <span><?= esc((string)$__c['name']) ?></span></label>
          <?php endforeach; ?>
          <p class="adm-muted" data-smartship-countries-now><?= $__ssNames ? 'The saving now applies in: '.esc(implode(', ', $__ssNames)).'.' : 'The saving now applies in no country.' ?><?= setting('pricing.customer_smartship_countries', null) === null ? ' (Not saved yet: the United States until you save a list.)' : '' ?><?= subscription_discount_percent() === null ? ' No percent is saved yet, so no customer gets a Smartship saving anywhere.' : '' ?></p>
        </fieldset>
        <?php endif; ?>
    <?php endforeach; ?>
    <label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="pricing_retail_member_price_allowed" value="1" style="width:auto"<?= pricing_retail_member_price_allowed() ? ' checked' : '' ?><?= $canEdit ? '' : ' disabled' ?>> <span>Retail customers buy at the member price (off by default)</span></label>
    <?php $__planNames = []; foreach (countries_all(true) as $__c) if (plan_shop($__c)) $__planNames[] = (string)$__c['name'];
      $__planFloor = round(setting_float('plan.bottle_floor_usd', PLAN_BOTTLE_FLOOR_USD, PLAN_BOTTLE_FLOOR_USD, PLAN_BOTTLE_FLOOR_MAX_USD), 2); ?>
    <fieldset class="field" data-plan-shop style="border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:0 0 14px">
      <legend style="padding:0 6px">Where the Brand Partner program runs<?= $__planNames ? ': '.esc(implode(', ', $__planNames)) : ' (no country today)' ?></legend>
      <label class="field"><span>Lowest price of one bottle (US dollars) <span class="adm-muted">No bottle is sold for less there, whatever its price, pack, code or offer. It can be raised, never set below $<?= esc(number_format(PLAN_BOTTLE_FLOOR_USD, 0)) ?>.</span></span>
        <input type="number" name="plan_bottle_floor_usd" min="<?= esc((string)PLAN_BOTTLE_FLOOR_USD) ?>" max="<?= esc((string)PLAN_BOTTLE_FLOOR_MAX_USD) ?>" step="0.01" value="<?= esc((string)$__planFloor) ?>" required<?= $canEdit ? '' : ' disabled' ?>></label>
      <label style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="plan_retail_offers" value="1" style="width:auto"<?= setting('plan.retail_offers', false) === true ? ' checked' : '' ?><?= $canEdit ? '' : ' disabled' ?>>
        <span style="margin:0">Run the retail offers there too: Mix &amp; save, percent-off codes, the friend discount and dated bundles. <span class="adm-muted">Off in the approved plan: a customer pays the retail price, and the partner keeps the whole difference. With this on, a bottle still never goes under the lowest price and points are never cut.</span></span></label>
    </fieldset>
    <label class="field"><span>Reason for the change (kept in the audit log)</span><input name="reason" maxlength="255" required<?= $canEdit ? '' : ' disabled' ?>></label>
    <?php if ($canEdit): ?><button class="btn btn-teal" type="submit">Save pricing</button><?php else: ?><p class="adm-muted">Your role can view prices but not change them.</p><?php endif; ?>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">What one unit costs: <?= esc((string)$example['product_name']) ?></h2>
  <p class="adm-muted">Retail <?= money(pricing_product_retail_usd($example)) ?>, member price <?= money(pricing_product_member_usd($example)) ?>, <?= esc(number_format(pricing_product_bv($example), 2)) ?> PV. Every channel carries the same PV.</p>
  <table class="adm-table"><thead><tr><th>Channel</th><th class="r">US dollars</th><?php foreach (countries_all(true) as $c): if (strtoupper((string)$c['currency']) === 'USD' && abs((float)$c['sales_rate'] - 1) < 0.00001) continue; ?><th class="r"><?= esc($c['name'].' ('.$c['currency'].')') ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach (pricing_channels() as $channel): $unit = price_unit($example, $channel, $defaultCountry); ?>
    <tr><td><?= esc(pricing_channel_label($channel)) ?></td><td class="r"><?= money($unit['usd']) ?></td>
    <?php foreach (countries_all(true) as $c): if (strtoupper((string)$c['currency']) === 'USD' && abs((float)$c['sales_rate'] - 1) < 0.00001) continue; $local = price_unit($example, $channel, $c); ?><td class="r"><?= esc(money_in($local['local'], $local['currency'])) ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="adm-muted">Customer Smartship takes the discount off only in the countries ticked above; everywhere else its price is the retail price.</p>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Change history</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>Setting</th><th>From</th><th>To</th><th>By</th><th>Reason</th></tr></thead><tbody>
  <?php if (!$audit): ?><tr><td colspan="6" class="adm-empty">No pricing changes yet. The defaults shown above apply.</td></tr><?php else: foreach ($audit as $row): ?>
    <tr><td><?= esc($row['changed_at']) ?></td><td><?= esc($row['setting_key']) ?></td><td><?= esc((string)($row['old_value_json'] ?? '—')) ?></td><td><?= esc($row['new_value_json']) ?></td><td><?= esc($row['changed_by']) ?></td><td><?= esc($row['reason']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
