<?php
/* "Add my birthday": the signed link in the welcome series (welcome_howto, m/inc/journeys.php).
   /m/birthday.php?k=<contact token>&s=<signature>. The link carries no email address. The page asks for the month and
   day only and saves them on the contact record, where the birthday note reads them. */
$PTITLE = 'Add your birthday';
$PROBOTS = 'noindex,nofollow';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/mailer.php';
$bdayPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$bdayToken = (string)($bdayPost ? ($_POST['k'] ?? '') : ($_GET['k'] ?? ''));
$bdaySig = (string)($bdayPost ? ($_POST['s'] ?? '') : ($_GET['s'] ?? ''));
$bdayEmail = email_signed_email('birthday', $bdayToken, $bdaySig);
$bdayMonths = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$bdayMonth = (int)($_POST['month'] ?? 0);
$bdayDay = (int)($_POST['day'] ?? 0);
$bdayError = '';
$bdaySaved = '';
if ($bdayEmail !== '' && $bdayPost) {
  if (!csrf_ok($_POST['csrf'] ?? '')) $bdayError = 'Your session expired. Please choose the date and save again.';
  elseif (!isset($bdayMonths[$bdayMonth]) || !checkdate($bdayMonth, $bdayDay, 2000)) $bdayError = 'Choose a month and a day that go together, then save again.';
  elseif (!journey_save_birthday($bdayEmail, $bdayMonth, $bdayDay)) $bdayError = 'We could not save that just now. Please try again in a minute.';
  else {
    email_mark_engaged($bdayEmail);
    $bdaySaved = $bdayMonths[$bdayMonth].' '.$bdayDay;
  }
}
$bdayGift = journey_birthday_gift($bdayEmail !== '' ? email_contact_country($bdayEmail) : '') !== null;
if ($bdayEmail === '') http_response_code(400);
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
require_once __DIR__.'/inc/header.php';
$bdayH1 = 'font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)';
$bdayP = 'color:var(--muted);margin:.6rem 0 1.4rem';
$bdaySelect = 'font-size:16px;padding:.7rem .8rem;border:1px solid var(--line,#e7e0d2);border-radius:10px;background:#fff';
?>
<section><div class="wrap empty" style="text-align:center;max-width:540px;margin:0 auto">
  <?php if ($bdayEmail === ''): ?>
    <h1 style="<?= $bdayH1 ?>">Add your birthday</h1>
    <p style="<?= $bdayP ?>">That link did not work. Reply to any Upward email and we will sort it out.</p>
    <a class="btn btn-out" href="/m/index.php">Visit Upward</a>
  <?php elseif ($bdaySaved !== ''): ?>
    <h1 style="<?= $bdayH1 ?>">Add your birthday</h1>
    <p style="<?= $bdayP ?>">Saved. Watch your inbox on <?= esc($bdaySaved) ?>.</p>
    <a class="btn" href="/m/shop.php">Shop Upward</a>
  <?php else: ?>
    <h1 style="<?= $bdayH1 ?>">Add your birthday</h1>
    <p style="<?= $bdayP ?>">Tell us your birthday and we will send you a note on the day<?= $bdayGift ? ', with a gift' : '' ?>. We only ask for the month and day.</p>
    <?php if ($bdayError !== ''): ?><p class="auth-alert" style="margin:0 0 1rem"><?= esc($bdayError) ?></p><?php endif; ?>
    <form method="post" action="/m/birthday.php" style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="k" value="<?= esc($bdayToken) ?>">
      <input type="hidden" name="s" value="<?= esc($bdaySig) ?>">
      <label style="text-align:left;font-size:.85rem;color:var(--muted)">Month<br>
        <select name="month" required style="<?= $bdaySelect ?>"><option value="">Month</option><?php foreach ($bdayMonths as $n => $label): ?><option value="<?= $n ?>"<?= $n === $bdayMonth ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select>
      </label>
      <label style="text-align:left;font-size:.85rem;color:var(--muted)">Day<br>
        <select name="day" required style="<?= $bdaySelect ?>"><option value="">Day</option><?php for ($n = 1; $n <= 31; $n++): ?><option value="<?= $n ?>"<?= $n === $bdayDay ? ' selected' : '' ?>><?= $n ?></option><?php endfor; ?></select>
      </label>
      <button class="btn" type="submit">Save my birthday</button>
    </form>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
