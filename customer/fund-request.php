<?php include("includes/header.php");

if(isset($_POST['submit'])){
   // print_r($_POST);die;
    $date = date('Y-m-d');
    $amount =$_POST['amount'];
    $password =$_POST['password'];
    $account_number= $_POST['account_number'];
    $payment_type= $_POST['payment_type'];
    $transaction_number= $_POST['transaction_number'];
    $account_holder_name= $_POST['account_holder_name'];
    $image      =     $_FILES['image']['name'];
    $tem_image  =     $_FILES['image']['tmp_name'];
    $target_dir = "fundimages/".$image;
   
    if($password!=$f['password']){
                                   header('location:fund-request.php?msg= Password Do Not Match');
                                   exit;
                               }
                else{
                    

/*$filename12 = time()."main_".$_FILES["image"]["name"];
$target_dir = "images/";*/
//$target_file = $target_dir . basename($_FILES["image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_dir,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
 header("location:fund-request.php?msg=Sorry, file not  allowed.");
       exit();
}
   $check = getimagesize($_FILES["image"]["tmp_name"]);
    if($check == false) {
        
        
       header("location:fund-request.php?msg=File is not an image.");
       exit(); 
    }


                     move_uploaded_file($tem_image,$target_dir);
                     mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `fund_request` (`user_id`, `amount`, `bank_name`, `payment_mode`, `transaction_number`, `account_name`, `image`, `date`, `status`) VALUES ('".$f['user_id']."','$amount','$account_number','$payment_type','$transaction_number','$account_holder_name','$image','$date','0')");
                     //header('location:fund-request.php?msg=Fund Request Submited Successfully');
                      header('location:fund-report.php?msg=Fund Request Submited Successfully');
                      exit();
                     
                }
    
   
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

                       <div class="row">
<h4 style="color:green;text-align: center;float:right;"><?php echo @$_GET['msg'];?></h4>
            <div class="col-md-6 col-md-offset-3">
<br>
              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Fund Request</h4>
                </header>
               
                   <div class="panel-body">
                     <form action="" method="POST" enctype="multipart/form-data">
						<?php
                            $resos2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where name='".$f['country']."'"));
                         
						
						?>
							 	<div class="form_grid_12">
									<label class="field_title">Enter Amount (<?=$resos2['name'];?> [<?=$resos2['iso'];?>])</label>
									<div class="form_input">
										<input type="text" tabindex="1" name="price" id="price"  class="form-control" required/>
										<input type="hidden" tabindex="1" name="exchange_rate" id="exchange_rate" value="<?=$resos2['rate'];?>" class="form-control" required/>
									</div>
								</div>
							
							
								<div class="form_grid_12">
									<label class="field_title">Enter Amount (USD)</label>
									<div class="form_input">
										<input type="number" tabindex="1" name="amount" id="amount"  class="form-control" readonly required/>
									</div>
								</div>
								
									<div class="form_grid_12">
									<label class="field_title">Select bank in which you deposit the payment</label>
									<div class="form_input">
						<select data-placeholder="Bank"  class="form-control"  tabindex="13" name="account_number" >
						      <option value=""> Select Bank Details</option>
						       <?php
						    $country=$f['country'];
                          $data11=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `admin_bank` WHERE `country` LIKE '%".$country."%'");
                          while($data=mysqli_fetch_array($data11)){
                               ?>
						    <option value="<?php echo $data['bank_name'];?>"> <?php echo $data['bank_name'];?> [ Account Number : <?php echo $data['acc_no'];?>]</option>
						<?php } ?>
						    </select>
									</div>
								</div>
								
									<!--<div class="form_grid_12">
									<label class="field_title">Payment Mode</label>
									<div class="form_input">
										<select data-placeholder="Payment Type"  class="form-control"  tabindex="13" name="payment_type" required>
										     <option value="">Select Payment Mode</option>
										   <option value="Check Deposit">Check Deposit</option>
										   <option value="NEFT">NEFT</option>
										   <option value="IMPS">IMPS</option>
										   <option value="RTGS">RTGS</option>
										   <option value="CASH">CASH</option>
										   <option value="Wallet">Wallet</option>
										   <option value="Credit / Dabit Card">Credit / Debit Card</option>
										    </select>
									</div>
								</div></br></br>-->
								
									<div class="form_grid_12">
									<label class="field_title">Enter Transaction / Reference / UTR Number</label>
									<div class="form_input">
										<input type="text" tabindex="1" name="transaction_number" class="form-control" required/>
									</div>
								</div>
								
									<div class="form_grid_12">
									<label class="field_title">Account Holder Name</label>
									<div class="form_input">
										<input type="text" tabindex="1" name="account_holder_name" class="form-control" required/>
									</div>
								</div>
								
									<div class="form_grid_12">
									<label class="field_title">Payment Proof </label>
									<div class="form_input">
										<input type="file" tabindex="1" name="image" class="form-control" required/>
									</div>
								</div>
								
									<div class="form_grid_12">
									<label class="field_title"> Password</label>
									<div class="form_input">
										<input type="password" tabindex="1" name="password" class="form-control" id="exampleInputAddress" required/>
									</div>
								</div></br>
							
								<div class="form_grid_12">
									<div class="form_input">
										<button type="submit" class="btn btn-primary center-block" name= "submit">Submit</button>
									</div>
								</div>
						</form>
						</div>      

              </section>
            

            </div> <!-- /col-md-6 -->

  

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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$('#price').on('input', function() {
    var percentage = parseFloat($('#exchange_rate').val());
    var inputValue = parseFloat($(this).val());

    // Check if both inputs are valid numbers and amount is greater than 0
    if (!isNaN(percentage) && !isNaN(inputValue) && inputValue > 0) {
        var token = inputValue / percentage;
        var fx = token;
     $('#amount').val(fx.toFixed(3));
    } else {
        // If either input is not a valid number or amount is not greater than 0, clear the result field
        $('#amount').val('');
    }
});


</script>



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
          <script>
                         $(document).ready(function(){
                         $("#demo1,#demo").blur(function(){
                         var pinnumber= $('#demo1').val();
                         var amount= $('#demo').val();
                         var total = pinnumber*amount;
                        $("#demo2").val(total);
                      });
                });
         </script>

    </body>
</html>