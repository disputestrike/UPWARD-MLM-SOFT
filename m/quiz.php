<?php
require_once __DIR__.'/inc/auth.php';                 // session + db/esc/money + csrf + $GOAL_*
public_storefront_guard();
require_once __DIR__.'/inc/quiz_engine.php';      // questions, match, objection answer, record
@include_once __DIR__.'/inc/mailer.php';          // queue_welcome(), consent_record(), crm_sync_contact()

/* ----------------------------------------------------------------------------
   POST: the email is captured first, then the match is computed, kept and returned as JSON.
   Seven answers come in; each is reduced to a known option key before anything is stored.
---------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  @ini_set('display_errors', 0);

  if (!csrf_ok($_POST['csrf'] ?? '')) { echo json_encode(['ok'=>false,'error'=>'Your session expired. Please refresh and try again.']); exit; }

  $email = strtolower(trim($_POST['email'] ?? ''));
  $skip = !empty($_POST['skip']);          /* the result without an email: nothing is stored against a person */
  if (!$skip && !filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['ok'=>false,'error'=>'Please enter a valid email address, or skip to see your routine.']); exit; }
  if ($skip) $email = '';
  if (function_exists('rate_limit') && !rate_limit(rate_key('quiz_submit'), 12, 3600)) { echo json_encode(['ok'=>false,'error'=>'Too many tries. Please come back in a little while.']); exit; }

  $answers = quiz_clean($_POST);
  if ($answers['goal'] === '') { echo json_encode(['ok'=>false,'error'=>'Pick what is bothering you most first.']); exit; }

  $l = db();
  if ($l && $email !== '') {
    $attr = function_exists('attribution') ? attribution() : [];
    $aSource = substr((string)($attr['source'] ?? ''), 0, 120); $aMedium = substr((string)($attr['medium'] ?? ''), 0, 120); $aCampaign = substr((string)($attr['campaign'] ?? ''), 0, 120);
    $aRef = substr((string)($attr['referrer'] ?? ''), 0, 300); $aLanding = substr((string)($attr['landing'] ?? ''), 0, 200);
    $st = mysqli_prepare($l, "INSERT INTO m_leads (email,source,code,utm_source,utm_medium,utm_campaign,referrer,landing,created_at,updated_at)
      VALUES (?,'quiz','',?,?,?,?,?,NOW(),NOW())
      ON DUPLICATE KEY UPDATE source=VALUES(source),updated_at=NOW()");
    if ($st) {
      mysqli_stmt_bind_param($st, 'ssssss', $email, $aSource, $aMedium, $aCampaign, $aRef, $aLanding);
      /* a new address (1 row inserted) also gets the first touch's ad click ids, as it gets the UTM columns */
      if (@mysqli_stmt_execute($st) && mysqli_stmt_affected_rows($st) === 1) { attribution_save_click_ids($l, 'm_leads', 'email', $email, $attr); attribution_save_lead_content($l, $email, $attr); }
    }
  }

  /* Sending the email is the opt-in: the step says so under the button. Skipping records nothing about the person. */
  $marketing = $email !== '';
  if ($email !== '') {
    $_SESSION['m_lead_email'] = $email;                 // powers abandoned-cart + known_email()
    if (function_exists('consent_record')) @consent_record($email, true, 'quiz');
    if (function_exists('snapshot_cart_if_known')) @snapshot_cart_if_known($email);   /* a bag already filled is saved for this address now */
    if (function_exists('crm_sync_contact')) @crm_sync_contact($email, '', 'quiz', 'lead');
    if (function_exists('queue_welcome')) @queue_welcome($email, '', 'quiz');
  }
  $offer = (function_exists('welcome_offer') && $email !== '') ? welcome_offer() : null;

  $rec = quiz_recommend($answers);
  $objection = quiz_objection_answer($answers['objection'], $rec);
  $primaryId = $rec['primary'] ? (int)$rec['primary']['product_id'] : 0;
  $pairId = $rec['pair'] ? (int)$rec['pair']['product_id'] : 0;
  $_SESSION['quiz_rec'] = ['answers'=>$answers, 'primary'=>$primaryId, 'pair'=>$pairId, 'ts'=>time()];
  quiz_store($email, $answers, $rec, $marketing);

  $showPair = $answers['start'] !== 'one' && $pairId > 0;
  $ids = array_values(array_filter([$primaryId, $showPair ? $pairId : 0]));
  $detail = quiz_answer_label('detail', $answers['detail'], $answers['goal']);
  $outcome = quiz_answer_label('outcome', $answers['outcome']);
  $want = quiz_outcome_phrase($answers['outcome']);
  $echo = 'You told us '.quiz_problems()[$answers['goal']]['echo'].quiz_detail_clause($answers['goal'], $answers['detail']).'.'
        .($want !== '' ? ' In 30 days you want '.$want.'.' : '').' One bottle is built for exactly that.';
  /* a bottle whose label sets a short program is not a thirty-day routine: the line gives the problem and the label's schedule */
  if (!empty($rec['program'])) $echo = 'You told us '.quiz_problems()[$answers['goal']]['echo'].'. One bottle is built for that, as a short program. '.program_rule($rec['program']);
  /* one card builder for both bottles: picture, price, per-day price, label claims, printed doses, the reason, the links */
  $card = static function (array $p, string $why) use ($rec): array {
    $id = (int)$p['product_id']; $sku = facts_sku($p); $f = $sku !== '' ? supplement_facts($sku) : null;
    $doses = $f ? product_doses($sku, 3) : [];
    $entry = product_lineup_entry($p); $slug = (string)($entry['slug'] ?? '');
    $unit = price_unit($p, 'retail');   /* the visitor's own country and currency */
    $facts = $slug !== '' && is_file(__DIR__.'/assets/products/'.$slug.'-facts.jpg') ? '/m/assets/products/'.$slug.'-facts.jpg' : '';
    return ['id'=>$id, 'name'=>$p['product_name'], 'price'=>money_in((float)$unit['local'], (string)$unit['currency']),
            'per_day'=>($f && function_exists('price_per_day')) ? price_per_day((float)$unit['local'], $f, (string)$unit['currency']) : '',
            'img'=>pphoto($p), 'facts_img'=>$facts, 'doses'=>$doses, 'claims'=>$f ? array_values(array_filter((array)($f['claims'] ?? []))) : [],
            'why'=>$why, 'url'=>'/m/product.php?id='.$id, 'add'=>'/m/add.php?id='.$id];
  };

  /* 'lead' is true only when an email was given: the page sends a Lead event for that and for nothing else */
  $payload = ['ok'=>true, 'lead'=>$email !== '', 'goal'=>$rec['goal'], 'label'=>$rec['label'], 'echo'=>$echo, 'program'=>!empty($rec['program']), 'objection'=>$answers['objection'],
              'code'=>$offer ? strtoupper((string)$offer['code']) : '', 'percent'=>$offer ? (int)$offer['value'] : 0,
              'objection_h'=>$objection[0], 'objection_p'=>$objection[1], 'saving'=>$rec['saving'], 'money_back'=>$rec['money_back'],
              'learn'=>$rec['learn'] ? ['title'=>$rec['learn']['title'], 'url'=>learn_url($rec['learn']['slug'])] : null,
              'addIds'=>implode(',', $ids), 'primary'=>null, 'pair'=>null];
  if ($rec['primary']) {
    $payload['primary'] = $card($rec['primary'], $rec['why_primary']);
  } elseif ($rec['entry']) {
    $payload['unavailable'] = $rec['entry']['name'].' is not on sale right now. Browse the shop for what is.';
  }
  if ($showPair) $payload['pair'] = $card($rec['pair'], $rec['why_pair']);
  echo json_encode($payload);
  exit;
}

