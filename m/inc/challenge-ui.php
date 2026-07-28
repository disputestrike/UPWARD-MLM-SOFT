<?php
function challenge_dashboard_open($enrollment,$active='today'){
  $ref=rawurlencode((string)$enrollment['enrollment_ref']);
  $links=[
    'today'=>['/m/challenge.php?e='.$ref,'Today'],
    'progress'=>['/m/challenge-progress.php?e='.$ref,'Progress'],
    'community'=>['/m/challenge-community.php?e='.$ref,'Community'],
    'results'=>['/m/challenge-results.php','Leaderboard'],
  ];
  echo '<main class="ch-shell ch-dashboard"><div class="ch-wrap ch-dash-grid"><aside class="ch-side">';
  echo '<div class="ch-brand">UPWARD <span style="color:#f4a660">Together</span></div><nav>';
  foreach($links as $key=>$link)echo '<a class="'.($active===$key?'on':'').'" href="'.esc($link[0]).'">'.esc($link[1]).'</a>';
  echo '</nav><div class="mini">'.esc($enrollment['title']).'<br>Day '.challenge_day_number($enrollment).' of '.(int)$enrollment['duration_days'].'<br><br><a href="/m/challenges.php" style="padding:0;color:#fff">Switch challenge →</a></div></aside><div class="ch-main">';
}
function challenge_dashboard_close(){echo '</div></div></main>';}
function challenge_initials($name){
  $parts=preg_split('/\s+/',trim((string)$name));$out='';
  foreach(array_slice($parts,0,2) as $part)$out.=mb_strtoupper(mb_substr($part,0,1));
  return $out?:'U';
}
function challenge_relative_time($value){
  $ts=strtotime((string)$value);if(!$ts)return'';
  $d=time()-$ts;
  if($d<60)return'just now';if($d<3600)return floor($d/60).'m ago';if($d<86400)return floor($d/3600).'h ago';
  if($d<604800)return floor($d/86400).'d ago';return date('M j',$ts);
}
