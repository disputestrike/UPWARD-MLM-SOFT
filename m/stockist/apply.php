<?php
declare(strict_types=1);

/* Apply to become a stockist. Open to any signed-in Business Center partner; an admin decides. */
require_once __DIR__.'/../inc/person_auth.php';
require_once __DIR__.'/../inc/stockists.php';
business_require_login();

$person = business_current_person();
$db = db();
$memberId = (string)($person['legacy_distributor_id'] ?? '');
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$db) {
        $error = 'Applications are not available right now.';
    } elseif (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } else {
        [$ok, $result] = stockist_apply($db, $person, $_POST);
        if ($ok) $message = 'Application '.$result.' received. We will email you when it is decided.'; else $error = $result;
    }
}

$record = $db ? stockist_for_member($db, $memberId) : null;
$status = $record ? (string)$record['status'] : '';
$countries = function_exists('countries_all') ? countries_all(true) : [];
$defaultCountry = function_exists('country_default') ? (string)country_default()['country_code'] : 'US';

$PTITLE = 'Become a stockist';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
  <div class="biz-hero">
    <div>
      <div class="eyebrow">Upward Business Center</div>
      <h1>Become a stockist</h1>
      <p>Stockists are Brand Partners who keep Upward stock in their area. Buyers can choose to collect online orders from you, and you can sell over the counter.</p>
    </div>
    <a class="btn btn-out" href="/m/distributor.php">Back to Business Center</a>
  </div>
  <?php if ($message !== ''): ?><div class="biz-welcome"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <section class="biz-panel">
    <?php if ($status === 'active'): ?>
      <p>You are an approved stockist.</p>
      <a class="btn btn-teal" href="/m/stockist/index.php">Open the stockist panel</a>
    <?php elseif ($status === 'pending'): ?>
      <p>Your application <?= esc($record['stockist_id']) ?> for <?= esc($record['name']) ?>, <?= esc($record['city']) ?> is with our team.</p>
    <?php elseif ($status === 'suspended'): ?>
      <p>Your stockist account is suspended. Contact support.</p>
    <?php else: ?>
      <?php if ($status === 'rejected' || $status === 'closed'): ?>
        <p class="biz-empty">Your last application was <?= esc($status) ?><?= !empty($record['decision_note']) ? ': '.esc($record['decision_note']) : '.' ?> You can apply again.</p>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <div class="field"><label>Pickup point name (what buyers see)</label><input name="name" maxlength="190" value="<?= esc($_POST['name'] ?? $person['display_name'] ?? '') ?>" required></div>
        <div class="field"><label>Phone</label><input name="phone" maxlength="60" value="<?= esc($_POST['phone'] ?? $person['phone'] ?? '') ?>" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" maxlength="190" value="<?= esc($_POST['email'] ?? $person['canonical_email'] ?? '') ?>" required></div>
        <div class="field"><label>Pickup address</label><input name="address" maxlength="500" value="<?= esc($_POST['address'] ?? '') ?>" required></div>
        <div class="field"><label>City</label><input name="city" maxlength="120" value="<?= esc($_POST['city'] ?? '') ?>" required></div>
        <div class="field"><label>State or region</label><input name="state" maxlength="120" value="<?= esc($_POST['state'] ?? '') ?>"></div>
        <div class="field"><label>Country</label>
          <select name="country_code">
            <?php $chosen = (string)($_POST['country_code'] ?? $defaultCountry); foreach ($countries as $code => $country): ?>
              <option value="<?= esc($code) ?>"<?= $code === $chosen ? ' selected' : '' ?>><?= esc($country['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-teal">Send application</button>
      </form>
    <?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
