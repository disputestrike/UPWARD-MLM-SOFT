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

                                    <h3 class="m-t-0 header-title rank-head">Lifestyle Multiplier Trackers</h3>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                   <th>Sr. No</th>     
                                  <th>Rank Name</th>
                                  <th>Total Count</th>
                                  <th>Received Count</th>
                                  <th>Remaining Count</th>
                                        </tr>
                                       </thead>
<?php 
$credit= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from my_rank where user_id='".$userid."' "));

?>
                                    <tbody>
                      
                      <tr>
                          <td>1</td>
                          <td>Star</td>
                          <td><?php echo 1;?></td>
                          <td><?php echo $credit['rank_count1']??0;?></td>
                          <td><?php echo 1-$credit['rank_count1']??0;?></td>
                      </tr>
                      
                      <tr>
                          <td>2</td>
                          <td>Star Maker</td>
                         <td><?php echo 1;?></td>
                         <td><?php echo $credit['rank_count2']??0;?></td>
                         <td><?php echo 1-$credit['rank_count2']??0;?></td>
                      </tr>
                      <tr>
                          <td>3</td>
                          <td>Manager</td>
                          <td><?php echo 6;?></td>
                          <td><?php echo $credit['rank_count3']??0;?></td>
                          <td><?php echo 6-$credit['rank_count3']??0;?></td>
                      </tr>
                      <tr>
                          <td>4</td>
                          <td>Senior Manager</td>
                           <td><?php echo 6;?></td>
                           <td><?php echo $credit['rank_count4']??0;?></td>
                           <td><?php echo 6-$credit['rank_count4']??0;?></td>
                      </tr>
                      <tr>
                          <td>5</td>
                          <td>Director</td>
                          <td><?php echo 12;?></td>
                          <td><?php echo $credit['rank_count5']??0;?></td>
                          <td><?php echo 12-$credit['rank_count5']??0;?></td>
                      </tr>
                      <tr>
                          <td>6</td>
                          <td>Senior Director</td>
                           <td><?php echo 12;?></td>
                           <td><?php echo $credit['rank_count6']??0;?></td>
                           <td><?php echo 12-$credit['rank_count6']??0;?></td>
                      </tr>
                      <tr>
                          <td>7</td>
                          <td>Excecutive</td>
                          <td><?php echo 12;?></td>
                          <td><?php echo $credit['rank_count7']??0;?></td>
                          <td><?php echo 12-$credit['rank_count7']??0;?></td>
                      </tr>
                      <tr>
                          <td>8</td>
                          <td>Senior Excecutive</td>
                           <td><?php echo 12;?></td>
                           <td><?php echo $credit['rank_count8']??0;?></td>
                           <td><?php echo 12-$credit['rank_count8']??0;?></td>
                      </tr>
                      <tr>
                          <td>9</td>
                          <td>Diamond</td>
                           <td><?php echo 12;?></td>
                           <td><?php echo $credit['rank_count9']??0;?></td>
                           <td><?php echo 12-$credit['rank_count9']??0;?></td>
                      </tr>
                      <tr>
                          <td>10</td>
                          <td>Blue Diamond</td>
                           <td><?php echo 12;?></td>
                           <td><?php echo $credit['rank_count10']??0;?></td>
                           <td><?php echo 12-$credit['rank_count10']??0;?></td>
                      </tr>
                      <tr>
                          <td>11</td>
                          <td>Black Diamond</td>
                         <td><?php echo 12;?></td>
                         <td><?php echo $credit['rank_count11']??0;?></td>
                         <td><?php echo 12-$credit['rank_count11']??0;?></td>
                      </tr>
                      <tr>
                          <td>12</td>
                          <td>Crown Diamond</td>
                          <td><?php echo 12;?></td>
                          <td><?php echo $credit['rank_count12']??0;?></td>
                          <td><?php echo 12-$credit['rank_count12']??0;?></td>
                      </tr>
                      <tr>
                          <td>13</td>
                          <td>Upward Crown Ambassador</td>
                           <td><?php echo 12;?></td>
                           <td><?php echo $credit['rank_count13']??0;?></td>
                           <td><?php echo 12-$credit['rank_count13']??0;?></td>
                      </tr>
                      
                      
                                        </tbody>
                                    </table>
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