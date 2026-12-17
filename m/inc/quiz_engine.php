<?php
/* The routine finder: the questions and their branches, the match, the answer to what stopped the person
   before, the record of what they told us, and the figures the owner reads. Pure logic, no HTML.
   Seven questions: the problem in the customer's words, when it shows (a branch per problem), the outcome
   they want in 30 days, what they tried, what stopped them, how they want to start, who it is for. Then the
   email, then the result: the one bottle built for that problem with its printed doses, the objection
   answered, the bottle that pairs with it, the guide to read. Structure/function wording only. */
require_once __DIR__.'/lib.php';
require_once __DIR__.'/facts.php';
require_once __DIR__.'/learn.php';
@include_once __DIR__.'/offers.php';
@include_once __DIR__.'/trust.php';

/* Question 1: the problem, in the words a customer uses. Keyed by goal (one bottle each). The urinary answer speaks of
   comfortable days and healthy flow, never night trips or urgency (owner, 2026-12-08: that pairing reads as a disease claim). */
function quiz_problems(){
  return [
    'sugar'      => ['t' => 'Energy crashes and sugar cravings', 'd' => 'The afternoon slump, the snack drawer.', 'echo' => 'energy crashes and sugar cravings'],
    'pressure'   => ['t' => 'My blood pressure numbers',          'd' => 'Support for healthy levels.',             'echo' => 'your blood pressure numbers'],
    'heart'      => ['t' => 'Heart and circulation',              'd' => 'Cold hands, long days sitting.',          'echo' => 'heart and circulation'],
    'cellular'   => ['t' => 'Feeling run down and aging faster',  'd' => 'Immune and cellular support.',            'echo' => 'feeling run down'],
    'metabolism' => ['t' => 'Weight and a slow metabolism',       'd' => 'Back the work you\'re putting in.',       'echo' => 'weight and a slow metabolism'],
    'cleanse'    => ['t' => 'Bloating and sluggish digestion',    'd' => 'A short reset.',                          'echo' => 'bloating and sluggish digestion'],
    'urinary'    => ['t' => 'Bladder and urinary comfort',        'd' => 'Comfortable days, healthy flow.',         'echo' => 'bladder and urinary comfort'],
    'men'        => ['t' => 'Drive, stamina and vitality',        'd' => 'Men\'s daily performance.',               'echo' => 'drive, stamina and vitality'],
    'daily'      => ['t' => 'Just the daily basics',              'd' => 'Vitamins and minerals, covered.',         'echo' => 'covering the daily basics'],
  ];
}

/* Question 2 branches: when the problem shows, one set per problem. */
function quiz_details(){
  return [
    'sugar'      => ['meals' => 'After meals', 'afternoon' => 'Mid-afternoon', 'morning' => 'First thing in the morning', 'allday' => 'Most of the day'],
    'pressure'   => ['doctor' => 'At check-ups', 'stress' => 'When I am stressed', 'allday' => 'Most of the time', 'proactive' => 'I am being proactive'],
    'heart'      => ['stairs' => 'On stairs and walks', 'sitting' => 'After long hours sitting', 'cold' => 'Cold hands and feet', 'proactive' => 'I am being proactive'],
    'cellular'   => ['week' => 'After a long week', 'around' => 'When I am short on sleep', 'mirror' => 'In the mirror', 'proactive' => 'I am being proactive'],
    'metabolism' => ['afternoon' => 'Afternoon energy', 'workouts' => 'Workouts feel heavy', 'scale' => 'The scale will not move', 'proactive' => 'I am being proactive'],
    'cleanse'    => ['bigmeals' => 'After big meals', 'morning' => 'Every morning', 'allday' => 'Most of the day', 'fresh' => 'I want a fresh start'],
    'urinary'    => ['busy' => 'During a busy day', 'coffee' => 'After coffee', 'allday' => 'Most of the day', 'proactive' => 'I am being proactive'],
    'men'        => ['gym' => 'In the gym', 'evening' => 'In the evening', 'work' => 'At work', 'proactive' => 'I am being proactive'],
    'daily'      => ['skip' => 'I skip meals', 'veg' => 'I do not eat many vegetables', 'insurance' => 'I just want insurance', 'good' => 'I am already pretty good'],
  ];
}

