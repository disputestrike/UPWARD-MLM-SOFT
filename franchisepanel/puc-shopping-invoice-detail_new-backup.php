<?php 
error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors','Off');
@ini_set('error_reporting',0);
ob_start();
include("header.php");

$checkid=$_GET['id'];
$invoice_no=$_GET['inv'];
//$lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoice_no' AND purchase_type='1' "));
$lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoice_no'"));

 $total_voucher = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select voucher from amount_detail WHERE user_id='".$lfj['user_id']."' and invoice_no='$invoice_no' and voucher!=''"));        
 $voucher_all=$total_voucher['voucher']; 

 $track=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoice_no' "));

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
 
 if($poc_product_qty>=$product_qty) {
     
    mysqli_query($GLOBALS["___mysqli_ston"], "update poc_product set qty=(qty-$product_qty) where puc='$userid' and product_id='$product_id'");
    mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_purchase_detail set status='1' where invoice_no='$invoiceno' and pd_id='$pid'");

 }else{
    
    header("location:puc-shopping-invoice-detail_new.php?inv=".$invoice_no."&pro_name=".$product_name."&msg=Stock Not Available!");
    exit;
     
 }

    header("location:puc-shopping-invoice-detail_new.php?inv=".$invoice_no."&pro_name=".$product_name."&msg=Status Updated!");
    exit;
}else{
  
    header("location:puc-shopping-invoice-detail_new.php?inv=".$invoice_no."&msg=Status Not Updated!");
    exit;
}
      
      
    }
}


