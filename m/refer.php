<?php
$PTITLE = 'Become an Upward partner';
$PDESC = 'Love Upward? Apply to the Upward partner program and share the supplements you already take.';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/commission.php';
$user = current_user();
$profile = $user ? partner_profile_for_user($user['user_id'] ?? '') : null;
/* no partner program pages outside program countries; an approved partner still reaches their own page (audit 2026-11-12, #79) */
if (!$profile && !mlm_shown()) { header('X-Robots-Tag: noindex'); header('Location: /m/shop.php', true, 302); exit; }
$application = $user ? partner_application_for_user($user['user_id'] ?? '') : null;
$rate = $profile ? round(commission_rate() * 100, 2) : 0;
$link = $profile ? canonical_base_url().'/m/register.php?ref='.rawurlencode($profile['partner_ref']) : '';
$stats = $profile
  ? commission_customer_stats($profile['user_id'], $user['email'] ?? '')
  : ['referred'=>0,'earned'=>0,'pending'=>0,'wallet'=>0];
require_once __DIR__.'/inc/header.php';
?>
<section class="line-hero" style="--accent:var(--forest)">
  <div class="wrap">
    <p class="eyebrow">Upward Partners</p>
    <?php if ($profile): ?>
      <h1>Your approved partner account.</h1>
      <p class="lead" style="max-width:44rem">Your referral code is active under partner terms <?= esc($profile['terms_version']) ?> and disclosure rules <?= esc($profile['disclosure_version']) ?>. The configured rate is <?= esc($rate) ?>% of eligible order subtotal.</p>
      <div class="reflink" style="max-width:34rem;margin-top:1rem"><input id="refLink" value="<?= esc($link) ?>" readonly><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied';">Copy link</button></div>
    <?php else: ?>
      <h1>Love Upward? Apply to become a partner.</h1>
      <p class="lead" style="max-width:44rem">Creating a customer account does not create a commission entitlement. Partner links become active only after application review, acceptance of the current terms and disclosure policy, and written approval by Upward.</p>
      <div class="cta2" style="margin-top:1rem">
        <?php if (!$user): ?><a class="btn btn-out" href="/m/login.php?next=%2Fm%2Frefer.php">Sign in</a>
        <?php elseif ($application): ?><a class="btn btn-out" href="/m/partner-apply.php">Application: <?= esc(ucfirst((string)$application['status'])) ?></a>
        <?php elseif (partner_applications_enabled()): ?><a class="btn btn-out" href="/m/partner-apply.php">Apply for review</a><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php if ($profile): ?>
<section style="padding-top:0"><div class="wrap">
  <div class="amb-board">
    <div class="amb-cell"><b><?= (int)$stats['referred'] ?></b><span>attributed customers</span></div>
    <div class="amb-cell"><b><?= money($stats['earned']) ?></b><span>earned ledger</span></div>
    <div class="amb-cell"><b><?= money($stats['pending']) ?></b><span>pending review</span></div>
    <div class="amb-cell"><b><?= money($stats['available']) ?></b><span>available balance</span></div>
  </div>
  <p style="text-align:center;color:var(--muted);font-size:.86rem;margin-top:.8rem">Eligibility is checked again at payment capture. Refunds and disqualified transactions reverse related commission.</p>
</div></section>
<?php endif; ?>
<section class="reveal" style="background:var(--bone)"><div class="wrap">
  <div class="sec-head"><p class="eyebrow">Program standard</p><h2 class="h2">Disclosure before attribution.</h2><p class="d">Approved partners must clearly disclose their relationship with Upward, use only approved product language, and follow the current program terms. Legacy customer or distributor status alone is not enough.</p></div>
</div></section>
<style>
.amb-board{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.amb-cell{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;text-align:center}
.amb-cell b{display:block;font-family:var(--font);font-size:1.7rem;color:var(--ink)}
.amb-cell span{font-size:.74rem;color:var(--muted)}
@media(max-width:760px){.amb-board{grid-template-columns:repeat(2,1fr)}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
