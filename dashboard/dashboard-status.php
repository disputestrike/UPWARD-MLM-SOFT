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
                                    <h4 class="page-title">DASHBOARD</h4>
                                    <ol class="breadcrumb p-0 m-0">
                                        <li class="active">
                                           DASHBOARD
                                        </li>
                                    </ol>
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

														<td><?php if ($f['champiaon_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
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
													<td><?php if ($f['schampiaon_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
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
														<td><?php if ($f['tf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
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
														<td><?php if ($f['cf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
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
														<td><?php if ($f['hf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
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
														<td><?php if ($f['rf_status']=='1') { ?><img src="../cmsadmin/images/qwalify.png" width="50px;"><?php	}else{ ?><img src="../cmsadmin/images/notqwalify.png" width="50px;"><?php } ?></td>
													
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