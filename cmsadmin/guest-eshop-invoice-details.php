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

// store random no for security

$_SESSION['rand'] = mt_rand(1111111,9999999); 



$checkid=$_GET['id'];

$invoice_no=$_GET['invoice_no'];


$deliver_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no'"));

$lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_amount_detail where invoice_no='$invoice_no'"));

$ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));

$userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from guest_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));

$order=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT order_id FROM phonepe WHERE invoice_no='$invoice_no'"));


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

    

    <style type="text/css">

		.invoice{

			background:#fff !important;

		}

		.panel-body{

			background:#fff !important;

		}

		.printheader{

			background:#31333d !important;

			color:#fff;

			padding:20px;

		}

		.printheader h4{

			color:#fff !important;

		}

		.printheader h1{

			color:#fff;

		}

		.printheader p{

			color:#fff !important;

		}

		.printheader b{

			color:#fff !important;

		}

		.browntext{

			color:#f2b636 !important;

		}

		.pd20{

			padding:20px;

		}

		.unline{

			border-bottom:1px solid #f2b636;

		}

		.panel-body{

			padding:20px 0;

		}

		.table th{

			background:#f2b636 !important;

			border:none !important;

		}

		.table tr:nth-child(odd){

			background:#dedde0 !important;

			border:none !important;

		}

		.table tr:nth-child(even){

			background:#d1d0d5 !important;

			border:none !important;

		}

		@media print {

		   body {

			  -webkit-print-color-adjust: exact;

			  background:#fff !important;

		   }

		   .bgwhite{

			   background:#fff !important;

		   }

		   .table tr:nth-child(odd){

				background:#dedde0 !important;

				border:none !important;

			}

			.table tr:nth-child(even){

				background:#d1d0d5 !important;

				border:none !important;

			}

			.browntext{

				color:#f2b636 !important;

			}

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

            <h3 class="m-b-less">Dashboard </h3>

            <!--<span class="sub-title">Welcome to Static Table</span>-->

            <?php include("top-menu1.php");?>

            <!-- page head end-->



            <!--body wrapper start-->

            <div class="wrapper">

                      <div class="panel invoice">

                          

                          

                          

                          <div class="invoice">

							<div class="panel-body" id="printablediv">

								<h4 class="text-center">TAX INVOICE</h4>

								<h2 class="text-center">JD DREAMS NETWORK PVT LTD.</h2>

								<div class="printheader">

									<div class="row">

										<div class="col-xs-4">

											<p><img src="../dashboard/images/logo3.png" alt="" width="200"></p>

											<h4>TOTAL PURCHASE</h4>

											<h1 class="browntext">Rs.<?php echo number_format($lfj['net_amount'],2);?></h1>

										</div>

										<div class="col-xs-8 text-right">

											<p><b>Corporate Office :</b><br>

											C-1/106, Signature Markets<br>

											Rajnagar Extn. Ghaziabad<br>

											UP-201017<br>

											Phone No-8826091109<br>

											Email- info@jddreamsnetwork.com<br>

											GSTNO- 09AAECJ5931A1ZT</p>



										</div>

									</div>

								</div>

								<br>

                              

                              

                                

                                <div class="container">

                                    <div class="col-xs-4 col-xs-12">

                                          <address>

                                            <strong>Billed to :</strong>

                                        

                                     <br/><span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>

                                        <br/><span>Address: <?php echo $userdeailss['Line1'];?></span> 

                                      <!--  <span><?php echo $userdeailss['Line2'];?></span> -->

                                <br/><span>State/City :<?php echo $userdeailss['City'];?>, <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span><br>

                               <span>Pin: <?php echo $userdeailss['Pincode'];?> <br>

                                Landmark: <?php echo $userdeailss['Landmark'];?></span>



                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>

                                        </address>

                                    </div>

                                    <div class="col-xs-4 col-xs-12">

                                        <?php if($userdeailss['FirstNameB']!=''){ ?> 

                                        <strong>

                                            Shipped to :

                                        </strong>

                                        <br/><span><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></span>

                                        <br/><span><?php echo $userdeailss['Line1B'];?></span> ,

                                        <span><?php echo $userdeailss['Line2B'];?></span> ,

                               <span><?php echo $userdeailss['CityB'];?>, <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></span>

                                  <span>Pin: <?php echo $userdeailss['Pincode'];?> <br>

                                Landmark: <?php echo $userdeailss['Landmark'];?></span>

                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>

                               <?php }else{ ?>

                                        <strong>

                                            Shipped to :

                                        </strong>

                                   <br/><span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>

                                        <br/><span><?php echo $userdeailss['Line1'];?></span> 

                                      

                                <br/><span><?php echo $userdeailss['City'];?>, <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span><br>

                               <span>Pin: <?php echo $userdeailss['Pincode'];?> <br>

                                Landmark: <?php echo $userdeailss['Landmark'];?></span>

                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>

                                        <?php } ?>

                                    </div>

                                    <div class="col-xs-4 col-xs-12 inv-info">

                                        <strong>INVOICE INFO</strong>

                                        <br/> <span> Invoice Number</span>  <?php echo $lfj['invoice_no'];?>

                                        <br/><span> Invoice Date</span> <?php echo $lfj['purchase_date'];?>

                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->

                                         <br/> <span>User ID</span>  <?php echo $lfj['user_id'];?>

                                         <?php    $us=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM guest_registration WHERE user_id='".$lfj['user_id']."'"));



                                          ?>
                                          <br/> <span>Email ID :</span>  <?php echo $us['email'];?>


                                        <br><span>Bank Ref No :</span> <?php echo !empty($ref['imps'])?$ref['imps']:'N/A';?>



                                        <?php if($lfj['puc']!=''){ ?>

                                          <br><span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?>

                                          <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));



                                          ?>

                                         <br><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?>



                                        <br><span style='color:green;'><b>Receiver Id :</b></span> <?php echo $lfj['receiver_id'];

                                            } ?>

                                        

                                    </div>

                                </div>

                               

                                <div class="table-responsive">

                                    <table class="table table-striped table-hover">

                                        <thead>

                                            <tr>

                                                <th>#</th>

                                              

                                                <th>ITEM</th>

                                            

                                              <th>HSN Code</th>

                                              <th>P Code</th>

                                                <!-- <th>CGST</th>

                                                <th>SGST</th>

                                                <th>IGST</th> -->

                                               <th>Unit Price</th>

                                                  <th class="">Qty</th>

                                                <!--<th>COLOR</th>-->

                                                <!--<th>SIZE</th>-->

                                                <!-- <th class="">QUANTITY</th> -->

                                                <!--   <th class="hidden-xs">DESCRIPTION</th> -->

                                                

                                                <!--<th>GP</th>-->

                                             <!--    <th>DISCOUNT</th> -->

                                               <th>Total PV/RP</th>

                                                        <!-- <th>Total Tax</th> -->

                                                <th>Total Amount</th>

                                              

                                            </tr>

                                        </thead>

                                        <tbody>

                                            <?php



                                            $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_eshop_purchase_detail where invoice_no='$invoice_no'");

                                            $i=0;

                                            $subtotal = 0;

                                            $discount = 0;

                                            $total_bv = 0;

                                            while($data=mysqli_fetch_array($query)){



                                                $p_id =$data['p_id'];

                                                $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$p_id'"));

                                               $i++;

                                               $subtotal = $subtotal + $data['net_price'];

                                               $discount = $discount + $data['discount'];

                                               $total_bv = $total_bv + $data['pv'];

                                               $gst_per = $data['gst'];

                                                $gst = $data['gst'];

                                                $product_gst = $product_gst + $gst;

                                            ?>

                                            <tr>

                                                <td><?php echo $i;?></td>

                                              

                                                <td><?php echo  $data['product_name'];?></td>


                                                 <td><?php echo  $data1['hsn_code'];?></td>



                                                    <td><?php echo  $data1['product_code'];?></td>


                                             <!--    <td class=""><?php echo number_format($data['price'],2);?></td> -->

                                       <!--  <td class=""><?php 

$is=0;


                                         if ($lfj['payment_mode2']=='Self Pickup'){

                                       echo number_format($data['gst']/2,2);?> (<?php echo $data['gst_percent']/2; 

$is=1;

                                       ?> %)

                                         <?php }else{

                                       if ($userdeailss['state']=='Delhi'){

                                       echo number_format($data['gst']/2,2);?> (<?php echo $data['gst_percent']/2; 

$is=1;

                                       ?> %)

                                        <?php }else{

                                        echo"0";

                                       }

                                       } 

                                               ?></td> -->

                                              <!-- <td class=""><?php  if ($lfj['payment_mode2']=='Self Pickup'){

                                       echo number_format($data['gst']/2,2);?> (<?php echo $data['gst_percent']/2; ?> %)

                                         <?php }else{

                                       if ($userdeailss['state']=='Delhi'){

                                       echo number_format($data['gst']/2,2);?> (<?php echo $data['gst_percent']/2; ?> %)

                                        <?php }else{

                                        echo"0";

                                       }

                                       } 

                                              ?></td> -->

                                               <!--  <td class=""><?php if ($lfj['payment_mode2']!='Self Pickup' && $userdeailss['state']!='Delhi'){

                                       echo number_format($data['gst'],2);?> (<?php echo $data['gst_percent']; ?> %)

                                        <?php }else{

                                        echo"0";



                                       } ?></td> -->

                                                <td class=""><?php echo number_format($data['dp'],2);?></td>

                                                 <td class=""><?php echo $data['quantity'];?></td>



                                                 <td><?php echo  $data['pv'];?></td>

                                                <!--<td><?php echo  $data['p_color'];?></td>-->

                                                <!--<td><?php echo  $data['p_size'];?></td>-->

                                               

                                               <!--  <td><?php echo  number_format($data['discount'],2);?></td> -->

                                                <td><?php echo number_format($data['net_price'],2);?></td>

                                               

                                            </tr>

                                            <?php }?>

                                        </tbody>

                                    </table>

                                </div>

                                
                                <div class="container">

                                    <div class="col-xs-4 col-xs-12">

                                        <h4>PAYMENT METHOD</h4>

                                        <ul class="list-unstyled">

                                            <li>

                                                <strong>Payment Mode :</strong><?php echo $lfj['payment_mode'];?>


                                                <?php

                                              // if ($lfj['payment_mode2']!='') {

                                              //   echo "(".$lfj['payment_mode2'].")";

                                              // }

                                                ?>
                                            </li>
                                            <li> <?php
                                              if ($order['order_id']!='') {
                                                echo "<strong>Order ID : </strong>".$order['order_id']."";
                                              }

                                                ?></li>

                                           <li><strong>Payment Status :</strong><?php if ($lfj['status']==0) {

                                               echo"Paid";

                                              }else if ($lfj['status']==2) {

                                               echo"Cancel";

                                              }else{

                                                 echo"Paid";

                                              } ?></li>

                                            <li><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></li>

                                    <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>

                                         </ul>

                                    </div>

                                    <div class="col-xs-4 col-xs-12">
                                        <h4>Delivery Status</h4>
                                        <ul class="list-unstyled">
                                           
                                           <?php if ($deliver_data['deliver_type']==1) {?>
                                          
                                              <li><strong>Delivery Type :</strong><?php  echo "By Hand";?></li>
                                            <li><strong>Full Name. :</strong><?php echo $deliver_data['fullname'];?></li>
                                            <li><strong>Contact :</strong><?php echo $deliver_data['mobile'];?></li>
                                            
                                             <?php } ?>
                                             
                                             <?php if ($deliver_data['deliver_type']==2) { ?>
                                             <li><strong>Delivery Type :</strong><?php  echo "By Courier";?></li>
                                            <li><strong>Courier Name. :</strong><?php echo $deliver_data['co_name'];?></li>
                                            <li><strong>Tracking Url :</strong><?php echo $deliver_data['track_url'];?></li>
                                            <li><strong>AWB Number  :</strong><?php echo $deliver_data['awb_number'];?></li>
                                        <?php } ?>
                                        
                                        
                                        
                                        </ul>
                                    </div>


                                    <div class="col-xs-4 col-xs-12">

                                        <table class="table table-hover">

                                            <tbody>

                                            <tr>

                                                <td>Subtotal</td>

                                                <td><?php echo CURRENCY.number_format($subtotal,2);?></td>

                                            </tr>

                                            <?php  if ($lfj['delivery_charge']!='') { ?>

                                                <tr>

                                                    <td>Shipping Charge</td>

                                                    <td><?php echo $lfj['delivery_charge'];?></td>

                                                </tr>

                                              <?php } ?>

                                               <?php  if ($lfj['delivery_date']!='' && $lfj['delst']!=2) { ?>

                                                <tr>

                                                    <td>Dispatched/ Delivery Date</td>

                                                    <td><?php echo $lfj['delivery_date'];?></td>

                                                </tr>

                                              <?php } ?> 

                                             <tr>

                                                <td>IGST</td>

                                                                          <td><?php

