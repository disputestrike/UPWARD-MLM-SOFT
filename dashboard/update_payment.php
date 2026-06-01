<?php include("includes/header.php");

$uid = $_SESSION['userpanel_user_id'];

if (isset($_POST['paycard'])) 
 {
      $tmp_name=$_FILES['proof_image']['tmp_name']; 
      $pic = $_FILES['proof_image']['name']; 
      $folder="img/";
      date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
      $trans_number=$_POST['trans_number'];
      $acc_number=$_POST['acc_number'];
      $check_yes=$_POST['yes'];
    $status = $_POST['status'];
     $h_payid=$_POST['hidden_pay_id'];
    /*validation start*/
    
    $check = getimagesize($_FILES["proof_image"]["tmp_name"]);
    if($check == false) {
        
        
       header("location:update_payment.php?msg=File is not an image.");
       exit(); 
    }


     $filename12 = time()."main_".$_FILES["proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_payment.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
   
  move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS['___mysqli_ston'], "update `payment_proof_list` set user_id='$uid',amount='$amount',trans_number='$trans_number',proof_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$h_payid'");
    header("location:invoice-detail1.php");
 }
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <title>Welcome</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        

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
                  <section id="page-title" class="row">

          <div class="col-md-8" style="float:none;color:#900;text-align: center;font-size: 16px;">
            <!--<h1>Downline Member Report</h1>-->
            <!--<p><a href="#" target="_blank" class="btn btn-danger btn-sm">DataTables documentation</a></p>-->
            <?php echo @$_GET['msg'];?>
          </div>

          <!-- <div class="col-md-4">

            <ol class="breadcrumb pull-right no-margin-bottom">
 
              <li><a href="#">Upload Importent Documents</a></li>
             
            </ol>

          </div> -->
        </section> <!-- / PAGE TITLE -->

        <div class="col-lg-12 center-block" >
                    
                </div>

        <div class="container-fluid">
          <div class="row">

            <div class="col-md-12">

              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">All Important Documents</h4>
                </header>
<div class="panel-body">

<?php
if(isset($_REQUEST['payproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Amount</th>
        <th width="20%">Transaction Number</th>
        <th width="20%">Image Upload</th>
        <th width="20%">Self Approved</th>

        <th width="20%">Action</th>
      </tr>
    </thead>
    
 <tbody>
      <tr>
          
      <div class="row">
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                            Manage Payment Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_pan'];?></span>
                        </header>
                                  
                        <div class="panel-body">
                            
                              
                                     
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                         
                                 <td width='20%'>
                                     <input type="text"  style="width:300px;"  name="amount" class="form-control" placeholder="Amount" value="<?php echo $data_pan['amount']; ?>" required>
                                    </td>
                                    <td width='20%'>
                                     <input type="text"  style="width:300px;"  name="trans_number" class="form-control" placeholder="Transaction Number" value="<?php echo $data_pan['trans_number']; ?>" required>
                                    </td>
                    
                                    
                                    <td width='20%'>
                                    <input type="file" id="proof_image" name="proof_image" >
                                    </td>
                                   
                                     <td width='20%'>
                                     <label><input type="checkbox" name="yes"  value="0"></label>
                                     </td>
                                 
                                     
                                    <input type="hidden" name="hidden_pan_id" value="<?php echo $_REQUEST['payproof']; ?>">
                                    
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="paycard" value="Submit">
                                    </td>
                                
                            </form>
                              
                        </div>

                    </section>
                </div>
             
            </div>
                
 </tbody>
</tr>
</table>
</div>
<?php
}
?>
 </div>
              </section>
            </div> <!-- /col-md-6 -->
          </div>
        </div> <!-- / container-fluid --> 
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

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!-- Sparkline charts -->
        <script src="js/jquery.sparkline.min.js"></script>
        <script src="js/jquery.profile.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

    </body>
</html>