<?php 
include('lib/config.php'); 
$c_tot = 0;

    //echo '<pre>'; print_r($_SESSION); 
/*    if($_SESSION["purchase_type"]=='first_buy'){ 
        if(isset($_SESSION["cart_products"])){
            $c_tot = 0;
            foreach($_SESSION["cart_products"] as $cartprod){
                $quantity = $cartprod['quantity'];
                $c_tot = $c_tot+$quantity;
            }
            //$c_tot = count($_SESSION["cart_products"]);
            //var_dump($c_tot); die;
        }

    }*/
  if($_SESSION["repurchase"]){

      if(isset($_SESSION["cart_eshop_products"])){

            //$c_tot1 = count($_SESSION["cart_eshop_products"]);
            $c_tot1 = 0;
            foreach($_SESSION["cart_eshop_products"] as $cartprod1){
                $quantityy = $cartprod1['quantity'];
                $c_tot1 = $c_tot1+$quantityy;
            }
        }
  }
    $totalcount = $c_tot+$c_tot1;
 ?>

