<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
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

if(isset($_POST['submits'])){
   
    //$parent_cat = $_POST['parent_cat'];

    $parent_cat = 0;

    $name=$_POST['name'];
    $link=$_POST['link'];
    //var_dump($_FILES);exit;
    $image = '';
    if(isset($_FILES['file_name']['name']) && $_FILES['file_name']['name'] != ''){
        $image=time()."main_".$_FILES['file_name']['name'];
        $uploads_dir = 'cat_images';
        $tmp_name =$_FILES["file_name"]["tmp_name"];
        move_uploaded_file($tmp_name, $uploads_dir."/".$image); 
    }
    
    
    $str='insert into eshop_categories set name="'.$name.'",link="'.$link.'", date="'.date('Y-m-d').'", status="0",image= "'.$image.'"';
    //echo $str; die;
    $res=mysqli_query($GLOBALS["___mysqli_ston"], $str)or die("error");
    /*if($parent_cat > 0){
        $sub_cat_id = mysqli_insert_id();
        $str="insert into parent_sub_cat set parent_id='".$parent_cat."', sub_id='".$sub_cat_id."'";
        $res=mysqli_query($GLOBALS["___mysqli_ston"], $str)or die("error");
    }*/
    if($res){
        header("location:eshop-manage-category.php?msg=New Category Added Successfully !");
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
                <h3 class="m-b-less"> Dashboard</h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php"); ?>
           
            <!-- page head end-->

            <!--body wrapper start-->
                <div class="wrapper">
                    <div class="row">
                        <div class="col-lg-12">
                            <section class="panel">
                                <header class="panel-heading">
                                    Categories Manage<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                                </header>
        
                                <div class="panel-body">
                                    <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                       <!--  <div class="form-group">
                                            <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Parent Category</label>
                                            <div class="col-lg-10">
                                                <select name="parent_cat" class="form-control" id="category" onChange="subCategory(this.value)" >
                                                    <option value="0">--Select Parent Category--</option>    
                                                <?php $action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat=0 AND status=0");
                                                while($data=mysqli_fetch_array($action)) {
                                                ?>
                                                    <option value="<?php echo $data['category_id'];?>"><?php echo $data['name'];?></option>
                                                <?php } ?>
                                                </select>
                                            </div>
                                        </div> -->
                                        <div class="form-group">
                                            <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Category Name</label>
                                            <div class="col-lg-10">
                                                <input type="text" name="name" class="form-control" placeholder="Enter Category Name" required value="" >
                                       
                                            </div>
                                        </div>
                                
                                        <div class="form-group">
                                            <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Category Link (If Any)</label>
                                            <div class="col-lg-10">
                                                <input type="text" name="link" class="form-control" placeholder="Enter Page Link" required value="" >
                                       
                                            </div>
                                        </div>
                                       <div class="form-group">
                                            <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">upload image</label>
                                            <div class="col-lg-10">
                                                <input type="file"  name="file_name" class="form-control" placeholder="Enter Page Link" value="" >
                                       
                                            </div>
                                        </div>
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
                     
                     /*function subCategory(id){
                        if(id == 0){
                           // $('#img_tag').removeAttr('required');
                            $('#img_tag').attr("required", false);
                        }else{
                             $('#img_tag').attr("required", true);
                        }
                     }*/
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