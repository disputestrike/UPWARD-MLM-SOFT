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
$puc=$_GET['puc'];
  
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits']))
{

$current_product=$_POST['current_product'];
$new_quantity=$_POST['new_quantity'];

if($new_quantity<1) {
 header("location:edit_puc_product_quantity_deduct.php?id=".$id."&puc=".$puc."&msg=Please Enter Product Quantity!");
 exit;
}

$cp=$current_product-$new_quantity;

$product=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `poc_product` where id='".$id."' AND puc='".$puc."'")); 
if($product['qty']<$new_quantity) {
 header("location:all_product_list.php?puc=$puc&msg=You Can Not Deduct Quantity!");
 exit;
}


 $q2=mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE poc_product SET qty='".$cp."' WHERE id='".$id."' AND puc='".$puc."'");

  if($q2)
  {

    header("location:all_product_list.php?puc=$puc&msg=Product Quantity Updated Successfully !");
  }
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
                <div class="col-lg-12 center-block" >
        <?php 
        $ids=$_GET['puc'];
         $results1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM poc_registration WHERE (user_id='$ids' || username='$ids')"));

                  ?>  
                </div>
                <div class="container-fluid">
                    <div class="row"><div class="col-sm-6 col-md-4"></div>
                    <div class="col-sm-6 col-md-4 " style="background-color: rgb(122, 145, 150);padding:10px;color:white;text-align: justify;;">
      Userid: <?php echo$results1['user_id']; ?><br>
      Full Name: <?php echo $results1['first_name']."".$results1['last_name']; ?><br>
      Address: <?php echo$results1['address']; ?>, <br>Lendmark: <?php echo$results1['lendmark']; ?>
     City: <?php echo$results1['lendmark']; ?>,<br>state: <?php echo$results1['state']; ?>
        Country: <?php echo$results1['country']; ?>
          
    </div>
    <div class="col-sm-6 col-md-4"></div>
    </div>
  </div><br><br>
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                           Edit Product Quantity<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        
                        <?php

                          // $check=;
                          // echo $check;die;
                         $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_product where id='".$id."' and puc='".$puc."'"));
                            $data2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `products` where product_id='".$data1['product_id']."'"));
                        ?>
                       
                        <div class="panel-body">

                            <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">



                                 <div class="form-group text-center">
                                    <h4 >Current Product Quantity = <?php echo $data1['qty'];?></h4>
                                       <input type="hidden" name="current_product" value="<?php echo $data1['qty'];?>">
                                       <input type="hidden" name="puc_id" value="<?php echo $data1['puc'];?>">
                                       
                                       <input type="hidden" name="product_type" value="<?php echo $data1['type'];?>">
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-3 col-sm-3 control-label">Enter Quantity To Deduct</label>
                                    <div class="col-lg-9">
                                        <input type="number" name="new_quantity" class="form-control" placeholder="Enter New Product Quantity" required value="">
                                       
                                    </div>
                                </div>
                               
                               
                                       
                                <div class="form-group">
                                    <div class="col-lg-offset-3 col-lg-9">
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
                              <script type="text/javascript">
                // delete record
                delete_item2 = function(id,pid,im){
                  
                   if(confirm("Do you want to delete this record?")){
                      var url = 'delete-more-images.php?dpid='+id+'&mpid='+pid+'&dfid='+im;
                        window.location.href=url;
                    }
                }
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