/* The seven questions in order. 'branch' marks the one whose options depend on the answer to question 1. */
function quiz_questions(){
  $problems = []; foreach (quiz_problems() as $k => $p) $problems[$k] = ['t' => $p['t'], 'd' => $p['d']];
  return [
    ['key' => 'goal',      'q' => 'What is bothering you most right now?',            'help' => 'Pick the one that matters most today. One bottle is built for each.', 'options' => $problems, 'cols' => 'grid'],
    ['key' => 'detail',    'q' => 'When do you notice it most?',                      'help' => 'This decides which guide and which bottle we show.', 'branch' => true, 'cols' => '2'],
    ['key' => 'outcome',   'q' => 'In 30 days, what would make you say it worked?',   'help' => 'There are no wrong answers.', 'cols' => '2', 'options' => [
        'steadier' => ['t' => 'Steadier energy through the day', 'd' => ''],
        'routine'  => ['t' => 'A routine I actually stick to', 'd' => ''],
        'myself'   => ['t' => 'Feeling more like myself', 'd' => ''],
        'covered'  => ['t' => 'Peace of mind that the basics are covered', 'd' => ''],
    ]],
    ['key' => 'tried',     'q' => 'What have you tried so far?',                      'help' => 'Pick everything that applies.', 'cols' => '2', 'options' => [
        'nothing'  => ['t' => 'Nothing yet', 'd' => 'This is the first step.'],
        'store'    => ['t' => 'Store-brand supplements', 'd' => 'They did not stick.'],
        'lifestyle'=> ['t' => 'Diet and exercise', 'd' => 'Doing the work already.'],
        'doctor'   => ['t' => 'A plan from my doctor', 'd' => 'Keep it; ask them about anything new.'],
    ]],
    ['key' => 'objection', 'q' => 'What has stopped you before?',                     'help' => 'Say it plainly and we will answer it plainly.', 'cols' => '2', 'options' => [
        'notsure'  => ['t' => 'Not sure it works', 'd' => ''],
        'price'    => ['t' => 'The price', 'd' => ''],
        'pills'    => ['t' => 'Too many pills', 'd' => ''],
        'forget'   => ['t' => 'I forget to take them', 'd' => ''],
        'new'      => ['t' => 'Nothing, I am new to this', 'd' => ''],
    ]],
    ['key' => 'start',     'q' => 'How do you want to start?',                        'help' => 'Either is fine. Two bottles save more.', 'cols' => '3', 'options' => [
        'one'      => ['t' => 'One bottle', 'd' => 'The focused pick first.'],
        'routine'  => ['t' => 'A complete routine', 'd' => 'The pick and what pairs with it.'],
        'decide'   => ['t' => 'Help me decide', 'd' => 'Show me both.'],
    ]],
    ['key' => 'who',       'q' => 'Who is this routine for?',                         'help' => 'So the guide reads the right way.', 'cols' => '2', 'options' => [
        'me'       => ['t' => 'Me', 'd' => ''],
        'partner'  => ['t' => 'My partner', 'd' => ''],
        'parent'   => ['t' => 'A parent', 'd' => ''],
        'friend'   => ['t' => 'Someone else', 'd' => ''],
    ]],
  ];
}

/* The answers from a form, each reduced to a known option key ('' when unknown). */
function quiz_clean(array $post){
  $out = [];
  $goal = preg_replace('/[^a-z]/', '', strtolower((string)($post['goal'] ?? '')));
  $out['goal'] = isset(quiz_problems()[$goal]) ? $goal : '';
  foreach (quiz_questions() as $q) {
    if ($q['key'] === 'goal') continue;
    $v = preg_replace('/[^a-z]/', '', strtolower((string)($post[$q['key']] ?? '')));
    $options = !empty($q['branch']) ? (quiz_details()[$out['goal']] ?? []) : $q['options'];
    $out[$q['key']] = isset($options[$v]) ? $v : '';
  }
  return $out;
}

