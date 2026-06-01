<?php include("includes/header.php");
$date=date('Y-m-d');
$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='left' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

$querys2_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrytamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='right' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rytamt_rank=$querys2_rank['totalrytamount'];
// if ($leftamt_rank>0) {

//   $leftamt=$leftamt_rank;
// }else{

//   $leftamt=0; 
    
// }
// $querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
// $rightamt_rank=$querys12_rank['totalrightamount'];
// if ($rightamt_rank>0) {
//   $rightamt=$rightamt_rank;
// }else{
//   $rightamt=0; 
// }
//  $uid=$userid;
//  $strong_leg=0;
//  $weaker_leg=0;
//  if($leftamt <= $rightamt){
//     $strong_leg  = $rightamt;
//     $weaker_leg  = $leftamt;
//   }else{
//     $strong_leg  = $leftamt;
//     $weaker_leg  = $rightamt;
//     }

// echo $strong_leg;
// echo '<br>';
// echo $weaker_leg;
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

                      <!-- <div class="row">

                            <div class="col-xs-12">

                                <div class="page-title-box">

                                    <h4 class="page-title">Plan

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

                        </div> -->

                        <!-- end row -->



                        <div class="row">

              

  <div class="col-md-12">

    <section class="panel widget-carousel panel-primary">

      <header class="panel-heading">

        <h3 style="color:#fff;margin:0;padding:0; text-align: center;"> Bonus Rewards</h3>

      </header> 

    <div class="table-responsive">

      <table class="table table-bordered table-striped" style="background-color: #fff;">

        <tr>

        <th style="background:#29347a;color:#fff;">S_No</th>

          <th style="background:#29347a;color:#fff;">RANK</th>

          <th style="background:#29347a;color:#fff;">POINTS</th>

          <!--<th style="background:#29347a;color:#fff;">MATCHING</th>-->

           <!--<th style="background:#29347a;color:#fff;">BONUS</th>-->

          <!--<th style="background:#29347a;color:#fff;">RECOGINATION</th>-->

           <th style="background:#29347a;color:#fff;">REWARD</th> 

          <!--<th style="background:#29347a;color:#fff;">TOURS/REWARD</th>-->

          <th style="background:#29347a;color:#fff;">STATUS</th>

        </tr>

          <tr>

         <td>1</td>
         <td>EXECUTIVE</td>
          <td>5</td>
          <td>Rs 500</td>
          <td><?php 

      if($leftamt_rank>=5 && $rytamt_rank>=5) {
                            $bonus_amount=500;
                            // echo "select * from rank_achiever where `user_id`='$uid' and `reward_id`='1'";die();
                 $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='1'"));
                 if($data=='0'){
                 reward_bonus('Admin', $uid, $bonus_amount,'1','EXECUTIVE');
}
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

          <tr>

         <td>2</td>
         <td>SMART</td>
          <td>20</td>
          <td>Rs 1200</td>
          <td><?php 

      if($leftamt_rank>=25 && $rytamt_rank>=25) {
                            $bonus_amount=1200;
    $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='2'"));
  if($data=='0'){
                 reward_bonus('Admin', $uid, $bonus_amount,'2','SMART');
}
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

          <tr>

         <td>3</td>
         <td>SILVER</td>
          <td>50</td>
          <td>4K</td>
          <td><?php 
      if($leftamt_rank>=75 && $rytamt_rank>=75) {
                            $bonus_amount=4000;
                                $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='3'"));
  if($data=='0'){
                 reward_bonus('Admin', $uid, $bonus_amount,'3','SILVER');
}
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

         <tr>

         <td>4</td>
         <td>ROYAL SILVER</td>
          <td>100</td>
          <td>10K</td>
          <td><?php 

        if($leftamt_rank>=175 && $rytamt_rank>=175) {
                            $bonus_amount=10000;
                                               $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='4'"));
  if($data=='0'){
                 reward_bonus('Admin', $uid, $bonus_amount,'4','ROYAL SILVER');
}
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

       <tr>

         <td>5</td>
         <td>ROYAL GOLD</td>
          <td>250</td>
          <td>20K</td>
          <td><?php 
        if($leftamt_rank>=425 && $rytamt_rank>=425) {
                            $bonus_amount=20000;
        $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='5'"));
  if($data=='0'){
                 reward_bonus('Admin', $uid, $bonus_amount,'5','ROYAL GOLD');
}
                   
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

          <tr>

         <td>6</td>
         <td>ROYAL STAR</td>
          <td>500</td>
           <td>35K</td>
          <td><?php 

       if($leftamt_rank>=925&& $rytamt_rank>=925) {
                            $bonus_amount=35000;
                       $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='6'"));
  if($data=='0'){          
                 reward_bonus('Admin', $uid, $bonus_amount,'6','ROYAL STAR');
}
                   
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

        <tr>

         <td>7</td>
         <td>ROYAL PEARL</td>
          <td>1000</td>
            <td>70K</td>
          <td><?php 

           if($leftamt_rank>=1925 && $rytamt_rank>=1925) {
                            $bonus_amount=70000;
    $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='7'"));
  if($data=='0'){  
                 reward_bonus('Admin', $uid, $bonus_amount,'7','ROYAL PEARL');
}
                   
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

       <tr>

         <td>8</td>
         <td>ROYAL RUBY</td>
          <td>1500</td>
          <td>1.20 lac</td>
          <td><?php 


           if($leftamt_rank>=3425 && $rytamt_rank>=3425) {
                            $bonus_amount=120000;
         $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='8'"));
  if($data=='0'){  
                 reward_bonus('Admin', $uid, $bonus_amount,'8','ROYAL RUBY');
  }                     
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

         <tr>

         <td>9</td>
         <td>PLATINUM</td>
          <td>2500</td>
          <td>1.90 lac</td>
          <td><?php 

           if($leftamt_rank>=5925 && $rytamt_rank>=5925) {
                            $bonus_amount=190000;
                                     $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='9'"));
  if($data=='0'){ 
                 reward_bonus('Admin', $uid, $bonus_amount,'9','PLATINUM');
  }                      
                            ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

    <tr>

         <td>10</td>
         <td>ROYAL PLATINUM</td>
          <td>5000</td>
          <td>3.80 lac</td>
          <td><?php 

           if($leftamt_rank>=10925 && $rytamt_rank>=10925) {
                            $bonus_amount=380000;
                                               $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='10'"));
  if($data=='0'){                 
                 reward_bonus('Admin', $uid, $bonus_amount,'10','ROYAL PLATINUM'); 
                 
  }         
                 ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>

 <tr>

         <td>11</td>
         <td>EMERLAND</td>
          <td>10000</td>
          <td>7.5 lac</td>
          <td><?php 

      if($leftamt_rank>=20925 && $rytamt_rank>=20925) {
                            $bonus_amount=750000;
         $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='11'"));
  if($data=='0'){ 
                 reward_bonus('Admin', $uid, $bonus_amount,'11','EMERLAND'); 
  }
                 ?> 
                            
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>12</td>
         <td>ROYAL EMERLAND</td>
          <td>25000</td>
          <td>15 lac</td>
          <td><?php 

    
      if($leftamt_rank>=45925 && $rytamt_rank>=45925) {
                            $bonus_amount=1500000;
              $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='12'"));
  if($data=='0'){                     
                 reward_bonus('Admin', $uid, $bonus_amount,'12','ROYAL EMERLAND');
  }
                 ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>13</td>
         <td>DIAMOND</td>
          <td>50000</td>
          <td>30 lac</td>
          <td><?php 

   
      if($leftamt_rank>=95925 && $rytamt_rank>=95925) {
                            $bonus_amount=3000000;
                     $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='13'"));
  if($data=='0'){                     
                 reward_bonus('Admin', $uid, $bonus_amount,'13','DIAMOND'); 
  }     
                 ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>14</td>
         <td>BLACK DIAMOND</td>
          <td>100000</td>
          <td>70 lac</td>
          <td><?php 

   
      if($leftamt_rank>=195925 && $rytamt_rank>=195925) {
                            $bonus_amount=7000000;
                              $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='14'"));
  if($data=='0'){                 
                 reward_bonus('Admin', $uid, $bonus_amount,'14','BLACK DIAMOND'); 
  }     
                 ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>15</td>
         <td>ROYAL DIAMOND</td>
          <td>250000</td>
          <td>1.5 CR</td>
          <td><?php 

      if($leftamt_rank>=445925 && $rytamt_rank>=445925) {
                            $bonus_amount=15000000;
                              $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='15'"));
  if($data=='0'){                             
                 reward_bonus('Admin', $uid, $bonus_amount,'15','ROYAL DIAMOND'); 
  }             
                 ?>
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>16</td>
         <td>CROWN AMBASSADOR</td>
          <td>500000</td>
          <td>3 CR</td>
          <td><?php 

 
      if($leftamt_rank>=945925 && $rytamt_rank>=945925) {
                            $bonus_amount=30000000;
                                             $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='16'"));
  if($data=='0'){            
                 reward_bonus('Admin', $uid, $bonus_amount,'16','CROWN AMBASSADOR'); 
  }             
                 ?>
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>17</td>
         <td>ROYAL AMBASSADOR</td>
          <td>750000</td>
          <td>6 CR</td>
          <td><?php 
      if($leftamt_rank>=1695925 && $rytamt_rank>=1695925) {
                            $bonus_amount=60000000;
                     $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='17'"));
  if($data=='0'){                  
                 reward_bonus('Admin', $uid, $bonus_amount,'17','ROYAL AMBASSADOR'); 
  }                 
                 
                 ?>
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>
 <tr>

         <td>18</td>
         <td>BRAND AMBASSADOR</td>
          <td>1000000</td>
          <td>8 CR</td>
          <td><?php 

      if($leftamt_rank>=2695925 && $rytamt_rank>=2695925) {
                            $bonus_amount=80000000;
                             $data=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where `user_id`='$uid' and `reward_id`='18'"));
  if($data=='0'){                     
                 reward_bonus('Admin', $uid, $bonus_amount,'18','BRAND AMBASSADOR');
  }         
                 ?> 
                         <img src="../cmsadmin/images/qualified.png" width="35px;"><?php
                } else { ?> 
                      <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                        <?php } ?></td>
          </tr>


      </table></div>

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

<?php function reward_bonus($ref,$useridss,$income,$rank,$rank_name){

    $date=date('Y-m-d');
   $rand1 = rand(0000000001,9000000000);
    $income1=$income; 
    $invoice_no1=$rand1;

      if($income1!='')
      {

    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no1','$useridss','$income1','0','0','$useridss','$ref','$date','Reward Bonus','Reward Bonus','$pb','Commission is INR $income1 For Reward Bonus','$invoice_no1','$per','0','Income Wallet',CURRENT_TIMESTAMP,'$urls')"); 
     mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='$rank_name' where user_id='$useridss'");
     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('$useridss','$rank','$rank_name','','$income1','$date','0')");
}



 }

?>