/* ----------------------------------------------------------------------------
   GET: the page.
---------------------------------------------------------------------------- */
$PTITLE = 'Find my routine: the 60-second quiz';
$PDESC = 'Seven questions about what is bothering you, when it shows and what you want in 30 days. One bottle is built for it; we show you the printed doses and the guide to read.';
$ACTIVE = '';
require_once __DIR__.'/inc/header.php';
$questions = quiz_questions();
$details = quiz_details();
$countQ = count($questions);
?>
<section class="quiz-hero">
  <div class="wrap">
    <div class="eyebrow light">60 seconds &middot; 7 questions</div>
    <h1 class="h2 light">Stop guessing.<br>Get the one bottle built for you.</h1>
    <p class="quiz-sub">Tell us what's bothering you. We match it to one bottle, show you the printed dose, and answer the thing that stopped you last time.</p>
  </div>
</section>

<section class="quiz-stage">
  <div class="wrap-narrow">

    <!-- progress -->
    <div class="quiz-prog" aria-hidden="true">
      <div class="quiz-prog-bar"><span id="qProgFill"></span></div>
      <div class="quiz-prog-meta"><span id="qProgStep">Question 1 of <?= $countQ ?></span><span id="qProgPct">0%</span></div>
    </div>

    <form id="quizForm" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <?php foreach ($questions as $q): ?><input type="hidden" name="<?= esc($q['key']) ?>" id="qv-<?= esc($q['key']) ?>" value=""><?php endforeach; ?>

      <?php $n = 0; foreach ($questions as $q): $n++; ?>
        <?php if (!empty($q['branch'])): ?>
          <?php foreach ($details as $goal => $opts): ?>
          <div class="qstep" data-key="<?= esc($q['key']) ?>" data-for="<?= esc($goal) ?>" data-n="<?= $n ?>">
            <div class="qstep-head"><span class="qkicker">Question <?= $n ?> of <?= $countQ ?></span><h2 class="qq"><?= esc($q['q']) ?></h2><p class="qhelp"><?= esc($q['help']) ?></p></div>
            <div class="qopts qopts-grid">
              <?php foreach ($opts as $k => $t): ?><button type="button" class="qopt" data-val="<?= esc($k) ?>"><span class="qopt-t"><?= esc($t) ?></span></button><?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="qstep<?= $n === 1 ? ' is-active' : '' ?>" data-key="<?= esc($q['key']) ?>" data-n="<?= $n ?>">
            <div class="qstep-head"><span class="qkicker">Question <?= $n ?> of <?= $countQ ?></span><h2 class="qq"><?= esc($q['q']) ?></h2><p class="qhelp"><?= esc($q['help']) ?></p></div>
            <div class="qopts <?= $q['cols'] === '3' ? 'qopts-3' : 'qopts-grid' ?>">
              <?php foreach ($q['options'] as $k => $o): ?>
                <button type="button" class="qopt" data-val="<?= esc($k) ?>"><span class="qopt-t"><?= esc($o['t']) ?></span><?= $o['d'] !== '' ? '<span class="qopt-d">'.esc($o['d']).'</span>' : '' ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>

      <!-- the email, before the result -->
      <?php @include_once __DIR__.'/inc/offers.php'; $__qo = function_exists('welcome_offer') ? welcome_offer() : null; ?>
      <div class="qstep" data-key="email" data-n="<?= $countQ + 1 ?>">
        <div class="qstep-head"><span class="qkicker">Last step</span><h2 class="qq">Want your routine in your inbox?</h2><p class="qhelp">We'll send the bottle, the dose and the guide.<?= $__qo ? ' Plus '.(int)$__qo['value'].'% off your first order.' : '' ?></p></div>
        <div class="qemail-card">
          <label class="qemail-label" for="qEmail">Your email address</label>
          <input type="hidden" name="skip" id="qSkip" value="">
          <div class="qemail-row">
            <input type="email" id="qEmail" name="email" placeholder="you@example.com" inputmode="email" autocomplete="email">
            <button type="submit" class="btn btn-clay" id="qSubmit">Email my routine<?= $__qo ? ' &amp; '.(int)$__qo['value'].'% off' : '' ?></button>
          </div>
          <div id="qErr" class="qemail-err" role="alert" hidden></div>
          <p class="qemail-fine">By sending, you agree to Upward email. One click to stop, any time.</p>
          <button type="button" class="qskip" id="qSkipBtn">Skip, just show my routine</button>
        </div>
      </div>

      <div class="qnav">
        <button type="button" class="qback" id="qBack" hidden>&larr; Back</button>
        <span class="qnav-hint" id="qHint">Choose an option to continue</span>
      </div>
    </form>

    <!-- the result -->
    <div class="quiz-result" id="quizResult" hidden>
      <div class="qr-head">
        <div class="eyebrow">Built from what you told us</div>
        <h2 class="qr-title" id="qrTitle">Your routine</h2>
        <p class="qr-echo" id="qrEcho"></p>
      </div>

      <div class="qr-grid" id="qrGrid">
        <article class="qr-card qr-primary" id="qrPrimary" hidden>
          <div class="qr-flag">Start here</div>
          <a class="qr-pic" id="qrPriLink" href="#"><img id="qrPriImg" alt="" loading="lazy"></a>
          <div class="qr-body">
            <h3 id="qrPriName"></h3>
            <div class="qr-price"><span id="qrPriPrice"></span> <small id="qrPriDay" class="qr-day"></small></div>
            <div class="qr-claims" id="qrPriClaims"></div>
            <p class="qr-onlabel">On the label</p>
            <ul class="qr-doses" id="qrPriDoses"></ul>
            <p class="qr-why" id="qrPriWhy"></p>
            <a class="btn btn-teal qr-cta" id="qrPriAdd" href="#">Add to bag</a>
            <a class="qr-more" id="qrPriBtn" href="#">See the full label and Supplement Facts &rarr;</a>
          </div>
        </article>

        <article class="qr-card qr-pair" id="qrPair" hidden>
          <div class="qr-flag qr-flag-alt">Pairs with it</div>
          <a class="qr-pic" id="qrPairLink" href="#"><img id="qrPairImg" alt="" loading="lazy"></a>
          <div class="qr-body">
            <h3 id="qrPairName"></h3>
            <div class="qr-price"><span id="qrPairPrice"></span> <small id="qrPairDay" class="qr-day"></small></div>
            <div class="qr-claims" id="qrPairClaims"></div>
            <p class="qr-onlabel">On the label</p>
            <ul class="qr-doses" id="qrPairDoses"></ul>
            <p class="qr-why" id="qrPairWhy"></p>
            <a class="btn btn-out qr-cta" id="qrPairAdd" href="#">Add to bag</a>
            <a class="qr-more" id="qrPairBtn" href="#">See the full label and Supplement Facts &rarr;</a>
          </div>
        </article>
      </div>

      <p class="qr-unavailable" id="qrUnavailable" hidden></p>

      <div class="qr-obj" id="qrObj" hidden>
        <h3 id="qrObjH"></h3>
        <p id="qrObjP"></p>
      </div>

      <div class="qr-foot">
        <a class="btn btn-clay qr-add" id="qrAdd" href="#">Add my routine to bag</a>
        <a class="btn btn-out" id="qrLearn" href="#" hidden>Read the guide</a>
        <a class="btn btn-out" href="/m/shop.php">Browse everything</a>
      </div>
      <p class="qr-note" id="qrNote"></p>
      <p class="qr-trust">Every result comes only from the answers you gave and is not medical advice. If you take prescription medicine, ask your doctor before adding anything.</p>
    </div>

    <p class="quiz-disc">&dagger; These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease. This quiz is for general wellness only and is not medical advice.</p>
  </div>
