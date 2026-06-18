<?php
/* GA4 + Meta Pixel — rendered only when env IDs are present. Safe no-op otherwise.
   Set GA4_ID and/or META_PIXEL_ID in the environment (Railway) to activate. */
$GA4 = getenv('GA4_ID'); $PIXEL = getenv('META_PIXEL_ID');
$consent = (($_COOKIE['upw_consent'] ?? '') === 'accepted');   /* GDPR/CCPA: load analytics/ads only after opt-in */
if ($GA4 && $consent): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($GA4) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= esc($GA4) ?>');</script>
<?php endif; if ($PIXEL && $consent): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= esc($PIXEL) ?>');fbq('track','PageView');</script>
<?php endif; ?>
<script>/* unified event helper: upwTrack('AddToCart',{value:79.9}) */
window.upwTrack=function(ev,p){try{if(window.gtag)gtag('event',ev,p||{});if(window.fbq)fbq('track',ev,p||{});}catch(e){}};</script>
