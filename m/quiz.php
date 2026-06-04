<?php
require __DIR__.'/inc/auth.php';                 // session + db/esc/money + csrf + $GOAL_*
require_once __DIR__.'/inc/quiz_engine.php';      // quiz_recommend()
@include_once __DIR__.'/inc/mailer.php';          // queue_welcome() (optional)

/* ----------------------------------------------------------------------------
   POST handler: email captured FIRST, then we compute + store the routine.
   Responds JSON (the quiz is fetch-driven, no reload). State-changing => CSRF.
---------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  @ini_set('display_errors', 0);

  if (!csrf_ok($_POST['csrf'] ?? '')) { echo json_encode(['ok'=>false,'error'=>'Your session expired — please refresh and try again.']); exit; }

  $email = strtolower(trim($_POST['email'] ?? ''));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['ok'=>false,'error'=>'Please enter a valid email address.']); exit; }

  $answers = [
    'goal'   => preg_replace('/[^a-z]/', '', strtolower($_POST['goal']   ?? 'reset')),
    'format' => preg_replace('/[^a-z]/', '', strtolower($_POST['format'] ?? 'either')),
    'pace'   => preg_replace('/[^a-z]/', '', strtolower($_POST['pace']   ?? '')),
    'commit' => preg_replace('/[^a-z]/', '', strtolower($_POST['commit'] ?? '')),
  ];

  $l = db();
  if ($l) {
    /* Lead capture — same shape/code as lead.php so the welcome flow + dashboards stay consistent. */
    @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_leads (
      id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL,
      source VARCHAR(60) DEFAULT 'popup', code VARCHAR(40) DEFAULT 'WELCOME10',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_consent (
      id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NULL, channel VARCHAR(10) NULL,
      source VARCHAR(80) NULL, consented TINYINT DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $st = mysqli_prepare($l, "INSERT INTO m_leads (email, source, code) VALUES (?, 'quiz', 'WELCOME10')
                              ON DUPLICATE KEY UPDATE source = VALUES(source)");
    if ($st) { mysqli_stmt_bind_param($st, 's', $email); @mysqli_stmt_execute($st); }

    $ch = 'email'; $src = 'quiz';
    $st = mysqli_prepare($l, "INSERT INTO m_consent (email, channel, source, consented) VALUES (?, ?, ?, 1)");
    if ($st) { mysqli_stmt_bind_param($st, 'sss', $email, $ch, $src); @mysqli_stmt_execute($st); }
  }

  $_SESSION['m_lead_email'] = $email;                 // powers abandoned-cart + known_email()
  if (function_exists('queue_welcome')) @queue_welcome($email, '', 'quiz');

  /* Compute recommendation and stash it (so a refresh of the results URL still works). */
  $rec = quiz_recommend($answers, $GOAL_KW, $GOAL_LABELS);
  $primaryId = $rec['primary'] ? (int)$rec['primary']['product_id'] : 0;
  $bundleId  = $rec['bundle']  ? (int)$rec['bundle']['product_id']  : 0;
  $_SESSION['quiz_rec'] = ['answers'=>$answers, 'primary'=>$primaryId, 'bundle'=>$bundleId, 'ts'=>time()];

  $ids = array_values(array_filter([$primaryId, $bundleId]));

  $payload = ['ok'=>true, 'code'=>'WELCOME10', 'goal'=>$rec['goal'], 'label'=>$rec['label'],
              'addIds'=>implode(',', $ids), 'primary'=>null, 'bundle'=>null];

  if ($rec['primary']) {
    $p = $rec['primary'];
    $payload['primary'] = ['id'=>$primaryId, 'name'=>$p['product_name'], 'price'=>money($p['price']),
                           'img'=>pphoto($p), 'why'=>$rec['why_primary'], 'url'=>'/m/product.php?id='.$primaryId];
  }
  if ($rec['bundle']) {
    $b = $rec['bundle'];
    $payload['bundle'] = ['id'=>$bundleId, 'name'=>$b['product_name'], 'price'=>money($b['price']),
                          'img'=>pphoto($b), 'why'=>$rec['why_bundle'], 'url'=>'/m/product.php?id='.$bundleId];
  }
  echo json_encode($payload);
  exit;
}

/* ----------------------------------------------------------------------------
   GET: render the quiz page.
---------------------------------------------------------------------------- */
$PTITLE = 'Find My Routine — 60-Second Quiz';
$ACTIVE = '';
require __DIR__.'/inc/header.php';

/* Steps the goal choices come straight from $GOAL_LABELS (single source of truth). */
$goalIcons = ['weight'=>'&#9878;','energy'=>'&#9889;','gut'=>'&#127793;','sleep'=>'&#127769;','joints'=>'&#129460;','immunity'=>'&#128737;','focus'=>'&#127919;','reset'=>'&#128260;'];
?>
<section class="quiz-hero">
  <div class="wrap">
    <div class="eyebrow light">The 60-second routine finder</div>
    <h1 class="h2 light">Tell us your goal.<br>Get an honest, personal routine.</h1>
    <p class="quiz-sub">No hype, no guesswork — just a couple of quick questions, then one focused pick (and a complete-routine alternative) matched to what you actually need. Plus <b>10% off</b> your first order.</p>
  </div>
</section>

<section class="quiz-stage">
  <div class="wrap-narrow">

    <!-- progress -->
    <div class="quiz-prog" aria-hidden="true">
      <div class="quiz-prog-bar"><span id="qProgFill"></span></div>
      <div class="quiz-prog-meta"><span id="qProgStep">Step 1</span><span id="qProgPct">0%</span></div>
    </div>

    <form id="quizForm" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="goal"   id="qGoal"   value="">
      <input type="hidden" name="format" id="qFormat" value="">
      <input type="hidden" name="pace"   id="qPace"   value="">
      <input type="hidden" name="commit" id="qCommit" value="">

      <!-- STEP 1 — primary goal -->
      <div class="qstep is-active" data-step="1" data-key="goal">
        <div class="qstep-head"><span class="qkicker">Question 1 of 4</span><h2 class="qq">What is your #1 wellness goal right now?</h2><p class="qhelp">Pick the one that matters most today — we will build around it.</p></div>
        <div class="qopts qopts-grid">
          <?php foreach ($GOAL_LABELS as $key => $label): ?>
            <button type="button" class="qopt" data-val="<?= esc($key) ?>">
              <span class="qopt-ic"><?= $goalIcons[$key] ?? '&#10022;' ?></span>
              <span class="qopt-t"><?= esc($label) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- STEP 2 — format preference -->
      <div class="qstep" data-step="2" data-key="format">
        <div class="qstep-head"><span class="qkicker">Question 2 of 4</span><h2 class="qq">How do you like to take your daily wellness?</h2><p class="qhelp">We will favor the format you actually enjoy — consistency is what works.</p></div>
        <div class="qopts qopts-3">
          <button type="button" class="qopt" data-val="capsules"><span class="qopt-ic">&#128138;</span><span class="qopt-t">Capsules</span><span class="qopt-d">Simple, no taste, fast.</span></button>
          <button type="button" class="qopt" data-val="gummies"><span class="qopt-ic">&#127811;</span><span class="qopt-t">Gummies &amp; mixes</span><span class="qopt-d">Tasty, easy to remember.</span></button>
          <button type="button" class="qopt" data-val="either"><span class="qopt-ic">&#129309;</span><span class="qopt-t">Either is fine</span><span class="qopt-d">Just give me what works.</span></button>
        </div>
      </div>

      <!-- STEP 3 — lifestyle: daily pace -->
      <div class="qstep" data-step="3" data-key="pace">
        <div class="qstep-head"><span class="qkicker">Question 3 of 4</span><h2 class="qq">How would you describe your typical day?</h2><p class="qhelp">This helps us read what your routine needs to keep up with.</p></div>
        <div class="qopts qopts-3">
          <button type="button" class="qopt" data-val="onthego"><span class="qopt-ic">&#127939;</span><span class="qopt-t">On the go</span><span class="qopt-d">Busy, always moving.</span></button>
          <button type="button" class="qopt" data-val="balanced"><span class="qopt-ic">&#9878;</span><span class="qopt-t">Pretty balanced</span><span class="qopt-d">Steady, with some stress.</span></button>
          <button type="button" class="qopt" data-val="recharge"><span class="qopt-ic">&#128164;</span><span class="qopt-t">Running on empty</span><span class="qopt-d">Wiped out, need a lift.</span></button>
        </div>
      </div>

      <!-- STEP 4 — lifestyle: commitment / simplicity -->
      <div class="qstep" data-step="4" data-key="commit">
        <div class="qstep-head"><span class="qkicker">Question 4 of 4</span><h2 class="qq">How do you like to start something new?</h2><p class="qhelp">There is no wrong answer — honest is the whole point.</p></div>
        <div class="qopts qopts-3">
          <button type="button" class="qopt" data-val="simple"><span class="qopt-ic">&#127793;</span><span class="qopt-t">Keep it simple</span><span class="qopt-d">One focused product first.</span></button>
          <button type="button" class="qopt" data-val="allin"><span class="qopt-ic">&#128640;</span><span class="qopt-t">Go all in</span><span class="qopt-d">A complete routine, please.</span></button>
          <button type="button" class="qopt" data-val="notsure"><span class="qopt-ic">&#129300;</span><span class="qopt-t">Not sure yet</span><span class="qopt-d">Help me decide honestly.</span></button>
        </div>
      </div>

      <!-- STEP 5 — email gate (captured BEFORE results) -->
      <div class="qstep" data-step="5" data-key="email">
        <div class="qstep-head"><span class="qkicker">Last step</span><h2 class="qq">Where should we send your routine?</h2><p class="qhelp">Enter your email to unlock your personalized match — and we will drop <b>10% off</b> your first order in there too.</p></div>
        <div class="qemail-card">
          <label class="qemail-label" for="qEmail">Your email address</label>
          <div class="qemail-row">
            <input type="email" id="qEmail" name="email" placeholder="you@example.com" required inputmode="email" autocomplete="email">
            <button type="submit" class="btn btn-clay" id="qSubmit">Reveal my routine &rarr;</button>
          </div>
          <div id="qErr" class="qemail-err" role="alert" hidden></div>
          <p class="qemail-fine">By continuing you agree to receive helpful emails from Upward. No spam — unsubscribe anytime.</p>
        </div>
      </div>

      <!-- nav -->
      <div class="qnav">
        <button type="button" class="qback" id="qBack" hidden>&larr; Back</button>
        <span class="qnav-hint" id="qHint">Choose an option to continue</span>
      </div>
    </form>

    <!-- RESULTS (revealed after email) -->
    <div class="quiz-result" id="quizResult" hidden>
      <div class="qr-head">
        <div class="eyebrow">Your honest match</div>
        <h2 class="qr-title" id="qrTitle">Here is your routine</h2>
        <p class="qr-lede" id="qrLede"></p>
        <div class="qr-code">Your code: <b>WELCOME10</b> &middot; 10% off your first order</div>
      </div>

      <div class="qr-grid">
        <!-- primary -->
        <article class="qr-card qr-primary" id="qrPrimary" hidden>
          <div class="qr-flag">Start here</div>
          <a class="qr-pic" id="qrPriLink" href="#"><img id="qrPriImg" src="" alt="" loading="lazy"></a>
          <div class="qr-body">
            <h3 id="qrPriName"></h3>
            <div class="qr-price" id="qrPriPrice"></div>
            <p class="qr-why"><b>Why this:</b> <span id="qrPriWhy"></span></p>
            <a class="btn btn-teal qr-cta" id="qrPriBtn" href="#">View product</a>
          </div>
        </article>

        <!-- bundle alternative -->
        <article class="qr-card qr-bundle" id="qrBundle" hidden>
          <div class="qr-flag qr-flag-alt">Complete routine</div>
          <a class="qr-pic" id="qrBunLink" href="#"><img id="qrBunImg" src="" alt="" loading="lazy"></a>
          <div class="qr-body">
            <h3 id="qrBunName"></h3>
            <div class="qr-price" id="qrBunPrice"></div>
            <p class="qr-why"><b>Why this:</b> <span id="qrBunWhy"></span></p>
            <a class="btn btn-out qr-cta" id="qrBunBtn" href="#">View bundle</a>
          </div>
        </article>
      </div>

      <div class="qr-foot">
        <a class="btn btn-clay qr-add" id="qrAdd" href="#">Add my routine to bag</a>
        <a class="btn btn-out" href="/m/shop.php">Browse everything</a>
      </div>
      <p class="qr-trust">Every pick is matched only to what you told us, third-party tested, and backed by a 30-day money-back guarantee. If the honest answer is "start small," that is exactly what we will say.</p>
    </div>

    <p class="quiz-disc">&dagger; These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease. This quiz is for general wellness only and is not medical advice.</p>
  </div>
</section>

<script>
(function(){
  var form   = document.getElementById('quizForm');
  if(!form) return;
  var steps  = Array.prototype.slice.call(form.querySelectorAll('.qstep'));
  var total  = steps.length;                 // includes the email step
  var idx    = 0;
  var fills   = {goal:'qGoal', format:'qFormat', pace:'qPace', commit:'qCommit'};
  var started = false;

  var fill   = document.getElementById('qProgFill');
  var pStep  = document.getElementById('qProgStep');
  var pPct   = document.getElementById('qProgPct');
  var back   = document.getElementById('qBack');
  var hint   = document.getElementById('qHint');
  var errBox = document.getElementById('qErr');

  function track(ev, props){
    try{ if(typeof window.upwEvent==='function') window.upwEvent(ev, props||{}); }catch(e){}
    try{ if(typeof window.upwTrack==='function') window.upwTrack(ev, props||{}); }catch(e){}
  }

  function paint(){
    steps.forEach(function(s,i){ s.classList.toggle('is-active', i===idx); });
    var pct = Math.round((idx/(total-1))*100);
    fill.style.width = pct + '%';
    pStep.textContent = (idx>=total-1) ? 'Final step' : ('Step ' + (idx+1) + ' of ' + total);
    pPct.textContent = pct + '%';
    back.hidden = (idx===0);
    var key = steps[idx].getAttribute('data-key');
    hint.textContent = (key==='email') ? 'Enter your email to see your match' : 'Choose an option to continue';
    var active = steps[idx];
    var focusable = active.querySelector('input, button.qopt');
    if(focusable && key==='email') setTimeout(function(){ focusable.focus(); }, 60);
    active.scrollIntoView({behavior:'smooth', block:'center'});
  }

  function go(n){
    if(n<0 || n>total-1) return;
    if(!started){ started=true; track('QuizStart', {}); }
    idx = n; paint();
  }

  // option select -> store + auto-advance
  steps.forEach(function(step){
    var key = step.getAttribute('data-key');
    if(!fills[key]) return; // email step handled separately
    step.querySelectorAll('.qopt').forEach(function(btn){
      btn.addEventListener('click', function(){
        step.querySelectorAll('.qopt').forEach(function(b){ b.classList.remove('sel'); });
        btn.classList.add('sel');
        document.getElementById(fills[key]).value = btn.getAttribute('data-val');
        track('QuizStep', {step:key, value:btn.getAttribute('data-val')});
        setTimeout(function(){ go(idx+1); }, 230);
      });
    });
  });

  back.addEventListener('click', function(){ go(idx-1); });

  // ---- submit: capture email FIRST, then reveal results ----
  form.addEventListener('submit', function(e){
    e.preventDefault();
    errBox.hidden = true; errBox.textContent = '';
    var emailEl = document.getElementById('qEmail');
    var email = (emailEl.value||'').trim();
    if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)){
      errBox.textContent = 'Please enter a valid email address so we can send your routine.'; errBox.hidden = false; emailEl.focus(); return;
    }
    var btn = document.getElementById('qSubmit');
    btn.disabled = true; btn.textContent = 'Finding your match…';

    var data = new FormData(form);
    fetch('/m/quiz.php', {method:'POST', body:new URLSearchParams(data)})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if(!d || !d.ok){
          errBox.textContent = (d && d.error) ? d.error : 'Something went wrong — please try again.'; errBox.hidden = false;
          btn.disabled = false; btn.textContent = 'Reveal my routine →'; return;
        }
        track('QuizComplete', {goal:d.goal});
        reveal(d);
      })
      .catch(function(){
        errBox.textContent = 'Network error — please try again.'; errBox.hidden = false;
        btn.disabled = false; btn.textContent = 'Reveal my routine →';
      });
  });

  function setCard(prefix, item, linkIds){
    var card = document.getElementById(prefix.card);
    if(!item){ card.hidden = true; return; }
    card.hidden = false;
    document.getElementById(prefix.name).textContent  = item.name;
    document.getElementById(prefix.price).textContent = item.price;
    document.getElementById(prefix.why).textContent   = item.why;
    var img = document.getElementById(prefix.img); img.src = item.img; img.alt = item.name;
    document.getElementById(prefix.link).href = item.url;
    document.getElementById(prefix.btn).href  = item.url;
  }

  function reveal(d){
    // hide the quiz form, show results
    var prog = document.querySelector('.quiz-prog'); if(prog) prog.style.display='none';
    form.style.display = 'none';
    var res = document.getElementById('quizResult');
    res.hidden = false;

    document.getElementById('qrTitle').textContent = 'Your ' + (d.label || 'wellness') + ' routine';
    document.getElementById('qrLede').textContent  = 'Based on what you told us, here is the most honest place to start — one focused pick, plus a complete-routine option if you would rather go all in.';

    setCard({card:'qrPrimary', name:'qrPriName', price:'qrPriPrice', why:'qrPriWhy', img:'qrPriImg', link:'qrPriLink', btn:'qrPriBtn'}, d.primary);
    setCard({card:'qrBundle',  name:'qrBunName', price:'qrBunPrice', why:'qrBunWhy', img:'qrBunImg', link:'qrBunLink', btn:'qrBunBtn'}, d.bundle);

    var add = document.getElementById('qrAdd');
    if(d.addIds){ add.href = '/m/add.php?ids=' + d.addIds; add.hidden = false; }
    else { add.hidden = true; }

    res.scrollIntoView({behavior:'smooth', block:'start'});
  }

  paint(); // initial
})();
</script>
<?php require __DIR__.'/inc/footer.php'; ?>