/* The clause after the problem, built to read as a sentence: ", the kind that shows up mid-afternoon", or
   ", and you are getting ahead of it" for the proactive answers; '' when the answer adds nothing to say. */
function quiz_detail_clause($goal, $key){
  $when = [
    'sugar'      => ['meals' => 'after meals', 'afternoon' => 'mid-afternoon', 'morning' => 'first thing in the morning', 'allday' => 'most of the day'],
    'pressure'   => ['doctor' => 'at check-ups', 'stress' => 'when you are stressed', 'allday' => 'most of the time'],
    'heart'      => ['stairs' => 'on stairs and walks', 'sitting' => 'after long hours sitting', 'cold' => 'as cold hands and feet'],
    'cellular'   => ['week' => 'after a long week', 'around' => 'when you are short on sleep', 'mirror' => 'in the mirror'],
    'metabolism' => ['afternoon' => 'in the afternoon', 'workouts' => 'when workouts feel heavy', 'scale' => 'when the scale will not move'],
    'cleanse'    => ['bigmeals' => 'after big meals', 'morning' => 'every morning', 'allday' => 'most of the day'],
    'urinary'    => ['busy' => 'during a busy day', 'coffee' => 'after coffee', 'allday' => 'most of the day'],
    'men'        => ['gym' => 'in the gym', 'evening' => 'in the evening', 'work' => 'at work'],
    'daily'      => ['skip' => 'when you skip meals', 'veg' => 'when vegetables are scarce'],
  ];
  if (isset($when[$goal][$key])) return ', the kind that shows up '.$when[$goal][$key];
  if (in_array((string)$key, ['proactive', 'fresh', 'insurance', 'good'], true)) return ', and you are getting ahead of it';
  return '';
}
/* The outcome as the object of "you want": "to feel more like yourself". */
function quiz_outcome_phrase($key){
  $want = ['steadier' => 'steadier energy through the day', 'routine' => 'a routine you actually stick to', 'myself' => 'to feel more like yourself', 'covered' => 'peace of mind that the basics are covered'];
  return $want[$key] ?? '';
}

/* The label for one answer, for the result, the email and the owner's tables. */
function quiz_answer_label($key, $value, $goal = ''){
  if ($key === 'goal') return quiz_problems()[$value]['t'] ?? '';
  if ($key === 'detail') return quiz_details()[$goal][$value] ?? '';
  foreach (quiz_questions() as $q) if ($q['key'] === $key) return $q['options'][$value]['t'] ?? '';
  return '';
}

/* The live catalogue row for a lineup sku, or null when it is not on sale. */
function quiz_product_row($sku){
  foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $p) if (facts_sku($p) === $sku) return $p;
  return null;
}

/* The match. Keys: goal, label, entry (lineup), facts, primary (catalogue row or null), doses [[name, amount]],
   claims, learn (goal guide or null), pair (catalogue row or null), why_primary, why_pair, saving, money_back.
   The signature keeps the two map arguments older callers pass; the lineup is the source now. */
