<?php
include("includes/header.php");










// sponsor trend trending profit

function binary_bonus($ref,$useridss,$income,$rank,$rank_name,$reward){



    $date=date('Y-m-d');



    $rand1 = rand(0000000001,9000000000);



     $income1=$income; 

     $invoice_no1=$rand1;



//echo "inside";



  $rdasas1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$date' and ttype='Binary Bonus' and user_id='".$useridss."'"));



  //  if($rdasas1==0){



 // echo "mxkcbzkxjk----";

      if($income1!='')



      {

      

     // echo "me----";

      

     // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income1) where user_id='".$useridss."'");



      $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

     // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no1','$useridss','$income1','0','0','$useridss','$ref','$date','Binary Bonus','Binary Bonus','$pb','Commission is USD $income1 For Binary Bonus','$invoice_no1','$per','0','Income Wallet',CURRENT_TIMESTAMP,'$urls')"); 





      //  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='$rank',designation='$rank_name', user_rank_name='$rank_name' where user_id='$useridss'");

                               

      // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('$useridss','$rank','$rank_name','$reward','$income1','$date','0')");

       

      // mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no1','$useridss', '$income1', '0', '0', '$useridss', 'Admin', '$date', 'Binary Bonus', 'Binary Bonus From Admin', '0', '$rank_name Rank Reward Bonus', '$rand1', 'Rank Reward Bonus', '1', 'Income Wallet','$per')");











         }

    // }



      // else

      //   {

      //     echo "UserId -- > $useridss You Have Already Received Today $date Binary Bonus.";

      //     echo "<br>";

      //   }



    }







?>



<?php //include("includes/header.php");

