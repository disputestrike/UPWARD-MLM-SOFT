<footer>
  <div class="wrap">
    <div class="fg">
      <div>
        <div class="logo" style="color:#fff;margin-bottom:.6rem"><span class="sq" style="background:var(--teal)">▲</span>UPWARD</div>
        <p class="footer-tag">Straightforward daily wellness with clear ingredients, practical guidance, and customer support.</p>
      </div>
      <div><h4>Shop</h4><ul>
        <li><a href="/m/collection.php?line=capsules">Capsules</a></li>
        <li><a href="/m/collection.php?line=gummies">Gummies</a></li>
        <li><a href="/m/collection.php?line=skincare">Skincare</a></li>
        <li><a href="/m/collection.php?line=shysh">SHYSH Bodywear</a></li>
        <li><a href="/m/bundles.php">Bundles</a></li>
      </ul></div>
      <div><h4>Company</h4><ul>
        <li><a href="/m/story.php">Our Story</a></li>
        <?php @include_once __DIR__.'/partners.php'; if (function_exists('partner_program_enabled') && partner_program_enabled()): ?><li><a href="/m/refer.php">Approved partners</a></li><?php endif; ?>
        <?php if (concierge_enabled()): ?><li><a href="/m/quiz.php">Find your product</a></li><?php endif; ?>
        <?php if (concierge_enabled()): ?><li><a href="/m/index.php#concierge">Find My Routine</a></li><?php endif; ?>
        <li><a href="/m/story.php">Contact</a></li>
      </ul></div>
      <?php if (storefront_enabled()): ?><div><h4>Account</h4><ul>
        <li><a href="/m/login.php">Sign In</a></li>
        <li><a href="/m/register.php">Become a Member</a></li>
        <li><a href="/m/cart.php">Cart</a></li>
        <?php if (subscriptions_enabled()): ?><li><a href="/m/subscription.php">Subscriptions</a></li><?php endif; ?>
      </ul></div><?php else: ?><div><h4>Explore</h4><ul>
        <li><a href="/m/shop.php">All Products</a></li>
        <li><a href="/m/story.php">Our Story</a></li>
        <li><a href="/m/collection.php?line=capsules">Explore Capsules</a></li>
      </ul></div><?php endif; ?>
    </div>
    <div class="fbot"><span>© <?= date('Y') ?> Upward Biotechnology International. All rights reserved. <span style="opacity:.7">*Not evaluated by the FDA.</span></span><span><a href="/m/legal.php?doc=privacy" style="color:inherit">Privacy</a> · <a href="/m/legal.php?doc=terms" style="color:inherit">Terms</a> · <a href="/m/legal.php?doc=shipping" style="color:inherit">Shipping</a> · <a href="/m/legal.php?doc=returns" style="color:inherit">Returns</a> · <a href="#" onclick="try{document.cookie='upw_consent=;path=/;max-age=0';}catch(e){};location.reload();return false;" style="color:inherit;opacity:.85">Cookie preferences</a></span></div>
  </div>
</footer>

<?php if (concierge_enabled()): ?><a class="fab" href="/m/index.php#concierge">✦ Ask Upward</a><?php endif; ?>

