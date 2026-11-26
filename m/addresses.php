<?php
$PTITLE = 'My Addresses';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/addresses.php';
require_login('/m/addresses.php');
$cu = current_user();
$uid = (string)($cu['user_id'] ?? ''); $email = (string)($cu['email'] ?? '');
$msg = ''; $err = ''; $editId = (int)($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  elseif (!rate_limit(rate_key('addr'), 30, 3600)) { $err = 'Too many changes at once. Please wait a moment.'; }
  else {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
      if (address_delete((int)($_POST['id'] ?? 0), $uid, $email)) $msg = 'Address removed.';
      else $err = 'Could not remove that address.';
    } elseif ($action === 'default') {
      if (address_make_default((int)($_POST['id'] ?? 0), $uid, $email)) $msg = 'Default shipping address updated.';
      else $err = 'Could not update your default address.';
    } else { // save (add or edit)
      /* the address is saved under the country chosen here, and a postal code is required only for a United States
         address, as at checkout (go-live audit 2026-11-12, #104) */
      $saveCountry = address_country_code($_POST['country'] ?? '');
      $id = address_save($uid, $email, [
        'id'=>(int)($_POST['id'] ?? 0), 'label'=>$_POST['label'] ?? '', 'name'=>$_POST['name'] ?? '',
        'line1'=>$_POST['line1'] ?? '', 'line2'=>$_POST['line2'] ?? '', 'city'=>$_POST['city'] ?? '',
        'state'=>$_POST['state'] ?? '', 'zip'=>$_POST['zip'] ?? '', 'country'=>$saveCountry, 'phone'=>$_POST['phone'] ?? '',
        'is_default'=>!empty($_POST['is_default']) ? 1 : 0,
      ]);
      if ($id) { $msg = 'Address saved.'; $editId = 0; }
      else $err = address_postal_required($saveCountry) ? 'Please fill in the street address, city and ZIP code.' : 'Please fill in the street address and city.';
    }
  }
}

