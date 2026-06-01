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
        <div class="body-content" >

            <!-- header section start-->
                    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3>
                    Dashboard
                </h3>
                 <?php include("top-menu1.php");?>
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">
 <div class="row">

 <div class="col-sm-6 text-left">

                     <center>  <h4 style="color: green;"><?php echo @$_GET['msg'];?></h4></center>

                    </div>
                    <div class="col-sm-6 text-right">

                         <a href="eshop-add-product.php" class="btn btn-success">Add Product</a>

                    </div>

                </div><br />
                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                Product Management
                                    <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                              <!--  <th style="text-align:center;">
                                    S.No
                                </th>-->
                               
                                <th style="text-align:center;">
                                    Product Code
                                </th>
                             
                                <th style="text-align:center;">
                                    Product Name
                                </th>
                                 <th style="text-align:center;">
                                    Product Image
                                </th>
                             <th style="text-align:center;">
                                    Product PV
                                </th>

                                <th style="text-align:center;">
                                    Product Tax(USD)
                                </th>
                                

                                <th style="text-align:center;">
                                    Product MRP(USD)
                                </th>
                                <th style="text-align:center;">
                                    Product DP(USD)
                                </th>
                                 <th style="text-align:center;">
                                   Size
                                </th>
                             <!--    <th style="text-align:center;">
                                  Shipping Charge (USD)
                                </th>-->
                                 <!-- <th style="text-align:center;">
                                    Discount
                                </th>-->
                                
                                  <!--<th style="text-align:center;">
                                   Product Type
                                </th>-->

                               <!-- <th style="text-align:center;">
                                    Product SRP
                                </th>-->

                           <!--  <th style="text-align:center;">
                                Product RSV
                            </th>
-->
                                 <th style="text-align:center;">
                                    Product Quantity
                                </th>
                         
        
                                <th style="text-align:center;">
                                    Edit
                                </th>
                                
                                 <th style="text-align:center;">
                                    Status
                                </th>
                                <!-- <th style="text-align:center;">
                                    Delete
                                </th> -->
                                
                               
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products");
                                  while($data1=mysqli_fetch_array($data))
                                    { ?>
                            <tr style="text-align:center;">
                                <!--<td>
                                    <?php echo $i;?>
                                </td>-->
                                 <td>
                                    <?php echo $data1['product_code'];?>
                                </td>
                              
                                <td>
                                    <?php echo $data1['product_name'];?>
                                </td>
                                 <td>
                                    <img src="product_images/<?php echo $data1['actual_image'];?>" height="80" style="border:2px solid #000;">
                                </td>
                                <td>
                                    <?php echo $data1['bv'];?>
                                </td>
                            <td>
                                    <?php echo $data1['product_gst'];?>
                                </td> 
                             
                                <td>
                                    <?php echo $data1['price'];?>
                                </td>
                                 <td>
                                    <?php echo $data1['dp'];?>
                                </td>
                                 <td>
                                    <?php 
                                    $explode=explode(',',$data1['size_ids']);
                                    //print_r($explode); die;
                                    foreach($explode as $arr){
                                           $size=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size where id='$arr'"));
                                           echo $size['size'].' ';
                                    }
                                  ?>
                                </td>
                                 <!-- <td>
                                    <?php echo $data1['shipping_charge'];?>
                                </td>-->
                                <!-- <td>
                                    <?php echo $data1['discount'];?>
                                </td>-->
                                
                                <!-- <td>
                                    <?php 
                                        if($data1['product_type']=='0'){
                                            echo "Repurchase category";
                                        }elseif($data1['product_type']=='1'){
                                            echo "First buy category";
                                        }elseif($data1['product_type']=='2'){
                                            echo "Both category";
                                        }else{
                                            
                                        }
                                    ?>
                                </td> -->

                               <!--<td>
                                    <?php echo $data1['bv'];?>
                                </td>--> 

                               <!-- <td>
                                 <?php echo $data1['rp'];?>
                                </td>-->

                              <td>
                                    <?php 
                                    
                                    if($data1['size_ids'] == 29){
                                        echo "Bundle";
                                    }else{
                                        echo $data1['qty'];
                                    }
                                    
                                    
                                    ?>
                                </td> 
                            
                                 <td>
                                 <a href="eshop-edit-product.php?id=<?php echo $data1['product_id'];?>">Edit</a>
                                </td>
                                
                                 <td>
                                       <select onchange="window.location.href = this.value" name="updateship">
                                          
                                            <option value="update-product-status.php?id=<?php echo $data1['product_id'];?>&status=0" <?php if($data1['status']==0){ echo "selected";}?>> Active </option>
                                            
                                            <option value="update-product-status.php?id=<?php echo $data1['product_id'];?>&status=1" <?php if($data1['status']==1){ echo "selected";}?>> De-Active</option>
                                           
                                        </select>
                                </td>
                                
                               <!-- <td>
                                 <a href="eshop-delete-product.php?id=<?php echo $data1['product_id'];?>" onclick="return confirm('Are you sure you want to delete?');">Delete</a>
                                </td>-->
                               
                               
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
                            </table>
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
<!--<script src="js/dataTables.responsive.min.js"></script>-->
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