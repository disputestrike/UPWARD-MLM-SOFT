<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <title>Welcome JD Dreams Network PVT> LTD || Certificate</title>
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
		.certificate{
	background:url(images/certificate.jpg) no-repeat !important;
	width:800px;
	height:566px;
	margin:30px auto;
	position:relative;
	z-index:1;
	
}
.certificate h4{
	font-family: arial;
    text-transform: uppercase;
    font-weight: bold;
    text-align: center;
    margin-bottom: 15px;
	font-size:16px;
	color:#42389d;
	margin-top:25px;
	line-height:23px;
}
.greatvibes {
    text-align: center !important;
    padding-top: 243px;
    font-size: 48px;
    margin-bottom: 0;
    color: #222;
}
.certificate-content{
	width:600px;
	margin:0 auto;
	position:relative;
	z-index:2;
}
.botpara{
	font-size:13px;
}
.date{
	font-size: 20px;
    position: absolute;
    bottom: -107px;
    left: 142px;
}
.sign {
    position: absolute;
    left: 383px;
    bottom: -108px;
}
.sign img{
	width:110px;
}
.rank {
    color: #b78600;
    font-weight: bold;
    text-transform: uppercase;
    font-size: 20px;
	text-align:center;
}
.ranktrophy{
	position:absolute;
	top:55px;
	right:0;
	text-align:center;
}
.ranktrophy img{
	width:55px;
	margin-bottom:3px;
}
.certlogo{
	position:absolute;
	left:20px;
	top:55px;
}
.certlogo img{
	width:160px;
}
@media print {
	body {-webkit-print-color-adjust: exact;}
	.certificate{
		content:url(images/certificate.jpg) no-repeat !important;
	}
	.certificate h4{
		margin-bottom:30px;
	}
	.date{
		margin-top:35px;
	}
}
@page {
    size:A4 landscape;
    margin-left: 0px;
    margin-right: 0px;
    margin-top: 0px;
    margin-bottom: 0px;
    margin: 0;
    -webkit-print-color-adjust: exact;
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
                            <div class="col-lg-12">
                                <div id="printableArea">
											<div class="certificate">
												<div class="certificate-content">
													<div class="certlogo">
														<img src="images/logo2.png" alt="" />
													</div>
													<div class="ranktrophy">
														<img src="images/trophy.png" alt="" />
														<div class="rank"><?php 

                                                   if($f['user_rank_name']=='Free User')

                                                    {

                                                       echo "Free User";

                                                    }

                                                    else

                                                    {

                                                       echo $f['user_rank_name'];

                                                    }



                                                    ?></div>
													</div>
													
													<h1 class="greatvibes"><?php echo $f['first_name']." ".$f['last_name']; ?></h1>
													<h4>JD DREAMS NETWORK PVT. LTD. PROUDLY PRESENTS THIS CERTIFICATE OF ACHIEVEMENT FOR YOUR OUTSTANDING PERFORMANCE.</h4>
													
													<div class="date">
														<?php
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='$userid' order by id desc limit 1");
                      while($data1=mysqli_fetch_array($data))
                      {

                        echo $data1['date'];
                      } ?>
													</div>
													<div class="sign">
														<img src="images/sign.png" alt="" />
													</div>
												</div>
											</div>
											<br />
											
										</div>
									
							<!-- 		<p class="text-center"><a href="javascript:void(0);" class="btn btn-primary" onclick="printDiv('printableArea')">Print</a></p> -->
									 <p class="text-center"> <a href="javascript:void(0);" class="btn btn-primary" id="print" onclick="javascript:printDiv('printableArea')" >Print</a></p> 
						     <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>
    <script language="javascript" type="text/javascript">
        function printDiv(divID) {
            var divElements = document.getElementById(divID).innerHTML;
            var oldPage = document.body.innerHTML;
            document.body.innerHTML = 
              "<html><head><title></title></head><body>" + 
              divElements + "</body>";
              window.print();
              document.body.innerHTML = oldPage;
              location.reload();
        }
    </script>
                              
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