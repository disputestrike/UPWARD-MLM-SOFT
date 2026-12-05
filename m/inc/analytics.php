<?php
/* GA4 + Meta Pixel — rendered only when env IDs are present. Safe no-op otherwise.
   Set GA4_ID and/or META_PIXEL_ID in the environment (Railway) to activate. */
require_once __DIR__.'/track_php.php';   /* analytics_consent_granted() and the event names both platforms get */
$GA4 = getenv('GA4_ID'); $PIXEL = getenv('META_PIXEL_ID');
$consent = analytics_consent_granted();   /* GDPR/CCPA: load analytics/ads only after opt-in; a Global Privacy Control signal is a no */
/* Google and Meta record the full page address. A page whose address carries a one-time token or a signed link (password
   reset, account setup, email check, pay and proof links, unsubscribe, receipts) never loads them, so the token can never
   end up in an analytics report (security review 2026-12-03). The thank-you page keeps them: its address holds only the
   order number, and the purchase is what the ads are measured on. */
$__self = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$__secretUrl = !empty($NO_ANALYTICS) || isset($_GET['t']) || isset($_GET['token'])
    || in_array($__self, ['reset.php', 'business-claim.php', 'verify.php', 'business-pay.php', 'payment-proof.php', 'order.php', 'unsub.php', 'unsubscribe.php', 'invoice.php', 'receipt.php'], true);
if ($__secretUrl) { $GA4 = ''; $PIXEL = ''; }
/* PageView is sent once, by events.js, to both platforms (with one event id for Meta): Google's own automatic page view
   and the pixel's own PageView are switched off so neither counts a page twice. */
if ($GA4 && $consent): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($GA4) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= esc($GA4) ?>',{send_page_view:false});</script>
<?php endif; if ($PIXEL && $consent): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= esc($PIXEL) ?>');</script>
<?php endif; ?>
<script>/* upwTrack(name, params, eventId): one site event to Meta and Google, each in its own words.
   Meta: standard events with fbq('track'), anything else with fbq('trackCustom'); the event id goes in the fourth argument
   ({eventID}) so the browser copy and the Conversions API copy count once. Google Analytics 4: the recommended ecommerce
   names (view_item, add_to_cart, begin_checkout, purchase...) with items[] built from the products.
   upwEvent (events.js) is the usual way in; until events.js has loaded, calls wait in a queue. */
window.upwEvent=window.upwEvent||function(n,p){(window.upwQ=window.upwQ||[]).push([n,p]);};
window.upwTrack=function(ev,p,id){try{
  var META=<?= json_encode(track_meta_standard_events()) ?>,GA=<?= json_encode(track_ga4_names(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var own=function(o,k){return Object.prototype.hasOwnProperty.call(o,k);};
  p=p||{};if(ev==='BeginCheckout')ev='InitiateCheckout';
  id=id||p.eventID||p.event_id||'';
  var cs=(p.contents&&p.contents.length)?p.contents:[],k;
  if(window.fbq){
    var noM={eventID:1,event_id:1,transaction_id:1,items:1,path:1},m={};
    for(k in p){if(own(p,k)&&!own(noM,k))m[k]=p[k];}
    if(cs.length)m.contents=cs.map(function(c){return {id:String(c.id),quantity:Number(c.quantity)||1,item_price:Number(c.item_price)||0};});
    if(p.transaction_id&&!m.order_id)m.order_id=String(p.transaction_id);
    var how=META.indexOf(ev)>-1?'track':'trackCustom';
    if(id)fbq(how,ev,m,{eventID:String(id)});else fbq(how,ev,m);
  }
  if(window.gtag){
    var noG={eventID:1,event_id:1,content_ids:1,contents:1,content_type:1,content_name:1,num_items:1,search_string:1,path:1,items:1},g={};
    for(k in p){if(own(p,k)&&!own(noG,k)&&(p[k]===null||typeof p[k]!=='object'))g[k]=p[k];}
    if(g.value!=null)g.value=Number(g.value)||0;
    if(p.search_string&&!g.search_term)g.search_term=String(p.search_string);
    if(cs.length)g.items=cs.map(function(c){var i={item_id:String(c.id),price:Number(c.item_price)||0,quantity:Number(c.quantity)||1},nm=c.name||(cs.length===1?p.content_name:'');if(nm)i.item_name=String(nm);return i;});
    gtag('event',own(GA,ev)?GA[ev]:String(ev).replace(/([a-z0-9])([A-Z])/g,'$1_$2').toLowerCase(),g);
  }
}catch(e){}};</script>
