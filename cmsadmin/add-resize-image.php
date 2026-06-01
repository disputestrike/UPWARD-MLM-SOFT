<?php
include("../lib/config.php");
// *** Include the class
include("resize-class.php");

// manage secure login of user account
if(!isset($_SESSION['token_id'])){
    header("Location:login.php");
    
}else if(isset($_SESSION['token_id'])){
    if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
        header("Location:login.php");
    }else{
        $condition = " where user_id ='".$_SESSION['user_id']."'";
        $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
    }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");
function get_small_image($height, $width, $file){
    $resizeObj = new resize($file);
    // *** 2) Resize image (options: exact, portrait, landscape, auto, crop)
    $resizeObj -> resizeImage($height, $width, 'crop');
    // *** 3) Save image
    $resizeObj -> saveImage('test_images/'.time().'_'.$file, 1000);
}
if(isset($_POST['submits'])){
    //echo "<pre>"; print_r($_FILES); die;
    if($_FILES['image']['name']!=""){
        $n1 = $_FILES['image']['name'];
        $name1 = time().'_'.$n1;
        get_small_image(95, 95, $n1);
        
        $loc1='test_images/'.$name1;
        $tmp1=$_FILES['image']['tmp_name'];
        //$m1=move_uploaded_file($tmp1,$loc1);
        if(!$m1){
            header('location:eshop-add-product.php?msg=Image1 Upload Failed');
        }

    }else{
        $name1='N/A';
    }
die;

    if($_FILES['image2']['name']!=""){
        $n2=$_FILES['image2']['name'][1];
        $ext2=end(explode('.', $n2));
        $name2=uniqid().'.'.$ext2;
        $loc2='product_images/'.$name2;
        $tmp2=$_FILES['image2']['tmp_name'];
        $m2=move_uploaded_file($tmp2,$loc2);
        if (!$m2){
          header('location:eshop-add-product.php?msg=Image2 Upload Failed');
        }
    }else{
        $name2='N/A';
    }

if($_FILES['image3']['name']!=""){
    $n3=$_FILES['image3']['name'];
    $ext3=end(explode('.', $n3));
    $name3=uniqid().'.'.$ext3;
    $loc3='product_images/'.$name3;
    $tmp3=$_FILES['image3']['tmp_name'];
    $m3=move_uploaded_file($tmp3,$loc3);
    if (!$m3){
      header('location:eshop-add-product.php?msg=Image3 Upload Failed');
    }
}else{
  $name3='N/A';
}


if($_FILES['image4']['name']!=""){
    $n4=$_FILES['image4']['name'];
    $ext4=end(explode('.', $n4));
    $name4=uniqid().'.'.$ext4;
    $loc4='product_images/'.$name4;
    $tmp4=$_FILES['image4']['tmp_name'];
    $m4=move_uploaded_file($tmp4,$loc4);
    if (!$m4){
      header('location:eshop-add-product.php?msg=Image4 Upload Failed');
    }

}else{
  $name4='N/A';
}

    $chechboxvalues = $_POST['producttype'];
    $producttype = implode(",",$chechboxvalues);
    $addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_products` (`product_id`, `product_type`, `product_brand`, `product_name`, `qty`, `price`,`weight`,`product_gst`, `discount`, `points`, `bv`, `gp`, `actual_image`, `image`, `m_image`, `l_image`, `description`, `date`, `add_date_time`, `last_modify`, `status`, `category`, `mode`, `sub_category`,  `wholesale_price`, `sub_sub_category`, `shipping_charge`, `tax`, `product_code`) VALUES (NULL, '$producttype', '$product_brand', '$product5', '$product6', '$product7','$weight','$product_gst', '$product8', '$points', '$bv', '$gp', '$name1', '$name2', '$name3','$name4', '$product20', '".date('Y-m-d')."', CURRENT_TIMESTAMP, '".date('Y-m-d')."', '0', '$product1', '$product11', '$sub_category', '$wholesale_price', '$product3', '$product12', '$product13', '$product4')");
  	$last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
    header("location:eshop-manage-product.php?msg=Product Added Successfully !");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

<script type="text/javascript" src="ckeditor/ckeditor.js"></script>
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
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/2.1.0/jquery.min.js"></script>
    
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
                    <div class="col-sm-6 text-right">
                        <a href="javascript: window.history.go(-1)" class="btn btn-success">Back</a>
                    </div>
                </div><br />
                <div class="row">
                    <div class="col-lg-12">
                        <section class="panel">
                            <header class="panel-heading">
                               Add Product<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                            </header>
                            
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Main Image</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 1</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image2" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 2</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image3" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 3</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image4" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" id="checkBtn" name="submits" value="Submit">
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <!--body wrapper end-->
            <!--footer section start-->
            <?php include("footer.php");?>
            <!--footer section end-->
        </div>
        <!-- body content end-->
    </section>

<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>
<script src="//code.jquery.com/jquery-1.11.3.min.js"></script> 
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

<script type="text/javascript">

function subCategory(cat_id){
  var cat_id = cat_id;
  $.ajax({
    type: "GET",
    url: "eshop-get-subcategory.php",
    data: "cat_id="+cat_id, 
    cache: false,
    success: function(data){
        //alert(data);
      $("#sub_category").html(data);
    }
  });
}

</script>

</body>
</html>