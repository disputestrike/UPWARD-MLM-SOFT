<?php
declare(strict_types=1);
/*
 * Admin > Shipping: what delivery costs, by where it is going.
 * Each approved country has zones. A zone matches ZIP prefixes or ranges (US), states, cities, or "the rest of the
 * country", and carries a price in the country's currency, an extra price for each unit after the first, and an order
 * value above which delivery is free. The first zone in the list that matches wins, so put narrow zones above wide ones.
 */
require_once __DIR__.'/inc.php';
admin_guard();
$db = db();
$canEdit = admin_role_allows(['admin', 'finance', 'fulfilment']);
$operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
$message = ''; $error = '';

$countries = array_values(array_filter(countries_all(false, true), static fn($c) => (int)$c['enabled'] === 1));
$byCode = []; foreach ($countries as $c) $byCode[(string)$c['country_code']] = $c;
$cc = strtoupper((string)($_GET['c'] ?? $_POST['c'] ?? ($countries[0]['country_code'] ?? 'US')));
if (!isset($byCode[$cc]) && $countries) $cc = (string)$countries[0]['country_code'];
$country = $byCode[$cc] ?? null;
$currency = $country ? (string)$country['currency'] : 'USD';
$money = static fn($v) => money_in((float)$v, $currency);

/* "TX, Texas, ok" -> "TX,OK" for the US; trimmed names for Nigeria; trimmed text for cities; checked numbers for ZIP lists. */
function shipping_clean_values(string $cc, string $kind, string $raw): array
{
    $items = shipping_match_items($raw);
    if ($kind === 'rest') return ['', ''];
    if (!$items) return ['', 'Say what this zone covers.'];
    $out = [];
    foreach ($items as $item) {
        if ($kind === 'zip') {
            if (!preg_match('/^\d{1,5}(\s*-\s*\d{1,5})?$/', $item)) return ['', 'ZIP codes are numbers or ranges such as 750-799 (the first digits are enough).'];
            $out[] = preg_replace('/\s+/', '', $item);
        } elseif ($kind === 'state') {
            if ($cc === 'US') { $code = shipping_us_state_code($item); if ($code === '') return ['', '"'.$item.'" is not a US state code or name.']; $out[] = $code; }
            else {
                $key = shipping_state_key($cc, $item); $known = array_map(static fn($s) => strtolower($s), checkout_states_for($cc));
                if ($known && !in_array($key, $known, true)) return ['', '"'.$item.'" is not one of the states offered at checkout.'];
                $out[] = $known ? ($key === 'federal capital territory' ? 'Federal Capital Territory' : trim($item)) : trim($item);
            }
        } else $out[] = trim($item);
    }
    return [implode(',', array_values(array_unique($out))), ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Sign in as a named admin, finance or fulfillment operator (ADMIN_OPERATORS_JSON) to change delivery prices.'); }
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!$db || !shipping_tables_ready() || !$country) $error = 'Delivery zones are not set up yet. Run the database migrations first.';
    elseif ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80);
        $kind = (string)($_POST['match_kind'] ?? 'rest');
        [$values, $why] = in_array($kind, ['zip', 'state', 'city', 'rest'], true) ? shipping_clean_values($cc, $kind, (string)($_POST['match_values'] ?? '')) : ['', 'Choose what the zone matches.'];
        $num = static fn($k) => is_numeric($_POST[$k] ?? null) ? round((float)$_POST[$k], 2) : null;
        $rate = $num('rate_local'); $extra = $num('per_extra_unit_local') ?? 0.0; $free = $num('free_over_local') ?? 0.0;
        $sort = max(0, min(9999, (int)($_POST['sort_order'] ?? 100)));
        $eta = mb_substr(trim((string)($_POST['eta_text'] ?? '')), 0, 80);
        $active = !empty($_POST['active']) ? 1 : 0;
        if ($name === '') $error = 'Give the zone a name.';
        elseif ($why !== '') $error = $why;
        elseif ($rate === null || $rate < 0 || $rate > 10000000 || $extra < 0 || $free < 0) $error = 'Enter the delivery price, zero or more.';
        else {
            if ($id > 0) {
                $st = $db->prepare('UPDATE m_shipping_zones SET name=?,match_kind=?,match_values=?,rate_local=?,per_extra_unit_local=?,free_over_local=?,eta_text=?,sort_order=?,active=?,updated_by=? WHERE id=? AND country_code=?');
                $st->bind_param('sssdddsiisis', $name, $kind, $values, $rate, $extra, $free, $eta, $sort, $active, $operator, $id, $cc);
            } else {
                $st = $db->prepare('INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,per_extra_unit_local,free_over_local,eta_text,sort_order,active,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                $st->bind_param('ssssdddsiis', $cc, $name, $kind, $values, $rate, $extra, $free, $eta, $sort, $active, $operator);
            }
            $st->execute();
            setting_save($db, 'shipping.change_log', date('c').' '.bin2hex(random_bytes(3)), $operator ?: 'admin', ($id > 0 ? 'Changed' : 'Added').' zone "'.$name.'" ('.$cc.'): '.$money($rate).($free > 0 ? ', free over '.$money($free) : '').($active ? '' : ', switched off'));
            shipping_zones_for($cc, true);
            $message = $id > 0 ? 'Zone saved.' : 'Zone added.';
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $db->prepare('DELETE FROM m_shipping_zones WHERE id=? AND country_code=?'); $st->bind_param('is', $id, $cc); $st->execute();
        if ($st->affected_rows === 1) { setting_save($db, 'shipping.change_log', date('c').' '.bin2hex(random_bytes(3)), $operator ?: 'admin', 'Deleted a zone ('.$cc.', id '.$id.')'); shipping_zones_for($cc, true); $message = 'Zone deleted.'; }
    }
}

