<?php 
include("includes/header.php");
$date=date('Y-m-d');

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamt=$rightamt_rank;

}else{

   $rightamt=0; 

}

$uid=$userid;

$strong_leg=0;

$weaker_leg=0;

  if($leftamt <= $rightamt){

    $strong_leg  = $rightamt;

    $weaker_leg  = $leftamt;

  }else{

    $strong_leg  = $leftamt;

    $weaker_leg  = $rightamt;

  }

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
    <section class="panel widget-carousel panel-primary">
      <header class="panel-heading">
        <h3 style="color:#fff;margin:0;padding:0; text-align: center;">MY LOYALTY BONUS/TOURS/REWARDS</h3>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

         <th style="background:#29347a;color:#fff;">RECOGINATION LEVEL</th>
         
          <th style="background:#29347a;color:#fff;">TARGET GROUP A & B TOTAL SALES IN PV</th>
          
           <th style="background:#29347a;color:#fff;">TOTAL SALES(PV)</th>
           
            <th style="background:#29347a;color:#fff;">REQUIRED GROUP A & B TOTAL SALES IN PV</th>

          <th style="background:#29347a;color:#fff;">MATCHING BONUS(RS)</th>
          
            <th style="background:#29347a;color:#fff;">LOYALTY BONUS(RS)</th>

          <th style="background:#29347a;color:#fff;">TOURS/REWARD</th>

          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
       
         <td>1</td>

          <td>ROYAL QUALIFIER</td>

          <td>100:100</td>
          
          <td>200</td>
          
           <td>
              <?php
              if($leftamt<=100){
                $total_a=100-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=100){
                $total_b=100-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 1000</td>
          <td>RS. 2000</td>
             <td></td>
          <td><?php 

          if($leftamt>=100 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='ROYAL QUALIFIER';
                  $matching_bonus=1000;
                  $loyality_bonus=2000;
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$date','0')");
                 
                //  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

         $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

            if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
               // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
               // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }


                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
         
            <tr>
       
         <td>2</td>

          <td>CAPTAIN</td>

          <td>300:300</td>

          <td>600</td>
          
          <td>
              <?php
              if($leftamt<=300){
                $total_a=300-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=300){
                $total_b=300-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          <td>RS. 3000</td>
          <td>RS. 3000</td>
             <td></td>
          <td><?php 

          if($leftamt>=300 && $rightamt>=300) {
              $date = date('Y-m-d');
                  $rank_id=2;
                  $rank_name='CAPTAIN';
                  $matching_bonus=3000;
                  $loyality_bonus=3000;
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$date','0')");
                 
                //  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
                 $tds = $loyality_bonus*5/100;
                 $deduct=$admin+$tds;
                 $rwallet = $loyality_bonus-$deduct;
                 $invoice_no=$uid.rand(10000,99999);
                 $income=$rwallet;
                
                 $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
        
                       if ($income>0) {
                
                        $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
                    
                    if ($check1<=0) {  
                     //   mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
                       // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                   }   
                   
                    }


                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>3</td>

          <td>KOHINOOR</td>

          <td>600:600</td>

          <td>1200</td>
          
            <td>
              <?php
              if($leftamt<=600){
                $total_a=600-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=600){
                $total_b=600-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          <td>RS. 6000</td>
          <td>RS. 4000</td>
          <td>1N/2D SUCCESS CAMP</td>
          <td><?php 

          if($leftamt>=600 && $rightamt>=600) {
              $date = date('Y-m-d');
                  $rank_id=3;
                  $rank_name='KOHINOOR';
                  $matching_bonus=6000;
                  $loyality_bonus=4000;
                  $tours='1N/2D SUCCESS CAMP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
              //    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
                 $tds = $loyality_bonus*5/100;
                 $deduct=$admin+$tds;
                 $rwallet = $loyality_bonus-$deduct;
                 $invoice_no=$uid.rand(10000,99999);
                 $income=$rwallet;
                
                 $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
        
                      if ($income>0) {
                
                        $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
                    
                    if ($check1<=0) {  
                        //mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
                      //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                   }   
                   
                    }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>4</td>

          <td>SILVER</td>

          <td>1200:1200</td>

          <td>2400</td>
          
           <td>
              <?php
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
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 12000</td>
          <td>RS. 8000</td>
           <td>1N/2D SUCCESS CAMP</td>
          <td><?php 

          if($leftamt>=1200 && $rightamt>=1200) {
              $date = date('Y-m-d');
                  $rank_id=4;
                  $rank_name='SILVER';
                  $matching_bonus=12000;
                  $loyality_bonus=8000;
                    $tours='1N/2D SUCCESS CAMP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
                  //   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                     $admin = $loyality_bonus*5/100;
                     $tds = $loyality_bonus*5/100;
                     $deduct=$admin+$tds;
                     $rwallet = $loyality_bonus-$deduct;
                     $invoice_no=$uid.rand(10000,99999);
                     $income=$rwallet;
                    
                     $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
            
                           if ($income>0) {
                    
                            $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
                        
                        if ($check1<=0) {  
                          //  mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
                          //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                       }   
                       
                        }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>5</td>

          <td>GOLD</td>

          <td>3000:3000</td>

          <td>6000</td>
          
          <td>
              <?php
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
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 30000</td>
          <td>RS. 15000</td>
           <td>2N/3D DOMESTIC TRIP</td>
          <td><?php 

          if($leftamt>=3000 && $rightamt>=3000) {
              $date = date('Y-m-d');
                  $rank_id=5;
                  $rank_name='GOLD';
                  $matching_bonus=30000;
                  $loyality_bonus=15000;
                    $tours='2N/3D DOMESTIC TRIP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
              //       mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
              //    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );


                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

               if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
              //  mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
              //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>6</td>

          <td>COMMANDER</td>

          <td>6000:6000</td>

          <td>12000</td>
          
           <td>
              <?php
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
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 60000</td>
          <td>RS. 30000</td>
           <td>3N/4D  GOA TRIP WITH FLIGHT</td>
          <td><?php 

          if($leftamt>=6000 && $rightamt>=6000) {
              $date = date('Y-m-d');
                  $rank_id=6;
                  $rank_name='COMMANDER';
                  $matching_bonus=60000;
                  $loyality_bonus=30000;
                    $tours='3N/4D  GOA TRIP WITH FLIGHT';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                  //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
               //   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

               if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
               // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
               // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>7</td>

          <td>PEARL</td>

          <td>12000:12000</td>

          <td>24000</td>
          
           <td>
              <?php
              if($leftamt<=12000){
                $total_a=12000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=12000){
                $total_b=12000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 120000</td>
          <td>RS. 60000</td>
           <td>3N/4D THAILAND TRIP</td>
          <td><?php 

          if($leftamt>=12000 && $rightamt>=12000) {
              $date = date('Y-m-d');
                  $rank_id=7;
                  $rank_name='PEARL';
                  $matching_bonus=120000;
                  $loyality_bonus=60000;
                    $tours='3N/4D THAILAND TRIP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               //      mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
              //    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

                if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
             //   mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
             //   mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>8</td>

          <td>TOPAZ</td>

          <td>25000:25000</td>

          <td>50000</td>
          
           <td>
              <?php
              if($leftamt<=25000){
                $total_a=25000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=25000){
                $total_b=25000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 250000</td>
          <td>RS. 100000</td>
           <td>50000 BIKE FUND</td>
          <td><?php 

          if($leftamt>=25000 && $rightamt>=25000) {
              $date = date('Y-m-d');
                  $rank_id=8;
                  $rank_name='TOPAZ';
                  $matching_bonus=250000;
                  $loyality_bonus=100000;
                   $amount=50000;
                    $tours='50000 BIKE FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                  $admin = $amount*5/100;
                  $tds = $amount*5/100;
                  $deduct=$admin+$tds;
                  $rwallet = $amount-$deduct;
                  $invoice_no=$userid.rand(1001,9999);
                  $income=$rwallet;
                  $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
    
                //     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
               //   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='BIKE FUND' and receiver_id='$userid'"));    
    
                  if ($check1<=0) {  
                        
                       // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$userid."'");
                       // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$userid','$income','0','$admin','$tds','$userid','Admin','$date','BIKE FUND','BIKE FUND','$income','$leftamt','$invoice_no','$leftamt','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                   }   
                   
                   
                    $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

               if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
              //  mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
              //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }


                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
            <tr>
       
         <td>9</td>

          <td>EMERALD</td>

          <td>50000:50000</td>

          <td>100000</td>
          
           <td>
              <?php
              if($leftamt<=50000){
                $total_a=50000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=50000){
                $total_b=50000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 500000</td>
          <td>RS. 200000</td>
           <td>3N/4D DUBAI TRIP WITH SPOUSE</td>
          <td><?php 

          if($leftamt>=50000 && $rightamt>=50000) {
              $date = date('Y-m-d');
                  $rank_id=9;
                  $rank_name='EMERALD';
                  $matching_bonus=500000;
                  $loyality_bonus=200000;
                     $tours='3N/4D DUBAI TRIP WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                //     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
              //    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

               if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
               // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
               // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }


                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
           <tr>
       
         <td>10</td>

          <td>RUBY</td>

          <td>100000:100000</td>

          <td>200000</td>
          
          <td>
              <?php
              if($leftamt<=100000){
                $total_a=100000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=100000){
                $total_b=100000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 1000000</td>
          <td>RS. 400000</td>
           <td>300000 CAR FUND</td>
          <td><?php 

          if($leftamt>=100000 && $rightamt>=100000) {
              $date = date('Y-m-d');
                  $rank_id=10;
                  $rank_name='RUBY';
                  $matching_bonus=1000000;
                  $loyality_bonus=400000;
                      $amount=300000;
                     $tours='300000 CAR FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 $admin = $amount*5/100;
                  $tds = $amount*5/100;
                  $deduct=$admin+$tds;
                  $rwallet = $amount-$deduct;
                  $invoice_no=$userid.rand(1001,9999);
                  $income=$rwallet;
                  $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
                 
                  //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
                //  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='CAR FUND' and receiver_id='$userid'"));    
    
                  if ($check1<=0) {  
                        
                       // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$userid."'");
                       // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$userid','$income','0','$admin','$tds','$userid','Admin','$date','CAR FUND','CAR FUND','$income','$leftamt','$invoice_no','$leftamt','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                   }   
                   
                   
                    $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

                if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
              //  mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
               // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }


                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>11</td>

          <td>PLATINUM</td>

          <td>250000:250000</td>

          <td>500000</td>
          
           <td>
              <?php
              if($leftamt<=250000){
                $total_a=250000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=250000){
                $total_b=250000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 2500000</td>
          <td>RS. 1100000</td>
           <td>6N/7D SWITZ. & PARIS WITH SPOUSE</td>
          <td><?php 

          if($leftamt>=250000 && $rightamt>=250000) {
              $date = date('Y-m-d');
                  $rank_id=11;
                  $rank_name='PLATINUM';
                  $matching_bonus=2500000;
                  $loyality_bonus=1100000;
                     $tours='6N/7D SWITZ. & PARIS WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
              //       mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
             //     mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

              if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
             //   mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
              //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>12</td>

          <td>DIAMOND</td>

          <td>500000:500000</td>

          <td>1000000</td>
          
           <td>
              <?php
              if($leftamt<=500000){
                $total_a=500000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=500000){
                $total_b=500000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 5000000</td>
          <td>RS. 2100000</td>
           <td>7N/8D SINGAPORE MALAYSIA & CRUISE WITH FAMILY</td>
          <td><?php 

          if($leftamt>=500000 && $rightamt>=500000) {
              $date = date('Y-m-d');
                  $rank_id=12;
                  $rank_name='DIAMOND';
                  $matching_bonus=5000000;
                  $loyality_bonus=2100000;
                     $tours='7N/8D SINGAPORE MALAYSIA & CRUISE WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                //     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
               //   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                 $admin = $loyality_bonus*5/100;
         $tds = $loyality_bonus*5/100;
         $deduct=$admin+$tds;
         $rwallet = $loyality_bonus-$deduct;
         $invoice_no=$uid.rand(10000,99999);
         $income=$rwallet;
        
         $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];

              if ($income>0) {
        
                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='Loality Income' and receiver_id='$uid'"));    
            
            if ($check1<=0) {  
               // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
              //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Loality Income','Loality Income','$income','$weaker_leg','$invoice_no','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
           }   
           
            }

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>13</td>

          <td>D. DIAMOND</td>

          <td>1000000:1000000</td>

          <td>2000000</td>
          
           <td>
              <?php
              if($leftamt<=1000000){
                $total_a=1000000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1000000){
                $total_b=1000000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 10000000</td>
          <td></td>
           <td>1500000 HOME FUND</td>
          <td><?php 

          if($leftamt>=1000000 && $rightamt>=1000000) {
              $date = date('Y-m-d');
                  $rank_id=13;
                  $rank_name='D. DIAMOND';
                  $matching_bonus=10000000;
                  $loyality_bonus='';
                     $amount=1500000;
                     $tours='1500000 HOME FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                  
                   $admin = $amount*5/100;
                  $tds = $amount*5/100;
                  $deduct=$admin+$tds;
                  $rwallet = $amount-$deduct;
                  $invoice_no=$userid.rand(1001,9999);
                  $income=$rwallet;
                  $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
                // 
                     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                
              //    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                $check1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where ttype='HOME FUND' and receiver_id='$userid'"));    
    
                  if ($check1<=0) {  
                        
                     //   mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$userid."'");
                     //   mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$userid','$income','0','$admin','$tds','$userid','Admin','$date','HOME FUND','HOME FUND','$income','$leftamt','$invoice_no','$leftamt','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
                   }  

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
           <tr>
       
         <td>14</td>

          <td>TR. DIAMOND</td>

          <td>1500000:1500000</td>

          <td>3000000</td>
          
           <td>
              <?php
              if($leftamt<=1500000){
                $total_a=1500000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=1500000){
                $total_b=1500000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 15000000</td>
          <td></td>
           <td>6N/7D FIJI WITH SPOUSE</td>
          <td><?php 

          if($leftamt>=1500000 && $rightamt>=1500000) {
              $date = date('Y-m-d');
                  $rank_id=14;
                  $rank_name='TR. DIAMOND';
                  $matching_bonus=15000000;
                  $loyality_bonus='';
                     $tours='6N/7D FIJI WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                  //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
             //     mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>15</td>

          <td>VENUS</td>

          <td>2500000:2500000</td>

          <td>5000000</td>
          
           <td>
              <?php
              if($leftamt<=2500000){
                $total_a=2500000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=2500000){
                $total_b=2500000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 25000000</td>
          <td></td>
           <td>6N/7D MALDIVES WITH FAMILY</td>
          <td><?php 

          if($leftamt>=2500000 && $rightamt>=2500000) {
              $date = date('Y-m-d');
                  $rank_id=15;
                  $rank_name='VENUS';
                  $matching_bonus=25000000;
                  $loyality_bonus='';
                     $tours='6N/7D MALDIVES WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                   //  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
                 // mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>16</td>

          <td>MERCURY</td>

          <td>5000000:5000000</td>

          <td>10000000</td>
          
           <td>
              <?php
              if($leftamt<=5000000){
                $total_a=5000000-$leftamt;  
              }else{
                $total_a="0"; 
              }
              
              if($rightamt<=5000000){
                $total_b=5000000-$rightamt;  
              }else{
                $total_b="0"; 
              }
              
              echo $total_a.':'.$total_b;
              ?>
          </td>
          
          <td>RS. 50000000</td>
          <td></td>
           <td>6N/7D MAURITIUS WITH FAMILY</td>
          <td><?php 

          if($leftamt>=5000000 && $rightamt>=5000000) {
              $date = date('Y-m-d');
                  $rank_id=16;
                  $rank_name='MERCURY';
                  $matching_bonus=50000000;
                  $loyality_bonus='';
                     $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                  //   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$matching_bonus','$loyality_bonus','$tours','$date','0')");
                 
                 // mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>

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