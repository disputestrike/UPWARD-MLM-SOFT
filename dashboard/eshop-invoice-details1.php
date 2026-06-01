<?php include("includes/header.php");
    $checkid=$_GET['id'];
    $invoice_no=$_GET['inv'];
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_autoship_detail where invoice_no='$invoice_no' "));
    
   $total_voucher = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select voucher from amount_autoship_detail WHERE user_id='".$lfj['user_id']."' and invoice_no='$invoice_no' and voucher!=''"));        
   $voucher_all=$total_voucher['voucher'];    
    
     $track=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no' "));
    
    $ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));
//  echo "select * from product_shipping_billing_address where invoiceno='$invoice_no' AND userid='".$f['user_id']."' ORDER BY id desc LIMIT 1";die();
    $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));
if (isset($_POST['cono']))
{
   $adid=$_POST['adid'];
   $dtdcno=$_POST['dtdcno'];
   $delst=$_POST['delst'];

   if (!empty($dtdcno) && !empty($delst))
   {
      $chk=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM amount_autoship_detail WHERE am_id='".$adid."' ");
      $count=mysqli_num_rows($chk);
      if ($count>0)
      {
         $upq=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_autoship_detail SET dtdcno='".$dtdcno."',delst='".$delst."' WHERE am_id='".$adid."'");
         if ($upq)
         {
            $rem=mysqli_fetch_array($chk);
             $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT telephone FROM user_registration WHERE user_id='".$rem['user_id']."'"));
             //Message Function
               //con_msg_send($delst,$dtdcno,$ph['telephone']);


            header('location:manage-order.php?msg=Information Updated Successfully');exit;
         }
         else
         {
            header('location:manage-order.php?msg=Invalid action');exit;
         }
      }
      else
      {
        header('location:manage-order.php?msg=Already Submitted');exit;
      }
   }
   else
   {
      header('location:manage-order.php?msg=Fill The Details');exit;
   }

}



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
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

      <!--   <script src="js/modernizr.min.js"></script> -->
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
            <?php  include("includes/topbar.php"); ?>
            <!-- Top Bar End -->
            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->

            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
             <?php 
                                  $data2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from payment_ proof order by created_on desc");
                                  while($data21=mysqli_fetch_array($data2)) { 
                                  
                                  $abccc = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select id from payment_ proof where user_id='".$f['user_id']."'"));
                                   
                                  ?>
            <div class="modal fade" id="pro<?php echo $abccc['id']==''?$data21['id']:$abccc['id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dixsiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Purchase Details</h4>
      </div>
      <div class="modal-body">
        <form method="POST">
            <table class="table table-bordered table-hover table-striped">
                    <tr>
                    <td><strong>Amount : </strong></td>
                    <td>
                      <input type="text" class="form-control" name="amount" placeholder="Enter Amount " value="<?php echo $data21['amount'];?>">
                    </td>
                </tr>
                <tr>
                    <td><strong>Transaction No. : </strong></td>
                    <td>
                      <input type="text" class="form-control" name="transaction_no" placeholder="Enter Transaction No." value="<?php echo $data21['transaction_no'];?>">
                    </td>
                </tr>
                <tr>
                   
                    <td><strong>Payment Proof: </strong></td>
                    <td>
                      <input type="file" name="adid" value="<?php echo $data21['am_id'];?>">
                    </td>
                </tr>
                <tr style="text-align: center;">
                    <td colspan="2"><input type="submit" name="cono" value="Submit" class="btn btn-warning"></td>
                </tr>
            
            </table>
        </form>
      </div>
    </div>
  </div>
</div>
<?php } ?>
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
										<td style="width:33.33%; "><h3>TAX INVOICE [<?php if($lfj['buy_type']=='Repurchase'){ echo "Repurchase"; }else{ echo "Activation"; };?>]</h3>
				
										</td>
										
										
											<td style=""><div class="total-purchase">Total Purchase</div>
											<div class="amount"><?=CURRENCY?> <?php echo number_format($lfj['net_amount'],2);?>
											</div>

																				
										</td>
										
										
									<!--	<td style="padding-top:10px;"><div class="total-purchase">Total Purchase</div>
											<div class="amount">Rs. <?php echo number_format($lfj['net_amount'],2);?>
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
										      
										        <p class="mb-0"><?=WEBSITE?></p>
					  <p class="mb-0">Company Name : Upward Biotechnology International</p>
										    <p class="mb-0">Company Address : 13030 Strike Gold Boulevard Frisco, TX 75035 United States</p>
										  <p class="mb-0">Ph no : +1 (469) 269-2082</p>
										     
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
											<p class="mb-0">Invoice Number : <?php echo $lfj['invoice_no'];?></p>
										
											<p class="mb-0">Invoice Date : <?php echo date("d-m-Y", strtotime($lfj['purchase_date']) );?></p>
											 
										<!--	<p class="mb-0">GST Number : 07ABICS5789A1Z2</p>-->
											<!--<span> 06ABXFA2559G1Z3</span>-->
											<p class="mb-0">
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                         User ID : <?php echo $lfj['user_id'];?></p>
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
											<p class="mb-0"><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1B'];?></p>
											<p class="mb-0"><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumberB'];?></p>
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
                                              
                                                <th>ITEM</th>
                                                   <th>HSN CODE</th>
                                              <th>SIZE</th>
                                          
                                              <!--    <th>P Code</th>-->
                                           <!--   <th>CGST</th>
                                              <th>SGST</th>
                                                <th>IGST</th> -->
                                                <th>Unit Price</th>
                                                  <th class="">Qty</th>
                                                   <th>Tax Amount</th>
                                                  <th>Amount</th>
                                                 
                                             <!--    <th>Weight</th> -->
                                           <!--  <th>Total BV</th>-->
                                             <th>Total <?php if($lfj['buy_type']=='Repurchase'){ echo "BV";}else{ echo "PV";}?></th>
                                                        <!-- <th>Total Tax</th> -->
                                                         <!--  <th>GST Amount</th>-->
                                               <!-- <th>Amount</th>-->
                                               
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
                                            $my_bv=0;
                                            $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_autoship_purchase_detail where invoice_no='$invoice_no'");
                                            $i=0;
                                            $subtotal = 0;
                                            $discount = 0;
                                            while($data=mysqli_fetch_array($query)){

                                                $p_id = $data['p_id'];
                                                $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$p_id'"));
                                               $i++;
                                               
                                               $discount = $discount + $data['discount'];
                                             
                                                $gst = $data['gst_percent'];
                                               
                                                $gst_amt=$data['price'] * $gst/100;
                                                
                                                $unit_price=$data['price'] - $gst_amt;
                                                
                                                $netamount=$unit_price*$data['quantity'];
                                                
                                                $unit_amount=($netamount * $gst/100);
                                                
                                                $product_gst = $product_gst + ($gst_amt*$data['quantity']);
                                                
                                                $subtotal = $subtotal + $netamount;
                                                
                                                $un=$data['net_price'];
                                               
                                                $my_bv=$my_bv+$data['bv'];
                                            ?>
                                            <tr>
                                               <td><?php echo $i;?></td>
                                              
                                                <td><?php echo  $data['product_name'];?></td>
                                                  <td><?php echo  $data1['product_code'];?></td>
                                         <td><?php echo  $data['p_size'];?></td>
                                              <td class=""><?php echo number_format($unit_price,2);?></td>
                                              
                                                   <td class=""><?php echo $data['quantity'];?></td>
                                                   
                                                     <td class=""><?php echo number_format($gst_amt*$data['quantity'],2).'('.$gst.'%)';?></td>
                                                     
                                              <td class=""><?php echo number_format($netamount,2);?></td>
                                                  
                                              
                                              <td><?php echo $data['bv'];?></td>
                                                <!--   <td><?php echo  $gst;?></td>-->
                                        
                                     
                                             <td class=""><?php echo number_format($un,2);?></td>
                                               
                                            
                                            </tr>
                                            
                                                                                        <?php }?>

											<tr style="display:none;">
                                                <td class="text-right" colspan="8">Subtotal</td>
                                                <td><?php echo CURRENCY.number_format($subtotal,2);?></td>
                                            </tr>
                                            
                                          
                                        <?php
                                
                               
                                if($userdeailss['state']=='Delhi' || $userdeailss['state']=='New Delhi'){
                                
                                // $cgst=$product_gst/2;
                                 //$sgst=$product_gst/2;
                               ?>
                                              <tr style="display:none;">
                                                <td class="text-right" colspan="8">CGST</td>
                                                <td><?php echo CURRENCY.number_format($cgst,2);?></td>
                                              </tr>
                                              
                                              <tr style="display:none;">
                                                <td class="text-right" colspan="8">SGST</td>
                                                <td><?php echo CURRENCY.number_format($sgst,2);?></td>
                                              </tr>          
                                      
                               <?php }else{ ?>
                                            <tr style="display:none;">
                                                <td class="text-right" colspan="8">IGST</td>
                                                <td><?php echo CURRENCY.number_format($product_gst,2);?></td>
                                              </tr>
                               <?php } ?>     
                                             <?php  if ($lfj['delivery_charge']!='') { ?>
                                                <tr style="display:none;">
                                                    <td class="text-right" colspan="8">Shipping</td>
                                                    <td><?php echo CURRENCY.number_format($lfj['delivery_charge'],2);?></td>
                                                </tr>
                                              <?php } ?>
                                               <?php  if ($lfj['delivery_date']!='' && $lfj['delst']!=2) { ?>
                                               <!-- <tr>
                                                    <td class="text-right" colspan="7">Dispatched/ Delivery Date</td>
                                                    <td><?php echo $lfj['delivery_date'];?></td>
                                                </tr>-->
                                              <?php } ?>
                                           
                                            <?php if($discount > 0){ ?>
                                           <!-- <tr>
                                                <td class="text-right" colspan="7">Discount</td>
                                                <td><?php echo CURRENCY.number_format($discount,2);?> </td>
                                            </tr>-->
                                            <?php } ?>
                                            <tr style="display:none;">
                                                <td class="text-right" colspan="8">
                                                    <strong>GRAND TOTAL</strong>
                                                </td>
                                                <td><strong><?php 
                                               
                                                echo CURRENCY.number_format($lfj['total_amount'],2);?></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                

                                <div class="row media-row">
                                    <div class="col-sm-8 col-xs-12" style="padding-left:20px;">
                                        <br /><h4>PAYMENT METHOD</h4>
                                        <ul class="list-unstyled">
                                            <li>
                                                <strong>Payment Mode :</strong>
                                                <?php echo $lfj['payment_mode'];?>
               
                                                <?php
                                              if ($lfj['payment_mode2']!='') {
                                                echo "(".$lfj['payment_mode2'].")";
                                              }

                                                ?>
                                            </li>
                                           <li><strong>Payment Status :</strong><?php if ($lfj['status']==0) {
                                               echo"Paid";
                                              }else if ($lfj['status']==2) {
                                               echo"Cancel";
                                              }else{

                                                 echo"Paid";
                                              } ?></li>
                                              
                                               <li><strong>Delivery Mode :</strong><?php if ($lfj['delivery_type']==2) {
                                               echo "By Courier";
                                              }else{

                                                 echo "By Hand";
                                              } ?></li>
                                              
                                              <?php if ($lfj['delivery_type']==2) { ?>
                                            <?php 
                                              $couriers=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no'"));
                                              ?>
                                            
                                              <li><strong>Tracking URL :</strong> <a href="<?php echo $couriers['track_url'];?>" target="_blank"><?php echo $couriers['track_url'];?></a></li>
                                              <li><strong>AWB :</strong> <?= !empty($couriers['awb_number'])?$couriers['awb_number']:'N/A'?></li>
                                              <?php } ?>
                                              
                                            <!--<li><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></li>-->
                                    <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>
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
                                            <p>Sub total :- <?php echo CURRENCY.number_format($subtotal,2);?></p>
                                            
                                              <p>Total <?php if($lfj['buy_type']=='Repurchase'){ echo "BV";}else{ echo "PV";}?> :- <?php echo $my_bv;?></p>
                                            <!--<tr>
                                                <td class="text-right" colspan="8">Total <?php if($lfj['buy_type']=='Repurchase'){ echo "RSRP";}else{ echo "SRP";}?></td>
                                                <td><?php echo $my_bv;?></td>
                                            </tr>-->
                                            
                                            <?php
                                              
                              //  if($userdeailss['state']=='Delhi' || $userdeailss['state']=='New Delhi'){
                              
                               $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										     
							   //if($details['state']==$userdeailss['state']){
							   if(($details['state']=='Delhi' || $details['state']=='New Delhi') && $lfj['delivery_type']=='2'){
                              
                                 //$cgst=$product_gst/2;
                                // $sgst=$product_gst/2;
                               ?>
                                        
                                         <p>Tax :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                         
                                             <!--<p>IGST :- <?php echo CURRENCY.number_format($product_gst,2);?></p>-->
                                         
                                             <?php  if ($lfj['delivery_charge']!='') { ?>
                                               <p>Shipping :-<?php echo CURRENCY.number_format($lfj['delivery_charge'],2);?></p>
                                              
                                              <?php } ?>
                                            
                              <?php }else{ 
                                 $cgst=$product_gst/2;
                                 $sgst=$product_gst/2;
                              
                              ?>
                                             <!--<p>CGST :- <?php echo CURRENCY.number_format($cgst,2);?></p>
                                             <p>SGST :- <?php echo CURRENCY.number_format($sgst,2);?></p>-->
                                             
                                              
                                              <p>Tax :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                           
                                            <?php } ?>
                                             <p>GRAND TOTAL :- <strong><?php echo CURRENCY.number_format($lfj['total_amount'],2);?></strong></p>
                                        </div>
                                    </div>
                                </div>
                                <br>
                                	<div class="row">
                                        <div class="col-sm-6 col-xs-12"></div>
                                        <div class="col-sm-6 col-xs-12"><string>Amount in words : <?php echo ucwords(getIndianCurrency($lfj['total_amount']));?>.</string></div>
                                    </div>
                                
                                <?php if($voucher_all>0){?>
                                 <!--<div class="row">
                                    <div class="col-sm-12 col-xs-12">
                                        <center><strong style="font-weight:700">SUCCESS PTH HOLIDAY VOUCHER NUMBER : <?php echo $voucher_all;?></strong></center>
                                    </div>
                                  </div>-->
                                <?php } ?>
                            
                                <div class="row" style="margin-top:20px;">
                                    <div class="col-sm-8 col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                        <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Goods once sold will not be taken back.</p>
                                       <!-- <p class="p-0">2. Subject to 'Darbhanga' Jurisdiction only.</p>-->
                                    </div>
                               
                                    <div class="col-sm-4 col-xs-12">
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