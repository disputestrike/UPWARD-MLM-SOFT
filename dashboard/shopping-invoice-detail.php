<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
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

        <style type="text/css">






.col-item
{
    border: 1px solid #E1E1E1;
    border-radius: 5px;
    background: #FFF;
}
.col-item .photo img
{
    margin: 0 auto;
    width: 100%;
}

.col-item .info
{
    padding: 10px;
    border-radius: 0 0 5px 5px;
    margin-top: 1px;
}

.col-item:hover .info {
    background-color: #F5F5DC;
}
.col-item .price
{
    /*width: 50%;*/
    float: left;
    margin-top: 5px;
    margin-bottom: 8px;
}

.col-item .price h5
{
    line-height: 20px;
    margin: 0;
}

.price-text-color
{
    color: #219FD1;
}

.col-item .info .rating
{
    color: #777;
}

.col-item .rating
{
    /*width: 50%;*/
    float: left;
    font-size: 17px;
    text-align: right;
    line-height: 52px;
    margin-bottom: 10px;
    height: 52px;
}

.col-item .separator
{
    border-top: 1px solid #E1E1E1;
}

.clear-left
{
    clear: left;
}

.col-item .separator p
{
    line-height: 20px;
    margin-bottom: 0;
    margin-top: 10px;
    text-align: center;
}

.col-item .separator p i
{
    margin-right: 5px;
}
.col-item .btn-add
{
    width: 50%;
    float: left;
}

.col-item .btn-add
{
    border-right: 1px solid #E1E1E1;
}

.col-item .btn-details
{
    width: 50%;
    float: left;
    padding-left: 10px;
}
.controls
{
    margin-top: 20px;
}
[data-slide="prev"]
{
    margin-right: 10px;
}


.margin-bottom-20{
    margin-bottom:20px;
}

.px th{
    padding:14px 7px !important;
    background:#ecf0f1;
}

.px td{
    padding:25px 10px !important;
    background:#fff;
}

.modal-header-primary {
    color:#fff;
    padding:9px 15px;
    border-bottom:1px solid #eee;
    background-color: #428bca;
    -webkit-border-top-left-radius: 5px;
    -webkit-border-top-right-radius: 5px;
    -moz-border-radius-topleft: 5px;
    -moz-border-radius-topright: 5px;
     border-top-left-radius: 5px;
     border-top-right-radius: 5px;
}

.scss{
    background:#5cbb5c;
}</style>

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

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0 header-title"><b><?php echo $_GET['wallet'];?> E Wallet Redemption


