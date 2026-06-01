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
        //   $checkpin = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select transaction_no from fund_request where transaction_no='".$rand."'"));
          $checkpin = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select transaction_no from franchise_paymentproof where transaction_no='".$rand."'"));
          if($checkpin==0){
                   return $rand;
           }
          else{
                   myuniqid();
             }
  }
 
  if ($id!='' && $status=='1' && $useridd!=''){
                $rand = myuniqid();
              //  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `credit_debit` (`transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`,  `Remark`, `invoice_no`,  `status`, `ewallet_used_by`, `current_url`,`admin_charge`) VALUES ('$rand','$useridd','$amount','0','$useridd','123456','$date','Shopping Wallet','Shopping Wallet','Shopping Wallet','$rand','1','Shopping Wallet','$server','0')");
              //  mysqli_query($GLOBALS["___mysqli_ston"],"update final_e_wallet set amount = (amount+$amount) where user_id='$useridd'");
                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `puc_credit_debit` (`transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`,  `Remark`, `invoice_no`,  `status`, `ewallet_used_by`, `current_url`,`admin_charge`) VALUES ('$rand','$useridd','$amount','0','$useridd','Admin','$date','Recharge Wallet','Recharge','Recharge','$rand','0','Poc Wallet','$server','0')");
                mysqli_query($GLOBALS["___mysqli_ston"],"update poc_e_wallet set amount = (amount+$amount) where user_id='$useridd'");

    }
            if($id!='' && $status!='') {
            // mysqli_query($GLOBALS["___mysqli_ston"],"update fund_request set status='$status' where id='$id'");
               mysqli_query($GLOBALS["___mysqli_ston"],"update franchise_paymentproof set status='$status',admin_date='$date',admin_remark='responded' where id='$id'");
            header("location:fund-request-report.php?msg=Fund Request Update Successfully");
           }

?>