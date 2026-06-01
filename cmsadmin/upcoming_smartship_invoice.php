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

   require_once '../stripe/vendor/autoload.php'; 
  
 $userid=$_GET['userid'];

    $lfj1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from upcoming_smartship_parcel where user_id='$userid' order by id desc limit 1");
    
    $totalpur=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select total_amtt,user_id,date from upcoming_smartship_parcel where user_id='$userid' ORDER BY id desc LIMIT 1"));
  
    $subscription1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select stripe_subscription_id,stripe_customer_id,paid_amount,discount from upcoming_user_smartship where user_id='$userid' ORDER BY id desc LIMIT 1"));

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
 $userid=$_GET['userid'];

    $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address_package where userid='$userid' ORDER BY id desc LIMIT 1"));
    
    $smart_add=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from upcoming_smartship_shipping_billing_address where userid='$userid' ORDER BY id desc LIMIT 1"));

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
            <h3 class="m-b-less">Dashboard </h3>
            <!--<span class="sub-title">Welcome to Static Table</span>-->
            <?php include("top-menu1.php");?>
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">
                     <div class="panel invoice">
                            <div class="panel-body" id="printablediv">
								<table class="noborder">
									<tr>
										<td style="width:43.33%;padding-left:10px; ">
											<div class="invoice-logo">
												<img src="images/logo.png" alt="" style="width:180px" />
											</div>
										</td >
										<td style="width:33.33%; "><h3>SALES INVOICE</h3>
				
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
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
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
                                           <li><strong>Payment Status :</strong>Unpaid</li>
                                              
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
                                            <p>Total Amount :- <?php echo CURRENCY.' '.number_format($grandtotal + $discount,2);?></p>
                                             
                                             <p>Discount :- <?php echo CURRENCY.' '.number_format($discount,2);?></p>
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
                                            <a href="create-smartship.php?subs=<?= $subscriptionId ?>" class="btn btn-primary hidden-print" style="float:right; margin-right : 10px" ><span  aria-hidden="true"></span> Edit Smartship</a>
                                            <a href="update-smartship-status.php?subs=<?= $subscriptionId ?>" class="btn btn-primary hidden-print" style="float:right; margin-right : 10px" onclick="return confirm('Are you sure you want to delete?');"><span  aria-hidden="true"></span> Delete Smartship</a>
                                        </div>
                                        <div class="pull-right">
                                        </div>
                                    </div>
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