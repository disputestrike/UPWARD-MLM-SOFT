<?php
/* Company name and the "Help" links come from admin Site settings (m/inc/content.php). The street address is on no web
   page (owner, 2026-12-04: like Seed, IM8 and UMZU, the site gives a contact form, email and phone); emails still
   carry it, as CAN-SPAM asks (m/inc/mailer.php). */
require_once __DIR__.'/content.php';
require_once __DIR__.'/packs.php';
$__companyName = company_setting('legal_name');
$__footerLinks = content_footer_links();
/* outside a Brand Partner program country the footer carries no MLM links, whatever Site settings list */
if (function_exists('mlm_shown') && !mlm_shown()) $__footerLinks = array_values(array_filter($__footerLinks, static fn(array $l): bool => !preg_match('~/m/(income-disclosure|brand-partners|business-login|refer|partner-apply)\.php|doc=partner-(disclosure|agreement)~', (string)$l['url'])));
$__newsCount = function_exists('content_news_published_count') ? content_news_published_count() : null;
$__co = !empty($CHECKOUT_MODE);   /* checkout mode (m/inc/header.php): the disclaimers and the policy links stay; the sign-up box, the link columns, the chat, the bottom bar and the popup do not */
?>
<footer>
  <div class="wrap">
    <?php if (storefront_enabled() && !$__co): ?>
    <form class="fsignup" id="footLead" novalidate>
      <?php @include_once __DIR__.'/offers.php'; $__wo = function_exists('welcome_offer') ? welcome_offer() : null; ?>
      <div><b><?= $__wo ? 'Get '.esc(welcome_offer_line($__wo)).'.' : 'Routine tips, in your inbox.' ?></b><span><?= $__wo ? 'Drop your email, we send the code straight away. Then the occasional note on what is in the bottles, and nothing else.' : 'The occasional note on what is in the bottles, and nothing else.' ?></span></div>
      <div class="fsignup-f">
        <input type="email" id="footLeadEmail" placeholder="Your email" autocomplete="email" aria-label="Your email" required>
        <button class="btn" type="submit"><?= $__wo ? 'Send my code' : 'Subscribe' ?></button>
        <label><input type="checkbox" id="footLeadConsent"> Yes, send me Upward email. One click to stop, any time.</label>
        <p id="footLeadMsg" role="status" aria-live="polite"></p>
      </div>
    </form>
    <?php endif; ?>
    <?php if (!$__co): ?>
    <div class="fg fg7">
      <div>
        <div class="logo" style="margin-bottom:.6rem"><svg class="sunburst" viewBox="0 0 40 40" aria-hidden="true"><g stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="20" y1="3.5" x2="20" y2="9"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(45 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(90 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(135 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(180 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(225 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(270 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(315 20 20)"/></g><circle cx="20" cy="20" r="5.6" fill="currentColor"/></svg><span class="wordmark" style="color:var(--ink);letter-spacing:0;text-transform:none;font-size:1.4rem">Upward</span></div>
        <p class="footer-tag">Focused supplements, one job each. The whole label beside the price, one standard in every country.</p>
        <a class="footer-start" href="/m/index.php#bestsellers">Shop the line <span aria-hidden="true">&rarr;</span></a>
        <p class="footer-company"><?= esc($__companyName) ?></p>
      </div>
      <div><h4>Shop</h4><ul>
        <li><a href="/m/shop.php">All products</a></li>
        <li><a href="/m/index.php#bestsellers">The line</a></li>
        <?php if (packs_on_sale()): ?><li><a href="/m/bundles.php">Packs</a></li><?php endif; ?>
        <li><a href="/m/ingredients.php">Ingredients</a></li>
        <li><a href="/m/quality.php">Quality &amp; lab reports</a></li>
        <li><a href="/m/reviews.php">Customer reviews</a></li>
        <li><a href="/m/order-status.php">Track my order</a></li>
        <li><a href="/m/legal.php?doc=returns">Returns &amp; guarantee</a></li>
      </ul></div>
      <div><h4>Shop by goal</h4><ul>
        <?php foreach ($GLOBALS['GOAL_LABELS'] ?? [] as $__goalKey => $__goalLabel): ?>
        <li><a href="/m/shop.php?goal=<?= esc($__goalKey) ?>"><?= esc($__goalLabel) ?></a></li>
        <?php endforeach; ?>
      </ul></div>
      <div><h4>Learn</h4><ul>
        <?php foreach (learn_index()['goal'] as $__g): ?><li><a href="<?= esc(learn_url($__g['slug'])) ?>"><?= esc($__g['title']) ?></a></li><?php endforeach; ?>
        <?php foreach (learn_index()['flagship'] as $__g): ?><li><a href="<?= esc(learn_url($__g['slug'])) ?>"><?= esc($__g['title']) ?></a></li><?php endforeach; ?>
        <li><a href="/m/learn.php">All articles</a></li>
      </ul></div>
      <div><h4>Programs &amp; brand</h4><ul>
        <li><a href="/m/challenges.php">Free accountability challenge</a></li>
        <li><a href="/m/challenge-results.php">Community results</a></li>
        <li><a href="/m/story.php">Our Story</a></li>
        <li><a href="/m/blog.php">Blog</a></li>
        <li><a href="/m/press.php">Press &amp; media</a></li>
        <?php @include_once __DIR__.'/partners.php'; if (function_exists('partner_program_enabled') && partner_program_enabled() && function_exists('mlm_shown') && mlm_shown()): ?><li><a href="/m/refer.php">Approved partners</a></li><?php endif; ?>
        <?php if ($cu): ?><li><a href="<?= storefront_enabled()?'/m/account.php':'/m/challenge.php' ?>">My account</a></li><?php else: ?><li><a href="<?= (function_exists('challenges_enabled') && !challenges_enabled() && storefront_enabled()) ? '/m/register.php' : '/m/challenge-access.php' ?>">Create free account</a></li><?php endif; ?>
        <?php if (function_exists('mlm_shown') && mlm_shown()): ?>
        <li><a href="/m/brand-partners.php">Become a Brand Partner</a></li>
        <li><a href="/m/income-disclosure.php">Income disclosure</a></li>
        <li><a href="/m/business-login.php">Brand Partner Business Center</a></li>
        <?php endif; ?>
      </ul></div>
      <div><h4>Legal</h4><ul>
        <li><a href="/m/legal.php?doc=terms">Terms of service</a></li>
        <li><a href="/m/legal.php?doc=privacy">Privacy policy</a></li>
        <li><a href="/m/legal.php?doc=privacy-choices">Your privacy choices</a></li>
        <li><a href="/m/legal.php?doc=prop65">Proposition 65</a></li>
        <li><a href="/m/legal.php?doc=financial-incentive">Notice of financial incentive</a></li>
        <li><a href="/m/legal.php?doc=promotions">Promotional details</a></li>
        <li><a href="/m/legal.php?doc=accessibility">Accessibility</a></li>
      </ul></div>
      <?php if ($__footerLinks): ?>
      <div><h4>Help</h4><ul>
        <?php foreach ($__footerLinks as $__link): ?>
        <li><a href="<?= esc($__link['url']) ?>"><?= esc($__link['label']) ?></a></li>
        <?php endforeach; ?>
      </ul></div>
      <?php endif; ?>
    </div>
    <div class="footer-giant" aria-hidden="true">UPWARD</div>
    <?= content_social_links_html() ?>
    <?php endif; /* checkout mode */ ?>
    <div class="footer-fda">
      <p>&dagger;These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
      <p>Weight-loss statements apply to use as part of a diet and exercise program.</p>
      <p><b>WARNING:</b> Consult your physician before use if you are pregnant, nursing, have a medical condition, or are taking any medication. Keep out of the reach of children.</p>
    </div>
    <div class="fbot"><span>© <?= date('Y') ?> <?= esc($__companyName) ?>. All rights reserved.</span><span><a href="/m/legal.php?doc=returns" style="color:inherit">Refund policy</a> · <a href="/m/legal.php?doc=shipping" style="color:inherit">Shipping policy</a> · <a href="/m/legal.php?doc=terms" style="color:inherit">Terms of service</a> · <a href="/m/legal.php?doc=privacy" style="color:inherit">Privacy policy</a> · <a href="/m/legal.php?doc=prop65" style="color:inherit">Prop 65</a> · <a href="/m/contact.php" style="color:inherit">Contact</a> · <?php if (function_exists('geoip_loaded') && geoip_loaded()): ?><a href="https://db-ip.com" rel="noopener nofollow" style="color:inherit">IP geolocation by DB-IP</a> · <?php endif; ?><button type="button" class="linklike" onclick="try{document.cookie='upw_consent=;path=/;max-age=0';}catch(e){};location.reload();">Cookie preferences</button></span></div>
  </div>
</footer>
<?php if (($ACTIVE ?? '') !== 'home'): /* On a phone the link columns fold into one line each, closed, as Seed's and IM8's footers do
   (mobile build, 2026-12-07: they ran to about 1,500 px on every page). The links stay in the page; a tap on a heading
   opens its column. Built here from the same markup, so a computer, and a browser without scripts, show every column
   open as before. The home page keeps its footer as it is (an owner decision). Styles: upward.css section 34. */ ?>
<script>(function(){var fg=document.querySelector('footer .fg');if(!fg||!window.matchMedia)return;var mq=matchMedia('(max-width:600px)'),made=false;
function make(){if(made)return;made=true;[].forEach.call(fg.children,function(col,i){var h=col.querySelector(':scope>h4'),ul=col.querySelector(':scope>ul');if(!h||!ul)return;ul.id='fgList'+i;var b=document.createElement('button');b.type='button';b.className='fg-tog';b.setAttribute('aria-expanded','false');b.setAttribute('aria-controls',ul.id);while(h.firstChild)b.appendChild(h.firstChild);h.appendChild(b);col.classList.add('fg-col');b.addEventListener('click',function(){var o=col.classList.toggle('is-open');b.setAttribute('aria-expanded',o?'true':'false');});});}
function set(){if(mq.matches){make();fg.classList.add('fg-acc');}else fg.classList.remove('fg-acc');}set();if(mq.addEventListener)mq.addEventListener('change',set);})();</script>
<?php endif; ?>
<style>footer .footer-company{font-size:.84rem;margin-top:1rem;line-height:1.5}@media(min-width:981px){footer .fg.fg5{grid-template-columns:1.3fr 1fr 1fr 1fr 1fr}footer .fg.fg7{grid-template-columns:1.2fr repeat(6,1fr)}}@media(max-width:980px){footer .fg.fg7{grid-template-columns:1fr 1fr}}</style>

<?php if (storefront_enabled()): $__waNum = preg_replace('/[^0-9]/', '', company_setting('whatsapp')); $__bagCount = array_sum(array_map('intval', $_SESSION['mcart'] ?? [])); ?>
<?php if (!$__co): ?>
<!-- the chat widget: quick answers, a message to support, WhatsApp when a number is set -->
<button type="button" class="chat-fab" id="chatFab" aria-controls="chatPanel" aria-expanded="false"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span>Chat</span></button>
<div class="chat-panel" id="chatPanel" hidden role="dialog" aria-label="Chat with Upward">
  <div class="chat-head"><div><b>Questions? Ask us.</b><small>We reply within one business day.</small></div><button type="button" class="chat-x" id="chatX" aria-label="Close">&times;</button></div>
  <div class="chat-quick">
    <a href="/m/quiz.php">Find my bottle</a><a href="/m/legal.php?doc=shipping">Shipping</a><a href="/m/legal.php?doc=returns">Returns &amp; guarantee</a><a href="/m/order-status.php">Track my order</a><a href="/m/faq.php">FAQ</a>
    <?php if ($__waNum !== ''): ?><a class="chat-wa" href="https://wa.me/<?= esc($__waNum) ?>" target="_blank" rel="noopener">WhatsApp us</a><?php endif; ?>
  </div>
  <form id="chatForm" class="chat-form" novalidate>
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="topic" value="other">
    <div aria-hidden="true" style="position:absolute;left:-9999px"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <input type="text" name="name" placeholder="Your name" maxlength="100" required aria-label="Your name">
    <input type="email" name="email" placeholder="Email for our reply" maxlength="190" required aria-label="Email for our reply">
    <textarea name="message" rows="3" placeholder="How can we help?" maxlength="5000" required aria-label="Message"></textarea>
    <button class="btn" type="submit">Send</button>
    <p class="chat-msg" id="chatMsg" role="status" aria-live="polite"></p>
  </form>
</div>
<?php endif; /* checkout mode */ ?>
<!-- the bag drawer: opens on Add to bag, filled by /m/add.php?ajax=1 -->
<style>/* the drawer sits above the bottom menu bar (115), the chat button (120), the product page's sticky bar and the cookie notice (300), so nothing covers its total or its Checkout button (go-live audit 2026-11-12, #72) */
.bag-drawer:not(#_){z-index:400}
/* quantity control and Remove: 44px to tap (#75, #132) */
.bag-qty,.bag-main .bag-qty{display:inline-flex;align-items:center;gap:4px;margin-top:6px;color:var(--ink)}
.bag-qty b,.bag-main .bag-qty b{display:block;min-width:54px;text-align:center;font-weight:500;font-size:.9rem}
.bag-step,.bag-main .bag-step{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border:1px solid var(--line);border-radius:50%;background:#fff;color:var(--ink);font-size:1.25rem;line-height:1;text-decoration:none;cursor:pointer}
.bag-step.is-off,.bag-main .bag-step.is-off{opacity:.35;cursor:default}
.bag-qty-fixed{display:block;color:var(--muted);font-size:.84rem;margin-top:4px}
.bag-rm:not(#_){display:inline-flex;align-items:center;justify-content:flex-end;min-width:44px;min-height:44px}</style>
<div class="bag-drawer" id="bagDrawer" hidden><div class="bag-back" id="bagBack"></div><aside class="bag-panel" role="dialog" aria-modal="true" aria-label="Your bag"><div class="bag-body" id="bagBody"></div></aside></div>
<script>(function(){var d=document.getElementById('bagDrawer'),body=document.getElementById('bagBody'),back=document.getElementById('bagBack');if(!d||!body)return;
function open(){d.hidden=false;requestAnimationFrame(function(){d.classList.add('is-open');});document.body.classList.add('bag-open');var x=document.getElementById('bagX');if(x)x.focus();}
function close(){d.classList.remove('is-open');document.body.classList.remove('bag-open');setTimeout(function(){d.hidden=true;},260);}
function count(n){document.querySelectorAll('#cartCount').forEach(function(c){c.textContent=n;if(n>0)c.removeAttribute('data-zero');else c.setAttribute('data-zero','');});var b=document.querySelector('.mk-bottomnav a[href="/m/cart.php"] i');if(b)b.textContent=n;}
function load(url){var u=url+(url.indexOf('?')>-1?'&':'?')+'ajax=1';return fetch(u,{credentials:'same-origin',headers:{'Accept':'application/json'}}).then(function(r){if(!r.ok)throw new Error('bag');return r.json();}).then(function(j){body.innerHTML=j.html;count(j.count);open();/* AddToCart once, after the add succeeded, with what add.php says it added (none for a quantity change or a remove) */if(j.added&&window.upwEvent)try{upwEvent('AddToCart',j.added);}catch(e){}});}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href*="/m/add.php?"]');if(!a)return;var h=a.getAttribute('href')||'';if(/[?&](code|clearcode)=|[?&]subset=all/.test(h))return;/* a code, or "Buy one-time instead" at checkout: the page itself reloads */if(location.pathname==='/m/cart.php'&&!d.contains(a))return;/* on the bag page a change reloads the bag itself */if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;e.preventDefault();load(h).catch(function(){window.location.href=h;});},true);
var f=document.getElementById('buyForm');if(f)f.addEventListener('submit',function(e){e.preventDefault();var q=new URLSearchParams(new FormData(f)).toString();load('/m/add.php?'+q).catch(function(){f.submit();});});
d.addEventListener('click',function(e){if(e.target.id==='bagX'||e.target.id==='bagBack')close();});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!d.hidden)close();});
})();</script>
<?php if (!$__co): ?>
<nav class="mk-bottomnav" aria-label="Quick navigation">
  <a href="/m/index.php"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z"/></svg><span>Home</span></a>
  <a href="/m/shop.php"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span>Shop</span></a>
  <a href="/m/quiz.php"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.7M12 17h.01"/></svg><span>Find</span></a>
  <a href="/m/cart.php"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l1 13H5z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg><span>Bag</span><?= $__bagCount > 0 ? '<i>'.(int)$__bagCount.'</i>' : '' ?></a>
  <a href="<?= $cu ? '/m/account.php' : '/m/login.php' ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Account</span></a>
</nav>
<button type="button" class="totop" id="toTop" aria-label="Back to top" hidden><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
<?php endif; /* checkout mode */ ?>
<?php endif; ?>

<?php if (concierge_enabled()): ?><a class="fab" href="/m/index.php#concierge">✦ Ask Upward</a><?php endif; ?>

<script>
(function(){
  var h=document.querySelector('.hamb');
  if(h) h.addEventListener('click',function(){
    var n=document.querySelector('.nav'); if(!n)return;
    var open=n.classList.toggle('nav-open');
    h.setAttribute('aria-expanded',open?'true':'false');
  });

  /* chat widget */
  var cf=document.getElementById('chatFab'),cp=document.getElementById('chatPanel'),cx=document.getElementById('chatX');
  if(cf&&cp){
    var ct=function(o){ cp.hidden=!o; cf.setAttribute('aria-expanded',o?'true':'false'); if(o){ var f=cp.querySelector('input[name=name]'); if(f) setTimeout(function(){ f.focus(); },60); } };
    cf.addEventListener('click',function(){ ct(cp.hidden); }); if(cx) cx.addEventListener('click',function(){ ct(false); });
    /* "Chat with us" in the menu and "Ask us" under a product's questions open the same panel (on a phone the floating
       button is off every page but home) */
    document.addEventListener('click',function(e){ var j=e.target.closest&&e.target.closest('.js-chat'); if(!j) return; e.preventDefault(); if(window.upwMenuClose) window.upwMenuClose(); else { var up=document.getElementById('uhPanel'),um=document.getElementById('uhMenu'); if(up&&!up.hidden){ up.hidden=true; if(um) um.setAttribute('aria-expanded','false'); } } ct(true); });
    var frm=document.getElementById('chatForm');
    if(frm) frm.addEventListener('submit',function(e){ e.preventDefault(); var m=document.getElementById('chatMsg'); m.textContent='Sending…'; m.className='chat-msg';
      fetch('/m/chat.php',{method:'POST',body:new URLSearchParams(new FormData(frm))}).then(function(r){ return r.json(); })
        .then(function(d){ m.textContent=d.message||(d.ok?'Sent. We reply within one business day.':'Please check the form.'); m.className='chat-msg '+(d.ok?'ok':'err'); if(d.ok) frm.reset(); })
        .catch(function(){ m.textContent='Could not send. Email us instead.'; m.className='chat-msg err'; }); });
  }
  /* back to top */
  var tt=document.getElementById('toTop');
  if(tt){ window.addEventListener('scroll',function(){ tt.hidden=window.scrollY<700; },{passive:true}); tt.addEventListener('click',function(){ window.scrollTo({top:0,behavior:'smooth'}); }); }
  /* search suggestions */
  var sq=document.getElementById('mkq'),sg=document.getElementById('mkSuggest');
  if(sq&&sg){ sq.addEventListener('focus',function(){ sg.hidden=false; }); document.addEventListener('click',function(e){ if(!(e.target.closest&&e.target.closest('.mk-search,#uhSearchBtn'))) sg.hidden=true; });   /* the tap on the search icon that opens the box is not a tap outside it (it closed the suggestions as they opened) */ sq.addEventListener('keydown',function(e){ if(e.key==='Escape') sg.hidden=true; }); }

  /* Share buttons: the phone's share sheet where the browser has one, and Copy link everywhere. */
  document.querySelectorAll('.share-native').forEach(function(b){ if(navigator.share) b.hidden=false; });
  document.addEventListener('click',function(e){
    var n=e.target.closest&&e.target.closest('.share-native');
    if(n){ navigator.share({url:n.getAttribute('data-share-url'),text:n.getAttribute('data-share-text')}).catch(function(){}); return; }
    var c=e.target.closest&&e.target.closest('.share-copy'); if(!c) return;
    var text=c.getAttribute('data-copy-text'), label=c.textContent;
    var done=function(){ c.textContent='Copied'; setTimeout(function(){ c.textContent=label; },1600); };
    var legacy=function(){ var t=document.createElement('textarea'); t.value=text; t.style.position='fixed'; t.style.opacity='0'; document.body.appendChild(t); t.select(); var ok=false; try{ ok=document.execCommand('copy'); }catch(x){} document.body.removeChild(t); if(ok) done(); else { c.textContent='Press and hold to copy'; window.prompt('Copy this link:',text); c.textContent=label; } };
    if(navigator.clipboard&&window.isSecureContext){ navigator.clipboard.writeText(text).then(done,legacy); } else { legacy(); }
  });

  /* scroll-reveal animations */
  if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});},{threshold:.12,rootMargin:'0px 0px -40px 0px'});document.querySelectorAll('.reveal').forEach(function(el){io.observe(el);});}else{document.querySelectorAll('.reveal').forEach(function(el){el.classList.add('in');});}

  /* The retired hard-coded routine recommender was removed. Any future
     recommendation surface must use live catalog data and approved labels. */
})();
</script>