function quiz_recommend($answers, $GOAL_KW = null, $GOAL_LABELS = null){
  global $GOAL_LABELS;
  $goal = (string)($answers['goal'] ?? '');
  $out = ['goal' => $goal, 'label' => '', 'entry' => null, 'facts' => null, 'primary' => null, 'doses' => [], 'claims' => [], 'learn' => null,
          'pair' => null, 'why_primary' => '', 'why_pair' => '', 'saving' => '', 'money_back' => '', 'promise' => '', 'program' => null];
  if (!isset(quiz_problems()[$goal])) return $out;
  $out['label'] = (string)($GOAL_LABELS[$goal] ?? quiz_problems()[$goal]['t']);
  foreach (product_lineup() as $e) if ($e['goal'] === $goal) { $out['entry'] = $e; break; }
  if (!$out['entry']) return $out;
  $sku = $out['entry']['sku'];
  $out['facts'] = supplement_facts($sku);
  /* a bottle whose label sets a short program (product_program() in facts.php): the whole result gives the label's schedule */
  $program = $out['program'] = product_program($out['facts']);
  $out['doses'] = product_doses($sku, 3);   /* an ingredient inside a blend is listed as part of that named blend, with the blend's total */
  $out['claims'] = array_values(array_filter((array)($out['facts']['claims'] ?? [])));
  $out['learn'] = learn_for_goal($goal);
  $out['primary'] = quiz_product_row($sku);
  $pairs = function_exists('related_products') ? related_products($sku, 1) : [];
  /* related_products() returns catalogue rows; older callers may hand back a lineup entry or a sku */
  if ($pairs) { $pe = $pairs[0]; if (is_array($pe) && isset($pe['product_id'])) $out['pair'] = $pe; else { $pairSku = is_array($pe) && isset($pe['sku']) ? $pe['sku'] : (is_string($pe) ? $pe : ''); if ($pairSku !== '') $out['pair'] = quiz_product_row($pairSku); } }
  $problem = quiz_problems()[$goal];
  $clause = $program ? '' : quiz_detail_clause($goal, (string)($answers['detail'] ?? ''));   /* a short program is not sold for something that shows up every day */
  $doseLine = implode(', ', array_map(static fn($d) => $d[0].' '.$d[1], array_slice($out['doses'], 0, 3)));
  $o = function_exists('product_outcome') ? product_outcome($sku) : ['promise' => ''];
  $out['promise'] = (string)$o['promise'];
  $out['why_primary'] = ($o['promise'] !== '' ? $o['promise'].'† ' : '').$out['entry']['name'].' is the one bottle built for '.$problem['echo'].$clause.'. '
    .($doseLine !== '' ? 'On the label: '.$doseLine.'. ' : '').($program ? program_rule($program) : 'One job, every ingredient named.');
  if ($out['pair']) {
    $po = function_exists('product_outcome') ? product_outcome(facts_sku($out['pair'])) : ['promise' => '', 'outcome' => ''];
    $next = function_exists('routine_next') ? routine_next(1) : null;
    /* no bottle is "taken beside" a short program, and the saving is on the order the two are in, not on "every order" */
    $apart = $program || product_program($out['pair']);
    $out['why_pair'] = ($po['promise'] !== '' ? $po['promise'].'† ' : '').$out['pair']['product_name'].($apart ? ' is a separate bottle with its own label and directions.' : ' is the bottle people most often take beside '.$out['entry']['name'].'.')
      .($next || retail_offers_on() ? ' Two bottles together save'.($next ? ' '.(int)$next['discount_pct'].'%' : '').($apart ? ' on the order.' : ' on every order.') : '');   /* no saving is named where none runs (plan_shop.php) */
  }
  $out['saving'] = function_exists('routine_line') ? routine_line() : '';
  $out['money_back'] = function_exists('money_back_line') ? (string)money_back_line() : '';
  return $out;
}

/* The answer to what stopped the person before, built from the match. Returns [heading, paragraph]. $currency is the
   reader's (an email to someone in Nigeria quotes naira); the quiz page keeps the default, dollars. */
