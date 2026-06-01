<?php 
include("includes/header.php");
$date=date('Y-m-d');

$strong_leg=0;

$weaker_leg=0;

//BV Close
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

//BV Close

//RBV
$querys1_rbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Lost BV' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank_rbv=$querys1_rbv['totalleftamount'];

if ($leftamt_rank_rbv>0) {

   $leftamt_rbv=$leftamt_rank_rbv;

}else{

   $leftamt_rbv=0; 

}

$querys12_rbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Lost BV' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank_rbv=$querys12_rbv['totalrightamount'];

if ($rightamt_rank_rbv>0) {

   $rightamt_rbv=$rightamt_rank_rbv;

}else{

   $rightamt_rbv=0; 

}

//RBV Close

//echo $leftamt; echo "<br>"; echo $rightamt; die;

$team_bv=$leftamt+$rightamt;
$team_rbv=$leftamt_rbv+$rightamt_rbv;

$total_bv=($leftamt+$rightamt+$leftamt_rbv+$rightamt_rbv);

$grand_left=$leftamt+$leftamt_rbv;
$grand_right=$rightamt+$rightamt_rbv;

 if($grand_left <= $grand_right){
   
    $strong_leg  = $grand_right;
    $weaker_leg  = $grand_left;
  
  }else{
      
    $strong_leg  = $grand_left;
    $weaker_leg  = $grand_right;
  }

$uid=$userid;

