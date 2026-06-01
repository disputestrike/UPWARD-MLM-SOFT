<?php  
include("includes/header.php");


$first_day_this_month = date('Y-m-01'); 
$last_day_this_month  = date('Y-m-t');
//$check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalleftamount from amount_detail where user_id='$userid' and status=1"));

 $check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and (product_type='Activation Product' || product_type='Upgrade Product') and pay_status=1"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and (product_type='Activation Product' ||  product_type='Upgrade Product') and pay_status=1"));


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
									
									<div class="col-xs-12" id="example2">
					<div class="mxb">
					    RECOGINATION
LEVEL : <?php 
                           if($f['designation']=='Free User')
                            {
                               echo "Free User";
                            }
                            else
                            {
                               echo $f['designation'];
                            }

                            ?>
                    </div>
                    <div class="mxb">
                        <?php
                            if ($check_slab['totalleftamount']>0) {
                                $check_slab['totalleftamount']=$check_slab['totalleftamount'];
                            }else{
                                 $check_slab['totalleftamount']=0;
                            }

 echo  "Self Purchase PV: ".$tptal_repurchase11['totalleftamount']; ?>
                    </div>
                     <div class="mxb">
                        <?php
                      
                            if ($f['capping_slab']==1) {
                                $capping=50000;
                            }else if ($f['capping_slab']==2) {
                                $capping=100000;
                            }else if ($f['capping_slab']==3) {
                                $capping=200000;
                            }else{
                                 $capping="N/A";
                            }

 echo  " Capping: ".$capping; ?>
                    </div>
                    <div class="mxb">
                        <?php
                            if ($f['leader_rank']>0) {
                                $f['leader_rank']="Pool ".$f['leader_rank'];
                            }else{
                                 $f['leader_rank']="N/A";
                            }

 echo  "Leadership Pool: ".$f['leader_rank'];


                            ?>
                    </div>
                    <div class="mxb last">
                        <?php
                            if ($f['repurchase_status']>0) {
                                $check_slab['repurchase_status']="Active";
                            }else{
                                 $check_slab['repurchase_status']="Inactive";
                            }

 echo  "Repurchase  Status: ".$check_slab['repurchase_status'];echo"<br>";
if ($f['next_repurchase_date']!='') {
  echo  "Next Repurchase Date: ".$f['next_repurchase_date'];
}

                            ?>
                    </div>
				</div>
				
				<div class="clearfix"></div>
                                </div>
							</div>
						</div>
                        <!-- end row -->
                        
          <?php                if($f['user_rank_name']=='Free User') { ?>


         <div class="row">
    <div class="col-md-12 no-right-padding">
                      <div class="desc" style="background: url(images/timer.jpg) 0% 85%;;padding: 10px 20px; font-size: 19px;color: #fff;border-radius: 3px;font-weight: initial;margin-bottom: 11px;text-align: center;">
                      <h2 style="color: #fff; padding-bottom: 14px;font-size: 17px;border-bottom: 1px solid #efefef;text-align: center;letter-spacing: 2px;"> Time left to Activation </h2>
             <?php
                                   $dates=$f['registration_datetyme'];
       
             ?>
                      <center><h1 style="color: #fff; font-family: 'Bree Serif', serif !important;" id="demo"></h1></center>
                      <script>
                                    var countDownDate = new Date("<?php echo date("Y-m-d H:i:s", strtotime($dates.'+30 days'));?>").getTime();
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
 </div>  
                  </section>
                       </div></div>
 <?php } ?>

         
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
                                <a href="direct-member-tree.php">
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