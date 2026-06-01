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
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0 header-title"><b>SPONSOR INCOME REPORT</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                            <th>Price ID</th>
                                            <th>Price</th>
                                            <th>Maximum</th>
                                            <th>Available</th>
                                            <th>Sold</th>
                                            <th>Balance</th>
                                            <th>Status</th>

                                        </tr>
                                        </thead>


                                        <tbody>
                                          <tr>
                                            <td>1</th>
                                            <td>0.200</td>
                                            <td>200.000</td>
                                            <td>200.000</td>
                                            <td>199.700</td>
                                            <td>300</td>
                                            <td>On Sale</td>
                                          </tr>
                                          <tr>
                                            <td>2</th>
                                            <td>0.201</td>
                                            <td>250.000</td>
                                            <td>200.000</td>
                                            <td>2,130</td>
                                            <td>197,570</td>
                                            <td>On Sale</td>
                                          </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>



                        <div class="row">

                            <div class="col-xs-4">

                                <p class="label label-primary" style="font-size:14px;">My Share</p>

                            </div>

                            <div class="col-xs-4">

                                <p class="label label-primary" style="font-size:14px;">Mr. B</p>

                            </div>

                            <div class="col-xs-4">

                                <p class="label label-primary" style="font-size:14px;">06/21/17</p>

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
                                            <td>E Shares</td>
                                            <td>Active Entry Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>2</th>
                                            <td>PE Shares</td>
                                            <td>Pending Entry Shares</td>
                                            <td>2430</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>3</th>
                                            <td>SE Shares</td>
                                            <td>Split Entry Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>4</th>
                                            <td>R Shares</td>
                                            <td>Active Re-Entry Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>5</th>
                                            <td>PR Shares</td>
                                            <td>Pending Re-Entry Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>6</th>
                                            <td>SR Shares</td>
                                            <td>Split Re-Entry Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>
                                          <tr>
                                            <td>7</th>
                                            <td>C Shares</td>
                                            <td>Company Shares</td>
                                            <td>0</td>
                                            <td><a href="#" class="btn btn-primary btn-sm">View</a></td>
                                          </tr>

                                          <tr>
                                            <td colspan="2">Total</td>
                                            <td colspan="2">2430</td>
                                          </tr>

                                          <tr>
                                            <td colspan="2">Value</td>
                                            <td colspan="2">0.00</td>
                                          </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>



                        <div class="row">

                            <div class="col-xs-12">

                                <p class="label label-primary" style="font-size:14px;">View PE Shares</p>

                            </div>

                        </div>



                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Batch</th>
                                            <th>Description</th>
                                            <th>Credit</th>
                                            <th>Unlock Date</th>
                                            <th>Balance</th>
                                        </tr>
                                        </thead>


                                        <tbody>
                                          <tr>
                                            <td>1</th>
                                            <td>2017-06-21</td>
                                            <td>1:25:37AM</td>
                                            <td>1</td>
                                            <td>Purchase INV898205</td>
                                            <td>300</td>
                                            <td>2017-07-21</td>
                                            <td>300</td>
                                          </tr>
                                          <tr>
                                            <td>2</th>
                                            <td>2017-06-21</td>
                                            <td>1:25:37AM</td>
                                            <td>1</td>
                                            <td>Purchase INV898206</td>
                                            <td>2130</td>
                                            <td>2017-07-21</td>
                                            <td>2430</td>
                                          </tr>

                                          <tr>
                                            <td colspan="2">Total 1 Transactions</td>
                                            <td colspan="3"></td>
                                            <td>2430</td>
                                            <td></td>
                                            <td>2430</td>
                                          </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>



                        <div class="row">

                            <div class="col-xs-12">

                                <p class="label label-primary" style="font-size:14px;">E Share Buy Orders</p>

                            </div>

                        </div>



                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Batch</th>
                                            <th>Description</th>
                                            <th>Price ID</th>
                                            <th>Price</th>
                                            <th>Units</th>
                                            <th>Amount</th>
                                        </tr>
                                        </thead>


                                        <tbody>
                                          <tr>
                                            <td>1</th>
                                            <td>2017-06-21</td>
                                            <td>1:25:37AM</td>
                                            <td>1</td>
                                            <td>Purchase INV898205</td>
                                            <td>1</td>
                                            <td>0.200</td>
                                            <td>300</td>
                                            <td>60.00</td>
                                          </tr>
                                          <tr>
                                            <td>2</th>
                                            <td>2017-06-21</td>
                                            <td>1:25:37AM</td>
                                            <td>1</td>
                                            <td>Purchase INV898206</td>
                                            <td>2</td>
                                            <td>0.201</td>
                                            <td>2.130</td>
                                            <td>438.18</td>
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