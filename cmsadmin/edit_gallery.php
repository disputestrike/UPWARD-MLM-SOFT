<?php
include("../lib/config.php");

// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

$id=$_GET['id'];

if(isset($_POST['submits'])){
  $cin=count($_FILES['image']['name']); 
  // print_r($_FILES['image']); die;
    if($cin>=6)
    {
      header('location:edit_gallery.php?msg=Only 1 Images Are Allowed');exit;
    }


    $imgtitle=$_POST['imgtitle'];
    $status=$_POST['status'];
    $description= mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['description']);

 
    if($_FILES['image1']['name']!="")
    {
        $name12=$_FILES['image1']['name'];
        $ext = end(explode(".",$name12));
        $image_name = $_FILES['image1']['name'] ;
        
        $current_file_path = realpath(__FILE__);
        
        $target_dir = "../assets/img/gallery/";
        $target_file = $target_dir . basename($image_name);

        $move_data = move_uploaded_file($_FILES['image1']['tmp_name'], $target_file);
        // print_r($move_data);die;
        
    //   $imgupload= move_uploaded_file($_FILES['image1']['tmp_name'],"../assets/img/gallery" .$image_name);
           
    }
    
    
    
    else
    {
      $image_name=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['oldimg']);
    }

        $editProduct = mysqli_query($GLOBALS["___mysqli_ston"], "update gallery_cont set imglink='$image_name', imgtitle='$imgtitle', status='$status',  adddate='$date' where id='$id' " );
        $last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
     
    header("location:manage_gallery.php?msg= Updated Successfully !"); 
    }

?><!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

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
                           Edit Gallery<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        <?php 
                        $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from gallery_cont where id='$id'"));
                        
                        ?>
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                 <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label"> Image Title</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="imgtitle" class="form-control" placeholder="Enter Image Title"  value="<?php echo $data1['imgtitle'];?>" >
                                        </div>
                                    </div>
                                  
                                 <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label"> Image</label>
                                        <div class="col-lg-10">
                                            <img src="../assets/img/gallery/<?php echo $data1['imglink'];?>"  width="130">
                                            <input type="hidden" name="oldimg" value="<?php echo $data1['imglink'];?>"  > 
                                            <input type="file" name="image1" class="form-control"   >
                                           
                                        </div>
                                    </div>
                                    
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Status</label>
                                        <div class="col-lg-10">
                                            <select name="status" class="form-control">
                                                
                                                <option value="1" <?php if($data1['status']==1){ echo 'selected'; } ?> >Show</option>
                                                <option value="0" <?php if($data1['status']==0){ echo 'selected'; } ?>>Hide</option>
                                            </select>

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