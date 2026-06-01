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
$_SESSION['rand'] = mt_rand(1111111,9999999); 
$rand=rand(0,1000000);
 $User=$_GET['id'];
 $status=$_GET['status'];
$issue_date=date("Y-m-d");

$amount_usered=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from paymentproof where id='$User'"));
 $amount = $amount_usered['amount'];
  $paymode = $amount_usered['payment_mode'];
  $tranno = $amount_usered['tranno'];
  $user = $amount_usered['user'];
if($status=='1'){
   
  $total=$amount/2;
	
//mysqli_query($GLOBALS['___mysqli_ston'],"update final_e_wallet set amount='$request_amounts1' where user_id='".$amount_usered['user']."'");



  $new_pin = new Pins();
                
                for( $i=0; $i<2; $i++){
                    
                    
                    $pin_no = $new_pin->get_new_pin('pins');
                    
                    $insert_pin = array(
                    
                            'pin_no' => $pin_no,
                            'amount' => $total,
                            'status' => 0,
                            'crt_date' => date('Y-m-d'),
                            'created_by_user' => 'admin',
                            'receiver_id' => $user,
                            'sender_id' => 'admin',
                            'used_by'=>''
                    );
                    
                    // insert record into pins
                    $mxDb->insert_record('pins', $insert_pin);


                  }

mysqli_query($GLOBALS['___mysqli_ston'],"update paymentproof set status='$status' where id='$User'");


}


if($status=='2'){
mysqli_query($GLOBALS['___mysqli_ston'],"update paymentproof set status='$status' where id='$User'");

}
header("location:pending-payment.php?msg= Updated Successfully!");
?>