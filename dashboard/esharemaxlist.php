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

                                <p class="label label-primary" style="font-size:14px;">E Share Max List</p>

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
                                           
                                           
                                            <th>Description</th>
                                             <th>Batch</th>
                                               <th>Price Id</th>
                                                  <th>Price</th>
                                           
                                            <th>Debit</th>
                                             <th>Credit</th>
                                          
                                            <th>Max List</th>
                                           
                                         
                                        </tr>
                                        </thead>


                                        <tbody>
                                             <?php    $dfta=date('Y-m-d');
                                        $i=1;
                                        $resdt=mysqli_query($GLOBALS["___mysqli_ston"], "select * from buy_eshare where user_id='".$f['user_id']."' order by id desc");
                                        while($resdt1=mysqli_fetch_array($resdt))
                                        { 
                                             $cv=0;
                                            if($resdt1['unlock_date']!='')
                                            {
                                                if($resdt1['unlock_date']<=$dfta)
                                                {

                                                    $cv=1;
                                                }
                                                else
                                                {
                                                    $cv=0;
                                                }

                                            }
                                            else
                                            {
                                                $cv=1;
                                            }
                                            if($cv>0)
                                            {




                                            ?>
                                          <tr>
                                            <td><?php echo $i;?></th>
                                            <td><?php echo $resdt1['posted_date'];?></td>
                                            <td><?php echo substr($resdt1['purchase_date'],-8);?></td>
                                           
                                            <td> <?php if($resdt1['pin_type']=='E Share Admin Transfer' || $resdt1['pin_type']=='E Share Admin Deduct' || $resdt1['pin_type']=='Fund Credited By Admin' || $resdt1['pin_type']=='Fund Debited By Admin')
                                            {
                                                echo $resdt1['present_spin'];
                                            } else { ?>


                                                Purchase <?php echo $resdt1['invoice_no'];?> <?php } ?>
                                                    

                                                </td>
                                                 <td><?php echo $resdt1['batch_no'];?></td>

                                                <td><?php echo $resdt1['eshare_group_id'];?></td>
                                                  <td><?php echo $resdt1['eshare_rate'];?></td>
                                               
                                                  

                                            <td><?php echo $sc=$resdt1['eshare_purchase_amount'];
                                            $sc1=$sc1+$sc;?></td>
                                            <td>0</td>
                                         
                                            <td><?php echo $cx2=$sc*20/100;$cx212=$cx212+$cx2;?></td>
                                         
                                          </tr>
                                          <?php $i++; } } ?>

                                        <?php 
                                   
                                        $resdt=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sell_eshare where user_id='".$f['user_id']."' order by id desc");
                                        while($resdt1=mysqli_fetch_array($resdt))
                                        { ?>
                                          <tr>
                                            <td><?php echo $i;?></th>
                                            <td><?php echo $resdt1['posted_date'];?></td>
                                            <td><?php echo substr($resdt1['purchase_date'],-8);?></td>
                                             <td><?php echo $resdt1['batch_no'];?></td>

                                            <td> <?php if($resdt1['pin_type']=='E Share Admin Transfer' || $resdt1['pin_type']=='E Share Admin Deduct' || $resdt1['pin_type']=='Fund Credited By Admin' || $resdt1['pin_type']=='Fund Debited By Admin')
                                            {
                                                echo $resdt1['present_spin'];
                                            } else { 

                                                                    if($resdt1['pin_type']=='E Share Sell')
                                                      {

                                                        echo "E Share Listed"; 
                     
                                                      } 
                                                      else
                                                      {
                                                          ?> Purchase <?php echo $resdt1['invoice_no'];

                                                      } ?>


                                               <?php } ?>
                                                    

                                                </td> <td><?php echo $resdt1['eshare_group_id'];?></td>
                                                  <td><?php echo $resdt1['eshare_rate'];?></td>
                                               
                                                 <td>0</td>
                                          
                                            <td><?php echo $sc=$resdt1['eshare_purchase_amount'];
                                            $sc11=$sc11+$sc;?></td>
                                           
                                          
                                            <td>-<?php echo $sc?></td>
                                           
                                           
                                            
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
                                            <td colspan="3" style="width: 572px;"> <strong>E Share Max List</strong></td>
                                          
                                            
                                            
                                             <?php 
                                                $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(units_sold) as amount from sell_eshare1 where user_id='".$f['user_id']."'"));
                                                $x1=number_format($walletamt1['amount'],4);
                                                 ?>
                                          
                                              <td colspan="2"><?php  $fgi=($sc1*20/100); 
                                              $fgi1=$sc11; $y=$fgi-$fgi1; echo $y;?>
                                                  

                                              </td>
                                           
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