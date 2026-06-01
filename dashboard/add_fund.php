<?php include("includes/header.php");

echo $userid;
if(isset($_POST['submit'])){
    echo "jdslkfjs";
    print_r($_SESSION);
    
   $userid=$_POST['userid']; 
   $amount=$_POST['amount'];
    
}

?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <?php include("includes/tittle.php");?>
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
                                    <h4 class="page-title">Add Fund</h4>
                                    <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>    
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->


                     
                        <!-- end row -->

                        <div class="row">
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Add Ammount</h3>
                                    </div>
                                    <div class="panel-body">
                                       


                                        <div class="text-left">
                                            
 <div class="panel-body">
                                            
                  <!--<form action="https://perfectmoney.is/api/step1.asp" method="post" class="form_container left_label">-->
                        <form action="" method="post" class="form_container left_label">
								<div class="form-group">
									<label class="field_title">Amount</label>
									<input name="userid" type="hidden">
									
									<div class="form_input">
										<input name="amount" type="number" required tabindex="1" class="form-control" id="exampleInputAddress" />
									</div>
								</div>
							
			
							
								<div class="form-group">
									<div class="form_input">
										<button type="submit" class="btn btn-primary">Add Fund</button>
										<!--<a href="support.php"><button type="button" class="btn btn-primary">Back</button></a>-->
									</div>
								</div>
	<input type="hidden" name="PAYEE_ACCOUNT" value="U25117903"></br>
    <input type="hidden" name="PAYEE_NAME" value="CANTHO"></br>
    <input type="hidden" name="PAYMENT_UNITS" value="USD"></br> 
    <input type="hidden" name="PAYMENT_ID" value="123456"></br>
    <!--<input type="hidden" name="STATUS_URL" value="http://182.76.237.238/~syscheck/cantho/userpanel/perfact_money/success.php"></br>
    <input type="hidden" name="PAYMENT_URL" value="http://182.76.237.238/~syscheck/cantho/userpanel/perfact_money/success.php"></br>
    <input type="hidden" name="NOPAYMENT_URL" value="http://182.76.237.238/~syscheck/cantho/userpanel/perfact_money/success.php"></br>-->
    <input type="hidden" name="BAGGAGE_FIELDS" value="">		
						</form>
                </div>

                                        </div>

                                   
                                    </div>
                                </div>
                                <!-- Personal-Information -->

                           
                            </div>

 

              </section>

</form>




                                </div>
                                <!-- end row -->



                            </div>
                            <!-- end col -->

                        </div>
                        <!-- end row -->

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

        <!-- Sparkline charts -->
        <script src="js/jquery.sparkline.min.js"></script>
        <script src="js/jquery.profile.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

    </body>
</html>