<?php
declare(strict_types=1);
/* Enroll a Brand Partner with a pack: the sponsor gives the new partner's details, country
   and pack, and places them automatically or in an open position of their own team. The
   partner is created with an activation email, and the first pack order is reserved at the
   member price in their currency with a payment link. */
$PTITLE = 'Enroll a Brand Partner';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
/* A partner whose own country does not run the program cannot enroll anyone: the dashboard says so, and this page is
   not offered to them (go-live audit 2026-11-12, #82). backoffice_enroll() refuses the same case on submit. */
$enrollHome = function_exists('country_for_member') ? country_for_member($memberId) : '';
if ($enrollHome !== '' && function_exists('country_mlm') && !country_mlm($enrollHome)) { header('Location: /m/distributor.php', true, 303); exit; }
$message = '';
$error = '';
$result = null;
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$countries = function_exists('countries_all') ? countries_all(true) : [];
/* only countries where the Brand Partner program runs */
$countries = array_filter($countries, static fn(array $c): bool => (int)($c['brand_partner_program'] ?? 0) === 1);
$countryCode = strtoupper(trim((string)($_POST['country_code'] ?? ($_GET['country'] ?? ''))));
if (!isset($countries[$countryCode])) {
    $own = backoffice_partner_country($db, $memberId);
    $countryCode = isset($countries[(string)$own['country_code']]) ? (string)$own['country_code'] : (string)(array_key_first($countries) ?? '');
}
$country = $countries[$countryCode] ?? null;
$slot = trim((string)($_POST['slot'] ?? ($_GET['slot'] ?? '')));
$val = static fn(string $key, string $default = ''): string => $post ? trim((string)($_POST[$key] ?? $default)) : $default;

if ($post) {
    $act = (string)($_POST['act'] ?? 'enroll');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif ($act === 'reserve') {
        $enrollment = backoffice_enrollment($db, (string)($_POST['enrollment_ref'] ?? ''));
        if (!$enrollment || !hash_equals($memberId, (string)$enrollment['sponsor_id'])) $error = 'That enrollment is not yours.';
        elseif (!rate_limit('business-reserve:'.$memberId, 20, 3600)) $error = 'Too many attempts. Please wait and try again.';
        else {
            $enrollment = backoffice_pack_reconcile($db, $enrollment, 'sponsor:'.$memberId);
            $reserve = backoffice_pack_reserve($db, $enrollment, 'sponsor:'.$memberId);
            if ($reserve['ok']) $message = (string)$reserve['message']; else $error = (string)$reserve['message'];
        }
    } elseif (!rate_limit(rate_key('business-enroll'), 10, 3600) || !rate_limit('business-enroll-sponsor:'.$memberId, 20, 86400)) {
        $error = 'Too many enrollments in a short time. Please wait and try again.';
    } elseif (empty($_POST['consent'])) {
        $error = 'Confirm that the new Brand Partner asked to join.';
    } else {
        $result = backoffice_enroll($db, $person, $_POST);
        if ($result['ok']) { $message = (string)$result['message']; $post = false; $slot = ''; }
        else $error = (string)$result['message'];
    }
}

