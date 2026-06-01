<?php
session_start();

include('lib/config.php');

/*
if(!isset($_SESSION['customerr_id']) && $_SESSION['customerr_id'] == ""){

    $_SESSION['url'] = SITE_URL.'productsThree.php';

    header('Location:dashboard/guest_login.php');

    exit;

}*/



//Add Product into cart



if(isset($_POST["type"]) && $_POST["type"]=='add' && $_POST["quantity"]>0){

    

	foreach($_POST as $key => $value)

	{ //add all post vars to new_product array

		$new_product[$key] = filter_var($value, FILTER_SANITIZE_STRING);

    }



//echo "<pre>";

//print_r($new_product); die;

	//remove unecessary vars

	unset($new_product['type']);

	unset($new_product['return_url']); 



//echo "SELECT * FROM eshop_products WHERE product_id='".$new_product['product_id']."'"; die;

 	//we need to get product name and price from database.

    $statement =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$new_product['product_id']."'");

    $pcart_count = mysqli_num_rows($statement);

    if($pcart_count > 0){

    	while($data=mysqli_fetch_array($statement)){

    	  

            $new_product["product_name"] = $data['product_name']; 

            $new_product["product_price"] = $data['price'];
            
             $new_product["product_dp"] = $data['dp'];

            $new_product["product_bv"] = $data['bv'];

            $new_product['image'] = $data['image'];



            

           // $new_product['fcs']             =   $data['fcs'];

            

            if(isset($_SESSION["cart_products"]) || isset($_SESSION["cart_eshop_products"])){  //if session var already exist

                if(isset($_SESSION["cart_products"][$new_product['product_id']])) //check item exist in eshop_products array

                {

                    unset($_SESSION["cart_products"][$new_product['product_id']]); //unset old array item

                }           

            }

           
$_SESSION["cart_eshop_products"][$new_product['product_id']] = $new_product;
            $_SESSION["cart_products"][$new_product['product_id']] = $new_product; //update or create product session with new item  

            //echo "<pre>";
        $page=$_POST["page"];
           if($page=='1'){
            header('Location:products.php?msg=true');
           }else{
               $pId=$new_product['product_id'];

            header('Location:product_details.php?id='.$pId.'&&msg1=true');
           }
            exit;

        }

    }else{

        header('Location:cart2.php?msg=This Product is Out of Stock.');

        exit;

    }

}





	//update quantity from product session

if(isset($_POST["quantity"]) || isset($_POST["remove_code"])){	

	//update item quantity in product session

	if(isset($_POST["quantity"]) && is_array($_POST["quantity"])){

	 // echo "pl";die();

		foreach($_POST["quantity"] as $key => $value){

		    $statement1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$key."' AND qty >= '$value'");

            $pcart1_count = $data=mysqli_num_rows($statement1);

            if($pcart1_count > 0){

    			if(is_numeric($value)){

    				$_SESSION["cf"][$key]["quantity"] = $value;

    			}

            }else{

                $query_1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$key."'");

                $pcart_data = $data=mysqli_fetch_array($query_1);

                $pro_name = $pcart_data['product_name'];

                header('Location:cart2.php?msg='.$pro_name.' is less than your desired quantity!');

                exit;

            }

		}

	}

	//remove an item from product session

	if(isset($_POST["remove_code"]) && is_array($_POST["remove_code"])){



		foreach($_POST["remove_code"] as $key){

			unset($_SESSION["cart_products"][$key]);
			
			unset($_SESSION["cart_eshop_products"][$key]);

		}	

	}

}

//update quantity from product session

	if(isset($_GET["product_id"]) && isset($_GET["update_qty"]) &&  $_GET["update_qty"] == '1'){

	    $key = $_GET["product_id"];

	    $value = $_GET["qty"];

	    $size = $_GET["size"];

	    $color = $_GET["color"];

	     $statement1 =mysqli_query($GLOBALS["___mysqli_ston"], "select price from eshop_products WHERE product_id='$key'  AND qty >= '$value' LIMIT 1");//AND pv.id = '".$v_id."'

	   // $statement1 =mysqli_query($GLOBALS["___mysqli_ston"], "select pv.id as v_id,pv.price,pv.color,pv.dp from eshop_product_varients as pv WHERE pv.product_id='$key' AND pv.color='$color' AND pv.qty >= '$value' LIMIT 1");//AND pv.id = '".$v_id."'

	    //$statement2 =mysqli_query($GLOBALS["___mysqli_ston"], "select pv.id as v_id,pv.price,pv.color,pv.dp from eshop_product_varients as pv WHERE pv.product_id='$key' AND concat(pv.unit_value,' ', pv.unit_size)='$size' AND pv.s_qty >= '".$value."' LIMIT 1");//AND pv.id = '".$v_id."'

        

        $pcart1_count = mysqli_num_rows($statement1);

        //$pcart2_count = mysqli_num_rows($statement2);

     

        //if($pcart1_count > 0 && $pcart2_count > 0){

        if($pcart1_count > 0){

			if(is_numeric($value)){

				$_SESSION["cart_products"][$key]["quantity"] = $value;
				$_SESSION["cart_eshop_products"][$key]["quantity"] = $value;

				echo 'yes';

				exit;

			}

        }else{

            $query_1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$key."'");

            $pcart_data = $data=mysqli_fetch_array($query_1);

            $pro_name = $pcart_data['product_name'];

            echo $pro_name;

            exit;

        }

	}



