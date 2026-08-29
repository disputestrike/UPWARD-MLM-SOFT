<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/m/inc/reconciliation.php';
$force=in_array('--force',$argv??[],true);$result=reconciliation_run(null,null,$force);echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";exit(!empty($result['ok'])?0:1);
