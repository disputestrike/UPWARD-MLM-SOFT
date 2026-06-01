<?php include("includes/header.php");

require_once '../stripe/vendor/autoload.php'; 

\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

date_default_timezone_set('Asia/Kolkata');

$data4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_smartship where user_id='$userid' order by id desc limit 1"));
$user_subscription_id = $data4['stripe_subscription_id'];

if($user_subscription_id){
   
   $invoices = \Stripe\Invoice::all([
    'subscription' => $user_subscription_id,
]);

// Sort invoices by creation date in ascending order
usort($invoices->data, function($a, $b) {
    return $a->created - $b->created;
});

// Extract the invoice number from the first invoice
$first_invoice_number = null;
if (!empty($invoices->data)) {
    $first_invoice_number = $invoices->data[0]->number;
}
$data2=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_smartship where stripe_subscription_id='$user_subscription_id' and stripe_invoice_number = 0 order by id asc limit 1"));

if($data2 == 1){
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_smartship set stripe_invoice_number='$first_invoice_number' where stripe_subscription_id='$user_subscription_id' order by id asc limit 1");
}


$invoices1 = \Stripe\Invoice::all([
    'subscription' => $user_subscription_id,
    'limit' => 1, // Limit to only one invoice
]);

// Extract the invoice number from the first invoice
$last_invoice_number = null;
if (!empty($invoices1->data)) {
    $last_invoice_number = $invoices1->data[0]->number;
}

//echo $last_invoice_number;


$invoice_number = $last_invoice_number;

try {
   
    // Retrieve the latest invoice for the subscription
    $latest_invoice = \Stripe\Invoice::all([
        'subscription' => $user_subscription_id,
        'limit' => 1,
        
    ]);
    
    usort($latest_invoice->data, function($a, $b) {
        return $b->created - $a->created;
    });

    // Access the first invoice in the list (the latest one)
    $latest_invoice = $latest_invoice->data[0];

    // Extracting the parameters
    $invoice_number = $latest_invoice->number;
    $plan_period_start = date('Y-m-d H:i:s', $latest_invoice->period_start);
    $plan_period_end = date('Y-m-d H:i:s', $latest_invoice->period_end);
    $created = date('Y-m-d H:i:s', $latest_invoice->created);
    $status = $latest_invoice->status;
    $paid_amount = $latest_invoice->amount_paid / 100;
   
//     $timestamp = 1705365013;
// $datetime = date('Y-m-d H:i:s', $timestamp);
    
//     echo '<pre>';
//     print_r($latest_invoice);
    
//     echo $datetime;

    // Output the extracted parameters
    // echo "Invoice Number: " . $invoice_number . "<br>";
    // echo "Plan Period Start: " . $datetime . "<br>";
    // echo "Plan Period End: " . $plan_period_end . "<br>";
    // echo "Invoice Created: " . $created . "<br>";
    // echo "Invoice Status: " . $status . "<br>";
    
$data3=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_smartship where stripe_subscription_id='$user_subscription_id' and stripe_invoice_number = '$invoice_number'"));

if($data3 == 0 && $status == 'paid'){
    
    $data5=mysqli_query($GLOBALS["___mysqli_ston"], "select * from upcoming_smartship_parcel where user_id='$userid' and invoice_no = '".$data4['invoice_no']."'");
    
    $rand1 = rand(0000000001,9000000000);
    $lfid1=$userid.$rand1;
    
    while($data6=mysqli_fetch_array($data5)){
        mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO smartship_parcel (invoice_no,product_id,product_name,product_qty,user_id,p_amount,delivery_charge,tax,type,payment_status,pv) VALUES 
                        ('$lfid1','".$data6['product_id']."','".$data6['product_name']."','".$data6['product_qty']."','$userid','".$data6['p_amount']."','".$data6['delivery_charge']."','".$data6['tax']."','Renew','1','".$data6['pv']."')");
    }
    
    $newDate = date('Y-m-d H:i:s', strtotime($data4['plan_period_end'] . ' +28 days'));
    
  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO user_smartship (user_id,smart_name,invoice_no,stripe_customer_id,stripe_subscription_id,stripe_invoice_number,paid_amount,customer_name,customer_email,plan_period_start,plan_period_end,created,status,total_pv) VALUES 
                        ('$userid','".$data4['smart_name']."','$lfid1','".$data4['stripe_customer_id']."','$user_subscription_id','$invoice_number','$paid_amount','".$data4['customer_name']."','".$data4['customer_email']."','".$data4['plan_period_end']."','$newDate','$created','active','".$data4['total_pv']."')");

    $dateee= date('Y-m-d');
    
    $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','".$data4['total_pv']."','$position','Smartship PV','$dateee',CURRENT_TIMESTAMP,'0','".$data4['total_pv']."','0')");


    }
    
 
}
    
    
} catch (Exception $e) {
    // Handle any errors
    echo 'Error: ' . $e->getMessage();
}
    
}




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

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0 header-title"><b>Smartship Purchase History <span style="float:right;color:red"><?php echo @$_GET['msg'];?></span>
</b></h4>
<a href="upcoming_smartship_invoice.php">Upcoming Invoice</a>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                         <th>Sr. No</th>
                                            <th>Invoice</th>
                                            <th>Smartship Name</th>
                                             <th>Start Date</th> 
                                             <th>Next Schdule Smartship Date</th> 
                                             <th>Payable Amount</th> 
                                            <th>Smartship Start Date</th>
                                            <!--<th>Upcoming Invoice</th>-->
                                            <!-- <th>Edit</th>-->
                                            <!--<th>Delete</th>-->
                                            
                                        </tr>
                                        </thead>


                                        <tbody>
                                        <?php
                                              $i=1;
                                              $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_smartship where user_id='$userid' and status = 'active' order by id desc");
                                              while($data1=mysqli_fetch_array($data))
                                              {
                                                  
                                                  $paystatus = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select payment_status from smartship_parcel where invoice_no='".$data1['invoice_no']."' limit 1"));
                                                  
                                                  if($paystatus['payment_status'] == '0'){
                                                      $sss = 'Unpaid';
                                                  }else{
                                                      $sss = 'Paid';
                                                  }
                                                  
                                                 ?>
                                                   <tr>
                                                   <th scope="row"><?php echo $i;?></th>
                                               <td><a href="smartship_invoice.php?inv=<?php echo $data1['invoice_no'];?>"><?php echo $data1['invoice_no'];?></a></td>
                                                    <td><?= $data1['smart_name'] ?></td>
                                           <td><?= globaldate($data1['plan_period_start']) ?></td>
                                                 <td><?= globaldate($data1['plan_period_end']) ?></td>
                                                 <td><?php echo $data1['paid_amount'] . ' ('.$sss.')' ?></td>
                                                  
                                                   <td><?= globaldate($data1['created']) ?></td>
                                                   
                                                   <!--<td>1- </td>-->
                                                   
                                                  <!-- <?php
                                                   
                                                   $lfj1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from smartship_parcel where invoice_no='".$data1['invoice_no']."'");
                                                   
                                                   while($data141 = mysqli_fetch_array($lfj1)){ ?>
                                                       
                                                       <td>1- <?php echo  $data141['product_name'];?></td>
                                                       
                                                  <?php }
                                                   
                                                   ?>-->
                                                   
                                                   <?php
                                                   if($i == 1){ ?>
                                                        <!--<td><a href="create-smartship.php?subs=<?= $data1['stripe_subscription_id'] ?>">Edit</a></td>-->
                                                        <!--<td><a href="update-smartship-status.php?subs=<?= $data1['stripe_subscription_id'] ?>">Delete</a></td>-->
                                                    <?php }else{ ?>
                                                    <!--   <td>Completed</td>-->
                                                    <!--<td>Completed</td>-->
                                                   <?php }
                                                   
                                                   ?>
                                                
                                                   
        
                                                   </tr>
                                                <?php $i++;} ?>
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