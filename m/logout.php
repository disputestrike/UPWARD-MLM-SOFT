<?php
require_once __DIR__.'/inc/auth.php';
/* Signing out changes state, so it takes the session token (go-live audit 2026-11-12, #114): a link or an image on
   another site must not be able to sign a shopper out and empty their bag. Every Sign out link on the site carries the
   token; a request without it changes nothing and gets a one-button confirmation instead. */
$token = (string)($_POST['csrf'] ?? ($_GET['t'] ?? ''));
if (csrf_ok($token)) {
  auth_logout();
  header('Location: /m/index.php');
  exit;
}
if (!logged_in() && empty($_SESSION['m_person_ref'])) { header('Location: /m/index.php'); exit; }
$PTITLE = 'Sign out';
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty" style="text-align:center;max-width:540px;margin:0 auto">
  <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Sign out of Upward?</h1>
  <form method="post" action="/m/logout.php" style="margin-top:1.2rem">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <button class="btn" type="submit">Sign out</button>
    <a class="btn btn-out" href="/m/account.php">Stay signed in</a>
  </form>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
