<?php
include("includes/header.php");
/*if(isset($_POST['resend']))
{
  */        $username=strtoupper($f['first_name']);
          $user_id=$f['user_id'];
          $recipient=$_SESSION['telephone'];
          $_SESSION['otp'] = rand(111111,999999);
          
          $message=urlencode("Dear ".$username." Your  New OTP Pin is ".$_SESSION['otp'].". Enter this pin to update profile account.");
          $curl11=curl_init();
	      curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
          curl_exec($curl11);
          curl_close($curl11);
          

header("location:check-profile-otp.php");
//}

?>