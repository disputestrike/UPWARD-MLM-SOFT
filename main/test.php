<?php
$username='nakul';
$pass=123456;
$recipient=9837634185;
  



      $message=urlencode("Hello ".$username." Your password is ".$pass."  . Regards Rootpure Marketing Pvt. Ltd."); 
                         $curl11=curl_init();
                       curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
                         curl_exec($curl11);
                         curl_close($curl11);

?>