?><!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
       <?php include("title.php");?>
    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Fonts -->
    <link href='http://fonts.googleapis.com/css?family=Ubuntu:300,400,700' rel='stylesheet' type='text/css'>

    <link href="css/style.css" rel="stylesheet" type="text/css">

    <!-- Style CSS -->
    <!-- <link href="css/style.css" rel="stylesheet"> -->

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->

    <script type="text/javascript">
        function PrintDiv() {
            var contents = document.getElementById("dvContents").innerHTML;
            var frame1 = document.createElement('iframe');
            frame1.name = "frame1";
            frame1.style.position = "absolute";
            frame1.style.top = "-1000000px";
            document.body.appendChild(frame1);
            var frameDoc = frame1.contentWindow ? frame1.contentWindow : frame1.contentDocument.document ? frame1.contentDocument.document : frame1.contentDocument;
            frameDoc.document.open();
            frameDoc.document.write('<html><head><title>DIV Contents</title>');
            frameDoc.document.write('</head><body>');
            frameDoc.document.write(contents);
            frameDoc.document.write('</body></html>');
            frameDoc.document.close();
            setTimeout(function () {
                window.frames["frame1"].focus();
                window.frames["frame1"].print();
                document.body.removeChild(frame1);
            }, 500);
            return false;
        }
    </script>
  </head>

  <body class="">
    <div class="animsition">  
    
     <?php include("sidebar.php");?>
     

      <main id="playground">

            
       
         <?php include("top.php");?>

       


        <!-- PAGE TITLE -->
        <div id="print">
        <section id="page-title" class="row">

          <div class="col-md-8">
            <h1>Summary / Payment</h1>
          
          </div>

          <div class="col-md-4">

            <ol class="breadcrumb pull-right no-margin-bottom">
              <li><a href="#">Home</a></li>
              <li><a href="#">Summary / Payment</a></li>
            </ol>

          </div>
        </section> <!-- / PAGE TITLE -->

        <div class="container-fluid">
          <div class="row">
       
   <style>
       .amount {
            background: #282a3c none repeat scroll 0 0;
            color: #fff;
            font-family: "Abel",sans-serif;
            font-size: 18px;
             padding: 10px 30px; 
        }
        .modal-dialog {
          display: inline-block;
          text-align: left;
          vertical-align: middle;
        }
        .modal-dialog {
            top: 40%;
            left: 22%;
        }

   </style>        

            <div class="col-md-12 margin-bottom-30">
              
        <section class="row" id="page-title">

            <div class="panel invoice">
                            <div class="panel-body" id="printablediv">
                                <div class="row amount">
                                    <div class="col-xs-4 col-xs-12">
                                        
                                         <div class="invoice-logo">
                                            <img src="../dashboard/images/logo.png" alt="" width="120" />
                                        </div>    
                                         <div class="total-purchase hidden-xs" style="color:#c08c00;">Total Purchase</div>
                                         <div class=""><?=CURRENCY?> <?php echo number_format($lfj['net_amount'],2);?></div>
                               
                                    </div>

                                    <div class="col-xs-4 col-xs-12">
                                         <h3 style="color:#c08c00; font-weight:600;">TAX INVOICE</h3>
                                         <h4 style="color:#c08c00; font-size:15px; font-weight:600;padding-bottom:10px;"><?=WEBSITE?></h4>
                                         <p >Company Corporate  Office : <br>

                                        <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
                                    <!--    <p>Ph no : 011- 41048817</p>
										      <p>GST IN : 07ABICS5789AIZ2</p>
										      <p>CIN : U51902DL2022PTC398927</p>-->
                                        </p>
                                    </div>
                                    <div class="col-xs-4 col-xs-12" >
                                        
                                         <?php  /*if ($lfj['payment_mode2']=='Self Pickup'){ ?>
<br>
            <p><b>Branch Office</b> :     
                                           
                                           
                                            
                                        <?php  $prss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id ='".$lfj['puc']."'"));
$prss1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id ='".$prss['stock_point']."'"));
                                           ?>
                                         <?php echo $prss1['address'];?><br>
                                         City:<?php echo $prss1['city'];?>,State:<?php echo $prss1['state'];?><br>
                                          Phone: <?php echo $prss1['telephone'];?>
                                   </p>
            <h4>GSTIN : <?php echo $prss1['gst'];?></h4>
             <?php }*/ ?>   
             
                      <!--  <p><b>Branch Office</b> :
                                     <?php if($lfj['puc']!=''){ ?>
                                          <br><span style='color:green;'><b>Stockist Id :</b></span> <?php echo $lfj['puc'];?>
                                          <?php    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));

                                          ?>
                                         <br><span style='color:green;'><b>Stockist Name :</b></span> <?php echo $ph['first_name']." ".$ph['last_name']; ?>
                                         <br><span style='color:green;'><b>Address :</b></span> <?php echo $ph['address']; ?>
                                          <br><span style='color:green;'><b>GST No :</b></span> <?php echo $ph['gst']; ?>

                                      
                                       <?php     } ?></p>-->
                                       
                                        <?php if($lfj['delivery_type']=='1' && $lfj['puc']!=''){
										      
										       $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										     
										        if($details['state']=='Delhi'){
										      ?>
										     <!-- <hr>-->
										      <p class="mb-0"><strong>Branch office</strong></p>
										      
										     <span style='color:green;'>Company Name : <?=WEBSITE?></span>
										    <p class="mb-0">Company Address : Avenidad d. joáo 11, 5th floor, dificio mar vermelho, parque das nacóes, lisbon 1990-095</p>
										    <!-- <span style='color:green;'>Ph no : 011- 41048817</span>
										     <span style='color:green;'>GST IN : 07ABICS5789AIZ2</span>
										      <span style='color:green;'>CIN : U51902DL2022PTC398927</span>-->
										      
										      <?php }elseif($details['state']=='Uttar Pradesh'){ ?>
										     <span style='color:green;'><strong>Branch office</strong></span>
										          <p class="mb-0">Company Name : <?=WEBSITE?></p>
										       <p class="mb-0">Company Address : avenidad d. joáo 11, 5th floor, dificio mar vermelho, parque das nacóes, lisbon 1990-095</p>
										    <!-- <span style='color:green;'>State :- Uttar Pradesh</span><br>
										    <span style='color:green;'>GSTIN :- 09ABICS5789A1ZY</span>-->
										          
										  <?php  }elseif($details['state']=='Bihar'){ ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										           <p class="mb-0">Company Name : <?=WEBSITE?></p>
										      <p class="mb-0">Company Address : avenidad d. joáo 11, 5th floor, dificio mar vermelho, parque das nacóes, lisbon 1990-095</p>
										     <!-- <p class="mb-0">State :- Bihar</p>
										      <p class="mb-0">GSTIN :- 10ABICS5789A1ZF</p>-->
										          
										  <?php  }elseif($details['state']=='Jharkhand'){ ?>
										      <p class="mb-0"><strong>Branch office</strong></p>
										           <p class="mb-0">Company Name : <?=WEBSITE?></p>
										       <p class="mb-0">Company Address : avenidad d. joáo 11, 5th floor, dificio mar vermelho, parque das nacóes, lisbon 1990-095</p>
										      <!--<p class="mb-0">State :- Jharkhand</p>
										      <p class="mb-0">GSTIN :- 20ABICS5789A1ZE</p>-->
										          
										  <?php  }else{}
										      
										      
										      }?>
                                       
                                       
                                       
                                    </div>
                                </div>
                                <?php if($_GET['msg']!=''){ ?>
                                <br>
                                  <div class="row">
                                    <div class="col-xs-12 col-xs-12"><span style="float:right;color:red;"><?php echo $_GET['pro_name'].' '.$_GET['msg'];?></span></div>
                                </div>  
                             <?php     }?>
                                
                                
                                <br/>
                                
                                <div class="row">
                                    <div class="col-xs-4 col-xs-12">
                                          <address>
                                           
                                        	<?php if($lfj['delivery_type']=='2'){ ?> 
										
										<strong>Billed to :</strong>
									 <br/>	<span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>
									 <br/>	<span><?php echo $userdeailss['Line1'];?></span>
									 <br/>	<span><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span>
									 <br/>	<span><?php echo $userdeailss['Pincode'];?></span>
									 <br/>	<span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>
											 <br/>	<br/>		
											<strong>Shipped to :</strong>
									 <br/>			<span><?php echo $userdeailss['FirstNameB']." ".$userdeailss['LastNameB'];?></span>
									 <br/>		<span><?php echo $userdeailss['Line1B'];?></span>
									 <br/>		<span><?php echo $userdeailss['CityB'];?> <?php echo $userdeailss['stateB'];?>, <?php echo $userdeailss['CountryB'];?></span>
									 <br/>		<span><?php echo $userdeailss['PinCodeB'];?></span>
										 <br/>	<span>Tel: <?php echo $userdeailss['MobileNumberB'];?></span>
										
											<!--<p class="mb-0"><strong>Place of Supply : <?php echo $userdeailss['CityB'];?></strong></p>-->
											
                               <?php }else{ ?>
											<strong>Billed to :</strong>
										 <br/>	<span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>
										 <br/>	<span><?php echo $userdeailss['Line1'];?></span>
										 <br/>	<span><?php echo $userdeailss['City'];?> <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span>
										 <br/>	<span><?php echo $userdeailss['Pincode'];?></span>
										 <br/>	<span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>
										 
										 	
										<?php
										$ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$lfj['puc']."'"));
										?>
										
										
										 <br/>	<span><strong>Place of Supply : <?php echo $ph['state'];?></strong></span>
                                <?php } ?>   
                                      
                                
                                        </address>
                                    </div>
                                    <!--<div class="col-xs-4 col-xs-12">
                                        <strong>
                                            Shipped to :
                                        </strong>
                                        <br/><span><?php echo $userdeailss['FirstName']." ".$userdeailss['LastName'];?></span>
                                        <br/><span><?php echo $userdeailss['Line1'];?></span>
                                        <br/><span><?php echo $userdeailss['Line2'];?></span>
                                <br/><span><?php echo $userdeailss['City'];?>, <?php echo $userdeailss['state'];?>, <?php echo $userdeailss['Country'];?></span>
                                <br/><span><?php echo $userdeailss['Pincode'];?>
                                <br/><span><?php echo $userdeailss['Landmark'];?></span>
                                <br/><span>Tel: <?php echo $userdeailss['MobileNumber'];?></span>
                                    </div>-->
                                    <div class="col-xs-4 col-xs-12 inv-info">
                                        <strong>INVOICE INFO</strong>
                                        <br/> <span> Invoice Number : </span>  <?php echo $lfj['invoice_no'];?>
                                        <br/><span> Invoice Date : </span> <?php echo $lfj['purchase_date'];?>
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                        <br/><span> User ID : </span> <?php echo $lfj['user_id'];?>
                                     <!--   <p class="mb-0">GST Number : 07ABICS5789A1Z2</p>-->
                                       <!-- <br><span>Bank Ref No :</span> --><?php //echo !empty($ref['imps'])?$ref['imps']:'N/A';?>

                                        
                                        
                                    </div>
                                </div>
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
                                                  <th>Total RSV</th>
                                          <!--     <th>Total <?php if($lfj['buy_type']=='Repurchase'){ echo "BV";}else{ echo "PV";}?></th>-->
                                                        <!-- <th>Total Tax</th> -->
                                              <!-- <th>GST Amount</th>-->
                                               <!-- <th>Amount</th>-->
                                               
                                                  <th>Total Amount(<?=CURRENCY?>)</th>
                                                <!--<th>COLOR</th>-->
                                                <!--<th>SIZE</th>-->
                                              
                                                <!--   <th class="hidden-xs">DESCRIPTION</th> -->
                                                
                                                <!--<th>GP</th>-->
                                             <!--    <th>DISCOUNT</th> -->
                                             
                                             <th>Delivery Status</th>
                                             
                                              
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
                                               
                                <td>
                                 <?php 
                                     if($data['status']=='0'){ ?>

                                     <div data-toggle="modal" data-target="#mydeltype<?php echo $data['pd_id'];?>" class="btn btn-success" >Delivery Status</div>
<div class="modal fade" id="mydeltype<?php echo $data['pd_id'];?>" role="dialog">
    <div class="modal-dialog">
    
      <!-- Modal content-->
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
          <!-- <button type="button" class="btn btn-primary" data-dismiss="modal">Submit</button> -->
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
    <!--   <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>-->
     
      
    </div>
  </div>


                                      
                                      <?php }else{ ?>
                                       <span style='color:green;'>Delivered</span>      
                                      <?php } ?>
                                         
                                 </td>
                                               
                                            
                                            </tr>
                                            
                                                                                        <?php }?>

									
                                        </tbody>
                                    </table>
                                </div>
                                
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
                                              
                                              <?php if ($lfj['delivery_type']==2) { ?>
                                              <li><strong>Tracking Number. :</strong><?= !empty($track['awb_number'])?$track['awb_number']:'N/A'?></li>
                                              <?php } ?>
                                           <!-- <li><strong>Consignment No. :</strong><?= !empty($lfj['dtdcno'])?$lfj['dtdcno']:'N/A'?></li>-->
                                    <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>
                                         </ul>
                                    </div>
                                    
                                     <div class="col-md-4">
                                        <!--<div class="text-right invoiceAmountInfo" style="padding-right:10px;padding-top:10px;">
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
                                              <p>IGST :- <?php echo CURRENCY.number_format($product_gst/2,2);?></p>
                                              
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
                                        
                                             <p>GST :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                         
                                             <?php  if ($lfj['delivery_charge']!='') { ?>
                                               <p>Shipping :-<?php echo CURRENCY.number_format($lfj['delivery_charge'],2);?></p>
                                              
                                              <?php } ?>
                                            
                              <?php }else{ 
                                 $cgst=$product_gst/2;
                                 $sgst=$product_gst/2;
                              
                              ?>
                               <p>GST :- <?php echo CURRENCY.number_format($product_gst,2);?></p>
                                            <!-- <p>CGST :- <?php echo CURRENCY.number_format($cgst,2);?></p>-->
                                            <!-- <p>SGST :- <?php echo CURRENCY.number_format($sgst,2);?></p>-->
                                              
                                             
                                           
                                            <?php } ?>
                                             <p>GRAND TOTAL :- <strong><?php echo CURRENCY.number_format($lfj['total_amount'],2);?></strong></p>
                                        </div>
                                        
                                    </div>
                                </div>
                                
                                
								   <?php if($voucher_all>0){?>
                                <!-- <div class="row">
                                    <div class="col-sm-12 col-xs-12">
                                        <center><strong style="font-weight:700">SUCCESS PTH HOLIDAY VOUCHER NUMBER : <?php echo $voucher_all;?></strong></center>
                                    </div>
                                  </div>-->
                                <?php } ?>
                                
                                 <div class="row" style="margin-top:20px;margin-bottom: 50px;">
                                    <div class="col-sm-8 col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                        <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Goods once sold will not be taken back.</p>
                                       <!-- <p class="p-0">2. Subject to 'Delhi' Jurisdiction only.</p>-->
                                    </div>
                               
                                    <div class="col-sm-4 col-xs-12">
                                        <h3 style="height:40px;border-bottom:1px solid #000;padding:0 10px;">Receiver's Signature :</h3>
                                        <h5 style="padding:0 12px;" class="text-right"><strong>For <?=WEBSITE?></strong></h5>
                                        <h5 style="padding:0 10px;" class="text-right mb-0"><strong>Authorised Signatory</strong></h5>
                                    </div>
                                    <div class="col-sm-12 col-xs-12" style="margin-top:20px;">
                                        <p class="p-0 text-center">This is Computer Generated Invoice, Signature not Required.</p>
                                    </div>
                                </div>

                                <br/><br/>
                      
                               <!-- <div class="row">
                                    <div class="col-xs-12 col-xs-12">
                                        <div class="pull-left">
                                            <a href="javascript:void(0);" class="btn btn-primary hidden-print" id="print" style="float:right;" onclick="javascript:printDiv('printablediv')" target="_blank"><span  aria-hidden="true"></span> Print</a>
                                        </div>
                                        <div class="pull-right">

                                            <?php if($lfj['delst']=='0'){ ?>

                                               <?php if($yes==0){ ?>

                                         
                                              <a href="order-confirm.php?id=<?php echo $lfj['am_id'];?>&inv=<?php echo $lfj['invoice_no'];?>"   class='btn btn-primary'>Confirm</a>

                                          <?php } ?>

                                              <a href="update-status2.php?id=<?php echo $lfj['am_id'];?>&inv=<?php echo $lfj['invoice_no'];?>"   class='btn btn-danger'>Deny</a>

                                          <?php   } ?> 

                                        </div>
                                    </div>
                                </div>-->
                            </div>
                        </div>

    </section>
            

            </div>
      
      

          </div> <!-- / row -->

        </div> <!-- / container-fluid -->

        </div>




     <?php include("footer.php");?>


    </main> <!-- /playground -->


    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->
     <?php include("rightside-panel.php");?>
    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->

    <div class="scroll-top">
      <i class="ti-angle-up"></i>
    </div>
  </div> <!-- /animsition -->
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
  <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
  <script src="js/raphael-min.js"></script>
  <script src="js/jquery-1.11.2.min.js"></script>
  <script src="js/jquery-ui.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <!-- Include all compiled plugins (below), or include individual files as needed -->
  <script src="js/jquery.animsition.min.js"></script>

  <script src="js/includes.js"></script>
  <script src="js/sugarrush.js"></script>
  </body>
</html>