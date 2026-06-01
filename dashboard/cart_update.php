<?php

error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors','Off');
@ini_set('error_reporting',0);
ob_start();
include_once("includes/header.php");
	
//add product to session or create new one
if(isset($_POST["type"]) && $_POST["type"]=='add' && $_POST["product_qty"]>0)
{
	foreach($_POST as $key => $value)
	{ //add all post vars to new_product array
		$new_product[$key] = filter_var($value, FILTER_SANITIZE_STRING);
		
    }


	//remove unecessary vars
	unset($new_product['type']);
	unset($new_product['return_url']); 
	
 	//we need to get product name and price from database.
    $statement =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$new_product['product_id']."' LIMIT 1");

$qty=1;
	while($data=mysqli_fetch_array($statement)){
		
		//Add to cart


         $check =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND (pay_type='' OR pay_mode='') and  p_id='".$new_product['product_id']."'"));
        if ($check==0) {

        $pro_name=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$data['product_name']);
      
        mysqli_query($GLOBALS['___mysqli_ston'],"INSERT INTO `purchase_details`(`product_name`, `user_id`, `p_id`, `quantity`, `net_price`, `price`,`discount`, `pv`,`dp`) VALUES ('".$pro_name."','".$f['user_id']."','".$new_product['product_id']."','".$qty."','".($data['price']*$qty)."','".$data['price']."','".$data['discount']."','".$data['points']."','".$data['wholesale_price']."')");
    } }
}


//update or remove items 
if(isset($_POST["product_qty"]) || isset($_POST["remove_code"]))
{		
	//update item quantity in product session
	if(isset($_POST["product_qty"]) && is_array($_POST["product_qty"])){
		foreach($_POST["product_qty"] as $key => $value){
			if(is_numeric($value)){
                mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE purchase_details SET quantity='".$value."' WHERE user_id='".$f['user_id']."' AND p_id='".$key."' AND pay_type='' AND pay_mode=''");
			}
		}
	}
	//remove an item from product session
	if(isset($_POST["remove_code"]) && is_array($_POST["remove_code"])){
		foreach($_POST["remove_code"] as $key){
			mysqli_query($GLOBALS['___mysqli_ston'],"DELETE FROM purchase_details WHERE user_id='".$f['user_id']."' AND p_id='".$key."' AND pay_type='' AND pay_mode=''");
		}

	}
}

//back to return url
$return_url = (isset($_POST["return_url"]))?urldecode($_POST["return_url"]):''; //return url 
header('Location:cart-view.php');


?>