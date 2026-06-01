    <?php include("includes/header.php");
    require_once '../stripe/vendor/autoload.php'; 
  
    $invoice_no=$_GET['inv'];
    $lfj1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from customer_smartship_parcel where invoice_no='$invoice_no' ");
    
    $totalpur=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select total_amtt,user_id,date from customer_smartship_parcel where invoice_no='$invoice_no' ORDER BY id desc LIMIT 1"));
  
    $subscription1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select stripe_subscription_id,stripe_customer_id,paid_amount,discount from customer_smartship where invoice_no='$invoice_no' ORDER BY id desc LIMIT 1"));

    \Stripe\Stripe::setApiKey(SSTRIPE_API_KEY);
    
    $subscriptionId = $subscription1['stripe_subscription_id'];
    $customerId = $subscription1['stripe_customer_id'];
    $grandtotal = $subscription1['paid_amount'];
    $discount = $subscription1['discount'];

    
//     try {
//         // Retrieve the upcoming invoice
//         $upcomingInvoice = \Stripe\Invoice::upcoming([
//             'customer' => $customerId,
//         ]);
        
       
        
//         $isUpcomingInvoicePaid = $upcomingInvoice->paid;
        
//         $invoicePeriodStart = date('Y-m-d H:i:s', $upcomingInvoice->period_start);
//         $invoicePeriodEnd = date('Y-m-d H:i:s', $upcomingInvoice->period_end);
    
        
//         echo "Invoice period start: " . $invoicePeriodStart;
//          echo '<br>';
//         echo "Invoice period end: " . $invoicePeriodEnd;
//     } catch (Exception $e) {
//         // Handle any exceptions that might occur during the API call
//         echo "Error: " . $e->getMessage();
//     }

// exit;
//     try {
//         $subscription = \Stripe\Subscription::retrieve($subscriptionId);
        
//         echo '<pre>';
//         print_r($subscription);
//         exit;
        
//       $nextInvoiceId = $subscription->latest_invoice;
//         $nextInvoice = \Stripe\Invoice::retrieve($nextInvoiceId);
        
//         // Check if the invoice is paid
//         $isInvoicePaid = $nextInvoice->paid;
        
//         // Get the date cycle information
//         $invoicePeriodStart = date('Y-m-d H:i:s', $nextInvoice->period_start);
//         $invoicePeriodEnd = date('Y-m-d H:i:s', $nextInvoice->period_end);
        
//         // Output the information
//         echo "Is the next invoice paid? " . ($isInvoicePaid ? "Yes" : "No");
//         echo '<br>';
//         echo "Invoice period start: " . $invoicePeriodStart;
//          echo '<br>';
//         echo "Invoice period end: " . $invoicePeriodEnd;
    
       
//     } catch (Exception $e) {
//         // Handle any exceptions that might occur during the API call
//         echo "Error: " . $e->getMessage();
//     }

// exit;
    $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address_package where userid='$userid' ORDER BY id desc LIMIT 1"));
    
    $smart_add=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from customer_smartship_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));

$query44=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from parcel where invoice_no='$invoice_no' limit 1"));
//inwords

function getIndianCurrency(float $number)
{
    $decimal = round($number - ($no = floor($number)), 2) * 100;
    $hundred = null;
    $digits_length = strlen($no);
    $i = 0;
    $str = array();
    $words = array(0 => '', 1 => 'one', 2 => 'two',
        3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six',
        7 => 'seven', 8 => 'eight', 9 => 'nine',
        10 => 'ten', 11 => 'eleven', 12 => 'twelve',
        13 => 'thirteen', 14 => 'fourteen', 15 => 'fifteen',
        16 => 'sixteen', 17 => 'seventeen', 18 => 'eighteen',
        19 => 'nineteen', 20 => 'twenty', 30 => 'thirty',
        40 => 'forty', 50 => 'fifty', 60 => 'sixty',
        70 => 'seventy', 80 => 'eighty', 90 => 'ninety');
    $digits = array('', 'hundred','thousand','lakh', 'crore');
    while( $i < $digits_length ) {
        $divider = ($i == 2) ? 10 : 100;
        $number = floor($no % $divider);
        $no = floor($no / $divider);
        $i += $divider == 10 ? 1 : 2;
        if ($number) {
            $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str [] = ($number < 21) ? $words[$number].' '. $digits[$counter]. $plural.' '.$hundred:$words[floor($number / 10) * 10].' '.$words[$number % 10]. ' '.$digits[$counter].$plural.' '.$hundred;
        } else $str[] = null;
    }
    $Rupees = implode('', array_reverse($str));
    $paise = ($decimal > 0) ? "." . ($words[$decimal / 10] . " " . $words[$decimal % 10]) . ' Paise' : '';
    return ($Rupees ? $Rupees . 'Rupees ' : '') . $paise;
}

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
       <link href="css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/buttons.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedHeader.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/responsive.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/scroller.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.colVis.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedColumns.dataTables.min.css" rel="stylesheet" type="text/css"/>
        
        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

         <script src="js/modernizr.min.js"></script> 
