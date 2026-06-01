<?php include("includes/header.php");
 if($_POST[submits])
{

//$page_flag=0;

$frm=date('Y-m-d',strtotime($_REQUEST['from']));

$til=date('Y-m-d',strtotime($_REQUEST['to']));

//$dfrom=explode("/",$frm);

//$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

//$dednd=explode("/",$til);
//$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];

//12/21/2019

if($frm!='' && $til!='')
{
      $query123=" and date between '$frm' and '$til' "; 

       $query1234=" and receive_date between '$frm' and '$til' "; 

    //$frm=date('d-m-Y',strtotime($row_config['registration_date']));
  //$query123="where registration_date>='$frm' and registration_date<='$til' ";  
//$query123="where Date(registration_date)>='$frm' and DATE(registration_date)<='$til' ";  
}


   // echo $query123; 
   //die();
} 
?>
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
<!--                        <form method="POST">-->
<!--<input name="from" value="<?= $frm; ?>"  placeholder="Enter Start Date" id="bdate" type="date">&nbsp;&nbsp;-->
<!--<input  placeholder="Enter End Date" name="to" value="<?= $til; ?>" id="bdate1" type="date">&nbsp;&nbsp;-->
<!--<input type="submit" name="submits" value="Search" class="btn btn-success">           -->
<!--</form>-->

                        <br/>

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0 header-title"><b>Leadership Self Bonus Report
</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                        <th>Sr. No</th>
                                       <!-- <th>Transaction No</th>-->
                                        <!-- <th>Sender ID</th>
                                         <th>Sender Username</th>
                                            <th>Sender Full Name</th>-->
                                            
                                           <!-- <th>Sender Rank</th>-->
                                            
                                             <th>Your Rank</th>
                                              <th>
                                    Total Self Business(SV+RSV)
                                </th>
                                 <!--<th>
                                    Pair
                                </th>-->
                                             <th>
                                   Commission(<?=CURRENCY?>)
                                </th>
                                <!-- <th >
                                   Admin Charges
                                </th>-->
                               <!--  <th >
                                    TDS(5%)
                                </th>-->
                                           <!-- <th>Net Amount</th>-->
                                            <th>Date</th>
                                           <!-- <th>Status</th>-->

                                        </tr>
                                        </thead>


                                        <tbody>
                                        <?php
                                        $uidcredit=0;
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where user_id='$userid' and ttype='Leadership Income Self'  order by id desc ");
                      while($data1=mysqli_fetch_array($data)){
                          
                         $uidcredit+= $data1['credit_amt'];
                         
                         $userdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['sender_id']."'"));

                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                       <!--  <td><?php echo $data1['transaction_no'];?></td>-->
                       <!-- <td><?php echo $data1['sender_id'];?></td>
                        
                        <td> <?php echo $userdata['username'];?> </td>
                        <td><?php echo $userdata['first_name'].' '.$userdata['last_name'];?></td>
                        
                          <td>
                                  <?php echo $data1['product_name'].'%';?></td>-->
                                  
                                  <td>
                                  <?php echo $data1['Remark'].'%';?></td>
                                  
                        
                          <td>
                                  <?php echo $data1['Cause'];?></td>
                                  
                    <td>
                                  
                                     <?php echo number_format($data1['credit_amt']+$data1['admin_charge']+$data1['tds'],2).'('.$data1['TranDescription'].'%)';?>
                        </td>
                                
                              <!--  <td>
                                     <?php echo number_format($data1['admin_charge'],2);?>
                                </td>-->
                               
                          <td><?php echo $data1['receive_date'];?></td>
                         <!-- <td><?php if($data1['status']==0) {
                           echo "Paid";
                          }else if($data1['status']==1) {
                          echo "Pending";
                          }else if($data1['status']==2) {
                          echo "leps";
                          }
                          ?></td>-->
                      </tr>

                      <?php $i++;} ?>
                                        </tbody>
                                    </table>
                                    
                                    <table class="table">
                                        
                                        <tr>
                                            <td> <h3 style="    text-align: center;"> Total Amount: <?=CURRENCY?> <?php echo number_format($uidcredit,2); ?></h3> </td>
                                        </tr>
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