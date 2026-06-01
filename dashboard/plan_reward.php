<?php include("includes/header.php");
$date=date('Y-m-d');
$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration"));
$userid=$f['user_id'];
// $check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as bv from amount_detail where user_id='$userid'"));


// $total_silver=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Silver') and  income_id='".$f['user_id']."'"));


// $total_gold=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Gold') and  income_id='".$f['user_id']."'"));

// $total_platinum=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Platinum') and  income_id='".$f['user_id']."'"));

// $total_diamond=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Diamond') and  income_id='".$f['user_id']."'"));

// $total_double_diamond=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Double Diamond') and  income_id='".$f['user_id']."'"));


// $total_ruby=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Ruby') and  income_id='".$f['user_id']."'"));


// $total_ruby=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Ruby') and  income_id='".$f['user_id']."'"));

// $total_sapphire=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Sapphire') and  income_id='".$f['user_id']."'"));

// $total_emerald=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Emerald') and  income_id='".$f['user_id']."'"));

// $total_ambassador=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Ambassador') and  income_id='".$f['user_id']."'"));


// $total_cambassador=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) from matrix_downline where down_id IN (SELECT user_id FROM user_registration WHERE rank='Crown Ambassador') and  income_id='".$f['user_id']."'"));


// this code start total count pv left and right

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$leftamt=$querys1['totalleftamount'];

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$rightamt=$querys12['totalrightamount'];

$total_pv=$leftamt+$rightamt;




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
                                    <h4 class="page-title">Rewards


