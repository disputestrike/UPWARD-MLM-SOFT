<?php
include("header.php");
$ids=$_GET['id'];
if($ids!='')
{

$userid=$f['user_id'];
$fder=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from sell_eshare where id='$ids'"));

$amount=$fder['eshare_purchase_amount'];
$price=$fder['eshare_rate'];
$cc=$fder['units_sold'];
$priceid=$fder['eshare_group_id'];
$remark='E Share Relisting';
$case=$remark;
$batch_no=$fder['batch_no'];
$rand=rand(10000000,99999999);
$wallts='final_eshare_wallet';
      $defcd='E Share Wallet';
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
mysqli_query($GLOBALS["___mysqli_ston"], "update final_eshare_wallet set amount=(amount+$cc) where user_id='".$f['user_id']."'");

 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `buy_eshare` (`id`, `user_id`, `available_eshare`, `eshare_purchase_amount`, `eshare_rate`, `units_sold`, `eshare_group_id`, `purchase_date`, `present_spin`, `remaining_spin`, `status`, `posted_date`, `lock_date`,`unlock_date`,`invoice_no`,`pin_type`,`batch_no`) VALUES (NULL, '".$fder['user_id']."', '', '$amount', '$price', '$cc', '$priceid', '".date('Y-m-d h:i:s')."', '$remark', '', '0', '".date('Y-m-d')."','".date('Y-m-d')."','','$rand','$case','$batch_no')");


   mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`, `ts`, `current_url`) VALUES (NULL, '$rand
', '$userid', '$cc', '0', '0', '$userid', '123456', '".date('Y-m-d')."', '$remark',  '$remark', '$case','Fund Credited By Admin', '$rand', 'Fund Credited', '0', '$defcd', CURRENT_TIMESTAMP, '$urls')");


 mysqli_query($GLOBALS["___mysqli_ston"], "update sell_eshare set unlock_date='Cancel' where id='$ids'");

header("location:sahrelisting.php?msg=Share relisted successfully");



}

?>