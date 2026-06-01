<?php  
include("includes/header.php");
$now = time(); // or your date as well
$date=$f['activation_date'];
$stop_date1 = date('Y-m-d', strtotime($date . ' +45 day'));
$your_date = strtotime($stop_date1);
$datediff = $your_date-$now;
$a= round($datediff / (60 * 60 * 24));

$stop_date1 = date('Y-m-d', strtotime($date . ' +120 day'));
$your_date = strtotime($stop_date1);
$datediff = $your_date-$now;
$b= round($datediff / (60 * 60 * 24));


$stop_date1 = date('Y-m-d', strtotime($date . ' +30 day'));
$your_date = strtotime($stop_date1);
$datediff = $your_date-$now;
$c= round($datediff / (60 * 60 * 24));

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$leftamt=$querys1['totalleftamount'];
if ($leftamt>0) {
   $leftamt=$leftamt;
 //  $leftamtpp=$leftamt*100;
}else{
   $leftamt=0; 
  // $leftamtpp=0;
}
$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$rightamt=$querys12['totalrightamount'];
if ($rightamt>0) {
   $rightamt=$rightamt;
 //  $rightamtpp=$rightamt*100;
}else{
   $rightamt=0; 
 //   $rightamtpp=0;
}
$first_day_this_month = date('Y-m-01'); 
$last_day_this_month  = date('Y-m-t');
//$check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalleftamount from amount_detail where user_id='$userid' and status=1"));

 $check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid'  and pay_status=1"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid'  and pay_status=1"));
$anual=0;
if ($tptal_repurchase11['totalleftamount']>0) {
    $tptal_repurchase11['totalleftamount']=$tptal_repurchase11['totalleftamount'];
   
}else{
    $tptal_repurchase11['totalleftamount']=0;
  
}

$date=date('Y-m-d');


$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$leftamt=$querys1['totalleftamount'];
if ($leftamt>0) {
   $leftamt=$leftamt;
 //  $leftamtpp=$leftamt*100;
}else{
   $leftamt=0; 
  // $leftamtpp=0;
}
$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$rightamt=$querys12['totalrightamount'];
if ($rightamt>0) {
   $rightamt=$rightamt;
 //  $rightamtpp=$rightamt*100;
}else{
   $rightamt=0; 
 //   $rightamtpp=0;
}




$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
$leftamt_rank=$querys1_rank['totalleftamount'];
if ($leftamt_rank>0) {
   $leftamt_rank=$leftamt_rank;

}else{
   $leftamt_rank=0; 
 
}
$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
$rightamt_rank=$querys12_rank['totalrightamount'];
if ($rightamt_rank>0) {
   $rightamt_rank=$rightamt_rank;

}else{
   $rightamt_rank=0; 
 
}




// Find total monthly Repurchase




$tptal_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and product_type='Repurchase Product' and pay_status=1  and purchase_date>='$first_day_this_month' and purchase_date<='$last_day_this_month'"));
$anual=0;
if ($tptal_repurchase['totalleftamount']>0) {
    $tptal_repurchase['totalleftamount']=$tptal_repurchase['totalleftamount'];
    $point=$tptal_repurchase['totalleftamount'];
}else{
    $tptal_repurchase['totalleftamount']=0;
    $point=0;
}





//Code for Capping
// $activation_date11=$f['next_repurchase_date'];
//  $activation_date=$f['activation_date'];
//  $date=date("Y-m-d");
//  if ($activation_date>$date) {
//   $timestamp = strtotime($activation_date);
//  $day = date('d', $activation_date);
// $next_date=date('Y-m-').$day;
//  }else{
//    $next_date = date("Y-m-d", strtotime("+1 months", strtotime($activation_date)));
//  }
// if ($f['repurchase_status']==1) {
//  if ($f['next_repurchase_date']<$date) {
//    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='0' where user_id='".$f['user_id']."'");
// }
// }
//  if ($f['repurchase_status']==0) {
//  $chech_re=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and product_type='Repurchase Product' and pay_status=1  and purchase_date>'".$f['next_repurchase_date']."' "));
// $anual=0;
// if ($chech_re['totalleftamount']>0) {
//     $chech_re['totalleftamount']=$chech_re['totalleftamount'];
//     $point=$chech_re['totalleftamount'];
// }else{
//     $chech_re['totalleftamount']=0;
//     $point=0;
// }

