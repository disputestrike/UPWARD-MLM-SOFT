<?php
declare(strict_types=1);
require_once __DIR__.'/../inc/person_auth.php';
require_once __DIR__.'/../inc/stockists.php';
business_require_login();
$person=business_current_person();$db=db();$stockist=stockist_for_member((string)($person['legacy_distributor_id']??''));
if(!$stockist){$PTITLE='Stockist access';$ACTIVE='business';require __DIR__.'/../inc/header.php';echo '<main class="biz"><div class="wrap"><div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Stockist panel</h1><p>Your Brand Partner account is not an active stockist yet.</p></div><a class="btn btn-teal" href="/m/stockist/apply.php">Apply to become a stockist</a></div></div></main>';require __DIR__.'/../inc/footer.php';exit;}
$stockistId=(string)$stockist['stockist_id'];
function stockist_panel_nav(string $active): void { $items=['index.php'=>'Dashboard','stock.php'=>'Stock','orders.php'=>'Orders','purchase.php'=>'Purchases','sales.php'=>'Counter sales','transfers.php'=>'Transfers','reports.php'=>'Reports'];echo '<div class="tree-toolbar">';foreach($items as$href=>$label){$cls=$active===$href?'btn btn-teal':'btn btn-out';echo '<a class="'.$cls.'" href="/m/stockist/'.esc($href).'">'.esc($label).'</a>';}echo '</div>'; }
