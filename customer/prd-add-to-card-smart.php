<?php include_once("../lib/config.php");

$sub_id = $_GET['edit'];

$data =  mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT invoice_no FROM customer_smartship where stripe_subscription_id = '$sub_id'"));

$inv = $data['invoice_no'];

if($sub_id){
    $action = "billing-edit-smartship.php?inv=$inv&sub=$sub_id";
}else{
    $action = "billing-smartship.php";
}


unset($_SESSION["scart_products"]);
// echo '<pre>';
// print_r($_POST);
// echo '</pre>';


$_SESSION["smart_name"] =  $_POST['smart_name'];



$sproduct_id = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT product_id FROM eshop_products");

// echo '<pre>';
// print_r($product_id);
// echo '</pre>';


while($idd2=mysqli_fetch_array($sproduct_id)){
    
    $idd3 = $idd2['product_id'];
    // echo '<br>';
    
    if ($_POST['sqty_'.$idd3] != '0'){
        
  
        $statement1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='$idd3' LIMIT 1");
        while($data1=mysqli_fetch_array($statement1)){
    	
            $snew_product["sproduct_name"] = $data1['product_name']; 
            $snew_product["sproduct_price"] = $data1['price'];
            $snew_product["sproduct_dp"] = $data1['dp'];
            $snew_product["sproduct_gst"] = $data1['product_gst'];
            $snew_product['sproduct_qty'] = $_POST['sqty_'.$idd3];
           
            $snew_product["sproduct_id"] = $data1['product_id'];
            $snew_product["sproduct_pv"] = $data1['bv'];
         
            if(isset($_SESSION["scart_products"])){
                 if(isset($_SESSION["scart_products"][$idd3])){
                    unset($_SESSION["scart_products"][$idd3]); 
                }             
            }
            $_SESSION["scart_products"][$idd3] = $snew_product;
        }
    }
    
}
	//header("location:billing.php");
?>

<form method="post" name="paymentForm" id="myForm" action="<?= $action ?>">
    
    <input type="hidden" name="pay_mode" value="Activation Wallet">
</form>

<script>
        // Get the form element
        var myForm = document.getElementById("myForm");
        // Submit the form on page load
        myForm.submit();
</script>
