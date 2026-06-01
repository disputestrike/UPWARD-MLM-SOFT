<?php 
include("includes/header.php");
$date=date('Y-m-d');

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


if($leftamt>=2500 && $rightamt>=2500)
{

    $lesser_bv=0;
    while(($leftamt>=2500 && $rightamt>=2500)) {
    
    if (2500<=$leftamt && 2500<=$rightamt) {
    
     $left_carry_total=$leftamt-2500;
     $leftamt=$left_carry_total;
    
     $right_carry_total=$rightamt-2500;
     $rightamt=$right_carry_total;
     
     $lesser_bv=$lesser_bv+2500;
     
    }
 }
 
 
  $match = $lesser_bv;
  $lesser_bv = $lesser_bv/2500;
    
}


//BV Close


$uid=$userid;

if($lesser_bv>0){
    $lesser_bv=$lesser_bv;
}else{
    $lesser_bv=0;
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
                            
                                <?php if($_GET['msg']!=''){?>
                            <center> <h3 style="color:green;"><?php echo @$_GET['msg'];?></h3></center>  
              <?php } ?>
              
  <div class="col-md-12">
    <section class="panel widget-carousel panel-primary table-responsive">
      <header class="panel-heading">
      <h3 style="color:#fff;margin:0;padding:0; text-align: center;">MY REWARD</h3>
      
       <!--<span style="color:black;text-align:left">TOTAL TEAM BV:<?=$team_bv?></span>-->
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

          <th style="background:#29347a;color:#fff;">TOTAL LEFT SRP REQUIRED</th>
          
         <th style="background:#29347a;color:#fff;">TOTAL RIGHT SRP REQUIRED</th>
            
           <th style="background:#29347a;color:#fff;">REWARD</th>

          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
       
         <td>1</td>

          <td>REQUIRED  : 50
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 50
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>6000/- For Mobile</td>
          
          <td><?php 

          if($lesser_bv>=50) {
              $date = date('Y-m-d');
                  $rank_id=1;
              
                  $reward="6000/- For Mobile";
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
              

                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
         
            <tr>
       
         <td>2</td>

          <td>REQUIRED  : 150
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 150
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>20000/- For Laptop</td>
         
        
          <td><?php 

          if($lesser_bv>=150) {
              $date = date('Y-m-d');
                  $rank_id=2;
               
                  $reward="20000/- For Laptop";
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
                
                  ?> <?php } 
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>3</td>

         <td>REQUIRED  : 500
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 500
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>50000/- For Bike</td>
         
        
          <td><?php 

          if($lesser_bv>=500) {
              $date = date('Y-m-d');
                  $rank_id=3;
                 
                  $reward="50000/- For Bike";
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
                 
                  ?> <?php } 
                 
                  
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>4</td>

         
         <td>REQUIRED  : 2000
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 2000
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>250000/- For Mini Car</td>
         
        
          <td><?php 

          if($lesser_bv>=2000) {
              $date = date('Y-m-d');
                  $rank_id=4;
               
                  $reward="250000/- For Mini Car";
            
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
                 

                  ?> <?php } 
                  
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>5</td>

         <td>REQUIRED  : 4000
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 4000
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>750000/- For Luxury Car</td>
         
        
          <td><?php 

          if($lesser_bv>=4000) {
              $date = date('Y-m-d');
                  $rank_id=5;
                
                  $reward="750000/- For Luxury Car";
              
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
              mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
         
                  ?> <?php } 
                  
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
         <tr>
       
         <td>6</td>

        <td>REQUIRED  : 16000
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 16000
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>1500000/- Cash</td>
         
        
          <td><?php 

          if($lesser_bv>=16000) {
              $date = date('Y-m-d');
                  $rank_id=6;
                
                  $reward="1500000/- Cash";
                
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
                 
                  ?> <?php } 
                  
              }else 
              { ?> 
              	<img src="../cmsadmin/images/notqwalify.png" width="50px;"> 
              <?php } ?></td>
                     
        </tr>
        
          <tr>
       
         <td>7</td>

            <td>REQUIRED  : 32000
           <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>

          <td>REQUIRED  : 32000
          <br>
          <span>CURRENT : <?=$lesser_bv?></span>
          </td>
          
          <td>2500000/- Cash For House</td>
         
        
          <td><?php 

          if($lesser_bv>=32000) {
              $date = date('Y-m-d');
                  $rank_id=7;
                
                  $reward="2500000/- Cash For House";
             
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from reward_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
                if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO reward_achiever(`user_id`,`reward_id`,`reward`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$reward','$date','0')");
                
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