<?php
include("../lib/config.php");
//include("barcode.php");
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

$checkid=$_GET['id'];


$invoice_no=$_GET['invoice_no'];
// echo "select * from amount_detail where invoice_no='$invoice_no' ";
// exit();
$lfj=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from amount_detail where invoice_no='$invoice_no' "));

 $detailuser=$lfj['user_id'];
// echo "select * from user_registration where user_id='$detailuser'";
// exit();
$ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));
// $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='$detailuser'"));
$userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no'"));


?>

<!DOCTYPE html>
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
     <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>
    <script language="javascript" type="text/javascript">
        function printDiv(divID) {
            var divElements = document.getElementById(divID).innerHTML;
            var oldPage = document.body.innerHTML;
            document.body.innerHTML = 
              "<html><head><title></title></head><body>" + 
              divElements + "</body>";
              window.print();
              document.body.innerHTML = oldPage;
              location.reload();
        }
    </script>
<style type="text/css">
    .zack {
    background: #656565;
    color: #fff;
    font-size: 30px;
    font-family: 'Abel', sans-serif;
    padding: 20px;
}
</style>
    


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
   <div class="panel invoice" style="border: 1px solid gray;">
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <div class="invoice-logo">
                                            <img src="../assets/img/logo/logo-3.png" alt="" width="120" />
                                        </div>
                                    </div>
                                    <div class="col-xs-4"><h3>RECEIPT</h3></div>
                                    <div class="col-xs-4">
                                        <div class="total-purchase"><strong>Total Purchase</strong></div>
                                        <div class="amount">BWP : $<?php echo number_format($lfj['net_amount'],2);?>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                               
                                <br/>
                                <div class="row">
                                    <div class="col-xs-4">
                                        <address>
                                            <strong>OFFICE ADDRESS</strong>
                                            <br>Rising Heights International Ltd.
                                            <br>
                                            Demo,  Demo
                                           
                                            <br/>
                                            P: +267 74887622
                                        </address>
                                    </div>
                                    <div class="col-xs-4">
                                        <strong>
                                            TO
                                        </strong>
                                        <br/><?php echo $f['first_name']." ".$f['last_name'];?>
                                        <br/><?php echo $f['address'];?>
                                        <br/><?php echo $f['city'];?>, <?php echo $f['state'];?>, <?php echo $f['country'];?>
                                        <br/>Tel: <?php echo $f['telephone'];?>
                                    </div>
                                    <div class="col-xs-4 inv-info">

        <?php 
        $ids=$lfj['puc'];
         $results1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM poc_registration WHERE (user_id='$ids' || username='$ids')"));

                  ?>  
             
              
                    <div class="row">
                    <div class="col-sm-12 col-md-12 " style="background-color: rgb(122, 145, 150);padding:10px;color:white;text-align: justify;;">
      STOCKIST ID: <?php echo$results1['user_id']; ?><br>
      STOCKIST  Name: <?php echo $results1['first_name']."".$results1['last_name']; ?><br>
      Address: <?php echo$results1['address']; ?>, <br>Lendmark: <?php echo$results1['lendmark']; ?>
     City: <?php echo$results1['lendmark']; ?>,<br>state: <?php echo$results1['state']; ?>
        Country: <?php echo$results1['country']; ?>
          
    
     
    </div>
  </div><br><br>
                                        <strong>RECEIPT INFO</strong>
                                        <br/> <strong> Receipt Number :</strong>  <?php echo $lfj['invoice_no'];?>
                                        <br/><strong> Receipt Date :</strong> <?php echo $lfj['purchase_date'];?>
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                        <br/> <strong> Receipt Status :</strong>  Paid
                                    </div>
                                </div>
                                <br/>
                                <br/>
                                <br/>
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>ITEM</th>
                <!--   <th class="hidden-xs">DESCRIPTION</th> -->
                <th class="">UNIT COST</th>
                <th class="">QUANTITY</th>
                <th class="">TOTAL PVs</th>
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php

            $package123=mysqli_query($GLOBALS["___mysqli_ston"], "select * from purchase_detail where invoice_no='$invoice_no'");
            $i=1;
            $totalPv = 0;
            while($packagepurchase=mysqli_fetch_array($package123)){
            ?>
            <tr>
                <td><?php echo $i;?></td>
                <td><?php echo  $packagepurchase['product_name'];?></td>
                <!--  <td class="hidden-xs"><?php echo $packagepurchase['remark'];?></td> -->
                <td class="">$ <?php echo number_format($packagepurchase['price'],2);?></td>
                <td class=""><?php echo $packagepurchase['quantity'];?></td>
                <td class=""><?php echo $packagepurchase['pv'];?></td>
                <td>$<?php echo number_format($packagepurchase['net_price'],2);?></td>
                <?php  $toatl_dp=$packagepurchase['quantity']*$packagepurchase['price'];
                $toatl_dp1=$toatl_dp1+$toatl_dp;


                $totalPv = $totalPv + $packagepurchase['pv'];
                ?>

            </tr>
            <?php $i++; }?>
        </tbody>
    </table>
    <br/>
    <br/>

                                <div class="row">
                                    <div class="col-xs-8">
                                        <h5>PAYMENT METHOD</h5>
                                        <ul class="list-unstyled">
                                            <li>
                                                <?php echo $lfj['payment_mode'];?>
                                            </li>
                                             <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>
                                         </ul>
                                    </div>
                                    <div class="col-xs-4">
                                       <!--  <table class="table table-hover">
                                            <tbody>
                                            <tr>
                                                <td>Subtotal</td>
                                                <td><?php echo number_format($lfj['net_amount'],2);?> BWP</td>
                                            </tr>
                                            <tr>
                                                <td>Tax</td>
                                                <td>0.00</td>
                                            </tr>

                                            <tr>
                                                <td>Discount</td>
                                                <td>0.00</td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <strong>GRAND TOTAL</strong>
                                                </td>
                                                <td><strong><?php echo number_format($lfj['total_amount'],2);?> BWP</strong></td>
                                            </tr>
                                            </tbody>
                                        </table> -->



                                         <table class="table table-hover">
                                    <tbody>
                                    <tr>
                                        <td><strong>Total PV</strong></td>
                                        <td><strong><?php echo $totalPv;?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Gross Amount</strong></td>
                                        <td><strong>$<?php echo number_format($toatl_dp1,2);?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>VAT (15%)</strong></td>
                                        <td><strong>$<?php echo number_format($lfj['vat'],2);?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>
                                    <!-- <tr>
                                        <td><strong>Discount(<?php echo $lfj['discount']; ?>%)</strong></td>
                                         <td><?php
                                      $lfj['discount']=$lfj['discount']+100;
                                          $total_dis=$toatl_dp1/$lfj['discount']*100;
                                       $tld= $toatl_dp1-$total_dis;
                                       echo number_format($tld,2);
                                         ?></td>
                                    </tr> -->
                             
           
                                    
                                    <tr>
                                        <td>
                                            <strong>Amount Due</strong>
                                        </td>
                                        <td><strong>$<?php echo number_format($lfj['total_amount'],2);?><?php  //echo $currency.number_format($data1['total_amount'],2);?></strong></td>
                                    </tr>
                                    </tbody>
                                                    </table>
                                    </div>
                                </div>

                                <br/>
                                <br/>
                                <br/>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="pull-left">
                                            <a class="btn btn-danger" onclick="javascript:window.print();"><i class="fa fa-print"></i> Print</a>
                                            <!--<a href="#" class="btn btn-success">Generate PDF</a>-->
                                        </div>
                                        <div class="pull-right">
                                            <!-- <a href="#" class="btn btn-success">Submit Payment</a>-->
                                        </div>
                                    </div>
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