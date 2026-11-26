<?php
declare(strict_types=1);
$PTITLE = 'Profile & payout account';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$personRef = (string)$person['person_ref'];
$memberId = (string)$person['legacy_distributor_id'];
$settings = support_settings();
$message = '';
$error = '';

$countries = countries_all(true);
$history = payout_profile_history($db, $personRef, 10);
$latest = $history[0] ?? null;
$countryCode = strtoupper((string)($_POST['country_code'] ?? ($_GET['country'] ?? '')));
if (!isset($countries[$countryCode])) $countryCode = $latest && isset($countries[$latest['country_code']]) ? (string)$latest['country_code'] : '';
if ($countryCode === '' && function_exists('country_current')) {
    $current = country_current();
    if (isset($countries[(string)($current['country_code'] ?? '')])) $countryCode = (string)$current['country_code'];
}
if ($countryCode === '' && $countries) $countryCode = (string)array_key_first($countries);
$values = [
    'bank_id' => '', 'bank_name' => '', 'bank_code' => '', 'account_name' => (string)$person['display_name'], 'account_number' => '',
    'nominee_name' => (string)($latest['nominee_name'] ?? ''), 'nominee_relationship' => (string)($latest['nominee_relationship'] ?? ''), 'nominee_phone' => (string)($latest['nominee_phone'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (array_keys($values) as $key) if (isset($_POST[$key])) $values[$key] = (string)$_POST[$key];
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit('support-payout:'.$personRef, 8, 3600)) {
        $error = 'Too many changes in the last hour. Please try again later.';
    } else {
        $proof = null;
        if (support_upload_present($_FILES['proof'] ?? null)) {
            [$stored, $proof] = support_store_upload($db, $_FILES['proof'], 'payout', $personRef, $personRef);
            if (!$stored) { $error = (string)$proof; $proof = null; }
        }
        if ($error === '') {
            $result = payout_profile_submit($db, $personRef, [
                'country_code' => $countryCode, 'bank_id' => (int)$values['bank_id'], 'bank_name' => $values['bank_name'], 'bank_code' => $values['bank_code'],
                'account_name' => $values['account_name'], 'account_number' => $values['account_number'],
                'confirm_account_number' => (string)($_POST['confirm_account_number'] ?? ''), 'own_name' => !empty($_POST['own_name']),
                'nominee_name' => $values['nominee_name'], 'nominee_relationship' => $values['nominee_relationship'], 'nominee_phone' => $values['nominee_phone'],
                'tax_id' => (string)($_POST['tax_id'] ?? ''), 'tax_id_kind' => (string)($_POST['tax_id_kind'] ?? ''),
            ], $proof);
            if ($result['ok']) {
                $message = $result['message'];
                $values['account_number'] = '';
                $history = payout_profile_history($db, $personRef, 10);
                $latest = $history[0] ?? null;
            } else {
                $error = $result['message'];
                if ($proof) support_file_discard($db, $proof);
            }
        }
    }
}

$verified = payout_profile_verified($db, $personRef);
$kyc = kyc_status($db, $personRef);
$banks = $countryCode !== '' ? payout_banks_for($db, $countryCode) : [];
$stateLabel = ['pending' => 'Being verified', 'checked' => 'Being verified', 'verified' => 'Verified', 'rejected' => 'Not verified', 'superseded' => 'Replaced', 'revoked' => 'Withdrawn'];
$kycLabel = ['approved' => 'Approved', 'pending' => 'Waiting for review', 'rejected' => 'Needs a new document', 'none' => 'Not complete'];
$unread = announcements_unread_count($db, $person);
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo support_business_styles();
?>
<main class="biz"><div class="wrap">
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Profile &amp; payout account</h1><p>Your details and the bank account your commission is paid into.</p></div></div>
  <?= support_business_nav('profile', $unread) ?>
  <?php if ($message): ?><div class="biz-welcome"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="sup-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <div class="biz-panels">
    <section class="biz-panel"><h2>Your profile</h2>
      <table class="biz-table"><tbody>
        <tr><td>Name</td><td><?= esc($person['display_name'] ?: 'Not recorded') ?></td></tr>
        <tr><td>Member ID</td><td><?= esc($memberId) ?></td></tr>
        <tr><td>Email</td><td><?= esc($person['canonical_email']) ?></td></tr>
        <tr><td>Phone</td><td><?= esc(($person['phone'] ?? '') ?: 'Not recorded') ?></td></tr>
        <tr><td>Rank</td><td><?php if (!function_exists('rank_status') && is_file(__DIR__.'/inc/ranks.php')) require_once __DIR__.'/inc/ranks.php'; $rankNow = function_exists('rank_status') ? rank_status($db, $memberId) : null; ?><?= esc($rankNow ? 'Paid as '.$rankNow['paid_as_name'].' · Title '.$rankNow['title_name'] : 'Rank '.(int)$person['current_rank']) ?></td></tr>
        <tr><td>Verification (KYC)</td><td><a href="/m/business-kyc.php"><?= esc($kycLabel[$kyc] ?? $kyc) ?></a></td></tr>
      </tbody></table>
      <p class="biz-empty" style="margin-top:12px">To change your name, email or phone, <a href="/m/business-support.php">open a support ticket</a> so we can confirm it is you.</p>
    </section>
    <section class="biz-panel"><h2>Account used for payouts</h2>
      <?php if ($verified): ?>
        <p><b><?= esc($verified['account_name']) ?></b><br><?= esc($verified['bank_name']) ?> &middot; <?= esc(payout_mask((string)$verified['account_number'])) ?> &middot; <?= esc($verified['country_code']) ?></p>
        <p class="biz-empty">Verified <?= esc(date('M j, Y', strtotime((string)$verified['verified_at']))) ?>. It stays in use until a new account is verified.</p>
      <?php else: ?>
        <p class="biz-empty">No verified payout account yet. Payouts are made only to a verified bank account in your own name.</p>
      <?php endif; ?>
      <?php if ($latest && in_array($latest['status'], ['pending', 'checked'], true)): ?>
        <p><span class="biz-pill">Being verified</span> <?= esc($latest['bank_name']) ?> &middot; <?= esc(payout_mask((string)$latest['account_number'])) ?>, sent <?= esc(date('M j, Y', strtotime((string)$latest['submitted_at']))) ?>.</p>
      <?php elseif ($latest && in_array($latest['status'], ['rejected', 'revoked'], true) && $latest['reason'] !== ''): ?>
        <div class="sup-err"><?= esc($latest['status'] === 'revoked' ? 'Your account was withdrawn' : 'Your last account could not be verified') ?>: <?= esc($latest['reason']) ?></div>
      <?php endif; ?>
      <?php if ($settings['payout_profile_requires_kyc'] && $kyc !== 'approved'): ?>
        <p class="biz-empty">Your payout account can be verified once your <a href="/m/business-kyc.php">verification documents</a> are approved.</p>
      <?php endif; ?>
    </section>
  </div>

  <section class="biz-panel"><h2><?= $verified || $latest ? 'Change payout account' : 'Add your payout account' ?></h2>
    <?php if (!$countries): ?><p class="biz-empty">Payout countries are not set up yet.</p><?php else: ?>
    <form method="get" style="margin-bottom:10px"><label class="field" style="max-width:360px"><span>Country of the bank account</span>
      <select name="country" onchange="this.form.submit()"><?php foreach ($countries as $country): ?><option value="<?= esc($country['country_code']) ?>"<?= $country['country_code'] === $countryCode ? ' selected' : '' ?>><?= esc($country['name']) ?></option><?php endforeach; ?></select></label>
      <noscript><button class="btn btn-out">Show banks</button></noscript></form>
    <form method="post" enctype="multipart/form-data" class="sup-grid">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="country_code" value="<?= esc($countryCode) ?>">
      <div>
        <?php if ($banks): ?>
          <label class="field"><span>Bank</span><select name="bank_id" required><option value="">Choose your bank</option><?php foreach ($banks as $bank): ?><option value="<?= (int)$bank['id'] ?>"<?= (string)$bank['id'] === $values['bank_id'] ? ' selected' : '' ?>><?= esc($bank['bank_name']) ?></option><?php endforeach; ?></select><small>Your bank is not listed? <a href="/m/business-support.php">Tell support</a> and we will add it.</small></label>
        <?php else: ?>
          <label class="field"><span>Bank name</span><input name="bank_name" maxlength="120" required value="<?= esc($values['bank_name']) ?>"></label>
          <label class="field"><span>Routing, sort or SWIFT code</span><input name="bank_code" maxlength="40" required value="<?= esc($values['bank_code']) ?>"></label>
        <?php endif; ?>
        <label class="field"><span>Account name, exactly as your bank shows it</span><input name="account_name" maxlength="190" required value="<?= esc($values['account_name']) ?>"></label>
        <label class="field"><span>Account number<?= $countryCode === 'NG' ? ' (10-digit NUBAN)' : '' ?></span><input name="account_number" inputmode="numeric" autocomplete="off" maxlength="40" required value="<?= esc($values['account_number']) ?>"></label>
        <label class="field"><span>Account number again</span><input name="confirm_account_number" inputmode="numeric" autocomplete="off" maxlength="40" required></label>
        <label class="field"><span>Bank proof (optional)</span><input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf"><small>A statement header or letter showing your name and account number speeds up verification. JPEG, PNG, WebP or PDF, up to <?= (int)$settings['attachment_max_mb'] ?> MB.</small></label>
      </div>
      <div>
        <p class="biz-empty" style="margin-top:0">Nominee (optional): the person you name to receive what is owed to you if you can no longer receive it yourself.</p>
        <label class="field"><span>Nominee full name</span><input name="nominee_name" maxlength="190" value="<?= esc($values['nominee_name']) ?>"></label>
        <label class="field"><span>Relationship to you</span><input name="nominee_relationship" maxlength="60" value="<?= esc($values['nominee_relationship']) ?>"></label>
        <label class="field"><span>Nominee phone</span><input name="nominee_phone" maxlength="40" value="<?= esc($values['nominee_phone']) ?>"></label>
        <label class="field check"><input type="checkbox" name="own_name" value="1" required> This account is in my own name. Upward pays commission only into the Brand Partner's own account.</label>
        <button class="btn btn-teal">Send for verification</button>
        <p class="biz-empty" style="margin-top:10px">Our finance team checks every new account before it is used. Until then, payouts go to your last verified account, if you have one.</p>
      </div>
    </form>
    <?php endif; ?>
  </section>

  <?php if ($history): ?>
  <section class="biz-panel"><h2>Payout account history</h2>
    <table class="biz-table"><thead><tr><th>Account</th><th>Status</th><th class="biz-r">Sent</th></tr></thead><tbody>
      <?php foreach ($history as $row): ?>
        <tr><td><?= esc($row['bank_name']) ?> &middot; <?= esc(payout_mask((string)$row['account_number'])) ?><br><small><?= esc($row['account_name']) ?></small></td>
          <td><span class="biz-pill"><?= esc($stateLabel[$row['status']] ?? $row['status']) ?></span><?= $row['reason'] !== '' ? '<br><small>'.esc($row['reason']).'</small>' : '' ?></td>
          <td class="biz-r"><?= esc(date('M j, Y', strtotime((string)$row['submitted_at']))) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </section>
  <?php endif; ?>
  <p style="margin-top:24px"><a href="/m/distributor.php" style="color:var(--muted)">Back to Business Center</a></p>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