$date=date('Y-m-d');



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

          <th style="background:#29347a;color:#fff;">LEVEL</th>

          <th style="background:#29347a;color:#fff;">Group A & B Total Sales in PV</th>

          <th style="background:#29347a;color:#fff;">MATCHING</th>

           <th style="background:#29347a;color:#fff;">BONUS</th>

          <!--<th style="background:#29347a;color:#fff;">RECOGINATION</th>-->

          <!-- <th style="background:#29347a;color:#fff;">REWARD</th> -->

          <th style="background:#29347a;color:#fff;">TOURS/REWARD</th>

          <th style="background:#29347a;color:#fff;">STATUS</th>
          
          <th style="background:#29347a;color:#fff;">Reward Delivert Status</th>

        </tr>

          <tr>

         <td>1</td>

          <td>JD Star</td>

          <td>200:100</td>

          <td>Rs 1000</td>

            <td><?php //if($leftamt<500) {

             // $pv1=500-$leftamt;

            //}else{

               //$pv1=0;

            //}if($rightamt<500) {

             // $pv2=500-$rightamt;

            //}else{

               $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php// echo $pv2; ?>

           

           Rs. 2500

           </td>

          <!--<td>Executive</td>-->

         <!--  <td>

          </td> -->

          <td>JD Exclusive Premium Tie</td>

          <td><?php 



   

                          if(($strong_leg>=200 && $weaker_leg>=100) && $f['rank']>=1 ) {

                          

                          $bonus_amount=2500;

                           binary_bonus('Admin', $uid, $bonus_amount,'1','JD Star','7 days JD Watch');

                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                    <td>
                        <?php
                        $querys_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='1' order by id asc limit 1"));
                        $dlst = $querys_rank['dlst'];
                        if($dlst==0){ echo 'Pending';} elseif($dlst==1){ echo 'Delivered';} else{ echo 'Pending';}
                        ?>
                    </td>
                     

        </tr>

         

      <tr>

         <td>2</td>

         <td>JD Bronze</td>

         <td>600:300</td>

          <td>RS. 3000</td>

            <td><?php// if($leftamt<1500) {

             // $pv1=1500-$leftamt;

           // }else{

              // $pv1=0;

           // }if($rightamt<1500) {

             // $pv2=1500-$rightamt;

           // }else{

            //   $pv2=0;

           // } ?><?php// echo $pv1; ?><?php //echo $pv2; ?>

           

          RS  5000

           </td>

          <!--<td>Silver</td>-->

          <!-- <td></td> -->

          <td>1 Day LDP</td>

           <td><?php 

               if(($strong_leg>=600 && $weaker_leg>=300) && $f['rank']>=2) {



                $bonus_amount = 5000;

                 binary_bonus('Admin', $uid, $bonus_amount,'2','JD Bronze','');



 

 // mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='1',designation='$rank_name', user_rank_name='$rank_name' where user_id='$useridss'");

                               

 //      mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('$useridss','$rank','$rank_name','$reward','$income1','$date','0')");

       

 //      mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no1','$useridss', '$income1', '0', '0', '$useridss', 'Admin', '$date', 'Binary Bonus', 'Binary Bonus From Admin', '0', '$rank_name Rank Reward Bonus', '$rand1', 'Rank Reward Bonus', '1', 'Income Wallet','$per')");



                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              
                              <td>
                                <?php
                                $querys_rank2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='2' order by id asc limit 1"));
                                $dlst2 = $querys_rank2['dlst'];
                                if($dlst2==0){ echo 'Pending';} elseif($dlst2==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

        

          <tr>

          <td>3</td>

         <td>JD Silver</td>

         <td>1200:600</td>

          <td>RS 6000</td>

           <td>

         RS  10000

          </td>

        

          <td>1 Night Boot Camp</td>

         <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                           if(($strong_leg>=1200 && $weaker_leg>=600) && $f['rank']>=3) {



                             $bonus_amount = 10000;

                             binary_bonus('Admin', $uid, $bonus_amount,'3','JD Silver','');



                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              <td>
                                <?php
                                $querys_rank3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='3' order by id asc limit 1"));
                                $dlst3 = $querys_rank3['dlst'];
                                if($dlst3==0){ echo 'Pending';} elseif($dlst3==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

           <tr>

                <td>4</td>

          <td>JD Platinum</td>

         <td>2400:1200</td>

          <td> Rs 12000 </td>

           <td>    RS 20000    </td>

           <td>Goa Self (3N/4D)</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=2400 && $weaker_leg>=1200 && $f['rank']>=4 ) {



                            $bonus_amount = 20000;

                             binary_bonus('Admin', $uid, $bonus_amount,'4','JD Platinum','');

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                               <td>
                                <?php
                                $querys_rank4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='4' order by id asc limit 1"));
                                $dlst4 = $querys_rank4['dlst'];
                                if($dlst4==0){ echo 'Pending';} elseif($dlst4==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

           <tr>

                <td>5</td>

          <td>JD Gold</td>

         <td>4800:2400</td>

          <td> Rs 24000</td>

           <td><?php //if($strong_leg<15500) {

             // $pv1=15500-$strong_leg;

            //}else{

              // $pv1=0;

           // }if($rightamt<15500) {

             // $pv2=15500-$rightamt;

          //  }else{

             //  $pv2=0;

         //   } ?><?php //echo $pv1; ?>  <?php// echo $pv2; ?>

         

       RS 50000

         </td>

          <!--<td>Pearl</td>-->

          <!-- <td>15,000(laptop fund)</td> -->

          <td>Jim Corbett Training (2N/3D)</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=4800 && $weaker_leg>=2400 && $f['rank']>=5 ) {



                            $bonus_amount = 50000;

        binary_bonus('Admin', $uid, $bonus_amount,'5','JD Gold','');

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='5' order by id asc limit 1"));
                                $dlst5 = $querys_rank5['dlst'];
                                if($dlst5==0){ echo 'Pending';} elseif($dlst5==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

           <tr>

                <td>6</td>

          <td>JD Pearl</td>

         <td>10000:5000</td>

          <td> Rs 50000</td>

           <td><?php //if($strong_leg<31500) {

              //$pv1=31500-$strong_leg;

            //}else{

             //  $pv1=0;

          //  }if($rightamt<31500) {

            //  $pv2=31500-$rightamt;

          //  }else{

              // $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php// echo $pv2; ?>

           

          Rs  1,25,000

           

           </td>

          <!--<td>Topaz</td>-->

        <!--   <td>50,000(Bika Fund)</td> -->

          <td>Self Cordelia Cruise (2N/3D)+10000 </td>

           <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=10000 && $weaker_leg>=5000 && $f['rank']>=6 ) {



                             $bonus_amount = 1250000;

                            binary_bonus('Admin', $uid, $bonus_amount,'6','JD Pearl','');



                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank6=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='6' order by id asc limit 1"));
                                $dlst6 = $querys_rank6['dlst'];
                                if($dlst6==0){ echo 'Pending';} elseif($dlst6==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

          <tr>

          <td>7</td>

          <td>JD Topaz</td>

          <td>22000:12000</td>

          <td> Rs 1,20,000</td>

          <td><?php //if($strong_leg<62500) {

             // $pv1=62500-$strong_leg;

           // }else{

             //  $pv1=0;

           // }if($rightamt<62500) {

             // $pv2=62500-$rightamt;

         //   }else{

              // $pv2=0;

           // } ?><?php// echo $pv1; ?>  <?php// echo $pv2; ?>

         Rs 250000

           </td>

          <!--<td>Emerald</td>-->

          <td>Self Thailand (4N/5D) + 20000</td>

         <!--  <td></td> -->

           <td><?php 

       

                          if($strong_leg>=22000 && $weaker_leg>=12000 && $f['rank']>=7) {



                            $bonus_amount = 250000;

                            binary_bonus('Admin', $uid, $bonus_amount,'7','JD Topaz','');



                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank7=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='7' order by id asc limit 1"));
                                $dlst7 = $querys_rank7['dlst'];
                                if($dlst7==0){ echo 'Pending';} elseif($dlst7==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

        

          <tr>

               <td>8</td>

          <td>JD Emerald</td>

         <td>42000:22000</td>

          <td> Rs 2,20,000</td>

          <td><?php// if($strong_leg<125000) {

              //$pv1=125000-$strong_leg;

            //}else{

             //  $pv1=0;

           // }if($rightamt<125000) {

             // $pv2=125000-$rightamt;

            //}else{

             //  $pv2=0;

          //  } ?><?php //echo $pv1; ?> <?php //echo $pv2; ?>

         Rs 3,00,000

          </td>

          <!--<td>Ruby</td>-->

          <!-- <td></td> -->

          <td>Malaysia Family Trip (2 Adults/2Kids) (4N/5D) + 30000</td>

           <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=42000 && $weaker_leg>=22000 && $f['rank']>=8 ) {



                            $bonus_amount = 300000;

        binary_bonus('Admin', $uid, $bonus_amount,'8','JD Emerald','');

                         ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank8=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='8' order by id asc limit 1"));
                                $dlst8 = $querys_rank8['dlst'];
                                if($dlst8==0){ echo 'Pending';} elseif($dlst8==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

        

          <tr>

               <td>9</td>

          <td>JD Ruby</td>

         <td>90000:40000</td>

          <td>Rs 4,00,000 </td> 

           <td><?php// if($strong_leg<250000) {

            //  $pv1=250000-$strong_leg;

           // }else{

             //  $pv1=0;

           // }if($rightamt<250000) {

           //   $pv2=250000-$rightamt;

           // }else{

            //   $pv2=0;

            //} ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          Rs  600000

            </td>

          <!--<td>Platinum</td>-->

       <!--    <td>50,000(gold fund)</td> -->

          <td>Self Dubai (4N/5D) + 40000</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=90000 && $weaker_leg>=40000 && $f['rank']>=9 ) {



                             $bonus_amount = 600000;

        binary_bonus('Admin', $uid, $bonus_amount,'9','JD Ruby','');

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank9=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='9' order by id asc limit 1"));
                                $dlst9 = $querys_rank9['dlst'];
                                if($dlst9==0){ echo 'Pending';} elseif($dlst9==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

        

          <tr>

               <td>10</td>

          <td>JD Diamond</td>

         <td>180000:80000</td>

          <td>Rs 8,00,000</td>

           <td><?php //if($strong_leg<500000) {

             // $pv1=500000-$strong_leg;

           // }else{

              // $pv1=0;

           // }if($rightamt<500000) {

            //  $pv2=500000-$rightamt;

           // }else{

            //   $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          Rs  10,00,000

           

           </td>

          <!--<td>Diamond</td>-->

          <!-- <td>Rs 8,00,000</td> -->

          <td>Maldives couple trip (4N/5D)+3Laks Car Fund+50000</td>

           <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=180000 && $weaker_leg>=80000  && $f['rank']>=10 ) {



                             $bonus_amount = 1000000;

        binary_bonus('Admin', $uid, $bonus_amount,'10','JD Diamond','');

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                            <td>
                                <?php
                                $querys_rank10=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='10' order by id asc limit 1"));
                                $dlst10 = $querys_rank10['dlst'];
                                if($dlst10==0){ echo 'Pending';} elseif($dlst10==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>
        </tr>

        



         <tr>

              <td>11</td>

          <td>JD Blue Diamond</td>

         <td>400000:200000</td>

          <td>Rs 20,00,000</td>

          <td><?php //if($strong_leg<1000000) {

             // $pv1=1000000-$strong_leg;

            //}else{

             //  $pv1=0;

          //  }if($rightamt<1000000) {

             // $pv2=1000000-$rightamt;

            //}else{

            //   $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

           

           Rs 22,00,000

           </td>

          <!--<td>D.Diamond</td>-->

          <!-- <td>Rs 15,00,000</td> -->

          <td>Switzerland family trip (2 Aduls & 2 Kids) (4N/5D)</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=400000 && $weaker_leg>=200000 && $f['rank']>=11 ) {



                            $bonus_amount = 2200000;

        binary_bonus('Admin', $uid, $bonus_amount,'11','JD Blue Diamond','');

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              
                              <td>
                                <?php
                                $querys_rank11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='11' order by id asc limit 1"));
                                $dlst11 = $querys_rank11['dlst'];
                                if($dlst11==0){ echo 'Pending';} elseif($dlst11==1){ echo 'Delivered';} else{ echo 'Pending';}
                                ?>
                            </td>

        </tr>

        <tr>

              <td>12</td>

          <td>BLACK DIAMOND</td>

         <td>800000:400000 </td>

          <td>Rs 4000000</td>

          <td><?php //if($strong_leg<1500000) {

             // $pv1=1500000-$strong_leg;

            //}else{

              // $pv1=0;

          //  }if($rightamt<1500000) {

           //   $pv2=1500000-$rightamt;

          //  }else{

             //  $pv2=0;

            //} ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

            

          Rs 44 Lakh

            </td>

          <!--<td>TR.Diamond</td>-->

          <!-- <td></td> -->

          <td>Self Almaty/Tashkent (4N/5D)</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=800000 && $weaker_leg>=400000 &&  $f['rank']=12 ) {

                          ?> 

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='12' order by id asc limit 1"));
                                    $dlst12 = $querys_rank12['dlst'];
                                    if($dlst12==0){ echo 'Pending';} elseif($dlst12==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

         <tr>

              <td>13</td>

          <td>DOUBLE DIAMOND</td>

          <td>1600000:800000 </td>

          <td>Rs 8000000</td>

          <td><?php //if($strong_leg<2500000) {

             // $pv1=2500000-$strong_leg;

           // }else{

              // $pv1=0;

          //  }if($rightamt<2500000) {

             // $pv2=2500000-$rightamt;

           // }else{

             //  $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          Rs  75 Lakh

           </td>

          <!--<td>Venus</td>-->

          <!-- <td>Rs 20,00,000(House Fund</td> -->

          <td>Hongkong and Macau Tour with Cruise (2 Adults 2 Kids) (4N/5D)</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=1600000 && $weaker_leg>=800000 && $f['rank']=12 ) {

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                        <td>
                                    <?php
                                    $querys_rank13=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='13' order by id asc limit 1"));
                                    $dlst13 = $querys_rank13['dlst'];
                                    if($dlst13==0){ echo 'Pending';} elseif($dlst13==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

                 <tr>

              <td>14</td>

          <td>TRIPLE DIAMOND </td>

        <td>3200000:1600000</td>

          <td>Rs 16000000</td>

          <td><?php //if($strong_leg<2500000) {

             // $pv1=2500000-$strong_leg;

           // }else{

              // $pv1=0;

          //  }if($rightamt<2500000) {

             // $pv2=2500000-$rightamt;

           // }else{

             //  $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          Rs 1 Cr

           </td>

          <!--<td>Venus</td>-->

          <!-- <td>Rs 42,00,000</td> -->

          <td>Self France Trip (5N/6D)</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=3200000 && $weaker_leg>=1600000 && $f['rank']=13 ) {

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank14=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='14' order by id asc limit 1"));
                                    $dlst14 = $querys_rank14['dlst'];
                                    if($dlst14==0){ echo 'Pending';} elseif($dlst14==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

         <tr>

              <td>15</td>

          <td>Venus</td>

          <td>6400000:3200000</td>

          <td> Rs 32000000</td>

          <td><?php //if($strong_leg<5000000) {

             // $pv1=5000000-$strong_leg;

           // }else{

            //   $pv1=0;

           // }if($rightamt<5000000) {

             // $pv2=5000000-$rightamt;

            //}else{

             //  $pv2=0;

          //  } ?><?php //echo $pv1; ?>  <?php// echo $pv2; ?>

          Rs 2 Cr

          </td>

          <!--<td>Mercury</td>-->

          <!-- <td>Rs 50,00,000</td> -->

          <td>Self Russia Trip</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=6400000 && $weaker_leg>=3200000 && $f['rank']=14 ) {

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                    <td>
                                    <?php
                                    $querys_rank15=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='15' order by id asc limit 1"));
                                    $dlst15 = $querys_rank15['dlst'];
                                    if($dlst15==0){ echo 'Pending';} elseif($dlst15==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

         <tr>

              <?php /*<td>16</td>

          <td>Mercury</td>

         <td>147456000:72728000</td>

          <td> Rs 36684000</td>

           <td><?php //if($strong_leg<1000000) {

             // $pv1=1000000-$strong_leg;

            //}else{

              // $pv1=0;

           // }if($rightamt<1000000) {

             // $pv2=1000000-$rightamt;

            //}else{

             //  $pv2=0;

           // } ?><?php //echo $pv1; ?> <?php //echo $pv2; ?>

         Rs  1 Crore

           

           </td>

          <!--<td>Crown</td>-->

          <!-- <td>Rs 1,10,00,000</td> -->

          <td>Australia Tour with Familly</td>

          <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=1000000 && $weaker_leg>=1000000 && $f['rank']=15 ) {

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                              <td>
                                    <?php
                                    $querys_rank16=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='16' order by id asc limit 1"));
                                    $dlst16 = $querys_rank16['dlst'];
                                    if($dlst16==0){ echo 'Pending';} elseif($dlst16==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                    </td>
        </tr>
        */ ?>
         <tr>

              <td>17</td>

          <td>Crown</td>

         <td>12800000:6400000</td>

          <td>Rs 64000000</td>

           <td><?php //if($strong_leg<20000000) {

             // $pv1=20000000-$strong_leg;

           // }else{

              // $pv1=0;

            //}if($rightamt<20000000) {

             // $pv2=20000000-$rightamt;

            //}else{

             //  $pv2=0;

           // } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

           Rs 6 Crore

           

           </td>

          <!--<td>CR.Ambassador</td>-->

          <!-- <td>Rs 2,21,00,000</td> -->

          <td> Newzealand and Australia Family Trip</td>

           <td><?php  

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=12800000 && $weaker_leg>=6400000  && $f['rank']=16 ) {

                          ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank17=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='17' order by id asc limit 1"));
                                    $dlst17 = $querys_rank17['dlst'];
                                    if($dlst17==0){ echo 'Pending';} elseif($dlst17==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

         <tr>

              <td>18</td>

          <td>Crown Ambassdor</td>

         <td>25600000:12800000</td>

          <td> Rs 128000000</td>

           <td><?php //if($strong_leg<40000000) {

             /// $pv1=40000000-$strong_leg;

    //}else{

//$pv1=0;

           // }if($rightamt<40000000) {

            //  $pv2=40000000-$rightamt;

           // }else{

            //   $pv2=0;

          //  } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          

       Rs 14 Crore

          </td>

          <!--<td>Global.Ambassador</td>-->

          <!-- <td>Rs 5,00,00,000</td> -->

          <td> Family world Tour</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=25600000 && $weaker_leg>=12800000 && $f['rank']==17 ) {

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='18' order by id asc limit 1"));
                                    $dlst18 = $querys_rank18['dlst'];
                                    if($dlst18==0){ echo 'Pending';} elseif($dlst18==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>

         <?php /* <tr>

              <td>19</td>

          <td>Triple Crown Ambassdor</td>

         <td>1179648000:589824000</td>

          <td> Rs 589824000</td>

           <td><?php //if($strong_leg<40000000) {

             /// $pv1=40000000-$strong_leg;

    //}else{

//$pv1=0;

           // }if($rightamt<40000000) {

            //  $pv2=40000000-$rightamt;

           // }else{

            //   $pv2=0;

          //  } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          

       Rs 7 Crore

          </td>

          <!--<td>Global.Ambassador</td>-->

          <!-- <td>Rs 5,00,00,000</td> -->

          <td>USA Tour with Familly</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=40000000 && $weaker_leg>=40000000 && $f['rank']==18 ) {

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='19' order by id asc limit 1"));
                                    $dlst19 = $querys_rank19['dlst'];
                                    if($dlst19==0){ echo 'Pending';} elseif($dlst19==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>



         <tr>

              <td>20</td>

          <td>Crown King</td>

         <td>2359296:1179648000</td>

          <td> Rs 1179648000</td>

           <td><?php //if($strong_leg<40000000) {

             /// $pv1=40000000-$strong_leg;

    //}else{

//$pv1=0;

           // }if($rightamt<40000000) {

            //  $pv2=40000000-$rightamt;

           // }else{

            //   $pv2=0;

          //  } ?><?php //echo $pv1; ?>  <?php //echo $pv2; ?>

          

       Rs 10 Crore

          </td>

          <!--<td>Global.Ambassador</td>-->

          <!-- <td>Rs 5,00,00,000</td> -->

          <td>World tour with family, Bentley car fund 2.5 crore</td>

 <td><?php 

                $direct_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and nom_id!=''"));

                          if($strong_leg>=40000000 && $weaker_leg>=40000000 && $f['rank']==19 ) {

                           ?> 

                                  

                               <img src="../cmsadmin/images/qualified.png" width="35px;"><?php



                              }

                              

                               

                              else 

                              { ?> 

                                <img src="../cmsadmin/images/notqwalify.png" width="35px;"> 

                              <?php } ?></td>
                                <td>
                                    <?php
                                    $querys_rank20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select dlst from rank_achiever where user_id='$userid' and reward_id='20' order by id asc limit 1"));
                                    $dlst20 = $querys_rank20['dlst'];
                                    if($dlst20==0){ echo 'Pending';} elseif($dlst20==1){ echo 'Delivered';} else{ echo 'Pending';}
                                    ?>
                                </td>
        </tr>
    */ ?>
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

