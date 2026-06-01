<?php 
ob_start();
include("header.php");
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

if(isset($_POST['update'])){

if($_POST['amounts']=='')
{
   echo "<script language='javascript'> alert('Enter Details!'); window.location.href='fund-request.php'; </script>";
}

if(is_numeric($_POST['amounts']))
{
}
else
{
   echo "<script language='javascript'> alert('Enter Numbers only!'); window.location.href='fund-request.php'; </script>";
}


 if( $_POST['t_password'] != $f['password'] )
      {
        
          echo "<script language='javascript'> alert('Wrong Password!'); window.location.href='fund-request.php'; </script>";
        }
        
    $countutr=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from franchise_paymentproof where transaction_nu='".trim($_POST['transaction_nu'])."'"));    
    if($countutr>0){
        header("location:fund-request.php?msg=Sorry, From This Transaction Number Already Fund Requested!");
       exit();
    }   
        
        
     $check = getimagesize($_FILES["filess"]["tmp_name"]);
    if($check == false) {
        
        
       header("location:fund-request.php?msg=File is not an image.");
       exit(); 
    }


     //$filename12 = time()."main_".$_FILES["filess"]["name"];

  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["filess"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:fund-request.php?msg=Sorry, file not  allowed.");
       exit();
}
$acc_name = $_POST['account_name'];
$bank_name = $_POST['bank_name'];

//echo $bank_name; die;
$acc_number = $_POST['account_number'];
$branch_name = $_POST['branch_name'];

$account_number = $_POST['account_number'];
$ifsc = $_POST['transaction_nu'];

$brcode = $_POST['branch_code'];

$amounts= $_POST['amounts'];
$date = date('Y-m-d');
$filename12 = $_FILES["filess"]["name"];
$rand = rand('1111111111','9999999999');
move_uploaded_file($_FILES["filess"]["tmp_name"],"paymentproof/" .$filename12);

mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO franchise_paymentproof (`user_id`,`amount`,`transaction_number`, `bank_name`, `acc_name`, `ac_no`, `branch_nm`, `transaction_nu`, `bank_recipt_proof`,  `status`,`datee`, `admin_remark`, `admin_date`) VALUES ('$userid','$amounts','$rand','$bank_name','$acc_name','$acc_number','$branch_name','$ifsc','$filename12','0','$date','','')");

header("location:fund-request.php?msg=Request Send Successfully");
}

?>