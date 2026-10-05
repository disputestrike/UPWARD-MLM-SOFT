<?php
declare(strict_types=1);
require __DIR__.'/_guard.php';$PTITLE='Stockist dashboard';$ACTIVE='business';
$inv=stockist_inventory($stockistId);$moves=stockist_report_rows($stockistId,'movements',date('Y-m-d',strtotime('-30 days')),date('Y-m-d'));$purchases=stockist_report_rows($stockistId,'purchases');$sales=stockist_report_rows($stockistId,'sales',date('Y-m-d',strtotime('-30 days')),date('Y-m-d'));
require __DIR__.'/../inc/header.php';
?><main class="biz"><div class="wrap"><div class="biz-hero"><div><div class="eyebrow">Stockist panel</div><h1><?=esc($stockist['name'])?></h1><p><?=esc($stockist['city'])?> stockist account for Brand Partner <?=esc($stockist['member_id'])?>.</p></div></div><?php stockist_panel_nav('index.php');?><div class="biz-grid"><div class="biz-stat"><span>Products on hand</span><b><?=count($inv)?></b></div><div class="biz-stat"><span>30-day movements</span><b><?=count($moves)?></b></div><div class="biz-stat"><span>Purchase requests</span><b><?=count($purchases)?></b></div><div class="biz-stat"><span>30-day counter sales</span><b><?=count($sales)?></b></div></div></div></main><?php require __DIR__.'/../inc/footer.php'; ?>
