<?php include("includes/header.php");
   // $checkid=$_GET['id'];
    $invoice_no=$_GET['inv'];
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoice_no' "));
    unset($_SESSION['invoice']);
   // unset($_SESSION["cart_products"]);
    unset($_SESSION['ag']);
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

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
                    <div class="container">
                    <br/>
                    <!-- end row -->
                        <div class="panel invoice" style="border: 1px solid gray;">
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="invoice-logo">
                                            <img src="http://localhost/dynamic-wealth/images/logo.png" alt="" width="120" />
                                        </div>
                                    </div>
                                    <div class="col-md-4"><h3>RECEIPT</h3></div>
                                    <div class="col-md-4">
                                        <div class="total-purchase"><strong>Total Purchase</strong></div>
                                        <div class="amount">BWP : $<?php echo number_format($lfj['net_amount'],2);?>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                               
                                <br/>
                                <div class="row">
                                    <div class="col-md-4">
                                       
                                        <address>
                                            <strong>OFFICE ADDRESS</strong><br>
                                         Room 313 3/F Mingsheng Business <br> Centre 12-20 Guangyang road, M.  <br>Baiyun District, Guangzhou, China. <br>

广州市白云区广源中路18号明圣商贸城明圣商贸城313档
                                           
                                            <br/>
                                            
                                        </address>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>
                                            TO
                                        </strong>
                                        <br/><?php echo $f['first_name']." ".$f['last_name'];?>
                                        <br/><?php echo $f['address'];?>
                                        <br/><?php echo $f['city'];?>, <?php echo $f['state'];?>, <?php echo $f['country'];?>
                                        <br/>Tel: <?php echo $f['telephone'];?>
                                    </div>
                                    <div class="col-md-4 inv-info">
                                        <strong>RECEIPT INFO</strong>
                                        <br/> <strong> Receipt Number :</strong>  <?php echo $lfj['invoice_no'];?>
                                        <br/><strong> Receipt Date :</strong> <?php echo $lfj['purchase_date'];?>
                                        <!-- <br/> <span> Expiry Date</span>    <?php echo $lfj['expire_date'];?> -->
                                        <br/> <strong> Receipt Status :</strong>  Paid
                                        <br/><strong> Delivery Status :</strong> 
                                        <?php if($lfj['status']==1){ echo "Delivered"; }elseif($lfj['status']==0){ echo "Pending"; }else{ echo "";}?>

                          <?php 
        $ids=$lfj['puc'];
if ($ids!='') {
 


         $results1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM poc_registration WHERE (user_id='$ids' || username='$ids')"));

                  ?>  
             
              
                    <div class="row">
                    <div class="col-sm-12 col-md-12 " style="background-color: rgb(122, 145, 150);padding:10px;color:white;text-align: justify;;">
      STOCKIST ID: <?php echo$results1['user_id']; ?><br>
      STOCKIST  Name: <?php echo $results1['first_name']."".$results1['last_name']; ?><br>
      Address: <?php echo$results1['address']; ?>, <br>Lendmark: <?php echo$results1['lendmark']; ?>
     City: <?php echo$results1['lendmark']; ?>,<br>state: <?php echo$results1['state']; ?>
        Country: <?php echo$results1['country']; ?>
          
    
     
    </div>
  </div><br><br>  

 <?php  }       ?>                                
                                    </div>
                                </div>
                                
                                <br/>
								
<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>ITEM</th>
                <!--   <th class="hidden-xs">DESCRIPTION</th> -->
                <th class="">UNIT COST</th>
                <th class="">QUANTITY</th>
                <th class="">TOTAL PVs</th>
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php

            $package123=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='$invoice_no'");
            $i=1;
            $totalPv = 0;
            while($packagepurchase=mysqli_fetch_array($package123)){
            ?>
            <tr>
                <td><?php echo $i;?></td>
                <td><?php echo  $packagepurchase['product_name'];?></td>
                <!--  <td class="hidden-xs"><?php echo $packagepurchase['remark'];?></td> -->
                <td class="">$<?php echo number_format($packagepurchase['price'],2);?></td>
                <td class=""><?php echo $packagepurchase['quantity'];?></td>
                 <td class=""><?php echo $packagepurchase['pv'];?></td> 
                <td>$<?php echo number_format($packagepurchase['net_price'],2);?></td>
                <?php  $toatl_dp=$packagepurchase['quantity']*$packagepurchase['price'];
                $toatl_dp1=$toatl_dp1+$toatl_dp;


                $totalPv = $totalPv + $packagepurchase['pv'];
                ?>

            </tr>
            <?php $i++; }?>
        </tbody>
    </table>