</section>

<script>
(function(){
  var form = document.getElementById('quizForm');
  if(!form) return;
  var all = Array.prototype.slice.call(form.querySelectorAll('.qstep'));
  var countQ = <?= (int)$countQ ?>;
  var answers = {};
  var order = [];          // the steps this person actually sees, rebuilt when the first answer changes
  var idx = 0;
  var started = false;

  var fill = document.getElementById('qProgFill');
  var pStep = document.getElementById('qProgStep');
  var pPct = document.getElementById('qProgPct');
  var back = document.getElementById('qBack');
  var hint = document.getElementById('qHint');
  var errBox = document.getElementById('qErr');

  /* upwEvent sends to our own table, Meta and Google at once (events.js); calling upwTrack as well counted every step twice */
  function track(ev, props){
    try{ if(typeof window.upwEvent==='function') window.upwEvent(ev, props||{}); }catch(e){}
  }

  /* The branch question shows only the set for the chosen problem. */
  function buildOrder(){
    var goal = answers.goal || '';
    order = all.filter(function(s){ var f = s.getAttribute('data-for'); return !f || f === goal; });
  }

  function paint(){
    all.forEach(function(s){ s.classList.remove('is-active'); });
    var active = order[idx]; if(!active) return;
    active.classList.add('is-active');
    var n = parseInt(active.getAttribute('data-n'), 10) || (idx+1);
    var pct = Math.round(((n-1)/countQ)*100);
    fill.style.width = pct + '%';
    pStep.textContent = (active.getAttribute('data-key')==='email') ? 'Last step' : ('Question ' + n + ' of ' + countQ);
    pPct.textContent = pct + '%';
    back.hidden = (idx===0);
    var key = active.getAttribute('data-key');
    hint.textContent = (key==='email') ? 'Enter your email to see your routine' : 'Choose an option to continue';
    if(key==='email'){ var inp = active.querySelector('input'); if(inp) setTimeout(function(){ inp.focus(); }, 60); }
    if(started) active.scrollIntoView({behavior:'smooth', block:'center'});   // never on first paint: the page must not jump on load
  }

  function go(n){
    if(n<0 || n>order.length-1) return;
    if(!started){ started=true; track('QuizStart', {}); }
    idx = n; paint();
  }

  buildOrder();
  all.forEach(function(step){
    var key = step.getAttribute('data-key');
    if(key==='email') return;
    step.querySelectorAll('.qopt').forEach(function(btn){
      btn.addEventListener('click', function(){
        step.querySelectorAll('.qopt').forEach(function(b){ b.classList.remove('sel'); });
        btn.classList.add('sel');
        var val = btn.getAttribute('data-val');
        answers[key] = val;
        var hidden = document.getElementById('qv-'+key); if(hidden) hidden.value = val;
        if(key==='goal'){ answers.detail=''; var dh=document.getElementById('qv-detail'); if(dh) dh.value=''; buildOrder(); }
        track('QuizStep', {step:key, value:val});
        setTimeout(function(){ go(idx+1); }, 230);
      });
    });
  });

  back.addEventListener('click', function(){ go(idx-1); });
  var skipBtn = document.getElementById('qSkipBtn');
  if(skipBtn) skipBtn.addEventListener('click', function(){ document.getElementById('qSkip').value = '1'; document.getElementById('qEmail').value = ''; form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', {cancelable:true})); });

  form.addEventListener('submit', function(e){
    e.preventDefault();
    errBox.hidden = true; errBox.textContent = '';
    var emailEl = document.getElementById('qEmail');
    var email = (emailEl.value||'').trim();
    var skipping = document.getElementById('qSkip').value === '1';
    if(!skipping && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)){
      errBox.textContent = 'Enter a valid email address, or skip to see your routine.'; errBox.hidden = false; emailEl.focus(); return;
    }
    var btn = document.getElementById('qSubmit');
    btn.disabled = true; btn.textContent = 'Finding your match…';
    var data = new FormData(form);
    fetch('/m/quiz.php', {method:'POST', body:new URLSearchParams(data)})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if(!d || !d.ok){
          errBox.textContent = (d && d.error) ? d.error : 'Something went wrong. Please try again.'; errBox.hidden = false;
          btn.disabled = false; btn.textContent = 'Show my routine →'; return;
        }
        track('QuizComplete', {goal:d.goal, objection:d.objection});
        if(d.lead===true) track('Lead', {source:'quiz', goal:d.goal, objection:d.objection});   /* a skipped email is no lead */
        reveal(d);
      })
      .catch(function(){
        errBox.textContent = 'Network error. Please try again.'; errBox.hidden = false;
        btn.disabled = false; btn.textContent = 'Show my routine →';
      });
  });

  function text(id, v){ var el = document.getElementById(id); if(el) el.textContent = v || ''; }

  function reveal(d){
    var prog = document.querySelector('.quiz-prog'); if(prog) prog.style.display='none';
    form.style.display = 'none';
    var res = document.getElementById('quizResult');
    res.hidden = false;

    text('qrTitle', 'Your ' + (d.label || 'wellness') + (d.program ? ' match' : ' routine'));   /* a short program is not a routine */
    text('qrEcho', d.echo);

    /* both bottles through one renderer, so the pair card is as complete as the first */
    function card(prefix, cardId, item){
      var el = document.getElementById(cardId);
      if(!item){ el.hidden = true; return; }
      el.hidden = false;
      text(prefix+'Name', item.name); text(prefix+'Price', item.price); text(prefix+'Day', item.per_day ? '· ' + item.per_day : '');
      var img = document.getElementById(prefix+'Img'); img.src = item.img; img.alt = item.name;
      document.getElementById(prefix+'Link').href = item.url;
      document.getElementById(prefix+'Btn').href = item.url + '#facts';
      document.getElementById(prefix+'Add').href = item.add;
      var claims = document.getElementById(prefix+'Claims'); claims.innerHTML = '';
      (item.claims||[]).forEach(function(c){ var s=document.createElement('span'); s.textContent=c+'†'; claims.appendChild(s); });
      var ul = document.getElementById(prefix+'Doses'); ul.innerHTML = '';
      (item.doses||[]).forEach(function(x){ var li=document.createElement('li'); var a=document.createElement('span'); a.textContent=x[0]; var b=document.createElement('b'); b.textContent=x[1]; li.appendChild(a); li.appendChild(b); ul.appendChild(li); });
      var lab = el.querySelector('.qr-onlabel'); if(lab) lab.hidden = !(item.doses && item.doses.length);
      text(prefix+'Why', item.why);
    }
    card('qrPri', 'qrPrimary', d.primary);
    card('qrPair', 'qrPair', d.pair);
    document.getElementById('qrGrid').classList.toggle('qr-one', !d.pair);

    var un = document.getElementById('qrUnavailable');
    if(d.unavailable){ un.hidden=false; un.textContent=d.unavailable; } else { un.hidden=true; }

    var obj = document.getElementById('qrObj');
    if(d.objection_h){ obj.hidden=false; text('qrObjH', d.objection_h); text('qrObjP', d.objection_p); } else { obj.hidden=true; }

    var add = document.getElementById('qrAdd');
    if(d.addIds){ add.href = '/m/add.php?ids=' + d.addIds; add.hidden = false; add.textContent = d.pair ? 'Add both to bag' : (d.program ? 'Add to bag' : 'Add my routine to bag'); }
    else { add.hidden = true; }
    var learn = document.getElementById('qrLearn');
    if(d.learn){ learn.hidden=false; learn.href=d.learn.url; learn.textContent='Read: ' + d.learn.title; } else { learn.hidden=true; }
    var note = [];
    if(d.code) note.push('Your welcome code ' + d.code + ' takes ' + d.percent + '% off your first order. It is in your inbox too.');
    if(d.saving) note.push(d.saving);
    if(d.money_back) note.push(d.money_back.charAt(0).toUpperCase() + d.money_back.slice(1) + '.');
    text('qrNote', note.join(' '));

    res.scrollIntoView({behavior:'smooth', block:'start'});
  }

  paint();
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
