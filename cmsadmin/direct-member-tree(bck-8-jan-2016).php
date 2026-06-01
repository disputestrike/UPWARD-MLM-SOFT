<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 


if(isset($_GET['id'])){
	$userID = $_GET['id'];
	$action = 'UpdateProduct';
	// get product detail 
	$sqlQury=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userID."' or username='".$userID."'");
	$f=mysqli_fetch_assoc($sqlQury);
	
	$userid=$f['user_id'];
	$fz=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userID' or username='$userID'"));

}


?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

<script type="text/javascript" src="<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckeditor.js"></script>
    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
</head>

<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
     <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">

            <!-- header section start-->
    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php");?>
           
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">

            <div class="row">
			
			<div class="col-lg-12 center-block" style="float:none;">
                    <section class="panel">
                        <header class="panel-heading">
                            Direct Refferal
                        </header>
                        <div class="panel-body">
                            <form class="form-horizontal" action="direct-member-tree.php?id=<?php echo $_POST[id]; ?>" role="form" method="get">
							    <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-4 col-sm-4 control-label">Enter User ID/User Name</label>
                                    <div class="col-lg-3">
                                        <input type="text" name="id" class="form-control" placeholder="Enter User ID/User Name" required>
									</div>
                                </div>
                               <div class="form-group">
                                    <div class="col-lg-offset-4 col-lg-8">
                                        <input type="submit" class="btn btn-primary" name="Search" value="Submit">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
			
			
			
			
			
			
			
			
			
			<?php if(isset($_GET['id']) && mysqli_num_rows($sqlQury)>0){ ?>
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                            Direct Refferal
                        </header>
                        <div class="panel-body">
						
							<div class="col-md-9 table-responsive">
				
				<table class="table table-bordered text-center">
					 <tbody><tr>
					  <td><b>Empty</b></td>
					   <td><b>Member</b></td>
					  <td><b>Manager<br>L: 47 | R: 0</b></td>
					  <td><b>Senior<br>Manager<br>L: 6 | R: 0</b></td>
					  <td><b>Group<br>Manager<br>L: 0 | R: 0 </b></td>
					  <td><b>Manager<br>Mentor<br>L: 0 | R: 0 </b></td>
					  <td><b>Director<br>L: 0 | R: 0 </b></td>
					 </tr>

					 <tr>
					  <td><img src="images/empty.gif" id="menu_link2" height="45" width="50"></td>
					   <td><img src="images/member.gif" id="menu_link2" height="45" width="50"></td>
					  <td><img src="images/manager.png" id="menu_link2" height="45" width="50"></td>
					  <td><img src="images/sm2.png" id="menu_link2" height="45" width="50"></td>
					  <td><img src="images/group-manager.png" id="menu_link2" height="45" width="50"></td>
					  <td><img src="images/manager-mentor.png" id="menu_link2" height="45" width="50"></td>
					  <td><img src="images/director.png" id="menu_link2" height="45" width="50"></td>
					 </tr>

				</tbody></table>
				
				</div>
				
				<div class="col-md-3">
					<form name="tree" method="get" action="binary-tree.php">
	<input name="id" style="width:150px;" value="" paceholder="Enter Userid" type="text">&nbsp;&nbsp;&nbsp;&nbsp;
<input name="submit" value="Search" type="submit">&nbsp;&nbsp;&nbsp;&nbsp;</form><br>

				</div>

				
					<div class="clearfix"></div>
					
					
					
							<div class="table-responsive">
                        
                        	<div class="content">
                        	
								<div class="tree" style="height:500px;">
									<ul>
										<li>
											<a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a>
											
											<ul>
												<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
										<li><a href="#" class="tooltip1"><img src="images/manager-mentor.png" class="iicon"/><br />123456<br />FrozenAge<br />2015-10-25<br />Premium
											
											<span><img class="callout" src="images/callout.gif" />
                                  <div class="flyout">
                                  <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                    <tr>
                                      <td align="left">User ID:</td>
                                      <td align="left"><?php echo $userid;?></td>
                                    </tr>
                                    <tr>
                                      <td align="left">Full Name:</td>
                                      <td align="left">Aric Lim</td>
                                    </tr>
                                   
                                    <tr>
                                      <td align="left">Country:</td>
                                      <td align="left">Singapore</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Sponsor ID:</td>
                                      <td align="left">123456</td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">L: </td>
                                    </tr>

                                    <tr>
                                      <td align="left">Total BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Current BV:</td>
                                      <td align="left">L: </td>
                                    </tr>
                                    <tr>
                                      <td align="left">Carry Forward BV:</td>
                                      <td align="left">L: </td>
                                    </tr>



                                    
                                  </table>
                                </div>
                                </span>
								</a></li>
								
											</ul>
											
										</li>
									</ul>
								</div>
                                        
							</div>
                        
							</div>
							
                        </div>
                    </section>
                </div>
			<?php } ?>
           
            </div>
            
            

            </div>
            <!--body wrapper end-->
 <script type="text/javascript">
                         // Replace the <textarea id="editor1"> with a CKEditor
                        // instance, using default configuration.
                        CKEDITOR.replace( 'editor2',
                         {
                              filebrowserBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html',
                              filebrowserImageBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Images',
                              filebrowserFlashBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Flash',
                              filebrowserUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Files',
                              filebrowserImageUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Images',
                              filebrowserFlashUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Flash',
                              filebrowserWindowWidth : '1000',
                              filebrowserWindowHeight : '700'
                         });
                         </script>
                         

            <!--footer section start-->
           <?php include("footer.php");?>
            <!--footer section end-->


        </div>
        <!-- body content end-->
        
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>

<!--common scripts for all pages-->

<script src="js/scripts.js"></script>


<script type="text/javascript">

    $(document).ready(function() {

        //countTo

        $('.timer').countTo();

        //owl carousel

        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>

</body>
</html>