</div>

    <br/>
    <br/>

                                <div class="row">
                                    <div class="col-md-8">
                                        <h5>PAYMENT METHOD</h5>
                                        <ul class="list-unstyled">
                                            <li>
                                                <?php echo $lfj['payment_mode'];?>
                                            </li>
                                         </ul>
                                    </div>
                                    <div class="col-md-4">
                                       <!--  <table class="table table-hover">
                                            <tbody>
                                            <tr>
                                                <td>Subtotal</td>
                                                <td><?php echo number_format($lfj['net_amount'],2);?> BWP</td>
                                            </tr>
                                            <tr>
                                                <td>Tax</td>
                                                <td>0.00</td>
                                            </tr>

                                            <tr>
                                                <td>Discount</td>
                                                <td>0.00</td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <strong>GRAND TOTAL</strong>
                                                </td>
                                                <td><strong><?php echo number_format($lfj['total_amount'],2);?> BWP</strong></td>
                                            </tr>
                                            </tbody>
                                        </table> -->



                                <table class="table table-hover">
                                    <tbody>
                                    <!--<tr>
                                        <td><strong>Total PV</strong></td>
                                        <td><strong><?php echo $totalPv;?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Gross Amount</strong></td>
                                        <td><strong>$<?php echo number_format($toatl_dp1,2);?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>VAT (15%)</strong></td>
                                        <td><strong>$<?php echo number_format($lfj['vat'],2);?><?php// echo $currency.number_format($data1['total_amount'],2);?><strong></td>
                                    </tr>-->
                                    <!-- <tr>
                                        <td><strong>Discount(<?php echo $lfj['discount']; ?>%)</strong></td>
                                         <td><?php
                                      $lfj['discount']=$lfj['discount']+100;
                                          $total_dis=$toatl_dp1/$lfj['discount']*100;
                                       $tld= $toatl_dp1-$total_dis;
                                       echo number_format($tld,2);
                                         ?></td>
                                    </tr> -->
                             
           
                                    
                                    <tr>
                                        <td>
                                            <strong>Total Amount</strong>
                                        </td>
                                        <td><strong>$<?php echo number_format($lfj['total_amount'],2);?><?php  //echo $currency.number_format($data1['total_amount'],2);?></strong></td>
                                    </tr>
                                    </tbody>
                                                    </table>
                                    </div>
                                </div>

                                <br/>
                                <br/>
                                <br/>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="pull-left">
                                            <a class="btn btn-danger" onclick="javascript:window.print();"><i class="fa fa-print"></i> Print</a>
                                            <!--<a href="#" class="btn btn-success">Generate PDF</a>-->
                                        </div>
                                        <div class="pull-right">
                                            <!-- <a href="#" class="btn btn-success">Submit Payment</a>-->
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

            <script src="js/jquery.dataTables.min.js"></script>
            <script src="js/dataTables.bootstrap.js"></script>

            <script src="js/dataTables.buttons.min.js"></script>
            <script src="js/buttons.bootstrap.min.js"></script>
            <script src="js/jszip.min.js"></script>
            <script src="js/pdfmake.min.js"></script>
            <script src="js/vfs_fonts.js"></script>
            <script src="js/buttons.php5.min.js"></script>
            <script src="js/buttons.print.min.js"></script>
            <script src="js/dataTables.fixedHeader.min.js"></script>
            <script src="js/dataTables.keyTable.min.js"></script>
            <script src="js/dataTables.responsive.min.js"></script>
            <script src="js/responsive.bootstrap.min.js"></script>
            <script src="js/dataTables.scroller.min.js"></script>
            <script src="js/dataTables.colVis.js"></script>
            <script src="js/dataTables.fixedColumns.min.js"></script>

            <!-- init -->
            <script src="js/jquery.datatables.init.js"></script>

            <!-- App js -->
            <script src="js/jquery.core.js"></script>
            <script src="js/jquery.app.js"></script>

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