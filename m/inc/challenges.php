<?php
/* Challenge domain: free participation, private tracking, cohort community,
   moderated participant-reported results. This never creates commissions. */
require_once __DIR__.'/auth.php';

function challenge_flag($name) {
  return ops_flag((string)$name);
}
function challenge_ref($name) {
  return ops_ref((string)$name);
}
function challenges_enabled() {
  return challenge_flag('CHALLENGES_ENABLED') && challenge_ref('CHALLENGE_APPROVAL_REF') !== '';
}
function challenge_enrollment_enabled() {
  return challenges_enabled()
    && challenge_flag('CHALLENGE_ENROLLMENT_ENABLED')
    && challenge_ref('CHALLENGE_PRIVACY_REF') !== ''
    && challenge_ref('CHALLENGE_COMMUNITY_APPROVAL_REF') !== '';
}
function challenge_community_enabled() {
  return challenge_enrollment_enabled() && challenge_flag('CHALLENGE_COMMUNITY_ENABLED');
}
function challenge_public_results_enabled() {
  return challenges_enabled()
    && challenge_flag('CHALLENGE_PUBLIC_RESULTS_ENABLED')
    && challenge_ref('CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF') !== '';
}
function challenge_photos_enabled() {
  return challenge_enrollment_enabled() && challenge_flag('CHALLENGE_PHOTOS_ENABLED');
}
function challenge_require_login($next='') {
  if (logged_in()) return;
  $next = preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', (string)$next) ? $next : '/m/challenges.php';
  header('Location: /m/challenge-access.php?next='.urlencode($next));
  exit;
}
function challenge_safe_text($value, $max=500) {
  $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$value));
  return mb_substr($value, 0, (int)$max);
}
function challenge_ref_id($prefix) {
  return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)$prefix), 0, 8))
    .'-'.strtoupper(bin2hex(random_bytes(10)));
}
function challenge_event($type, $enrollmentId, $userId, $metadata=[], $actorType='participant', $actorId='') {
  $l = db(); if (!$l) return false;
  $ref = challenge_ref_id('CE');
  $type = substr(preg_replace('/[^a-z0-9_.-]/', '', strtolower((string)$type)), 0, 60);
  $userId = substr((string)$userId, 0, 110);
  $actorType = substr((string)$actorType, 0, 20);
  $actorId = substr((string)$actorId, 0, 110);
  $json = json_encode($metadata, JSON_UNESCAPED_SLASHES);
  $eid = $enrollmentId ? (int)$enrollmentId : null;
  $st = mysqli_prepare($l, "INSERT INTO m_challenge_events
    (event_ref,enrollment_id,user_id,event_type,metadata_json,actor_type,actor_id)
    VALUES (?,?,?,?,?,?,?)");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 'sisssss', $ref, $eid, $userId, $type, $json, $actorType, $actorId);
  return (bool)mysqli_stmt_execute($st);
}

function challenge_templates() {
  $out=[]; $l=db(); if(!$l) return $out;
  $q=@mysqli_query($l, "SELECT * FROM m_challenge_templates WHERE status='published' ORDER BY duration_days DESC");
  if($q) while($r=mysqli_fetch_assoc($q)) {
    $r['config'] = json_decode((string)$r['config_json'], true) ?: [];
    $out[]=$r;
  }
  return $out;
}
function challenge_template($slug) {
  $l=db(); if(!$l) return null;
  $slug=substr(preg_replace('/[^a-z0-9-]/','',strtolower((string)$slug)),0,80);
  $st=mysqli_prepare($l,"SELECT * FROM m_challenge_templates WHERE slug=? AND status='published' ORDER BY version DESC LIMIT 1");
  if(!$st) return null;
  mysqli_stmt_bind_param($st,'s',$slug); mysqli_stmt_execute($st);
  $r=mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  if($r) $r['config']=json_decode((string)$r['config_json'],true) ?: [];
  return $r;
}
function challenge_user_enrollments($userId) {
  $out=[]; $l=db(); if(!$l) return $out;
  $st=mysqli_prepare($l,"SELECT e.*,t.slug,t.title,t.duration_days,c.title cohort_title,c.starts_on,c.ends_on
    FROM m_challenge_enrollments e
    JOIN m_challenge_templates t ON t.id=e.template_id
    JOIN m_challenge_cohorts c ON c.id=e.cohort_id
    WHERE e.user_id=? AND e.status IN ('active','completed') ORDER BY e.created_at DESC");
  if(!$st) return $out;
  mysqli_stmt_bind_param($st,'s',$userId); mysqli_stmt_execute($st);
  $q=mysqli_stmt_get_result($st); while($r=mysqli_fetch_assoc($q)) $out[]=$r;
  return $out;
}
function challenge_enrollment($ref, $userId='') {
  $l=db(); if(!$l) return null;
  $ref=substr((string)$ref,0,40);
  $sql="SELECT e.*,t.slug,t.title,t.summary,t.duration_days,t.config_json,c.title cohort_title,c.starts_on,c.ends_on
    FROM m_challenge_enrollments e
    JOIN m_challenge_templates t ON t.id=e.template_id
    JOIN m_challenge_cohorts c ON c.id=e.cohort_id
    WHERE e.enrollment_ref=?";
  if($userId!=='') $sql.=" AND e.user_id=?";
  $sql.=" LIMIT 1";
  $st=mysqli_prepare($l,$sql); if(!$st) return null;
  if($userId!=='') mysqli_stmt_bind_param($st,'ss',$ref,$userId); else mysqli_stmt_bind_param($st,'s',$ref);
  mysqli_stmt_execute($st); $r=mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  if($r) $r['config']=json_decode((string)$r['config_json'],true) ?: [];
  return $r;
}
function challenge_current_enrollment($userId) {
  $rows=challenge_user_enrollments($userId);
  foreach($rows as $row) if($row['status']==='active') return challenge_enrollment($row['enrollment_ref'],$userId);
  return $rows ? challenge_enrollment($rows[0]['enrollment_ref'],$userId) : null;
}
function challenge_cohort_for_template($template) {
  $l=db(); if(!$l || !$template) return null;
  $today=date('Y-m-d');
  $tid=(int)$template['id'];
  $st=mysqli_prepare($l,"SELECT * FROM m_challenge_cohorts WHERE template_id=? AND status='open'
    AND starts_on<=? AND ends_on>=? ORDER BY starts_on DESC LIMIT 1");
  if($st) {
    mysqli_stmt_bind_param($st,'iss',$tid,$today,$today); mysqli_stmt_execute($st);
    $row=mysqli_fetch_assoc(mysqli_stmt_get_result($st)); if($row) return $row;
  }
  $start=$today;
  $end=date('Y-m-d',strtotime($start.' +'.((int)$template['duration_days']-1).' days'));
  $cohortRef=challenge_ref_id('COHORT');
  $title=date('F Y').' · '.$template['title'];
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_cohorts
    (cohort_ref,template_id,title,starts_on,ends_on,timezone,status) VALUES (?,?,?,?,?,'America/Chicago','open')
    ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
  if(!$st) return null;
  mysqli_stmt_bind_param($st,'sisss',$cohortRef,$tid,$title,$start,$end);
  if(!mysqli_stmt_execute($st)) return null;
  $id=(int)mysqli_insert_id($l);
  $q=mysqli_query($l,"SELECT * FROM m_challenge_cohorts WHERE id=".$id." LIMIT 1");
  return $q ? mysqli_fetch_assoc($q) : null;
}
function challenge_enroll($templateSlug,$displayName,$ageConfirmed,$communityAccepted) {
  if(!challenge_enrollment_enabled()) return [false,'Challenge enrollment is not open yet.',null];
  $u=current_user(); if(!$u) return [false,'Please create a free Challenge Pass or sign in.',null];
  if(!$ageConfirmed) return [false,'You must confirm you are 18 or older.',null];
  if(!$communityAccepted) return [false,'Please accept the community rules and privacy notice.',null];
  $template=challenge_template($templateSlug);
  if(!$template) return [false,'That challenge is not available.',null];
  $cohort=challenge_cohort_for_template($template);
  if(!$cohort) return [false,'We could not open a cohort right now.',null];
  $l=db(); if(!$l) return [false,'Service temporarily unavailable.',null];
  $uid=(string)$u['user_id'];
  $st=mysqli_prepare($l,"SELECT enrollment_ref FROM m_challenge_enrollments WHERE template_id=? AND cohort_id=? AND user_id=? LIMIT 1");
  $tid=(int)$template['id']; $cid=(int)$cohort['id'];
  mysqli_stmt_bind_param($st,'iis',$tid,$cid,$uid); mysqli_stmt_execute($st);
  $existing=mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if($existing) return [true,'You are already enrolled.',challenge_enrollment($existing['enrollment_ref'],$uid)];
  $displayName=challenge_safe_text($displayName,80);
  if($displayName==='') $displayName=challenge_safe_text($u['first_name'] ?: 'Upward member',80);
  $email=strtolower((string)$u['email']);
  $ref=challenge_ref_id('ENROLL');
  $privacy=challenge_ref('CHALLENGE_PRIVACY_REF');
  $community=challenge_ref('CHALLENGE_COMMUNITY_APPROVAL_REF');
  $partnerRef=substr((string)($_SESSION['mref']??''),0,40);
  $attr=attribution();
  $attrRef=$attr ? 'ATTR-'.substr(hash('sha256',json_encode($attr)),0,20) : '';
  $source=substr((string)($attr['source']??'challenge'),0,60);
  $start=date('Y-m-d'); $timezone='America/Chicago'; $age=1;
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_enrollments
    (enrollment_ref,template_id,cohort_id,user_id,email,display_name,status,start_date,timezone,source,partner_ref,attribution_ref,age_confirmed,privacy_version,community_version,consented_at)
    VALUES (?,?,?,?,?,?,'active',?,?,?,?,?,?,?,?,NOW())");
  if(!$st) return [false,'Could not enroll right now.',null];
  mysqli_stmt_bind_param($st,'siissssssssiss',$ref,$tid,$cid,$uid,$email,$displayName,$start,$timezone,$source,$partnerRef,$attrRef,$age,$privacy,$community);
  if(!mysqli_stmt_execute($st)) return [false,'Could not enroll right now.',null];
  $eid=(int)mysqli_insert_id($l);
  challenge_event('enrollment.created',$eid,$uid,['template'=>$template['challenge_key'],'cohort_ref'=>$cohort['cohort_ref']]);
  /* the "you are in" email (queue_challenge_email() in m/inc/journeys.php); an email problem never stops the enrollment */
  try {
    if(!function_exists('queue_challenge_email')) @include_once __DIR__.'/mailer.php';
    if(function_exists('queue_challenge_email')) queue_challenge_email($eid,'enrolled');
  } catch (Throwable $mailError) {}
  return [true,'Welcome to the challenge.',challenge_enrollment($ref,$uid)];
}
function challenge_day_number($enrollment) {
  $start=strtotime((string)$enrollment['start_date']);
  if(!$start) return 1;
  return max(1,min((int)$enrollment['duration_days'],(int)floor((strtotime(date('Y-m-d'))-$start)/86400)+1));
}
function challenge_checkins($enrollmentId) {
  $out=[];$l=db();if(!$l)return $out;$id=(int)$enrollmentId;
  $q=mysqli_query($l,"SELECT * FROM m_challenge_checkins WHERE enrollment_id=".$id." ORDER BY challenge_day");
  if($q) while($r=mysqli_fetch_assoc($q)) $out[(int)$r['challenge_day']]=$r;
  return $out;
}
function challenge_save_checkin($enrollment,$data) {
  if(!$enrollment) return [false,'Challenge not found.'];
  $l=db();if(!$l)return [false,'Service temporarily unavailable.'];
  $day=max(1,min((int)$enrollment['duration_days'],(int)($data['challenge_day']??challenge_day_number($enrollment))));
  $date=date('Y-m-d',strtotime($enrollment['start_date'].' +'.($day-1).' days'));
  $breakfast=challenge_safe_text($data['breakfast_note']??'',500);
  $lunch=challenge_safe_text($data['lunch_note']??'',500);
  $snack=challenge_safe_text($data['snack_note']??'',500);
  $dinner=challenge_safe_text($data['dinner_note']??'',500);
  $water=max(0,min(30,(int)($data['water_servings']??0)));
  $move=challenge_safe_text($data['movement_type']??'',80);
  $minutes=max(0,min(600,(int)($data['movement_minutes']??0)));
  $steps=max(0,min(100000,(int)($data['steps']??0)));
  $personal=challenge_safe_text($data['personal_development']??'',500);
  $gratitude=challenge_safe_text($data['gratitude']??'',500);
  $friction=substr(preg_replace('/[^a-z0-9_-]/','',strtolower((string)($data['friction_code']??''))),0,60);
  $products=[];
  foreach((array)($data['products']??[]) as $product) {
    $product=challenge_safe_text($product,80); if($product!=='') $products[]=$product;
  }
  $pjson=json_encode(array_values(array_unique($products)));
  $signals=0;
  foreach([$breakfast,$lunch,$dinner] as $v) if($v!=='') $signals++;
  if($water>0)$signals++; if($move!==''||$minutes>0||$steps>0)$signals++;
  if($personal!=='')$signals++; if($gratitude!=='')$signals++;
  $completion=(int)round(($signals/7)*100);
  $completed=$completion>=70 ? date('Y-m-d H:i:s') : null;
  $eid=(int)$enrollment['id'];
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_checkins
    (enrollment_id,challenge_day,checkin_date,breakfast_note,lunch_note,snack_note,dinner_note,water_servings,movement_type,movement_minutes,steps,product_routine_json,personal_development,gratitude,friction_code,completion_percent,completed_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE checkin_date=VALUES(checkin_date),breakfast_note=VALUES(breakfast_note),
      lunch_note=VALUES(lunch_note),snack_note=VALUES(snack_note),dinner_note=VALUES(dinner_note),
      water_servings=VALUES(water_servings),movement_type=VALUES(movement_type),movement_minutes=VALUES(movement_minutes),
      steps=VALUES(steps),product_routine_json=VALUES(product_routine_json),
      personal_development=VALUES(personal_development),gratitude=VALUES(gratitude),
      friction_code=VALUES(friction_code),completion_percent=VALUES(completion_percent),
      completed_at=VALUES(completed_at),updated_at=NOW()");
  if(!$st)return [false,'Could not save today.'];
  mysqli_stmt_bind_param($st,'iisssssisiissssis',$eid,$day,$date,$breakfast,$lunch,$snack,$dinner,$water,$move,$minutes,$steps,$pjson,$personal,$gratitude,$friction,$completion,$completed);
  if(!mysqli_stmt_execute($st))return [false,'Could not save today.'];
  challenge_event('checkin.saved',$eid,$enrollment['user_id'],['day'=>$day,'completion_percent'=>$completion]);
  return [true,'Day '.$day.' saved.'];
}
function challenge_measurements($enrollmentId) {
  $out=[];$l=db();if(!$l)return $out;$id=(int)$enrollmentId;
  $q=mysqli_query($l,"SELECT * FROM m_challenge_measurements WHERE enrollment_id=".$id);
  if($q)while($r=mysqli_fetch_assoc($q))$out[$r['phase']]=$r;
  return $out;
}
function challenge_save_measurement($enrollment,$data) {
  $l=db();if(!$l||!$enrollment)return [false,'Service temporarily unavailable.'];
  $phase=in_array(($data['phase']??''),['baseline','final'],true)?$data['phase']:'baseline';
  $number=function($key,$max=1000)use($data){$v=trim((string)($data[$key]??''));return $v!==''&&is_numeric($v)&&$v>0&&$v<=$max?(float)$v:null;};
  $eid=(int)$enrollment['id']; $weight=$number('weight',1500); $body=$number('body_fat',100);
  $jean=challenge_safe_text($data['jean_size']??'',20);
  $names=['neck','shoulders','chest','arm_r','arm_l','waist','hips','thigh_r','thigh_l','calf_r','calf_l'];
  $vals=[];foreach($names as $n)$vals[$n]=$number($n,200);
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_measurements
    (enrollment_id,phase,weight,body_fat,jean_size,neck,shoulders,chest,arm_r,arm_l,waist,hips,thigh_r,thigh_l,calf_r,calf_l,attested_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
    ON DUPLICATE KEY UPDATE weight=VALUES(weight),body_fat=VALUES(body_fat),jean_size=VALUES(jean_size),
    neck=VALUES(neck),shoulders=VALUES(shoulders),chest=VALUES(chest),arm_r=VALUES(arm_r),arm_l=VALUES(arm_l),
    waist=VALUES(waist),hips=VALUES(hips),thigh_r=VALUES(thigh_r),thigh_l=VALUES(thigh_l),
    calf_r=VALUES(calf_r),calf_l=VALUES(calf_l),attested_at=NOW(),updated_at=NOW()");
  if(!$st)return[false,'Could not save measurements.'];
  mysqli_stmt_bind_param($st,'isddsddddddddddd',$eid,$phase,$weight,$body,$jean,$vals['neck'],$vals['shoulders'],$vals['chest'],$vals['arm_r'],$vals['arm_l'],$vals['waist'],$vals['hips'],$vals['thigh_r'],$vals['thigh_l'],$vals['calf_r'],$vals['calf_l']);
  if(!mysqli_stmt_execute($st))return[false,'Could not save measurements.'];
  challenge_event('measurement.saved',$eid,$enrollment['user_id'],['phase'=>$phase]);
  return[true,ucfirst($phase).' measurements saved privately.'];
}
function challenge_media_for($enrollmentId) {
  $out=[];$l=db();if(!$l)return$out;$id=(int)$enrollmentId;
  $q=mysqli_query($l,"SELECT id,media_ref,enrollment_id,user_id,phase,mime_type,byte_size,width_px,height_px,visibility,status,created_at,updated_at FROM m_challenge_media WHERE enrollment_id=".$id." AND status='active'");
  if($q)while($r=mysqli_fetch_assoc($q))$out[$r['phase']]=$r;return$out;
}
function challenge_save_photo($enrollment,$file,$phase) {
  if(!challenge_photos_enabled())return[false,'Private progress photos are not enabled yet.'];
  if(!$enrollment||!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return[false,'Choose a photo to upload.'];
  if((int)($file['size']??0)<=0||(int)$file['size']>8*1024*1024)return[false,'Photo must be smaller than 8 MB.'];
  $phase=in_array($phase,['baseline','final'],true)?$phase:'baseline';
  $raw=@file_get_contents((string)$file['tmp_name']);if($raw===false)return[false,'Could not read that photo.'];
  $info=@getimagesizefromstring($raw);if(!$info||!in_array((int)$info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))return[false,'Use a JPG, PNG, or WebP image.'];
  $src=@imagecreatefromstring($raw);if(!$src)return[false,'That image could not be processed.'];
  $w=imagesx($src);$h=imagesy($src);if($w<100||$h<100||$w>10000||$h>10000){return[false,'Photo dimensions are not supported.'];}
  $scale=min(1,1600/max($w,$h));$nw=max(1,(int)round($w*$scale));$nh=max(1,(int)round($h*$scale));
  $dst=imagecreatetruecolor($nw,$nh);$white=imagecolorallocate($dst,255,255,255);imagefill($dst,0,0,$white);
  imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
  ob_start();imagejpeg($dst,null,86);$content=ob_get_clean();
  if(!is_string($content)||$content==='')return[false,'Could not prepare that photo.'];
  $l=db();if(!$l)return[false,'Service temporarily unavailable.'];$ref=challenge_ref_id('MEDIA');$eid=(int)$enrollment['id'];$uid=(string)$enrollment['user_id'];
  $mime='image/jpeg';$size=strlen($content);$hash=hash('sha256',$content);$null=null;
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_media(media_ref,enrollment_id,user_id,phase,mime_type,byte_size,width_px,height_px,sha256,content,visibility,status)
    VALUES(?,?,?,?,?,?,?,?,?,?,'private','active')
    ON DUPLICATE KEY UPDATE media_ref=VALUES(media_ref),mime_type=VALUES(mime_type),byte_size=VALUES(byte_size),
      width_px=VALUES(width_px),height_px=VALUES(height_px),sha256=VALUES(sha256),content=VALUES(content),
      visibility='private',status='active',updated_at=NOW()");
  if(!$st)return[false,'Could not save that photo.'];
  mysqli_stmt_bind_param($st,'sisssiiisb',$ref,$eid,$uid,$phase,$mime,$size,$nw,$nh,$hash,$null);
  mysqli_stmt_send_long_data($st,9,$content);
  if(!mysqli_stmt_execute($st))return[false,'Could not save that photo.'];
  challenge_event('photo.saved',$eid,$uid,['phase'=>$phase,'visibility'=>'private']);
  return[true,ucfirst($phase).' photo saved privately.'];
}
function challenge_delete_photo($enrollment,$phase) {
  $l=db();if(!$l||!$enrollment)return false;$phase=in_array($phase,['baseline','final'],true)?$phase:'baseline';$eid=(int)$enrollment['id'];
  $st=mysqli_prepare($l,"UPDATE m_challenge_media SET status='deleted',content='',updated_at=NOW() WHERE enrollment_id=? AND phase=?");
  mysqli_stmt_bind_param($st,'is',$eid,$phase);$ok=(bool)mysqli_stmt_execute($st);
  if($ok)challenge_event('photo.deleted',$eid,$enrollment['user_id'],['phase'=>$phase]);return$ok;
}

function challenge_moderation_status($body) {
  $body=strtolower((string)$body);
  $risk=['cure','treats','guaranteed','lose 20','melt fat','doctor says stop','medical advice','http://','https://'];
  foreach($risk as $term) if(strpos($body,$term)!==false) return 'pending';
  return 'published';
}
function challenge_add_post($enrollment,$body,$type='update') {
  if(!challenge_community_enabled())return[false,'Community posting is not open yet.'];
  $body=challenge_safe_text($body,1600);if(mb_strlen($body)<2)return[false,'Write a little more before posting.'];
  if(!rate_limit(rate_key('challenge-post'),12,600))return[false,'You are posting too quickly. Please pause.'];
  $type=in_array($type,['update','question','win','chat'],true)?$type:'update';
  $status=challenge_moderation_status($body);$ref=challenge_ref_id('POST');$l=db();
  $cid=(int)$enrollment['cohort_id'];$eid=(int)$enrollment['id'];$uid=(string)$enrollment['user_id'];$name=(string)$enrollment['display_name'];
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_posts(post_ref,cohort_id,enrollment_id,user_id,display_name,post_type,body,moderation_status) VALUES(?,?,?,?,?,?,?,?)");
  mysqli_stmt_bind_param($st,'siisssss',$ref,$cid,$eid,$uid,$name,$type,$body,$status);
  if(!mysqli_stmt_execute($st))return[false,'Could not post right now.'];
  challenge_event('community.posted',$eid,$uid,['post_ref'=>$ref,'moderation_status'=>$status]);
  return[true,$status==='published'?'Posted to your accountability group.':'Submitted for a quick moderation review.'];
}
function challenge_feed($enrollment,$limit=30) {
  $out=[];$l=db();if(!$l||!$enrollment)return$out;
  $cid=(int)$enrollment['cohort_id'];$uid=mysqli_real_escape_string($l,(string)$enrollment['user_id']);$limit=max(1,min(60,(int)$limit));
  $q=mysqli_query($l,"SELECT p.*,
    (SELECT COUNT(*) FROM m_challenge_reactions r WHERE r.post_id=p.id) reaction_count,
    EXISTS(SELECT 1 FROM m_challenge_reactions r2 WHERE r2.post_id=p.id AND r2.user_id='".$uid."') reacted
    FROM m_challenge_posts p
    WHERE p.cohort_id=".$cid." AND p.moderation_status='published'
      AND NOT EXISTS(SELECT 1 FROM m_challenge_relationships x WHERE x.owner_user_id='".$uid."'
        AND x.target_user_id=p.user_id AND x.status='active' AND x.relationship IN ('mute','block'))
    ORDER BY p.created_at DESC LIMIT ".$limit);
  if($q)while($r=mysqli_fetch_assoc($q)){
    $r['comments']=[];
    $cq=mysqli_query($l,"SELECT * FROM m_challenge_comments WHERE post_id=".(int)$r['id']." AND moderation_status='published' ORDER BY created_at ASC LIMIT 20");
    if($cq)while($c=mysqli_fetch_assoc($cq))$r['comments'][]=$c;
    $out[]=$r;
  }
  return$out;
}
function challenge_post_action($enrollment,$action,$postId,$data=[]) {
  $l=db();if(!$l||!$enrollment)return[false,'Service temporarily unavailable.'];
  $postId=(int)$postId;$cid=(int)$enrollment['cohort_id'];
  $q=mysqli_query($l,"SELECT * FROM m_challenge_posts WHERE id=".$postId." AND cohort_id=".$cid." LIMIT 1");
  $post=$q?mysqli_fetch_assoc($q):null;if(!$post)return[false,'Post not found.'];
  $uid=(string)$enrollment['user_id'];$eid=(int)$enrollment['id'];$name=(string)$enrollment['display_name'];
  if($action==='react'){
    $st=mysqli_prepare($l,"INSERT IGNORE INTO m_challenge_reactions(post_id,user_id,reaction) VALUES (?,?,'lift')");
    mysqli_stmt_bind_param($st,'is',$postId,$uid);mysqli_stmt_execute($st);return[true,'Lift sent.'];
  }
  if($action==='comment'){
    $body=challenge_safe_text($data['body']??'',800);if(mb_strlen($body)<1)return[false,'Write a comment first.'];
    $status=challenge_moderation_status($body);
    $st=mysqli_prepare($l,"INSERT INTO m_challenge_comments(post_id,enrollment_id,user_id,display_name,body,moderation_status) VALUES(?,?,?,?,?,?)");
    mysqli_stmt_bind_param($st,'iissss',$postId,$eid,$uid,$name,$body,$status);
    if(!mysqli_stmt_execute($st))return[false,'Could not add comment.'];return[true,'Comment added.'];
  }
  if($action==='report'){
    $reason=in_array(($data['reason']??''),['unsafe','spam','harassment','false_claim','other'],true)?$data['reason']:'other';
    $detail=challenge_safe_text($data['detail']??'',500);
    $st=mysqli_prepare($l,"INSERT IGNORE INTO m_challenge_reports(post_id,reporter_user_id,reason,detail) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($st,'isss',$postId,$uid,$reason,$detail);mysqli_stmt_execute($st);
    mysqli_query($l,"UPDATE m_challenge_posts SET report_count=report_count+1,moderation_status=IF(report_count>=2,'pending',moderation_status) WHERE id=".$postId);
    return[true,'Report received. Thank you for helping protect the group.'];
  }
  if(in_array($action,['mute','block'],true)){
    if(hash_equals($uid,(string)$post['user_id']))return[false,'You cannot '.$action.' yourself.'];
    $target=(string)$post['user_id'];
    $st=mysqli_prepare($l,"INSERT INTO m_challenge_relationships(owner_user_id,target_user_id,relationship,status) VALUES(?,?,?,'active')
      ON DUPLICATE KEY UPDATE status='active',updated_at=NOW()");
    mysqli_stmt_bind_param($st,'sss',$uid,$target,$action);mysqli_stmt_execute($st);
    return[true,ucfirst($action).' applied.'];
  }
  return[false,'Unknown action.'];
}
function challenge_buddy_action($enrollment,$email,$acceptId=0) {
  $l=db();if(!$l||!$enrollment)return[false,'Service temporarily unavailable.'];
  $uid=(string)$enrollment['user_id'];$cid=(int)$enrollment['cohort_id'];
  if($acceptId){
    $id=(int)$acceptId;
    $st=mysqli_prepare($l,"UPDATE m_challenge_buddies SET status='accepted',updated_at=NOW() WHERE id=? AND partner_user_id=? AND cohort_id=? AND status='pending'");
    mysqli_stmt_bind_param($st,'isi',$id,$uid,$cid);mysqli_stmt_execute($st);
    return mysqli_stmt_affected_rows($st)>0?[true,'Accountability buddy connected.']:[false,'Buddy invitation not found.'];
  }
  $email=strtolower(trim((string)$email));if(!filter_var($email,FILTER_VALIDATE_EMAIL))return[false,'Enter your buddy’s account email.'];
  $st=mysqli_prepare($l,"SELECT e.user_id FROM m_challenge_enrollments e WHERE e.cohort_id=? AND e.email=? AND e.status='active' LIMIT 1");
  mysqli_stmt_bind_param($st,'is',$cid,$email);mysqli_stmt_execute($st);$r=mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if(!$r)return[false,'That person must join this challenge cohort first.'];
  $target=(string)$r['user_id'];if(hash_equals($uid,$target))return[false,'Choose someone other than yourself.'];
  $st=mysqli_prepare($l,"INSERT INTO m_challenge_buddies(cohort_id,requester_user_id,partner_user_id,status) VALUES(?,?,?,'pending')
    ON DUPLICATE KEY UPDATE status=IF(status='declined','pending',status),updated_at=NOW()");
  mysqli_stmt_bind_param($st,'iss',$cid,$uid,$target);
  return mysqli_stmt_execute($st)?[true,'Buddy invitation sent.']:[false,'Could not send invitation.'];
}
function challenge_buddies($enrollment) {
  $out=[];$l=db();if(!$l||!$enrollment)return$out;$uid=(string)$enrollment['user_id'];$cid=(int)$enrollment['cohort_id'];
  $st=mysqli_prepare($l,"SELECT b.*,
    CASE WHEN b.requester_user_id=? THEN pe.display_name ELSE re.display_name END buddy_name,
    CASE WHEN b.partner_user_id=? THEN 1 ELSE 0 END incoming
    FROM m_challenge_buddies b
    LEFT JOIN m_challenge_enrollments re ON re.cohort_id=b.cohort_id AND re.user_id=b.requester_user_id
    LEFT JOIN m_challenge_enrollments pe ON pe.cohort_id=b.cohort_id AND pe.user_id=b.partner_user_id
    WHERE b.cohort_id=? AND (b.requester_user_id=? OR b.partner_user_id=?) ORDER BY b.created_at DESC");
  mysqli_stmt_bind_param($st,'ssiss',$uid,$uid,$cid,$uid,$uid);mysqli_stmt_execute($st);
  $q=mysqli_stmt_get_result($st);while($r=mysqli_fetch_assoc($q))$out[]=$r;return$out;
}

function challenge_submit_result($enrollment,$publicOptIn) {
  if(!$enrollment)return[false,'Challenge not found.'];
  $measure=challenge_measurements($enrollment['id']);
  $start=(float)($measure['baseline']['weight']??0);$end=(float)($measure['final']['weight']??0);
  if($start<=0||$end<=0||$end>=$start)return[false,'Save a valid baseline and final weight with a decrease first.'];
  $checks=challenge_checkins($enrollment['id']);$done=0;foreach($checks as $c)if((int)$c['completion_percent']>=70)$done++;
  $minimum=max(3,(int)ceil((int)$enrollment['duration_days']*.6));
  if($done<$minimum)return[false,'Complete at least '.$minimum.' daily check-ins before submitting a public result.'];
  $lost=round($start-$end,2);$percent=round(($lost/$start)*100,2);
  if($percent>25)return[false,'This result needs support review before it can be submitted.'];
  $public=$publicOptIn?1:0;$eid=(int)$enrollment['id'];$name=(string)$enrollment['display_name'];
  $l=db();$st=mysqli_prepare($l,"INSERT INTO m_challenge_results
    (enrollment_id,display_name,start_weight,end_weight,pounds_lost,percent_lost,days_completed,public_opt_in,participant_attested_at,moderation_status,withdrawn_at)
    VALUES(?,?,?,?,?,?,?,?,NOW(),'pending',NULL)
    ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),start_weight=VALUES(start_weight),
      end_weight=VALUES(end_weight),pounds_lost=VALUES(pounds_lost),percent_lost=VALUES(percent_lost),
      days_completed=VALUES(days_completed),public_opt_in=VALUES(public_opt_in),
      participant_attested_at=NOW(),moderation_status='pending',withdrawn_at=NULL,updated_at=NOW()");
  mysqli_stmt_bind_param($st,'isddddii',$eid,$name,$start,$end,$lost,$percent,$done,$public);
  if(!mysqli_stmt_execute($st))return[false,'Could not submit your result.'];
  challenge_event('result.submitted',$eid,$enrollment['user_id'],['public_opt_in'=>$public,'days_completed'=>$done]);
  return[true,$public?'Submitted for leaderboard review.':'Your result was saved privately.'];
}
function challenge_withdraw_result($enrollment) {
  $l=db();if(!$l||!$enrollment)return false;$eid=(int)$enrollment['id'];
  $st=mysqli_prepare($l,"UPDATE m_challenge_results SET public_opt_in=0,withdrawn_at=NOW(),updated_at=NOW() WHERE enrollment_id=?");
  mysqli_stmt_bind_param($st,'i',$eid);return(bool)mysqli_stmt_execute($st);
}
function challenge_result_for($enrollmentId) {
  $l=db();if(!$l)return null;$id=(int)$enrollmentId;
  $q=mysqli_query($l,"SELECT * FROM m_challenge_results WHERE enrollment_id=".$id." LIMIT 1");
  return$q?mysqli_fetch_assoc($q):null;
}
function challenge_public_results($limit=50) {
  $out=[];if(!challenge_public_results_enabled())return$out;$l=db();if(!$l)return$out;$limit=max(1,min(100,(int)$limit));
  $q=mysqli_query($l,"SELECT r.display_name,r.pounds_lost,r.percent_lost,r.days_completed,r.reviewed_at,
      t.title,t.duration_days,c.starts_on,c.ends_on
    FROM m_challenge_results r
    JOIN m_challenge_enrollments e ON e.id=r.enrollment_id
    JOIN m_challenge_templates t ON t.id=e.template_id
    JOIN m_challenge_cohorts c ON c.id=e.cohort_id
    WHERE r.public_opt_in=1 AND r.moderation_status='approved' AND r.withdrawn_at IS NULL
    ORDER BY r.pounds_lost DESC,r.days_completed DESC,r.reviewed_at ASC LIMIT ".$limit);
  if($q)while($r=mysqli_fetch_assoc($q))$out[]=$r;return$out;
}