<?php if (storefront_enabled() && checkout_enabled() && promotions_enabled() && !$__co): ?>
<!-- Email-capture popup: shown only when commerce and promotions are approved. -->
<?php /* the box opens with the line photo cropped to a band round the six bottles (mobile build, 2026-12-07); the home
   page's box stays text only until the owner decides (an owner decision) */
$__bandFile = __DIR__.'/../assets/products/hero-group.webp';
$__band = (($ACTIVE ?? '') !== 'home' && is_file($__bandFile)) ? img_html('/m/assets/products/hero-group.webp?v='.(int)@filemtime($__bandFile), ['kind' => 'band', 'alt' => '', 'sizes' => '(max-width: 520px) calc(100vw - 40px), 460px', 'width' => 1380, 'height' => 755]) : ''; ?>
<div class="modal" id="leadModal" hidden>
  <div class="modal-card<?= $__band !== '' ? ' has-band' : '' ?>">
    <button class="modal-x" id="leadX" type="button" aria-label="Close">&times;</button>
    <?php if ($__band !== ''): ?><div class="modal-band"><?= $__band ?></div><?php endif; ?>
    <?php $__wo2 = function_exists('welcome_offer') ? welcome_offer() : null; ?>
    <div class="modal-eyebrow"><?= $__wo2 ? 'Before you go' : 'Stay close' ?></div>
    <h3 class="modal-h"><?= $__wo2 ? 'Get '.esc(welcome_offer_line($__wo2)).'.' : 'Routine tips, in your inbox.' ?></h3>
    <p class="modal-p"><?= $__wo2 ? 'Drop your email and the code arrives straight away.' : 'The occasional note on what is in the bottles. One click to stop.' ?></p>
    <form id="leadForm" class="modal-form"><label for="leadEmail" style="position:absolute;left:-9999px">Email</label><input id="leadEmail" type="email" placeholder="Enter your email" required><label style="display:flex;gap:.45rem;align-items:flex-start;font-size:.75rem;color:var(--gray)"><input id="leadConsent" type="checkbox" required> I agree to receive Upward marketing email.</label><button class="btn" type="submit">Subscribe</button></form>
    <div id="leadMsg" class="modal-msg"></div>
    <button class="modal-no" id="leadNo" type="button">No thanks</button>
  </div>
