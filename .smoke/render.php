<?php
putenv('APP_ENV=test');
$page = $argv[1]; parse_str($argv[2] ?? '', $get); $_GET = $get; $_SERVER['REQUEST_URI'] = '/m/'.$page.($argv[2]??'' ? '?'.$argv[2] : ''); $_SERVER['SCRIPT_NAME'] = '/m/'.$page; $_SERVER['REQUEST_METHOD']='GET';
require '/workspace/m/inc/lib.php';
if (($argv[3] ?? '') === 'admin') { $_SESSION['m_admin']=1; $_SESSION['m_admin_last_seen']=time(); $_SESSION['m_admin_authenticated_at']=time(); }
if (($argv[3] ?? '') === 'cart') { $_SESSION['mcart']=[900301=>2,900302=>1]; $_SESSION['m_country']='NG'; }
ob_start();
chdir('/workspace/m'.(($argv[3] ?? '') === 'admin' ? '/admin' : ''));
require '/workspace/m/'.$page;
$html = ob_get_clean();
echo strlen($html)." bytes\n";
foreach (['Prices in','₦','Countries &amp; rates','Pricing','Member price','Fatal','Warning','Notice','Deprecated'] as $needle) if (strpos($html, $needle) !== false) echo "  has: $needle\n";
if (getenv('DUMP')) { $text = preg_replace('/\s+/u', ' ', strip_tags(preg_replace('~<(script|style)[^>]*>.*?</\1>~s', '', $html))); echo $text, "\n"; }