// $chech_pointsf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select point from opa_point where id='".$f['rank']."' "));

// if ($chech_pointsf['point']<=$point && $chech_pointsf['point']!=''  &&  $point>0) {
//    $next_dated = date("Y-m-d", strtotime("+1 months", strtotime($activation_date11)));
//   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1',next_repurchase_date='$next_dated' where user_id='".$f['user_id']."'");
// }

// }
//  $activation_date=$f['activation_date'];
// if ($f['repurchase_status']=='0' && $f['designation']=='Affiliate') {
//     $next_dated = date("Y-m-d", strtotime("+12 months", strtotime($activation_date)));
//   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1',next_repurchase_date='$next_dated' where user_id='".$f['user_id']."'");
// }
                
                                      if($leftamt_rank>=500 && $rightamt_rank>=500 && $f['rank']=='0' && $f['designation']!='Free User') {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                               $amount=3000;
                               if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;
    
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','1','EXECUTIVE','1N/2D BOOT','3000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'EXECUTIVE Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='1',designation='EXECUTIVE',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=1500 && $rightamt_rank>=1500 && $f['rank']=='1' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                              $amount=8000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;

                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','2','SILVER','1N/2D BOOT CAMP','8000','$date','0')");
                                mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'SILVER Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='2',designation='SILVER',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=3500 && $rightamt_rank>=3500 && $f['rank']=='2' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                              $amount=15000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','3','GOLD','2N/3D HILL STATION TRIP','15000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'GOLD Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");
                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='3',designation='GOLD',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }









//Code for Monthly Repurchase BV 

$querys11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$first_day_this_month' and date<='$last_day_this_month'"));
$leftamt1=$querys11['totalleftamount'];
if ($leftamt1>0) {
   $leftamt1=$leftamt1;
}else{
   $leftamt1=0; 
}
$querys122=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$first_day_this_month' and date<='$last_day_this_month'"));
$rightamt2=$querys122['totalrightamount'];
if ($rightamt2>0) {
   $rightamt2=$rightamt2;
}else{
   $rightamt2=0; 
}


//Code for Update Leadership bonus
















$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['user_id']."'"));




 ?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <!-- C3 charts css -->
        <link href="css/c3.min.css" rel="stylesheet" type="text/css"  />
        <link href="css/flaticon.css" rel="stylesheet" type="text/css"  />
        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

      <!--   <script src="js/modernizr.min.js"></script> -->
<style type="text/css">
    .enlarged{
        min-height: 0px !important;
    }
    #example2 {
		 border: 2px solid gray;
		 padding: 15px 10px;
		 box-shadow: 1px 1px 3px 2px #888888;
		 margin-top:20px;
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
</style>
    <style>
    .mdplan1{
      background:#3dd0d8;
    }
    .mdplan2{
      background:#5a81ff;
    }
    .mdplan3{
      background:#af80e0;
    }
    .mdplan4{
      background:#f75497;
    }
    .mdplan5{
      background:#9eda46;
    }
    .mdplan6{
      background:#fe8e5c;
    }
    .mdplan7{
      background:#202833;
      color:#fff;
    }
    .mdplan7 h4{
      color:#fff;
    }
    </style>

<meta charset="utf-8">

<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
	$(document).ready(function(){
		$("#myModal").modal('show');
	});