if ($is==0) {

   echo $product_gst;

}else{

   echo "0";

}

                             

                                                  ?></td>

                                            </tr> 

                                              <tr>

                                                <td>CGST</td>

                                                <td><?php

if ($is==1) {

   echo $product_gst/2;

}else{

   echo "0";

}  ?></td>

                                            </tr> 

                                              <tr>

                                                <td>SGST</td>

                                                <td><?php



                             if ($is==1) {

   echo $product_gst/2;

}else{

   echo "0";

}   ?></td>

                                            </tr>

                                           <!--  <?php if($discount > 0){ ?>

                                            <tr>

                                                <td>Discount</td>

                                                <td><?php echo CURRENCY.number_format($discount,2);?> </td>

                                            </tr>

                                            <?php } ?> -->
                                             <tr>
                                                <td>Total PV/RP</td>
                                                <td><?php echo $total_bv;?> </td>
                                            </tr>
                                            <tr>

                                                <td>

                                                    <strong>GRAND TOTAL</strong>

                                                </td>

                                                <td><strong><?php 

                                                $ddd=$subtotal+$lfj['delivery_charge'];
                                               echo CURRENCY.number_format($ddd,2);

                                              //  echo CURRENCY.number_format($lfj['total_amount'],2);
                                                
                                                ?></strong></td>

                                            </tr>

                                            </tbody>

                                        </table>

                                    </div>

                                </div>



                        
                          <div class="container">

                                    <div class="col-xs-7 col-xs-12">

                                        

                                     <p>Terms & Conditions</p>

                <p>E.& O.E.</p>

                <p>1. Goods once sold will not be taken back.</p>

                <p>2. Subject to 'Ghaziabad' Jurisdiction only.</p>

                                    </div>

                               

                                    <div class="col-xs-4 col-xs-12">

                                        

                                   <td style="padding:10px 0;"><p style="height:40px;border-bottom:1px solid #000;padding:0 10px;">Receiver's Signature :</p>

                <h5 style="padding:0 12px;" class="text-right">FOR JD DREAMS NETWORK PVT LTD</h5><br /><br />

                <h5 style="padding:0 10px;" class="text-right">Authorised Signatory</h5>

                                    </div>

                                </div><br/><br/>

                                <div class="container">

                                    <div class="col-xs-12 col-xs-12">

                                        <div class="pull-left">

                                            <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" style="float:right;" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>

                                        </div>

                                        <div class="pull-right">

                                        </div>

                                    </div>

                                </div>

                            </div>

                           </div> 

                            

                        </div>





                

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