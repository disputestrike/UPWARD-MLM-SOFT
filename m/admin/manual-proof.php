<?php
require_once __DIR__.'/inc.php';admin_guard();require_once __DIR__.'/../inc/operations_control.php';
if(!admin_role_allows(['finance','admin'])){http_response_code(403);exit('Finance or admin role required.');}
$id=(int)($_GET['id']??0);$db=db();$stmt=$db->prepare('SELECT proof_file,proof_mime,submission_ref,order_ref FROM m_manual_payment_submissions WHERE id=? LIMIT 1');$stmt->bind_param('i',$id);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();
if(!$row||!admin_order_in_scope($db,(string)$row['order_ref'])){http_response_code(404);exit('Proof not found.');}   /* another country's proof reads as missing for a country-limited operator */$path=manual_payment_upload_dir().DIRECTORY_SEPARATOR.basename((string)$row['proof_file']);if(!is_file($path)){http_response_code(404);exit('Proof file unavailable.');}
header('Content-Type: '.(string)$row['proof_mime']);header('Content-Length: '.filesize($path));header('Content-Disposition: inline; filename="'.preg_replace('/[^A-Za-z0-9_-]/','',(string)$row['submission_ref']).'"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');readfile($path);
