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
$lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from request_amount_detail where invoice_no='$invoice_no'"));
$ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$lfj['pin_no']."'"));
$userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));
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
                <form id="form1">
                    <div class="total_invoice" id="printablediv">
                        <div class="panel invoice">
                            <div class="panel-body" >
                                <div class="row text-center"><p style="color:red;"><b><?php echo @$_GET['msg']; ?></b></p> </div>
                                <div class="row">
                                    <div class="col-xs-4">
                                        <div class="invoice-logo"><img src="../dashboard/images/final_logo.png" alt="" width="120" /></div>
                                    </div>
                                    <div class="col-xs-4"><h1>INVOICE</h1></div>
                             
                                    <div class="col-xs-4">
                                        <div class="total-purchase">Total Purchase</div>
                                        <div class="zack">USD <?php echo number_format($lfj['net_amount'],2);?>
                                        </div> 
                                    </div>
                                </div>
                                <br/>
                                <br/>
                                <br/>
                                <div class="row">
                                    <div class="col-xs-4"> 
                                        <address>
                                               <?php if ($lfj['stock_point_id']!='') { ?>
                                            <strong>STOCK POINT OFFICE ADDRESS</strong>
                                            <br> Stock Point Id :<?php echo $lfj['stock_point_id'];?><br> 
                                        <?php  $prss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id ='".$lfj['stock_point_id']."'"));   ?>
                                        <?php echo $prss['address'];?>
                                    <?php }else{ ?>
                                      <h4 style="color:#c08c00; font-size:15px; font-weight:600;padding-bottom:10px;"><?=WEBSITE?></h4>
                                         <p >Company Corporate  Office : <br>

                                        <p class="mb-0">Company Address :  Av. D. João II, N.º 50 - 4º piso
Ed. Mar Vermelho - Parque das Nações
1990-095 Lisboa, Portugal</p>
                                       <!-- <p>Ph no : 011- 41048817</p>
										      <p>GST IN : 07ABICS5789AIZ2</p>
										      <p>CIN : U51902DL2022PTC398927</p>-->
                                    <?php } ?>
                                        </address>
                                    </div>
                                    <div class="col-xs-4">
                                        
                                        <?php  
                                        $user_id=$_GET['user_id'];
                                        ?>
                                        <strong>Billed TO</strong>
                             
                                            <?php
										       $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$user_id."'"));
										     
										        if($details['state']=='Delhi'){
										      ?>
										   <!--   <hr>-->
										   <!--  <p class="mb-0"><strong>Branch office</strong></p>-->
										      
										      <p class="mb-0">Company Name : <?=WEBSITE?></p>
										     <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										     <!-- <p class="mb-0">Ph no : 011- 41048817</p>
										      <p class="mb-0">GST IN : 07ABICS5789AIZ2</p>
										      <p class="mb-0">CIN : U51902DL2022PTC398927</p>-->
										      
										      <?php }elseif($details['state']=='Uttar Pradesh'){ ?>
										    <!-- <p class="mb-0"><strong>Branch office</strong></p>-->
										      
										      <p class="mb-0">Company Name : <?=WEBSITE?></p>
										      
										     <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										    <!--  <p class="mb-0">State :- Uttar Pradesh</p>
										      <p class="mb-0">GSTIN :- 09ABICS5789A1ZY</p>-->
										          
										  <?php  }elseif($details['state']=='Bihar'){ ?>
										 <!--  <p class="mb-0"><strong>Branch office</strong></p>-->
										      
										      <p class="mb-0">Company Name : <?=WEBSITE?></p>
										      
										    <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										    <!--  <p class="mb-0">State :- Bihar</p>
										      <p class="mb-0">GSTIN :- 10ABICS5789A1ZF</p>-->
										          
										  <?php  }elseif($details['state']=='Jharkhand'){ ?>
										       <!--<p class="mb-0"><strong>Branch office</strong></p>-->
										      
										      <p class="mb-0">Company Name : <?=WEBSITE?></p>
										     <p class="mb-0">Company Address : Ward No.-45, Near R S Tank, Laheriasarai,Darbhanga, Bihar- 846001, INDIA</p>
										     <!-- <p class="mb-0">State :- Jharkhand</p>
										      <p class="mb-0">GSTIN :- 20ABICS5789A1ZE</p>-->
										          
										  <?php  }else{} ?>
										      
										<?php
										$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where user_id='$user_id'"));
										?>
										<strong>Shipped To</strong>
                                 <br/><span><?php echo $f['first_name']." ".$f['last_name'];?></span>
                                <br/><span><?php echo $f['address'];?></span>
                                <br/><span><?php echo $f['city'];?>, <?php echo $f['state'];?></span>
                                <br/><span><?php echo $f['zipcode'];?>,
                                   <br/><span>Email: <?php echo $f['email'];?></span>
                                <br/><span>Tel: <?php echo $f['telephone'];?></span>      
										  
                                
                                    </div>
                                    <div class="col-xs-4 inv-info">
                                        <strong>INVOICE INFO</strong>
                                            <br/> <span> Invoice Number : <?php echo $lfj['invoice_no'];?></span>
                                            <br/><span> Invoice Date :  <?php echo $lfj['payment_date'];?></span>
                                            <br/><span> Stockist ID :  <?php echo $f['user_id'];?></span>
                                      
                                          
                                    </div>
                                </div>
                                <br/>
                                <br/>
                                <br/>

                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <!--<th>IMAGE</th>-->
                                            <th>ITEM</th>
                                            <th>HSN CODE</th>
                                            <!--<th>PRODUCT TYPE</th>-->
                                           <!--  <th>MRP</th> -->
                                            <th>UNIT PRICE</th>
                                               <th>QUANTITY</th>
                                          <!--   <th>GST AMOUNT</th>-->
                                           <!--  <th>GST</th>
                                            <th>PV</th> -->
                                         
                                            
                                          <!-- <th>AMOUNT</th>-->
                                            <th>TOTAL AMOUNT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                        $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from request_purchase_detail where invoice_no='$invoice_no'");
                                        $i=0;
                                        $subtotal = 0;
                                        $discount = 0;
                                        while($data=mysqli_fetch_array($query)){
                                           $i++;
                                           
                                           $gst = $data['gst_percent'];
                                                
                                                $netamount=$data['price'];
                                                 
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
                                                
                                               $img=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$data['p_id']."'"));
                                    ?>
                                        <tr>
                                            <td><?php echo $i;?></td>
                                            <!--<td><img src="<?php echo SITE_URL."cmsadmin/product_images/".$img['actual_image']; ?>" height="100px" width="100px"/></td>-->
                                            <td><?php echo  $data['product_name'];?></td>
                                            <td><?php echo  $img['product_code'];?></td>
                                          
                                       <td><?php echo number_format($netamount,2);?></td>
                                           <td><?php echo $data['quantity'];?></td>
                                       
                                    <!--    <td><?php echo ($gst_amount*$data['quantity']).'('.$data['gst_percent'].'%)';?></td>-->
                                            
                                           <!--  <td><?php echo number_format($unit_amount*$data['quantity'],2);?></td>-->
                                          <!--  <td><?php echo  $data['pv'];?></td> -->
                                          
                                          
                                              <td><?php echo number_format($un,2);?></td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>
                                <br/>
                                <br/>

                                <div class="row">
                                    <div class="col-xs-8">
                                       
                                      <ul class="list-unstyled">
                                            <li>
                                                  <strong>Payment Mode :</strong>
                                                <?php echo $lfj['payment_mode'];?>
               
                                            </li>
                                             <li>
                                                  <strong>Consignment Number :</strong>
                                                <?php echo $lfj['dtdcno'];?>
               
                                            </li>
                                            
                                           
                                              
                                    <li><strong>Delivery Status :</strong><?php if($lfj['delst']==0){ echo 'Pending';} if($lfj['delst']==1){ echo 'Dispatched';} if($lfj['delst']==2){ echo 'Delivered'; }?></li>
                                         </ul>
                                    </div>      
                                    <div class="col-xs-4">
                                        <table class="table table-hover">
                                            <tbody>
                                                <tr>
                                                    <td>Sub Total</td>
                                                    <td><?php //echo CURRENCY.number_format($subtotal,2);?>
                                                    <?php 
                                                    //$subtotal = $subtotal - $discount;
                                                    echo number_format($lfj['net_amount'],2);?>
                                                    </td>
                                                </tr>
                                                
                                               <!-- <tr>
                                                    <td>Total GST Amount </td>
                                                    <td><?php echo CURRENCY.number_format($product_gst,2);?></td>
                                                </tr>-->
                                                
                                              <!-- <tr>
                                                    <td>Total IGST Amount </td>
                                                    <td><?php echo CURRENCY.number_format($product_gst,2);?></td>
                                                </tr>-->
                                                
                                        <?php
                                        $user_id=$_GET['user_id'];
                                        $f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where user_id='$user_id'"));
                                                 
                                                    if(($f['state']=='Delhi' || $f['state']=='New Delhi')){
                                                        
                                                        $cgst=$product_gst/2;
                                                        $sgst=$product_gst/2;
                                                ?>
                                              <!--  <tr>
                                                    <td>Total CGST Amount </td>
                                                    <td><?php echo CURRENCY.number_format($product_gst/2,2);?></td>
                                                </tr>
                                                  <tr>
                                                    <td>Total SGST Amount </td>
                                                    <td><?php echo CURRENCY.number_format($product_gst/2,2);?></td>
                                                </tr>-->
                                               
                                                <?php }else{
                                                
                                                ?>
                                                
                                               <!--  <tr>
                                                    <td>Total IGST Amount </td>
                                                    <td><?php echo CURRENCY.number_format($product_gst,2);?></td>
                                                </tr>-->
                                                  
                                                
                                                <?php }?>
                                              
                                                <tr>
                                                    <td>
                                                        <strong>GRAND TOTAL</strong>
                                                    </td>
                                                    <td><strong><?php 
                                                    //$subtotal = $subtotal - $discount;
                                                    echo number_format($lfj['net_amount'],2);?></strong></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="row">
                                   <div class="col-sm-8 col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                        <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Goods once sold will not be taken back.</p>
                                        <!--<p class="p-0">2. Subject to 'Delhi' Jurisdiction only.</p>-->
                                    </div>
                               
                                    <div class="col-sm-4 col-xs-12">
                                        <h3 style="height:40px;border-bottom:1px solid #000;padding:0 10px;">Receiver's Signature :</h3>
                                        <h5 style="padding:0 12px;" class="text-right"><strong>For <?=WEBSITE?></strong></h5>
                                        <h5 style="padding:0 10px;" class="text-right mb-0"><strong>Authorised Signatory</strong></h5>
                                    </div>
                                    <div class="col-sm-12 col-xs-12" style="margin-top:20px;">
                                        <p class="p-0 text-center">This is Computer Generated Invoice, Signature not Required.</p>
                                    </div>
                                        
                                        
                                </div><br/><br/>
                               
                                <div class="row">
                                    <div class="col-xs-12">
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
                </form>
              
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