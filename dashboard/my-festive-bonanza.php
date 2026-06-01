<?php 
include("includes/header.php");
$date=date('Y-m-d');

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='2022-09-15' and date<='2022-11-23'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='2022-09-15' and date<='2022-11-23'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamt=$rightamt_rank;

}else{

   $rightamt=0; 

}

$uid=$userid;
//$rank=$f['rank'];
//$user_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT reward_id FROM `rank_achiever` WHERE user_id='$userid' and date>='2022-07-07' and date<='2022-09-07' ORDER by reward_id ASC LIMIT 1"));

?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <title>Welcome</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        

        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="js/modernizr.min.js"></script>
		<style>
		.table-striped>tbody>tr:nth-of-type(even) {
			background-color: #ebf2f2;
			font-weight:bold;
			color:#000;
		}
		.table-striped>tbody>tr:nth-of-type(odd) {
			background-color: #bed5dd;
			font-weight:bold;
			color:#000;
		}
		</style>
    </head>


    <body>

        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
            <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->



            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
                 <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">

                         <div class="row">
                            <div class="col-xs-12">
                                <div class="page-title-box">
                                  <!--  <h4 class="page-title">LOYALTY BONUS & TOURS/REWARDS

-->
</h4>
                                   <!-- <ol class="breadcrumb p-0 m-0">
                                       
                                        <li>
                                            <a href="#">Policy Section</a>
                                        </li>
                                        <li class="active">
                                           Our Plan
                                        </li>
                                    </ol>-->
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->

                        <div class="row">
              
  <div class="col-md-12">
    <section class="panel widget-carousel panel-primary table-responsive">
      <header class="panel-heading">
        <h3 style="color:#fff;margin:0;padding:0; text-align: center;">FESTIVAL BONANZA [15 SEPTEMBER 2022 TO 23 NOVEMBER 2022]</h3>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

         <th style="background:#29347a;color:#fff;">LEVEL</th>
         
          <th style="background:#29347a;color:#fff;">MOBILE/SOUND SYSTEM</th>
          
           <th style="background:#29347a;color:#fff;">LED/FRIDGE</th>
           
            <th style="background:#29347a;color:#fff;">LAPTOP/PROJECTOR</th>
            <th style="background:#29347a;color:#fff;">ELECTRIC BIKE</th>

        </tr>
        <?php
        
        $user_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT reward_id FROM `rank_achiever` WHERE user_id='$userid' and date<'2022-09-15' ORDER by reward_id DESC LIMIT 1"));
        $rank=$user_rank['reward_id'];

        ?>
       
        <?php if($rank<1){?> 
        <tr>
       
         <td>1</td>

          <td>FRESHER</td>
          <td>TARGET [A: 800PV B:800PV]<br>
          REQUIRED [<?php
              if($leftamt<=800){
                $total_a=800-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=800){
                $total_b=800-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
             echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=800 && $rightamt>=800 && $rank<1) {

              $date = date('Y-m-d');
                  $reward_id=1;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 1500PV B:1500PV]
          <br>
          REQUIRED [<?php
              if($leftamt<=1500){
                $total_a=1500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1500){
                $total_b=1500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=1500 && $rightamt>=1500 && $rank<1) {
              $date = date('Y-m-d');
                  $reward_id=1;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 2000PV B:2000PV]<br>
          REQUIRED [<?php
              if($leftamt<=2000){
                $total_a=2000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2000){
                $total_b=2000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2000 && $rightamt>=2000 && $rank<1) {
              $date = date('Y-m-d');
                  $reward_id=1;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
           <td>TARGET [A: 3000PV B:3000PV]<br>
          REQUIRED [<?php
              if($leftamt<=3000){
                $total_a=3000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3000){
                $total_b=3000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3000 && $rightamt>=3000 && $rank<1) {
              $date = date('Y-m-d');
                  $reward_id=1;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
      <?php if($rank==1){?>     
        <tr>
       
         <td>2</td>

          <td>ROYAL QUALIFIER</td>
          <td>TARGET [A: 800PV B:800PV]<br>
          REQUIRED [<?php
              if($leftamt<=800){
                $total_a=800-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=800){
                $total_b=800-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=800 && $rightamt>=800 && $rank==1) {
              $date = date('Y-m-d');
                  $reward_id=2;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 1500PV B:1500PV]<br>
          REQUIRED [<?php
              if($leftamt<=1500){
                $total_a=1500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1500){
                $total_b=1500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=1500 && $rightamt>=1500 && $rank==1) {
              $date = date('Y-m-d');
                  $reward_id=2;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 2000PV B:2000PV]<br>
          REQUIRED [<?php
              if($leftamt<=2000){
                $total_a=2000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2000){
                $total_b=2000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2000 && $rightamt>=2000 && $rank==1) {
              $date = date('Y-m-d');
                  $reward_id=2;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
           <td>TARGET [A: 3000PV B:3000PV]<br>
          REQUIRED [<?php
              if($leftamt<=3000){
                $total_a=3000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3000){
                $total_b=3000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3000 && $rightamt>=3000 && $rank==1) {
              $date = date('Y-m-d');
                  $reward_id=2;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
         <?php if($rank==2){?> 
        <tr>
       
         <td>3</td>

          <td>CAPTAIN</td>
          <td>TARGET [A: 1200PV B:1200PV]<br>
          REQUIRED [<?php
              if($leftamt<=1200){
                $total_a=1200-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1200){
                $total_b=1200-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=1200 && $rightamt>=1200 && $rank==2) {
              $date = date('Y-m-d');
                  $reward_id=3;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 1800PV B:1800PV]<br>
          REQUIRED [<?php
              if($leftamt<=1800){
                $total_a=1800-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1800){
                $total_b=1800-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=1800 && $rightamt>=1800 && $rank==2) {
              $date = date('Y-m-d');
                  $reward_id=3;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 2500PV B:2500PV]<br>
          REQUIRED [<?php
              if($leftamt<=2500){
                $total_a=2500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2500){
                $total_b=2500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2500 && $rightamt>=2500 && $rank==2) {
              $date = date('Y-m-d');
                  $reward_id=3;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
           <td>TARGET [A: 3500PV B:3500PV]<br>
          REQUIRED [<?php
              if($leftamt<=3500){
                $total_a=3500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3500){
                $total_b=3500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3500 && $rightamt>=3500 && $rank==2) {
              $date = date('Y-m-d');
                  $reward_id=3;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
         <?php if($rank==3){?> 
        <tr>
       
         <td>4</td>

          <td>KOHINOOR</td>
          <td>TARGET [A: 1500PV B:1500PV]<br>
          REQUIRED [<?php
              if($leftamt<=1500){
                $total_a=1500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1500){
                $total_b=1500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=1500 && $rightamt>=1500 && $rank==3) {
              $date = date('Y-m-d');
                  $reward_id=4;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 2000PV B:2000PV]<br>
          REQUIRED [<?php
              if($leftamt<=2000){
                $total_a=2000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2000){
                $total_b=2000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2000 && $rightamt>=2000 && $rank==3) {
              $date = date('Y-m-d');
                  $reward_id=4;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 3000PV B:3000PV]<br>
          REQUIRED [<?php
              if($leftamt<=3000){
                $total_a=3000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3000){
                $total_b=3000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3000 && $rightamt>=3000 && $rank==3) {
              $date = date('Y-m-d');
                  $reward_id=4;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
           <td>TARGET [A: 4000PV B:4000PV]<br>
          REQUIRED [<?php
              if($leftamt<=4000){
                $total_a=4000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=4000){
                $total_b=4000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=4000 && $rightamt>=4000 && $rank==3) {
              $date = date('Y-m-d');
                  $reward_id=4;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
        <?php if($rank==4){?> 
        <tr>
       
         <td>5</td>

          <td>SILVER</td>
          <td>TARGET [A: 2000PV B:2000PV]<br>
          REQUIRED [<?php
              if($leftamt<=2000){
                $total_a=2000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2000){
                $total_b=2000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2000 && $rightamt>=2000 && $rank==4) {
              $date = date('Y-m-d');
                  $reward_id=5;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 2500PV B:2500PV]<br>
          REQUIRED [<?php
              if($leftamt<=2500){
                $total_a=2500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2500){
                $total_b=2500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2500 && $rightamt>=2500 && $rank==4) {
              $date = date('Y-m-d');
                  $reward_id=5;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 3500PV B:3500PV]<br>
          REQUIRED [<?php
              if($leftamt<=3500){
                $total_a=3500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3500){
                $total_b=3500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3500 && $rightamt>=3500 && $rank==4) {
              $date = date('Y-m-d');
                  $reward_id=5;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
          
           <td>TARGET [A: 4500PV B:4500PV]<br>
          REQUIRED [<?php
              if($leftamt<=4500){
                $total_a=4500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=4500){
                $total_b=4500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=4500 && $rightamt>=4500 && $rank==4) {
              $date = date('Y-m-d');
                  $reward_id=5;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?> 
        
         <?php if($rank==5){?> 
        <tr>
       
         <td>6</td>

          <td>GOLD</td>
          <td>TARGET [A: 2500PV B:2500PV]<br>
          REQUIRED [<?php
              if($leftamt<=2500){
                $total_a=2500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2500){
                $total_b=2500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=2500 && $rightamt>=2500 && $rank==5) {
              $date = date('Y-m-d');
                  $reward_id=6;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 3000PV B:3000PV]<br>
          REQUIRED [<?php
              if($leftamt<=3000){
                $total_a=3000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3000){
                $total_b=3000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3000 && $rightamt>=3000 && $rank==5) {
              $date = date('Y-m-d');
                  $reward_id=6;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 4000PV B:4000PV]<br>
          REQUIRED [<?php
              if($leftamt<=4000){
                $total_a=4000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=4000){
                $total_b=4000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=4000 && $rightamt>=4000 && $rank==5) {
              $date = date('Y-m-d');
                  $reward_id=6;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
          <td>TARGET [A: 5000PV B:5000PV]<br>
          REQUIRED [<?php
              if($leftamt<=5000){
                $total_a=5000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=5000){
                $total_b=5000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=5000 && $rightamt>=5000 && $rank==5) {
              $date = date('Y-m-d');
                  $reward_id=6;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
        
        <?php if($rank==6){?> 
        <tr>
       
         <td>7</td>

          <td>COMMANDER</td>
          <td>TARGET [A: 3000PV B:3000PV]<br>
          REQUIRED [<?php
              if($leftamt<=3000){
                $total_a=3000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3000){
                $total_b=3000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3000 && $rightamt>=3000 && $rank==6) {
              $date = date('Y-m-d');
                  $reward_id=7;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 3500PV B:3500PV]<br>
          REQUIRED [<?php
              if($leftamt<=3500){
                $total_a=3500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3500){
                $total_b=3500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3500 && $rightamt>=3500 && $rank==6) {
              $date = date('Y-m-d');
                  $reward_id=7;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 4500PV B:4500PV]<br>
          REQUIRED [<?php
              if($leftamt<=4500){
                $total_a=4500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=4500){
                $total_b=4500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=4500 && $rightamt>=4500 && $rank==6) {
              $date = date('Y-m-d');
                  $reward_id=7;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
          <td>TARGET [A: 6000PV B:6000PV]<br>
          REQUIRED [<?php
              if($leftamt<=6000){
                $total_a=6000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=6000){
                $total_b=6000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=6000 && $rightamt>=6000 && $rank==6) {
              $date = date('Y-m-d');
                  $reward_id=7;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
        
         <?php if($rank==7){?> 
        <tr>
       
         <td>8</td>

          <td>PEARL</td>
          <td>TARGET [A: 3500PV B:3500PV]<br>
          REQUIRED [<?php
              if($leftamt<=3500){
                $total_a=3500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=3500){
                $total_b=3500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=3500 && $rightamt>=3500 && $rank==7) {
              $date = date('Y-m-d');
                  $reward_id=8;
                  $reward_name='MOBILE/SOUND SYSTEM';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          <td>TARGET [A: 4000PV B:4000PV]<br>
          REQUIRED [<?php
              if($leftamt<=4000){
                $total_a=4000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=4000){
                $total_b=4000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                 echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=4000 && $rightamt>=4000 && $rank==7) {
              $date = date('Y-m-d');
                  $reward_id=8;
                  $reward_name='LED/FRIDGE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
           <td>TARGET [A: 5000PV B:5000PV]<br>
          REQUIRED [<?php
              if($leftamt<=5000){
                $total_a=5000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=5000){
                $total_b=5000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=5000 && $rightamt>=5000 && $rank==7) {
              $date = date('Y-m-d');
                  $reward_id=8;
                  $reward_name='LAPTOP/PROJECTOR';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
          
          <td>TARGET [A: 7500PV B:7500PV]<br>
          REQUIRED [<?php
              if($leftamt<=7500){
                $total_a=7500-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=7500){
                $total_b=7500-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
                echo 'A: '.$total_a.'PV B: '.$total_b.'PV';
              ?>]
          <br>
          <?php 

          if($leftamt>=7500 && $rightamt>=7500 && $rank==7) {
              $date = date('Y-m-d');
                  $reward_id=8;
                  $reward_name='ELECTRIC BIKE';
        
          	?><center><img src="../cmsadmin/images/qualified.png" width="35px;"></center><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from festival_bonanza where user_id='".$f['user_id']."' and (reward_id='$reward_id' and reward='$reward_name')"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO festival_bonanza(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$reward_id','$reward_name','$date','0')");
                 
                 //mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              <center><img src="../cmsadmin/images/notqwalify.png" width="35px;"></center>
              <?php } ?>
          
          </td>
                     
        </tr>
        <?php } ?>
        
      </table>
    </section>
  </div>
</div>
                              <!-- Bootstrap Modals -->
                  
                       
                        <!-- end row -->

                    </div> <!-- container -->

            <!-- content -->

              <?php  include("includes/footer.php"); ?>
            </div>


            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->


        </div>
        <!-- END wrapper -->
        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!-- Sparkline charts -->
        <script src="js/jquery.sparkline.min.js"></script>
        <script src="js/jquery.profile.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

    </body>
</html>