//remove an item from product session

    if(isset($_GET["product_id"]) && isset($_GET["remove_code"]) &&  $_GET["remove_code"] == '1'){

        $i = $_GET["product_id"];

        unset($_SESSION["cart_products"][$i]);
        unset($_SESSION["cart_eshop_products"][$i]);

        echo 'yes';

        exit;

    }

	



// $session_id = session_id();

// if(isset($_SESSION['customer_id'])){

//   $userid=$_SESSION['customer_id'];

// }else{

//     $userid=session_id();

// }

// $json=array();

// $cart_id = $_POST['cart_id'];$action = $_POST['action'];

// $quantity = $_POST['quantity'];$product_id = $_POST['product_id'];

// $sql_tem_cart = mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `cart` where (session_id='".$userid."' or (customer_id='".$userid."' and customer_id!='0')) and product_id='".$id."' and status='1'");

// $sql_fetch_cart =mysqli_fetch_array($sql_tem_cart);

// if(count($sql_fetch_cart) > 0){	

// $product=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `eshop_eshop_products` where product_id='".$product_id."' and status='1' order by id"));

// 	if($action=='1'){		

// 		$total_qty_plus =  $sql_fetch_cart['quantity']+1;	

// 	}else if($action=='0'){		

// 		$total_qty_plus =   $sql_fetch_cart['quantity']-1;	

// 	}else if($action=='2'){		

// 		$total_qty_plus =  $sql_fetch_cart['quantity'];	

// 	}

// 	if($total_qty_plus > 0 ){

		

// 	if($product['qty']>=$total_qty_plus && $product['qty']!=0 && $product['qty']!=" "){

// 		// $sqlQ = "UPDATE cart SET quantity='".$total_qty_plus."' where id='".$cart_id."'";



// 		$query =mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE cart SET quantity='".$total_qty_plus."' where id='".$cart_id."'");		

// 			if($query){		

// 				$totCartAmout = 0;

			

// 				$carts =mysqli_query($GLOBALS["___mysqli_ston"],"SELECT eshop_eshop_products.price,cart.quantity  FROM cart left join eshop_eshop_products on(cart.product_id=eshop_eshop_products.product_id) WHERE (cart.session_id='".$userid."' or (cart.customer_id='".$userid."' and cart.customer_id!='0'))  and cart.status='1'");

// 			     $mainprice=0;

// 				$mainsprice=0;

// 			      foreach($carts as $cart){

// 					$totCartAmout+=$cart['price']>0?$cart['price']*$cart['quantity']:$cart['price']*$cart['quantity'];  

// 					$mainprice  += $cart['price']*$cart['quantity'];

// 					$mainsprice += $cart['price']*$cart['quantity']; 

// 				}

// 				//echo "1".','.number_format((float)$cartPrice->total_p, 2, '.', '').','.number_format((float)$totCartAmout, 2, '.', ''); 

				

// 				$json['status']=1;

//                 $a = $product['price'];

//                 $b = str_replace( ',', '', $a );

//                 if( is_numeric( $b ) ) {

//                 $a = $b;

//                 }

// 				$json['price']=$a>0?$a*$total_qty_plus:$a*$total_qty_plus; ;  

// 				$json['discountamount']=number_format($mainprice-$totCartAmout,2);;

// 				$json['total']=number_format($totCartAmout,2);

// 				$json['message']='cart is updated';	



// 			}else{			

// 				$json['status']=0;	

// 				$json['quantity']=$quantity;

// 				$json['message']='Some things went wrong';	

// 			}

// 		}else{

// 			$json['status']=0;	

// 			$json['quantity']=$product['qty'];

// 			$json['message']='Product quantity is out of stock';	

// 		}

// 	}

// }

// echo json_encode($json);

?>