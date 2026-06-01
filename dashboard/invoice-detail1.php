<?php include("includes/header.php");// if ($f['kyc_status']=='1') {
//   header("location:index.php");
// }

     $uid = $_SESSION['userpanel_user_id']; 

 
if (isset($_POST['pancard'])) 
 {
      $tmp_name=$_FILES['proof_image']['tmp_name']; 
      $pic = $_FILES['proof_image']['name']; 
      $folder="img/";
      date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
      $trans_number=$_POST['trans_number'];
      $amount=$_POST['amount'];
      $check_yes=$_POST['yes'];
    $status = $_POST['status'];
     $h_payid=$_POST['hidden_pay_id'];
     /*validation start*/
    
    $check = getimagesize($_FILES["proof_image"]["tmp_name"]);
    if($check == false) {

    }


     $filename12 = time()."main_".$_FILES["proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif" && $imageFileType != "pdf" && $imageFileType != "txt") {
  
    header("location:invoice-detail1.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
      $check1 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from `payment_proof_list` where user_id='$uid'"));
     if($check1=='1')
     {
          move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS["___mysqli_ston"], "update `payment_proof_list` set user_id='$uid',amount='$amount',trans_number='$trans_number',proof_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$h_payid'");
     }
     else {
    move_uploaded_file($tmp_name,$folder.$date.$pic);
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into `payment_proof_list` (user_id,amount,trans_number,proof_image,id_checkbox,status) values ('$uid','$amount','$trans_number','$imageDBpath','$check_yes','0')");
    header("location:invoice-detail1.php?msg_pan= Record Submit successfully..!");
    exit();
    } 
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
                  <h4 class="panel-title">Payment Documents</h4>
                </header>
<div class="panel-body">

<div class="clearfix"></div>


<div class="col-md-12">
      <div class="m-panel">
        <h4>Manage Payment Details<span style="float:right;color:red;"><?php echo @$_GET['msg_pan'];?></span></h4>
        <hr />
        <?php $data_pan = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from `payment_proof_list` where user_id='$uid'")); ?>
                                    
        <?php $data_pancrdid = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from `payment_proof_list` where user_id='$uid'")); 
          if($data_pancrdid=='0' || $data_pan['status']=='2')
                                             {
        ?>
        

        <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
          <div class="form-group">
            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Account Number</label>
                  <div class="col-sm-7">
                    <input type="text" id="amount" name="amount" class="form-control" placeholder="Amount" value="<?php echo $data_pan['amount']; ?>" required>
                    <span id="epan" ></span>
                  </div>
                </div>
              </div>
            </div>

           <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Transaction Number</label>
                  <div class="col-sm-7">
                    <input type="text" id="trans_number" name="trans_number" class="form-control" placeholder="Transaction Number" value="<?php echo $data_pan['trans_number']; ?>" required>
                    <span id="epan" ></span>
                  </div>
                </div>
              </div>
            </div>
            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Image Upload</label>
                  <div class="col-sm-7">
                    <input type="file" id="proof_image" name="proof_image" required="">
                  </div>
                </div>
              </div>
            </div>

            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Self Approved</label>
                  <div class="col-sm-7">
                    <input type="checkbox" name="yes" <?php if($data_pan['id_checkbox']=='0') { ?> checked <?php } ?> value="0">
                  </div>
                </div>
              </div>
            </div>

            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Admin Approval</label>
                  <div class="col-sm-7">
                    <?php if($data_pan['status']=='0'){ echo "<b>Pending</b>";} else if($data_pan['status']=='1') { echo "<b>Approoved</b>"; }else if($data_pan['status']=='2') { ?><b>Cancelled By Admin[ <?php echo $data_pan['admin_remark']; ?> ]</b><?php } ?>

                    <input type="hidden" name="hidden_pay_id" value="<?php echo $data_pan['id']; ?>">
                  </div>
                </div>
              </div>
            </div>
              
            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Action</label>
                  <div class="col-sm-7">
                    <input type="submit" class="btn btn-primary" name="pancard" value="Submit">
                  </div>
                </div>
              </div>
            </div>

          </div>
        </form>

        <?php } else { ?>


        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Amount</label>
              <div class="col-sm-7">
                <?php echo $data_pan['amount']; ?>
              </div>
            </div>
          </div>
        </div>
        
        <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Transaction Number</label>
                  <div class="col-sm-7">
                   <?php echo $data_pan['trans_number']; ?>
                    <span id="epan" ></span>
                  </div>
                </div>
              </div>
            </div>

        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Image Upload</label>
              <div class="col-sm-7">
                <img src="<?php echo $data_pan['proof_image'];?>" width="50%"/>
              </div>
            </div>
          </div>
        </div>

        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Self Approved</label>
              <div class="col-sm-7">
                <input type="checkbox" name="yes" <?php if($data_pan['id_checkbox']=='0') { ?> checked <?php } ?> value="0" disabled="disabled">
              </div>
            </div>
          </div>
        </div>

        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Admin Approval</label>
              <div class="col-sm-7">
                <?php if($data_pan['status']=='0'){ echo "<b>Pending</b>";} else if($data_pan['status']=='1') { echo "<b>Approved</b>"; } ?>
              </div>
            </div>
          </div>
        </div>

        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Action</label>
              <div class="col-sm-7">
                <?php
                  if($data_pan['status']=='0')
                  {
                      ?>
                      <a href="update_payment.php?panproof=<?=$data_pan['id']?>" class="btn btn-success">Update</a>
                      <?
                      
                  }
                  ?>
                <span style="color:blue;"><b>Uploaded </b></span>
              </div>
            </div>
          </div>
          
        </div>
<div class="clearfix"></div>
        <?php } ?>

      </div>
    </div>

            
                </div>
              </div>
            </div>

 


            <!-- content -->

              <?php  include("includes/footer.php"); ?>
            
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

<script type="text/javascript">


  </body>
</html>