/* $readerCountry: the reader's country when the answer is built away from their visit (an email the scheduler sends); else the visitor's. */
function quiz_objection_answer($objection, array $rec, string $currency = 'USD', ?array $readerCountry = null){
  $name = $rec['entry']['name'] ?? 'this bottle';
  $price = $rec['primary'] ? (float)$rec['primary']['price'] : 0.0;
  $currency = strtoupper(trim($currency)) ?: 'USD';
  if ($currency !== 'USD') {
    /* the catalogue price is in dollars: price it in a country that uses this currency, or give no per-day price */
    $local = 0.0;
    if ($rec['primary'] && function_exists('countries_all') && function_exists('price_unit')) {
      foreach (countries_all(true) as $country) {
        if (strtoupper((string)$country['currency']) !== $currency) continue;
        $local = (float)price_unit($rec['primary'], 'retail', $country)['local'];
        break;
      }
    }
    $price = $local;
  }
  $perDay = ($price > 0 && $rec['facts'] && function_exists('price_per_day')) ? price_per_day($price, $rec['facts'], $currency) : '';
  $serving = (string)($rec['facts']['serving'] ?? '');
  $doses = $rec['doses'] ? implode(', ', array_map(static fn($d) => $d[0].' '.$d[1], $rec['doses'])) : '';
  /* a bottle whose label sets a short program (product_program() in facts.php) is not a daily, thirty-day routine: its
     answers give the label's schedule, with no per-day price, no "same time every day" and no Smartship */
  $program = (!empty($rec['facts']) && function_exists('product_program')) ? product_program($rec['facts']) : null;
  /* the answer to "not sure it works" leads with the science (owner, 2026-12-04), then the bottle's headline doses in the
     label's own terms (an ingredient inside a blend is named with its blend, never given the blend's total); the
     ingredient guide's articles link the published research */
  $science = 'Clinically studied ingredients, every one named on the label.'.($doses !== '' ? ' '.$name.' leads with '.$doses.'.' : '').' The ingredient guide covers each one and links the published research.';
  if ($program) {
    $rule = program_rule($program);
    switch ((string)$objection) {
      case 'notsure':
        return ['You said you were not sure it works.', $science.' '.$rule.($rec['money_back'] !== '' ? ' Your order is covered by the '.$rec['money_back'].'.' : '')];
      case 'price':
        break;   /* the general answer below holds; price_per_day() gives no per-day price for a short program */
      case 'pills':
        return ['You said too many pills.', 'One bottle, one job. '.($program['take'] !== '' ? 'The dose on the label is '.$program['take'].'. ' : '').$rule];
      case 'forget':
        return ['You said you forget to take them.', $name.' is a short program. '.$rule];
      default:
        return ['New to this? Start with one bottle.', ($doses !== '' ? 'Built on clinically studied ingredients: '.$doses.'. ' : 'Built on clinically studied ingredients. ').$rule];
    }
  }
  switch ((string)$objection) {
    case 'notsure':
      return ['You said you were not sure it works.', $science.($rec['money_back'] !== '' ? ' Every order is backed by the '.$rec['money_back'].'.' : '')];
    case 'price':
      return ['You said the price stopped you.', ($perDay !== '' ? $name.' works out at '.$perDay.'. ' : '').($rec['saving'] !== '' ? $rec['saving'].' ' : '').'One bottle does one job, so you buy only the job you need.'];
    case 'pills':
      return ['You said too many pills.', 'One bottle, one job. '.($serving !== '' ? 'The serving is '.strtolower($serving).'. ' : '').'That is the whole routine for this goal.'];
    case 'forget':
      return ['You said you forget to take them.', 'Keep it beside the kettle or the toothbrush, same time every day. '.(function_exists('smartship_offered') && smartship_offered($readerCountry) ? 'Smartship delivers every '.(int)smartship_interval_days($readerCountry).' days, so there is nothing to remember to reorder, and you can pause or cancel any time.' : 'We will email a reminder when the bottle is close to running out.')];
    default:
      return ['New to this? Start with one bottle.', ($doses !== '' ? 'Built on clinically studied ingredients: '.$doses.'. ' : 'Built on clinically studied ingredients. ').'Take it daily for 30 days'.($rec['money_back'] !== '' ? ', backed by the '.$rec['money_back'].'.' : '.')];
  }
}

