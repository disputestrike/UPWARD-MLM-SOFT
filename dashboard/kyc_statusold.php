<?php include("includes/header.php");// if ($f['kyc_status']=='1') {
//   header("location:index.php");
// }

     $uid = $_SESSION['userpanel_user_id']; 
if (isset($_POST['sub'])) 
 {
     $tmp_name=$_FILES['id_proof_image']['tmp_name']; 
     $tmp_name1=$_FILES['id_proof_image1']['tmp_name']; 
     $pic = $_FILES['id_proof_image']['name']; 
      $pic1 = $_FILES['id_proof_image1']['name']; 
     $folder="img/";
     date_default_timezone_set("Asia/Calcutta");
     $date = date('h_i_s', time());
     $imageDBpath =$folder.$date.$pic;
     $imageDBpath1 =$folder.$date.$pic1;
    $id_number=$_POST['id_number'];
   $id_proof=$_POST['id_proof'];
    $check_yes=$_POST['yes'];
    $hid=$_POST['hidden_id'];
   $check1 = getimagesize($_FILES["id_proof_image"]["tmp_name"]);
    $check2 = getimagesize($_FILES["id_proof_image1"]["tmp_name"]);
    if($check1 == false && $check2 == false) {
        
        
       // header("location:kyc_status.php?msg=File is not an image.");
       // exit(); 
    }
      
  


     $filename12 = time()."main_".$_FILES["id_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["id_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif" && $imageFileType != "pdf" && $imageFileType != "txt") {
  
    header("location:kyc_status.php?msg=Sorry, file not  allowed.");
       exit();
}
     $check = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from id_proof_list where user_id='$uid'"));
     if($check=='1')
     {
    
    move_uploaded_file($tmp_name,$folder.$date.$pic);
      move_uploaded_file($tmp_name1,$folder.$date.$pic1);

   mysqli_query($GLOBALS["___mysqli_ston"], "update id_proof_list set user_id='$uid',id_number='$id_number',id_image='$imageDBpath',id_image1='$imageDBpath1',id_checkbox='$check_yes',status='0' where id='$hid'");
     }
     else {
              move_uploaded_file($tmp_name,$folder.$date.$pic);
               move_uploaded_file($tmp_name1,$folder.$date.$pic1);
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into id_proof_list (user_id,id_proof,id_number,id_image,id_image1,id_checkbox,status) values ('$uid','$id_proof','$id_number','$imageDBpath','$imageDBpath1','$check_yes','0')");
    header("location:kyc_status.php?msg_id= Record Submit successfully..!");
    exit();
    } 
    
 }
 
