<?php include("includes/header.php");
// if ($f['kyc_status']=='1') {
//   header("location:index.php");
// }
$uid = $_SESSION['userpanel_user_id'];

if (isset($_POST['agreement'])) 
 {
     $tmp_name=$_FILES['id_proof_image']['tmp_name']; 
     $pic = $_FILES['id_proof_image']['name']; 
     /*$tmp_name1=$_FILES['id_proof_image1']['tmp_name']; 
      $pic1 = $_FILES['id_proof_image1']['name']; */
     $folder="img/";
     date_default_timezone_set("Asia/Calcutta");
     $date = date('h_i_s', time());
     $imageDBpath =$folder.$date.$pic;
       /*$imageDBpath1 =$folder.$date.$pic1;*/
    $id_number=$_POST['id_number'];
    $check_yes=$_POST['yes'];
    $hid=$_POST['hidden_id'];
    /*validation start*/
    
    $check1 = getimagesize($_FILES["id_proof_image"]["tmp_name"]);
     $check2 = getimagesize($_FILES["id_proof_image1"]["tmp_name"]);
    if($check1 == false && $check2 == false) {
        
        
       header("location:update_kyc.php?msg=File is not an image.");
       exit(); 
    }
//echo $hid; die();

    /*validation end*/
  move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS['___mysqli_ston'], "update agreement_proof_list set user_id='$uid',id_number='$id_number',id_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$hid'");
    
    header("location:kyc_status.php");
 }

