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
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0"><b>View LE Share


</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr><th>Sr. No</th>
                                             <th>Date</th>
                                             <th>Time</th>
                                              
                                              <th>Description</th>
                                              <th>Batch</th>
                                             
                                               <th>Price ID</th>
                                                <th>Price</th>
                                           
                                           
                                           
                                          
                                            <th>Units (+)</th>
                                             <th>Units (-)</th>
                                           
                                            
                                           <!-- <th>Balance</th>-->
                                            <th>Status</th>

                                        </tr>
                                        </thead>


                                        <tbody>


 <?php 
                                        $i=1;
                                        $resdt=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sell_eshare1 where user_id='".$f['user_id']."' order by id desc");
                                        while($resdt1=mysqli_fetch_array($resdt))
                                        { ?>
                                          <tr>
                                            <td><?php echo $i;?></th>
                                            <td><?php echo $resdt1['posted_date'];?></td>
                                            <td><?php echo substr($resdt1['purchase_date'],-8);?></td>
                                           
                                           
                                                
                                                  <td> E Share Sold  </td>                                           

                                                 <td><?php echo $resdt1['batch_no'];?></td>
                                                

                                            <td><?php echo $resdt1['eshare_group_id'];?></td>
                                             <td><?php echo $resdt1['eshare_rate'];?></td>
                                           
                                          
                                            
                                             <td><?php /*echo $resdt1['units_sold'];*/?> 0</td>
                                             <td><?php echo $resdt1['eshare_purchase_amount'];?></td>
                                             
                                            <td>Sold</td>
                                          </tr>
                                          <?php $i++; } ?>

                                        <?php

                                       
                                            $wallet="E Share Wallet";
                                       
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where user_id='$userid' and ewallet_used_by='$wallet' and ttype='E Share Sell' order by id desc");
                      while($data1=mysqli_fetch_array($data))
                      {
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                          <td><?php echo $data1['receive_date'];?></td>
                         <td><?php echo substr($data1['ts'],10);?></td>
                          

                          <td> <?php  if($data1['credit_amt']>0 && ($data1['Cause']!='Fund Credited By Admin')) { echo "Purchase ".$data1['transaction_no'] ;} 

                          else { if($data1['ttype']=='E Share Sell')
                                  {

                                    echo "E Share Listed";
 
                                  } 
                                  else
                                  {
                                    echo $data1['ttype'];

                                  }


                                } ?></td>
                                <td>
                              
                              <?php

                              $rfgh=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `sell_eshare` where invoice_no='".$data1['transaction_no']."'"));
                              echo $rfgh['batch_no'];


                              ?>
                          </td>
                                 <td><?php echo $rfgh['eshare_group_id'];?></td>
                                  <td><?php echo $rfgh['eshare_rate'];?></td>
                                   

                     
                        <td><?php echo $data1['debit_amt'];?></td>
                          <td><?php echo $data1['credit_amt'];?></td>
                          
                            <!-- <td> <?php


                             if($data1['credit_amt']>0)
                             {
                              $credit=$data1['credit_amt'];
                              $x=1;
                             }
                             else
                             {
                               $credit=$data1['debit_amt'];
                               $x=0;
                             }

                             if($x==0)
                             {
                                  $credit1=$credit1-$credit;
                             }
                             else
                             {

                              $credit1=$credit1+$credit;
                            }
                               echo $credit1;


                              ?></td>-->

                          
                        
                          <td><?php if($data1['status']==0) echo "Paid"; else echo "Unpaid";?></td>
                      </tr>

                      <?php $i++;} ?>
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
                                            <td colspan="3" style="width: 572px;"> <strong>Available LE Share </strong></td>
                                          
                                            
                                            
                                            
                                            <td colspan="2"><?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(eshare_purchase_amount) as amount from sell_eshare where user_id='$userid' and unlock_date='Success'")); $vax=$walletamt['amount']; ?>
                                              
                                              <?php $walletamt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(eshare_purchase_amount) as amount1 from sell_eshare1 where user_id='$userid'")); $vax1=$walletamt1['amount1']; echo $vax-$vax1; ?>
                                            </td>
                                           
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