</div>
<div class="toast-wrap" id="toastWrap"></div>

<script>
(function(){
  /* email capture popup — timed + exit-intent, once per ~7 days */
  var m=document.getElementById('leadModal');
  /* the offer pill at the top of every page (and any .js-join link) opens this box: un-hide it AND add the class that makes it visible (go-live audit 2026-11-12, #20) */
  /* while the box is open the page behind it stays put (it scrolled under the box) */
  function lockPage(on){ document.documentElement.classList.toggle('modal-lock',on); }
  if(m){ document.addEventListener('click',function(e){ var j=e.target.closest&&e.target.closest('#joinPill,.js-join'); if(!j) return; e.preventDefault(); m.hidden=false; lockPage(true); requestAnimationFrame(function(){ m.classList.add('in'); }); var i=document.getElementById('leadEmail'); if(i) setTimeout(function(){ i.focus(); },80); }); }
  if(m){
    var KEY='upw_lead_seen';
    function seen(){try{var t=+localStorage.getItem(KEY);return t&&(Date.now()-t)<6048e5;}catch(e){return false;}}
    function mark(){try{localStorage.setItem(KEY,Date.now());}catch(e){}}
    function open(){ if(seen()) return; m.hidden=false; lockPage(true); requestAnimationFrame(function(){m.classList.add('in');}); }
    function close(){ m.classList.remove('in'); lockPage(false); setTimeout(function(){m.hidden=true;},250); mark(); }
    var t=0;   /* exit intent only: no popup while someone is still reading (the footer form is always there) */
    document.addEventListener('mouseout',function(e){ if(e.clientY<=0 && !e.relatedTarget && !seen()){ clearTimeout(t); open(); } });
    document.getElementById('leadX').onclick=close;
    document.getElementById('leadNo').onclick=close;
    m.addEventListener('click',function(e){ if(e.target===m) close(); });
    document.getElementById('leadForm').addEventListener('submit',function(e){ e.preventDefault();
      var em=document.getElementById('leadEmail').value, msg=document.getElementById('leadMsg');
      msg.textContent='…'; msg.className='modal-msg';
      fetch('/m/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,source:'popup',csrf:<?= json_encode(csrf_token()) ?>,marketing_consent:document.getElementById('leadConsent').checked?1:0})})
        .then(function(r){return r.json();})
        .then(function(d){ if(d.ok){ msg.innerHTML='✓ '+d.message; msg.className='modal-msg ok'; mark(); try{ if(window.upwEvent) upwEvent('Lead',{source:'popup'}); }catch(_){ } setTimeout(close,2400);} else { msg.textContent=d.error||'Something went wrong.'; msg.className='modal-msg err'; } })
        .catch(function(){ msg.textContent='Network error. Please try again.'; msg.className='modal-msg err'; });
    });
  }
})();
</script>
<?php endif; ?>

<!-- Cookie consent — gates analytics/ads until accepted (GDPR/CCPA) -->
<?php /* A browser that sends the Global Privacy Control signal has already said no (the privacy policy promises to honor
   it, and analytics_consent_granted() and events.js treat it as declined), so it is not offered an Accept button at
   all: the notice says analytics and ads stay off, and OK records that. The header decides on the server; a browser
   that reports navigator.globalPrivacyControl without the header gets the same notice from the script below. */
$__gpc = function_exists('analytics_gpc_signal') ? analytics_gpc_signal() : trim((string)($_SERVER['HTTP_SEC_GPC'] ?? '')) === '1'; ?>
<div id="cookieBar" hidden data-gpc="<?= $__gpc ? '1' : '0' ?>" style="position:fixed;left:0;right:0;bottom:0;z-index:300;background:var(--ink,#2a2018);color:#eee;padding:14px 18px;display:flex;gap:14px;align-items:center;justify-content:center;flex-wrap:wrap;font-size:.84rem;box-shadow:0 -8px 30px rgba(0,0,0,.28)">
  <span id="ckAsk" style="max-width:660px"<?= $__gpc ? ' hidden' : '' ?>>We use essential cookies to run the store. Analytics and ads load only with your consent. See our <a href="/m/legal.php?doc=privacy" style="color:var(--gold,#dca63f);font-weight:600">Privacy Policy</a>.</span>
  <span id="ckGpc" style="max-width:660px"<?= $__gpc ? '' : ' hidden' ?>>Your browser sends a Global Privacy Control signal, so analytics and ads stay off here. The store uses only the essential cookies it needs to run. See our <a href="/m/legal.php?doc=privacy" style="color:var(--gold,#dca63f);font-weight:600">Privacy Policy</a>.</span>
  <span style="display:flex;gap:.5rem;flex-shrink:0">
    <?php if ($__gpc): ?>
    <button type="button" id="ckGpcOk" class="btn btn-out" style="border-color:#777;color:#eee;padding:.5rem 1rem">OK</button>
    <?php else: ?>
    <button type="button" id="ckDecline" class="btn btn-out" style="border-color:#777;color:#eee;padding:.5rem 1rem">Decline</button>
    <button type="button" id="ckAccept" class="btn btn-teal" style="padding:.5rem 1.1rem">Accept all</button>
    <?php endif; ?>
  </span>
</div>
<script>
(function(){
  function getC(n){return (document.cookie.match('(^|;)\\s*'+n+'\\s*=\\s*([^;]+)')||[])[2];}
  function setC(n,v){document.cookie=n+'='+v+';path=/;max-age=31536000;samesite=lax';}
  var bar=document.getElementById('cookieBar');
  /* Global Privacy Control: the header (the server already left Accept out) or the browser's own flag. Either way there
     is no Accept to press, and an earlier Accept no longer counts (events.js and the server ignore it too). */
  var gpc=false; try{ gpc=(bar&&bar.getAttribute('data-gpc')==='1')||navigator.globalPrivacyControl===true; }catch(e){}
  var a=document.getElementById('ckAccept'), d=document.getElementById('ckDecline'), ok=document.getElementById('ckGpcOk');
  if(gpc && bar && a){
    var ask=document.getElementById('ckAsk'), note=document.getElementById('ckGpc');
    if(ask) ask.hidden=true; if(note) note.hidden=false;
    a.parentNode.removeChild(a); a=null;
    if(d){ d.textContent='OK'; ok=d; d=null; }
  }
  /* --ck-h is the notice's height while it is open (0 when closed): on a phone the buy bar and the chat button sit on top of it (upward.css) */
  function ckH(){ if(bar) document.documentElement.style.setProperty('--ck-h',(bar.hidden?0:bar.offsetHeight)+'px'); }
  var choice=getC('upw_consent');
  if(bar && (!choice || (gpc && choice==='accepted'))) bar.hidden=false;
  ckH(); window.addEventListener('resize',ckH);
  function done(v){ setC('upw_consent',v); if(bar) bar.hidden=true; ckH(); if(v==='accepted') location.reload(); }
  if(a) a.onclick=function(){done('accepted');};
  if(d) d.onclick=function(){done('declined');};
  if(ok) ok.onclick=function(){done('declined');};
  /* footer email signup: explicit consent, same endpoint as the popup */
  var fl=document.getElementById('footLead');
  if(fl) fl.addEventListener('submit',function(e){ e.preventDefault();
    var em=document.getElementById('footLeadEmail').value.trim(), ok=document.getElementById('footLeadConsent').checked, msg=document.getElementById('footLeadMsg');
    if(!em){ msg.textContent='Enter your email address.'; msg.className='err'; return; }
    if(!ok){ msg.textContent='Check the box to confirm you want Upward email.'; msg.className='err'; return; }
    msg.textContent='…'; msg.className='';
    fetch('/m/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,source:'footer',csrf:<?= json_encode(csrf_token()) ?>,marketing_consent:1})})
      .then(function(r){return r.json();})
      .then(function(d){ if(d.ok){ msg.textContent=d.message||'You are in.'; msg.className='ok'; fl.reset(); try{ if(window.upwEvent) upwEvent('Lead',{source:'footer'}); }catch(_){ } } else { msg.textContent=d.error||'Something went wrong. Please try again.'; msg.className='err'; } })
      .catch(function(){ msg.textContent='Something went wrong. Please try again.'; msg.className='err'; });
  });
  /* AddToCart is sent by the bag drawer once the add has succeeded (above), or by the next page after a plain add
     (track_pending_events_script() below), never on the click itself. */
})();
</script>
<?php /* events a redirect left for this page: an add to the bag without the drawer, a new account (inc/track_php.php) */
if (function_exists('track_pending_events_script')) echo track_pending_events_script(); ?>
<?php /* Click a picture to see it large (owner, 1 December 2026): any product photo, the pack picture, an ingredient
   photo, and the Supplement Facts panel open in an enlarged view. A picture that is already a link or a button keeps
   doing what it did. Closes with the X, a click outside, or Esc. A picture larger than the screen opens to fit and a
   tap shows it at full size, to move round with a finger or pinch (mobile build, 2026-12-06); the flyer and the
   Supplement Facts (data-detail) open at full size, since their small print cannot be read fitted to a phone. The
   largest copy of the picture is opened (data-zoom), not the small one the page drew. */ ?>
<dialog class="zoomx" id="zoomBox" aria-label="Enlarged view"><button type="button" class="zoomx-x" aria-label="Close">&times;</button><div class="zoomx-in" id="zoomIn"></div><p class="zoomx-hint" id="zoomHint" hidden></p></dialog>
<script>
(function(){
  var box=document.getElementById('zoomBox'), inn=document.getElementById('zoomIn'), hint=document.getElementById('zoomHint');
  if(!box||!inn||!box.showModal) return;
  function target(t){
    if(!t||!t.closest||t.closest('dialog')) return null;
    var panel=t.closest('.sf'); if(panel) return panel;                       /* the Supplement Facts panel */
    if(t.tagName!=='IMG') return null;
    if(t.closest('a,button,label,summary,[data-photo],.chat-panel,#bagDrawer,.mk-bottomnav')) return null;   /* it already does something */
    var r=t.getBoundingClientRect(); if(r.width<110||r.height<110) return null;   /* icons and small marks stay as they are */
    return t;
  }
  function say(t){ if(!hint) return; hint.textContent=t; hint.hidden=!t; }
  /* full size: the picture at its own width, at most 1200 px and on a phone about two and a half screens across (small
     print reads at 15-16 px), the box scrolled so the point tapped stays in view. The Supplement Facts are drawn so
     their panel (10% to 68% across every facts picture) spans the screen: each ingredient beside its amount, read
     without moving sideways (at two and a half screens the amounts were off to the right). */
  function wide(c){
    if(c.getAttribute('data-detail')==='facts') return Math.min(c.naturalWidth,Math.round(inn.clientWidth/0.615));
    return Math.min(c.naturalWidth,1200,Math.max(820,Math.round(window.innerWidth*2.3)));
  }
  function full(c,on,fx,fy){
    inn.classList.toggle('is-full',on); c.classList.toggle('can-zoom',!on);
    if(on){ c.style.width=wide(c)+'px'; inn.scrollLeft=Math.max(0,fx*c.offsetWidth-inn.clientWidth/2); inn.scrollTop=Math.max(0,fy*c.offsetHeight-inn.clientHeight/2); say(verb+' to fit'); }
    else { c.style.width=''; say(verb+' to zoom'); }
  }
  function zoomable(c){ return wide(c)>c.getBoundingClientRect().width*1.25; }
  var verb=(window.matchMedia&&matchMedia('(hover:hover)').matches)?'Click':'Tap';
  function show(z){
    inn.innerHTML=''; inn.classList.remove('is-full'); inn.scrollTop=0; inn.scrollLeft=0; say(''); var c;
    if(z.tagName==='IMG'){
      c=new Image(); c.alt=z.alt||'';
      var detail=z.getAttribute('data-detail')||''; if(detail) c.setAttribute('data-detail',detail);
      c.addEventListener('load',function(){ if(!zoomable(c)) return; if(detail) full(c,true,detail==='facts'?0.39:0.25,0); else full(c,false); });
      c.src=z.getAttribute('data-zoom')||z.currentSrc||z.src;
    }
    else { c=z.cloneNode(true); c.removeAttribute('id'); c.classList.remove('zoomx-can'); c.classList.add('zoomx-panel'); }
    inn.appendChild(c); box.showModal();
  }
  document.addEventListener('click',function(e){ var z=target(e.target); if(!z) return; e.preventDefault(); show(z); });
  document.addEventListener('keydown',function(e){ if((e.key==='Enter'||e.key===' ')&&e.target&&e.target.classList&&e.target.classList.contains('zoomx-can')){ e.preventDefault(); show(e.target); } });
  box.addEventListener('click',function(e){
    var t=e.target;
    if(t.tagName==='IMG'&&(inn.classList.contains('is-full')||t.classList.contains('can-zoom'))){   /* tap: full size, tap again: fit */
      var r=t.getBoundingClientRect(); full(t,!inn.classList.contains('is-full'),(e.clientX-r.left)/Math.max(1,r.width),(e.clientY-r.top)/Math.max(1,r.height)); return;
    }
    if(t===box||t===inn||t.tagName==='IMG'||(t.closest&&t.closest('.zoomx-x'))) box.close();
  });
  /* what can be enlarged shows the zoom cursor and can be reached with the keyboard */
  function mark(){ var all=document.querySelectorAll('img,.sf'); for(var i=0;i<all.length;i++){ var el=all[i]; if(el.classList.contains('zoomx-can')) continue; if(target(el)===el){ el.classList.add('zoomx-can'); el.setAttribute('tabindex','0'); if(!el.getAttribute('title')) el.setAttribute('title','Click to enlarge'); } } }
  mark(); window.addEventListener('load',mark); document.addEventListener('toggle',mark,true);
})();
</script>
</body>
</html>
