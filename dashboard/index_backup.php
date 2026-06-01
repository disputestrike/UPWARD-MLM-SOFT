<?php  
include("includes/header.php"); 

//repurchase status code

    $rank=$f['rank'];
     
    /*if($rank==4){
      $target = 200;
    }elseif($rank==5){
      $target = 400;
    }elseif($rank==6){
      $target = 400;
    }elseif($rank==7){
      $target = 800;
    }elseif($rank==8){
      $target = 800;
    }elseif($rank==9){
      $target = 1500;
    }elseif($rank==10){
      $target = 1500;
    }elseif($rank==11){
      $target = 2500;
    }elseif($rank==12){
      $target = 2500;
    }elseif($rank==13){
      $target = 3000;
    }elseif($rank==14){
      $target = 3000;
    }elseif($rank==15){
      $target = 3500;
    }elseif($rank==16){
      $target = 3500;
    }else{
      $target=0; 
    }*/

     $currentMonthStartDate = date('Y-m-01');
     $currentMonthEndDate = date('Y-m-t');
     $current_month_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalbv from self_bv_history where user_id='".$f['user_id']."' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate'"));
     $current_month_bv1=$current_month_bv['totalbv'];
     
    if($rank>=4){
         
         if(!empty($current_month_bv1) && ($current_month_bv1>=$target)){
            //$user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status=1,autoship_status=1 where user_id='".$f['user_id']."'");
         }else{
            //$user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status=0,autoship_status=0 where user_id='".$f['user_id']."'"); 
         }
    
     }
     
     
                if($rank>=4 && !empty($current_month_bv1) && ($current_month_bv1>=$target)) {
                    $repurchase=1;
                }else{
                    $repurchase=0;  
                }
                                

 //per pair value
 
 $date=date('Y-m-d');

$total_pair=0;
$per_pair=0;

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where buy_type='Repurchase'"));

if ($tptal_repurchase11['totalleftamount']>0) {

    $totalsale=$tptal_repurchase11['totalleftamount'];

}else{

    $totalsale=0;
}

$bv_rate_value=$totalsale*40/100;

$total_activation= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and activation_date!=''"));

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and user_status=0");
while($rds=mysqli_fetch_array($rd)){
  $uid  = $rds['user_id'];

  $lesser_bv=0;
  
  $querys1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='left' and date<='$date'"));
  $leftamt1  = $querys1['totalleftamount'];

  //$querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date<='$date'"));
  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='right' and date<='$date'"));
  $rightamt1   = $querys12['totalrightamount'];
  
  //echo $rightamt1; die;
  
  if($leftamt1 <= $rightamt1){
	$lesser_bv = $leftamt1;
		
  }else{
	$lesser_bv = $rightamt1;
  }
	
	$lesser_bv = $lesser_bv;
	
if($leftamt1>=1 && $rightamt1>=1)
{

      $total_pair=$total_pair+$lesser_bv;
}
}

 //$total_binary_amount=$total_activation*$binary_income_value;
 
 
 $per_pairs=($bv_rate_value / $total_pair);
 $per_pair=number_format($per_pairs,2);
// echo $per_pair; die;
//closed per pair value
 
$end = date('Y-m-d', strtotime($date. ' - 7 days'));

$first_day_this_month = date('Y-m-01'); 

$last_day_this_month  = date('Y-m-t');

$datesaas=$f['next_repurchase_date'];



 $forOdNextMonth= date('Y-m-d', strtotime("-1 month", strtotime($datesaas)));

  $check_slabas['receive_date']=$forOdNextMonth; 

$end = date('Y-m-d', strtotime($date. ' - 7 days'));

//$check_slabas=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(`receive_date`) as ss FROM `closing_credit_debit` order by id desc limit 0,1"));

$check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and pay_status=1"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and pay_status=1"));

$anual=0;

if ($tptal_repurchase11['totalleftamount']>0) {

    $tptal_repurchase11['totalleftamount']=$tptal_repurchase11['totalleftamount'];

   

}else{

    $tptal_repurchase11['totalleftamount']=0;

  

}

$querys31=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));

$repleftamt=$querys31['totalleftamount'];

if ($repleftamt>0) {

   $repleftamt=$repleftamt;

 //  $repleftamtpp=$repleftamt*100;

}else{

   $repleftamt=0; 

  // $leftamtpp=0;

}

$querys32=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));

$reprightamt=$querys32['totalrightamount'];

if ($reprightamt>0) {

   $reprightamt=$reprightamt;

 //  $reprightamtpp=$reprightamt*100;

}else{

   $reprightamt=0; 

 //   $rightamtpp=0;

}

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));

$leftamt=$querys1['totalleftamount'];

if ($leftamt>0) {

   $leftamt=$leftamt;

 //  $leftamtpp=$leftamt*100;

}else{

   $leftamt=0; 

  // $leftamtpp=0;

}

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));

$rightamt=$querys12['totalrightamount'];

if ($rightamt>0) {

   $rightamt=$rightamt;

 //  $rightamtpp=$rightamt*100;

}else{

   $rightamt=0; 

 //   $rightamtpp=0;

}

$querys11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='2022-03-29' and date<='2022-05-29'"));
$leftamt_target=$querys11['totalleftamount'];

if ($leftamt1>0) {

   $leftamt1=$leftamt1;

}else{

   $leftamt1=0; 

}

$querys122=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='2022-03-29' and date<='2022-05-29'"));
$rightamt_target=$querys122['totalrightamount'];

if ($rightamt2>0) {

   $rightamt2=$rightamt2;

}else{

   $rightamt2=0; 

}



$tptal_repurchase21=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type=0 "));



$tptal_repurchase22=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type=0 "));



$tptal_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and downline_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));



$anual=0;

if ($tptal_repurchase['totalleftamount']>0) {

    $tptal_repurchase['totalleftamount']=$tptal_repurchase['totalleftamount'];

    $point=$tptal_repurchase['totalleftamount'];

}else{

    $tptal_repurchase['totalleftamount']=0;

    $point=0;

}
$leftamt_rannkk=$leftamt/1000;
$rytamt_rannkk=$rightamt/1000;


