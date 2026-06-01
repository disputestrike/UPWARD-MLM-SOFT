<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <title>Welcome</title>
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
	@media (max-width:450px){
		.btn-primary{
			width:100%;
			margin-bottom:10px !important;
		}
	}
</style>


<meta charset="utf-8">

<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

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

                        <br/>

                        <div class="row">
                            <div class="col-lg-9 center-page">
                                <div class="text-center">
                                    <h3 class="m-b-30 m-t-20">REPLICATED LINK
</h3>
                                    
                                </div>

                                
                            </div><!-- end col -->
                        </div>
                              <!-- Bootstrap Modals -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card-box" style="text-align: center;">

                                  Replicated Link :  <a href="https://upwardint.com/dashboard/replicatedLink.php?Ref=<?php echo $f['username'];?>" rel="gallery" target="_blank">
                                  https://upwardint.com/dashboard/replicatedLink.php?Ref=<?php echo $f['username'];?>
                           </a>  <br/>
                           <br/>

                          <!--  <a href="http://www.facebook.com/sharer.php?u=http://182.76.237.238/~syscheck/dream_land/dashboard/register.php?ref=<?php echo $f['username'];?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Facebook</button> </a> 

                            <a href="http://twitter.com/share?url=http://182.76.237.238/~syscheck/dream_land/dashboard/register.php?ref=<?php echo $f['username'];?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Twitter</button> </a> 

                            <a href="https://api.whatsapp.com/send?text=http://182.76.237.238/~syscheck/dream_land/dashboard/register.php?ref=<?php echo $f['username'];?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Whatsapp</button> </a>
                           
                               <a href="https://plusone.google.com/_/+1/confirm?hl=en&url=http://182.76.237.238/~syscheck/dream_land/dashboard/register.php?ref=<?php echo $f['username'];?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Google+</button> </a>-->
                            <br/>

                                    <!-- sample modal content -->
                                </div>
                            </div>
                        </div>
                       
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