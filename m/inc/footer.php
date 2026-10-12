<?php
/* Company name, address and the "Help" links come from admin Site settings (m/inc/content.php). */
require_once __DIR__.'/content.php';
require_once __DIR__.'/packs.php';
$__companyName = company_setting('legal_name');
$__companyAddress = company_setting('address');
$__footerLinks = content_footer_links();
$__newsCount = function_exists('content_news_published_count') ? content_news_published_count() : null;
?>
<footer>
  <div class="wrap">
    <?php if (storefront_enabled()): ?>
    <form class="fsignup" id="footLead" novalidate>
      <div><b>Routine tips and news by email</b><span>Occasional, useful, and one click to stop.</span></div>
      <div class="fsignup-f">
        <input type="email" id="footLeadEmail" placeholder="Your email" autocomplete="email" aria-label="Your email" required>
        <button class="btn" type="submit">Subscribe</button>
        <label><input type="checkbox" id="footLeadConsent"> I agree to receive Upward marketing email.</label>
        <p id="footLeadMsg" role="status" aria-live="polite"></p>
      </div>
    </form>
    <?php endif; ?>
    <div class="fg fg6">
      <div>
        <div class="logo" style="margin-bottom:.6rem"><svg class="sunburst" viewBox="0 0 40 40" aria-hidden="true"><g stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="20" y1="3.5" x2="20" y2="9"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(45 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(90 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(135 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(180 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(225 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(270 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(315 20 20)"/></g><circle cx="20" cy="20" r="5.6" fill="currentColor"/></svg><span class="wordmark" style="color:var(--ink);letter-spacing:0;text-transform:none;font-size:1.4rem">Upward</span></div>
        <p class="footer-tag">Focused supplements, one job each. The whole label beside the price, one standard in every country.</p>
        <a class="footer-start" href="/m/index.php#bestsellers">Shop the line <span aria-hidden="true">&rarr;</span></a>
        <p class="footer-company"><?= esc($__companyName) ?><?php if ($__companyAddress !== ''): ?><br><?= esc($__companyAddress) ?><?php endif; ?></p>
      </div>
      <div><h4>Shop</h4><ul>
        <li><a href="/m/shop.php">All products</a></li>
        <li><a href="/m/index.php#bestsellers">The line</a></li>
        <?php if (packs_on_sale()): ?><li><a href="/m/bundles.php">Packs</a></li><?php endif; ?>
        <li><a href="/m/ingredients.php">Ingredients</a></li>
        <li><a href="/m/learn.php">Learn</a></li>
        <li><a href="/m/quality.php">Quality &amp; lab reports</a></li>
        <li><a href="/m/reviews.php">Customer reviews</a></li>
        <li><a href="/m/account.php">Track my order</a></li>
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
        <?php if ($__newsCount === null || $__newsCount > 0): ?><li><a href="/m/news.php">News</a></li><?php endif; ?>
        <?php @include_once __DIR__.'/partners.php'; if (function_exists('partner_program_enabled') && partner_program_enabled()): ?><li><a href="/m/refer.php">Approved partners</a></li><?php endif; ?>
        <?php if ($cu): ?><li><a href="<?= storefront_enabled()?'/m/account.php':'/m/challenge.php' ?>">My account</a></li><?php else: ?><li><a href="/m/challenge-access.php">Create free account</a></li><?php endif; ?>
        <li><a href="/m/brand-partners.php">Become a Brand Partner</a></li>
        <li><a href="/m/income-disclosure.php">Income disclosure</a></li>
        <li><a href="/m/business-login.php">Brand Partner Business Center</a></li>
      </ul></div>
      <?php if ($__footerLinks): ?>
      <div><h4>Help</h4><ul>
        <?php foreach ($__footerLinks as $__link): ?>
        <li><a href="<?= esc($__link['url']) ?>"><?= esc($__link['label']) ?></a></li>
        <?php endforeach; ?>
      </ul></div>
      <?php endif; ?>
    </div>
    <?php $__pickCountries = countries_all(true); $__pickCurrent = country_current(); $__pickPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    if (count($__pickCountries) > 1): /* Where prices are shown for; set from location or sign-in, changeable here. */ ?>
    <form class="mk-ship-to country-pick" method="get" action="<?= esc($__pickPath) ?>">
      <?php foreach ($_GET as $__k => $__v) { if (!is_string($__k) || !is_string($__v) || in_array($__k, ['shop_country','ref'], true)) continue; ?><input type="hidden" name="<?= esc($__k) ?>" value="<?= esc($__v) ?>"><?php } ?>
      <label for="shopCountry">Prices for</label>
      <select id="shopCountry" name="shop_country" onchange="this.form.submit()">
        <?php foreach ($__pickCountries as $__c): ?><option value="<?= esc($__c['country_code']) ?>"<?= $__c['country_code'] === $__pickCurrent['country_code'] ? ' selected' : '' ?>><?= esc($__c['name'].' ('.$__c['currency'].')') ?></option><?php endforeach; ?>
      </select>
      <noscript><button type="submit">Go</button></noscript>
    </form>
    <?php endif; ?>
    <div class="footer-giant" aria-hidden="true">UPWARD</div>
    <p class="footer-fda">*These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>
    <div class="fbot"><span>© <?= date('Y') ?> <?= esc($__companyName) ?>. All rights reserved.</span><span><a href="/m/legal.php?doc=privacy" style="color:inherit">Privacy</a> · <a href="/m/legal.php?doc=terms" style="color:inherit">Terms</a> · <button type="button" class="linklike" onclick="try{document.cookie='upw_consent=;path=/;max-age=0';}catch(e){};location.reload();">Cookie preferences</button></span></div>
  </div>
</footer>
<style>footer .footer-company{font-size:.84rem;margin-top:1rem;line-height:1.5}@media(min-width:981px){footer .fg.fg5{grid-template-columns:1.3fr 1fr 1fr 1fr 1fr}}</style>

<?php if (concierge_enabled()): ?><a class="fab" href="/m/index.php#concierge">✦ Ask Upward</a><?php endif; ?>

<script>
(function(){
  var h=document.querySelector('.hamb');
  if(h) h.addEventListener('click',function(){
    var n=document.querySelector('.nav'); if(!n)return;
    var open=n.classList.toggle('nav-open');
    h.setAttribute('aria-expanded',open?'true':'false');
  });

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

<?php if (storefront_enabled() && checkout_enabled() && promotions_enabled()): ?>
<!-- Email-capture popup: shown only when commerce and promotions are approved. -->
<div class="modal" id="leadModal" hidden>
  <div class="modal-card">
    <button class="modal-x" id="leadX" type="button" aria-label="Close">&times;</button>
    <div class="modal-eyebrow">Before you go</div>
    <h3 class="modal-h">Get routine tips and news</h3>
    <p class="modal-p">A few emails a month. Unsubscribe with one click.</p>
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
  if(m){
    var KEY='upw_lead_seen';
    function seen(){try{var t=+localStorage.getItem(KEY);return t&&(Date.now()-t)<6048e5;}catch(e){return false;}}
    function mark(){try{localStorage.setItem(KEY,Date.now());}catch(e){}}
    function open(){ if(seen()) return; m.hidden=false; requestAnimationFrame(function(){m.classList.add('in');}); }
    function close(){ m.classList.remove('in'); setTimeout(function(){m.hidden=true;},250); mark(); }
    var t=0;   /* exit intent only: no popup while someone is still reading (the footer form is always there) */
    document.addEventListener('mouseout',function(e){ if(e.clientY<=0 && !e.relatedTarget && !seen()){ clearTimeout(t); open(); } });
    document.getElementById('leadX').onclick=close;
    document.getElementById('leadNo').onclick=close;
    m.addEventListener('click',function(e){ if(e.target===m) close(); });
    document.getElementById('leadForm').addEventListener('submit',function(e){ e.preventDefault();
      var em=document.getElementById('leadEmail').value, msg=document.getElementById('leadMsg');
      msg.textContent='…'; msg.className='modal-msg';
      fetch('/m/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,source:'popup',marketing_consent:document.getElementById('leadConsent').checked?1:0})})
        .then(function(r){return r.json();})
        .then(function(d){ if(d.ok){ msg.innerHTML='✓ '+d.message; msg.className='modal-msg ok'; mark(); try{ if(window.upwEvent) upwEvent('Lead',{source:'popup'}); }catch(_){ } setTimeout(close,2400);} else { msg.textContent=d.error||'Something went wrong.'; msg.className='modal-msg err'; } })
        .catch(function(){ msg.textContent='Network error — please try again.'; msg.className='modal-msg err'; });
    });
  }
})();
</script>
<?php endif; ?>

<!-- Cookie consent — gates analytics/ads until accepted (GDPR/CCPA) -->
<div id="cookieBar" hidden style="position:fixed;left:0;right:0;bottom:0;z-index:300;background:var(--ink,#2a2018);color:#eee;padding:14px 18px;display:flex;gap:14px;align-items:center;justify-content:center;flex-wrap:wrap;font-size:.84rem;box-shadow:0 -8px 30px rgba(0,0,0,.28)">
  <span style="max-width:660px">We use essential cookies to run the store and — only with your consent — analytics &amp; ads. See our <a href="/m/legal.php?doc=privacy" style="color:var(--gold,#dca63f);font-weight:600">Privacy Policy</a>.</span>
  <span style="display:flex;gap:.5rem;flex-shrink:0">
    <button type="button" id="ckDecline" class="btn btn-out" style="border-color:#777;color:#eee;padding:.5rem 1rem">Decline</button>
    <button type="button" id="ckAccept" class="btn btn-teal" style="padding:.5rem 1.1rem">Accept all</button>
  </span>
</div>
<script>
(function(){
  function getC(n){return (document.cookie.match('(^|;)\\s*'+n+'\\s*=\\s*([^;]+)')||[])[2];}
  function setC(n,v){document.cookie=n+'='+v+';path=/;max-age=31536000;samesite=lax';}
  var bar=document.getElementById('cookieBar');
  if(bar && !getC('upw_consent')) bar.hidden=false;
  function done(v){ setC('upw_consent',v); if(bar) bar.hidden=true; if(v==='accepted') location.reload(); }
  var a=document.getElementById('ckAccept'), d=document.getElementById('ckDecline');
  if(a) a.onclick=function(){done('accepted');};
  if(d) d.onclick=function(){done('declined');};
  /* footer email signup: explicit consent, same endpoint as the popup */
  var fl=document.getElementById('footLead');
  if(fl) fl.addEventListener('submit',function(e){ e.preventDefault();
    var em=document.getElementById('footLeadEmail').value.trim(), ok=document.getElementById('footLeadConsent').checked, msg=document.getElementById('footLeadMsg');
    if(!em){ msg.textContent='Enter your email address.'; msg.className='err'; return; }
    if(!ok){ msg.textContent='Tick the box to confirm you want Upward email.'; msg.className='err'; return; }
    msg.textContent='…'; msg.className='';
    fetch('/m/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,source:'footer',marketing_consent:1})})
      .then(function(r){return r.json();})
      .then(function(d){ if(d.ok){ msg.textContent='Thanks. You are subscribed.'; msg.className='ok'; fl.reset(); try{ if(window.upwEvent) upwEvent('Lead',{source:'footer'}); }catch(_){ } } else { msg.textContent=d.error||'Something went wrong. Please try again.'; msg.className='err'; } })
      .catch(function(){ msg.textContent='Something went wrong. Please try again.'; msg.className='err'; });
  });
  /* AddToCart analytics event — fire when an add-to-bag link is clicked or the product form submits */
  document.addEventListener('click',function(e){ var el=e.target.closest&&e.target.closest('a[href*="/m/add.php?id="]'); if(el){ try{ if(window.upwEvent) upwEvent('AddToCart',{}); }catch(_){ } } });
  document.addEventListener('submit',function(e){ if(e.target&&e.target.id==='buyForm'){ try{ if(window.upwEvent) upwEvent('AddToCart',{}); }catch(_){ } } });
})();
</script>
</body>
</html>
