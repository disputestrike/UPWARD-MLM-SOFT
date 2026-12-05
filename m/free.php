<?php
$PTITLE = 'Free guide: how to read a supplement label';
$PDESC = 'A free guide from Upward: how to read a Supplement Facts label, what the amounts mean and what to look for before you buy.';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/mailer.php';
$l = mailer_db();
$done = false; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(trim($_POST['email'] ?? ''));
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }   /* this form records marketing consent (audit 2026-11-12, #115) */
  elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Please enter a valid email address.'; }
  elseif (empty($_POST['marketing_consent'])) { $err = 'Please confirm that you want Upward email.'; }
  elseif (!rate_limit(rate_key('lead'), 15, 3600)) { $err = 'Too many requests. Please try again later.'; }
  else {
    $src = 'squeeze';
    /* where the person first came from, as every other sign-up keeps it (a new address only; an address we already had
       keeps its first touch) */
    $attr = function_exists('attribution') ? attribution() : [];
    $aSource = substr((string)($attr['source'] ?? ''), 0, 120); $aMedium = substr((string)($attr['medium'] ?? ''), 0, 120); $aCampaign = substr((string)($attr['campaign'] ?? ''), 0, 120);
    $aRef = substr((string)($attr['referrer'] ?? ''), 0, 300); $aLanding = substr((string)($attr['landing'] ?? ''), 0, 200);
    $st = mysqli_prepare($l, "insert into m_leads (email,source,code,utm_source,utm_medium,utm_campaign,referrer,landing,created_at,updated_at) values (?,?,'',?,?,?,?,?,NOW(),NOW()) on duplicate key update source=values(source),updated_at=NOW()");
    mysqli_stmt_bind_param($st, 'sssssss', $email, $src, $aSource, $aMedium, $aCampaign, $aRef, $aLanding);
    if (@mysqli_stmt_execute($st) && mysqli_stmt_affected_rows($st) === 1) { attribution_save_click_ids($l, 'm_leads', 'email', $email, $attr); attribution_save_lead_content($l, $email, $attr); }
    $_SESSION['m_lead_email'] = $email;
    if (function_exists('consent_record')) @consent_record($email, true, 'squeeze');
    snapshot_cart_if_known($email);   /* a bag already filled is saved for this address now */
    queue_welcome($email, '', 'squeeze');
    $done = true;
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="squeeze"><div class="wrap"><div class="squeeze-grid">
  <div class="squeeze-copy">
    <div class="eyebrow">Free guide &middot; no cost, no spam</div>
    <h1>The Honest Supplement Guide</h1>
    <p class="lead" style="margin:1rem 0 1.6rem;color:var(--muted)">What actually works, what is marketing, and how to build a routine around <em>your</em> goals &mdash; from the team that only recommends what you need.</p>
    <ul class="squeeze-list">
      <li><span class="ck">&#10003;</span> The 5 ingredients with real clinical backing (and the doses that matter)</li>
      <li><span class="ck">&#10003;</span> How to read a Supplement Facts label</li>
      <li><span class="ck">&#10003;</span> A simple framework to match supplements to your goal</li>
    </ul>
    <?php if ($done): ?>
      <div class="squeeze-ok">
        <b>Check your inbox &mdash; it is on the way.</b>
        <p style="margin:.4rem 0 0">We recorded your email preference. You can unsubscribe at any time.</p>
        <a class="btn" style="margin-top:1rem" href="/m/shop.php">Start shopping</a>
      </div>
      <script>if(window.upwEvent) upwEvent('Lead',{source:'free_guide'});</script>

    <?php else: ?>
      <form class="squeeze-form" method="post" action="/m/free.php">
        <?php if ($err): ?><div class="auth-alert" style="margin-bottom:.7rem"><?= esc($err) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <input name="email" type="email" placeholder="you@email.com" required>
        <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.8rem;color:var(--muted)"><input type="checkbox" name="marketing_consent" value="1" required> I agree to receive Upward marketing email and understand I can unsubscribe anytime.</label>
        <button class="btn" type="submit">Send me the guide</button>
      </form>
      <p style="font-size:.76rem;color:var(--muted);margin-top:.7rem">Unsubscribe anytime. We never sell your data.</p>
    <?php endif; ?>
  </div>
  <div class="squeeze-art">
    <?= pbottle('The Honest Guide', 'tint2') ?>
  </div>
</div></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
