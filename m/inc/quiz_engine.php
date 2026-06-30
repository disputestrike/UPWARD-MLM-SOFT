<?php
/* Product-Finder Quiz engine — pure logic, NO HTML / NO output.
   Safe to include from quiz.php (and reusable elsewhere). Depends on lib.php
   helpers: products(), $GOAL_KW, $GOAL_LABELS. */
require_once __DIR__.'/lib.php';

/* Wellness-goal copy for the quiz (goal => short, non-medical "why this goal" line).
   Mirrors the keys in $GOAL_LABELS / $GOAL_KW from lib.php. NO disease/treatment claims. */
function quiz_goal_blurbs(){
  return [
    'weight'   => 'support a lighter, leaner feeling and steady metabolism',
    'energy'   => 'fuel clean, all-day energy without the afternoon crash',
    'gut'      => 'feel less bloated with everyday digestive balance',
    'sleep'    => 'wind down, ease everyday stress, and rest better',
    'joints'   => 'move comfortably and support everyday flexibility',
    'immunity' => 'keep your everyday defenses strong and resilient',
    'focus'    => 'find sharper focus and steady mental clarity',
    'reset'    => 'reset your routine with a complete, guided system',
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
  $kws = $GOAL_KW[$goal] ?? [];
  $nm  = strtolower($p['product_name'] ?? '');
  foreach ($kws as $k) { if ($k !== '' && strpos($nm, strtolower($k)) !== false) return true; }
  return false;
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
  $goal   = $answers['goal']   ?? 'reset';
  if (!isset($GOAL_KW[$goal])) $goal = 'reset';
  $format = $answers['format'] ?? 'either';

  $all = products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' ");

  // Score every product for this goal.
  $scored = [];
  foreach ($all as $p) {
    if (!quiz_matches_goal($p, $goal, $GOAL_KW)) continue;
    $s = 5;
    $s += quiz_format_score($p, $format);
    if (quiz_is_bundle($p)) $s += ($goal === 'reset') ? 1 : -1; // singles win for specific goals; bundles fit "reset"
    $scored[] = ['p'=>$p, 'bundle'=>quiz_is_bundle($p), 's'=>$s, 'price'=>(float)$p['price']];
  }
  // Stable sort: higher score first, then lower price (honest = best value).
  usort($scored, function($a,$b){ return ($b['s'] <=> $a['s']) ?: ($a['price'] <=> $b['price']); });

  // Primary = best non-bundle single; fall back to top scorer.
  $primary = null; $bundle = null;
  foreach ($scored as $x) { if (!$x['bundle']) { $primary = $x['p']; break; } }
  if (!$primary && $scored) $primary = $scored[0]['p'];

  // Bundle alternative = best bundle for this goal; else best "reset" bundle; else any bundle.
  foreach ($scored as $x) { if ($x['bundle'] && (!$primary || (int)$x['p']['product_id'] !== (int)$primary['product_id'])) { $bundle = $x['p']; break; } }
  if (!$bundle) {
    $resetKw = $GOAL_KW['reset'] ?? ['bundle'];
    foreach ($all as $p) {
      if (!quiz_is_bundle($p)) continue;
      if ($primary && (int)$p['product_id'] === (int)$primary['product_id']) continue;
      foreach ($resetKw as $k) { if ($k!=='' && strpos(strtolower($p['product_name']), strtolower($k)) !== false) { $bundle = $p; break 2; } }
    }
  }
  if (!$bundle) { // last resort: any bundle that isn't the primary
    foreach ($all as $p) { if (quiz_is_bundle($p) && (!$primary || (int)$p['product_id'] !== (int)$primary['product_id'])) { $bundle = $p; break; } }
  }

  // Final safety net so results are never empty.
  if (!$primary && $all) $primary = $all[0];

  $label  = $GOAL_LABELS[$goal] ?? 'your goal';
  $blurbs = quiz_goal_blurbs();
  $aim    = $blurbs[$goal] ?? 'support your everyday wellness';

  $whyP = '';
  if ($primary) {
    $fmtNote = ($format==='gummies') ? ' in the easy, great-tasting format you picked' : (($format==='capsules') ? ' as a simple daily capsule' : '');
    $whyP = 'Matched to your '.$label.' goal, '.esc($primary['product_name']).' is our top single-product pick to help you '.$aim.$fmtNote.'. It is the focused, no-extras place to start.';
  }
  $whyB = '';
  if ($bundle) {
    $whyB = 'Prefer a complete routine? '.esc($bundle['product_name']).' pairs complementary formulas into one guided system — a fuller way to '.$aim.', at better value than buying each piece on its own.';
  }

  return ['primary'=>$primary, 'bundle'=>$bundle, 'goal'=>$goal, 'label'=>$label, 'why_primary'=>$whyP, 'why_bundle'=>$whyB];
}