$packs = $country ? backoffice_packs($country) : [];
$state = $val('state');
$quotes = [];
foreach ($packs as $pack) $quotes[(int)$pack['product']['product_id']] = backoffice_pack_quote($pack['product'], $country, $state);
$states = $country ? backoffice_states_for($countryCode) : [];
$pickups = ($country && function_exists('stockist_pickup_options')) ? (array)stockist_pickup_options($countryCode) : [];
$slots = backoffice_open_slots($db, $memberId, 200);
$placement = $val('placement', $slot !== '' ? 'manual' : 'auto');
$chosenPack = (int)$val('product_id', $packs ? (string)$packs[0]['product']['product_id'] : '0');
$enrollments = backoffice_enrollments_for_sponsor($db, $memberId, 50);
foreach ($enrollments as $i => $row) {
    if ((string)$row['status'] !== 'paid') {
        try { $fresh = backoffice_pack_reconcile($db, $row, 'sponsor:'.$memberId); $enrollments[$i] = array_merge($row, $fresh); } catch (Throwable $e) { /* show stored state */ }
    }
}
$disclosure = '/m/income-disclosure.php';
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Enroll a Brand Partner', 'You become their sponsor. Their first pack order is reserved at the member price in their currency, and they pay it by bank transfer or card.') ?>
  <?= backoffice_nav('enroll', $person) ?>
  <?php if ($message): ?><div class="bo-ok" role="status"><?= esc($message) ?><?php if ($result && !empty($result['pay_url'])): ?><br><span class="bo-small">Payment link to share with them:</span><span class="bo-copy"><input id="new-pay" readonly value="<?= esc((string)$result['pay_url']) ?>"><button class="btn btn-out bo-sm" type="button" data-copy="new-pay">Copy</button></span><?php endif; ?></div><?php endif; ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <?php if (!$countries): ?>
    <div class="bo-card"><p class="bo-empty">No countries are open for enrollment yet.</p></div>
  <?php else: ?>
  <section class="bo-card" aria-labelledby="enr-h"><h2 id="enr-h">New Brand Partner</h2>
    <form method="get" action="/m/business-enroll.php" class="bo-filters bo-noprint">
      <?php if ($slot !== ''): ?><input type="hidden" name="slot" value="<?= esc($slot) ?>"><?php endif; ?>
      <div><label for="enr-country-pick">Their country (sets currency and pack prices)</label>
        <select id="enr-country-pick" name="country" onchange="this.form.submit()"><?php foreach ($countries as $c): ?><option value="<?= esc((string)$c['country_code']) ?>"<?= (string)$c['country_code'] === $countryCode ? ' selected' : '' ?>><?= esc($c['name'].' ('.$c['currency'].')') ?></option><?php endforeach; ?></select></div>
      <noscript><div><button class="btn btn-out bo-sm" type="submit">Show prices</button></div></noscript>
    </form>

    <?php if (!$packs): ?>
      <p class="bo-empty">No packs are on sale in <?= esc((string)$country['name']) ?> yet, so enrollment with a pack is not possible right now. Ask the office when packs open.</p>
    <?php else: ?>
    <form method="post" action="/m/business-enroll.php" class="bo-form" data-busy="Enrolling&hellip;">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="enroll"><input type="hidden" name="country_code" value="<?= esc($countryCode) ?>">
      <div class="field-row">
        <div class="field"><label for="enr-name">Full name</label><input id="enr-name" name="name" maxlength="190" autocomplete="off" required value="<?= esc($val('name')) ?>"></div>
        <div class="field"><label for="enr-email">Email</label><input id="enr-email" name="email" type="email" maxlength="190" autocomplete="off" required value="<?= esc($val('email')) ?>"><small>Their activation link goes here.</small></div>
      </div>
      <div class="field-row">
        <div class="field"><label for="enr-phone">Phone</label><input id="enr-phone" name="phone" inputmode="tel" maxlength="40" required value="<?= esc($val('phone')) ?>"></div>
        <div class="field"><label>Country</label><input value="<?= esc((string)$country['name']) ?>" disabled></div>
      </div>
      <div class="field"><label for="enr-address">Street address</label><input id="enr-address" name="address" maxlength="190" required value="<?= esc($val('address')) ?>"></div>
      <div class="field-row">
        <div class="field"><label for="enr-city">City</label><input id="enr-city" name="city" maxlength="120" required value="<?= esc($val('city')) ?>"></div>
        <div class="field"><label for="enr-state">State</label>
          <?php if ($states): ?><select id="enr-state" name="state" required><option value="">Choose a state</option><?php foreach ($states as $s): ?><option<?= $s === $state ? ' selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?></select>
          <?php else: ?><input id="enr-state" name="state" maxlength="80" required value="<?= esc($state) ?>"><?php endif; ?></div>
      </div>
      <div class="field"><label for="enr-zip">Postal code<?= $countryCode === 'US' ? '' : ' (optional)' ?></label><input id="enr-zip" name="zip" maxlength="20"<?= $countryCode === 'US' ? ' required' : '' ?> value="<?= esc($val('zip')) ?>"></div>

      <h3>Pack</h3>
      <?php foreach ($packs as $pack): $pid = (int)$pack['product']['product_id']; $quote = $quotes[$pid]; ?>
        <label class="bo-choice"><input type="radio" name="product_id" value="<?= $pid ?>"<?= $pid === $chosenPack ? ' checked' : '' ?> required>
          <span><b><?= esc((string)$pack['product']['product_name']) ?></b>
            <?= esc(money_in((float)$pack['unit']['local'], (string)$pack['unit']['currency'])) ?> member price &middot; <?= esc(number_format((float)$pack['unit']['bv'], 0)) ?> PV<br>
            <?php $extras = []; if ((float)$quote['shipping'] > 0) $extras[] = money_in((float)$quote['shipping'], (string)$quote['currency']).' delivery'; if ((float)$quote['tax'] > 0) $extras[] = money_in((float)$quote['tax'], (string)$quote['currency']).' VAT'; ?>
            <span class="bo-muted bo-small">Order total <?= esc(money_in((float)$quote['total'], (string)$quote['currency'])) ?><?= $extras ? ', including '.esc(implode(' and ', $extras)) : '' ?></span></span></label>
      <?php endforeach; ?>

      <h3>Delivery</h3>
      <label class="bo-choice"><input type="radio" name="fulfillment" value="ship"<?= $val('fulfillment', 'ship') === 'ship' ? ' checked' : '' ?>><span><b>Deliver to the address above</b></span></label>
      <?php foreach ($pickups as $option): $value = 'stockist:'.(string)$option['stockist_id']; ?>
        <label class="bo-choice"><input type="radio" name="fulfillment" value="<?= esc($value) ?>"<?= $val('fulfillment') === $value ? ' checked' : '' ?>><span><b>Collect from <?= esc((string)$option['label']) ?></b><span class="bo-muted bo-small"><?= esc((string)($option['city'] ?? '')) ?></span></span></label>
      <?php endforeach; ?>

      <h3>Placement in your team</h3>
      <label class="bo-choice"><input type="radio" name="placement" value="auto"<?= $placement === 'auto' ? ' checked' : '' ?>><span><b>Automatic</b><span class="bo-muted bo-small">The outermost open position on your smaller team.</span></span></label>
      <label class="bo-choice"><input type="radio" name="placement" value="auto_l"<?= $placement === 'auto_l' ? ' checked' : '' ?>><span><b>Automatic, left team</b></span></label>
      <label class="bo-choice"><input type="radio" name="placement" value="auto_r"<?= $placement === 'auto_r' ? ' checked' : '' ?>><span><b>Automatic, right team</b></span></label>
      <?php if ($slots): ?>
        <label class="bo-choice"><input type="radio" name="placement" value="manual"<?= $placement === 'manual' ? ' checked' : '' ?>><span><b>A position I choose</b>
          <select name="slot" aria-label="Open position" style="margin-top:.4rem"><?php foreach ($slots as $open): $value = $open['parent_id'].':'.$open['leg']; ?><option value="<?= esc($value) ?>"<?= $value === $slot ? ' selected' : '' ?>><?= esc(hash_equals($memberId, $open['parent_id']) ? 'Directly below you' : 'Below '.($open['display_name'] !== '' ? $open['display_name'] : $open['parent_id']).' ('.$open['parent_id'].')') ?>, <?= $open['leg'] === 'L' ? 'left' : 'right' ?> &middot; level <?= (int)$open['depth'] + 1 ?></option><?php endforeach; ?></select></span></label>
      <?php endif; ?>

      <label class="bo-choice"><input type="checkbox" name="consent" value="1" required><span>The new Brand Partner asked me to enroll them, gave me these details, and knows the pack is paid before it ships. They have seen the <a href="<?= esc($disclosure) ?>" target="_blank" rel="noopener">income disclosure</a>.</span></label>
      <button class="btn btn-teal" type="submit">Enroll and reserve the pack</button>
      <p class="bo-muted bo-small">Nothing is charged now. If the pack is not paid, the reservation is released and can be made again.</p>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="bo-card" aria-labelledby="list-h"><h2 id="list-h">Your enrollments</h2>
    <?php if (!$enrollments): ?><p class="bo-empty">Brand Partners you enroll here appear in this list with their pack order.</p>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Brand Partner</th><th>Pack order</th><th class="bo-r">Total</th><th></th></tr></thead><tbody>
      <?php foreach ($enrollments as $row): $status = (string)$row['status']; ?>
        <tr><td data-label="Brand Partner"><?= esc((string)$row['display_name'] !== '' ? (string)$row['display_name'] : (string)$row['member_id']) ?><br><small><?= esc((string)$row['member_id']) ?> &middot; <?= esc(backoffice_date((string)$row['created_at'])) ?></small></td>
          <td data-label="Pack order"><span class="bo-pill <?= esc(backoffice_pill_class($status)) ?>"><?= esc(backoffice_status_label($status)) ?></span><?php $shownRef = (string)$row['paid_order_ref'] !== '' ? (string)$row['paid_order_ref'] : (string)$row['order_ref']; if ($shownRef !== ''): ?><br><small><?= esc($shownRef) ?></small><?php endif; ?></td>
          <td data-label="Total" class="bo-r"><?= (float)$row['order_total'] > 0 ? esc(money_in((float)$row['order_total'], (string)$row['order_currency'])) : '&mdash;' ?></td>
          <td data-label="">
            <a href="/m/business-pay.php?e=<?= esc(rawurlencode((string)$row['enrollment_ref'])) ?>">Details</a>
            <?php if ($status === 'no_order'): ?>
              <form method="post" action="/m/business-enroll.php" data-busy="Reserving&hellip;" style="margin-top:.4rem"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="reserve"><input type="hidden" name="enrollment_ref" value="<?= esc((string)$row['enrollment_ref']) ?>"><button class="btn btn-out bo-sm" type="submit">Reserve the pack again</button></form>
            <?php endif; ?>
          </td></tr>
      <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
