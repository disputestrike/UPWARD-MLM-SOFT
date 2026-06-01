<?php
die;exit;
include("lib/config.php");

$data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` WHERE direct_bv_ds>0 ");
while($data1=mysqli_fetch_array($data))
{
    
    $userid=$data1['user_id'];
   
 direct_bv_distibute($userid);

}

function direct_bv_distibute($userid){
$grand_sv=0;

$query123="and ad.purchase_date>='2024-08-24' and ad.purchase_date<='2024-08-28' ";
 $level=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT ad.*, matrx.level FROM `amount_detail` ad JOIN `matrix_downline` matrx ON ad.user_id = matrx.down_id 
WHERE matrx.income_id = '$userid' $query123");
while($levels=mysqli_fetch_array($level))
{
 if($levels['pp']>0){$self_svss=$levels['pp']; }else{$self_svss=0;}
 $grand_sv=$grand_sv+$self_svss;
}
if($grand_sv>0){
    
echo 'Userid---'.$userid.'---STV--'.$grand_sv.'<br>';

   // echo "update user_registration set direct_bv_ds=(direct_bv_ds+$amount) where user_id='$userid' <br>";
    
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds='$grand_sv' where user_id='$userid'");    
}   
}

echo 'Done';

?>
