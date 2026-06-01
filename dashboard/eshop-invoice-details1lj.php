<?php include("includes/header.php");
    $checkid=$_GET['id'];
    $invoice_no=$_GET['inv'];


$deliver_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no'"));
//echo "select * from lifejacket_subscription where invoice_no='$invoice_no'";die();
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where invoice_no='$invoice_no' "));
    $pack=$lfj['package'];
    $ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));
//  echo "select * from product_shipping_billing_address where invoiceno='$invoice_no' AND userid='".$f['user_id']."' ORDER BY id desc LIMIT 1";die();
    $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));

    $order=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT order_id FROM razorpay WHERE invoice_no='$invoice_no'"));


?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <!-- C3 charts css -->
        <link href="css/c3.min.css" rel="stylesheet" type="text/css"  />
        <link href="css/flaticon.css" rel="stylesheet" type="text/css"  />
        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

      <!--   <script src="js/modernizr.min.js"></script> -->
<style type="text/css">
   
</style>


<meta charset="utf-8">

<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>


<!--<script>
function pop_up(url){
window.open(url,'win2','status=no,toolbar=no,scrollbars=yes,titlebar=no,menubar=no,resizable=yes,width=1076,height=768,directories=no,location=no') 
}
</script>-->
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
    <body>
        <!-- Begin page -->
        <div id="wrapper">
            <!-- Top Bar Start -->
            <?php  include("includes/topbar.php"); ?>
            <!-- Top Bar End -->
            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->

            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
   
            <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container" style="width:auto;">
                    <br/>
                    <!-- end row -->
                      <div class="invoice">
							<div class="panel-body" id="printablediv">
								<h4 class="text-center">TAX INVOICE</h4>
								<h2 class="text-center">AMIGO.</h2>
								<div class="printheader">
									<div class="row">
										<div class="col-xs-4">
											<!--<p><img src="../dashboard/images/logo3.png" alt="" width="200"></p>-->
											<h4>TOTAL PURCHASE</h4>
											<h1 class="browntext">Rs.<?php echo number_format($lfj['amount'],2);?></h1>
										</div>
										<div class="col-xs-8 text-right">
											<p><b>Corporate Office :</b><br />
											C-1/106, Signature Markets<br />
											Rajnagar Extn. Ghaziabad<br />
											UP-201017<br />
											Phone No-8826091109<br />
											Email- info@royalking.com<br />
											GSTNO- 09AAECJ5931A1ZT</p>

										</div>
									</div>
								</div>
								
								<div class="pd20">
									<div class="row">
										<!--<div class="col-xs-4">-->
										<!--	<h3 class="unline">BILLED TO:</h3>-->
										<!--	  <address>-->
                                            
                                            <!--<strong>Billed to :</strong><br>-->
          <!--                          <br/><span><?php echo ucfirst($f['first_name'])." ".$f['last_name'];?></span>-->
          <!--                              <br/><span><?php echo $f['address'];?></span> ,-->
                                   
          <!--                      <br/><span><?php echo $f['city'];?>, <?php echo $f['state'];?>, <?php echo $f['country'];?></span>,-->
          <!--                     <span><?php echo $f['zipcode'];?> ,-->
                      
          <!--                      <br/><span>Tel: <?php echo $f['telephone'];?></span>-->
          <!--                              </address>-->
										<!--</div>-->
										
															<div class="col-xs-4">
											<h3 class="unline">BILLED TO:</h3>
								                   <address>
                                            
                                       <br/><span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>


                                        <br/><span>Address: <?php echo $userdeailss['Line1'];?></span> 

                                      <!--  <span><?php echo $userdeailss['Line2'];?></span> -->

                                <br/><span>State/City :<?php echo $userdeailss['City'];?>, <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span><br>

                               <span>Pin: <?php echo $userdeailss['Pincode'];?> <br>

                                Landmark: <?php echo $userdeailss['Landmark'];?></span>

                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>

                                        </address>
										</div>
										
										<div class="col-xs-4">
											<h3 class="unline">SHIPPED TO:</h3>
											<p>   <?php if($userdeailss['FirstNameB']!=''){ ?> 
                                        <strong>
                                            Shipped to :
                                        </strong><br>
                                        <br/><span><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></span>
                                        <br/><span><?php echo $userdeailss['Line1B'];?></span> ,
                                  
                               <span><?php echo $userdeailss['CityB'];?>, <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></span>
                                <br/><span><?php echo $userdeailss['PinCodeB'];?> ,
                          
                               <span>Tel: <?php echo $userdeailss['MobileNumberB'];?></span>
                               <?php }else{ ?>
                                        <strong>
                                            Shipped to :
                                        </strong><br>
                                   <br/><span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>
                                        <br/><span><?php echo $userdeailss['Line1'];?></span> ,
                                 
                                <br/><span><?php echo $userdeailss['City'];?>, <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span>,
                               <span><?php echo $userdeailss['Pincode'];?> ,
                          
                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>
                                <?php } ?></p>
										</div>
										<div class="col-xs-4">
											<h3 class="unline">INVOICE INFO:</h3>
											<p><br/> <span> Invoice Number</span>  <?php echo $lfj['invoice_no'];?>
                                        <br/><span> Invoice Date</span> <?php echo $lfj['date'];?>
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                         <br/> <span>User ID</span>  <?php echo $lfj['user_id'];?>
                                     
                                         <?php    $us=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM user_registration WHERE user_id='".$lfj['user_id']."'"));



                                          ?>
                                          <br/> <span>Email ID :</span>  <?php echo $us['email'];?>

                                        <br><span>Bank Ref No :</span> <?php echo !empty($ref['imps'])?$ref['imps']:'N/A';?>

                                        <?php if($lfj['puc']!=''){ ?>
                                          <br><span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?>
                                          <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));

                                          ?>
                                         <br><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?>

                                        <br>

                                        <span style='color:green;'><b>State :</b></span> <?php echo $ph['state']; ?>

                                        <br>

                                         <?php     } ?></p>
										</div>
									</div>
								</div>
								
								<div class="table-responsive">
									<table class="table">
									 <thead>
                                            <tr>
                                                <th>#</th>
                                              
                                                <th>ITEM</th>
                                              
                                              <!--<th>HSN Code</th>-->
                                                  <!--<th>Package</th>-->
                                                 <th>GST</th>
                                               <!-- <th>SGST</th>
                                                <th>IGST</th> -->
                                                <th>Unit Price</th>
                                                  <th class="">Qty</th>
                                                <!-- <th>Weight</th> -->
                                                <!--<th>Total SB</th>-->
                                                        <!-- <th>Total Tax</th> -->
                                                <th>Total Amount</th>
                                                <!--<th>COLOR</th>-->
                                                <!--<th>SIZE</th>-->
                                              
                                                <!--   <th class="hidden-xs">DESCRIPTION</th> -->
                                                
                                                <!--<th>GP</th>-->
                                             <!--    <th>DISCOUNT</th> -->
                                             
                                              
                                            </tr>
                                        </thead>
                                        <tbody>
                                    <?php

                                            $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='$pack'");
                                            $i=0;
                                            $subtotal = 0;
                                            $discount = 0;
                                            $total_bv = 0;
                                            while($data=mysqli_fetch_array($query)){

                                                $p_id =$data['p_id'];
                                                // $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$p_id'"));
                                               $i++;
                                               $subtotal = $subtotal + $data['price'];
                                               $discount = $discount + $data['discount'];
                                               $total_bv = $total_bv + $data['pv'];

                                               $gst_per = $data['gst'];
                                                $gst = $data['gst'];
                                                $product_gst = $product_gst + $gst;
                                            ?>
                                            <tr>
                                                <td><?php echo $i;?></td>
                                                <td><?php echo  $data['name'];?></td>
                                                <!--<td><?php echo  $data1['hsn_code'];?></td>-->
                                                <!--<td><?php echo  $data1['product_code'];?></td>-->



                                                <td class=""><?php echo "18%";?></td>
                                                   <td class=""><?php echo $data['amount'];?></td>
                                                 <!-- <td><?php echo  $data1['weight'];?></td> -->
                                                  <td><?php echo '1';?></td>
                                                  <!-- <td><?php echo  $data['gst'];?></td> -->
                                             <td class=""><?php echo $data['capping'];?></td>
                                           
                                               
                                            
                                            </tr>
                                            <?php }?>
                                        </tbody>
										<!--<tr>-->
										<!--	<td>2</td>-->
										<!--	<td>BLISS VEDA ALOEVERA ORANGE JUICE - 1L</td>-->
										<!--	<td>JD103</td>-->
										<!--	<td>JD103</td>-->
										<!--	<td>900.00</td>-->
										<!--	<td>1</td>-->
										<!--	<td>8</td>-->
										<!--	<td>900.00</td>-->
										<!--</tr>-->
									</table>
								</div>
								
								<div class="pd20 bgwhite">
									<div class="row">
										<div class="col-sm-4 col-xs-4">
											<h4 class="browntext">PAYMENT METHOD</h4>
											<p> <strong>Payment Mode :</strong> <?php echo $lfj['payment_mode'];?>
                                                
                                            

                                                <?php
                                              // if ($lfj['payment_mode2']!='') {
                                              //   echo "(".$lfj['payment_mode2'].")";
                                              // }

                                                ?>
                                                    
                                                </p>

                                                <p>

                                                    <?php
                                              if ($order['order_id']!='') {
                                                echo "<strong>Order ID : </strong>".$order['order_id']."";
                                              }

                                                ?></p>
											<p><strong>Payment Status :</strong><?php if ($lfj['status']==0) {
                                               echo"Paid";
                                              }else if ($lfj['status']==2) {
                                               echo"Cancel";
                                              }else{

                                                 echo"Paid";
                                              } ?></p>
											<!--<p><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></p>-->
											<!--<p><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></p><br />-->

											<!--<h4 class="browntext">Terms & Conditions</h4>-->
											<!--<p>E.& O.E.</p>-->
											<!--<p><span class="browntext">1.</span> Goods once sold will not be taken back.</p>-->
											<!--<p><span class="browntext">2.</span> Subject to 'Ghaziabad' Jurisdiction only.</p>-->
										</div>

                                        <div class="col-xs-4 col-xs-12">
                                        <h4>Delivery Status</h4>
                                        <ul class="list-unstyled">

