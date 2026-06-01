<?php include("includes/header.php");
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
 $min_amount=1;
 //  print_r($_POST);die();

if(isset($_POST['submit'])){
          $fname=$_FILES['pay_proof']['name'];
        $tmp=$_FILES['pay_proof']['tmp_name'];
        $ext=explode('.', $fname);
        $end=end($ext);
        $pay_proof=uniqid().'.'.$end;
        $loc='cmsadmin/images/'.$pay_proof;
      //  echo $loc;die();
        if ($end!='jpg' && $end!='jpeg' && $end!='png' && $end!='gif' && $end!='svg')
        {
          header('location:epin_request.php?msg=Invalid File');exit;
        }
// echo $f['t_code'];die();        
//   if($_POST['password']==$f['t_code'])
//   {
  $pin=$_POST['pin'];
//   $amnt==$_POST['amount'];
//   $gst=$amount*18/100;
//   $amount=$amnt+$gst;
   $amount=$_POST['amount'];
      $pay=$_POST['pay_method'];
    $desc=$_POST['desc'];
  $user_id=$f['user_id'];
  $total_amt=$pin*$amount;


  for( $i=0; $i<$pin; $i++){
          
          $new_pin = new Pins();
          $pin_no = $new_pin->get_new_pin('pins');
          
          $insert_pin = array(
              'pin_no' => $pin_no,
              'amount' => $amount,
              'status' => 0,
              'imps'=>$pay_proof,
              'crt_date' => date('Y-m-d'),
              'created_by_user' => 'admin',
              'receiver_id' => '',
              'sender_id' => $user_id,
              'used_by'=>'');
    $mxDb->insert_record('pins', $insert_pin);
  }
  
  
    $rand=rand(0000000001,999999999);
    $date=date('Y-m-d');
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount-$total_amt) where user_id='$user_id'");
   mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `pin_request` (`id`, `user_id`, `pin`, `amount`, `description`, `proof`, `status`, `date`) VALUES (NULL, '$user_id', '$pin', '$amount','$desc','$pay', '0','$date')");

  header("location:epin_request.php?msg=Pin Request Send Successfully !");
  exit;

//   }
//   else
//   {
//     header("location:epin_request.php?msg=Wrong Transaction Password !");
//   }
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
        <style>
            .singleBankDetail {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-bottom: 1px solid #c6cbd1;
                margin-bottom: 10px;
                padding: 0 10px 10px 10px;
            }
            .singleBankDetail p {
                font-size: 16px;
                font-weight: 500;
                text-transform: capitalize;
                margin-bottom: 0;
            }
        </style>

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
                                    

                                    <form action="" method="POST" enctype="multipart/form-data">
                                        <fieldset title="1">
                                            <legend>EPURCHASE E PIN </legend>

                                            <div class="row m-t-20">
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="firstname">Number Of Pins</label>
                                                        <input type="text" name="pin" class="form-control" id="price"  placeholder="">
                                                    </div>
                                                    
                                                    <div class="form-group">
                                                        <label for="exampleInputAddress">Amount</label>
                                                        <select class="form-control prc" name="amount" id="exampleInputState">
                                                              <option value="">Please Select Package</option>
                                                                <?php 
                                                                  $fquery=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance");
                                                                  while($queryf1=mysqli_fetch_array($fquery)) {
                                                                  ?>
                                                                  <option value="<?php echo $queryf1['capping'];?>"><?php echo $queryf1['name'];?> ( <?php echo $queryf1['amount'];?> +18% gst)</option>
                                                                  <?php } ?>
                                                            <!--<option value="6490">Direct and Indirect Speech – Mastery(Rs.5500 +18% gst)</option>-->
                                                            
                                                        </select> 
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="exampleInputAddress">Total Amount</label>
                                                        <div class="input-group">
                                                            <span class="input-group-addon"></span>
                                                            <?php ?>
                                                            <output id="result" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" readonly>  </output>
                                                        </div>
                                                    </div> 
                                                    
                                                        <div class="form-group">
                                                        <label for="exampleInputAddress">Company Bank Account</label>
                                                        <div class="input-group">
                                                            <span class="input-group-addon"></span>
                                                            <?php ?>
                                                        <input type="text" name="acc" class="form-control"  placeholder="50145632589678" readonly>
                                                        </div>
                                                        
                                                        
                                                    <div class="form-group">
                                                        <label for="exampleInputAddress">IFSC Code</label>
                                                        <div class="input-group">
                                                            <span class="input-group-addon"></span>
                                                            <?php ?>
                                                        <input type="text" name="code" class="form-control" placeholder="sbin00045" readonly>
                                                        </div>
                                                    </div> 
                                                    
                                                    <div class="form-group">
                                                        <label for="exampleInputAddress">Bank Name</label>
                                                        <div class="input-group">
                                                            <span class="input-group-addon"></span>
                                                            <?php ?>
                                                        <input type="text" name="bank" class="form-control"   placeholder="SBI" readonly>
                                                        </div>
                                                    </div> 

                                                    </div> 
                                                    
                                                    

                                                    

                                                                                 <div class="form-group">
                      <label for="exampleInputAddress">Payment Method</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
 <select class="form-control prc" name="pay_method" id="exampleInputState">
                          <option value="">Payment Method</option>
                          <option value="RTGS">RTGS</option>
                          <option value="NEFT">NEFT</option>
                          <option value="IMPS">IMPS</option>
</select>
                      </div>
                    </div> 


                                                    
                                            <!--    <div class="form-group">-->
                                            <!--            <label for="username">Upload Proof</label>-->
                                            <!--<input class="form-group" type="file" name="pay_proof" style="width: 100px;" required>-->
                                            <!--        </div>     -->

                                                    <div class="form-group">
                                                        <label for="password">Transaction No./UTR</label>
                                                        <input type="text" name='desc' class="form-control" id="password" placeholder="">
                                                    </div>
                                                </div>
                                                
                                           
                                                <div class="col-md-6">
                                                    <div class="bankDetailsContainer">
                                                      
                                                        <h4>Company Bank Details</h4>
                                                        <p>Please use following details to make payment</p>
                                                        <div class="singleBankDetail">
                                                            <p>Cmp name</p>
                                                            <p>ROYAL KING</p>
                                                        </div>
                                                        <div class="singleBankDetail">
                                                            <p>Account No.</p>
                                                            <p>50145632589678</p>
                                                        </div>
                                                         <div class="singleBankDetail">
                                                            <p>IFSC Code.</p>
                                                            <p>sbin00045</p>
                                                        </div>

                                                        <div class="singleBankDetail">
                                                            <p>Branch</p>
                                                            <p>SBI NOIDA</p>
                                                        </div>
                                                    </div>
                                                </div>
                                                    </div> 
                                                <div class="col-md-12">
                                                  <div class="panel">
                                                    <div class="panel-body">
                                                      <input type="submit" name="submit" value="Submit" class="btn btn-primary">  
                                                      </div>
                                                  </div>
                                                </div>
                                            </div>

                                        </fieldset>
                                    </form>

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
<script>
$('.form-group').on('input','.prc',function(){
  var totalSum=0;
$('.form-group  .prc').each(function(){
  var inputVal=$(this).val();
  var fac=document.getElementById("price").value;
  if($.isNumeric(inputVal)){
      totalSum+=parseFloat(inputVal)*parseFloat(fac);
  }
});  
$('#result').text(totalSum);
});
 </script>

    </body>
</html>