/* Keep what the person told us. Returns the row id (0 when the table is missing). */
function quiz_store($email, array $answers, array $rec, $consent){
  $l = db(); if (!$l) return 0;
  $attr = function_exists('attribution') ? attribution() : [];
  $email = strtolower(trim((string)$email));
  $pid = $rec['primary'] ? (int)$rec['primary']['product_id'] : 0;
  $pairId = $rec['pair'] ? (int)$rec['pair']['product_id'] : 0;
  $consent = $consent ? 1 : 0;
  $src = substr((string)($attr['source'] ?? ''), 0, 120); $med = substr((string)($attr['medium'] ?? ''), 0, 120); $camp = substr((string)($attr['campaign'] ?? ''), 0, 120);
  $st = @mysqli_prepare($l, "INSERT INTO m_quiz_answers (email,goal,detail,outcome,tried,objection,start_pref,who_for,product_id,pair_id,consent,utm_source,utm_medium,utm_campaign,created_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
  if (!$st) return 0;
  $g = (string)$answers['goal']; $d = (string)($answers['detail'] ?? ''); $o = (string)($answers['outcome'] ?? ''); $t = (string)($answers['tried'] ?? '');
  $ob = (string)($answers['objection'] ?? ''); $s = (string)($answers['start'] ?? ''); $w = (string)($answers['who'] ?? '');
  mysqli_stmt_bind_param($st, 'ssssssssiiisss', $email, $g, $d, $o, $t, $ob, $s, $w, $pid, $pairId, $consent, $src, $med, $camp);
  return @mysqli_stmt_execute($st) ? (int)mysqli_insert_id($l) : 0;
}

/* What the quiz says, for Admin > Growth numbers: takers, how many bought, and counts by problem, objection,
   outcome, what they tried and who it is for, with labels. $days limits to recent answers (0 = all). */
function quiz_summary($days = 0){
  $l = db();
  $out = ['takers' => 0, 'buyers' => 0, 'goal' => [], 'objection' => [], 'outcome' => [], 'tried' => [], 'who' => []];
  if (!$l) return $out;
  $since = $days > 0 ? ' WHERE created_at>=NOW()-INTERVAL '.(int)$days.' DAY' : '';
  $q = @mysqli_query($l, "SELECT COUNT(DISTINCT email) FROM m_quiz_answers".$since);
  if (!$q) return $out;
  $out['takers'] = (int)(mysqli_fetch_row($q)[0] ?? 0);
  $q = @mysqli_query($l, "SELECT COUNT(DISTINCT q.email) FROM m_quiz_answers q WHERE EXISTS (SELECT 1 FROM m_orders o WHERE o.email=q.email AND o.payment_status='captured' AND o.amount_captured>0 AND COALESCE(o.paid_at,o.created_at)>=q.created_at)".($days > 0 ? ' AND q.created_at>=NOW()-INTERVAL '.(int)$days.' DAY' : ''));
  if ($q) $out['buyers'] = (int)(mysqli_fetch_row($q)[0] ?? 0);
  $cols = ['goal' => 'goal', 'objection' => 'objection', 'outcome' => 'outcome', 'tried' => 'tried', 'who' => 'who_for'];
  foreach ($cols as $key => $col) {
    $q = @mysqli_query($l, "SELECT $col k, COUNT(*) n FROM m_quiz_answers".$since.($since ? ' AND' : ' WHERE')." $col<>'' GROUP BY $col ORDER BY n DESC");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $out[$key][] = ['key' => $r['k'], 'label' => quiz_answer_label($key, $r['k']) ?: $r['k'], 'n' => (int)$r['n']];
  }
  return $out;
}

/* Quiz takers who opted in, answered between 20 hours and 7 days ago, were not followed up and have not bought since.
   The 7-day edge means switching the scans on never writes to people who took the quiz long ago. */
function quiz_followup_due(mysqli $l, $limit = 50){
  $out = [];
  $q = @mysqli_query($l, "SELECT q.* FROM m_quiz_answers q
    WHERE q.followed_up=0 AND q.consent=1 AND q.created_at<NOW()-INTERVAL 20 HOUR AND q.created_at>NOW()-INTERVAL 7 DAY
      AND NOT EXISTS (SELECT 1 FROM m_orders o WHERE o.email=q.email AND o.payment_status='captured' AND o.amount_captured>0 AND COALESCE(o.paid_at,o.created_at)>=q.created_at)
    ORDER BY q.id LIMIT ".max(1, (int)$limit));
  if ($q) while ($r = mysqli_fetch_assoc($q)) $out[] = $r;
  return $out;
}
function quiz_mark_followed(mysqli $l, $id){
  $st = @mysqli_prepare($l, "UPDATE m_quiz_answers SET followed_up=1 WHERE id=?");
  if ($st) { $id = (int)$id; mysqli_stmt_bind_param($st, 'i', $id); @mysqli_stmt_execute($st); }
}