$addresses = addresses_for($uid, $email);
$editing = $editId ? address_owned($editId, $uid, $email) : null;
$ev = function($k) use ($editing){ return $editing ? esc($editing[$k] ?? '') : ''; };
$addrCountries = address_countries();
/* the country shown in the form: the one just posted (after an error), the address being edited, else the shopper's own */
$formCountry = address_country_code($err !== '' ? ($_POST['country'] ?? '') : ($editing['country'] ?? ''));
$zipNeeded = address_postal_required($formCountry);
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/account.php">My Account</a> / Addresses</div><h1>Shipping addresses</h1></div></div>
<section><div class="wrap">
  <?php if ($msg): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem;background:#edf6ee;color:#15573e;border-color:#bfe0c8"><?= esc($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem"><?= esc($err) ?></div><?php endif; ?>

  <div class="acct-grid" style="grid-template-columns:1.2fr 1fr;align-items:start">
    <div class="acct-card">
      <h3><?= $editing ? 'Edit address' : 'Add an address' ?></h3>
      <form method="post" action="/m/addresses.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
        <div class="field"><label>Label <span style="color:var(--muted);font-weight:400">(e.g. Home, Office)</span></label><input name="label" value="<?= $ev('label') ?>"></div>
        <div class="field"><label>Full name</label><input name="name" autocomplete="name" value="<?= $editing ? $ev('name') : esc(trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? ''))) ?>"></div>
        <div class="field"><label for="addr-country">Country</label>
          <select name="country" id="addr-country" autocomplete="country" style="width:100%;font-size:16px;padding:.7rem .8rem;border:1px solid var(--line,#e7e0d2);border-radius:10px;background:#fff">
            <?php foreach ($addrCountries as $code => $countryName): ?><option value="<?= esc($code) ?>"<?= $code === $formCountry ? ' selected' : '' ?>><?= esc($countryName) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label>Street address</label><input name="line1" autocomplete="address-line1" value="<?= $ev('line1') ?>" required></div>
        <div class="field"><label>Apt / Suite <span style="color:var(--muted);font-weight:400">(optional)</span></label><input name="line2" autocomplete="address-line2" value="<?= $ev('line2') ?>"></div>
        <div class="field-row">
          <div class="field"><label>City</label><input name="city" autocomplete="address-level2" value="<?= $ev('city') ?>" required></div>
          <div class="field"><label>State</label><input name="state" autocomplete="address-level1" value="<?= $ev('state') ?>"></div>
          <div class="field"><label id="addr-zip-label" for="addr-zip"><?= $zipNeeded ? 'ZIP' : 'Postal code <span style="color:var(--muted);font-weight:400">(optional)</span>' ?></label><input id="addr-zip" name="zip" autocomplete="postal-code" maxlength="30" value="<?= $ev('zip') ?>"<?= $zipNeeded ? ' required' : '' ?>></div>
        </div>
        <script>
        /* the postal code is a required ZIP for a United States address and optional elsewhere; follow the Country box */
        (function(){ var c=document.getElementById('addr-country'), z=document.getElementById('addr-zip'), l=document.getElementById('addr-zip-label'); if(!c||!z||!l) return;
          c.addEventListener('change',function(){ var us=c.value==='US'; z.required=us; l.innerHTML=us?'ZIP':'Postal code <span style="color:var(--muted);font-weight:400">(optional)</span>'; }); })();
        </script>
        <div class="field"><label>Phone <span style="color:var(--muted);font-weight:400">(for delivery updates)</span></label><input name="phone" type="tel" autocomplete="tel" value="<?= $editing ? $ev('phone') : esc($cu['telephone'] ?? '') ?>"></div>
        <label style="display:flex;align-items:center;gap:.5rem;margin:.3rem 0 1rem;font-size:.92rem;cursor:pointer">
          <input type="checkbox" name="is_default" value="1" <?= ($editing && !empty($editing['is_default'])) || !$addresses ? 'checked' : '' ?>> Make this my default shipping address
        </label>
        <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center"><?= $editing ? 'Save changes' : 'Add address' ?></button>
        <?php if ($editing): ?><a class="btn btn-out" href="/m/addresses.php" style="width:100%;justify-content:center;margin-top:.5rem">Cancel</a><?php endif; ?>
      </form>
    </div>

    <div class="acct-card">
      <h3>Saved addresses</h3>
      <?php if (!$addresses): ?>
        <p style="color:var(--muted);font-size:.92rem">No saved addresses yet. Add one and it'll be ready at checkout.</p>
      <?php else: foreach ($addresses as $a): ?>
        <div style="border:1px solid var(--line,#e7e0d2);border-radius:12px;padding:.9rem 1rem;margin-bottom:.8rem<?= !empty($a['is_default']) ? ';border-color:var(--forest);background:#f6faf6' : '' ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
            <b><?= $a['label'] !== '' ? esc($a['label']) : esc($a['name'] ?: 'Address') ?></b>
            <?php if (!empty($a['is_default'])): ?><span class="subtag" style="background:var(--forest);color:#fff">Default</span><?php endif; ?>
          </div>
          <div style="color:var(--muted);font-size:.9rem;line-height:1.5">
            <?php if ($a['name'] !== ''): ?><?= esc($a['name']) ?><br><?php endif; ?>
            <?= esc($a['line1']) ?><?= $a['line2'] !== '' ? ', '.esc($a['line2']) : '' ?><br>
            <?= esc(trim($a['city'].', '.$a['state'].' '.$a['zip'], ', ')) ?>
            <?php if (count($addrCountries) > 1 && isset($addrCountries[strtoupper((string)$a['country'])])): ?><br><?= esc($addrCountries[strtoupper((string)$a['country'])]) ?><?php endif; ?>
            <?php if ($a['phone'] !== ''): ?><br><?= esc($a['phone']) ?><?php endif; ?>
          </div>
          <div style="display:flex;gap:.6rem;margin-top:.7rem;flex-wrap:wrap">
            <a href="/m/addresses.php?edit=<?= (int)$a['id'] ?>" style="color:var(--forest);font-weight:600;font-size:.88rem">Edit</a>
            <?php if (empty($a['is_default'])): ?>
              <form method="post" action="/m/addresses.php" style="display:inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="default"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button type="submit" style="background:none;border:0;color:var(--forest);font-weight:600;font-size:.88rem;cursor:pointer;padding:0">Set default</button></form>
            <?php endif; ?>
            <form method="post" action="/m/addresses.php" style="display:inline" onsubmit="return confirm('Remove this address?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button type="submit" style="background:none;border:0;color:var(--clay);font-weight:600;font-size:.88rem;cursor:pointer;padding:0">Remove</button></form>
          </div>
        </div>
      <?php endforeach; endif; ?>
      <a class="btn btn-out" href="/m/account.php" style="width:100%;justify-content:center;margin-top:.4rem">Back to account</a>
    </div>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