if (isset($_POST['pancard'])) 
 {
      $tmp_name=$_FILES['pancard_proof_image']['tmp_name']; 
      $pic = $_FILES['pancard_proof_image']['name']; 
      $folder="img/";
      date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
    $pan_number=$_POST['pan_number'];
    $check_yes=$_POST['yes'];
    $status = $_POST['status'];
     $h_panid=$_POST['hidden_pan_id'];
     /*validation start*/
    
    $check = getimagesize($_FILES["pancard_proof_image"]["tmp_name"]);
    if($check == false) {
        
        
       // header("location:kyc_status.php?msg=File is not an image.");
       // exit(); 
    }


     $filename12 = time()."main_".$_FILES["pancard_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["pancard_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif" && $imageFileType != "pdf" && $imageFileType != "txt") {
  
    header("location:kyc_status.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
      $check1 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from pancard_proof_list where user_id='$uid'"));
     if($check1=='1')
     {
          move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS["___mysqli_ston"], "update pancard_proof_list set user_id='$uid',pancard_number='$pan_number',pancard_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$h_panid'");
     }
     else {
    move_uploaded_file($tmp_name,$folder.$date.$pic);
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into pancard_proof_list (user_id,pancard_number,pancard_image,id_checkbox,status) values ('$uid','$pan_number','$imageDBpath','$check_yes','0')");
    header("location:kyc_status.php?msg_pan= Record Submit successfully..!");
    exit();
    } 
 }
    
    
   if (isset($_POST['address'])) 
 {
      $tmp_name=$_FILES['address_proof_image']['tmp_name']; 
      $tmp_name2=$_FILES['address_proof_image2']['tmp_name']; 
      $pic = $_FILES['address_proof_image']['name']; 
      $pic2 = $_FILES['address_proof_image2']['name']; 
      $folder="img/";
      date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
      $imageDBpath2 =$folder.$date.$pic2;
    $add_proof=$_POST['add_proof'];
    $check_yes=$_POST['yes'];
    $status = $_POST['status'];
    $h_addid=$_POST['hidden_add_id'];
    
    
    /*validation start*/
    
    $check = getimagesize($_FILES["address_proof_image"]["tmp_name"]);
    // if($check == false) {
        
        
    //    header("location:update_kyc.php?msg=File is not an image.");
    //    exit(); 
    // }

    //  $check2 = getimagesize($_FILES["address_proof_image2"]["tmp_name"]);
    // if($check2 == false) {
        
        
    //    header("location:update_kyc.php?msg=File is not an image.");
    //    exit(); 
    // }


     $filename12 = time()."main_".$_FILES["address_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["address_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_kyc.php?msg=Sorry, file not  allowed.");
       exit();
}

   $filename12 = time()."main_".$_FILES["address_proof_image2"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["address_proof_image2"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_kyc.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
  
          move_uploaded_file($tmp_name,$folder.$date.$pic);
          move_uploaded_file($tmp_name2,$folder.$date.$pic2);
   mysqli_query($GLOBALS["___mysqli_ston"], "insert into address_proof_list (user_id,address_proof,address_proof_image,address_proof_image2,id_checkbox,status) values ('$uid','$add_proof','$imageDBpath','$imageDBpath2','$check_yes','0')");
       header("location:kyc_status.php");
 }


    if (isset($_POST['sign'])) 
 {
      $tmp_name=$_FILES['sign_proof_image']['tmp_name']; 
      $pic = $_FILES['sign_proof_image']['name']; 
      $folder="img/";
      date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
    // $add_proof=$_POST['add_proof'];
    $check_yes=$_POST['yes'];
    $status = $_POST['status'];
    $h_signid=$_POST['hidden_sign_id'];
    /*validation start*/
    
    $check = getimagesize($_FILES["sign_proof_image"]["tmp_name"]);
    if($check == false) {
        
        
       // header("location:kyc_status.php?msg=File is not an image.");
       // exit(); 
    }


     $filename12 = time()."main_".$_FILES["sign_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["sign_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "docx") {
  
    header("location:kyc_status.php?msg=File Should Be Document Ending With .docx");
       exit();
}
    /*validation end*/
      $check2 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from sign_proof_list where user_id='$uid'"));
     if($check2=='1')
     {
          move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS["___mysqli_ston"], "update sign_proof_list set user_id='$uid',sign_proof_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$h_signid'");
     }
     else {
          move_uploaded_file($tmp_name,$folder.$date.$pic);
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into sign_proof_list (user_id,sign_proof,sign_proof_image,id_checkbox,status) values ('$uid','$add_proof','$imageDBpath','$check_yes','0')");
    header("location:kyc_status.php?msg_sign= Record Submit successfully..!");
    exit();
    } 
 }
    
// if (isset($_POST['bank'])) 
//  {
//       $tmp_name=$_FILES['bank_recipt_proof_image']['tmp_name']; 
//       $pic = $_FILES['bank_recipt_proof_image']['name']; 
//       $folder="img/";
//    date_default_timezone_set("Asia/Calcutta");
//       $date = date('h_i_s', time());
//       $imageDBpath =$folder.$date.$pic;
//     $bank_name=mysqli_escape_string($_POST['bank_name']);
//     $acc_number=$_POST['acc_number'];
//     $check_yes=$_POST['yes'];
//     $status = $_POST['status'];

//     move_uploaded_file($tmp_name,$folder.$date.$pic);
//     mysqli_query($GLOBALS["___mysqli_ston"], "insert into bank_statement_proof_list (user_id,bank_name,bank_recipt_proof,id_checkbox,status) values ('$uid','$bank_name','$imageDBpath','$check_yes','0')");
//     header("location:kyc_status.php?msg_bank= Record Submit successfully..!");
//     exit();
 
//  }

 if (isset($_POST['bank'])) 
 {
      $tmp_name=$_FILES['bank_recipt_proof_image']['tmp_name']; 
      $pic = $_FILES['bank_recipt_proof_image']['name']; 
      $folder="img/";
    date_default_timezone_set("Asia/Calcutta");
      $date = date('h_i_s', time());
      $imageDBpath =$folder.$date.$pic;
    $bank_name=$_POST['account3'];
    $acc_name=$_POST['account1'];
    $ac_no=$_POST['account2'];
    $branch_nm=$_POST['account4'];
    $swift_code=$_POST['account5'];
    $check_yes=$_POST['yes'];
    $status = $_POST['status'];
    
    /*validation start*/
    
    $check = getimagesize($_FILES["bank_recipt_proof_image"]["tmp_name"]);
    if($check == false) {
        
        
       // header("location:kyc_status.php?msg=File is not an image.");
       // exit(); 
    }


     $filename12 = time()."main_".$_FILES["bank_recipt_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["bank_recipt_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif" && $imageFileType != "pdf" && $imageFileType != "txt" ) {
  
    header("location:kyc_status.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/

    move_uploaded_file($tmp_name,$folder.$date.$pic);
    
    $ch1 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='$uid'"));
    
    
    
    if ($ch1 > 0) {
         mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE bank_statement_proof_list SET bank_name='$bank_name',acc_name='$acc_name',ac_no='$ac_no',branch_nm='$branch_nm',swift_code='$swift_code',bank_recipt_proof='$imageDBpath',id_checkbox='$check_yes',status='0' where user_id='$uid'");
        
       
    }else{
        
       $checker=mysqli_query($GLOBALS["___mysqli_ston"], "insert into bank_statement_proof_list (user_id,bank_name,acc_name,ac_no,branch_nm,swift_code,bank_recipt_proof,id_checkbox,status) values ('$uid','$bank_name','$acc_name','$ac_no','$branch_nm','$swift_code','$imageDBpath','$check_yes','0')");
        
    }
   
    if ($checker) {
        mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE user_registration set acc_name='$acc_name', ac_no='$ac_no', branch_nm='$branch_nm', bank_nm='$bank_name', swift_code='$swift_code', bank_details_img='$imageDBpath' where user_id='$uid'");
        
    }
    header("location:kyc_status.php?msg_bank= Record Submit successfully..!");
    exit();
 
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
                  <h4 class="panel-title">KYC Documents</h4>
                </header>
                    <div class="panel-body">


  <div class="col-md-6">
    <div class="m-panel">
      <h4>Manage Id Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_id'];?></span></h4>
      <hr />
      <?php $data_id = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from id_proof_list where user_id='$uid'")); 
                                //   echo "select * from id_proof_list where user_id='$uid'";
                                   ?>
                          
       <?php $data_id_bm = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from id_proof_list where user_id='$uid'")); 
       
       if($data_id_bm=='0' || $data_id['status']=='2') { 
       
        
       ?>

    <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
      <div class="form-group">
        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Select ID Proof</label>
              <div class="col-sm-7">
                <select name="id_proof" class="form-control" required>
                  <option value="Adhar Card" <?php if($data_id['id_proof']=='Adhar Card') { ?> selected <?php } ?> >Adhar Card</option>
                  <option value="Passport" <?php if($data_id['id_proof']=='Passport') { ?> selected <?php } ?> >Passport</option>
                  <option value="Driving License" <?php if($data_id['id_proof']=='Driving License') { ?> selected <?php } ?> >Driving License</option>
                  <option value="Voter Id" <?php if($data_id['id_proof']=='Voter Id') { ?> selected <?php } ?> >Voter Id</option>
                  <option value="Others" <?php if($data_id['id_proof']=='Others') { ?> selected <?php } ?> >Others</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Id Proof Number</label>
              <div class="col-sm-7">
                <input type="text" name="id_number" class="form-control" placeholder="Id Number"  required >
              </div>
            </div>
          </div>
        </div>


        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Front Side Image Upload</label>
              <div class="col-sm-7">
                <input type="file" id="id_proof_image" name="id_proof_image" required="">
              </div>
            </div>
          </div>
        </div>

        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Back Side Image Upload</label>
              <div class="col-sm-7">
                <input type="file" id="id_proof_image1" name="id_proof_image1" required="">
              </div>
            </div>
          </div>
        </div>

        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Self Approved</label>
              <div class="col-sm-7">
                <input type="checkbox" name="yes" value="0">
              </div>
            </div>
          </div>
        </div>

        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Admin Approval</label>
              <div class="col-sm-7">
                <?php if($data_id['status']=='1'){ echo "<b>Approoved</b>";} else if($data_id['status']=='0') { echo "<b>Pending</b>"; }else if($data_id['status']=='2') { ?><b>Cancelled By Admin [ <?php echo $data_id['admin_remark']; ?> ]</b><?php } ?>

                <input type="hidden" name="hidden_id" value="<?php echo $data_id['id']; ?>">
              </div>
            </div>
          </div>
        </div>

        <div class="row" style="margin:0">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Action</label>
              <div class="col-sm-7">
                <input type="submit" class="btn btn-primary" name="sub" value="Submit">
              </div>
            </div>              
          </div>
        </div>  
     </div>
    </form>


    <?php } else {

    ?>



    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Select ID Proof</label>
          <div class="col-sm-7">
            <select name="id_proof" class="form-control">
              <option value="Adhar Card" <?php if($data_id['id_proof']=='Adhar Card') { ?> selected <?php } ?> >Adhar Card</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Id Proof Number</label>
          <div class="col-sm-7">
            <?php echo $data_id['id_number']; ?>
          </div>
        </div>
      </div>
    </div>


    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Front Side Image Upload</label>
          <div class="col-sm-7">
            <img src="<?php echo $data_id['id_image']; ?>" width="50%"/>
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Back Side Image Upload</label>
          <div class="col-sm-7">
            <img src="<?php echo $data_id['id_image1']; ?>" width="50%"/>
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Self Approved</label>
          <div class="col-sm-7">
            <input type="checkbox" name="yes" <?php if($data_id['id_checkbox']=='0') { ?> checked <?php } ?> value="0" disabled="disabled">
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-10">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Admin Approval</label>
          <div class="col-sm-7">
            <?php if($data_id['status']=='1'){ echo "<b>Approoved</b>";} else if($data_id['status']=='0') { echo "<b>Pending</b>"; } ?>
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
              if($data_id['status']=='0')
              {
            ?>
              <a href="update_kyc.php?idproof=<?=$data_id['id']?>" class="btn btn-success">Update</a>
            <?
            }
            ?>
            <span style="color:blue;"><b>Uploaded </b></span>
            <?php } ?>
          </div>

        </div>
    </div>
  </div></div></div>

    
<div class="col-md-6">
    <div class="m-panel">
<h4>Manage Address Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_add'];?></span></h4>
<hr />
<?php $data_add = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from address_proof_list where user_id='$uid'")); ?>
                            
<?php $data_addid = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from address_proof_list where user_id='$uid'")); 
                                if($data_addid=='0' || $data_add['status']=='2')
                                     {
                                     ?>


<form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
  <div class="form-group">
    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Select Address Proof</label>
          <div class="col-sm-7">
            <select name="add_proof" class="form-control" required>
              <option value="Adhar Card" <?php if($data_add['address_proof']=='Adhar Card') { ?> selected <?php } ?> >Adhar Card</option>
              <option value="Passport" <?php if($data_add['address_proof']=='Passport') { ?> selected <?php } ?> >Passport</option>
              <option value="Driving License" <?php if($data_add['address_proof']=='Driving License') { ?> selected <?php } ?> >Driving License</option>
              <option value="Voter Id" <?php if($data_add['address_proof']=='Voter Id') { ?> selected <?php } ?> >Voter Id</option>
              <option value="Others" <?php if($data_add['address_proof']=='Others') { ?> selected <?php } ?> >Others</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Upload Address Proof(Front)</label>
          <div class="col-sm-7">
            <input type="file" id="address_proof_image" name="address_proof_image" required>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Upload Address Proof(Back)</label>
          <div class="col-sm-7">
            <input type="file" id="address_proof_image2" name="address_proof_image2" required>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Self Approved</label>
          <div class="col-sm-7">
            <input type="checkbox" name="yes" <?php if($data_add['id_checkbox']=='0') { ?> checked <?php } ?> value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Admin Approval</label>
          <div class="col-sm-7">
            <?php if($data_add['status']=='0'){ echo "<b>Pending</b>";} else if($data_add['status']=='1') { echo "<b>Approved</b>"; }else if($data_add['status']=='2') { ?><b>Cancelled By Admin[ <?php echo $data_add['admin_remark']; ?> ]</b><?php } ?>
            <input type="hidden" name="hidden_add_id" value="<?php echo $data_add['id']; ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0;height:84px;">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Action</label>
          <div class="col-sm-7">
            <input type="submit" class="btn btn-primary" name="address" value="Submit">
          </div>
        </div>
      </div>
    </div>
  </div></div>
  </div>
</form>
<?php } else {  ?>


<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Select Address Proof</label>
      <div class="col-sm-7">
        <?php echo $data_add['address_proof']; ?>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Upload Address Proof(Front)</label>
      <div class="col-sm-7">
        <img src="<?php echo $data_add['address_proof_image'];?>" width="50%"/>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Upload Address Proof(Back)</label>
      <div class="col-sm-7">
        <img src="<?php echo $data_add['address_proof_image2'];?>" width="50%"/>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Self Approved</label>
      <div class="col-sm-7">
        <input type="checkbox" name="yes" <?php if($data_add['id_checkbox']=='0') { ?> checked <?php } ?> value="0" disabled="disabled">
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Admin Approval</label>
      <div class="col-sm-7">
        <?php if($data_add['status']=='0'){ echo "<b>Pending</b>";} else if($data_add['status']=='1') { echo "<b>Approved</b>"; } ?>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10" style="height:84px;">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Action</label>
      <div class="col-sm-7">
        <?php
          if($data_add['status']=='0')
          {
              ?>
              <a href="update_kyc.php?addressproof=<?=$data_add['id']?>" class="btn btn-success">Update</a>
              <?
              
          }
          ?>
 
 
        <span style="color:blue;"><b>Uploaded </b></span>
      </div>
    </div>
  </div>
  <div class="clearfix"></div>
</div></div></div>



                             <?php } ?>

<div class="clearfix"></div>


<div class="col-md-6">
      <div class="m-panel">
        <h4>Manage PAN Details<span style="float:right;color:red;"><?php echo @$_GET['msg_pan'];?></span></h4>
        <hr />
        <?php $data_pan = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$uid'")); ?>
                                    
        <?php $data_pancrdid = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$uid'")); 
          if($data_pancrdid=='0' || $data_pan['status']=='2')
                                             {
        ?>
        

        <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
          <div class="form-group">
            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Pan Card Number</label>
                  <div class="col-sm-7">
                    <input type="text" id="passport" name="pan_number" class="form-control" placeholder="Pan Card Number" value="<?php echo $data_pan['pancard_number']; ?>" required>
                    <span id="epan" ></span>
                  </div>
                </div>
              </div>
            </div>

            <div class="row" style="margin:0">
              <div class="col-md-12">
                <div class="form-group">
                  <label class="col-sm-5">Pan Card Image Upload</label>
                  <div class="col-sm-7">
                    <input type="file" id="pancard_proof_image" name="pancard_proof_image" required="">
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

                    <input type="hidden" name="hidden_pan_id" value="<?php echo $data_pan['id']; ?>">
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
              <label class="col-sm-5">Pan Card Number</label>
              <div class="col-sm-7">
                <?php echo $data_pan['pancard_number']; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="row mb-10">
          <div class="col-md-12">
            <div class="form-group">
              <label class="col-sm-5">Pan Card Image Upload</label>
              <div class="col-sm-7">
                <img src="<?php echo $data_pan['pancard_image'];?>" width="50%"/>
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
                      <a href="update_kyc.php?panproof=<?=$data_pan['id']?>" class="btn btn-success">Update</a>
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



                         


<div class="col-md-6">
    <div class="m-panel">
<h4>Manage Bank Details Proof<span style="float:right;color:green;"><?php echo @$_GET['msg_bank'];?></span></h4>
<hr />
<?php $data_bank = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='$uid'")); ?>
                            
<?php $data_bnkid = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='$uid'")); 
                                     
                                     if($data_bnkid=='0' || $data_bank['status']=='2')
                                     {
                                     ?>


<form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
  <div class="form-group">
    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group" style="margin-bottom:0;">
          <div class="row" style="margin:0;">
            <label class="col-sm-4">Select Address Proof</label>
            <div class="col-sm-4">
              <input type="text" name="account5" value="" class="form-control" placeholder='Ifsc / Swift Code' id="ifsc_name" required>
                <span  id="ifsc_check"></span>
            </div>
            <div class="col-sm-4">
              <input type="text" name="account2" value="" class="form-control" placeholder='Account Number' required><br />
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <div class="col-sm-4">
            <input type="text" name="account3" value="" class="form-control" placeholder='Bank Name' required id="Bank_Name">
          </div>
          <div class="col-sm-4">
            <input type="text" name="account1" value="" placeholder='Account Name' class="form-control" required >
          </div>
          <div class="col-sm-4">
            <input type="text" name="account4" value="" class="form-control" placeholder='Branch Name' required id="Branch_Name">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Cancelled Cheque Upload</label>
          <div class="col-sm-7">
            <input type="file" id="bank_recipt_proof_image" name="bank_recipt_proof_image" required>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Self Approved</label>
          <div class="col-sm-7">
            <input type="checkbox" name="yes" <?php if($data_bank['id_checkbox']=='0') { ?> checked <?php } ?> value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Admin Approval</label>
          <div class="col-sm-7">
            <?php if($data_bank['status']=='0'){ echo "<b>Pending</b>";} else if($data_bank['status']=='1') { echo "<b>Approved</b>"; }else if($data_bank['status']=='2') { ?><b>Cancelled By Admin[ <?php echo $data_bank['admin_remark']; ?> ]</b><?php } ?>
            <input type="hidden" name="hidden_bank_id" value="<?php echo $data_bank['id']; ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Action</label>
          <div class="col-sm-7">
            <input type="submit" class="btn btn-primary" name="bank" value="Submit">
          </div>
        </div>
      </div>
    </div>
  </div></div>
  </div>
</form>

<?php } else {?>
                   
<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group" style="margin-bottom:0;">
      <div class="row" style="margin:0">
        <label class="col-sm-4">Select Address Proof</label>
        <div class="col-sm-4">
          <input type="text" name="account5" value="<?php echo $data_bank['swift_code'];?>" class="form-control" placeholder='Ifsc / Swift Code' <?php if ($f['kyc_status']==1){ ?> readonly<?php } ?>>
        </div>
        <div class="col-sm-4">
          <input type="text" name="account1" value="<?php echo $data_bank['acc_name'];?>" placeholder='Account Name' class="form-control"  <?php if ($f['kyc_status']==1){ ?> readonly<?php } ?>>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <div class="col-sm-4">
        <input type="text" name="account2" value="<?php echo $data_bank['ac_no'];?>" class="form-control" placeholder='Account Number' <?php if ($f['kyc_status']==1){ ?> readonly<?php } ?>>
      </div>
      <div class="col-sm-4">
        
        <input type="text" name="account3" value="<?php echo $data_bank['bank_name'];?>" class="form-control" placeholder='Bank Name' <?php if ($f['kyc_status']==1){ ?> readonly<?php } ?>>
      </div>
      <div class="col-sm-4">
        
        <input type="text" name="account4" value="<?php echo $data_bank['branch_nm'];?>" class="form-control" placeholder='Branch Name' <?php if ($f['kyc_status']==1){ ?> readonly<?php } ?>>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Cancelled Cheque Upload</label>
      <div class="col-sm-7">
        <img src="<?php echo $data_bank['bank_recipt_proof']; ?>" width="50%"/>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Self Approved</label>
      <div class="col-sm-7">
        <input type="checkbox" name="yes" <?php if($data_bank['id_checkbox']=='0') { ?> checked <?php } ?> value="0" disabled="disabled">
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Admin Approval</label>
      <div class="col-sm-7">
        <?php if($data_bank['status']=='0'){ echo "<b>Pending</b>";} else if($data_bank['status']=='1') { echo "<b>Approved</b>"; } ?>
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
          if($data_bank['status']=='0')
          {
              ?>
              <a href="update_kyc.php?bankproof=<?=$data_bank['id']?>" class="btn btn-success">Update</a>
              <?
              
          }
          ?>
       
        
        <span style="color:blue;"><b>Uploaded </b></span>
      </div>
    </div>
  </div>
</div>

<div class="clearfix"></div>
</div></div>
      
<?php }?>
<!--<div class="clearfix"></div>
<div class="col-md-6">
    <div class="m-panel" style="min-height:290px;">
<h4>Manage Signed Agreement<span style="float:right;color:red;"><?php echo @$_GET['msg_sign'];?></span></h4>
<hr />
                  
<?php $data_sign = mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from sign_proof_list where user_id='$uid'")); ?>

<?php $data_signid = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from sign_proof_list where user_id='$uid'")); 
  if($data_signid=='0' || $data_sign['status']=='2')
       {
       ?>



<form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
  <div class="form-group">
    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Signed Agreement</label>
          <div class="col-sm-7">
            <a class="btn-info btn" href="../images/signed_agreement.docx" download target="_blank">Download</a>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Upload Signed Agreement</label>
          <div class="col-sm-7">
            <input type="file" id="sign_proof_image" name="sign_proof_image" required>
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Self Approved</label>
          <div class="col-sm-7">
            <input type="checkbox" name="yes" <?php if($data_sign['id_checkbox']=='0') { ?> checked <?php } ?> value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Admin Approval</label>
          <div class="col-sm-7">
            <?php if($data_sign['status']=='0'){ echo "<b>Pending</b>";} else if($data_sign['status']=='1') { echo "<b>Approved</b>"; }else if($data_sign['status']=='2') { ?><b>Cancelled By Admin[ <?php echo $data_sign['admin_remark']; ?> ]</b><?php } ?>
            <input type="hidden" name="hidden_sign_id" value="<?php echo $data_sign['id']; ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="row" style="margin:0">
      <div class="col-md-12">
        <div class="form-group">
          <label class="col-sm-5">Action</label>
          <div class="col-sm-7">
            <input type="submit" class="btn btn-primary" name="sign" value="Submit">
          </div>
        </div>
      </div>
    </div>

  </div>
</form>

<?php } else {  ?>
     

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Signed Agreement</label>
      <div class="col-sm-7">
        <a class="btn-info btn" href="../images/signed_agreement.docx" download target="_blank">Download</a>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Upload Signed Agreement</label>
      <div class="col-sm-7">
        <a class="btn-info btn" href="<?= $data_sign['sign_proof_image']?>" download target="_blank">Download</a>
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Self Approved</label>
      <div class="col-sm-7">
        <input type="checkbox" name="yes" <?php if($data_sign['id_checkbox']=='0') { ?> checked <?php } ?> value="0" disabled="disabled">
      </div>
    </div>
  </div>
</div>

<div class="row mb-10">
  <div class="col-md-12">
    <div class="form-group">
      <label class="col-sm-5">Admin Approval</label>
      <div class="col-sm-7">
        <?php if($data_sign['status']=='0'){ echo "<b>Pending</b>";} else if($data_sign['status']=='1') { echo "<b>Approved</b>"; } ?>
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
          if($data_sign['status']=='0')
          {
              ?>
              <a href="update_kyc.php?signproof=<?=$data_sign['id']?>" class="btn btn-success">Update</a>
              <?
              
          }
          ?>
 
 
        <span style="color:blue;"><b>Uploaded </b></span>
      </div>
    </div>
  </div>
</div>

                                       
                             <?php } ?>
                         
                        </div>
-->
                 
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

  $(document).ready(function(){
  $('#ifsc_name').keyup(function(){
    var ifsc_name = $(this).val();
   
    $.ajax({
      type: "POST",
      url: "ifsc_name.php",
      data: { ifsc_name:ifsc_name },
      success: function(data)
      {
if (data==0) {
$('#ifsc_check').show();
       $("#ifsc_check").html('IFSC Code Not Matched'); 
       $('#Bank_Name').val('');
       $('#Branch_Name').val('');      
      }  else{
       
                  var data = JSON.parse(data);
                    $('#Bank_Name').val(data.bank);
                  $('#Branch_Name').val(data.branch);
                  $('#ifsc_check').hide();
      }
      }
    });
  });
});


  $(document).ready(function(){
  $('#bank').keyup(function(){
    var query_string = $(this).val();
   
    $.ajax({
      type: "POST",
      url: "popupsearch.php",
      data: { bank:query_string },
      success: function(data)
      {

        $('#bankresult').html(data);
        $('#bankresult li').click(function(){
          var return_value = $(this).text();

          $('#bank').attr('value', return_value); 
          $('#bank').val(return_value);
          $('#banknm').val(return_value);
          $('#bank_name').attr('value', return_value); 
          $('#bank_name').val(return_value);
          $('#bankresult').html('');
        });
      }
    });
  });
});


$(document).ready(function(){
$('#state').keyup(function(){
  var query_string = $(this).val();
  var bank = $('#bank').val();
  // alert(bank);
  $.ajax({
    type: "POST",
    url: "popupsearch1.php",
    data: { state:query_string,bank:bank },
    success: function(data)
    {
      $('#stateresult').html(data);
      $('#stateresult li').click(function(){
        var return_value = $(this).text();
        $('#state').attr('value', return_value); 
        $('#state').val(return_value);
        $('#statenm').val(return_value);
        $('#stateresult').html('');
      });
    }
  });
  });
});



$(document).ready(function(){
$('#city').keyup(function(){
  var query_string = $(this).val();
  var state = $('#state').val();
  var bank = $('#bank').val();
  // alert(bank);
  $.ajax({
    type: "POST",
    url: "popupsearch2.php",
    data: { city:query_string,citystate:state,citybank:bank },
    success: function(data)
    {
      $('#cityresult').html(data);
      $('#cityresult li').click(function(){
        var return_value = $(this).text();
        $('#city').attr('value', return_value); 
        $('#city').val(return_value);
        $('#citynm').val(return_value);
        
        $('#cityresult').html('');
      });
    }
  });
  });
});

$(document).ready(function(){
$('#branch').keyup(function(){
  var query_string = $(this).val();
  var city = $('#city').val();
  var state = $('#state').val();
  var bank = $('#bank').val();
  // alert(bank);
  $.ajax({
    type: "POST",
    url: "popupsearch3.php",
    data: { branch:query_string,branchcity:city,branchbank:bank,branchstate:state },
    success: function(data)
    {
      $('#branchresult').html(data);
      $('#branchresult li').click(function(){
        var return_value = $(this).text();
        var ifsc= $(this).data('ifsc');
        $('#branch').attr('value', return_value); 
        $('#branch').val(return_value);
        $('#branchnm').val(return_value);
        
        $('#ifsccode').val(ifsc);
        $('#ifscnm').val(ifsc);
        
        $('#ifsc_name').val(ifsc);
       
        $('#branchresult').html('');
      });
    }
  });
  

  // $.ajax({
  //   type: "POST",
  //   url: "popupsearch4.php",
  //   data: { ifbranch : query_string,ifcity : city,ifbank : bank,ifstate : state },
  //   success: function(data)
  //   {
  //     $('#ifsccode').attr('value', data); 
  //     $('#ifsccode').val(data);
  //     $('#ifsc_code').attr('value', data); 
  //     $('#ifsc_code').val(data);
  //   }
  // });
 });
}); 

// $(document).ready(function() {
// $(".brch").change(function (e) {
//  var query_string = $(this).val();
//   var city = $('#city').val();
//   var state = $('#state').val();
//   var bank = $('#bank').val();
//   $.ajax({
//     type: "POST",
//     url: "popupsearch.php",
//     data: { ifbranch:query_string,ifcity:city,ifbank:bank,ifstate:state },
//     success: function(data)
//     {
//        alert(query_string);
//       // $('#ifsc').html(data);
//       $('#ifsc').attr('value', data); 
//         $('#ifsc').val(data);
//     }
//   });

// }); 
// });



</script>   
   <script type="text/javascript">
 
 $(document).ready(function() {
    $("#passport").blur(function (e) {
 var regExp = /[a-zA-z]{5}\d{4}[a-zA-Z]{1}/; 
 var txtpan = $(this).val(); 

 if (txtpan.length == 10 ) { 
  if( txtpan.match(regExp) ){ 
 
   $("#epan").html('PAN match found');
   $("#epan").css('color','#209c1e');
  }
  else {
  
   $("#epan").html('Not a valid PAN number');
   $("#epan").css('color','#e41111');
   event.preventDefault(); 
   $("#passport").val('');
  } 
 } 
 else { 
      
       $("#epan").html('Please enter 10 digits for a valid PAN number');
        $("#epan").css('color','#e41111');
       $("#passport").val('');
       event.preventDefault(); 
 } 

});
    });
</script>
 <script type="text/javascript">
 
 $(document).ready(function() {
    $("#aadhar").blur(function (e) {
  var aadhar = $(this).val();


if(!/^[0-9]+$/.test(aadhar)){
        $("#eaadhar").text("Please enter only numbers");
        $("#eaadhar").css('color','#e41111');
      $("#aadhar").val('');  
    }
    else if(aadhar.length < 12){
        $("#eaadhar").text("Aadhar card number not valid");
        $("#eaadhar").css('color','#e41111');
      $("#aadhar").val('');  
    }
     else if(aadhar.length > 12){
        $("#eaadhar").text("Aadhar card numbers not valid");
      $("#aadhar").val('');  
    }
  else{
     $("#eaadhar").text("");
    }

});
    });
</script>
  </body>
</html>

