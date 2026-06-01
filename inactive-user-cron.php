<?php
//die; exit;
include("lib/config.php");

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where user_rank_name!='Free User'  "); //and user_id='GH686927'
while($rds=mysqli_fetch_array($rd)){
$user_id = $rds['user_id'];

inactive_user($user_id);
}


function inactive_user($user_id){
   $userid=$user_id;
 $date=date('Y-m-d');
 $smartship_date = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where user_id='$userid' GROUP by payment_date order by am_id desc limit 1"));
if($smartship_date['payment_date']!=''){
$expired_date = date('Y-m-d', strtotime($smartship_date['payment_date']. ' +28 days'));
if($date>$expired_date){
    echo $userid.'<br>';
  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET autoship_status='0',autoship_pv='0' where user_id='$userid'" );
}      
}

$countrep = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select am_id from amount_detail where user_id='$userid' "));
if($countrep==0 && $countrep!=''){
    $date=date('Y-m-d');
 $smartship_date2 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select date,sum(pb_diff) as pb from lifejacket_subscription where user_id='$userid' GROUP by date order by id desc limit 1"));
if($smartship_date2['date']!=''){
$bv_total=$smartship_date2['pb'];
$expired_date = date('Y-m-d', strtotime($smartship_date2['date']. ' +28 days'));
if($date>$expired_date){
    echo $userid.'<br>';
  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET autoship_status='0',autoship_pv='0' where user_id='$userid'" );
}      
}
}

}

echo "Closing Done";
   
 /*  function inactive_user($user_id){
   $userid=$user_id;
 $date=date('Y-m-d');
 $smartship_date = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='$userid' order by id desc limit 1"));
if($smartship_date['date']!=''){
$expired_date = date('Y-m-d', strtotime($smartship_date['date']. ' +28 days'));
if($date<$expired_date){
    echo $userid.'<br>';
 // mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `autoship_status`='0' where user_id='$userid'" );
}      
}
}*/
   			    


?>