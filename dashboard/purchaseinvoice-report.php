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
<?php

if(isset($_POST['sub'])) 
 {
     $pic = $_FILES['transfile']['name']; 
     $tmp_name=$_FILES['transfile']['tmp_name']; 

     $folder="img/";
     date_default_timezone_set("Asia/Calcutta");
     $date = date('h_i_s', time());
     $imageDBpath =$folder.$date.$pic;
     $transno=$_POST['transno'];
     $hid=$_POST['hidden_id'];
     /*validation start*/
    
/*     $check1 = getimagesize($_FILES["transfile"]["tmp_name"]);
     
    if($check1 == false) {
       header("location:purchaseinvoice-report.php?msg=File is not an image.");
       exit(); 
    }*/
    
     $target_dir = "images/";
     $target_file = $target_dir . basename($_FILES["transfile"]["name"]);
     
  $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
     if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" && $imageFileType != "pdf" && $imageFileType != "txt") {
  
     header("location:purchaseinvoice-report.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
      move_uploaded_file($tmp_name,$folder.$date.$pic);
      mysqli_query($GLOBALS['___mysqli_ston'], "update amount_detail set transactionid='$transno',pay_slip='$imageDBpath' where am_id='$hid'");
    
      header("location:purchaseinvoice-report.php?msg=Payment details uploaded successfully.");
 }


     $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from  amount_detail where user_id='$userid' order by am_id desc");
     while($data1=mysqli_fetch_array($data)){
?>

<div class="modal fade" id="pro<?php echo $data1['am_id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Purchase Details</h4>
      </div>
      <div class="modal-body">
        <form method="post" enctype="multipart/form-data">
            <table class="table table-bordered table-hover table-striped">
                 <tr>
                    <td colspan="2"><center><strong style="color:blue;">UPLOAD PAYMENT PROOF</strong></center></td>
                </tr>
                <tr>
                    <td><strong>Enter Transaction Number </strong></td>
                    <td>
                      <input type="text" class="form-control" name="transno" placeholder="Enter Transaction No." value="<?php echo $data1['transactionid'];?>" required>
                      <input type="hidden" name="hidden_id" value="<?php echo $data1['am_id'];?>">
                    </td>
                </tr>
                <?php if(!empty($data1['pay_slip'])){?>
                 <tr>
                    <td colspan="2"><strong>Payment Slip</strong></td>
                </tr>
                <tr>
                    <td colspan="2">
                     <img src="<?php echo $data1['pay_slip'];?>" width="50%"; height="200px;">
                    </td>
                </tr>
              <?php   }
              
              if($data1['status']==0){?>
                <tr>
                    <td><strong>Upload Payment Proof </strong></td>
                    <td>
                      <input type="file" id="transfile" name="transfile" class="form-control" required>
                    </td>
                </tr>
               
                <tr style="text-align: center;">
                    <td colspan="2"><input type="submit" name="sub" value="Submit" class="btn btn-warning"></td>
                </tr>
           <?php  } ?>
            </table>
        </form>
      </div>
    </div>
  </div>
</div>
   <?php }?>

    <!-- Begin page -->
    <div id="wrapper">
      <!-- Top Bar Start -->
      <?php  include("includes/topbar.php"); ?>
      <!-- Top Bar End -->
      <!-- ========== Left Sidebar Start ========== -->
      <?php  include("includes/sidebar.php"); ?>
      <!-- Left Sidebar End -->
      <!-- ============================================================== -->
      <!-- Start right Content here -->
      <!-- ============================================================== -->
      <div class="content-page">
        <!-- Start content -->
        <div class="content">
          <div class="container"><br/>
            <div class="row">
              <div class="col-sm-12">
                <div class="card-box table-responsive">
                  <h4 class="m-t-0"><b>Purchase Invoices</b> &nbsp;<center><span style="float:center;color:red;"><?php echo @$_GET['msg'];?></span></center></h4>
                  <p class="text-muted font-14 m-b-30"></p>
                  <table id="datatable-keytable" class="table table-striped table-bordered">
                    <thead>
                      <tr>
                        <th>S.no</th>
                        <th>Invoice No</th>
                        <th>Product Name</th>
                        <th>PV</th>
                        <th>Total Amount</th>
                        <!--<th>Payment Type</th>-->
                        <th>Purchase Type</th>
                        <th>Date</th>
                        <!--<th>Shipping Address</th>-->
                        <!--<th>Shipping Status</th>-->
                        <th>View Invoice</th>
                        <!--<th>Delivered To</th>-->
                        <!--<th>Action</th>-->
                      </tr>
                    </thead>
                    <tbody>
                        
                        <?php
                            $i=1;
                            $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='$userid'");
                            while($data1=mysqli_fetch_array($data))
                                  {
                                    $count =count($data);
                                    $count1 +=count($data);
                                // print_r($count);die;
                        ?>
                                                   <tr>
                                                   <th scope="row"><?php echo $i;?></th>
                                                   <td><a href="package_purchase_invoice.php?inv=<?php echo $data1['lifejacket_id'];?>"><?php echo $data1['lifejacket_id'];?></a></td>
                                                
                                                   <td>
                                                   <?php $sqlqw1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$data1['package']."'"));
                                                    echo $sqlqw1['name'].' ['.CURRENCY.$data1['amount_diff'].']' ;?>
                                                    </td>
                                                     <td><?php echo $data1['pb_diff'];?></td>
                                                    <td><?php echo $data1['amount_diff'];?></td>
                                                    <td>Enrollment Package</td>
                                                  
                                                   <td><?= globaldate($data1['date']) ?></td>
                                                <td><a href="package_purchase_invoice.php?inv=<?php echo $data1['lifejacket_id'];?>">View Invoice</a></td> <!--<?php echo $data1['lifejacket_id'];?>-->
                                                   
                                                   </tr>
                                                <?php $i++;} ?>
                        
                        
                        
                      <?php
                      
                        $i=$count1+1;
                      //  echo "select * from  amount_detail where user_id='$userid' order by id desc";
                        // exit();
                        $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from  amount_detail where user_id='$userid' order by am_id desc");
                        while($data1=mysqli_fetch_array($data)){
                            
                            $deliverto=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT user_id FROM credit_debit WHERE product_name='".$data1['invoice_no']."'"));
                            $delivertoname=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT first_name,last_name FROM user_registration WHERE user_id='".$deliverto['user_id']."'"));
                      ?>
                        <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><a href="eshop-invoice-details.php?inv=<?php echo $data1['invoice_no'];?>"><?php echo $data1['invoice_no'];?></a></td>
                        <td>
                            <?php $sqlqw1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='".$data1['invoice_no']."'"));
                            echo $sqlqw1['product_name'].' ['.CURRENCY.$sqlqw1['price'].']' ;?>
                        </td>
                        <td><?php echo $data1['pp'];?></td>
                        <td><?php echo $data1['net_amount'];?></td>
                        <td><?php if($data1['buy_type']=='Repurchase'){ echo "Enrollment Package"; }else{ echo "Repurchase"; };?></td>
                           <?php 
                          //  if ($data1['payment_mode2']!='') { 
                          //   echo "(".$data1['payment_mode2'].")";
                          // }?>
                        </td>

                        <td><?= globaldate($data1['purchase_date']) ?></td>
                        
                          
                        <!--<td><?php if($data1['delst']==0){?><a href="update-billing.php?inv=<?php echo $data1['invoice_no'];?>">Manage</a><?php }else{ echo "Not Allowed"; }?></td>-->
                         
                        <td><a href="eshop-invoice-details.php?inv=<?php echo $data1['invoice_no'];?>">View Invoice</a></td>
                           
                                <!-- <td>
                                     <?php if($deliverto['user_id']!=''){?>
                                     <?php echo $deliverto['user_id'];?>/
                                     <br>
                                     <?php echo $delivertoname['first_name'].' '.$delivertoname['last_name'];?>
                                     <?php } ?>
                                 </td>-->
    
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
   