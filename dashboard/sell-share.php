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

                            <div class="col-xs-12">

                                <p class="label label-primary" style="font-size:14px;">Sell Share</p>

                            </div>

                        </div>

<p style="color:red;"><?php echo @$_GET['msg'];?></p>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                   <table id="datatable-keytable" class="table table-striped table-bordered">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Price ID</th>
                                            <th>Price</th>
                                            <th>Maximum</th>
                                            <th>Listed</th>
                                            <th>Available</th>
                                           
                                            <th></th><th></th>
                                            
                                        </tr>
                                        </thead>


                                        <tbody>
                                        <?php 
                                        $i=1;
                                        $resdt=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_group where remain>0 limit 0,10");
                                        while($resdt1=mysqli_fetch_array($resdt))
                                        { 
                                            ?>
                                          <tr>
                                            <td><?php echo $i;?></th>
                                            <td><?php echo $resdt1['id'];?>

                                            <?php $eshare_price=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_point where id=1")); 
                                                 $eshareprice=$eshare_price['amount'];?>
                                            </td>
                                           
                                            <td><?php echo $resdt1['status'];?></td> 
                                          
                                            <td>200000</td>
                                           
                                            <td><?php 
                                            
                                                      echo  $ds1=$resdt1['listed'];
                                                   

                                           
                                        ?></td>
                                            <td><?php

                                            

                                            echo $ds=$resdt1['remain'];?></td>
                                           
                                            
                                            
                                            
                                            <td> <?php if($ds>0)
                                            { ?>
                                                <a href="sell-eshare.php?rate=<?php echo $resdt1['status'];?>&priceid=<?php echo $resdt1['id'];?>" class="btn btn-primary btn-sm">Sell E Share</a>
                                         <?php   } ?>
                                            </td>
                                            <td>

                                                <?php if($ds>0)
                                            { ?><a href="sell-rshare.php?rate=<?php echo $xo;?>&priceid=<?php echo $resdt1['id'];?>" class="btn btn-primary btn-sm">Sell R Share</a></td><?php   } ?>
                                           
                                          </tr>
                                          <?php $i++; } ?>
                                           
                                          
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
                                            <td colspan="3"> <strong>Available E Share  </strong></td>
                                          
                                            
                                            
                                            
                                            <td colspan="2"><?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'")); echo $walletamt['amount']; ?></td>
                                           
                                          </tr>


                                          <tr>
                                            <td colspan="3"><strong>Available R Share  </td>
                                          
                                            
                                            
                                            
                                            <td colspan="2"><?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_rshare_wallet where user_id='$userid'")); echo $walletamt['amount']; ?></strong></td>
                                           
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