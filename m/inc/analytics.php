<?php
/* Google Analytics 4, Google Ads, the Meta pixel and the TikTok pixel. Each loads only when its ID is set and the visitor
   accepted cookies; with no ID, or no consent, this prints nothing but the inert upwTrack helper.
   The IDs are public (they are printed into every page): Admin > Switches > Values, or the server variable of the same
   name, which wins (GA4_ID, META_PIXEL_ID, GOOGLE_ADS_ID, GOOGLE_ADS_PURCHASE_LABEL, TIKTOK_PIXEL_ID). tracking_id() in
   inc/track_php.php checks each against the platform's format, so a typo turns that tracker off instead of adding code. */
require_once __DIR__.'/track_php.php';   /* analytics_consent_granted(), tracking_id() and the event names each platform gets */
$consent = analytics_consent_granted();   /* GDPR/CCPA: load analytics/ads only after opt-in; a Global Privacy Control signal is a no */
/* Google, Meta and TikTok record the full page address. A page whose address carries a one-time token or a signed link
   (password reset, account setup, email check, pay and proof links, unsubscribe, receipts) never loads them, so the token
   can never end up in an analytics report (security review 2026-12-03). The thank-you page keeps them: its address holds
   only the order number, and the purchase is what the ads are measured on. */
$__self = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$__secretUrl = !empty($NO_ANALYTICS) || isset($_GET['t']) || isset($_GET['token'])
    || in_array($__self, ['reset.php', 'business-claim.php', 'verify.php', 'business-pay.php', 'payment-proof.php', 'order.php', 'unsub.php', 'unsubscribe.php', 'invoice.php', 'receipt.php'], true);
$__track = $consent && !$__secretUrl;
$GA4 = $__track ? tracking_id('GA4_ID') : '';
$PIXEL = $__track ? tracking_id('META_PIXEL_ID') : '';
$AW = $__track ? tracking_id('GOOGLE_ADS_ID') : '';
$AW_SEND_TO = ($AW !== '' && ($__awLabel = tracking_id('GOOGLE_ADS_PURCHASE_LABEL')) !== '') ? $AW.'/'.$__awLabel : '';   /* the purchase conversion */
$TIKTOK = $__track ? tracking_id('TIKTOK_PIXEL_ID') : '';
/* PageView is sent once, by events.js, to each platform (with one event id for Meta and TikTok): Google Analytics' own
   automatic page view and the pixels' own PageView are switched off so none counts a page twice. Google Ads keeps the
   page view its tag sends by itself (remarketing lists); the Analytics events are addressed to Analytics only. */
$__gtagId = $GA4 !== '' ? $GA4 : $AW;   /* one gtag.js serves both Google products */
if ($__gtagId !== ''): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($__gtagId) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());<?php if ($GA4 !== ''): ?>gtag('config','<?= esc($GA4) ?>',{send_page_view:false});<?php endif; if ($AW !== ''): ?>gtag('config','<?= esc($AW) ?>');<?php endif; ?></script>
<?php endif; if ($PIXEL !== ''): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= esc($PIXEL) ?>');</script>
<?php endif; if ($TIKTOK !== ''): ?>
<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"];ttq.setAndDefer=function(o,m){o[m]=function(){o.push([m].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(id){for(var e=ttq._i[id]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(id,o){var u="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[id]=[];ttq._i[id]._u=u;ttq._t=ttq._t||{};ttq._t[id]=+new Date;ttq._o=ttq._o||{};ttq._o[id]=o||{};var s=d.createElement("script");s.type="text/javascript";s.async=!0;s.src=u+"?sdkid="+id+"&lib="+t;var f=d.getElementsByTagName("script")[0];f.parentNode.insertBefore(s,f)};ttq.load('<?= esc($TIKTOK) ?>');}(window,document,'ttq');</script>
<?php endif; ?>
<script>/* upwTrack(name, params, eventId): one site event to every platform that loaded, each in its own words.
   Meta: standard events with fbq('track'), anything else with fbq('trackCustom'); the event id goes in the fourth argument
   ({eventID}) so the browser copy and the Conversions API copy count once. Google Analytics 4: the recommended ecommerce
   names (view_item, add_to_cart, begin_checkout, purchase...) with items[] built from the products, addressed to Analytics.
   Google Ads: the purchase conversion (send_to ID/label, value, currency, transaction_id) on a paid order's Purchase.
   TikTok: its standard names (Purchase is CompletePayment, Lead is SubmitForm) with the event id for de-duplication.
   upwEvent (events.js) is the usual way in; until events.js has loaded, calls wait in a queue. */
window.upwEvent=window.upwEvent||function(n,p){(window.upwQ=window.upwQ||[]).push([n,p]);};
window.upwTrack=function(ev,p,id){try{
  var META=<?= json_encode(track_meta_standard_events()) ?>,GA=<?= json_encode(track_ga4_names(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,TT=<?= json_encode(track_tiktok_names(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var GAID=<?= json_encode($GA4, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,AWC=<?= json_encode($AW_SEND_TO, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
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
  if(window.gtag&&GAID){
    var noG={eventID:1,event_id:1,content_ids:1,contents:1,content_type:1,content_name:1,num_items:1,search_string:1,path:1,items:1},g={};
    for(k in p){if(own(p,k)&&!own(noG,k)&&(p[k]===null||typeof p[k]!=='object'))g[k]=p[k];}
    if(g.value!=null)g.value=Number(g.value)||0;
    if(p.search_string&&!g.search_term)g.search_term=String(p.search_string);
    if(cs.length)g.items=cs.map(function(c){var i={item_id:String(c.id),price:Number(c.item_price)||0,quantity:Number(c.quantity)||1},nm=c.name||(cs.length===1?p.content_name:'');if(nm)i.item_name=String(nm);return i;});
    g.send_to=GAID;
    gtag('event',own(GA,ev)?GA[ev]:String(ev).replace(/([a-z0-9])([A-Z])/g,'$1_$2').toLowerCase(),g);
  }
  if(window.gtag&&AWC&&ev==='Purchase'&&p.transaction_id){
    gtag('event','conversion',{send_to:AWC,value:Number(p.value)||0,currency:String(p.currency||'USD'),transaction_id:String(p.transaction_id)});
  }
  if(window.ttq){
    if(ev==='PageView'){ttq.page();}
    else if(own(TT,ev)){
      var t={};
      if(p.value!=null)t.value=Number(p.value)||0;
      if(p.currency)t.currency=String(p.currency);
      if(cs.length){t.content_type='product';t.contents=cs.map(function(c){var i={content_id:String(c.id),content_type:'product',quantity:Number(c.quantity)||1,price:Number(c.item_price)||0},nm=c.name||(cs.length===1?p.content_name:'');if(nm)i.content_name=String(nm);return i;});}
      if(p.search_string)t.query=String(p.search_string);
      if(id)ttq.track(TT[ev],t,{event_id:String(id)});else ttq.track(TT[ev],t);
    }
  }
}catch(e){}};</script>