$zones = ($db && shipping_tables_ready() && $country) ? a_rows("SELECT * FROM m_shipping_zones WHERE country_code='".$db->real_escape_string($cc)."' ORDER BY sort_order ASC,id ASC") : [];
$starting = false; foreach ($zones as $z) if ($z['updated_by'] === 'starting-values') $starting = true;

/* what would this address pay? */
$test = null;
if ($country && isset($_GET['t_value'])) {
    $tv = max(0.0, (float)($_GET['t_value'] ?? 0)); $tu = max(1, (int)($_GET['t_units'] ?? 1));
    $dest = ['state' => (string)($_GET['t_state'] ?? ''), 'zip' => (string)($_GET['t_zip'] ?? ''), 'city' => (string)($_GET['t_city'] ?? '')];
    $test = shipping_for_destination($country, $tv, $tu, $dest);
}
/* The site-wide "Free shipping on orders of ..." line shows each shopper the level checkout will use for them. */
$freeLevels = []; foreach ($zones as $z) if ((int)$z['active'] === 1) $freeLevels[] = (float)$z['free_over_local'];
$freeDiffer = $freeLevels && min($freeLevels) !== max($freeLevels);
$standard = null; foreach ($zones as $z) if ((int)$z['active'] === 1 && (string)$z['match_kind'] === 'rest') { $standard = $z; break; }
$audit = settings_audit_recent(15, 'shipping.');
$csrf = csrf_token();
admin_head('Shipping', 'shipping');
admin_pagehead('Shipping', 'What delivery costs, by where it is going. Each zone has its own price; the first zone that matches the address wins.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
if (!$canEdit) echo '<div class="auth-alert">You can read this page. To change prices, sign in as a named admin, finance or fulfillment operator.</div>';
if (!$countries) { echo '<div class="adm-panel">No country is approved yet. Approve one in Countries &amp; rates first.</div>'; admin_foot(); exit; }
?>
<div class="filters" style="margin-bottom:18px">
  <?php foreach ($countries as $c): ?><a href="/m/admin/shipping.php?c=<?= esc($c['country_code']) ?>" class="<?= $c['country_code'] === $cc ? 'on' : '' ?>"><?= esc($c['name']) ?> (<?= esc($c['currency']) ?>)</a><?php endforeach; ?>
</div>
<?php if ($starting): ?><div class="auth-alert" style="background:#fff7e0;border-color:#e9c76a;color:#5b4300"><b>Starting prices.</b> These zones were filled in so delivery works from day one. They do not come from a carrier contract. Check each price, change what you need and press Save; this notice goes away once every zone has been saved by you.</div><?php endif; ?>

<div class="adm-panel">
  <h2 class="adm-panel-h">Delivery zones for <?= esc($country['name']) ?> (prices in <?= esc($currency) ?>)</h2>
  <p class="adm-muted" style="margin:0 0 12px">A bag the same size or bigger than the &ldquo;free over&rdquo; value ships free. &ldquo;Extra per unit&rdquo; is added for each product after the first. Leave a ZIP, state or city list in the order of the examples.</p>
  <?php if ($zones): ?><p class="adm-muted" style="margin:0 0 12px">Delivery for this country is set here and nowhere else. The &ldquo;Free shipping on orders of &hellip;&rdquo; line on the site shows each shopper the level for their own address<?= $standard ? ((float)$standard['free_over_local'] > 0 ? '; before they type one it shows '.esc($money($standard['free_over_local'])).', from the &ldquo;'.esc($standard['name']).'&rdquo; zone' : '; before they type one it is not shown, because the &ldquo;'.esc($standard['name']).'&rdquo; zone never delivers free') : '; before they type one it is not shown, because there is no &ldquo;rest of the country&rdquo; zone' ?>.<?= $freeDiffer ? ' <b>The zones below have different free-delivery levels</b> ('.esc($money(min(array_filter($freeLevels) ?: [0]))).' to '.esc($money(max($freeLevels))).(in_array(0.0, $freeLevels, true) ? ', and some never free' : '').').' : '' ?></p><?php endif; ?>
  <?php $kindWord = ['zip' => 'ZIP', 'state' => 'States', 'city' => 'Cities', 'rest' => 'Everywhere else']; foreach ($zones as $z): ?>
  <details style="border-top:1px solid var(--line);padding:10px 0">
  <summary style="cursor:pointer;display:flex;gap:6px 14px;flex-wrap:wrap;align-items:baseline"><b><?= esc($z['name']) ?></b><span><?= esc($money($z['rate_local'])) ?><?= (float)$z['free_over_local'] > 0 ? ', free over '.esc($money($z['free_over_local'])) : '' ?></span><span class="adm-muted"><?= esc($kindWord[$z['match_kind']] ?? '') ?><?= $z['match_values'] !== '' ? ': '.esc(mb_strimwidth((string)$z['match_values'], 0, 60, '...')) : '' ?></span><?php if (!(int)$z['active']): ?><span class="apill warn">Off</span><?php endif; ?></summary>
  <form method="post" action="/m/admin/shipping.php?c=<?= esc($cc) ?>" class="adm-form" style="padding:14px 0 4px">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$z['id'] ?>"><input type="hidden" name="c" value="<?= esc($cc) ?>">
    <div class="adm-grid">
      <label class="field"><span>Zone name</span><input type="text" name="name" value="<?= esc($z['name']) ?>" maxlength="80" required></label>
      <label class="field"><span>Matches</span><select name="match_kind"><?php foreach (['zip' => 'ZIP codes', 'state' => 'States', 'city' => 'Cities', 'rest' => 'The rest of the country'] as $k => $v): ?><option value="<?= $k ?>"<?= $z['match_kind'] === $k ? ' selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Which ones (comma list)</span><input type="text" name="match_values" value="<?= esc($z['match_values']) ?>"></label>
      <label class="field"><span>Delivery price</span><input type="number" name="rate_local" value="<?= esc((string)$z['rate_local']) ?>" min="0" step="0.01" required></label>
      <label class="field"><span>Extra per unit after the first</span><input type="number" name="per_extra_unit_local" value="<?= esc((string)$z['per_extra_unit_local']) ?>" min="0" step="0.01"></label>
      <label class="field"><span>Free over (0 = never)</span><input type="number" name="free_over_local" value="<?= esc((string)$z['free_over_local']) ?>" min="0" step="0.01"></label>
      <label class="field"><span>Delivery time note (optional)</span><input type="text" name="eta_text" value="<?= esc($z['eta_text']) ?>" maxlength="80" placeholder="for example 2 to 4 business days"></label>
      <label class="field"><span>List order</span><input type="number" name="sort_order" value="<?= (int)$z['sort_order'] ?>" min="0" max="9999"></label>
      <label class="field" style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="active" value="1"<?= (int)$z['active'] ? ' checked' : '' ?>><span>Active</span></label>
    </div>
    <?php if ($canEdit): ?>
    <div class="adm-form-actions" style="display:flex;gap:8px">
      <button class="btn bo-sm" type="submit">Save</button>
      <button class="btn btn-out bo-sm" type="submit" name="act" value="delete" onclick="return confirm('Delete this zone?')" formnovalidate>Delete</button>
    </div>
    <?php endif; ?>
  </form>
  </details>
  <?php endforeach; ?>
  <?php if (!$zones): ?><p class="adm-muted">No zones yet for this country. Until it has one, delivery uses the single flat rate in Countries &amp; rates.</p><?php endif; ?>
</div>

<?php if ($canEdit): ?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Add a zone</h2>
  <form method="post" action="/m/admin/shipping.php?c=<?= esc($cc) ?>">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="c" value="<?= esc($cc) ?>">
    <div class="adm-grid">
      <label class="field"><span>Zone name</span><input type="text" name="name" maxlength="80" required></label>
      <label class="field"><span>Matches</span><select name="match_kind"><option value="zip">ZIP codes</option><option value="state">States</option><option value="city">Cities</option><option value="rest">The rest of the country</option></select></label>
      <label class="field"><span>Which ones (comma list)</span><input type="text" name="match_values" placeholder="<?= $cc === 'US' ? '750-753, 760-762' : 'Lagos, Ogun' ?>"></label>
      <label class="field"><span>Delivery price</span><input type="number" name="rate_local" min="0" step="0.01" required></label>
      <label class="field"><span>Extra per unit after the first</span><input type="number" name="per_extra_unit_local" min="0" step="0.01" value="0"></label>
      <label class="field"><span>Free over (0 = never)</span><input type="number" name="free_over_local" min="0" step="0.01" value="0"></label>
      <label class="field"><span>Delivery time note (optional)</span><input type="text" name="eta_text" maxlength="80"></label>
      <label class="field"><span>List order (lower first)</span><input type="number" name="sort_order" value="100" min="0" max="9999"></label>
      <label class="field" style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="active" value="1" checked><span>Active</span></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit">Add zone</button></div>
  </form>
</div>
<?php endif; ?>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Try an address</h2>
  <form method="get" action="/m/admin/shipping.php">
    <input type="hidden" name="c" value="<?= esc($cc) ?>">
    <div class="adm-grid">
      <label class="field"><span><?= $cc === 'US' ? 'State (two letters)' : 'State' ?></span><input type="text" name="t_state" value="<?= esc((string)($_GET['t_state'] ?? '')) ?>"></label>
      <label class="field"><span>ZIP / postal code</span><input type="text" name="t_zip" value="<?= esc((string)($_GET['t_zip'] ?? '')) ?>"></label>
      <label class="field"><span>City</span><input type="text" name="t_city" value="<?= esc((string)($_GET['t_city'] ?? '')) ?>"></label>
      <label class="field"><span>Bag value (<?= esc($currency) ?>)</span><input type="number" name="t_value" min="0" step="0.01" value="<?= esc((string)($_GET['t_value'] ?? '60')) ?>"></label>
      <label class="field"><span>Products in the bag</span><input type="number" name="t_units" min="1" value="<?= esc((string)($_GET['t_units'] ?? '2')) ?>"></label>
    </div>
    <div class="adm-form-actions"><button class="btn btn-out" type="submit">Check the price</button></div>
  </form>
  <?php if ($test !== null): ?>
    <p style="margin-top:12px"><b><?= $test['amount'] == 0 ? 'Free delivery' : esc($money($test['amount'])) ?></b>
      <?php if ($test['unmatched']): ?> &mdash; no zone covers this address, so checkout would refuse the order. Add a &ldquo;rest of the country&rdquo; zone.
      <?php else: ?> &mdash; zone &ldquo;<?= esc($test['zone']) ?>&rdquo;<?= $test['estimated'] ? ' (the standard price, because nothing more specific matched)' : '' ?>.<?php endif; ?></p>
  <?php elseif (isset($_GET['t_value'])): ?><p style="margin-top:12px" class="adm-muted">This country has no zones, so it uses the single flat rate.</p><?php endif; ?>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Recent changes</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>By</th><th>What</th></tr></thead><tbody>
  <?php if (!$audit): ?><tr><td colspan="3" class="adm-muted">No changes yet.</td></tr>
  <?php else: foreach ($audit as $a): ?><tr><td><?= esc((string)$a['changed_at']) ?></td><td><?= esc((string)$a['changed_by']) ?></td><td><?= esc((string)$a['reason']) ?></td></tr><?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
