<!DOCTYPE html>
<html lang="en">
<head>
   <?php //include("header.php");?>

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
         <link rel='stylesheet' type='text/css' href='../dashboard/css/mstyle.css' />
	<link rel='stylesheet' type='text/css' href='../dashboard/css/print.css' media="print" />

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
	
	.table{
		background:#fff;
		font-family:times;
		margin:0;
	}
	h3{
		font-size:20px;
		margin-top:0;
	}
	h2{
		font-size:22px;
	}
	.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th {
    padding: 5px;
	}
	.total_invoice{
		border: 1px solid #000; width: 756px;padding:5px;background:#fff;
	}
	@media print {
	  @page {
		size: 10mm 20mm;
	  }
	  .table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th{
		  padding:5px !important;
		  font-size:10px;
	  }
	  .table{
		  font-size:11px !important;
	  }
	  h2{
		font-size:20px;
		}
		h3{
			font-size:18px;
		}
		.total_invoice{border-left:none;border-right:none;}
	}
	</style>
	<link rel='stylesheet' type='text/css' href='print/css/mstyle.css' />
	<link rel='stylesheet' type='text/css' href='print/css/print.css' media="print" />
	<script type='text/javascript' src='print/js/jquery-1.3.2.min.js'></script>
	<script type='text/javascript' src='print/js/example.js'></script>
</head>

<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
     <?php //include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">

            <!-- header section start-->
    <?php //include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php //include("top-menu1.php");?>
           
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">
<div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container" id="printablediv">
                    <br/>
                   
                   	<div id="page-wrap">

            <div class="total_invoice">
                    	<div>
                   		    
			
			<table class="table" style="width:750px;">
				
                    <tr>
                        <td colspan="15" style="padding:0;border-left:none;">
                          <table  class="table" style="border:none;">
                <tr>
                    <td style="width:28%;border:none;">
                        <h3 style="font-size:15px;font-weight:bold;">AXICO HEALTHCARE PVT LTD</h3>
                   <p>A 23, Vijay Enclave, Dabri Palam Road, New Delhi-110045 <?php $state='Delhi'; ?><br />
					    State:  New Delhi</br>
                        Phone. : 9205476292<!--<?php echo $userdeailss['MobileNumber']; ?>--><br />
                        License No. : SW(1004)14-W<br />
                        GSTIN : 07AAMCA3350J1ZM</p>
                    </td>
                    <td style="width:44%;padding:0;border:none;">
                        <table class="table">
                            <tr>
                                <td colspan="4" class="text-center" style="border-top:none;">
                                    <h3>TAX INVOICE</h3>
                                </td>
                            <tr>
                            <tr>
                                <td style="width:80px;">Invoice No.</td>
                                <td><?php echo $lfj['invoice_no'];?></td>
                                <td colspan="2">Order No: <?php echo $lfj['invoice_no'];?><br />
                                Order Date : <?php echo date('d-m-Y',strtotime($lfj['purchase_date']));?></td>
                                <!--<td>Cases 0</td>-->
                            </tr>
                            <tr>
                                <td>Invoice Date</td>
                                <td><?php echo date('d-m-Y',strtotime($lfj['purchase_date']));?></td>
                                <!--<td>L.R. No : <?php echo $lfj['invoice_no'];?><br />
                                    L.R. Date <?php echo date('d-m-Y',strtotime($lfj['purchase_date']));?>
                                </td>-->
                                <td>Mode of Transport</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width:26%;border:none;">
						<p>Party Name : <b><?php echo $userdeailss['FirstNameB'].$userdeailss['LastNameB']; ?></b><br />
                        Delivery: <?php echo $userdeailss['Line1B'].','.$userdeailss['Line2B'].','.$userdeailss['LandMarkB'].' '.$userdeailss['CountryB'].','.$userdeailss['stateB'].','.$userdeailss['CityB'].'-'.$userdeailss['PinCodeB']; ?><br />
					    State: <?php echo $userdeailss['stateB']; ?></br>
                        Phone :<?php echo $userdeailss['MobileNumberB']; ?> <br />
                        <!--License No. : DR REGISTRATION NO 59005<br />-->
                        GSTIN : </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>    
				<tr>
					<th style="width:45px;border-left:none;">Sr. No.</th>
					<th>Qty.</th>
					<th>Product Name</th>
					<th>Batch</th>
					<th>Exp</th>
					<th>HSN</th>
					<th>DP</th>
					<th style="width:10px;">Rate</th>
					<th style="width:10px;">Dis</th>
					<th style="width:10px;">SGST</th>
					<th style="width:10px;">CGST</th>
					<th style="width:10px;">IGST</th>
					<th style="width:10px;">Bv</th>
					<th style="width:10px;">Pv</th>
					<th>Amount</th>
				</tr>
			 <?php
                $package123=mysqli_query($GLOBALS["___mysqli_ston"], "select * from purchase_detail where invoice_no='$invoice_no'");
                $i=1;
                $totalPv = 0;
                $net_price=0;
                while($packagepurchase=mysqli_fetch_array($package123)){
                        $package1sd23=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from products where product_id='".$packagepurchase['p_id']."'"));
     if($state==$userdeailss['stateB']){
     $cgst=$packagepurchase['gst']/2;
     }
else{
$ccgst=$packagepurchase['gst'];
}
                

            ?>
                
				<tr>
					<td style="border-left:none;"><?php echo $i;?></td>
					<td><?php echo $packagepurchase['quantity'];?></td>
					<td><?php echo  $packagepurchase['product_name'];?></td>
					<td><?php echo  $packagepurchase['batch'];?></td>
					<td><?php echo  $packagepurchase['e_date'];?></td>
					<td><?php echo $package1sd23['hsn_code'];?></td>
					<td><?php echo number_format($packagepurchase['price'],2);?></td>
					<td><?php echo  $packagepurchase['gst_per'];?></td>
					<td><?php echo number_format($packagepurchase['discount'],2);?></td>
					<td><?php echo number_format($cgst,2); ?></td>
					<td><?php echo number_format($cgst,2); ?></td>
					<td><?php echo number_format($ccgst,2); ?></td>
					<td><?php echo  $packagepurchase['pv'];?></td>
					<td><?php echo  $packagepurchase['pv'];?></td>
                    <td><?php echo number_format($net_price_val=$net_price+$packagepurchase['net_price'],2);?></td>
				</tr>
				            <?php $i++; }?>

				<tr>
					<th colspan="2" style="border-left:none;">CLASS</th>
					<th colspan="2">TOTAL</th>
					<th>SCHEME</th>
					<th>DISCOUNT</th>
					<th>SGST</th>
					<th colspan="2">CGST</th>
					<th>IGST</th>
					<th colspan="2">TOTAL GST</th>
					<th colspan="2">TOTAL</th>
                    <td colspan="2"><?php echo number_format($net_price_val,2);?></td>
				</tr>
