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
                             <div class="col-md-12">
                                <div class="card-box">
                            <section id="page-title" class="row">

          <div class="col-md-8">
            <!--<h1>My Withdrawal Request</h1>-->
            <!--<p><a href="#" target="_blank" class="btn btn-danger btn-sm">DataTables documentation</a></p>-->
          </div>

          <div class="col-md-4" style="float:right;">

        
          </div>
        </section>   <br>     

                 <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Weekly Payout Report</h4>
                </header>
                <div class="panel-body table-responsive">

                  <table class="table datatable">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Week No</th>
                              <th >
                              Retail Profit
                                </th>
                                 <th >
                                Fast Start 
                                </th>
                           
                                 <th >
                            Fast Mentorship 
                                </th>
                               
                             <th >
                                Infinity Binary Team 
                                </th>
                         
                                 <th >
                            Unilevel Team 
                                </th>
                               <th >
                            Generational Matching 
                                </th>
                                    <th >
                           Rank Achievement 
                                </th>
                                            <th >
                           Global Pool Bonus 
                                </th>
                                <th>
                                    Total Bonus
                                </th>
                                 <th >
                          Autoship Dedection Amount(%)
                                </th>    
                                 <th>Payout Amount</th>
                        <th>Payout Date</th>
                   
                     
                      <!--   <th>Week View</th>
                        <th>Month View</th>    -->
                      
                      </tr>
                    </thead>
                    <tbody>
                     
                     <?php
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from closing_credit_debit where user_id='$userid'  order by id desc");
                      while($data1=mysqli_fetch_array($data))
                      {
                      $total_amt=$data1['first_start_bonus']+$data1['retail_bonus']+$data1['first_m_bonus']+$data1['binary_income']+$data1['unilevel_bonus']+$data1['generation_bonus']+$data1['rank_bonus']+$data1['global_pool'];
                      $deduction=$data1['deduction_per'];
                      $tot_amount_dec=$total_amt*$deduction/100;
                      $tot_amount=$total_amt-$tot_amount_dec;
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['transaction_no'];?></td>
                       
                      <td><?php echo number_format($data1['retail_bonus'],2);?></td>
                
                          <td><?php echo number_format($data1['first_start_bonus'],2);?></td>
                     <td><?php echo number_format($data1['first_m_bonus'],2);?></td>
                         <td><?php echo number_format($data1['binary_income'],2);?></td>
                       <td><?php echo number_format($data1['unilevel_bonus'],2);?></td>
                          <td><?php echo number_format($data1['generation_bonus'],2);?></td>
                   <td><?php echo number_format($data1['rank_bonus'],2);?></td>
                     <td><?php echo number_format($data1['global_pool'],2);?></td>
                      <td><?php echo number_format($total_amt,2);?></td>
                       
                       <td><?php echo number_format($tot_amount_dec,2).'('.$deduction.'%)' ?></td>
                     <td><?php echo number_format($data1['credit_amt'],2);?></td>
                          <td><?= globaldate($data1['receive_date']) ?></td>
                        
                    
                      </tr>

                      <?php $i++;} ?>
                     
                    </tbody>
                  </table>


                </div>
              </section>   






                 <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Life Time Payout Report</h4>
                </header>
                <div class="panel-body table-responsive">

                  <table class="table datatable">
                    <thead>
                      <tr>
                        <th>#</th>
       
                              <th >
                              Retail Profit
                                </th>
                                 <th >
                                Fast Start 
                                </th>
                           
                                 <th >
                            Fast Mentorship 
                                </th>
                               
                             <th >
                                Infinity Binary Team 
                                </th>
                         
                                 <th >
                            Unilevel Team 
                                </th>
                               <th >
                            Generational Matching 
                                </th>
                                    <th >
                           Rank Achievement 
                                </th>
                                            <th >
                           Global Pool Bonus 
                                </th>
                                <th>
                                    Total Bonus
                                </th>
                    
                     
                      <!--   <th>Week View</th>
                        <th>Month View</th>    -->
                      
                      </tr>
                    </thead>
                    <tbody>
                     
                     <?php
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select sum(retail_bonus) as rb,sum(first_start_bonus) as rb1,sum(first_m_bonus) as rb2,sum(binary_income) as rb3,sum(unilevel_bonus) as rb4,sum(generation_bonus) as rb5,sum(rank_bonus) as rb6,sum(global_pool) as rb7,sum(credit_amt) as rb8 from closing_credit_debit where user_id='$userid'  order by id desc");
                      while($data1=mysqli_fetch_array($data))
                      {
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                   
                      <td><?php echo $data1['rb'];?></td>
                
                          <td><?php echo number_format($data1['rb1'],2);?></td>
                     <td><?php echo number_format($data1['rb2'],2);?></td>
                         <td><?php echo number_format($data1['rb2'],2);?></td>
                       <td><?php echo number_format($data1['rb4'],2);?></td>
                          <td><?php echo number_format($data1['rb5'],2);?></td>
                   <td><?php echo number_format($data1['rb6'],2);?></td>
                     <td><?php echo number_format($data1['rb7'],2);?></td>
                       <td><?php echo number_format($data1['rb8'],2);?></td>
                    
                        
                        
                    
                      </tr>

                      <?php $i++;} ?>
                     
                    </tbody>
                  </table>


                </div>
              </section>   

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