</script>
    </head>


    <body >

 <!--pop up code-->
 <?php if($f['profile_status']==0)
 {
 ?>
 <div id="myModal" class="modal fade">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title">Account Information</h4>
            </div>
            <div class="modal-body">
				<p>Please Update Your Profile  Right Now.</p>
                <form>
                    <a href="update-profile.php" class="btn btn-primary text-right" style="margin-left: 400px;">Update Here</a>
                    <!--<button type="submit" class="btn btn-primary text-right"> Subscribe</button>-->
                </form>
            </div>
        </div>
    </div>
</div>
<?php } ?>
 <?php if($f['profile_status']==1 && $f['repurchase_status']==0 && $f['user_rank_name']!='Free User')
 {
 ?>
 <div id="myModal" class="modal fade">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title">Repurchase Information</h4>
            </div>
            <div class="modal-body">
				<p>Your Repurchase status is inactive, please do repurchase.</p>
               
            </div>
        </div>
    </div>
</div>
<?php } ?>
        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
              <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->



            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
            <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container" style="width:auto;">
                        <div class="row">
							<div class="col-xs-12">
								<div class="page-title-box">
                                    <div class="row">
                                        <div class="col-md-6 col-sm-6">
                                            <h4 class="page-title">Dashboard ( Distributor Id : <?php echo $f['user_id'];?> )</h4>
                                        </div>
                                        <div class="col-md-6 col-sm-6">
                                          <ol class="breadcrumb p-0 m-0">
                                                <li>
                                                     <a href="#" style="font-size: 15px;font-weight: bold;">Designation : <?php 
                                                   if($f['designation']=='Free User')
                                                    {
                                                       echo "Free User";
                                                    }
                                                    else
                                                    {
                                                       echo $f['designation'];
                                                    }

                                                    ?></a>
                                                </li>
                                            </ol>
                                        </div>
                                    </div>
                                    <div class="clearfix"></div>
									
			
				<div class="clearfix"></div>
                                </div>
							</div>
						</div>
                        <!-- end row -->
                        
         
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="panel">
                                    <div class="panel-body">
                    <div class="table-responsive text-center">
                      <div class="mdplan1">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>CHAMPION</h4></td>
                            <td><h4>COUNTDOWN</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>MAINTAIN DAYS</h4></td>
                            <td colspan="2"><h4>TARGET</h4></td>
                            <td><h4>MONTH</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($a>0) {
                              echo $a;
                            }else{
                                                        echo"Expired";

                            } ?></td>

                            <td><?php if ($f['champiaon_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php  }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                            <td>30</td>
                            <td><?php if ($leftamt>500) {
                              echo "500";
                            }else{
                              echo 500-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>500) {
                              echo "500";
                            }else{
                              echo 500-$rightamt;
                            } ?> BV</td>
                            <td></td>
                          </tr>
                        </table>
                      </div>
                      
                      
                      <div class="mdplan2">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>SUPER CHAMPION</h4></td>
                            <td><h4>COUNTDOWN</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>MAINTAIN DAYS</h4></td>
                            <td colspan="2"><h4>TARGET</h4></td>
                            <td><h4>MONTH</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($b>0) {
                              echo $b;
                            }else{
                                                        echo"Expired";

                            } ?></td>
                          <td><?php if ($f['schampiaon_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                            <td>30</td>
                              <td><?php if ($leftamt>1500) {
                              echo "1500";
                            }else{
                              echo 1500-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>1500) {
                              echo "1500";
                            }else{
                              echo 1500-$rightamt;
                            } ?> BV</td>
                            <td></td>
                          </tr>
                        </table>
                      </div>
                      
                      <div class="mdplan3">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>TRAVEL FUND</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>MAINTAIN DAYS</h4></td>
                            <td colspan="2"><h4>TARGET</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($f['tf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                            <td>30</td>
                          <td><?php if ($leftamt>1500) {
                              echo "1500";
                            }else{
                              echo 1500-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>1500) {
                              echo "1500";
                            }else{
                              echo 1500-$rightamt;
                            } ?> BV</td>
                          </tr>
                        </table>
                      </div>
                      
                      <div class="mdplan4">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>CAR FUND</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>MAINTAIN DAYS</h4></td>
                            <td colspan="2"><h4>TARGET</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($f['cf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                            <td>30</td>
                          <td><?php if ($leftamt>25000) {
                              echo "25000";
                            }else{
                              echo 25000-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>25000) {
                              echo "25000";
                            }else{
                              echo 25000-$rightamt;
                            } ?> BV</td>
                          </tr>
                        </table>
                      </div>
                      
                      <div class="mdplan5">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>HOUSE FUND</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>MAINTAIN DAYS</h4></td>
                            <td colspan="2"><h4>TARGET</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($f['hf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                            <td>30</td>
                            <td><?php if ($leftamt>35000) {
                              echo "35000";
                            }else{
                              echo 35000-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>35000) {
                              echo "35000";
                            }else{
                              echo 35000-$rightamt;
                            } ?> BV</td>
                          </tr>
                        </table>
                      </div>
                      
                      <div class="mdplan6">
                        <table class="table table-bordered">
                          <tr>
                            <td rowspan="2" style="width:200px;"><h4>ROYAL DIAMOND BONUS</h4></td>
                            <td><h4>STATUS</h4></td>
                            <td><h4>LEFT</h4></td>
                            <td><h4>RIGHT</h4></td>
                          </tr>
                          <tr>
                            <td><?php if ($f['rf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php }else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
                          
                              <td><?php if ($leftamt>5000000) {
                              echo "50,00,000";
                            }else{
                              echo 5000000-$leftamt;
                            } ?> BV</td>
                            <td><?php if ($rightamt>5000000) {
                              echo "50,00,000";
                            }else{
                              echo 5000000-$rightamt;
                            } ?> BV</td>
                          </tr>
                        </table>
                      </div>
                      
                      <div class="mdplan7">
                        <table class="table table-bordered">
                          <tr>
                            <td style="width:200px;"><h4>REWARD</h4></td>
                            <td><h4></h4></td>
                          </tr>
                        </table>
                      </div>
                    </div>
                  </div>
                                </div>

                              
                            </div><!-- end col -->
                        </div>

         
                        <div class="row">

                            <div class="col-sm-4">
                                <a href="index.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0076.jpg" style="width: 103px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Reports</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                             <div class="col-sm-4">
                                <a href="official-announcement.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0062.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Official Announcement</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                            <!--<div class="col-sm-3">-->
                            <!--    <a href="puc_product.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190730-WA0065.jpg" style="width: 80px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Shop Now</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->

                            <div class="col-sm-4">
                                <a href="direct-sponsor-member-report.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0070.jpg" style="width: 122px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Direct Sponsor</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                          </div>
                            <div class="row">
                          <!--   <div class="col-sm-3">
                                <a href="designation-achiever.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190928-WA0003.jpg" style="width: 121px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Designation Achievers</p>
                                       </div>
                                </div>
                                </a>
                            </div>-->
                            <!--<div class="col-sm-3">-->
                            <!--    <a href="direct-member-tree.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190927-WA0000.png" style="width: 103px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Unilevel Tree</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->
                            <div class="col-sm-4">
                                <a href="binary-tree.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0080.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Genealogy Tree</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                          <!--   <div class="col-sm-3">
                                <a href="binary-tree-sponsor.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0051.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Registration</p>
                                       </div>
                                </div>
                                </a>
                            </div> --><!-- end col -->

                        


                            <div class="col-sm-4">
                                <a href="update-profile.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0078.jpg" style="width: 89px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Profile</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
  <div class="col-sm-4">
                                <a href="update-beneficiary.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0064.jpg" style="width: 105px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Beneficiary</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                           </div>
                           <div class="row">
                          

                            <div class="col-sm-4">
                                <a href="update-password.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0042.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Password</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                            <div class="col-sm-4">
                                <a href="kyc_status.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0061.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update KYC</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->


                           <div class="col-sm-4">
                                <a href="purchaseinvoice-report.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0041.jpg" style="width: 74px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Purchase Invoice</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                            <!-- <div class="col-sm-3">-->
                            <!--    <a href="plan.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190730-WA0057.jpg" style="width: 90px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Our Reward</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->
</div>
<div class="row">
                            <!-- <div class="col-sm-3">
                                <a href="used-epin.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0049.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">My Used Pin History</p>
                                       </div>
                                </div>
                                </a>
                            </div> --><!-- end col -->

                            


                           

                            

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

    </body>
</html>