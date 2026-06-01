<?php
include("lib/config.php");
$date=date('Y-m-d');
$query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sell_eshare where unlock_date='Pending'");
while($query1=mysqli_fetch_array($query))
{
	$id=$query1['id'];
	$user_id=$query1['user_id'];
	$units_sold=$query1['units_sold'];
	$status=$query1['status'];
	$invoice_no=$user_id.rand(10000,99999);

	$ecash=$query1['units_sold']*63/100;
	$rpin=$query1['units_sold']*13.5/100;
	$g2pin=$query1['units_sold']*13.5/100;
	$admin=$query1['units_sold']*10/100;

	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$ecash) where user_id='$user_id'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update final_rpin_wallet set amount=(amount+$rpin) where user_id='$user_id'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update final_g2pin_wallet set amount=(amount+$g2pin) where user_id='$user_id'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update admin_e_wallet set amount=(amount+$admin) where user_id='$user_id'");

	  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '$user_id', '0', '$ecash', '0', '123456', '$user_id', '$date', 'E Share Sell', 'E Share to E Cash Convertion', '0', 'E Share to E Cash Convertion', '$invoice_no', 'E Share Sell', '0', 'E Cash Wallet','$urls')");

      mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '$user_id', '0', '$rpin', '0', '123456', '$user_id', '$date', 'E Share Sell', 'E Share to R pin Convertion', '0', 'E Share to R Pin Convertion', '$invoice_no', 'E Share Sell', '0', 'R Pin Wallet','$urls')");

      mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '$user_id', '0', '$g2pin', '0', '123456', '$user_id', '$date', 'E Share Sell', 'E Share to G2 Pin Convertion', '0', 'E Share to G2 Pin Convertion', '$invoice_no', 'E Share Sell', '0', 'G2 Pin Wallet','$urls')");

       mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `admin`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '12345', '0', '$total_amt', '0', '123456', '$user_id', '$date', 'E Share Sell', 'Admin Charge', '0', 'E Share to Admin Wallet Convertion', '$invoice_no', 'E Share Sell', '0', 'Admin Wallet','$urls')");


	mysqli_query($GLOBALS["___mysqli_ston"], "update final_sellpeshare_wallet set amount=(amount-$units_sold) where user_id='$user_id'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update sell_eshare set unlock_date='Success' where id='$id'");
}
?>