</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                 

                <div class="panel invoice">
                    <div id="dvContents" class="panel-body">
                        <div class="row">
                            <div class="col-xs-4 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <div class="invoice-logo">
                                  <img width="250" alt="" src="../images/logo.png">
                                </div>
                            </div>
                            <div class="col-xs-4 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                               <?php
                               if(isset($_GET['type']) && $_GET['type']=='activation')
                               { 
                               ?>
                               <h2>Invoice</h2>
                               <?php
                                } 
                                else
                                {
                                 ?>
                                 <h2>Invoice</h2>
                                 <?php   
                                }
                               ?>
                            </div>
                            <?php 
                            $invoiceno=$_GET['inv'];
                            $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoiceno'");
                                    $data1=mysqli_fetch_array($data);

 $shipdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='$invoiceno'  order by id desc LIMIT 1"));

                                    ?>
                            <div class="col-xs-4 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <div class="total-purchase"><h2>
                                    Paid Amount : <?php echo $data1['total_amount'];?> <?php //echo number_format($data1['total_amount'],2);?>            </h2>                    </div>
                            </div>
                        </div>

                        <br>
                        <br>
                        <br>

                        <div class="row">
                            <?php $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'");
                                $address=mysqli_fetch_array($data);?>
                            <div class="col-xs-8 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <strong> TO</strong>

                                <br><?php echo ucfirst($shipdata['FirstName'])." ".ucfirst($shipdata['LastName']);?>
                                <br><?php echo $shipdata['Line1']." ".$shipdata['Line2'];?>
                                <br><?php echo $shipdata['City'];?> , <?php echo $shipdata['state'];?>, <?php echo $shipdata['Country'];?>
                                
                                  <br>Email : <?php echo $shipdata['EmailID'];?>

                                <br>Tel: +91-<?php echo $shipdata['MobileNumber'];?>  </div>
                            <div class="col-xs-4 inv-info animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                            
                                <strong>Invoice Info :</strong>
                                <br> <span> Invoice Number :</span> <?php echo $data1['invoice_no'];?>
                                <br><span> Invoice Date :</span>  <?php echo $data1['date'];?>
                               
                                <br><span> Invoice Status : </span>Paid                           <br><br> <!--<a class="btn btn-success btn-lg" href="#">Upgrade Membership</a>-->
                                <br> <span>Franchise ID :</span> <?php echo $data1['puc'];?></span>
                        </div>
                        </div>
                        <br>
                        <br>
                        <br>
                        <table class="table table-striped table-hover">
                        
            
                            <thead>
                            <tr>
                                <th>PRODUCT NAME</th>
                                <th>IMAGES</th>
               
                                <th>QUANTITY</th>
                                 <th>DP</th>
                                <th>GST</th>
                                <th>MRP</th>
                                
                                 <th>BV</th>
                             <!--    <th>TOTAL Amount</th> -->
                            </tr>
                            </thead>
                            <tbody>
                                <?php $rp_list=mysqli_query($GLOBALS["___mysqli_ston"], "select * from purchase_detail where invoice_no='$invoiceno'");
                                while($p_list=mysqli_fetch_array($rp_list)){
                                    $pimgcr=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from products where product_id='".$p_list['p_id']."'"));
                            ?>
              <tr>
              
                                <td><?php echo ucwords($p_list['product_name']);?></td>
                                <td class="hidden-xs"><img width="40" height="40" src="../cmsadmin/product_images/<?php echo $pimgcr['image'];?>"></td>
          
                                <td class=""><?php echo $p_list['quantity'];?></td>
                                <td class=""><?php echo $p_list['quantity']*$pimgcr['wholesale_price'];


                  ?></td>
                    <td class=""><?php echo $p_list['quantity']*$pimgcr['product_gst'];?></td>
                <td class=""><?php echo $toatl_dp=$p_list['quantity']*$p_list['price'];
$toatl_dp1=$toatl_dp1+$toatl_dp;
                ?></td>
                  
                 <td class=""><?php echo $p_list['quantity']*$pimgcr['points'];?></td>
                
                              <!--   <td class=""><?php echo $currency.$p_list['net_price'];?></td> -->
                            </tr>
                           <?php }?>
                            </tbody>
                        </table>
                        <br>
                        <br>

                        <div class="row">
                            <div class="col-xs-8 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <h4>Payment Method</h4>
                                <ul class="list-unstyled">
                                    <li>
                                        <b>Shopping Wallet</b>
                                    </li>
                                   
                                </ul>
                            </div>
                            <div class="col-xs-4 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <table class="table table-hover">
                                    <tbody>
                                    <tr>
                                        <td>Subtotal</td>
                                        <td><?php echo $toatl_dp1;?><?php// echo $currency.number_format($data1['total_amount'],2);?></td>
                                    </tr>
                <?php    if ($f['user_rank_name']!='Free User') { ?>
                <!--   <tr>
                                        <td>Discount(<?php echo $data1['discount']; ?>%)</td>
                                        <td><?php echo $total_dis=$toatl_dp1*$data1['discount']/100;?></td>
                                    </tr> -->
                                <?php } ?>   
            <!--       <tr>
                                        <td>Pending Amount</td>
                                        <td>$100</td>
                                    </tr> -->
                                     <?php    if ($data1['tcharge']!='') { ?>    
                                      <tr>
                                        <td> Payment Gateway Charge</td>
                                        <td><?php echo $data1['tcharge'];?><?php// echo $currency.number_format($data1['total_amount'],2);?></td>
                                    </tr>
                                    <?php } ?>  
                                      <tr>
                                               
                                                <td>Delivery Charge :  </td>
                                             <td>Rs.     <?php 

if ($data1['delivery_charge']=='') {
    echo "0";
}else{
     echo $data1['delivery_charge'];
}
                                               ?></td>
                                            </tr> 
                                    <tr>
                                        <td>
                                            <strong>GRAND TOTAL</strong>
                                        </td>
                                        <td><strong><?php echo $data1['total_amount'];?><?php  //echo $currency.number_format($data1['total_amount'],2);?></strong></td>
                                    </tr>
                                    </tbody>
                                                    </table>
                            </div>
                        </div>

                        <br>
                        <br>
                        <br>
                        <div class="row">
                            <div class="col-md-12 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5">
                                <div class="pull-left">
                                      <!--<input type="button" onclick="PrintDiv();" value="Print" class="btn btn-danger" />-->
                            
                                    <!--<a href="#" class="btn btn-success">Generate PDF</a>-->
                                </div>
                                <div class="pull-right">
                               <!-- <a href="eshop.php" class="btn btn-danger"><i class="ti-dashboard"></i> Back to Eshop</a>-->
                                    <!-- <a href="#" class="btn btn-success">Submit Payment</a>-->
                                </div>
                            </div>

                        </div>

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


    </body>
</html>