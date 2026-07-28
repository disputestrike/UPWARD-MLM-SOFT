<?php
require_once __DIR__.'/inc/challenges.php';challenge_require_login('/m/challenge.php');
$ref=substr(preg_replace('/[^A-Za-z0-9-]/','',(string)($_GET['ref']??'')),0,40);
$u=current_user();$l=db();
if(!$l||$ref===''){http_response_code(404);exit;}
$st=mysqli_prepare($l,"SELECT mime_type,content,sha256 FROM m_challenge_media WHERE media_ref=? AND user_id=? AND visibility='private' AND status='active' LIMIT 1");
$uid=(string)$u['user_id'];mysqli_stmt_bind_param($st,'ss',$ref,$uid);mysqli_stmt_execute($st);$row=mysqli_fetch_assoc(mysqli_stmt_get_result($st));
if(!$row){http_response_code(404);exit;}
$content=(string)$row['content'];
if(!hash_equals((string)$row['sha256'],hash('sha256',$content))){http_response_code(500);exit;}
header('Content-Type: '.((string)$row['mime_type']==='image/jpeg'?'image/jpeg':'application/octet-stream'));
header('Content-Length: '.strlen($content));header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
echo $content;
