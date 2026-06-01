<?php
include("../lib/config.php");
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

date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");



if(isset($_POST['submits1'])){
    $videolink            =   $_POST['videolink'];
       
 if($_FILES['image']['name']!="")
{
     $image_name = $_FILES['image']['name'] ;
$target_file = "../assets/img/about/videos/$image_name";
$m1=move_uploaded_file($_FILES['image']['tmp_name'], $target_file);

    if (!$m1)
    {
      header('location:about_videos.php?msg=Image1 Upload Failed');
    }

}
else
{
  $image_name=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['oldimg']);
}

    $addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "update about_videos set  videolink='$videolink',thumbnail='$image_name',  adddate='$date' where id=1");
    $last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
    
      header("location:about_videos.php?msg=Updated Successfully !");
}

if(isset($_POST['submits2'])){
    
       $videolink            =   $_POST['videolink'];
       
 if($_FILES['image']['name']!="")
{
     $image_name = $_FILES['image']['name'] ;
$target_file = "../assets/img/about/videos/$image_name";
$m1=move_uploaded_file($_FILES['image']['tmp_name'], $target_file);

    if (!$m1)
    {
      header('location:about_videos.php?msg=Image1 Upload Failed');
    }

}
else
{
  $image_name=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['oldimg']);
}

    $addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "update about_videos set  videolink='$videolink',thumbnail='$image_name',  adddate='$date' where id=2");
    $last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
    
      header("location:about_videos.php?msg=Updated Successfully !");
      
    
}
// if(isset($_POST['submits3'])){
//     $status3           =   $_POST['status3'];
//     $description3       =   mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['description3']);
   
//     $addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "update web_popup set  paratext='$description3',status='$status3',  adddate='$date' where pid=3");
//     $last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
    
//       header("location:web_popup.php?msg3=Updated Successfully !");
// }

         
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
<!-- <script type="text/javascript">
$(document).ready(function () {
    $('#checkBtn').click(function() {
      checked = $("input[type=checkbox]:checked").length;

      if(!checked) {
        alert("You must check at least one Product Type.");
        return false;
      }

    });
});

</script> -->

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
                    <?php
                     $addpopup1=  mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select *from about_videos where id=1"));
                    // for popup 1 content
                      ?>
                    <div class="col-lg-12">
                        <section class="panel">
                            <header class="panel-heading">
                               Manage Video 1<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                            </header>
                            
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Video link</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="videolink"  class="form-control" value="<?php echo $addpopup1['videolink'];?>" >
                                           
                                        </div>
                                    </div>
                                    
                                   <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Thumbnail Image</label>
                                        <div class="col-lg-10">
                                            <img src="../assets/img/about/videos/<?php echo $addpopup1['thumbnail'];?>" width="130">
                                            <input type="file" name="image" class="form-control" >
                                            <input type="hidden" name="oldimg" class="form-control" value="<?php echo $addpopup1['thumbnail'];?>"  >
                                           
                                        </div>
                                    </div>
                                    

                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" id="checkBtn" name="submits1" value="Submit">
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </section>
                    </div>
                    
                    <?php
                     $addpopup2=  mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from about_videos where id=2"));
                    // for video 2 content
                      ?>
                    
                     <div class="col-lg-12">
                        <section class="panel">
                            <header class="panel-heading">
                               Manage Video 2<span style="float:right;color:red;"><?php echo @$_GET['msg2'];?></span>
                            </header>
                            
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Video Url</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="videolink"  class="form-control" value="<?php echo $addpopup2['videolink'];?>" >

                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Thumbnail Image</label>
                                        <div class="col-lg-10">
                                            <img src="../assets/img/about/videos/<?php echo $addpopup2['thumbnail'];?>" width="130">
                                            <input type="file" name="image" class="form-control" >
                                            <input type="hidden" name="oldimg" class="form-control" value="<?php echo $addpopup2['thumbnail'];?>"  >
                                           
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" id="checkBtn" name="submits2" value="Submit">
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
                         
                         
                          CKEDITOR.replace( 'editor3',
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
                         
                         
                          CKEDITOR.replace( 'editor4',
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