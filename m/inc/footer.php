<footer>
  <div class="wrap">
    <div class="fg">
      <div>
        <div class="logo" style="color:#fff;margin-bottom:.6rem"><span class="sq" style="background:var(--teal)">▲</span>UPWARD</div>
        <p class="footer-tag">Whole-body wellness, crafted with real doses and an honest AI concierge — because you deserve to know exactly what you're taking, and why.</p>
      </div>
      <div><h4>Shop</h4><ul>
        <li><a href="/m/shop.php">All Products</a></li>
        <li><a href="/m/shop.php?goal=weight">Weight Loss</a></li>
        <li><a href="/m/shop.php?goal=energy">Energy</a></li>
        <li><a href="/m/shop.php?goal=gut">Gut Health</a></li>
        <li><a href="/m/bundles.php">Bundles</a></li>
      </ul></div>
      <div><h4>Company</h4><ul>
        <li><a href="/m/story.php">Our Story</a></li>
        <li><a href="/m/refer.php">Refer &amp; Earn</a></li>
        <li><a href="/m/index.php#concierge">Find My Routine</a></li>
        <li><a href="#">The Science</a></li>
        <li><a href="#">Contact</a></li>
      </ul></div>
      <div><h4>Account</h4><ul>
        <li><a href="/login.php">Sign In</a></li>
        <li><a href="/register.php">Become a Member</a></li>
        <li><a href="/m/cart.php">Cart</a></li>
        <li><a href="#">SmartShip</a></li>
      </ul></div>
    </div>
    <div class="fbot"><span>© <?= date('Y') ?> Upward Biotechnology International. All rights reserved.</span><span>Privacy · Terms · Shipping · Returns</span></div>
  </div>
</footer>

<a class="fab" href="/m/index.php#concierge">✦ Ask Upward</a>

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
   return '<div class="hd"><div class="sub">Your honest routine</div><p>'+understanding(goals)+'</p></div><div class="bd"><div class="cg-recos">'+cards+'</div><div class="cg-why"><b>Why you can trust this:</b> every pick is matched to what you told us, third-party tested, and backed by a 30-day money-back guarantee. If a cheaper option or "you don\'t need this yet" is the honest answer — that\'s what we\'ll say.</div><div class="cg-foot"><div class="tot">Routine total: '+money(tot)+' <small style="font-weight:600;color:var(--gray)">· earns '+pts+' pts</small></div><div class="cg-actions"><a class="btn btn-teal" href="/m/add.php?ids='+ids+'">Add routine to bag</a><a class="btn btn-out" href="/m/shop.php">Browse all</a></div></div></div>';}
  function show(goals){var r=document.getElementById('cgResult');r.hidden=false;r.innerHTML='<div class="loader"><span class="dot"></span><span class="dot"></span><span class="dot"></span> Reading what you told us…</div>';r.scrollIntoView({behavior:'smooth',block:'center'});setTimeout(function(){r.innerHTML=render(goals);},800);}
  document.getElementById('chips').addEventListener('click',function(e){var g=e.target.getAttribute('data-goal');if(g){var bs=document.querySelectorAll('.chips button');for(var i=0;i<bs.length;i++)bs[i].classList.remove('on');e.target.classList.add('on');show([g]);}});
  document.getElementById('cgForm').addEventListener('submit',function(e){e.preventDefault();show(detect(document.getElementById('cgInput').value));});
})();
</script>
</body>
</html>
