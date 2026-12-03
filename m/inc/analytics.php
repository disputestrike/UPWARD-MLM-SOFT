<?php
/* GA4 + Meta Pixel — rendered only when env IDs are present. Safe no-op otherwise.
   Set GA4_ID and/or META_PIXEL_ID in the environment (Railway) to activate. */
$GA4 = getenv('GA4_ID'); $PIXEL = getenv('META_PIXEL_ID');
$consent = (($_COOKIE['upw_consent'] ?? '') === 'accepted');   /* GDPR/CCPA: load analytics/ads only after opt-in */
/* Google and Meta record the full page address. A page whose address carries a one-time token or a signed link (password
   reset, account setup, email check, pay and proof links, unsubscribe, receipts) never loads them, so the token can never
   end up in an analytics report (security review 2026-12-03). The thank-you page keeps them: its address holds only the
   order number, and the purchase is what the ads are measured on. */
$__self = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$__secretUrl = !empty($NO_ANALYTICS) || isset($_GET['t']) || isset($_GET['token'])
    || in_array($__self, ['reset.php', 'business-claim.php', 'verify.php', 'business-pay.php', 'payment-proof.php', 'order.php', 'unsub.php', 'unsubscribe.php', 'invoice.php', 'receipt.php'], true);
if ($__secretUrl) { $GA4 = ''; $PIXEL = ''; }
if ($GA4 && $consent): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($GA4) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= esc($GA4) ?>');</script>
<?php endif; if ($PIXEL && $consent): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= esc($PIXEL) ?>');fbq('track','PageView');</script>
<?php endif; ?>
<script>/* unified event helper: upwTrack('AddToCart',{value:79.9}) */
window.upwTrack=function(ev,p){try{if(window.gtag)gtag('event',ev,p||{});if(window.fbq)fbq('track',ev,p||{});}catch(e){}};</script>
