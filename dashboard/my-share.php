<?php include("includes/header.php");?>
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


                        <div class="row">

                            <div class="col-xs-4">

                                <p class="label label-primary" style="font-size:14px;">My Shares</p>

                            </div>

                            <div class="col-xs-4">

                               

                            </div>

                            <div class="col-xs-4">

                                

                            </div>

                        </div>



                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Account</th>
                                            <th>Description</th>
                                            <th>Units</th>
                                            <th>Details</th>
                                        </tr>
                                        </thead>


                                        <tbody>
                                          <tr>
                                            <td>1</th>
                                            <td>E Share</td>
                                            <td>Active Entry Shares</td>
                                            <td>
                                            <?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_eshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x1=$walletamt1['amount'];
                                                 ?>
                                                     
                                                 </td>
                                            <td><a href="my-share-transaction.php?type=E Share" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>2</th>
                                            <td>PE Share</td>
                                            <td>Pending Entry Shares</td>
                                            <td> <?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_peshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x2=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-peshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>3</th>
                                            <td>SE Share</td>
                                            <td>Split Entry Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_seshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x3=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-seshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>4</th>
                                            <td>LE Share</td>
                                            <td>Listing Entry Shares</td>
                                            <td><?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(eshare_purchase_amount) as amount from sell_eshare where user_id='$userid' and unlock_date='Success'")); echo number_format($walletamt['amount'],0); ?></td>
                                            <td><a href="my-leshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>5</th>
                                            <td>R Share</td>
                                            <td>Active Re-Entry Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_rshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x5=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-rshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>6</th>
                                            <td>PR Share</td>
                                            <td>Pending Re-Entry Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_prshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x6=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-prshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>7</th>
                                            <td>SR Share</td>
                                            <td>Split Re-Entry Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_srshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x7=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-srshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>8</th>
                                            <td>LR Share</td>
                                            <td>Listing Re-Entry Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_lrshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x8=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-srshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>9</th>
                                            <td>C Share</td>
                                            <td>Company Shares</td>
                                            <td><?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_cshare_wallet where user_id='".$f['user_id']."'"));
                                                echo $x9=$walletamt1['amount'];
                                                 ?></td>
                                            <td><a href="my-cshare.php" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>

                                        

                                         
                                         
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>



                     

<div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        


                                        <tbody>
                                        
                                            <tr>
                                            <td colspan="3" style="width: 254px;">Total Units</th>
                                           
                                            <td><?php 
                                            $x10=$x1+$x2+$x3+$x4+$x5+$x6+$x7+$x8+$x9;

                                            echo $x10;?></td>
                                          </tr>

 <tr>
                                            <td colspan="3" style="width: 254px;">Value</th>
                                           
                                            <td><?php 
$eshare_price=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_point where id=1")); 
            $eshareprice=$eshare_price['amount'];
            echo $x10*$eshareprice;

                                            ?></td>
                                          </tr>
                                           
                                          
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>


                        

<div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        


                                        <tbody>
                                        
                                          
                                            <tr>
                                            <td colspan="3" style="width: 572px;"> <strong>Available S Pin &nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp; <?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_spin_wallet where user_id='$userid'")); echo number_format($walletamt['amount'],4); ?></strong></td>
                                          
                                            
                                            
                                            
                                            <td colspan="2"><a href="buy-eshare.php" class="btn btn-primary btn-sm">Buy E Share</a></td>
                                           
                                          </tr>


                                          <tr>
                                            <td colspan="3" style="width: 572px;"><strong>Available R Pin &nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp; <?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_rpin_wallet where user_id='$userid'")); echo number_format($walletamt['amount'],4); ?></strong></td>
                                          
                                            
                                            
                                            
                                            <td colspan="2"><a href="buy-rshare.php" class="btn btn-primary btn-sm">Buy R Share</a></td>
                                           
                                          </tr>
                                          
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                       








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