$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamtpv=$leftamt_rank;

}else{

   $leftamtpv=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamtpv=$rightamt_rank;

}else{

   $rightamtpv=0; 

}


$uid=$userid;

$strong_leg=0;

$weaker_leg=0;

  if($leftamtpv <= $rightamtpv){

    $strong_leg  = $rightamtpv;

    $weaker_leg  = $leftamtpv;

  }else{

    $strong_leg  = $leftamtpv;

    $weaker_leg  = $rightamtpv;

  }


?>

<!DOCTYPE html>

<html>

    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">

        

        <?php include("includes/tittle.php");?>

        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />

        <meta content="Coderthemes" name="author" />

        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <!-- C3 charts css -->

        <link href="css/c3.min.css" rel="stylesheet" type="text/css"  />



        <!-- App css -->

        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />

        <link href="css/core.css" rel="stylesheet" type="text/css" />

        <link href="css/components.css" rel="stylesheet" type="text/css" />

        <link href="css/icons.css" rel="stylesheet" type="text/css" />

        <link href="css/pages.css" rel="stylesheet" type="text/css" />

        <link href="css/menu.css" rel="stylesheet" type="text/css" />

        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="https://code.jquery.com/jquery-3.4.1.js"></script>



      <!--   <script src="js/modernizr.min.js"></script> -->

    <style type="text/css">

   .card-box {
    border-top: none;
    box-shadow: 0 0 30px 0 rgb(0 0 0 / 10%);
    border-radius: 10px;
    height: 140px;
}
    .card-box .font-secondary {
        color: #182141;
    }
    .card-box h4,
    .card-box h2{
        color: #e87600;
    }
    .card-box h2 span,
    .card-box h4 span{
        font-size: 16px;
    }
    .card-box i{
            border-radius: 50%!important;
    }
	.widget-box-two .widget-two-icon{
		color:#fff;
	}
	.corl1{
		background:#23a9de;
	}
	.corl2{
		background:#15313f;
	}
	.corl3{
		background:#d3850b;
	}
	.corl4{
		background:#6c5001;
	}
	.corl5{
		background:#049a85;
	}
	.corl6{
		background:#614f1b;
	}
	.corl7{
		background:#949700;
	}
	.corl8{
		background:#c54609;
	}
	.corl9{
		background:#484848;
	}
	.corl10{
		background:#6c0101;
	}
	.corl11{
		background:#0e4a06;
	}
	.corl12{
		background:#2c676f;
	}
	.corl13{
		background:#004250;
	}
	.corl14{
		background:#6c0101;
	}
	.corl16{
	    background:#b34d81;
	}
	.card-box .font-secondary{
		color:#fff;
	}
	.card-box h4, .card-box h2{
		color:#fff;
	}
	.header-title{
		color:#333;
	}
    #example2 {

             border: 2px solid gray;

             padding: 15px 10px;

             box-shadow: 1px 1px 3px 2px #888888;

       background:#fff;

        }

    .mxb{

      margin-right:30px; 

      font-weight:700; 

      color:#000;

      float:left;

    }

    .mxb.last{

      margin-right:0;

    }
    
    .modal-open .modal {
    overflow-x: hidden;
    overflow-y: auto;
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

<?php 

$countr=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1"));

$derfg=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1")); 

    if($countr>0){

?>

    <!--<script type="text/javascript">

        $(document).ready(function(){

            $('#myModal33').modal('show');

        });

    </script>-->

<?php } ?>

            <!-- Modal -->

<div class="modal fade" id="myModal33" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">

  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header">

        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>

        <h4 class="modal-title" id="myModalLabel">Official Announcement</h4>

      </div>

      <div class="modal-body">

        <p><?php echo $derfg['description'];?></p>

      </div>

      <div class="modal-footer">

        <button type="button" class="btn btn-primary" style="margin-bottom:0;" data-dismiss="modal">Close</button>

      </div>

    </div>

  </div>

</div>

 <?php 
$dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from id_proof_list where user_id='$userid'"));
$dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from pancard_proof_list where user_id='$userid'"));
$dataq3=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from bank_statement_proof_list where user_id='$userid'"));
                                
if($dataq1==0 || $dataq2==0 || $dataq3==0){?>
    <script type="text/javascript">
    
            $(document).ready(function(){
    
                $('#popupmodal3').modal('hide');
    
            });
    </script>
<?php } ?>


 <?php  
   if($repurchase==0 && $rank>=4){?>
    <script type="text/javascript">
    
            $(document).ready(function(){
    
                $('#popupmodal32').modal('show');
    
            });
    </script>
<?php } ?>

<div class="modal fade" id="popupmodal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">

  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header">

        <button type="button" class="close closeModal"  data-toggle="modal" data-target="#popupmodal4" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>

        <h4 class="modal-title" id="myModalLabel">KYC NOTIFICATION</h4>

      </div>

      <div class="modal-body">
            <p>PLEASE UPLOAD YOUR KYC DETAILS.</p>
      </div>

      <div class="modal-footer">
        <a href="kyc_status.php" class="btn btn-primary" style="float: left;">Lets Upload</a>
          <a href="" class="btn btn-primary closeModal" style="float: right;" data-toggle="modal" data-target="#popupmodal4"  data-dismiss="modal" aria-label="Close">Skip</a>
    
      <!--  <button type="button" class="btn btn-primary" style="margin-bottom:0;" data-dismiss="modal">Close</button>-->

      </div>

    </div>

  </div>

</div>



            <!-- ============================================================== -->

            <!-- Start right Content here -->

            <!-- ============================================================== -->

            <div class="content-page">

                <!-- Start content -->

                <div class="content">

                    <div class="container">

                           <div class="row">

                        <div class="col-md-12 col-sm-12 col-xs-12">

                            <div class="page-title-box">


                                           <!--  <h4 class="page-title">Dashboard ( Username : <?php echo $f['username'];?>, User Id : <?php echo $f['user_id'];?>, Name : <?php echo $f['full_name'];?>)</h4><br> -->
                                            
                                            <!-- <h4 class="page-title">Dashboard </h4><br> -->
                                        <center> </center> 

                                       

                                     <!--   <div class="col-md-6 col-sm-6">

                                            <ol class="breadcrumb p-0 m-0">
                                                
                                                <li>

                                                    <a href="#" style="color:#000;font-size: 15px;font-weight: bold;">My Account Status : <?php 

                                              
                                                    if($f['user_rank_name']=='Free User')

                                                    {

                                                       echo "Free User";
                                                    }

                                                    else
                                                    {

                                                      echo $f['user_rank_name'];
                                                 
                                                    }
                                                    
                                                    
                                                    ?>
                                                    </a>

                                                </li>

                                                <li>

                                                    <a href="#" style="color:#000;font-size: 15px;font-weight: bold;">My Rank : <?php 

                                              
                                                    if($f['rank_name']=='Free User' || $f['rank_name']=='')

                                                    {

                                                       echo " ";
                                                    }

                                                    else
                                                    {

                                                      echo $f['rank_name'];
                                                 
                                                    }
                                                    
                                                    
                                                    ?>
                                                    </a>

                                                </li></br>
                               

                                            </ol>

                                        </div>-->

                                    
                                   <!-- <div class="clearfix"></div>-->

                                </div>

              </div>

            </div>
            
                                <!--details-->
                                    <div class="row">
                                        <div class="col-md-5">
                                            <div class="welcome">
                                                <img class="img-responsive" src="images/welcome.png" />
                                                <h4>WELCOME <?=strtoupper($f['first_name']);?> TO <?=strtoupper(WEBSITE)?> </h4>
                                            </div>
                                        </div>
                                         <div class="col-sm-7">
                                             <div class="topBanner">
                                                <center> <img src="<?php echo $userimage;?>" alt="" class="thumb-lg img-circle"></center>
                                                <div style="
                                                    display: flex;
                                                    justify-content: space-between;
                                                    align-items: flex-start;
                                                    width: 100%;
                                                ">
                                                    <div>
                                                       <p style="text-align:left"><span>Name: <?php echo ucwords(strtolower($f['first_name'])); ?></span>  <br>
                                                         <span>Mobile No.: <?php echo $f['telephone']; ?></span><br>
                                                         <span>Sponser ID: <?php echo $f['ref_id']; ?></span><br>
                                                         <span>Parent ID: <?php echo $f['nom_id']; ?></span><br>
                                                         <span>Logid Registered on: <?php echo $f['registration_date']; ?></span><br>
                                                       <!--  <span>Present Level : <?php if($f['level_name']==''){ echo "Fresher";}else{ echo $f['level_name'];} ?></span>-->
                                                         </p>
                                                    </div>
                                                    
                                                    <?php
                                                      $parent_name=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name from user_registration where user_id='".$f['nom_id']."'")); 
                                                      $sponsor_name=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name from user_registration where user_id='".$f['ref_id']."'")); 
                                                      $last_purchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select payment_date from amount_detail where user_id='".$f['user_id']."' ORDER BY am_id DESC limit 1")); 
                                                      ?>
                                                    <div>
                                                       <p style="text-align:left"><span>Logid: <?php echo ucwords(strtolower($f['first_name'])); ?></span>  <br>
                                                         <span>Email ID: <?php echo $f['email']; ?></span><br>
                                                         <span>Sponser ID Name: <?php echo $sponsor_name['first_name']; ?></span><br>
                                                         <span>Parent ID Name: <?php echo $parent_name['first_name']; ?></span><br>
                                                         <span>Last Purchase Date: <?php echo $last_purchase['payment_date']; ?></span><br>
                                                        <!-- <span>Present Rank : <?php if($f['rank_name']=='affiliate'){ echo "Fresher";}else{ echo 'RANK '.$f['rank_name'];} ?></span>-->
                                                         </p>
                                                    </div>
                                                </div>
                                             </div>
                                        </div>
                                    </div>
                                    
                                    
                                    
                            <!--details-->
    

      <br>

                        <!-- end row -->

      

<?php 



$previous_weeks1 = strtotime("-1 week +1 day");



$start_weeks1 = strtotime("last sunday midnight",$previous_weeks1);

$end_weeks1 = strtotime("next saturday",$start_weeks1);



$start_weeks1 = date("Y-m-d",$start_weeks1);

$end_weeks1 = date("Y-m-d",$end_weeks1);





$d = strtotime("today");

$start_week = strtotime("last sunday midnight",$d);

$end_week = strtotime("next saturday",$d);

$start = date("Y-m-d",$start_week); //First Day of Week

$end = date("Y-m-d",$end_week);  // Last day of week

$last_date = date('Y-m-d', strtotime('-1 Day')); // Last day date



// Code for display total income //

$total_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where user_id='$userid' and ttype!='Fund Transfer' and (ttype='Level Mataching Income' || ttype='Binary Income' || ttype='Team Repurchase Level Income' || ttype='Property Fund' || ttype='Travel Fund' || ttype='Team Help Bonus' || ttype='Car Fund Income')"));



// Code for display last day income //

$yesterday_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total2 from credit_debit where user_id='$userid' and ttype!='Fund Transfer' and (ttype='Retail Incentive' || ttype='Binary Income' || ttype='Team Help Bonus' || ttype='Promotional Income' || ttype='Profit Share Income' || ttype='Turnover Income' || ttype='Compound Wallet Income') and receive_date between '$start_weeks1' and '$end_weeks1'"));



// Code for display this week income //

$week_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total3 from credit_debit where user_id='$userid' and ttype!='Fund Transfer' and (ttype='Retail Incentive' || ttype='Binary Income' || ttype='Team Help Bonus' || ttype='Promotional Income' || ttype='Profit Share Income' || ttype='Turnover Income' || ttype='Compound Wallet Income') and receive_date between '$start' and '$end'"));



// Code for display total sponsor income //

$sponsor_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total4 from credit_debit where user_id='$userid' and ttype='Retail Incentive'"));



// Code for display total Binary income //

$binary_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Binary Income'"));



$repurchase_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge from credit_debit where user_id='$userid' and ttype='Repurchase Income'"));



$Cashback=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Self Purchase Cashback'"));



// Code for display total Car Fund Income //

$Car_fund_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Car Fund Income'"));



// Code for display total Travel Fund Income //

$Travel_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Travel Fund'"));



// Code for display total Royalty Income  //

$Royalty_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Royalty Income'"));

// Code for display total Matching income //

$matching_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total6 from credit_debit where user_id='$userid' and ttype='Reward Bonus'"));

// Code for display total downline member //

$total_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid'"));

$total_referral=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='$userid' and first_buy_status=1"));

$total_referral1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='$userid' and first_buy_status=0"));

// Code for display total left downline member //

$total_left_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid' and group_type='1'"));

// Code for display total right downline member //

$total_right_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid' and group_type='2'"));

$leadership=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Referral Income'"));

$repurchase_incentive=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id='$userid' and ttype='Repurchase Incentive'"));

$repurchase_level_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id='$userid' and ttype='Repurchase Level Income'"));


$level_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Level Income'"));

$rank_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Rank Income'"));

$loality_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Loality Income'"));

$roality_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Roality Income'"));

$reward=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Reward Income'"));

$repurchase_match_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Repurchase Matching Income'"));

$binary_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge from credit_debit where user_id='$userid' and ttype='Binary Bonus'"));

$bike_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='BIKE FUND'"));

$car_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='CAR FUND'"));

$home_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='HOME FUND'"));

// $tot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as lcf from manage_bv_history where income_id='$userid' and position='left' and description='Carry Forward BV' and status='0'"));

// $tot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as rcf from manage_bv_history where income_id='$userid' and position='right' and description='Carry Forward BV' and status='0'"));

$tot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='$userid' and position='left' and description='Carry Forward BV' and status='0'"));

$tot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history where income_id='$userid' and position='right' and description='Carry Forward BV' and status='0'"));

$reptot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='$userid' and position='left'  and status='0'"));

$reptot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history where income_id='$userid' and position='right' and status='0'"));

 $total_associate_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and user_rank_name!='Free User'"));

 $total_associate_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and user_rank_name!='Free User'")); 

 $total_associate_left1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and user_rank_name='Free User'"));

 $total_associate_right1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and user_rank_name='Free User'")); 

 // inactive

$lad=date('Y-m-d',strtotime($tod.'-15 days'));

$lst_retailers_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and first_buy_status=0"));

 $lst_retailers_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and (first_buy_status=0 || first_buy_status='')")); 

 //  this code is total bonus income //

$total_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total_amt from closing_credit_debit where user_id='$userid'"));

$date = new DateTime('now');

$date->modify('last day of this month');

$lastdate= $date->format('Y-m-d');

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='left' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

$querys2_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrytamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='right' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rytamt_rank=$querys2_rank['totalrytamount'];

$totall_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Binary Income' || ttype='Personal Sales Income' || ttype='Level Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Travel Fund' || ttype='Reward Income' || ttype='Repurchase Level Income' || ttype='Repurchase Matching Income')"));

$tot_lcf_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as lcf from manage_bv_history_repurchase where income_id='$userid' and position='left' and description='Carry Forward BV'  and status='0'"));
$tot_rcf_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as rcf from manage_bv_history_repurchase where income_id='$userid' and position='right' and description='Carry Forward BV' and status='0'"));

$currentMonthStartDate = date('Y-m-01');
$currentMonthEndDate = date('Y-m-t');

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Lost BV' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' and purchase_type=0"));

$leftamt_bv=$querys1['totalleftamount'];

if ($leftamt_bv>0) {

   $leftamt_bv=$leftamt_bv;

}else{

   $leftamt_bv=0; 

}

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Lost BV' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' and purchase_type=0"));

$rightamt_bv=$querys12['totalrightamount'];

if ($rightamt_bv>0) {

   $rightamt_bv=$rightamt_bv;

}else{

   $rightamt_bv=0; 

}


?>

          <div id="app"></div>

     
          <div class="row">

            <div class="col-md-12 no-right-padding">

                   <!--    <div class="desc" style="background: url(images/timer.jpg) 0% 85%;;padding: 10px 20px; font-size: 19px;color: #fff;border-radius: 3px;font-weight: initial;margin-bottom: 11px;text-align: center;">

                      <h2 style="color: #fff; padding-bottom: 14px;font-size: 17px;border-bottom: 1px solid #efefef;text-align: center;letter-spacing: 2px;">Next Re-Order Time</h2>

             <?php

                                   $date = date('Y-m-d');

       

             ?>

                      <center><h1 style="color: #fff; font-family: 'Bree Serif', serif !important;" id="demo"></h1></center>

                      <script>

                                    var countDownDate = new Date("<?php echo date("Y-m-d H:i:s", strtotime($lastdate));?>").getTime();

                                    var x = setInterval(function() {

                                    var now = new Date().getTime();

                                    var distance = countDownDate-now;

                                    var days = Math.floor(distance / (1000 * 60 * 60 * 24));

                                    var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

                                    var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));

                                    var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                                    document.getElementById("demo").innerHTML = days + "d " + hours + "h " + minutes + "m " + seconds + "s ";

                                    if (distance < 0) {

                                                clearInterval(x);

                                                document.getElementById("demo").innerHTML = "EXPIRED";

                                            }

                            }, 1000);

                  </script>

 </div>  --> 

                  </section>

                       </div></div>
             
          
          <div class="row">


                               <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                      

                                          <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total Income</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php if($totall_earning['total66']=='' || $totall_earning['total66']==0) { echo '0.00'; } else  { echo number_format($totall_earning['total66']+$totall_earning['ad_charge']+$totall_earning['tds_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
                            <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl2">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Matching Bonus</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($binary_earning['total5']=='' || $binary_earning['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($binary_earning['total5']+$binary_earning['ad_charge']+$binary_earning['tds_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
                            <?php
                            //$total_loality_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(royality_bonus) as total5 from rank_achiever where user_id='$userid'"));
                            ?>
                            
                            
                            <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl3">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total Loyalty Bonus</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                            <?php if($total_loality_income['total5']=='' || $total_loality_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($total_loality_income['total5']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                           
                        <?php
                        
                       /* $previous_weeks1 = strtotime("-1 week +1 day");
                        $start_weeks1 = strtotime("last sunday midnight",$previous_weeks1);
                        $end_weeks1 = strtotime("next saturday",$start_weeks1);
                        $start_weeks1 = date("Y-m-d",$start_weeks1);
                        $end_weeks1 = date("Y-m-d",$end_weeks1);*/
                        
                        $d = strtotime("today");

                        //$start_week = strtotime("last sunday midnight",$d);
                        
                        //$end_week = strtotime("next saturday",$d);
                        
                        //$start_week = strtotime("last thursday midnight",$d);
                        $start_week = strtotime("last thursday midnight",$d);
                        
                        $end_week = strtotime("next thursday",$d);
                        
                        $start = date("Y-m-d",$start_week); //First Day of Week
                        
                        $end = date("Y-m-d",$end_week);  // Last day of week
                        
                        
                        $this_week_payout1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='Travel Fund' || ttype='Reward Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$start' and '$end'"));
                    
                        $check_this_week=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT credit_amt FROM `closing_credit_debit` where user_id='$userid' order by id desc limit 0,1"));
                      
                     // echo $check_this_week['credit_amt']; die;
                        ?>
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl16">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">This Week Payout</p>
                                        
                                          <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                         
                                        

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($check_this_week['credit_amt']=='' || $check_this_week['credit_amt']==0) { echo '0'; } else  { echo number_format($check_this_week['credit_amt']); } ?>                                          
<?php if($this_week_payout['total66']=='' || $this_week_payout['total66']==0) { echo '0.00'; } else  { echo $this_week_payout['total66']+$this_week_payout['ad_charge']+$this_week_payout['tds_charge']; } ?></span></h2>

                                    </div>

                                </div>

                            </div>-->
<?php
$thursday = date("Y-m-d", strtotime("last friday"));
$wednessday = date("Y-m-d", strtotime("last thursday"));
$current=date('Y-m-d');

//echo "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Out Performers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$start' and '$end'"; die; 
 
//$this_week_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and status=0 and (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Out Performers Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND') and receive_date between '$start' and '$end'"));

$this_week_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66 from closing_credit_debit where user_id='$userid' and receive_date between '$start' and '$end'"));

?>
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl3">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">This Week Payout</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                            <?php if($this_week_payout['total66']=='' || $this_week_payout['total66']==0) { echo '0.00'; }

                                               else  { echo number_format($this_week_payout['total66']+$this_week_payout['ad_charge']+$this_week_payout['tds_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                            
 <?php   
                                $start1=date('Y-m-d');
                                $end1=date('Y-m-t');
                            
                        $month_ini =  date('Y-m-d', strtotime('first day of previous month'));    
                                
                           $month_end = date('Y-m-d', strtotime('last day of previous month'));

                            // echo "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Roality Income' || ttype='Delivery Benefit') and status=0 and receive_date between '$month_ini' and '$month_end'"; die;

                                //$this_month_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Roality Income') and receive_date between '$start1' and '$end1'"));
                       // $this_month_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Roality Income' || ttype='Delivery Benefit') and status=0"));
                       
                        // $this_month_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Roality Income' || ttype='Delivery Benefit') and status=0 and receive_date between '$month_ini' and '$month_end'"));
                            ?>
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl3">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">This Month Payout</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                            <?php if($this_month_payout['total66']=='' || $this_month_payout['total66']==0) { echo '0.00'; }

                                               else  { echo number_format($this_month_payout['total66']+$this_month_payout['ad_charge']+$this_month_payout['tds_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>                 -->           
                            
                            
                            
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl5">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Rank Income</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($rank_income['total5']=='' || $rank_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($rank_income['total5']+$rank_income['ad_charge']+$rank_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl11">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Bike Fund</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($bike_income['total5']=='' || $bike_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($bike_income['total5']+$bike_income['ad_charge']+$bike_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
                              <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl14">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Car Fund</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($car_income['total5']=='' || $car_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($car_income['total5']+$car_income['ad_charge']+$car_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
                            <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl16">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Travel Fund</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($Travel_fund['total5']=='' || $Travel_fund['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($Travel_fund['total5']+$Travel_fund['ad_charge']+$Travel_fund['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                           
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl4">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Reward & Award</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($reward['total5']=='' || $reward['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($reward['total5']+$reward['ad_charge']+$reward['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                            
                            <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl6">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Level Bonus</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($level_income['total5']=='' || $level_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($level_income['total5']+$level_income['ad_charge']+$level_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
                           
                            
                           <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl6">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Repurchase Matching <br/> Bonus</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($repurchase_match_income['total5']=='' || $repurchase_match_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($repurchase_match_income['total5']+$repurchase_match_income['ad_charge']+$repurchase_match_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                            
                            <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-green corl11">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Active Direct Seller</p>

                                        <h4 class=""><span><i class=""></i>

                                         [Group A: <?php echo $total_associate_left; ?> : Group B: <?php echo $total_associate_right; ?>]

                                         </span></h4>

                                    </div>

                                </div>

                            </div> 
                            
                          <!--  <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl7">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Repurchase Consistency  <br/> Incentive</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($repurchase_incentive['total5']=='' || $repurchase_incentive['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($repurchase_incentive['total5']+$repurchase_incentive['ad_charge']+$repurchase_incentive['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                            
                            
                            </div>
                            <div class="row">
                                
                                <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl7">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Delivery Benefit</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($delivery_income['total5']=='' || $delivery_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($delivery_income['total5']+$delivery_income['ad_charge']+$delivery_income['tds_charge']); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                           
                            <!-- <div class="col-lg-3 col-md-6">-->

                            <!--    <div class="card-box widget-box-two widget-two-custom bg-green corl10">-->

                            <!--        <i class="fa fa-certificate widget-two-icon"></i>-->

                            <!--        <div class="wigdet-two-content">-->

                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Active Team</p>-->

                            <!--            <h4 class=""><span><i class=""></i>-->

                            <!--             [Group A: <?php echo $total_associate_left; ?> : Group B: <?php echo $total_associate_right; ?>]-->

                            <!--             </span></h4>-->

                            <!--        </div>-->

                            <!--    </div>-->

                            <!--</div> -->
                            
                                <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl1">

                                    <i class="fa fa-sitemap widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Active Direct <br/> Sponsor</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php echo $total_referral;?></span></h2>

                                       

                                    </div>

                                </div>

                            </div> -->



                               <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl2">

                                    <i class="fa fa-sitemap widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Inactive Direct <br/> Sponsor</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php echo $total_referral1;?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>  -->
                            
                            
                              <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-green corl10">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics"> Inactive Direct Seller</p>
                                        <br>
                                        <h4 class=""><span><i class=""></i>

                                            [Group A: <?php echo $total_associate_left1; ?> : Group B: <?php echo $total_associate_right1; ?>]

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div> 
                            
                            
                            
                            
                        
                  
                                                  <!--   <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl5">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                      <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Capping</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 
-->
<?php /*if($f['current_capping']=='' || $f['current_capping']==0) {
   $selfpurchase = $f['user_rank_name'];
                    if($selfpurchase =='Basic'){
                        $newcap = 1000;
                    }elseif($selfpurchase=='Standard'){
                        $newcap = 1400;
                    }else{
                        $newcap = 0;
                    }  
    echo $newcap; 
    
    
}

                                               else  { echo $f['current_capping']; }*/
                                               /* if($selfpurchase =='Basic'){
                        $newcap = 1000;
                    }elseif($selfpurchase=='Standard'){
                        $newcap = 1400;
                    }elseif($selfpurchase=='Starter'){
                        $newcap = 700;
                    }elseif($selfpurchase=='Premium'){
                        $newcap = 1800;
                    }else{
                        $newcap = 500;
                    }*/
                                               
                                               
                                           // if($f['current_capping']=='' || $f['current_capping']==0) {
                           // by me 17march22
                                               // if($f['user_rank_name']=='Premium'){echo 1800 ;}else if($f['user_rank_name']=='Standard'){echo 1400 ;}else if($f['user_rank_name']=='Basic'){echo 1000 ;}else if($f['user_rank_name']=='Starter'){echo 700 ;}else{ echo 500;}
                                                    
                                              //  if($f['user_rank_name']=='Premium'){echo 1800 ;}else if($f['user_rank_name']=='Standard'){echo 1400 ;}else if($f['user_rank_name']=='Basic'){echo 1000 ;}else if($f['user_rank_name']=='Starter'){echo 700 ;}else{ echo $f['current_capping'];}

                                           // }else { echo $f['current_capping']; }
                                 //if($f['user_rank_name']=='Premium'){echo 2000 ;}else if($f['user_rank_name']=='Standard'){echo 1000 ;}else if($f['user_rank_name']=='Basic'){echo 500 ;}else if($f['user_rank_name']=='Starter'){echo 250 ;}else{}
                                               ?>
                                            <!--  </span></h2>
                                    </div>
                                </div>
                            </div>--><!-- end col -->
                            
                        <?php
                        $selfrepurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalbv from amount_detail where user_id='$userid'"));

                        $selfrepbv=$selfrepurchase['totalbv'];
                        
                        if ($selfrepbv>0) {
                        
                           $selfrepbv=$selfrepbv;
                        
                        }else{
                        
                           $selfrepbv=0; 
                        
                        }
                       // echo $selfrepbv; die;
                        ?>
                            
                           
                           
                            
                            <!--   <div class="col-lg-3 col-md-6">-->

                            <!--    <div class="card-box widget-box-two widget-two-custom bg-yellow">-->

                            <!--        <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                            <!--        <div class="wigdet-two-content">-->

                                      

                            <!--              <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Level Income</p>-->

                            <!--            <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php if($loyalty_income['total66']=='' || $loyalty_income['total66']==0) { echo '0.00'; } else  { echo number_format($loyalty_income['total66']); } ?></span></h2>-->

                                       

                            <!--        </div>-->

                            <!--    </div>-->

                            <!--</div>-->

    

                             <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-green">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Repurchasing Income</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php if($repurchase_level['total66']=='' || $repurchase_level['total66']==0) { echo '0.00'; } else  { echo number_format($repurchase_level['total66']+$repurchase_level['ad_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>  -->


                     <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl12">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total SV</p>

                                        <h4><span><i class=""></i>

                                        [Group A: <?php echo $leftamt; ?> : Group B: <?php echo $rightamt; ?>]

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>  
                            
                      <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl13">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Carry Forward SV</p>

                                        <h4 class=""><span><i class=""></i>

 [Group A: <?php 

if ($tot_lcf['lcf']=='' ) {

 echo "0";

}else{

 echo $tot_lcf['lcf'];

}

  ?> : Group B: <?php 


if ($tot_rcf['rcf']=='') {

 echo "0";

}else{

 echo $tot_rcf['rcf'];

}

  ?>]


                                         </span></h4>
                                         </div>
                                </div>
                              </div>  
                              
                              
                              <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl12">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total RSV</p>

                                        <h4><span><i class=""></i>

                                        [Group A: <?php echo $leftamt_rbv; ?> : Group B: <?php echo $rightamt_rbv; ?>]

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>


                        </div>
          

                        <div class="row">
                            
<?php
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

?>
                            
                            
                              
                            
<?php
$currentMonthStartDate = date('Y-m-01');
$currentMonthEndDate = date('Y-m-t');

$tot_lrbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history_repurchase where income_id='$userid' and position='left' and description='Lost BV' and status='0' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' "));

$tot_rrbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history_repurchase where income_id='$userid' and position='right' and description='Lost BV' and status='0' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' "));

?>
     
                            
                             <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl13">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Carry Forward RSV</p>

                                        <h4 class=""><span><i class=""></i>

 [Group A: <?php 

if ($tot_lrbv['lcf']=='' ) {

 echo "0";

}else{

 echo $tot_lrbv['lcf'];

}

  ?> : Group B: <?php 


if ($tot_rrbv['rcf']=='') {

 echo "0";

}else{

 echo $tot_rrbv['rcf'];

}

  ?>]


                                         </span></h4>
                                         </div>
                                </div>
                              </div>    
                              
             <?php      
                $activation=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from register_e_wallet where user_id='$userid'"));
                $activation=$activation['amount'];
            ?>                  
                             <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl2">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Activation Wallet</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($activation=='' || $activation==0) { echo '0.00'; }

                                               else  { echo number_format($activation,2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>
                            
        <?php      
                $shopping=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from shopping_e_wallet where user_id='$userid'"));
                $shopping=$shopping['amount'];
            ?>                  
                             <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl2">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Shopping Wallet</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($shopping=='' || $shopping==0) { echo '0.00'; }

                                               else  { echo number_format($shopping,2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>  
                            
                            
             <?php      
                $fixshopping=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from shopping_e_wallet_fix where user_id='$userid'"));
                $fixshopping=$fixshopping['amount'];
            ?>               <!--   
                             <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl2">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Fix Shopping Wallet</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

<?php if($fixshopping=='' || $fixshopping==0) { echo '0.00'; }

                                               else  { echo number_format($fixshopping,2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>      -->           


                            <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl1">

                                    <i class="fa fa-sitemap widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Direct Sponsor</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php echo $total_referral;?></span></h2>

                                       

                                    </div>

                                </div>

                            </div> -->
                            

                              
                           <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl3">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total Current <br> Month BV</p>

                                        <h4><span><i class=""></i>

                                        [Group A: <?php echo $leftamt_bv; ?> : Group B: <?php echo $rightamt_bv; ?>]

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>  -->
                            
                            
                            <?php
                             $total_sale_bv_team=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pp) as total5 from amount_detail where user_id IN (SELECT down_id FROM matrix_downline WHERE income_id = '$userid') and buy_type='First Buy'"));
                            
                             $total_sale_rbv_team=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pp) as total5 from amount_detail where user_id IN (SELECT down_id FROM matrix_downline WHERE income_id = '$userid') and buy_type!='First Buy'"));
                            ?>
                            
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl3">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total Downline Sale BV</p>

                                        <h4><span><i class=""></i>

                                       <?php echo $total_sale_bv_team['total5']; ?>

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>  -->
                            
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl3">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Total Downline Sale RBV</p>

                                        <h4><span><i class=""></i>

                                       <?php echo $total_sale_rbv_team['total5']; ?>

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>  -->
                              
                           <!-- <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-red corl4">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Carry Forward BV</p>

                                        <h4 class=""><span><i class=""></i>

 [Group A: <?php 

if ($tot_lcf_bv['lcf']=='' ) {

 echo "0";

}else{

 echo $tot_lcf_bv['lcf'];

}

  ?> : Group B: <?php 


if ($tot_rcf_bv['rcf']=='') {

 echo "0";

}else{

 echo $tot_rcf_bv['rcf'];

}

  ?>]


                                         </span></h4>
                                         </div>
                                </div>
                              </div>-->

                          <!--
                            <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bLeft:qua corl5">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Self Purchase PV</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                       <?php if($selfrepbv=='' || $selfrepbv==0) { echo '0.00'; }

                                               else  { echo number_format($selfrepbv); } ?></span></h2>

                                    </div>

                                </div>

                            </div>-->
                            
<?php
 $total_month_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalbv from self_bv_history where user_id='$userid' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate'"));
 $total_month_bv1=$total_month_bv['totalbv'];
?>
                            
                            <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom  corl8">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Self Current <br>Month BV</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                     <?php if($total_month_bv1=='' || $total_month_bv1==0) { echo '0.00'; }

                                               else  { echo number_format($total_month_bv1); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->
                            
                           
            <?php
            $total_month_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalbv from self_bv_history where user_id='$userid'"));
            $total_month_bv1=$total_month_bv['totalbv'];
            ?>
                            
                            
                             <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-yellow corl12">

                                    <i class="fa fa-certificate widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Last 5 Month BV</p>

                                        <h4><span><i class=""></i>

                                        [<?php if($total_month_bv1>0){ echo $total_month_bv1;}else{ echo "0";} ?>]

                                         </span></h4>

                                       

                                    </div>

                                </div>

                            </div>-->     
                            
                            
                            
                            <!--<div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom  corl8">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">BV Rate</p>

                                        <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> 

                                     <?php if($per_pair=='' || $per_pair==0) { echo '0.00'; }

                                               else  { echo $per_pair; } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div>-->

                               <?php   $last_datea = date('Y-m-d', strtotime('-7 Day')); ?>   




                            <!--  <div class="col-lg-4 col-md-6">-->

                            <!--    <div class="card-box widget-box-two widget-two-custom bg-green corl4">-->

                            <!--        <i class="fa fa-certificate widget-two-icon"></i>-->

                            <!--        <div class="wigdet-two-content">-->

                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">My Rank</p>-->

                            <!--            <h4>&nbsp;<span><i class=""></i>-->

                

    

                                   

                            <!--             </span></h4>-->

                                       

                            <!--        </div>-->

                            <!--    </div>-->

                            <!--</div>-->

                            <!--                 <div class="col-lg-3 col-md-6">-->

                            <!--    <div class="card-box widget-box-two widget-two-custom bLeft:qua corl2">-->

                            <!--        <i class="fa fa-certificate widget-two-icon"></i>-->

                            <!--        <div class="wigdet-two-content">-->

                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">My Team RP</p>-->

                            <!--            <h4><span><i class=""></i>-->

                            <!--            [<!--  Left:<?php echo $tptal_repurchase21['totalleftamount']; ?> : Right:<?php echo $tptal_repurchase22['totalleftamount']; ?>(<?php echo $tptal_repurchase22['totalleftamount']-$tptal_repurchase['totalleftamount']; ?>+<?php echo $tptal_repurchase['totalleftamount']; ?>)] -->



                            <!--             Left:<?php echo $tptal_repurchase21['totalleftamount']; ?> : Right:<?php echo $tptal_repurchase22['totalleftamount']; ?>]-->



                            <!--             </span></h4>-->

                                       

                                       

                                       

                            <!--        </div>-->

                            <!--    </div>-->

                            <!--</div>-->
 
</div>


                        <!-- end row -->



                         <div class="row">
                             
                            <!-- <div class="col-lg-3 col-md-6">-->

                            <!--    <div class="card-box widget-box-two widget-two-custom bg-green">-->

                                    <!--<i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                            <!--        <div class="wigdet-two-content">-->
                            <!--              <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Travel Fund Status</p>-->

                            <!--             <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"><?php  ?>-->
                            <!--             </span>-->
                                         
                                         
                            <!--             </h2>-->

                                       

                            <!--        </div>-->

                            <!--    </div>-->

                            <!--</div>-->

                   

            <!--      <div class="col-lg-3 col-md-6">

                                <div class="card-box widget-box-two widget-two-custom bg-green">

                                    <i class="mdi mdi-currency-inr widget-two-icon"></i>

                                    <div class="wigdet-two-content">

                                        

                                          <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Frenchise Income</p>

                                         <h2 class=""><span><i class=""></i></span> <span data-plugin="counterup"> <?php if($loyalty_income['total66']=='' || $loyalty_income['total66']==0) { echo '0.00'; } else  { echo number_format($loyalty_income['total66']+$loyalty_income['ad_charge'],2); } ?></span></h2>

                                       

                                    </div>

                                </div>

                            </div> -->

                             </div>
                             
                             <div class="row">

                            <div class="col-lg-6">
                                <div class="card-box" style="height:auto;">

                                    <h4 class="m-t-0 header-title" style="color:#000"><b>Last 10 Referral </b></h4>

                                        <div class="table-responsive">

                                        <table class="table table-hover m-0 mails table-actions-bar">

                                            <thead>
                                            <tr>
                                               <th>Username</th>
                                                <th>Fullname</th>
                                                <th style="width:110px;">Register Date</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php 
                          $dir=1;
                          $direct=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by id desc limit 10");
                          while($direct_member=mysqli_fetch_array($direct)) 
                          { 
                           ?>
                                            <tr>
                                                <td><?php echo $direct_member['username'];?> </td> 
                                                <td><?php echo $direct_member['first_name']." ".$direct_member['last_name'];?> </td>
                                                <td><?php echo $direct_member['registration_date'];?> </td>
                                            </tr>
                                            <?php $dir++;} ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <a href="direct-sponsor-member-report.php">
                                        <button class="btn btn-success" style="margin-top: 10px;">View All</button></a>
                                </div>
                            </div>
                            <!-- end col -->



                             <div class="col-lg-6">
                                <div class="card-box" style="height:auto;">
                                    <h4 class="m-t-0 header-title" style="color:#000"><b>Last 10 Transactions</b></h4>
                                        <div class="table-responsive">
                                        <table class="table table-hover m-0 mails table-actions-bar">
                                          <thead>
                                            <tr>
                                                <th style="width: 200px;">Transaction type</th>
                                                <th>Receive date</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php 
                                            $dir1=1;
                          $direct1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where user_id='$userid' order by id desc limit 10");
                          while($direct_member1=mysqli_fetch_array($direct1)) 
                          { ?>
                                            <tr>
                                                <td><?php echo str_replace("Income","Bonus",$direct_member1['ttype']);?> </td> 
                                                <td><?php echo $direct_member1['receive_date'];?></td>
                                            </tr>
                                            <?php $dir++;} ?>

                                            </tbody>
                                        </table>
                                    </div>

                                    <a href="ewallet-transaction-history.php" ><button class="btn btn-success" style="margin-top: 10px;">View All</button></a>
                                </div>
                            </div>
                            <!-- end col -->
                        </div>
          </div> <!-- container -->
                </div> <!-- content -->
                
                
                
                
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



        <!--C3 Chart-->

        <script type="text/javascript" src="js/d3.min.js"></script>

        <script type="text/javascript" src="js/c3.min.js"></script>



        <!--Echart Chart-->

    <script src="js/echarts-all.js"></script>



        <!-- Dashboard init -->

        <script src="js/jquery.dashboard.js"></script>



        <!-- App js -->

        <script src="js/jquery.core.js"></script>

        <script src="js/jquery.app.js"></script>



<script type="text/javascript" src="js/squareCountDownClock.js"></script>

    <script>
		   $('#popupmodal').modal('show')
	</script>

       <script>
		    $('#popupmodal5').modal('show')
		</script>


    <script type="text/javascript">

        $(document).ready(function(){

            dt = new Date();



    

   var date = new Date();

            var time = new Date(date.getTime());

            time.setMonth(date.getMonth() + 1);

            time.setDate(0);

            var days =time.getDate() > date.getDate() ? time.getDate() - date.getDate() : 0;

                     

                   

        dt.setDate(dt.getDate() + days);
        
        dt.setHours(24);
        
        dt.setMinutes(0);
        
        dt.setSeconds(0);



            $('#app').squareCountDownClock({

                countdownDate: dt,

                topColor: 'gold',//orange,red,yellow

                innerLabelColor: 'skyblue'

            }).startTimer();

        });



    </script>
    <script>
        // Set the date we're counting down to
      //  var countDownDate = new Date("mar 13, 2022 00:00:00").getTime();
     var countDownDate = new Date("<?php echo date("Y-m-d H:i:s", strtotime($activation.'+90 days'));?>").getTime();
        var x = setInterval(function() {
          var now = new Date().getTime();
          var distance = countDownDate - now;
          var days = Math.floor(distance / (1000 * 60 * 60 * 24));
          var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
          var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
          var seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
          document.getElementById("countdownTimer").innerHTML = days + "d " + hours + "h " + minutes + "m " + seconds + "s ";
          if (distance < 0) {
            clearInterval(x);
            document.getElementById("countdownTimer").innerHTML = "EXPIRED";
          }
        }, 1000);
        </script>
    </body>

</html>