<script>
(function(){
  var h=document.querySelector('.hamb');
  if(h) h.addEventListener('click',function(){var n=document.querySelector('.nav');var v=getComputedStyle(n).display==='none';n.style.cssText=v?'display:flex;flex-direction:column;position:absolute;top:70px;left:0;right:0;background:#fff;padding:16px 24px;gap:.6rem;border-bottom:1px solid var(--line)':'display:none';});

  /* scroll-reveal animations */
  if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});},{threshold:.12,rootMargin:'0px 0px -40px 0px'});document.querySelectorAll('.reveal').forEach(function(el){io.observe(el);});}else{document.querySelectorAll('.reveal').forEach(function(el){el.classList.add('in');});}

  /* ----- AI concierge engine: only runs on pages that have the concierge section ----- */
  if(!document.getElementById('chips')) return;
  var CATALOG=[
   {id:5,nm:"Therma-Slim Weight Loss",price:59.95,pts:25,goals:["weight"],why:"Thermogenic support to slim down without the crash."},
   {id:7,nm:"Onfire with MCT",price:69.90,pts:30,goals:["weight","energy"],why:"Clean MCT fuel for steady energy and fat metabolism."},
   {id:3,nm:"Max Detox and Cleanse",price:35.78,pts:15,goals:["gut","reset","weight"],why:"A gentle daily reset to cut bloat and reset your system."},
   {id:6,nm:"PB-30 Probiotics Complete",price:69.90,pts:30,goals:["gut","immunity"],why:"30 billion CFU to rebuild gut balance and ease bloating."},
   {id:10,nm:"Thrive Advance Multivitamin",price:79.90,pts:40,goals:["energy","immunity","reset"],why:"Your daily foundation — fills the gaps that drain energy & immunity."},
   {id:4,nm:"Restore Complete Joint Care",price:59.90,pts:25,goals:["joints"],why:"Rebuilds and cushions joints for everyday mobility."},
   {id:9,nm:"Sygnal Pain Management",price:69.90,pts:30,goals:["joints"],why:"Targets the inflammation behind aches and stiffness."},
   {id:8,nm:"Se-Rene Adaptogen Complex",price:69.90,pts:30,goals:["sleep","focus"],why:"Adaptogens to lower stress, sharpen focus, and improve sleep."},
   {id:31,nm:"CellifeIQ",price:18,pts:15,goals:["energy","focus"],why:"Cellular energy + clarity for the afternoon slump."},
   {id:35,nm:"Innergy Mix",price:23,pts:15,goals:["energy"],why:"A clean daily energy mix — no jitters, no crash."},
   {id:14,nm:"30-Day RESET Bundle",price:255.48,pts:110,goals:["reset","weight","gut"],why:"The complete 30-day system to detox, restore and recharge."}
  ];
  var GT={energy:"low on energy and want clean fuel without the afternoon crash",weight:"working on managing your weight and feeling lighter",gut:"dealing with bloating or digestion that's off",sleep:"stressed or not sleeping the way you'd like",joints:"dealing with joint discomfort or stiffness",immunity:"wanting to keep your immune system strong",focus:"looking for sharper focus and mental clarity",reset:"ready for a full reset and a fresh start"};
  var KW={energy:["tired","energy","fatigue","exhaust","afternoon","sluggish","crash","wake"],weight:["weight","fat","slim","lose","pounds","belly","lighter"],gut:["bloat","gut","digest","stomach","gas","bowel","ibs"],sleep:["sleep","stress","anxious","calm","insomnia","relax","cortisol","rest"],joints:["joint","knee","pain","ache","stiff","mobility","inflam","back"],immunity:["immune","sick","cold","flu","defense"],focus:["focus","brain","concentrate","foggy","clarity","memory","sharp"],reset:["detox","cleanse","reset","restart","kickstart"]};
  function detect(t){t=(t||"").toLowerCase();var h=[];for(var g in KW){if(KW[g].some(function(k){return t.indexOf(k)>=0;}))h.push(g);}return h;}
  function money(n){return "$"+n.toFixed(2);}
  function recommend(goals){if(!goals.length)goals=["reset"];var s=CATALOG.map(function(p){return {p:p,n:p.goals.filter(function(g){return goals.indexOf(g)>=0;}).length};}).filter(function(x){return x.n>0;});s.sort(function(a,b){return b.n-a.n||a.p.price-b.p.price;});var r=s.slice(0,3).map(function(x){return x.p;});return r.length?r:[CATALOG[4]];}
  function understanding(goals){if(!goals.length)return "Let's start with a clean reset and build from there.";return "It sounds like you're "+goals.slice(0,2).map(function(g){return GT[g];}).join(", and ")+". Here's an honest routine for exactly that — nothing you don't need.";}
  function render(goals){var picks=recommend(goals);var tot=picks.reduce(function(s,p){return s+p.price;},0),pts=picks.reduce(function(s,p){return s+p.pts;},0);
   var cards=picks.map(function(p){return '<a class="reco" href="/m/product.php?id='+p.id+'"><div class="rk"></div><div class="nm">'+p.nm+'</div><div class="why">'+p.why+'</div><div class="pr">'+money(p.price)+' <small>· '+p.pts+' pts</small></div></a>';}).join("");
   var ids=picks.map(function(p){return p.id;}).join(",");
   return '<div class="hd"><div class="sub">Your honest routine</div><p>'+understanding(goals)+'</p></div><div class="bd"><div class="cg-recos">'+cards+'</div><div class="cg-why"><b>How this was selected:</b> every pick is matched to what you told us. Review each product label and ask a health professional when appropriate. If a cheaper option or "you don\'t need this yet" is the honest answer — that\'s what we\'ll say.</div><div class="cg-foot"><div class="tot">Routine total: '+money(tot)+' <small style="font-weight:600;color:var(--gray)">· earns '+pts+' pts</small></div><div class="cg-actions"><a class="btn btn-teal" href="/m/add.php?ids='+ids+'">Add routine to bag</a><a class="btn btn-out" href="/m/shop.php">Browse all</a></div></div></div>';}
  function show(goals){var r=document.getElementById('cgResult');r.hidden=false;r.innerHTML='<div class="loader"><span class="dot"></span><span class="dot"></span><span class="dot"></span> Reading what you told us…</div>';r.scrollIntoView({behavior:'smooth',block:'center'});setTimeout(function(){r.innerHTML=render(goals);},800);}
  document.getElementById('chips').addEventListener('click',function(e){var g=e.target.getAttribute('data-goal');if(g){var bs=document.querySelectorAll('.chips button');for(var i=0;i<bs.length;i++)bs[i].classList.remove('on');e.target.classList.add('on');show([g]);}});
  document.getElementById('cgForm').addEventListener('submit',function(e){e.preventDefault();show(detect(document.getElementById('cgInput').value));});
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
