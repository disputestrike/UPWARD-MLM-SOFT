<?php
include("../lib/config.php");
	//check we have username post var
	if(isset($_POST["product4"]))
	{
	//check if its an ajax request, exit if not

	//try connect to db
	//trim and lowercase username
	$pan =  strtolower(trim($_POST["product4"])); 
	//sanitize username
	$puc = filter_var($puc, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db
$product_arr=array();
	$results = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_code='$pan'"));
	//return total count
	$results1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_code='$pan'"));
//print_r($results);die;
$product_arr['product_name']=$results1['product_name'];
$product_arr['qty']=$results1['qty'];
echo json_encode($product_arr);
	/*if($results==1) {
		    echo "<font color='#009999'><strong>".  $results1['product_name']."  !</strong></font>";
	
	}else{
              echo "<font color='#FF0000'><strong>"."  Product Not Available !"."</strong></font>";
	}*/
	//close db connection
	}
?>