<style type="text/css">
    .enlarged{
        min-height: 0px !important;
    }
	.container{
		width:auto !important;
	}
    #example2 {
		 border: 2px solid gray;
		 padding: 15px 10px;
		 box-shadow: 1px 1px 3px 2px #888888;
		 margin-top:20px;
		 background:#fff;
	}
	.mxb{
		margin-right:30px; 
		font-weight:700; 
		color:#000;
		float:left;
	}
	.mxb.last{
		margin-right:0;
	}
	.mb-0{
		margin:0 !important;
		padding:0 !important;
	}
	.new-table{
             margin:15px 0;
             padding-left:10px;
             padding-right:10px;
             width: 40%;

         }
         .new-table .table tr,
         .new-table .table tr th{
             text-align:center;
         }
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
        .amount{
            background: #656565;
            color: #fff;
            font-size: 18px;
            font-family: 'Abel', sans-serif;
            padding: 10px 10px;
        }

        .total-purchase {
    font-size: 16px;
    font-weight: bold;
    color: #2b2b2c;
    text-transform: uppercase;
    margin-bottom: 10px;
}
.enlarged
{
    min-height: 0px !important;
}
    </style>
	<style type="text/css">
	
	.table{
		background:#fff;
		margin:0;
		width:100%;
	}
	.noborder{
		width:100%;
	}
	.noborder td{
		vertical-align:top;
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
	@media print {
	    .media-row {
    margin-right: -15px;
    margin-left: -15px;
    display:flex;
}
.sign{
    text-align:right;
   
}
        .col-sm-8 {
    width: 66.66666667%;
}
.col-md-4 {
    width: 33.33333333%;
}
      }
	

	</style>
    </head>
    <body>
        <!-- Begin page -->
        <div id="wrapper">
            <!-- Top Bar Start -->
              <?php  include("includes/sidebar.php"); ?>
            <?php  include("includes/topbar.php"); ?>
            <!-- Top Bar End -->
            <!-- ========== Left Sidebar Start ========== -->
         
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->

            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
       
            <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">
                    
                    <!-- end row -->
                      <div class="panel invoice">
                            <div class="panel-body" id="printablediv">
								<table class="noborder">
									<tr>
										<td style="width:33.33%;padding-left:10px; ">
											<div class="invoice-logo">
												<img src="images/logo.png" alt="" style="width:180px" />
											</div>
										</td >
										<td style="width:33.33%; "><h3>TAX INVOICE</h3>
				
										</td>
										
										
											<td style=""><div class="total-purchase">Total Purchase</div>
											<div class="amount"><?=CURRENCY?> <?php echo number_format($grandtotal,2);?>
											</div>

																				
										</td>
										
										
									<!--	<td style="padding-top:10px;"><div class="total-purchase">Total Purchase</div>
											<div class="amount">Rs. <?php echo number_format($lfj['amount'],2);?>
											</div>

																					 <?php  if ($lfj['payment_mode2']=='Self Pickup'){ ?>
											<br>
														<p><b>Branch Office</b> :     
																					   
																					   
																						
																					<?php  $prss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id ='".$lfj['puc']."'"));
											$prss1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id ='".$prss['stock_point']."'"));
																					   ?>
																					 <?php echo $prss1['address'];?><br>
																					 City:<?php echo $prss1['city'];?>,State:<?php echo $prss1['state'];?><br>
																					  Phone: <?php echo $prss1['telephone'];?>
																						GSTIN : <?php echo $prss1['gst'];?>
																			   </p>
													  
														 <?php } ?>   
										</td>-->
									</tr>
									
								</table>
                               
                                
                                <table class="noborder">
                                    <tr>
                                          <td style="width:33%; padding-left:10px; display:none!important;"><p><strong>Billed to :</strong></p>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p><?php echo $userdeailss['Pincode'];?>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
										  </td>
										  <!--td close here-->
										  <td style="padding-right:10px;">
										      <p><strong>Corporate Office </strong></p>
										                     <p class="mb-0">Upward Biotechnology International</p>
										    <p class="mb-0">13030 Strike Gold Boulevard Frisco, TX 75035 United States</p>
										  <p class="mb-0">Contact : <?=MOBILE?></p>
										  <p class="mb-0">Email : support@upwardint.com</p>
										     
										  </td>
										  <!--td close here-->
										  
										 
										  
										  
										<!--  <td style="width:33%; "><?php if($userdeailss['FirstNameB']!=''){ ?> 
											<p><strong>Billed to :</strong></p>
											<p class="mb-0"><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1B'];?></p>
											<p class="mb-0"><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumberB'];?></p>
											<hr>
											<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['CityB'];?></strong></p>
											
                               <?php }else{ ?>
											<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
											<hr>
											<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['City'];?></strong></p>
                                <?php } ?>
										  </td>-->
										<td style="width:33%;">
											<p><strong>Invoice Info</strong></p>
											<p class="mb-0">Invoice Number : <?php echo $invoice_no;?></p>
										
											<p class="mb-0">Invoice Date : <?php echo date("m-d-Y", strtotime($totalpur['date']) );?></p>
											 
										<!--	<p class="mb-0">GST Number : 07ABICS5789A1Z2</p>-->
											<!--<span> 06ABXFA2559G1Z3</span>-->
											<p class="mb-0">
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                         User ID : <?php echo $totalpur['user_id'];?></p>
                                        <?php if($lfj['delivery_type']=='2'){?>
                                           
                                         <?php } ?>
<!--											<p class="mb-0">Bank Ref No : <?php echo !empty($ref['imps'])?$ref['imps']:'N/A';?></p>-->

                                        <?php if($lfj['delivery_type']=='1'){  //if($lfj['puc']!=''){ ?>
                                        
                                        	<!--<p><strong><u>Pickup Point</u></strong></p>
                                          <p class="mb-0"><span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?></p>
                                          <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));

                                          ?>
                                         <p class="mb-0"><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?></p>
                                          <p class="mb-0"><span style='color:green;'><b>Stockist Phone No :</b></span> <?php echo $ph['telephone']; ?></p>
                                           <p class="mb-0"><span style='color:green;'><b>Stockist State :</b></span> <?php echo $ph['state']; ?></p>
                                            <p class="mb-0"><span style='color:green;'><b>Stockist Address :</b></span> <?php echo $ph['address']; ?></p>-->

                                         <?php     } ?>
                                        </td>
                                    </tr>
                                    <br>
                                     <tr>
                                         
										  <!--td close here-->
										
										  <!--td close here-->
										  
										 <?php if($lfj['delivery_type']=='2'){ ?> 
										 <td style="width:33%; ">
										  	<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
										  </td>	
										  <td style="width:33%; ">
											<p><strong>Shipped to :</strong></p>
											<p class="mb-0"><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1B'];?></p>
											<p class="mb-0"><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumberB'];?></p>
										  </td>	
										<!--	<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['CityB'];?></strong></p>-->
											
                               <?php }else{ ?>
                                        <td style="width:33%; ">
											<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $smart_add['FirstName']." ".$smart_add['LastName'];?></p>
											<p class="mb-0"><?php echo $smart_add['Line1'];?></p>
											<p class="mb-0"><?php echo $smart_add['City'];?> <?php echo $smart_add['state'];?>, <?php echo $smart_add['Country'];?></p>
											<p class="mb-0"><?php echo $smart_add['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $smart_add['MobileNumber'];?></p>
										 </td>
										 
										  <td style="width:33%; ">
											<p><strong>Shipped to :</strong></p>
											<p class="mb-0"><?php echo $smart_add['FirstNameB']." ".$smart_add['LastNameB'];?></p>
											<p class="mb-0"><?php echo $smart_add['Line1B'];?></p>
											<p class="mb-0"><?php echo $smart_add['CityB'];?> <?php echo $smart_add['stateB'];?>, <?php echo $smart_add['CountryB'];?></p>
											<p class="mb-0"><?php echo $smart_add['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $smart_add['MobileNumberB'];?></p>
										  </td>	
										 
												<?php
										$ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										?>
											<!--<p class="mb-0"><strong>Place of Supply : <?php echo $ph['state'];?></strong></p>-->
                                <?php } ?>
										 
										  
										  
										<!--  <td style="width:33%; "><?php if($userdeailss['FirstNameB']!=''){ ?> 
											<p><strong>Billed to :</strong></p>
											<p class="mb-0"><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1B'];?></p>
											<p class="mb-0"><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumberB'];?></p>
											<hr>
											<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['CityB'];?></strong></p>
											
                               <?php }else{ ?>
											<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
											<hr>
											<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['City'];?></strong></p>
                                <?php } ?>
										  </td>-->
										  
										  <td style="width:33%; ">
										      
										 
                              <?php  if($lfj['puc']!=''){ ?>
                                    	<p><strong><u>Pickup Point</u></strong></p>
                                   <span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?>
                                      <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));

                                         $country=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT name FROM country_management WHERE id='".$ph['country']."'"));


                                      ?>
                                     <br><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?>
                                         <br><span style='color:green;'><b>Country :</b></span> <?php echo $country['name']; ?>
                                         <br><span style='color:green;'><b>State :</b></span> <?php echo $ph['state']; ?>
                                         <br><span style='color:green;'><b>City :</b></span> <?php echo $ph['city']; ?>
                                         <br><span style='color:green;'><b>Address :</b></span> <?php echo $ph['address']; ?>
                                         <!-- <br><span style='color:green;'><b>GST No :</b></span> <?php echo $ph['gst']; ?>-->
                                    
                                  <?php      } ?>
                              	
										      
										      
										  </td>
										
                                    </tr>
                                    
                                    
                                </table>
								<br />
                               
                                <div class="table-responsive" style="padding-left:10px; padding-right:10px;">
                                    <table class="table table-striped table-hover table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                              
                                                <th>Product</th>
                                              
                                                  <th>Amount (<?=CURRENCY?>)</th>
                                                 
                                           
                                                <th>Total PV</th>
                                                <th>Quantity</th>
                                            
                                               
                                                  <th>Total Amount (<?=CURRENCY?>)</th>
                                               
                                              
                                            </tr>
                                        </thead>
                                        <tbody>
                                            
                                            <?php
                                            $i=1;
                                            
                                            while($data1 = mysqli_fetch_array($lfj1)){
                                                
                                            $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select bv from eshop_products where product_id='".$data1['product_id']."'"));
                                            
                                            $subtotal += $data1['p_amount'] * $data1['product_qty'];
                                            $totalpv += $nepro['bv'] * $data1['product_qty'];
                                            
                                            $dc = $data1['delivery_charge'];
                                            
                                            ?>
                                         
                                            <tr>
                                               <td><?php echo $i;?></td>
                                              
                                               
                                                <td><?php echo  $data1['product_name'];?></td>
                                                <td><?php echo  $data1['p_amount'];?></td>
                                                <td><?php echo  $nepro['bv'];?></td>
                                                <td><?php echo  $data1['product_qty'];?></td>
                                                <td><?php echo  $data1['p_amount'] * $data1['product_qty'];?></td>
                                              
                                            </tr>
                                            
                                            <?php $i++; } ?>
                                          
                                        </tbody>
                                    </table>
                                </div>
                                

                                <div class="row media-row">
                                    <div class="col-sm-8 col-xs-12" style="padding-left:20px;">
                                        <br /><h4>PAYMENT METHOD</h4>
                                        <ul class="list-unstyled">
                                            <li>
                                                <strong>Payment Mode : </strong>
                                                Online
                                            </li>
                                           <li><strong>Payment Status :</strong><?php 
                                              $paystatus = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select payment_status from customer_smartship_parcel where invoice_no='$invoice_no' limit 1"));
                                                  
                                                  if($paystatus['payment_status'] == '0'){
                                                      echo ' Unpaid';
                                                  }else{
                                                      echo ' Paid';
                                                  }
                                              ?></li>
                                              
                                              <?php if ($lfj['delivery_type']==2) { ?>
                                            <?php 
                                              $couriers=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no'"));
                                              ?>
                                            
                                            <!--  <li><strong>Tracking URL :</strong> <a href="<?php echo $couriers['track_url'];?>" target="_blank"><?php echo $couriers['track_url'];?></a></li>
                                              <li><strong>AWB :</strong> <?= !empty($couriers['awb_number'])?$couriers['awb_number']:'N/A'?></li>-->
                                              <?php } ?>
                                              
                                            <!--<li><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></li>-->
                                  <!--  <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>-->
                                         </ul>
                                    </div>
                                    <style>
                                        .invoiceAmountInfo p {
                                            border: 1px solid #ccc;
                                            margin: 0;
                                            padding: 5px 10px;
                                        }
                                        .invoiceAmountInfo p:not(:last-child){
                                            border-bottom: 0;
                                        }
                                    </style>
                                    
                                    
                                    <div class="col-md-4">
                                        <div class="text-right invoiceAmountInfo" style="padding-right:10px;padding-top:10px;">
                                            <p>Total PV :- <?php echo $totalpv;?></p>
                                             <p>Sub total :- <?php echo CURRENCY.' '.number_format($subtotal,2);?></p>
                                             <p>Tax :- <?php echo CURRENCY.' '.number_format($subtotal * 7 / 100,2);?></p>
                                             <p>Delivery Charge :- <?php echo CURRENCY.' '.number_format($dc,2);?></p>
                                            <!--<p>Total Amount :- <?php echo CURRENCY.' '.number_format($grandtotal + $discount,2);?></p>-->
                                             
                                            <!-- <p>Discount :- <?php echo CURRENCY.' '.number_format($discount,2);?></p>-->
                                             <p>GRAND TOTAL :- <strong><?php echo CURRENCY.' '.number_format($grandtotal ,2);?></strong></p>
                                        </div>
                                    </div>
                                </div>
                                
                                
                                
                                  
                                
                                
                                <!--<br>-->
                                <!--	<div class="row">-->
                                <!--        <div class="col-sm-6 col-xs-12"></div>-->
                                <!--        <div class="col-sm-6 col-xs-12"><string>Amount in words :.</string></div>-->
                                <!--    </div>-->
                                
                             
                            
                                <div class="row" style="margin-top:20px;">
                                    <!--<div class="col-sm-8 col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                       <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Package once sold will not be taken back.</p>
                                       <p class="p-0">2. Subject to 'Darbhanga' Jurisdiction only.</p>
                                    </div>-->
                               
                                    <div class="col-sm-4 col-xs-12" style="float: right;">
                                        <h3 style="height:30px;border-bottom:1px solid #000;" class="sign">Receiver's Signature :</h3>
                                        <h5 style="" class="text-right"><strong>For <?=WEBSITE?></strong></h5>
                                        <h5 style="padding:0 10px;" class="text-right mb-0"><strong>Authorised Signatory</strong></h5>
                                    </div>
                                    <div class="col-sm-12 col-xs-12" style="margin-top:20px;">
                                        <p class="p-0 text-center">This is Computer Generated Invoice, Signature not Required.</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-12 col-xs-12">
                                        <div class="pull-left">
                                            <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" style="float:right;" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>
                                        </div>
                                        <div class="pull-right">
                                        </div>
                                    </div>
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