<?php
/* Product-Finder Quiz engine — pure logic, NO HTML / NO output.
   Safe to include from quiz.php (and reusable elsewhere). Depends on lib.php
   helpers: products(), $GOAL_KW, $GOAL_LABELS. */
require_once __DIR__.'/lib.php';

/* Wellness-goal copy for the quiz (goal => short, non-medical "why this goal" line).
   Mirrors the keys in $GOAL_LABELS / $GOAL_KW from lib.php. NO disease/treatment claims. */
function quiz_goal_blurbs(){
  return [
    'pressure' => 'support healthy blood pressure and vascular tone',
    'sugar'    => 'support healthy blood sugar levels',
    'heart'    => 'support heart health and healthy circulation',
    'cellular' => 'add everyday antioxidant support',
    'urinary'  => 'support urinary tract and bladder comfort',
    'men'      => 'support daily vitality',
  ];
}

/* Does a product name look like a bundle / multi-pack / kit? */
function quiz_is_bundle($p){
  $nm = strtolower($p['product_name'] ?? '');
  foreach (['bundle','reset','pack','kit','recharge','master','starter','hydrate','collection','system','x 2','x 4','x2','x4'] as $w) {
    if (strpos($nm, $w) !== false) return true;
  }
  return false;
}

/* True when a product name matches ANY keyword for the chosen goal. */
function quiz_matches_goal($p, $goal, $GOAL_KW){
  return $goal !== '' && product_goal($p) === $goal;
}

/* Respect the format preference (capsules | gummies | either) by inspecting the name.
   Returns a score nudge: +2 strong match, 0 neutral, -3 wrong format (de-prioritised, not excluded). */
function quiz_format_score($p, $format){
  if ($format !== 'capsules' && $format !== 'gummies') return 0; // "either"
  $nm = strtolower($p['product_name'] ?? '');
  $isGummy = (strpos($nm,'gumm') !== false || strpos($nm,'vinegar') !== false || strpos($nm,'acv') !== false
              || strpos($nm,'mix') !== false || strpos($nm,'infuze') !== false || strpos($nm,'innergy') !== false
              || strpos($nm,'tea') !== false || strpos($nm,'hydrate') !== false);
  if ($format === 'gummies')  return $isGummy ? 2 : -3;
  if ($format === 'capsules') return $isGummy ? -3 : 2;
  return 0;
}

/* Core recommender.
   $answers = ['goal'=>key, 'format'=>capsules|gummies|either, 'pace'=>..., 'commit'=>...]
   Returns ['primary'=>productRow|null, 'bundle'=>productRow|null, 'goal'=>key, 'why_primary'=>str, 'why_bundle'=>str]. */
function quiz_recommend($answers, $GOAL_KW, $GOAL_LABELS){
  $goal   = $answers['goal']   ?? '';
  // An unknown goal (a stale page, a retired goal) gets no recommendation rather than a guess.
  if (!isset($GOAL_LABELS[$goal])) return ['primary'=>null, 'bundle'=>null, 'goal'=>'', 'label'=>'wellness', 'why_primary'=>'', 'why_bundle'=>''];
  $format = $answers['format'] ?? 'either';

  $all = products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' ");

  // Score every product for this goal.
  $scored = [];
  foreach ($all as $p) {
    if (!quiz_matches_goal($p, $goal, $GOAL_KW)) continue;
    $s = 5;
    $s += quiz_format_score($p, $format);
    if (quiz_is_bundle($p)) $s -= 1; // singles win for a specific goal
    $scored[] = ['p'=>$p, 'bundle'=>quiz_is_bundle($p), 's'=>$s, 'price'=>(float)$p['price']];
  }
  // Stable sort: higher score first, then lower price (honest = best value).
  usort($scored, function($a,$b){ return ($b['s'] <=> $a['s']) ?: ($a['price'] <=> $b['price']); });

  // Primary = best non-bundle single; fall back to top scorer.
  $primary = null; $bundle = null;
  foreach ($scored as $x) { if (!$x['bundle']) { $primary = $x['p']; break; } }
  if (!$primary && $scored) $primary = $scored[0]['p'];

  // Bundle alternative = a pack that matches this goal. None is offered otherwise, so a goal's
  // claim is never attached to a pack that doesn't serve it.
  foreach ($scored as $x) { if ($x['bundle'] && (!$primary || (int)$x['p']['product_id'] !== (int)$primary['product_id'])) { $bundle = $x['p']; break; } }

  // Final safety net so results are never empty. The copy below says plainly that this
  // product is not the match for the chosen goal.
  $matched = (bool)$primary;
  if (!$primary && $all) $primary = $all[0];

  $label  = $GOAL_LABELS[$goal] ?? 'your goal';
  $blurbs = quiz_goal_blurbs();
  $aim    = $blurbs[$goal] ?? 'support your everyday wellness';

  $whyP = '';
  if ($primary) {
    $fmtNote = quiz_format_score($primary, $format) > 0 ? (($format==='gummies') ? ' in the format you picked' : ' as a simple daily capsule') : '';
    $whyP = $matched
      ? 'Matched to your '.$label.' goal, '.esc($primary['product_name']).' is our top single-product pick to help you '.$aim.'†'.$fmtNote.'. It is the focused, no-extras place to start.'
      : 'The Upward product for your '.$label.' goal is not on sale yet. '.esc($primary['product_name']).' is available now if another goal matters to you too.';
  }
  $whyB = '';
  if ($bundle) {
    $whyB = 'Prefer a complete routine? '.esc($bundle['product_name']).' pairs complementary formulas into one guided system — a fuller way to '.$aim.'†, at better value than buying each piece on its own.';
  }

  return ['primary'=>$primary, 'bundle'=>$bundle, 'goal'=>$goal, 'label'=>$label, 'why_primary'=>$whyP, 'why_bundle'=>$whyB];
}
