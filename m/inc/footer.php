<footer>
  <div class="wrap">
    <div class="fg">
      <div>
        <div class="logo" style="color:#fff;margin-bottom:.6rem"><span class="sq" style="background:var(--clay)">&#9650;</span>UPWARD</div>
        <p class="footer-tag">A full supplement collection designed to make everyday wellness easier to choose and easier to keep.</p>
        <a class="footer-start" href="/m/index.php#bestsellers">Shop the product range <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div><h4>Shop</h4><ul>
        <li><a href="/m/shop.php">All products</a></li>
        <li><a href="/m/index.php#bestsellers">Bestsellers</a></li>
        <li><a href="/m/bundles.php">Targeted bundles</a></li>
        <li><a href="/m/index.php#formats">Capsules, gummies &amp; powders</a></li>
      </ul></div>
      <div><h4>Shop by goal</h4><ul>
        <li><a href="/m/index.php#goals">Daily foundations</a></li>
        <li><a href="/m/index.php#goals">Energy &amp; hydration</a></li>
        <li><a href="/m/index.php#goals">Focus</a></li>
        <li><a href="/m/index.php#goals">Joints &amp; mobility</a></li>
        <li><a href="/m/index.php#goals">Weight &amp; habits</a></li>
      </ul></div>
      <div><h4>Programs &amp; brand</h4><ul>
        <li><a href="/m/challenges.php">Free accountability challenge</a></li>
        <li><a href="/m/challenge-results.php">Community results</a></li>
        <li><a href="/m/story.php">Our Story</a></li>
        <?php @include_once __DIR__.'/partners.php'; if (function_exists('partner_program_enabled') && partner_program_enabled()): ?><li><a href="/m/refer.php">Approved partners</a></li><?php endif; ?>
        <?php if ($cu): ?><li><a href="<?= storefront_enabled()?'/m/account.php':'/m/challenge.php' ?>">My account</a></li><?php else: ?><li><a href="/m/challenge-access.php">Create free account</a></li><?php endif; ?>
        <li><a href="/m/business-login.php">Distributor Business Center</a></li>
        <li><a href="/m/legal.php?doc=shipping">Shipping</a></li>
        <li><a href="/m/legal.php?doc=returns">Returns</a></li>
      </ul></div>
    </div>
    <div class="fbot"><span>© <?= date('Y') ?> Upward Biotechnology International. All rights reserved. <span style="opacity:.7">*Not evaluated by the FDA.</span></span><span><a href="/m/legal.php?doc=privacy" style="color:inherit">Privacy</a> · <a href="/m/legal.php?doc=terms" style="color:inherit">Terms</a> · <a href="/m/legal.php?doc=shipping" style="color:inherit">Shipping</a> · <a href="/m/legal.php?doc=returns" style="color:inherit">Returns</a> · <a href="#" onclick="try{document.cookie='upw_consent=;path=/;max-age=0';}catch(e){};location.reload();return false;" style="color:inherit;opacity:.85">Cookie preferences</a></span></div>
  </div>
</footer>

<?php if (concierge_enabled()): ?><a class="fab" href="/m/index.php#concierge">✦ Ask Upward</a><?php endif; ?>

<script>
(function(){
  var h=document.querySelector('.hamb');
  if(h) h.addEventListener('click',function(){
    var n=document.querySelector('.nav'); if(!n)return;
    var open=n.classList.toggle('nav-open');
    h.setAttribute('aria-expanded',open?'true':'false');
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
    <div class="modal-eyebrow">Welcome to Upward</div>
    <h3 class="modal-h">Get Upward email</h3>
    <p class="modal-p">Choose occasional Upward news, routine guidance, and approved offers. Unsubscribe anytime.</p>
    <form id="leadForm" class="modal-form"><input id="leadEmail" type="email" placeholder="Enter your email" required><label style="display:flex;gap:.45rem;align-items:flex-start;font-size:.75rem;color:var(--gray)"><input id="leadConsent" type="checkbox" required> I agree to receive Upward marketing email.</label><button class="btn btn-clay" type="submit">Subscribe</button></form>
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
    var t=setTimeout(open,6500);
    document.addEventListener('mouseout',function(e){ if(e.clientY<=0 && !e.relatedTarget && !seen()){ clearTimeout(t); open(); } });
    document.getElementById('leadX').onclick=close;
    document.getElementById('leadNo').onclick=close;
    m.addEventListener('click',function(e){ if(e.target===m) close(); });
    document.getElementById('leadForm').addEventListener('submit',function(e){ e.preventDefault();
      var em=document.getElementById('leadEmail').value, msg=document.getElementById('leadMsg');
      msg.textContent='…'; msg.className='modal-msg';
      fetch('/m/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,source:'popup',marketing_consent:document.getElementById('leadConsent').checked?1:0})})
        .then(function(r){return r.json();})
        .then(function(d){ if(d.ok){ msg.innerHTML='✓ '+d.message; msg.className='modal-msg ok'; mark(); setTimeout(close,2400);} else { msg.textContent=d.error||'Something went wrong.'; msg.className='modal-msg err'; } })
        .catch(function(){ msg.textContent='Network error — please try again.'; msg.className='modal-msg err'; });
    });
  }
  /* social-proof toasts — OFF by default; opt-in only via window.UPW_SOCIALPROOF===true (these names/orders are illustrative, not real transactions) */
  var wrap=document.getElementById('toastWrap');
  if(wrap && window.UPW_SOCIALPROOF===true){
    var people=['Sarah in TX','Marcus in FL','Aisha in NY','Diego in CA','Emma in WA','Joel in GA','Priya in NJ','Ben in CO','Lena in IL'];
    var prods=['Thrive Advance Multivitamin','PB-30 Probiotics','Therma-Slim','Onfire with MCT','30-Day RESET Bundle','Restore Joint Care','Se-Rene Adaptogen'];
    function r(a){return a[Math.floor(Math.random()*a.length)];}
    function pop(){ var el=document.createElement('div'); el.className='toast';
      el.innerHTML='<div class="t-ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#15573e" stroke-width="2"><path d="M3 4h2l2 12h10l2-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg></div><div><b>'+r(people)+'</b> just ordered<br><span>'+r(prods)+' · '+(Math.floor(Math.random()*40)+2)+' min ago</span></div>';
      wrap.appendChild(el); requestAnimationFrame(function(){el.classList.add('in');});
      setTimeout(function(){el.classList.remove('in'); setTimeout(function(){el.remove();},420);},4800); }
    setTimeout(function(){ pop(); setInterval(pop,13000); }, 9000);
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
  /* AddToCart analytics event — fire when an add-to-bag link is clicked */
  document.addEventListener('click',function(e){ var el=e.target.closest&&e.target.closest('a[href*="/m/add.php?id="]'); if(el){ try{ if(window.upwTrack) upwTrack('AddToCart',{}); if(window.upwEvent) upwEvent('AddToCart',{}); }catch(_){ } } });
})();
</script>
</body>
</html>
