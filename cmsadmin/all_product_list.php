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
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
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
<?php if ($_GET['msg']!='') {?>
                       <h4 style="text-align: center; color: green;"><?php echo @$_GET['msg'];?></h4>
                       <?php } ?>
                       <?php if ($_GET['msg1']!='') {?>
                       <h4 style="text-align: center; color: red;"><?php echo @$_GET['msg1'];?></h4>
                       <?php } ?>

                    </div>  <div class="col-lg-12 center-block" >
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
     <div class="col-sm-4 text-right">

                         <!--<a href="add_puc_product.php?puc=<?php echo $_GET['puc']; ?>" class="btn btn-success">Add Product</a>-->

                    </div>
    </div>
  </div><br><br>
                    <div class="col-sm-6 text-right">

                         <a href="add_puc_product.php?puc=<?php echo $_GET['puc']; ?>" class="btn btn-success">Add Product</a>

                    </div>

                </div><br />
                <div class="row">
                   
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                             Stockist   Product
                                    <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                           
                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                   Product Name
                                </th>
                               
                                <th style="text-align:center;">
                                   Product MRP
                                </th>
                                <th style="text-align:center;">
                                   Product DP
                                </th>
                                <th style="text-align:center;">
                                   Product PV
                                </th>

                                <!--<th style="text-align:center;">
                                   Product Quantity
                                </th>-->
                                 <th style="text-align:center;">
                                  Total Available Quantity
                                </th>
                                  <th style="text-align:center;">
                                 Total Delivered Quantity
                                </th>
                                  <th style="text-align:center;">
                                 Total Pending Quantity
                                </th>
                                
                               <!-- <th style="text-align:center;">
                                   Product Type
                                </th>-->
                                <th style="text-align:center;">
                                    Add Quantity
                                </th>
                                <th style="text-align:center;">
                                    Deduct Quantity
                                </th>
                               <!--  
                                <th style="text-align:center;">
                                    Edit
                                </th> -->
                                <!--  <th style="text-align:center;">
                                    Delete
                                </th> -->
                                
                               
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  $puc=$_GET['puc'];
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_product where puc='".$puc."'");
                                  while($data1=mysqli_fetch_array($data))
                                    {
                                    
                                                                      //    $tds=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from request_purchase_detail where p_id='".$data1['product_id']."' and pay_status='1' and user_id='".$puc."'  $query123"));
                                      $tds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(request_purchase_detail.quantity) as sas FROM request_amount_detail INNER JOIN request_purchase_detail ON request_amount_detail.invoice_no = request_purchase_detail.invoice_no where request_purchase_detail.p_id='".$data1['product_id']."' and request_amount_detail.user_id='$puc' and request_amount_detail.status='1' $query123"));
                                     // $tds1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(eshop_purchase_detail.quantity) as sas FROM amount_detail INNER JOIN eshop_purchase_detail ON amount_detail.invoice_no = eshop_purchase_detail.invoice_no where eshop_purchase_detail.p_id='".$data1['product_id']."' and amount_detail.puc='$puc' and amount_detail.delst='2' $query123"));
                                    
                                      $tds1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(eshop_purchase_detail.quantity) as sas FROM amount_detail INNER JOIN eshop_purchase_detail ON amount_detail.invoice_no = eshop_purchase_detail.invoice_no where eshop_purchase_detail.p_id='".$data1['product_id']."' and amount_detail.puc='$puc' and eshop_purchase_detail.status='1' $query123"));
                                   
                                     // $order=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(eshop_purchase_detail.quantity) as tot_ord FROM amount_detail INNER JOIN eshop_purchase_detail ON amount_detail.invoice_no = eshop_purchase_detail.invoice_no where eshop_purchase_detail.p_id='".$data1['product_id']."' and amount_detail.puc='$puc' and eshop_purchase_detail.status='0' $query123"));
                                  
                                   $order=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(eshop_purchase_detail.quantity) as tot_ord FROM amount_detail INNER JOIN eshop_purchase_detail ON amount_detail.invoice_no = eshop_purchase_detail.invoice_no where eshop_purchase_detail.p_id='".$data1['product_id']."' and amount_detail.puc='$puc' and eshop_purchase_detail.status='0' and amount_detail.delst='0' $query123"));
                                    ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                   <?php $data2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_products` where product_id='".$data1['product_id']."'"));?>
                                    <?php echo $data2['product_name'];?>
                                </td>
                                
                                <td>
                                    <?php echo $data2['price'];?>
                                </td>
                                <td>
                                    <?php echo $data2['dp'];?>
                                </td>
                                 <td>
                                    <?php echo $data2['bv'];?>
                                </td>
                                <td>
                                    <?php echo $data1['qty'];?>
                                </td>
                                <!-- <td>
                                    <?php echo $tds['sas'];?>
                                </td>-->
                                 <td>
                                    <?php echo $tds1['sas'];?>
                                </td>
                                
                                 <td>
                                    <?php echo $order['tot_ord'];?>
                                </td>
                                
                               <!-- <td>
                                    <?php echo $data2['product_type'];?>
                                </td>-->
                                 
                                
                                <td>
                                 <a href="edit_puc_product_quantity.php?id=<?php echo $data1['id'];?>&puc=<?php echo $puc;?>">Add</a>
                                </td>
                                
                                <td>
                                 <a href="edit_puc_product_quantity_deduct.php?id=<?php echo $data1['id'];?>&puc=<?php echo $puc;?>">Deduct</a>
                                </td>
                                  
                                <!--  <td>
                                 <a href="edit_puc_product.php?id=<?php echo $data1['id'];?>&puc=<?php echo $puc;?>">Edit</a>
                                </td>
                                <td> -->
                                <!--  <a href="delete_poc_product.php?id=<?php echo $data1['id'];?>&puc=<?php echo $puc;?>" onclick="return confirm('Are you sure you want to delete?');">Delete</a>
                                </td> -->
                               
                               
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
                            </table>
                            </div>
                        </section>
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