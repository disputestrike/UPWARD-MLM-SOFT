<?php 
include("includes/header.php");
$date=date('Y-m-d');

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank/10;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamt=$rightamt_rank/10;

}else{

   $rightamt=0; 

}

$uid=$userid;

/*$strong_leg=0;

$weaker_leg=0;*/

 /* if($leftamt <= $rightamt){

    $strong_leg  = $rightamt;

    $weaker_leg  = $leftamt;

  }else{

    $strong_leg  = $leftamt;

    $weaker_leg  = $rightamt;

  }*/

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
        <h3 style="color:#fff;margin:0;padding:0; text-align: center;">MY RANK</h3>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

         <th style="background:#29347a;color:#fff;">RECOGINATION LEVEL</th>
         
          <th style="background:#29347a;color:#fff;">LTV</th>
          <th style="background:#29347a;color:#fff;">Qualifying Volume (QV)</th>
       
       
          
            <th style="background:#29347a;color:#fff;">Max QV SINGLE Leg</th>

         

          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
       
         <td>1</td>

          <td>Associate</td>

          <td>500</td>
          <td>1000</td>
            <td>500</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
         
              <tr>
       
         <td>2</td>

          <td>Supervisor</td>

          <td>1500</td>
          <td>2000</td>
            <td>1500</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>

           <tr>
       
         <td>3</td>

          <td>Consultant</td>

          <td>3000</td>
          <td>4000</td>
            <td>3000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>



           <tr>
       
         <td>4</td>

          <td>Platinum</td>

          <td>5000</td>
          <td>7000</td>
            <td>5000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>

          <tr>
       
         <td>5</td>

          <td>Elite</td>

          <td>7500</td>
          <td>10500</td>
            <td>7000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>


                  <tr>
       
         <td>6</td>

          <td>Sapphire</td>

          <td>10000</td>
          <td>15000</td>
            <td>10000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>


         <tr>
       
         <td>7</td>

          <td>Ruby</td>

          <td>15000</td>
          <td>20000</td>
            <td>13000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>

        <tr>
       
         <td>8</td>

          <td>Emerald</td>

          <td>20000</td>
          <td>35000</td>
            <td>15000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>


               <tr>
       
         <td>9</td>

          <td>Diamond</td>

          <td>30000</td>
          <td>50000</td>
            <td>20000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>

        <tr>
         <td>10</td>

          <td>Blue Diamond </td>

          <td>40000</td>
          <td>75000</td>
            <td>25000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>



         <tr>
         <td>11</td>

          <td>Black Diamond</td>

          <td>40000</td>
          <td>150000</td>
            <td>50000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>


        <tr>
         <td>11</td>

          <td>Crown Diamond</td>

          <td>50000</td>
          <td>300000</td>
            <td>100000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
              }else 
              { ?> 
                <img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>


         <tr>
         <td>12</td>

          <td>Crown Ambassador</td>

          <td>50000</td>
          <td>500000</td>
            <td>125000</td>
         <!--  <td><?php if($leftamt<200) {
              $pv1=200-$leftamt;
            }else{
               $pv1=0;
            }if($rightamt<100) {
              $pv2=100-$rightamt;
            }else{
               $pv2=0;
            } ?>[<?php echo number_format($pv1,2); ?> : <?php echo number_format($pv2,2); ?>]</td>
          
          <td>3000</td> -->
          
          <td><?php 

          if($leftamt>=200 && $rightamt>=100) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='BRONZE';
                  
                  $loyality_bonus=3000;
            ?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
              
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