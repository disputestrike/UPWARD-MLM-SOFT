<?php 
include("includes/header.php");
     $date=date('Y-m-d');
    
     $my_total_sv=0;
     $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid'");
      while($data1=mysqli_fetch_array($data))
      {
          
        $querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='".$data1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

        $leftamt_rank=$querys1_rank['totalleftamount'];
        
        if ($leftamt_rank>0) {
        
           $leftamt=$leftamt_rank;
        
        }else{
        
           $leftamt=0; 
        
        }
        
        $querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='".$data1['user_id']."' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
        
        $rightamt_rank=$querys12_rank['totalrightamount'];
        
        if ($rightamt_rank>0) {
        
           $rightamt=$rightamt_rank;
        
        }else{
        
           $rightamt=0; 
        
        }
        
        $total_bv=$leftamt+$rightamt;
        
        
        $my_total_sv=$my_total_sv+$total_bv;
        
       /* $querys1_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='".$data1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

        $leftamt_rank_rsv=$querys1_rank_rsv['totalleftamount'];
        
        if ($leftamt_rank_rsv>0) {
        
           $leftamt_rsv=$leftamt_rank_rsv;
        
        }else{
        
           $leftamt_rsv=0; 
        
        }
        
        $querys12_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='".$data1['user_id']."' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
        
        $rightamt_rank_rsv=$querys12_rank_rsv['totalrightamount'];
        
        if ($rightamt_rank_rsv>0) {
        
           $rightamt_rsv=$rightamt_rank_rsv;
        
        }else{
        
           $rightamt_rsv=0; 
        
        }*/
        
   // $total_rsv=$leftamt_rsv+$rightamt_rsv;
    
}


 $self_sv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pb) as tot_amount from lifejacket_subscription where user_id='$userid'"));
 $self_svs=$self_sv['tot_amount'];
 
 $grand_sv=$self_svs+$my_total_sv;
                             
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
        <h3 style="color:#fff;margin:0;padding:0; text-align: center;">MY RANK</h3>
      </header>  
      <table class="table table-bordered table-striped" style="background-color: #fff;">
        <tr>
          <th style="background:#29347a;color:#fff;">S_No</th>

         <th style="background:#29347a;color:#fff;">RANK</th>
         
          <th style="background:#29347a;color:#fff;">TOTAL TEAM SALES (SV) REQUIRED</th>
          
            <th style="background:#29347a;color:#fff;">REWARD</th>

          <th style="background:#29347a;color:#fff;">STATUS</th>
        </tr>
        
          <tr>
       
         <td>1</td>

        <td><?php $rank_name='MANAGER'; echo $rank_name;?></td>
          <td>REQUIRED  : 10,000 SV
           <br>
          <span>CURRENT : <?=$total_bv?></span>
          </td>

           <td></td>
          
          <td><?php 

          if($total_bv>=10000) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $loyality_bonus=5;
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$loyality_bonus','$date','0')");
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name',`rank_slab`='$loyality_bonus' where user_id='".$f['user_id']."'" );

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
        
        <?php
        
          $manager_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=1) and income_id = '$uid' and leg='left'"));
       
          $manager_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=1) and income_id = '$uid' and leg='right'"));       
       
        ?>
        
         <tr>
       
         <td>2</td>

       <td><?php $rank_name='SAPPHIRE MANAGER'; echo $rank_name;?></td>
          
            <td>REQUIRED : 20,000 SV + 3X MANAGER (L&R)
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
        
           <td></td>
        
          <td><?php 

          if($total_bv>=20000 && $manager_left>=3 && $manager_right>=3) {
              $date = date('Y-m-d');
                  $rank_id=2;
                  $loyality_bonus=10;
                  
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$loyality_bonus','$date','0')");
                 
             mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name',`rank_slab`='$loyality_bonus' where user_id='".$f['user_id']."'" );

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
        
          <?php
        
          $saf_manager_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=2) and income_id = '$uid' and leg='left'"));
       
          $saf_manager_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=2) and income_id = '$uid' and leg='right'"));       
       
        ?>
        
          <tr>
       
         <td>3</td>

          <td><?php $rank_name='RUBY DIRECTOR'; echo $rank_name;?></td>

          <td>REQUIRED : 50,000 SV + 3X SAPPHIRE MANAGER (L&R)
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>
          
          <td></td>
          <td><?php 

           if($total_bv>=50000 && $saf_manager_left>=3 && $saf_manager_right>=3) {
              $date = date('Y-m-d');
                 $rank_id=3;
                 $loyality_bonus=15;
                  
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$loyality_bonus','$date','0')");
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name',`rank_slab`='$loyality_bonus' where user_id='".$f['user_id']."'" );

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
        
         <?php
        
          $ruby_director_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=3) and income_id = '$uid' and leg='left'"));
       
          $ruby_director_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=3) and income_id = '$uid' and leg='right'"));       
       
        ?>
        
         <tr>
       
         <td>4</td>

           <td><?php $rank_name='DIAMOND DIRECTOR'; echo $rank_name;?></td>
          
           <td>REQUIRED : 100,000 SV + 3X RUBY DIRECTOR (L&R)
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

           <td></td>
         
          <td><?php 

          if($total_bv>=100000 && $ruby_director_left>=3 && $ruby_director_right>=3) {
              $date = date('Y-m-d');
              $rank_id=4;
              $loyality_bonus=20;
               
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                 mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$loyality_bonus','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name',`rank_slab`='$loyality_bonus' where user_id='".$f['user_id']."'" );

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
        
         <?php
        
          $diamond_director_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=4) and income_id = '$uid' and leg='left'"));
       
          $diamond_director_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from level_income_binary where down_id IN (SELECT user_id FROM user_registration WHERE rank=4) and income_id = '$uid' and leg='right'"));       
       
        ?>
        
         <tr>
       
         <td>5</td>
         
           <td><?php $rank_name='ELITE CLUB MEMBERS'; echo $rank_name;?></td>

           <td>REQUIRED : 3X DIAMOND DIRECTOR (L&R)
           <br>
          <span>CURRENT : <?=$total_bv?></span></td>

           <td></td>
          <td><?php 

            if($diamond_director_left>=3 && $diamond_director_right>=3) {
              $date = date('Y-m-d');
                  $rank_id=5;
                $tours='Pool Profit Share/Electronic Devices International Trips/Car Fund/Home Fund';
        
          	?><img src="../cmsadmin/images/qualified.png" width="50px;"><?php
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$f['user_id']."' and reward_id='$rank_id'"));
         if($check==0)
              {
                 
                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`tours`,`date`,`status`) VALUES ('".$f['user_id']."','$rank_id','$rank_name','$loyality_bonus','$tours','$date','0')");
                 
               mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name',`rank_slab`='$loyality_bonus' where user_id='".$f['user_id']."'" );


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