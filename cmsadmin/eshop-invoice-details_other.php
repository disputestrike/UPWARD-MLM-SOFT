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
$lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoice_no' "));

    $total_voucher = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select voucher from amount_detail WHERE user_id='".$lfj['user_id']."' and invoice_no='$invoice_no' and voucher!=''"));        
   $voucher_all=$total_voucher['voucher'];    

 $track=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no' "));
 //$pack=$lfj['package'];
$ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));
//$userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM user_registration WHERE user_id ='".$lfj['user_id']."' order by user_id DESC LIMIT 1"));
$userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));

$userid=$lfj['puc'];

if(isset($_POST['btndel'])){
    $date=date('Y-m-d');
    $pid=$_POST['pid'];
    $del_type=$_POST['del_type'];
  
    $invoiceno=$_POST['invoiceno'];
    $issue_date=date("Y-m-d");

    if (!empty($pid) && !empty($del_type)){
          
 if($del_type==1){
  
 $product_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_purchase_detail` where invoice_no='$invoiceno' and pd_id='$pid'"));
 $product_id=$product_data['p_id'];
 $product_qty=$product_data['quantity'];
 $product_name=$product_data['product_name'];

 $poc_product_details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT qty FROM `poc_product` where puc='$userid' and product_id='$product_id'"));
 $poc_product_qty=$poc_product_details['qty'];
 
// echo $pid; echo "<br>"; echo $invoiceno; die;
 
 if($poc_product_qty>=$product_qty) {
     
    mysqli_query($GLOBALS["___mysqli_ston"], "update poc_product set qty=(qty-$product_qty) where puc='$userid' and product_id='$product_id'");
    mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_purchase_detail set status='1' where invoice_no='$invoiceno' and pd_id='$pid'");

 }else{
    
    header("location:eshop-invoice-details.php?invoice_no=".$invoice_no."&pro_name=".$product_name."&msg=Stock Not Available!");
    exit;
     
 }

    header("location:eshop-invoice-details.php?invoice_no=".$invoice_no."&pro_name=".$product_name."&msg=Status Updated!");
    exit;
}else{
  
    header("location:eshop-invoice-details.php?invoice_no=".$invoice_no."&msg=Status Not Updated!");
    exit;
}
      
      
    }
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
                              <!--  <div class="row">-->
                                        <div class="col-xs-4 col-xs-12">
                                        
                                        <div class="invoice-logo">
                                		    <img src="../dashboard/images/logo.png" alt="" style="width:110px" />
										</div>
                         <!--   </div>-->
                           
                                    </div>
                                        <div class="col-xs-4 col-xs-12">
                                      <h4 class="hidden-xs">TAX INVOICE [<?php if($lfj['buy_type']=='Repurchase'){ echo "Repurchase"; }else{ echo "Activation"; };?>]</h4>
                  	             
                  	                    <h4 style="text-align:left">Smart Customer Shopping Services Pvt. Ltd.</h4> 
   		      <!--                  	<p><b>Corporate Office :</b><br />-->
											<!--C-1/106, Signature Markets<br />-->
											<!--Rajnagar Extn. Ghaziabad<br />-->
											<!--UP-201017<br />-->
											<!--Phone No-8826091109<br />-->
											<!--Email- info@royalking.com<br />-->
											<!--GSTNO- 09AAECJ5931A1ZT</p>-->
          
                                   
    
                                     </div>
                                        <div class="col-xs-4 col-xs-12 ">
                                        <div class="total-purchase hidden-xs">Total Purchase</div>
                                        <div class="amount hidden-xs">Rs. <?php  echo number_format($lfj['net_amount'],2);?>
                                        </div>

                                        
                                    </div>
                                     <div class="clearfix"></div>
                                
							    <hr>
                                <div class="col-xs-4 col-xs-12">
                                    <p><strong>Corporate Office </strong></p>
								      <p class="mb-0">Company Name : Smart Customer Shopping Services Pvt. Ltd.</p>
								     <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
								     <!-- <p class="mb-0">Ph no : 011- 41048817</p>
								      <p class="mb-0">GST IN : 07ABICS5789AIZ2</p>
								      <p class="mb-0">CIN : U51902DL2022PTC398927</p>-->
                                </div>
                                    <div class="col-xs-4 col-xs-12">
                                          <address>
										      
										      <?php if($lfj['delivery_type']=='1' && $lfj['puc']!=''){
										      
										       $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										     
										        if($details['state']=='Delhi'){
										      ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										      
										      <p class="mb-0">Company Name : Smart Customer Shopping Services Pvt. Ltd.</p>
										   <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										     <!-- <p class="mb-0">Ph no : 011- 41048817</p>
										      <p class="mb-0">GST IN : 07ABICS5789AIZ2</p>
										      <p class="mb-0">CIN : U51902DL2022PTC398927</p>-->
										      
										      <?php }elseif($details['state']=='Uttar Pradesh'){ ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										      <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										    <!--  <p class="mb-0">139, Moh Chilla, J.P.Nagar, Amroha,Uttar Pradesh - 244221</p>
										      <p class="mb-0">State :- Uttar Pradesh</p>
										      <p class="mb-0">GSTIN :- 09ABICS5789A1ZY</p>-->
										          
										  <?php  }elseif($details['state']=='Bihar'){ ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										         <p class="mb-0">Company Name : Smart Customer Shopping Services Pvt. Ltd.</p>
										   <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										     <!-- <p class="mb-0">State :- Bihar</p>
										      <p class="mb-0">GSTIN :- 10ABICS5789A1ZF</p>-->
										          
										  <?php }elseif($details['state']=='Jharkhand'){ ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										           <p class="mb-0">Company Name : Smart Customer Shopping Services Pvt. Ltd.</p>
										   <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										   <!--   <p class="mb-0">State :- Jharkhand</p>
										      <p class="mb-0">GSTIN :- 20ABICS5789A1ZE</p>-->
										          
										  <?php  }else{}
										      
										      
										      }?>
										      
										     <!-- <hr>
										       <p class="mb-0"><strong>Branch office</strong></p>
										      <p class="mb-0">139, Moh Chilla, J.P.Nagar, Amroha,Uttar Pradesh - 244221</p>
										      <p class="mb-0">State :- UP</p>
										      <p class="mb-0">GSTIN :- 09ABICS5789AIZY</p>-->

                                        </address>

                                    </div>
                                    <div class="col-xs-4 col-xs-12">
                                       
										<?php if($lfj['delivery_type']=='2'){ ?> 
										
										<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
											
											<p><strong>Shipped to :</strong></p>
											<p class="mb-0"><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1B'];?></p>
											<p class="mb-0"><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></p>
											<p class="mb-0"><?php echo $userdeailss['PinCodeB'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumberB'];?></p>
										
											<!--<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['CityB'];?></strong></p>-->
											
                               <?php }else{ ?>
											<p><strong>Billed to :</strong>
											<p class="mb-0"><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Line1'];?></p>
											<p class="mb-0"><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></p>
											<p class="mb-0"><?php echo $userdeailss['Pincode'];?></p>
											<p class="mb-0">Tel: <?php echo $userdeailss['MobileNumber'];?></p>
										<?php
										$ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										?>
											<p class="mb-0"><strong>Place of Supply : <?php echo $ph['state'];?></strong></p>
                                <?php } ?>
										  
                                    </div>
                                     <div class="clearfix"></div>
                                    
                                    <div class="col-xs-4 col-xs-12 inv-info">
                                        <strong>INVOICE INFO</strong>
                                        <br/> <span> Invoice Number :</span>  <?php echo $lfj['invoice_no'];?>
                                        <br/><span> Invoice Date :</span> <?php echo $lfj['purchase_date'];?>
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                         <br/> <span>User ID :</span>  <?php echo $lfj['user_id'];?>
                                          <?php if($lfj['delivery_type']=='2'){?>
                                             <br/> <span>Stockist ID :</span>  <?php echo $lfj['puc'];?>
                                         <?php } ?>
                                         <!--<br/> <span>GST Number </span>-->  
                                         <!--<span> 06ABXFA2559G1Z3</span>-->
                                        <!--<br><span>Bank Ref No :</span> <?php echo !empty($ref['imps'])?$ref['imps']:'N/A';?>-->

                                       <?php if($lfj['delivery_type']=='1'){  //if($lfj['puc']!=''){ ?>
                                         	<p><strong><u>Pickup Point</u></strong></p>
                                       <span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?>
                                          <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));

                                          ?>
                                         <br><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?>

                                        <!--<br><span style='color:green;'><b>Receiver Id :</b></span>--> 
                                           <p class="mb-0"><span style='color:green;'><b>Stockist Phone No :</b></span> <?php echo $ph['telephone']; ?></p>
                                           <p class="mb-0"><span style='color:green;'><b>Stockist State :</b></span> <?php echo $ph['state']; ?></p>
                                            <p class="mb-0"><span style='color:green;'><b>Stockist Address :</b></span> <?php echo $ph['address']; ?></p>
                                        
                                      <?php      } ?>
                                        
                                    </div>
                                     <div class="clearfix"></div>
                                
                                    <?php if($_GET['msg']!=''){ ?>
                                <br>
                                  <div class="row">
                                    <div class="col-xs-12 col-xs-12"><span style="float:right;color:red;"><?php echo $_GET['pro_name'].' '.$_GET['msg'];?></span></div>
                                </div>  
                             <?php     }?>
                               
                                <div class="table-responsive">
                                                                   <table class="table table-striped table-hover table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                              
                                                <th>ITEM</th>
                                                     <th>HSN Code</th>
                                                 <th>SIZE</th>
                                              <!--<th>HSN Code</th>-->
                                              <!--    <th>P Code</th>-->
                                             <!--   <th>CGST</th>
                                                <th>SGST</th>
                                                <th>IGST</th>-->
                                                <th>Unit Price</th>
                                                  <th class="">Qty</th>
                                                 <th>GST Amount</th>
                                                  <th>Amount</th>
                                                   
                                             <!--    <th>Weight</th> -->
                                              <th>Total BV</th>
                                              <!-- <th>Total <?php if($lfj['buy_type']=='Repurchase'){ echo "BV";}else{ echo "PV";}?></th>-->
                                                        <!-- <th>Total Tax</th> -->
                                              <!-- <th>GST Amount</th>-->
                                               <!-- <th>Amount</th>-->
                                               
                                                  <th>Total Amount</th>
                                                <!--<th>COLOR</th>-->
                                                <!--<th>SIZE</th>-->
                                              
                                                <!--   <th class="hidden-xs">DESCRIPTION</th> -->
                                                
                                                <!--<th>GP</th>-->
                                             <!--    <th>DISCOUNT</th> -->
                                             
                                           <!--    <th>Delivery Status</th>-->
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php

                                            $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='$invoice_no'");
                                            $i=0;
                                            $subtotal = 0;
                                            $discount = 0;
                                            $product_gst=0;
                                            while($data=mysqli_fetch_array($query)){

                                                $p_id = $data['p_id'];
                                                $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$p_id'"));
                                               $i++;
                                               
                                               $discount = $discount + $data['discount'];
                                              
                                               $gst = $data['gst_percent'];
                                               
                                                //$gst_amount= $data['gst'];
                                                
                                                
                                                $netamount=$data['dp'];
                                                 
                                                $totgst=(100+$gst);
                                                
                                               // 3199÷105×100
                                                
                                               // $gst_amount=($netamount * 100 / $totgst);
                                                
                                                $unit_amount=($netamount * 100 / $totgst);
                                                
                                                $gst_amount=number_format(($netamount - $unit_amount),2);
                                             
                                                $unitprice=$netamount-$gst_amount;
                                                
                                                $totalunitprice=$unit_amount*$data['quantity'];
                                                
                                                $product_gst = $product_gst + ($gst_amount*$data['quantity']);
                                                
                                                $subtotal = $subtotal + $totalunitprice;
                                                
                                                $un=$data['net_price'];
                                                
                                            ?>
                                            <tr>
                                                <td><?php echo $i;?></td>
                                              
                                                <td><?php echo  $data['product_name'];?></td>
                                                <td><?php echo  $data1['product_code'];?></td>
                                               <td><?php echo  $data['p_size'];?></td>
                                                 <!--<td><?php echo  $data1['hsn_code'];?></td>-->
                                                 <!--    <td><?php echo  $data1['product_code'];?></td>-->
                                             <!--    <td class=""><?php echo number_format($data['price'],2);?></td> -->
                                     
                                                <!--<td class=""><?php echo number_format($data1['dp']-$gst,2);?></td>-->
                                               <td class=""><?php echo number_format($unit_amount,2);?></td>
                                                   <td class=""><?php echo $data['quantity'];?></td>
                                                  <td class=""><?php echo ($gst_amount*$data['quantity']).'('.$data['gst_percent'].'%)';?></td>
                                              <td class=""><?php echo number_format($unit_amount*$data['quantity'],2);?></td>
                                                  
                                                 <!-- <td><?php echo  $data1['weight'];?></td> -->
                                                  <td><?php echo  $data['pv'];?></td>
                                                <!--   <td><?php echo  $gst;?></td>-->
                                           <!--  <td class=""><?php echo number_format($data['net_price'],2);?></td>-->
                                          <!--    <td class=""><?php echo number_format($data['net_price'],2);?></td>-->
                                                <td class=""><?php echo number_format($un,2);?></td>
                                                <!--<td><?php echo  $data['p_color'];?></td>-->
                                             
                                             
                                               <!--  <td><?php echo  number_format($data['discount'],2);?></td> -->
                                               
                                            <!--  <td>
                                 <?php 
                                     if($data['status']=='0'){ ?>

                                     <div data-toggle="modal" data-target="#mydeltype<?php echo $data['pd_id'];?>" class="btn btn-success" >Delivery Status</div>
<div class="modal fade" id="mydeltype<?php echo $data['pd_id'];?>" role="dialog">
    <div class="modal-dialog">
    
     
      <div class="modal-content">
        <form name="fname" method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Delivery Status</h4>
        </div>
        <div class="modal-body">
        <div class="serch-wrap">
        <div class="form-wrapper cf">
          <input type="hidden" name="pid" value="<?php echo $data['pd_id'];?>">
          <input type="hidden" name="useridddd" value="<?php echo $data['user_id'];?>">
          <input type="hidden" name="invoiceno" value="<?php echo $data['invoice_no'];?>">
          <select class="form-control" name="del_type" id="test<?php echo $data['user_id'];?>" required>
              <option value="">Select delivery Status</option>
              <option value="1">Approved</option>
          </select>
        </div> 
        
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
       
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
  
     
      
    </div>
  </div>


                                      
                                      <?php }else{ ?>
                                       <span style='color:green;'>Delivered</span>      
                                      <?php } ?>
                                         
                                 </td>-->
                                 
                                            </tr>
                                            
                                                                                        <?php }?>

									
                                        </tbody>
                                    </table>

                                </div>
                                

		<div class="pd20 bgwhite">
									<div class="row">
                                    <div class="col-sm-8 col-xs-12">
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
                                              
                                              <li><strong>Consignment No. :</strong><?= !empty($track['track_url'])?$lfj['track_url']:'N/A'?></li>
                                           <!-- <li><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></li>-->
                                    <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>
                                         </ul>
                                    </div>
                                    
                                     <div class="col-md-4">
                                       <!-- <div class="text-right invoiceAmountInfo" style="padding-right:10px;padding-top:10px;">
                                            <p>Sub total :- <?php echo CURRENCY.number_format($subtotal,2);?></p>
                                            
                                            <?php
                                              
                               // if($userdeailss['state']=='Delhi' || $userdeailss['state']=='New Delhi'){
                               $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										     
							   if($details['state']==$userdeailss['state']){
                                
                                 $cgst=$product_gst/2;
                                 $sgst=$product_gst/2;
                               ?>
                                        
                                            
                                         
                                            <p>CGST :- <?php echo CURRENCY.number_format($cgst,2);?></p>
                                             <p>SGST :- <?php echo CURRENCY.number_format($sgst,2);?></p>
                                            
                              <?php }else{ ?>
                                              <p>IGST :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                              
                                              <?php  if ($lfj['delivery_charge']!='') { ?>
                                               <p>Shipping :-<?php echo CURRENCY.number_format($lfj['delivery_charge'],2);?></p>
                                              
                                              <?php } ?>
                                           
                                            <?php } ?>
                                             <p>GRAND TOTAL :- <strong><?php echo CURRENCY.number_format($lfj['total_amount'],2);?></strong></p>
                                        </div>-->
                                        
                                            <div class="text-right invoiceAmountInfo" style="padding-right:10px;padding-top:10px;">
                                            <p>Sub total :- <?php echo CURRENCY.number_format($subtotal,2);?></p>
                                            
                                            <?php
                                              
                              //  if($userdeailss['state']=='Delhi' || $userdeailss['state']=='New Delhi'){
                              
                               $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										     
							   //if($details['state']==$userdeailss['state']){
							   if(($details['state']=='Delhi' || $details['state']=='New Delhi') && $lfj['delivery_type']=='2'){
                              
                                 //$cgst=$product_gst/2;
                                // $sgst=$product_gst/2;
                               ?>
                                        
                                             <p>IGST :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                         
                                             <?php  if ($lfj['delivery_charge']!='') { ?>
                                               <p>Shipping :-<?php echo CURRENCY.number_format($lfj['delivery_charge'],2);?></p>
                                              
                                              <?php } ?>
                                            
                              <?php }else{ 
                                 $cgst=$product_gst/2;
                                 $sgst=$product_gst/2;
                              
                              ?>
                                             <p>CGST :- <?php echo CURRENCY.number_format($cgst,2);?></p>
                                             <p>SGST :- <?php echo CURRENCY.number_format($sgst,2);?></p>
                                              
                                             
                                           
                                            <?php } ?>
                                             <p>GRAND TOTAL :- <strong><?php echo CURRENCY.number_format($lfj['total_amount'],2);?></strong></p>
                                        </div>
                                        
                                        
                                    </div>

                                       
                                      
									</div>
								</div>
								
						
								  <div class="row" style="margin-top:20px;margin-bottom: 50px;">
                                    <div class="col-sm-8 col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                        <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Goods once sold will not be taken back.</p>
                                        <p class="p-0">2. Subject to 'Delhi' Jurisdiction only.</p>
                                    </div>
                               
                                    <div class="col-sm-4 col-xs-12">
                                        <h3 style="height:40px;border-bottom:1px solid #000;padding:0 10px;">Receiver's Signature :</h3>
                                        <h5 style="padding:0 12px;" class="text-right"><strong>For Smart Customer Shopping Services Pvt. Ltd.</strong></h5>
                                        <h5 style="padding:0 10px;" class="text-right mb-0"><strong>Authorised Signatory</strong></h5>
                                    </div>
                                    <div class="col-sm-12 col-xs-12" style="margin-top:20px;">
                                        <p class="p-0 text-center">This is Computer Generated Invoice, Signature not Required.</p>
                                    </div>
                                </div>
								
                    </div>
                    <br/>
								</div><br/>
                                <div class="row bgwhite">
                                    <div class="col-sm-12 col-xs-12">
                                        <div class="text-center">
                                            <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>
                                        </div><br />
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