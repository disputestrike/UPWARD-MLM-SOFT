<?php
$PTITLE = 'Unsubscribe';
require __DIR__.'/inc/mailer.php';
$e = $_GET['e'] ?? ''; $t = $_GET['t'] ?? ''; $done = false;
if ($e && hash_equals(unsub_token($e), (string)$t)) { suppress_email($e); $done = true; }
require __DIR__.'/inc/header.php';
?>
<section><div class="wrap" style="max-width:560px;text-align:center;padding:70px 20px">
  <?php if ($done): ?>
    <h1 style="font-family:'Fraunces';font-weight:500;font-size:2rem;color:var(--ink)">You are unsubscribed</h1>
    <p style="color:var(--muted);margin:.8rem 0 1.4rem"><?= esc($e) ?> won't receive marketing emails from us. You will still get essential account messages (like password resets).</p>
    <a class="btn btn-out" href="/m/index.php">Return to Upward</a>
  <?php else: ?>
    <h1 style="font-family:'Fraunces';font-weight:500;font-size:2rem;color:var(--ink)">Link not recognized</h1>
    <p style="color:var(--muted);margin:.8rem 0 1.4rem">This unsubscribe link is invalid. Use the link at the bottom of any recent email.</p>
    <a class="btn btn-out" href="/m/index.php">Return to Upward</a>
  <?php endif; ?>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
