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

  $id=$_GET['id'];
  $sql=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$id."'");
  $row=mysqli_fetch_assoc($sql);
  
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits']))
{
$amount=$_POST['amount'];
$tax=$_POST['tax'];
$name=$_POST['name'];
$sponsor=$_POST['sponsor'];
$description=$_POST['description'];
$binary_bonus=$_POST['binary_bonus'];
$caping=$_POST['caping'];
$pv=$_POST['pb'];
$req_pb=$_POST['req_pb'];
$return=$_POST['return'];
$enrollment_fee=$_POST['enrollment_fee'];

$insert = array(
                        'name'=>$name,
                        // 'returns'=>$return,
                        'capping'=>$caping,
                        'pb'=>$pv,
                        'req_pb'=>$req_pb,
                        'amount'=>$amount,
                        'enrollment_fee'=>$enrollment_fee,
                        'tax'=>$tax,
                        'sponsor_commission'=>$sponsor,
                        'description'=>$description,
                        'binary_bonus'=>$binary_bonus,

                );

                

if($mxDb->insert_record( 'status_maintenance', $insert ))
{
header("location:manage-package.php?msg=Package Information Added Successfully !");
}}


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
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                            Package Manage<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        
                       
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post">
                             <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Package Name</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="name" class="form-control" placeholder="Enter Package Name" required value="<?php echo $row['name'];?>" >
                                       
                                    </div>
                                </div>
                                 <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Sponsor Bonus(%)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="sponsor" class="form-control" placeholder="Enter Sponsor Commission (%)" required value="<?php echo $row['sponsor_commission'];?>" >
                                       
                                    </div>
                                </div>

                               

                               <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Returns</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="return" class="form-control" placeholder="Enter return" required value="<?php echo $row['returns'];?>" >
                                       
                                    </div>
                                </div>-->
                                 
                               
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Package Amount (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="amount" class="form-control" placeholder="Enter Package Amount" required value="<?php echo $row['amount'];?>" >
                                    </div>
                                </div>
                                
                               <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Enrollment Amount (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="enrollment_fee" class="form-control" placeholder="Enter Enrollment Amount" required value="<?php echo $row['enrollment_fee'];?>" >
                                       
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Package Tax (%)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="tax" class="form-control" placeholder="Enter Package Tax" required value="<?php echo $row['tax'];?>" >
                                       
                                    </div>
                                </div>
                                 <!--<div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Binary Bonus</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="binary_bonus" class="form-control" placeholder="Enter Matching Bonus" required value="<?php echo $row['binary_bonus'];?>" >
                                       
                                    </div>
                                </div>-->

                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">PV</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="pb" class="form-control" placeholder="Enter Matching Bonus" required value="<?php echo $row['pb'];?>" >
                                       
                                    </div>
                                </div>

   <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Autoship Required PV</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="req_pb" class="form-control" placeholder="Enter Matching Bonus" required value="<?php echo $row['req_pb'];?>" >
                                       
                                    </div>
                                </div>
                                 
                                  <!--                               <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Capping</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="caping" class="form-control" placeholder="Enter Binary Capping" required value="<?php echo $row['capping'];?>" >
                                       
                                    </div>
                                </div>
-->

                                                                 

                                                                
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Description</label>
                                    <div class="col-lg-10">
                                        <textarea name="description" id="editor2" class="form-control"><?php echo $row['description'];?></textarea>
                                       
                                    </div>
                                </div>
                              <input type="hidden" name="id" value="<?php echo $_GET['id'];?>"> 
                                       
                                <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                        <input type="submit" class="btn btn-primary" name="submits" value="Submit">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
           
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