<?php
$pr_tot= mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address WHERE invoiceno='".$invoice_no."' "));
   if($pr_tot>0){  ?>
   <?php if ($userdeailss['product_size']==1) {?>
                                                <li><strong>Delivery Status :</strong><?php  echo "Processed";?></li>

                                            <!--  <li><strong>Delivery Type :</strong><?php  echo "By Hand";?></li>-->
                                            <!--<li><strong>Full Name. :</strong><?php echo $deliver_data['fullname'];?></li>-->
                                            <!--<li><strong>Contact :</strong><?php echo $deliver_data['mobile'];?></li>-->
                                            
                                             <?php } ?>
                                             
                                             <?php if ($userdeailss['product_size']==2) { ?>
                                            <li><strong>Delivery Status :</strong><?php  echo "Delivered";?></li>

                                            <!-- <li><strong>Delivery Type :</strong><?php  echo "By Courier";?></li>-->
                                            <!--<li><strong>Courier Name. :</strong><?php echo $deliver_data['co_name'];?></li>-->
                                            <!--<li><strong>Tracking Url :</strong><?php echo $deliver_data['track_url'];?></li>-->
                                            <!--<li><strong>AWB Number  :</strong><?php echo $deliver_data['awb_number'];?></li>-->
                                        <?php } ?>
                                        
                                        <?php if ($userdeailss['product_size']==0) { ?>
                                            <li><strong>Delivery Status :</strong><?php  echo "Pending";?></li>
                                        <?php } ?>
                                    <?php }else {?>   
                                                                                <li><strong>Please Update Shipping Address</strong></li>
                                        <?php } ?>

                                        </ul>
                                    </div>
                                        <?php    $query=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='$pack'")); ?>

										<div class="col-sm-4 col-xs-5">
											<div class="table-responsive">
												<table class="table">
											 <tbody>
                                            <tr>
                                                <td>Subtotal</td>
                                                <td><?php echo CURRENCY.number_format($query['amount'],2);?></td>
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
                                           <!--  <tr>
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
                                            </tr> -->




                                            <?php if($discount > 0){ ?>
                                            <tr>
                                                <td>Discount</td>
                                                <td><?php echo CURRENCY.number_format($discount,2);?> </td>
                                            </tr>
                                            <?php } ?>

                                            <tr>
                                                <td>Total SB</td>
                                                <td><?php echo $query['amount'];?> </td>
                                            </tr>


                                            <tr>
                                                <td>
                                                    <strong>GRAND TOTAL</strong>
                                                </td>
                                                <td><strong><?php 

                                                $final_amount=$lfj['total_amount']+$lfj['delivery_charge'];
                                               
                                                echo CURRENCY.number_format($lfj['amount'],2);?></strong></td>
                                            </tr>
                                            </tbody>
												</table>
											</div>
											<br />
											
											<p>Receiver's Signature :</p>
											<div class="unline"></div><br />
											<p>for AMIGO</p>
											<br /><br /><br />
											<p>Authorised Signatory</p>
										</div>
									</div>
								</div>
								
								</div><br/>
                                <div class="row bgwhite">
                                    <div class="col-sm-12 col-xs-12">
                                        <div class="text-center">
                                            <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>
                                        </div><br />
                                    </div>
                                </div>
                        </div>

                    <!-- end row -->
                    </div> <!-- container -->
                    <!-- content -->
                    <?php  include("includes/footer.php"); ?>
                </div>

            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->

            </div>
            <!-- END wrapper -->

            <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!--C3 Chart-->
        <script type="text/javascript" src="js/d3.min.js"></script>
        <script type="text/javascript" src="js/c3.min.js"></script>

        <!--Echart Chart-->
    <script src="js/echarts-all.js"></script>

        <!-- Dashboard init -->
        <script src="js/jquery.dashboard.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>
    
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

            <script type="text/javascript">
                $(document).ready(function () {
                    $('#datatable').dataTable();
                    $('#datatable-keytable').DataTable({keys: true});
                    $('#datatable-responsive').DataTable();
                    $('#datatable-colvid').DataTable({
                        "dom": 'C<"clear">lfrtip',
                        "colVis": {
                            "buttonText": "Change columns"
                        }
                    });
                    $('#datatable-scroller').DataTable({
                        ajax: "",
                        deferRender: true,
                        scrollY: 380,
                        scrollCollapse: true,
                        scroller: true
                    });
                    var table = $('#datatable-fixed-header').DataTable({fixedHeader: true});
                    var table = $('#datatable-fixed-col').DataTable({
                        scrollY: "300px",
                        scrollX: true,
                        scrollCollapse: true,
                        paging: false,
                        fixedColumns: {
                            leftColumns: 1,
                            rightColumns: 1
                        }
                    });
                });
                TableManageButtons.init();

            </script>
            <script>
                jQuery(document).ready(function() {
                    // REAL TIME DATA GENERATOR
                    /*
                     * Real-time data generators for the example graphs in the documentation section.
                     */
                    (function() {

                        /*
                         * Class for generating real-time data for the area, line, and bar plots.
                         */
                        var RealTimeData = function(layers) {
                            this.layers = layers;
                            this.timestamp = ((new Date()).getTime() / 1000)|0;
                        };

                        RealTimeData.prototype.rand = function() {
                            return parseInt(Math.random() * 100) + 50;
                        };

                        RealTimeData.prototype.history = function(entries) {
                            if (typeof(entries) != 'number' || !entries) {
                                entries = 60;
                            }

                            var history = [];
                            for (var k = 0; k < this.layers; k++) {
                                history.push({ values: [] });
                            }

                            for (var i = 0; i < entries; i++) {
                                for (var j = 0; j < this.layers; j++) {
                                    history[j].values.push({time: this.timestamp, y: this.rand()});
                                }
                                this.timestamp++;
                            }

                            return history;
                        };

                        RealTimeData.prototype.next = function() {
                            var entry = [];
                            for (var i = 0; i < this.layers; i++) {
                                entry.push({ time: this.timestamp, y: this.rand() });
                            }
                            this.timestamp++;
                            return entry;
                        }

                        window.RealTimeData = RealTimeData;


                        /*
                         * Gauge Data Generator.
                         */
                        var GaugeData = function() {};

                        GaugeData.prototype.next = function() {
                            return Math.random();
                        };

                        window.GaugeData = GaugeData;



                        /*
                         * Heatmap Data Generator.
                         */

                        var HeatmapData = function(layers) {
                            this.layers = layers;
                            this.timestamp = ((new Date()).getTime() / 1000)|0;
                        };
                        
                        window.normal = function() {
                            var U = Math.random(),
                                V = Math.random();
                            return Math.sqrt(-2*Math.log(U)) * Math.cos(2*Math.PI*V);
                        };

                        HeatmapData.prototype.rand = function() {
                            var histogram = {};

                            for (var i = 0; i < 1000; i ++) {
                                var r = parseInt(normal() * 12.5 + 50);
                                if (!histogram[r]) {
                                    histogram[r] = 1;
                                }
                                else {
                                    histogram[r]++;
                                }
                            }

                            return histogram;
                        };

                        HeatmapData.prototype.history = function(entries) {
                            if (typeof(entries) != 'number' || !entries) {
                                entries = 60;
                            }
                            var history = [];
                            for (var k = 0; k < this.layers; k++) {
                                history.push({ values: [] });
                            }

                            for (var i = 0; i < entries; i++) {
                                for (var j = 0; j < this.layers; j++) {
                                    history[j].values.push({time: this.timestamp, histogram: this.rand()});
                                }
                                this.timestamp++;
                            }

                            return history;
                        };

                        HeatmapData.prototype.next = function() {
                            var entry = [];
                            for (var i = 0; i < this.layers; i++) {
                                entry.push({ time: this.timestamp, histogram: this.rand() });
                            }
                            this.timestamp++;
                            return entry;
                        }
                        window.HeatmapData = HeatmapData;
                    })();

                    // Real time line epoch

                    var data3 = new RealTimeData(3);

                    var chart = $('#real-time-bar').epoch({
                        type: 'time.bar',
                        data: data3.history(),
                        axes: [],
                        margins: { top: 0, right: 0, bottom: 0, left: 0 }
                    });

                    setInterval(function() { chart.push(data3.next()); }, 1000);
                    chart.push(data3.next());


                  });
            </script>

        </body>
    </html>