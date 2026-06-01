<?php include_once("../lib/config.php");
unset($_SESSION["cart_products"]);
//unset($_SESSION["scart_products"]);
// echo '<pre>';
// print_r($_POST);
// echo '</pre>';

// exit;
$pack_id =  $_POST['package_id_3'];


$product_id = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT product_id FROM eshop_products");

$sproduct_id = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT product_id FROM eshop_products");

// echo '<pre>';
// print_r($product_id);
// echo '</pre>';


while($idd1=mysqli_fetch_array($product_id)){
    
    $idd = $idd1['product_id'];
    // echo '<br>';
    
    if ($_POST['qty_'.$idd] != '0'){
        $statement =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='$idd' LIMIT 1");
        while($data=mysqli_fetch_array($statement)){
    	
            $new_product["product_name"] = $data['product_name']; 
            $new_product["product_price"] = $data['price'];
            $new_product["product_dp"] = $data['dp'];
            $new_product["product_gst"] = $data['product_gst'];
            $new_product['product_qty'] = $_POST['qty_'.$idd];
            $new_product['pack_id'] = $pack_id;
            $new_product["product_id"] = $data['product_id'];
            $new_product["product_pv"] = $data['bv'];
         
            if(isset($_SESSION["cart_products"])){
                 if(isset($_SESSION["cart_products"][$idd])){
                    unset($_SESSION["cart_products"][$idd]); 
                }             
            }
            $_SESSION["cart_products"][$idd] = $new_product;
        }
    }
    
}

// while($idd2=mysqli_fetch_array($sproduct_id)){
    
//     $idd3 = $idd2['product_id'];
//     // echo '<br>';
    
//     if ($_POST['sqty_'.$idd3] != '0'){
        
  
//         $statement1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='$idd3' LIMIT 1");
//         while($data1=mysqli_fetch_array($statement1)){
    	
//             $snew_product["sproduct_name"] = $data1['product_name']; 
//             $snew_product["sproduct_price"] = $data1['price'];
//             $snew_product['sproduct_qty'] = $_POST['sqty_'.$idd3];
//             $snew_product['spack_id'] = $pack_id;
//             $snew_product["sproduct_id"] = $data1['product_id'];
//             $snew_product["sproduct_pv"] = $data1['bv'];
         
//             if(isset($_SESSION["scart_products"])){
//                  if(isset($_SESSION["scart_products"][$idd3])){
//                     unset($_SESSION["scart_products"][$idd3]); 
//                 }             
//             }
//             $_SESSION["scart_products"][$idd3] = $snew_product;
//         }
//     }
    
// }
	//header("location:billing.php");
?>


<form method="post" name="paymentForm" id="myForm" action="billing1.php">
     <input type="hidden" name="package_id" value="<?php echo $pack_id;?>">
    <input type="hidden" name="pay_mode" value="Activation Wallet">
    
</form>

<script>
        // Get the form element
        var myForm = document.getElementById("myForm");
        // Submit the form on page load
        myForm.submit();
</script>