<?php
                $sqlgst=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT pd_id,gst_per,sum(discount) as discount,sum(gst) as gst,sum(dp) as dp,sum(net_price) as net_price FROM purchase_detail where invoice_no='$invoice_no' GROUP BY gst_per ");
                $i=1;
                $gst_per=0;
                $total=0;
                $scheme=0;
                $discount=0;
                $sgst=0;
                $cgst=0;
                $igst=0;
                $total_gst=0;
                $net_price=0;
                while($rowgst=mysqli_fetch_array($sqlgst)){ 

$sqlrow=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(quantity) as qty,count(invoice_no) ucount,sum(net_price) as net_price FROM `purchase_detail`  where invoice_no='$invoice_no'"));
                    
     if($state==$userdeailss['stateB']){
     $cgst=$rowgst['gst']/2;
     }
else{
$ccgst=$rowgst['gst'];
}
$gst_per_val=$rowgst['gst_per'];
$net_price_vala=$net_price_vala+$rowgst['net_price'];
$discount_val=$discount_val+$rowgst['discount'];

$sgst_val=$sgst+$cgst;
$sgst_val1=$sgst_val1+$sgst_val;
$igst_val=$igst+$ccgst;
$igst_val1=$igst_val1+$igst_val;
$total_gst_val=$rowgst['gst'];
$total_gst_val1=$total_gst_val1+$total_gst_val;
  ?>
              <tr>
                    <th colspan="2" class="text-right" style="border-left:none;">GST <?php   echo number_format($rowgst['gst_per'],2); ?>%</th>
                    <td colspan="2" class="text-right"><?php //echo number_format($total_val=$total+$rowgst['dp'],2);
                        echo number_format($rowgst['net_price'],2);
                        ?></td>
                    <td class="text-right">0.00</td>
                    <td class="text-right"><?php echo number_format($rowgst['discount'],2); ?></td>
                    <td class="text-right"><?php echo number_format($sgst_val=$sgst+$cgst,2); ?></td>
                    <td colspan="2" class="text-right"><?php echo number_format($sgst+$cgst,2); ?></td>
                    <td class="text-right"><?php echo number_format($igst+$ccgst,2); ?></td>
                    <td colspan="2" class="text-right"><?php echo number_format($rowgst['gst'],2); ?></td>
                    <td colspan="4"> &nbsp;</td>
                </tr>
                       <?php } ?>
              <tr>
                    <th colspan="2" class="text-right" style="border-left:none;"></th>
                    <th colspan="2" class="text-right"><?php //echo number_format($total_val,2);
                        echo number_format($net_price_vala,2);
                        ?></th>
                    <th class="text-right">0.00</th>
                    <th class="text-right"><?php echo number_format($discount_val,2); ?></th>
                    <th class="text-right"><?php echo number_format($sgst_val1,2); ?></th>
                    <th colspan="2" class="text-right"><?php echo number_format($sgst_val1,2); ?></th>
                    <th class="text-right"><?php echo number_format($igst_val1,2); ?></th>
                    <th colspan="2" class="text-right"><?php echo number_format($total_gst_val1,2); ?></th>
                    <th colspan="4">TOTAL ITEMS :- <?php echo $sqlrow['ucount']; ?>
                                   </br>TOTAL Qty :- <?php echo $sqlrow['qty']; ?>
                                    </br>TOTAL Taxable Value :- <?php //echo number_format($total_val,2);
                        echo number_format($net_price_vala,2);
                        ?>
                                    </br>TOTAL SGST :- <?php echo number_format($sgst_val1,2); ?>
                                    </br>TOTAL CGST :- <?php echo number_format($sgst_val1,2); ?>
                                    </br>TOTAL IGST :- <?php echo number_format($igst_val1,2); ?>
                                    </br>Total GST Amount: <?php echo number_format($total_gst_val1,2); ?>
                                    </br>Roundup Amount :- <?php echo number_format(ceil($lfj['total_amount']),2);?>
                                    </br>Grand Total :- <?php echo number_format(ceil($lfj['total_amount']),2);?>

                                   </br>
                        
                    </th>
                </tr>

                <tr>
                    <td colspan="12" style="border-left:none;"><b><?php
                           $final_amount=floor(ceil($lfj['total_amount']));
                        echo numberTowords($final_amount).' Rupees'; 
                        ?></b></td>
                    <th colspan="4" rowspan="3" style="vertical-align:middle;">
                        <h2>Grand Total</h2>
                        <h2><?php echo number_format(ceil($lfj['total_amount']),2);?></h2>
                    </th>
                </tr>
 				<tr>
					<td colspan="6" style="border-left:none;"><b>MSG</b></td>
					<td colspan="6"></td>
				</tr>
				 <tr>
                    <?php $sqlrow1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT  pay_mode FROM `purchase_detail`  where invoice_no='$invoice_no'"));
 ?>
                    <td colspan="6" style="border-left:none;">
                    <h5>Payment Method: <?php echo $sqlrow1['pay_mode']; ?> </h5>   
                     <h3>Terms & Conditions</h3>
					Good once sold will not be taken back<br />
					
					Our risk & responsibility ceases after goods leave our godown. 
					</td>
					<td colspan="6"><h3>FOR AXICO HEALTHCARE PVT LTD</h3>
					<br /><br />
					<h4>Authorised Signatory</h4></td>
					
				</tr>
			</table>
                  </div>
	      </div>
           </div>
       </div>
 </div>
</div>
	  <br/>
                                <br/>
                                <br/>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="pull-left">
                                           <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" style="float:right;" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>
                                            <!--<a href="#" class="btn btn-success">Generate PDF</a>-->
                                        </div>
                                        <div class="pull-right">
                                            <!-- <a href="#" class="btn btn-success">Submit Payment</a>-->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                                    </div>
                                

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
           <?php //include("footer.php");?>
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