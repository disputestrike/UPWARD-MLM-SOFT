<?php
declare(strict_types=1);
/* Profile and security: name, phone, address and country, and the password. The payout
   account, verification documents, support and announcements have their own pages. */
$PTITLE = 'Profile & password';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$personRef = (string)$person['person_ref'];
$message = '';
$error = '';
$passwordMessage = '';
$passwordError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        if ($act === 'password') $passwordError = 'Your session expired. Please try again.'; else $error = 'Your session expired. Please try again.';
    } elseif ($act === 'password') {
        if (!rate_limit('business-password:'.$personRef, 10, 3600)) $passwordError = 'Too many attempts. Please wait and try again.';
        else {
            [$ok, $text] = business_change_password($personRef, (string)($_POST['current'] ?? ''), (string)($_POST['new'] ?? ''), (string)($_POST['confirm'] ?? ''));
            if ($ok) $passwordMessage = $text; else $passwordError = $text;
        }
    } elseif ($act === 'profile') {
        if (!rate_limit('business-profile:'.$personRef, 20, 3600)) $error = 'Too many changes in the last hour. Please try again later.';
        else {
            [$ok, $text] = backoffice_profile_save($db, $person, $_POST);
            if ($ok) $message = $text; else $error = $text;
        }
    }
}
$profile = backoffice_profile($db, $memberId) ?? [];
$locked = backoffice_name_locked($db, $person);
$countries = function_exists('countries_all') ? countries_all(true) : [];
$countryCode = strtoupper((string)($_POST['country_code'] ?? ($profile['country_code'] ?? '')));
$states = $countryCode !== '' ? backoffice_states_for($countryCode) : [];
$field = static fn(string $key): string => (string)($error !== '' && isset($_POST[$key]) ? $_POST[$key] : ($profile[$key] ?? ''));
$kyc = function_exists('kyc_status') ? kyc_status($db, $personRef) : null;
$kycLabel = ['approved' => 'Approved', 'pending' => 'Being reviewed', 'rejected' => 'Needs a new document', 'none' => 'Not started'];
$payout = function_exists('payout_profile_verified') ? payout_profile_verified($db, $personRef) : null;
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Profile & password', 'Member '.$memberId.(isset($profile['joined_at']) && $profile['joined_at'] ? ' · joined '.backoffice_date((string)$profile['joined_at']) : '').'.') ?>
  <?= backoffice_nav('account', $person) ?>

  <div class="bo-grid">
    <section class="bo-card" aria-labelledby="prof-h"><h2 id="prof-h">Your details</h2>
      <?php if ($message): ?><div class="bo-ok" role="status"><?= esc($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
      <form method="post" action="/m/business-account.php" class="bo-form" data-busy="Saving&hellip;">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="profile">
        <div class="field"><label for="acc-name">Full name</label><input id="acc-name" name="display_name" maxlength="190" required value="<?= esc($field('display_name')) ?>"<?= $locked ? ' readonly' : '' ?>><?php if ($locked): ?><small>Your name matches your approved ID. To change it, <a href="/m/business-support.php">open a support ticket</a>.</small><?php endif; ?></div>
        <div class="field"><label for="acc-email">Email</label><input id="acc-email" value="<?= esc((string)($profile['canonical_email'] ?? $person['canonical_email'])) ?>" readonly><small>To change your email, <a href="/m/business-support.php">open a support ticket</a> so we can confirm it is you.</small></div>
        <div class="field"><label for="acc-phone">Phone</label><input id="acc-phone" name="phone" inputmode="tel" maxlength="40" value="<?= esc($field('phone')) ?>"></div>
        <div class="field"><label for="acc-a1">Street address</label><input id="acc-a1" name="address_line1" maxlength="190" value="<?= esc($field('address_line1')) ?>"></div>
        <div class="field"><label for="acc-a2">Address line 2 (optional)</label><input id="acc-a2" name="address_line2" maxlength="190" value="<?= esc($field('address_line2')) ?>"></div>
        <div class="field-row">
          <div class="field"><label for="acc-city">City</label><input id="acc-city" name="city" maxlength="120" value="<?= esc($field('city')) ?>"></div>
          <div class="field"><label for="acc-state">State</label>
            <?php if ($states): ?><select id="acc-state" name="state"><option value="">Choose a state</option><?php foreach ($states as $s): ?><option<?= $s === $field('state') ? ' selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?></select>
            <?php else: ?><input id="acc-state" name="state" maxlength="80" value="<?= esc($field('state')) ?>"><?php endif; ?></div>
        </div>
        <div class="field-row">
          <div class="field"><label for="acc-zip">Postal code</label><input id="acc-zip" name="postal_code" maxlength="32" value="<?= esc($field('postal_code')) ?>"></div>
          <?php $__homeCountry = strtoupper((string)($profile['country_code'] ?? '')); /* once set, the country changes only through support */ ?>
          <div class="field"><label for="acc-country">Country</label><?php if ($__homeCountry !== ''): ?><input id="acc-country" value="<?= esc((string)($countries[$__homeCountry]['name'] ?? $__homeCountry)) ?>" readonly><input type="hidden" name="country_code" value="<?= esc($__homeCountry) ?>"><small>Your country sets your prices and currency. To change it, write to support.</small><?php else: ?><select id="acc-country" name="country_code"><option value="">Choose</option><?php foreach ($countries as $c): ?><option value="<?= esc((string)$c['country_code']) ?>"<?= (string)$c['country_code'] === $countryCode ? ' selected' : '' ?>><?= esc((string)$c['name']) ?></option><?php endforeach; ?></select><small>Your country sets the currency your Business Center shows.</small><?php endif; ?></div>
        </div>
        <button class="btn btn-teal" type="submit">Save details</button>
      </form>
    </section>

    <div>
      <section class="bo-card" aria-labelledby="pw-h"><h2 id="pw-h">Password</h2>
        <?php if ($passwordMessage): ?><div class="bo-ok" role="status"><?= esc($passwordMessage) ?></div><?php endif; ?>
        <?php if ($passwordError): ?><div class="bo-err" role="alert"><?= esc($passwordError) ?></div><?php endif; ?>
        <form method="post" action="/m/business-account.php" class="bo-form" data-busy="Changing&hellip;" autocomplete="off">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="password">
          <div class="field"><label for="pw-cur">Current password</label><input id="pw-cur" name="current" type="password" autocomplete="current-password" required></div>
          <div class="field"><label for="pw-new">New password</label><input id="pw-new" name="new" type="password" minlength="12" maxlength="200" autocomplete="new-password" required><small>At least 12 characters.</small></div>
          <div class="field"><label for="pw-conf">New password again</label><input id="pw-conf" name="confirm" type="password" minlength="12" maxlength="200" autocomplete="new-password" required></div>
          <button class="btn btn-teal" type="submit">Change password</button>
          <p class="bo-muted bo-small">Changing it signs you out on other phones and browsers.</p>
        </form>
      </section>
      <section class="bo-card" aria-labelledby="more-h"><h2 id="more-h">More about your account</h2>
        <div class="bo-kv"><span><a href="/m/business-kyc.php">Verification (KYC)</a></span><span><?= esc($kyc === null ? '—' : ($kycLabel[$kyc] ?? $kyc)) ?></span></div>
        <div class="bo-kv"><span><a href="/m/business-profile.php">Payout account</a></span><span><?= $payout ? esc((string)$payout['bank_name']).' &middot; verified' : 'Not verified yet' ?></span></div>
        <div class="bo-kv"><span><a href="/m/business-support.php">Support tickets</a></span><span>Ask us anything</span></div>
        <div class="bo-kv"><span><a href="/m/business-announcements.php">Announcements</a></span><span>News from Upward</span></div>
      </section>
    </div>
  </div>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
