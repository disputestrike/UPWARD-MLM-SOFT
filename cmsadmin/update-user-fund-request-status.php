<?php
ob_start();
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(111111111111,99999999999); 
$id=$_GET['id'];
$useridd = $_GET['userid'];
$amount = $_GET['package'];
$status=$_GET['status'];
$date = date('Y-m-d');
$server = $_SERVER['PHP_SELF'];
 
 function myuniqid(){
         $rand= mt_rand(11111111111111,999999999999999);
         $checkpin = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select transaction_number from fund_request where transaction_number='".$rand."'"));
    
          if($checkpin==0){
                   return $rand;
           }
          else{
                   myuniqid();
             }
  }
  
  //echo $id; die;
 
  if ($id!='' && $status=='1' && $useridd!=''){
                $rand = myuniqid();
               mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `credit_debit` (`transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`,  `Remark`, `invoice_no`,  `status`, `ewallet_used_by`, `current_url`,`admin_charge`) VALUES ('$rand','$useridd','$amount','0','$useridd','123456','$date','Fund Transfer','Fund Transfer Approved','Activation Wallet','$rand','1','Activation Wallet','$server','0')");
                mysqli_query($GLOBALS["___mysqli_ston"],"update register_e_wallet set amount=(amount+$amount) where user_id='$useridd'");
              

    }
            if($id!='' && $status!='') {
             mysqli_query($GLOBALS["___mysqli_ston"],"update fund_request set status='$status' where id='$id'");
            header("location:user-fund-request-report.php?msg=Fund Request Update Successfully");
           }

?>