//stronger leg and weaker leg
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
                            
                                <?php if($_GET['msg']!=''){?>
                            <center> <h3 style="color:green;"><?php echo @$_GET['msg'];?></h3></center>  
              <?php } ?>
              
  <div class="col-md-12">
    <section class="panel widget-carousel panel-primary table-responsive">
      <header class="panel-heading">
      <h3 style="color:#fff;margin:0;padding:0; text-align: center;">MY LEVEL</h3>
      
       <span style="color:black;text-align:left">TOTAL TEAM BV:<?=$team_bv?> / TOTAL TEAM RBV:<?=$team_rbv?></span>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

         <th style="background:#29347a;color:#fff;">LEVEL</th>
         
          <th style="background:#29347a;color:#fff;">TOTAL TEAM (BV+RBV) REQUIRED</th>
          
           <th style="background:#29347a;color:#fff;">(BV+RBV) REQUIRED IN POWER LEG</th>
           
            <th style="background:#29347a;color:#fff;">(BV+RBV) REQUIRED IN WEAKER LEG</th>
            
          <!--  <th style="background:#29347a;color:#fff;">REWARD</th>-->

          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
       
         <td>1</td>

          <td>BRONZE</td>
          <td>REQUIRED  : 4000
           <br>
          <span>CURRENT : <?=$total_bv?></span>
          </td>

          <td>REQUIRED  : 2400
          <br>
          <span>CURRENT : <?=$strong_leg?></span>
          </td>
          
           <td> REQUIRED  : 1600
           <br>
          <span>CURRENT : <?=$weaker_leg?></span>
           </td>
          
        <!--   <td>10000</td>-->
          
          <td><?php 

          if($strong_leg>=2400 && $weaker_leg>=1600 && $total_bv>=4000) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  $reward="";
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$date','0')");
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>SILVER</td>
          
            <td>REQUIRED : 10000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td>REQUIRED : 6000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 4000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          <!-- <td>10000</td>-->
        
          <td><?php 

          if($strong_leg>=6000 && $weaker_leg>=4000 && $total_bv>=10000) {
              $date = date('Y-m-d');
                  $rank_id=2;
                  $rank_name='SILVER';
                  $reward="";
                 // $matching_bonus=3000;
                 // $loyality_bonus=3000;
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$date','0')");
                 
             mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>SILVER STAR</td>

          <td>REQUIRED : 30000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td>REQUIRED : 18000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 12000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
         <!-- <td>10000</td>-->
          <td><?php 

           if($strong_leg>=18000 && $weaker_leg>=12000 && $total_bv>=30000) {
              $date = date('Y-m-d');
                  $rank_id=3;
                  $rank_name='SILVER STAR';
                  $reward="";
                 // $matching_bonus=6000;
                //  $loyality_bonus=4000;
                //  $tours='1N/2D SUCCESS CAMP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>GOLD</td>
          
           <td>REQUIRED : 50000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 30000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 20000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
           <!--<td>10000</td>-->
         
          <td><?php 

           if($strong_leg>=30000 && $weaker_leg>=20000 && $total_bv>=50000) {
              $date = date('Y-m-d');
                  $rank_id=4;
                  $rank_name='GOLD';
                  $reward="";
                 // $matching_bonus=12000;
                  //$loyality_bonus=8000;
                 //   $tours='1N/2D SUCCESS CAMP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

           <td>PEARL</td>
           
           <td>REQUIRED : 100000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 60000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 40000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
        <!--   <td>10000</td>-->
          <td><?php 

            if($strong_leg>=60000 && $weaker_leg>=40000 && $total_bv>=100000) {
              $date = date('Y-m-d');
                  $rank_id=5;
                  $rank_name='PEARL';
                  $reward="";
                 // $matching_bonus=30000;
                 // $loyality_bonus=15000;
                  //  $tours='2N/3D DOMESTIC TRIP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );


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

        <td>PLATINUM</td>
        
          <td>REQUIRED : 170000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 102000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 68000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          <!-- <td>10000</td>-->
        
          <td><?php 

         if($strong_leg>=102000 && $weaker_leg>=68000 && $total_bv>=170000) {
              $date = date('Y-m-d');
                  $rank_id=6;
                  $rank_name='PLATINUM';
                  $reward="";
                  //$matching_bonus=60000;
                  //$loyality_bonus=30000;
                    //$tours='3N/4D  GOA TRIP WITH FLIGHT';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

           <td>TOPAZ</td>

        <td>REQUIRED : 250000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td>REQUIRED : 150000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 100000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
          <!-- <td>10000</td>-->
          <td><?php 

         if($strong_leg>=150000 && $weaker_leg>=100000 && $total_bv>=250000) {
              $date = date('Y-m-d');
                  $rank_id=7;
                  $rank_name='TOPAZ';
                  $reward="";
                //  $matching_bonus=120000;
                //  $loyality_bonus=60000;
                 //   $tours='3N/4D THAILAND TRIP';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

         <td>EMERALD</td>

        <td>REQUIRED : 500000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td>REQUIRED : 300000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 200000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
         <!--  <td>10000</td>-->
         
          <td><?php 

         if($strong_leg>=300000 && $weaker_leg>=200000 && $total_bv>=500000) {
              $date = date('Y-m-d');
                  $rank_id=8;
                  $rank_name='EMERALD';
                  $reward="";
                 // $matching_bonus=250000;
                 // $loyality_bonus=100000;
                  // $amount=50000;
                  //  $tours='50000 BIKE FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                  $admin = $amount*5/100;
                  $tds = $amount*5/100;
                  $deduct=$admin+$tds;
                  $rwallet = $amount-$deduct;
                  $invoice_no=$userid.rand(1001,9999);
                  $income=$rwallet;
                  $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
    
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

         <td>RUBY</td>
         
         <td>REQUIRED : 1000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 600000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 400000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
          <!-- <td>10000</td>-->
          <td><?php 

        if($strong_leg>=600000 && $weaker_leg>=400000 && $total_bv>=1000000) {
              $date = date('Y-m-d');
                  $rank_id=9;
                  $rank_name='RUBY';
                  $reward="";
                 // $matching_bonus=500000;
                 // $loyality_bonus=200000;
                 //    $tours='3N/4D DUBAI TRIP WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

         <td>SAPPHIRE</td>
         
          <td>REQUIRED : 1500000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 900000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 600000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
         <!-- <td>10000</td>-->
          <td><?php 

           if($strong_leg>=900000 && $weaker_leg>=600000 && $total_bv>=1500000) {
              $date = date('Y-m-d');
                  $rank_id=10;
                  $rank_name='SAPPHIRE';
                  $reward="";
                 // $matching_bonus=1000000;
                 // $loyality_bonus=400000;
                   //   $amount=300000;
                     //$tours='300000 CAR FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 $admin = $amount*5/100;
                  $tds = $amount*5/100;
                  $deduct=$admin+$tds;
                  $rwallet = $amount-$deduct;
                  $invoice_no=$userid.rand(1001,9999);
                  $income=$rwallet;
                  $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>DIAMOND</td>
          
            <td>REQUIRED : 2000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 1200000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 800000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          <!-- <td>10000</td>-->
        
          <td><?php 

           if($strong_leg>=1200000 && $weaker_leg>=800000 && $total_bv>=2000000) {
              $date = date('Y-m-d');
                  $rank_id=11;
                  $rank_name='DIAMOND';
                  $reward="";
                  //$matching_bonus=2500000;
                 // $loyality_bonus=1100000;
                  //   $tours='6N/7D SWITZ. & PARIS WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

           <td>BLUE DIAMOND</td>

           <td>REQUIRED : 4000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td>REQUIRED : 2400000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 1600000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          <!-- <td>10000</td>-->
         
          <td><?php 

           if($strong_leg>=2400000 && $weaker_leg>=1600000 && $total_bv>=4000000) {
              $date = date('Y-m-d');
                  $rank_id=12;
                  $rank_name='BLUE DIAMOND';
                  $reward="";
                  //$matching_bonus=5000000;
                 /// $loyality_bonus=2100000;
                  //   $tours='7N/8D SINGAPORE MALAYSIA & CRUISE WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>EXECUTIVE DIAMOND</td>
          
          <td>REQUIRED : 6000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 3600000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 2400000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
         <!--  <td>10000</td>-->
          <td><?php 

         if($strong_leg>=3600000 && $weaker_leg>=2400000 && $total_bv>=6000000) {
              $date = date('Y-m-d');
                  $rank_id=13;
                  $rank_name='EXECUTIVE DIAMOND';
                  $reward="";
                  //$matching_bonus=10000000;
                  //$loyality_bonus='';
                   //  $amount=1500000;
                    // $tours='1500000 HOME FUND';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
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
                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                
               mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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

          <td>MERCURY</td>
          
          <td>REQUIRED : 10000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 6000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 4000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
         <!--  <td>10000</td>-->
          <td><?php 

          if($strong_leg>=6000000 && $weaker_leg>=4000000 && $total_bv>=10000000) {
              $date = date('Y-m-d');
                  $rank_id=14;
                  $rank_name='MERCURY';
                  $reward="";
                  //$matching_bonus=15000000;
                 // $loyality_bonus='';
                 //    $tours='6N/7D FIJI WITH SPOUSE';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
                  
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>15</td>

          <td>VENUS</td>
          
           <td>REQUIRED : 20000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 12000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 8000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
        <!--  <td>10000</td>-->
          <td><?php 

         if($strong_leg>=12000000 && $weaker_leg>=8000000 && $total_bv>=20000000) {
              $date = date('Y-m-d');
                  $rank_id=15;
                  $rank_name='VENUS';
                  $reward="";
                //  $matching_bonus=25000000;
                  //$loyality_bonus='';
                   //  $tours='6N/7D MALDIVES WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>16</td>

          <td>CROWN</td>
          
           <td>REQUIRED : 50000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 30000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 20000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
         <!-- <td>10000</td>-->
          <td><?php 

         if($strong_leg>=30000000 && $weaker_leg>=20000000 && $total_bv>=50000000) {
              $date = date('Y-m-d');
                  $rank_id=16;
                  $rank_name='CROWN';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
        <tr>
       
         <td>17</td>

          <td>CROWN AMBASSADOR</td>
          
          <td>REQUIRED : 100000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 60000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 40000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
         <!--  <td>10000</td>-->
          <td><?php 

          if($strong_leg>=60000000 && $weaker_leg>=40000000 && $total_bv>=100000000) {
              $date = date('Y-m-d');
                  $rank_id=17;
                  $rank_name='CROWN AMBASSADOR';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
        <tr>
       
         <td>18</td>

          <td>EXECUTIVE CROWN AMBASSADOR</td>
          
          <td>REQUIRED : 200000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 120000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 80000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
          <!-- <td>10000</td>-->
          <td><?php 

         if($strong_leg>=120000000 && $weaker_leg>=80000000 && $total_bv>=200000000) {
              $date = date('Y-m-d');
                  $rank_id=18;
                  $rank_name='EXECUTIVE CROWN AMBASSADOR';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>19</td>

          <td>BRAND AMBASSADOR</td>
          
          <td>REQUIRED : 400000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 240000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 160000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
           <!--<td>10000</td>-->
          <td><?php 

           if($strong_leg>=240000000 && $weaker_leg>=160000000 && $total_bv>=400000000) {
              $date = date('Y-m-d');
                  $rank_id=19;
                  $rank_name='BRAND AMBASSADOR';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
        <tr>
       
         <td>20</td>

          <td>EXECUTIVE BRAND AMBASSADOR</td>
          
          <td>REQUIRED : 600000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 360000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 240000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
          <!-- <td>10000</td>-->
          <td><?php 

          if($strong_leg>=360000000 && $weaker_leg>=240000000 && $total_bv>=600000000) {
              $date = date('Y-m-d');
                  $rank_id=20;
                  $rank_name='EXECUTIVE BRAND AMBASSADOR';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
        <tr>
       
         <td>21</td>

          <td>UNIVERSAL BRAND AMBASSADOR</td>
          
          <td>REQUIRED : 1000000000
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

          <td>REQUIRED : 600000000
           <br>
          <span>CURRENT : <?=$strong_leg?></span></td>
          
           <td>REQUIRED : 400000000
            <br>
          <span>CURRENT : <?=$weaker_leg?></span></td>
          
          <!-- <td>10000</td>-->
          <td><?php 

          if($strong_leg>=600000000 && $weaker_leg>=400000000 && $total_bv>=1000000000) {
              $date = date('Y-m-d');
                  $rank_id=21;
                  $rank_name='UNIVERSAL BRAND AMBASSADOR';
                  $reward="";
                //  $matching_bonus=50000000;
                //  $loyality_bonus='';
                  //   $tours='6N/7D MAURITIUS WITH FAMILY';
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from level_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO level_achiever(`user_id`, `reward_id`,`reward`,`matching_bonus`,`royality_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$reward','$loyality_bonus','$tours','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `level`='$rank_id',`level_name`='$rank_name' where user_id='".$f['user_id']."'" );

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
              <!-- <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>-->
        <script>
             function getConfirmation(idd,rankid,statusss)
                {
                   
                   // alert(idd);
                    var retVal = confirm("Do you want to redeem this reward ?");
                    if (retVal == true)
                    {
                        //alert("User wants to continue!");
                          //window.location="cancel-request.php?id="+idd+"&status="+statuss;
                          window.location="update-rank.php?user="+idd+"&status="+statusss+"&rank="+rankid;
                        //return true;
                    } 
                    else
                    {
                        //alert("User does not want to cancel the request!");
                        return false;
                    }
                }
        </script>
        

    </body>
</html>