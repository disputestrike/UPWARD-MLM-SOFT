<?php include("header.php");
$checkid=$_GET['id'];
$invoice_no=$_GET['inv'];
    $checkid=$_GET['id'];
  
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from request_amount_detail where invoice_no='$invoice_no' "));
 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php include("title.php");?>

     <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Fonts -->
    <link href='http://fonts.googleapis.com/css?family=Ubuntu:300,400,700' rel='stylesheet' type='text/css'>

    <link href="css/epoch.min.css" rel="stylesheet" type="text/css">
    <link href="css/style.css" rel="stylesheet" type="text/css">

    <!-- SugarRush CSS -->
    <!-- <link href="css/sugarrush.css" rel="stylesheet"> -->

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
  </head>

  <body class="">
    <div class="animsition">  
    
      <!-- start of LOGO CONTAINER -->
      
      <!-- end of LOGO CONTAINER -->

      <!-- - - - - - - - - - - - - -->
      <!-- start of SIDEBAR        -->
      <!-- - - - - - - - - - - - - -->
     <?php include("sidebar.php");?>
      <!-- - - - - - - - - - - - - -->
      <!-- end of SIDEBAR          -->
      <!-- - - - - - - - - - - - - -->


      <main id="playground">

            
        <!-- - - - - - - - - - - - - -->
        <!-- start of TOP NAVIGATION -->
        <!-- - - - - - - - - - - - - -->
          <?php include("top.php");?>
        <!-- - - - - - - - - - - - - -->
        <!-- end of TOP NAVIGATION   -->
        <!-- - - - - - - - - - - - - -->


        <!-- PAGE TITLE -->
        <section id="page-title" class="row">

               <div class="panel invoice">
                            <div class="panel-body" id="printablediv">
                                 <div class="row">
                                    <div class="col-xs-4">
                                        <div class="invoice-logo">  <img src="../dashboard/images/logo.png" alt="" style="width:110px" /></div>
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

                                        <span style="font-size:16px;">                    
                                      Av. D. João II, N.º 50 - 4º piso
Ed. Mar Vermelho - Parque das Nações
1990-095 Lisboa, Portugal</span>
                                        <p>Ph no : +351937352378</p>
										      
                                    <?php } ?>
                                        </address>
                                    </div>
                                    <div class="col-sm-4 col-xs-12">
                                        <strong>
                                            TO
                                        </strong>
                                         <br/><span>Company Name : <?=WEBSITE?></span>
                                        <br/><span><?php echo $f['first_name']." ".$f['last_name'];?></span>
                                <br/><span><?php echo $f['address'];?></span>
                                <br/><span><?php echo $f['city'];?>, <?php echo $f['state'];?></span>
                                <br/><span><?php echo $f['zipcode'];?>
                                   <br/><span>Email: <?php echo $f['email'];?></span>
                                <br/><span>Tel: <?php echo $f['telephone'];?></span>
                                    </div>
                                    
                                    <div class="col-sm-4 col-xs-12 inv-info">
                                       <strong>INVOICE INFO</strong>
                                       <br/> <span> Invoice Number : <?php echo $lfj['invoice_no'];?></span>
                                            <br/><span> Invoice Date :  <?php echo $lfj['payment_date'];?></span>
                                          <!--  <br/><span> Stockist ID :  <?php echo $f['user_id'];?></span>-->
                                       
                                   

                                         <?php if ($lfj['stock_point_id']!='') { ?>
                                            <br><b><span style="color: green;">Stock Point Id :</span> <?php echo $lfj['stock_point_id'];?></b>
                                        <?php } ?>

                                    </div>
                                </div>
                                <br/>
                                <br/>
                                <br/>
                                <div class="table-responsive">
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
                                           <!--  <th>GST AMOUNT</th>-->
                                             <!-- <th>AMOUNT</th>-->
                                           <!--  <th>GST</th>
                                            <th>PV</th> -->
                                            
                                            
                                          
                                            <th>TOTAL AMOUNT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                        $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from request_purchase_detail where invoice_no='$invoice_no'");
                                        $i=0;
                                      $subtotal=0;
                                        $discount = 0;
                                        while($data=mysqli_fetch_array($query)){
                                           $i++;
                                           //$subtotal = $subtotal + $data['net_price'];
                                           //$discount = $discount + $data['discount'];
                                          
                                                //$product_gst = $product_gst + $gst;
                                                
                                                //$unit_gst=($data['price'] * $gst_per / 100);
                                                
                                                //
                                                
                                              //$gst_amount= $data['gst'];
                                              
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
                                               
                                              
                                               // echo "select * from eshop_products where id='".$data['p_id']."'";die;
                                                
                                               $img=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$data['p_id']."'"));
                                    ?>
                                        <tr>
                                            <td><?php echo $i;?></td>
                                            <!--<td><img src="<?php echo SITE_URL."cmsadmin/product_images/".$img['actual_image']; ?>" height="100px" width="100px"/></td>-->
                                            <td><?php echo  $data['product_name'];?></td>
                                            <td><?php echo  $img['product_code'];?></td>
                                          
                                          <td><?php echo number_format($netamount,2);?></td>
                                         
                                             <td><?php echo $data['quantity'];?></td>
                                       
                                         <!--   <td><?php echo ($gst_amount*$data['quantity']).'('.$data['gst_percent'].'%)';?></td>-->
                                            
                                           <!--  <td class=""><?php echo number_format($unit_amount*$data['quantity'],2);?></td>-->
                                          <!--  <td><?php echo  $data['pv'];?></td> -->
                                        
                                          
                                            <td><?php echo number_format($un,2);?></td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>
                                </div>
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
                                                
                                                <!-- <tr>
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
                                    <div class="col-xs-12">
                                        <p class="p-0">Terms & Conditions</p>
                                        <p class="p-0">E.& O.E.</p>
                                        <p class="p-0">1. Goods once sold will not be taken back.</p>
                                      <!--  <p class="p-0">2. Subject to 'Delhi' Jurisdiction only.</p>-->
                                        </div>
                                </div><br/><br/>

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

  <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
  <script src="js/raphael-min.js"></script>
  <script src="js/jquery-1.11.2.min.js"></script>
  <script src="js/jquery-ui.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <!-- Include all compiled plugins (below), or include individual files as needed -->
  <script src="js/jquery.animsition.min.js"></script>
  <script src="js/d3.min.js"></script>
  <script src="js/epoch.min.js"></script>

  <script src="js/includes.js"></script>
  <script src="js/sugarrush.js"></script>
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