</h4>
                                    <ol class="breadcrumb p-0 m-0">
                                       
                                        <li>
                                            <a href="#">Policy Section</a>
                                        </li>
                                        <li class="active">
                                           Our Plan
                                        </li>
                                    </ol>
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->

                        <div class="row">
              
  <div class="col-md-12">
    <section class="panel widget-carousel panel-primary">
      <header class="panel-heading">
        <h3 style="color:#fff;margin:0;padding:0; text-align: center;">AWARD & REWARD</h3>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
        <th style="background:#29347a;color:#fff;">S_No</th>
          <th style="background:#29347a;color:#fff;">GROUP A</th>
          <th style="background:#29347a;color:#fff;">GROUP B</th>
          <th style="background:#29347a;color:#fff;">TOTAL</th>
          <th style="background:#29347a;color:#fff;">RECOGINATION</th>
          <th style="background:#29347a;color:#fff;">BONUS</th>
          <th style="background:#29347a;color:#fff;">TOURS/REWARD</th>
          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
         <td>1</td>
          <td>500 PV</td>
          <td>500 PV</td>
          <td>1000 PV</td>
          <td>Executive</td>
          <td>3000</td>
          <td>1N/2D BOOT</td>
          <td><?php 
                
                         if($f['rank']==1)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
                     
        </tr>
         
      <tr>
         <td>2</td>
         <td>1000 PV</td>
         <td> 1000  PV</td>
          <td>3000 PV</td>
          <td>Silver</td>
          <td>8000</td>
          <td>1N/2D BOOT</td>
           <td><?php 
                if($f['rank']==2)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
        
          <tr>
          <td>3</td>
          <td>2000 PV</td>
          <td>2000 PV</td>
          <td>7000 PV</td>
          <td>Gold</td>
          <td>15000</td>
          <td>2N/3D HILL STATION TRIP</td>
         <td><?php 
                if($f['rank']==3)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
           <tr>
                <td>4</td>
          <td>4000 PV</td>
         <td>4000 PV</td>
          <td>15000 PV</td>
          <td>Royal Gold</td>
          <td>25000</td>
          <td>3N/4D TRIP TO GOA</td>
          <td><?php 
                 if($f['rank']==4)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
           <tr>
                <td>5</td>
          <td>8000 PV</td>
         <td>8000 PV</td>
          <td>31000 PV</td>
          <td>Pearl</td>
          <td>50000</td>
          <td>3N/4D TRIP TO THAILAND</td>
          <td><?php 
                if($f['rank']>=5)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
           <tr>
                <td>6</td>
          <td>16000 PV</td>
         <td>16000 PV</td>
          <td>63000 PV</td>
          <td>Topaz</td>
          <td>110000</td>
          <td>3N/4D TRIP TO BALI</td>
           <td><?php 
                 if($f['rank']>=6)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
          <tr>
          <td>7</td>
          <td>31000 PV</td>
          <td>31000 PV</td>
          <td>125000 PV</td>
          <td>Emerald</td>
          <td>200000</td>
          <td>3N/4D DUBAI WITH WIFE</td>
           <td><?php 
                 if($f['rank']>=7)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
        
          <tr>
               <td>8</td>
          <td>62500 PV</td>
         <td>62500 PV</td>
          <td>250000 PV</td>
          <td>Ruby</td>
          <td>450000</td>
          <td>4N/5D HONG & MACC WITH WIFE</td>
           <td><?php 
                if($f['rank']>=8)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
        
          <tr>
               <td>9</td>
          <td>125000 PV</td>
         <td>125000 PV</td>
          <td>500000 PV</td>
          <td>Platinum</td>
          <td>1000000</td>
          <td>4N/5D RUSSIA WITH WIFE</td>
          <td><?php 
               if($f['rank']>=9)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
        
          <tr>
               <td>10</td>
          <td>250000 PV</td>
         <td>250000 PV</td>
          <td>1000000 PV</td>
          <td>Diamond</td>
          <td>2000000</td>
          <td>7N/8D SINGA. & MALA. CRUISE FAMILY</td>
           <td><?php 
                if($f['rank']>=10)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>11</td>
          <td>500000 PV</td>
         <td>500000 PV</td>
          <td>2000000 PV</td>
          <td>D.Diamond</td>
          <td></td>
          <td>6N/7D SWITZ. & PARIS WITH FAMILY</td>
 <td><?php 
                if($f['rank']>=11)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
          <tr>
              <td>12</td>
          <td>500000 PV</td>
         <td>500000 PV</td>
          <td>3000000 PV</td>
          <td>TR. DIAMOND</td>
          <td></td>
          <td>6N/7D FIJI WITH WIFE</td>
 <td><?php 
               if($f['rank']>=12)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>13</td>
          <td>1000000 PV</td>
         <td>1000000 PV</td>
          <td>5000000 PV</td>
          <td>Venus</td>
          <td></td>
          <td>6N/7D MALDIVES WITH FAMILY</td>
 <td><?php 
               if($f['rank']>=13)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>14</td>
          <td>2500000 PV</td>
         <td>2500000 PV</td>
          <td>10000000 PV</td>
          <td>Mercury</td>
          <td></td>
          <td>6N/7D MAURITIUS WITH FAMILY</td>
 <td><?php 
               if($f['rank']>=14)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>15</td>
          <td>5000000 PV</td>
         <td>5000000 PV</td>
          <td>20000000 PV</td>
          <td>Crown</td>
          <td></td>
          <td>6N/7D LONDON WITH FAMILY</td>
          <td><?php 
                if($f['rank']>=15)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>16</td>
          <td>10000000 PV</td>
         <td>10000000 PV</td>
          <td>40000000 PV</td>
          <td>CR.Ambassador</td>
          <td></td>
          <td>6N/7D AUSTRALIA WITH FAMILY</td>
           <td><?php 
               if($f['rank']>=16)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
                              <?php } ?></td>
        </tr>
         <tr>
              <td>16</td>
          <td>20000000 PV</td>
         <td>20000000 PV</td>
          <td>80000000 PV</td>
          <td>PV Global.Ambassador</td>
          <td></td>
          <td>10N/11D USA WITH FAMILY</td>
 <td><?php 
              if($f['rank']>=17)
                              {
                                ?> 
                                  
                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php

                              }
                              
                               
                              else 
                              { ?> 
                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 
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