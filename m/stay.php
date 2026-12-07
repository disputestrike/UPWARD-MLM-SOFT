<?php
/* "Yes, keep me on the list": the one-click link in the yearly list check email (sunset_ask, m/inc/journeys.php).
   /m/stay.php?k=<contact token>&s=<signature>. The link carries no email address. Opening it keeps the subscriber on the
   marketing list and counts as engagement. A HEAD request (link checkers) only looks. */
$PTITLE = 'Your email preferences';
$PROBOTS = 'noindex,nofollow';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/mailer.php';
$stayEmail = email_signed_email('stay', (string)($_GET['k'] ?? ''), (string)($_GET['s'] ?? ''));
$stayOk = $stayEmail !== '' && (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD' || journey_sunset_keep($stayEmail));
if (!$stayOk) http_response_code(400);
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty" style="text-align:center;max-width:540px;margin:0 auto">
  <?php if ($stayOk): ?>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">You are still on the list</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">Thanks. We will keep sending our emails, and you can unsubscribe from any of them at any time.</p>
    <a class="btn" href="/m/shop.php">Shop Upward</a>
  <?php else: ?>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">That link did not work</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">Reply to any Upward email and we will sort it out.</p>
    <a class="btn btn-out" href="/m/index.php">Visit Upward</a>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