if (isset($_POST['sub'])) 
 {
     $tmp_name=$_FILES['id_proof_image']['tmp_name']; 
     $pic = $_FILES['id_proof_image']['name']; 
     $tmp_name1=$_FILES['id_proof_image1']['tmp_name']; 
      $pic1 = $_FILES['id_proof_image1']['name']; 
     $folder="img/";
     date_default_timezone_set("Asia/Calcutta");
     $date = date('h_i_s', time());
     $imageDBpath =$folder.$date.$pic;
       $imageDBpath1 =$folder.$date.$pic1;
    $id_number=$_POST['id_number'];
    $check_yes=$_POST['yes'];
    $hid=$_POST['hidden_id'];
    /*validation start*/
    
    $check1 = getimagesize($_FILES["id_proof_image"]["tmp_name"]);
     $check2 = getimagesize($_FILES["id_proof_image1"]["tmp_name"]);
    if($check1 == false && $check2 == false) {
        
        
       header("location:update_kyc.php?msg=File is not an image.");
       exit(); 
    }


     $filename12 = time()."main_".$_FILES["id_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["id_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_kyc.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
      move_uploaded_file($tmp_name1,$folder.$date.$pic1);
  move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS['___mysqli_ston'], "update id_proof_list set user_id='$uid',id_number='$id_number',id_image='$imageDBpath',id_image1='$imageDBpath1',id_checkbox='$check_yes',status='0' where id='$hid'");
    
    header("location:kyc_status.php");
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
      $pancard_name=$_POST['pancard_name'];
    $check_yes=$_POST['yes'];
    $status = $_POST['status'];
     $h_panid=$_POST['hidden_pan_id'];
    /*validation start*/
    
    $check = getimagesize($_FILES["pancard_proof_image"]["tmp_name"]);
    if($check == false) {
        
        
       header("location:update_kyc.php?msg=File is not an image.");
       exit(); 
    }


     $filename12 = time()."main_".$_FILES["pancard_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["pancard_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_kyc.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/
   
  move_uploaded_file($tmp_name,$folder.$date.$pic);
   mysqli_query($GLOBALS['___mysqli_ston'], "update pancard_proof_list set user_id='$uid',pancard_number='$pan_number',pancard_name='$pancard_name',pancard_image='$imageDBpath',id_checkbox='$check_yes',status='0' where id='$h_panid'");
    header("location:kyc_status.php");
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
   mysqli_query($GLOBALS['___mysqli_ston'],"update address_proof_list set user_id='$uid',address_proof='$add_proof',address_proof_image='$imageDBpath',address_proof_image2='$imageDBpath2',id_checkbox='$check_yes',status='0' where id='$h_addid'");
       header("location:kyc_status.php");
 }

    
// if (isset($_POST['bank'])) 
//  {
//       $tmp_name=$_FILES['bank_recipt_proof_image']['tmp_name']; 
//       $pic = $_FILES['bank_recipt_proof_image']['name']; 
//       $folder="img/";
//    date_default_timezone_set("Asia/Calcutta");
//       $date = date('h_i_s', time());
//       $imageDBpath =$folder.$date.$pic;
//     $bank_name=mysql_escape_string($_POST['bank_name']);
//     $acc_number=$_POST['acc_number'];
//     $check_yes=$_POST['yes'];
//     $status = $_POST['status'];

//     move_uploaded_file($tmp_name,$folder.$date.$pic);
//     mysqli_query($GLOBALS['___mysqli_ston'],"insert into bank_statement_proof_list (user_id,bank_name,bank_recipt_proof,id_checkbox,status) values ('$uid','$bank_name','$imageDBpath','$check_yes','0')");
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
        
        
       header("location:update_kyc.php?msg=File is not an image.");
       exit(); 
    }


     $filename12 = time()."main_".$_FILES["bank_recipt_proof_image"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["bank_recipt_proof_image"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update_kyc.php?msg=Sorry, file not  allowed.");
       exit();
}
    /*validation end*/

    move_uploaded_file($tmp_name,$folder.$date.$pic);
   
$checker=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE bank_statement_proof_list SET bank_name='$bank_name',acc_name='$acc_name',ac_no='$ac_no',branch_nm='$branch_nm',swift_code='$swift_code',bank_recipt_proof='$imageDBpath',id_checkbox='$check_yes',status='0' where user_id='$uid'");
  
   
    if ($checker) {
      mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE user_registration set acc_name='$acc_name', ac_no='$ac_no', branch_nm='$branch_nm', bank_nm='$bank_name', swift_code='$swift_code' where user_id='$uid'");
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
                  <h4 class="panel-title">All Important Documents</h4>
                </header>
<div class="panel-body">
<?php
if(isset($_REQUEST['agreeproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Agreement File Upload</th>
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
                            Manage Agreement Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_id'];?></span>
                        </header>
                                    
                        <div class="panel-body">
           

                     
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                                 <!--<td width="20%">
                                     <input type="text" name="id_number" class="form-control" placeholder="Id Number"  style="width:300px;"  required>
                                    </td>-->
                    
                                    
                                    <td width="20%">
                                    <input type="file" id="id_proof_image" name="id_proof_image" >
                                    </td>
                                    
                                
                                     <td width="20%">
                                     <label><input type="checkbox" name="yes" value="0"></label>
                                     </td>
                                 
                                   
                                     <input type="hidden" name="hidden_id" value="<?php echo $_REQUEST['agreeproof']?>">
                                     
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="agreement" value="Submit">
                                    </td>
                                  
                                  
                                
                            </form>
                            
                        
                                  </div>
                    

                    </section>
                </div>
       </tr>
 </tbody>
 
</table>
</div>
<?php
}
?>    
    
<?php
if(isset($_REQUEST['idproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Aadhar Proof Number</th>
        <th width="20%">Aadhar Proof  Image Upload</th>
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
                            Manage Aadhar Card Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_id'];?></span>
                        </header>
                                    
                        <div class="panel-body">
           

                     
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                                 <td width="20%">
                                     <input type="text" name="id_number" class="form-control" placeholder="Id Number"  style="width:300px;"  required>
                                    </td>
                    
                                    
                                    <td width="20%">
                                    <input type="file" id="id_proof_image" name="id_proof_image" >
                                    </td>
                                    
                                
                                     <td width="20%">
                                     <label><input type="checkbox" name="yes" value="0"></label>
                                     </td>
                                 
                                   
                                     <input type="hidden" name="hidden_id" value="<?php echo $_REQUEST['idproof']?>">
                                     
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="sub" value="Submit">
                                    </td>
                                  
                                  
                                
                            </form>
                            
                        
                                  </div>
                    

                    </section>
                </div>
       </tr>
 </tbody>
 
</table>
</div>
<?php
}
?>
<?php
if(isset($_REQUEST['panproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Pan Card Number</th>
        <th width="20%">Pan Card Image Upload</th>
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
                            Manage Pan Card Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_pan'];?></span>
                        </header>
                                  
                        <div class="panel-body">
                            
                              
                                     
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                         
                                 <td width='20%'>
                                     <input type="text"  style="width:300px;"  name="pan_number" class="form-control" placeholder="Pan Card Number" value="<?php echo $data_pan['pancard_number']; ?>" required><br>
                                                                          <input type="text"  style="width:300px;"  name="pancard_name" class="form-control" placeholder="Pan Card Name" value="<?php echo $data_pan['pancard_name']; ?>" required>

                                    </td>
                    
                                    
                                    <td width='20%'>
                                    <input type="file" id="pancard_proof_image" name="pancard_proof_image" >
                                    </td>
                                   
                                     <td width='20%'>
                                     <label><input type="checkbox" name="yes"  value="0"></label>
                                     </td>
                                 
                                     
                                    <input type="hidden" name="hidden_pan_id" value="<?php echo $_REQUEST['panproof']; ?>">
                                    
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="pancard" value="Submit">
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
<?php
if(isset($_REQUEST['addressproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Select Address Proof</th>
        <th width="20%">Upload Address Proof(Front)</th>
        <th width="20%">Upload Address Proof(Back)</th>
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
                            Manage Address Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_add'];?></span>
                        </header>
                                
                        <div class="panel-body">
                        
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                         
                                <td width='20%'>
                                      <select name="add_proof" class="form-control">
                                   <option value="Adhar Card">Adhar Card</option>
                                   <option value="Passport" >Passport</option>
                                    <option value="Driving License" >Driving License</option>
                                     <option value="Voter Id" >Voter Id</option>
                                       <option value="Others" >Others</option>
                                       </select>
                                    
                                 </td>
                    
                                    
                               <td width='20%'>
                                    <input type="file" id="address_proof_image" name="address_proof_image">
                                    </td>

                                    <td width='20%'>
                                    <input type="file" id="address_proof_image2" name="address_proof_image2">
                                    </td>
                                    
                          <td width='20%'>
                                     <label><input type="checkbox" name="yes" value="0"></label>
                                     </td>
                               
                                       <input type="hidden" name="hidden_add_id" value="<?php echo $_REQUEST['addressproof']; ?>">
                                    
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="address" value="Submit">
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

<?php
if(isset($_REQUEST['signproof']))
{
?>
 <div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="20%">Upload Signature</th>
        <th width="20%">Upload Signature Proof</th>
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
                            Manage Address Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_add'];?></span>
                        </header>
                                
                        <div class="panel-body">
                        
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                         
                                <td width='20%'>Upload Signature
                                    <!--   <select name="add_proof" class="form-control">
                                   <option value="Adhar Card"  >Adhar Card</option>
                                   <option value="Voter Id" >Voter Id</option>
                                    <option value="Driving License" >Driving License</option>
                                       </select> -->
                                    
                                 </td>
                    
                                    
                               <td width='20%'>
                                    <input type="file" id="sign_proof_image" name="sign_proof_image">
                                    </td>
                                    
                          <td width='20%'>
                                     <label><input type="checkbox" name="yes" value="0"></label>
                                     </td>
                               
                                       <input type="hidden" name="hidden_sign_id" value="<?php echo $_REQUEST['signproof']; ?>">
                                    
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="sign" value="Submit">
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
<?php
if(isset($_REQUEST['bankproof']))
{
?>
<div class="table-responsive">          
  <table class="table">
    <thead>
      <tr>
        <th width="40%">Bank Details</th>

         <th width="20%">Bank Reciept Upload</th>
       <th width="10%">Self Approved</th>
        <th width="10%" >Admin Approval</th>
        <th width="20%">Action</th>
      </tr>
    </thead>
    
 <tbody>
      <tr>
          
      <div class="row">
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                            Manage Bank Details Proof<span style="float:right;color:red;"><?php echo @$_GET['msg_bank'];?></span>
                        </header>
                               
                        <div class="panel-body">
                          
                            <form class="form-horizontal" enctype="multipart/form-data" role="form" method="post">
                         
                                 <td width='40%'>
                                     <!-- <textarea name="bank_name" rows="5" col="5"  required> </textarea> -->
                                     <div class="form-group">
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="account1" value="" placeholder='Account Name' class="form-control" style="width:300px;"  >
                      </div>
                    </div>

           <div class="form-group">
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="account2" value="" class="form-control" placeholder='Account Number'  style="width:300px;" >
                      </div>
                    </div>
                <div class="form-group">
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="account3" value="" class="form-control" placeholder='Bank Name'  style="width:300px;" >
                      </div>
                    </div>
              
                <div class="form-group">
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="account4" value="" class="form-control" placeholder='Branch Name'  style="width:300px;" >
                      </div>
                    </div>
              
                <div class="form-group">
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="account5" value="" class="form-control" placeholder='Ifsc / Swift Code'  style="width:300px;" >
                      </div>
                </div>
              

                </div>
                </td>
                             
                                    
                                    <td width='20%'>
                                    <input type="file" id="bank_recipt_proof_image" name="bank_recipt_proof_image" >
                                    </td>
                                   
                                     <td width='20%'>
                                     <label><input type="checkbox" name="yes"  value="0"></label>
                                     </td>
                                 
                                 
                                    
                                    <input type="hidden" name="hidden_bank_id" value="<?php echo $_REQUEST['bankproof']; ?>">
                                    
                                  
                                    <td width="20%">
                                        <input type="submit" class="btn btn-primary" name="bank" value="Submit">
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