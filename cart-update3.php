<?php
//die('Under maintenance!');
session_start();

include('lib/config.php');
$date=date('Y-m-d');
if((!isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] == "")){

    $_SESSION['url'] = SITE_URL.'products.php';
    
	foreach($_POST as $key => $value)

	{ //add all post vars to new_product array

		$new_product[$key] = filter_var($value, FILTER_SANITIZE_STRING);
 
    }
    $pid=$new_product['product_id'];
    if($pid!=''){
        $pid=$new_product['product_id'];
    }else{
       $pid=$_GET['pid']; 
    }
    $type=3; 
    if(isset($_SESSION['customerr_id']) && ($_SESSION['customerr_id'] != "")){

    header('Location:logout.php?type='.$type.'&&pid='.$pid.'');
    
    exit;

}else{

    
    header('Location:dashboard/login.php?type='.$type.'&&pid='.$pid.'');
    
    exit;
}
}





//Add Product into cart

if(isset($_POST["type"]) && $_POST["type"]=='add' && $_POST["quantity"]>0 ){

	foreach($_POST as $key => $value)

	{ //add all post vars to new_product array

		$new_product[$key] = filter_var($value, FILTER_SANITIZE_STRING);

    }
	unset($new_product['type']);

	unset($new_product['return_url']); 
	
	unset($_SESSION['flash_msg']);
	

//  echo "SELECT * FROM eshop_products WHERE product_id='".$new_product['product_id']."'"; die;

 	//we need to get product name and price from database.

    $statement =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$new_product['product_id']."'");

    $pcart_count = mysqli_num_rows($statement);

    if($pcart_count > 0){
        
        // echo "here";die;

    	while($data=mysqli_fetch_array($statement)){

            $new_product["product_name"] = $data['product_name']; 

         $new_product["product_price"] = $data['price'];
         
          $new_product["product_dp"] = $data['dp'];

            $new_product["product_bv"] = $data['bv'];

            $new_product['image'] = $data['image'];
             $new_product['product_size'] = $data['size'];
             
             $new_product['autoship']=$_POST["autoship"];

      $totalpid=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select product_id,customer_id from cart_autoship where product_id='".$new_product['product_id']."'"));
         
  if(($new_product['product_id']!=$totalpid['product_id']) && ($_SESSION['userpanel_user_id']==$totalpid['customer_id'])){           
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `cart_autoship`(`session_id`, `customer_id`, `product_id`, `quantity`, `color`, `cart_price`, `pv`, `size`, `status`, `created_on`) 
VALUES ('".$_SESSION["userpanel_user_id"]."','".$_SESSION['userpanel_user_id']."','".$new_product['product_id']."','".$_POST["quantity"]."','','".$data['dp']."','".$data['bv']."',''".$new_product['product_size']."'','1','$date')");  
}else if($_SESSION['userpanel_user_id']==$totalpid['customer_id']){
 mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE `cart_autoship` SET quantity=(quantity+'".$_POST["quantity"]."') WHERE product_id='".$new_product['product_id']."'");  
}else{
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `cart_autoship`(`session_id`, `customer_id`, `product_id`, `quantity`, `color`, `cart_price`, `pv`, `size`, `status`, `created_on`) 
VALUES ('".$_SESSION["userpanel_user_id"]."','".$_SESSION['userpanel_user_id']."','".$new_product['product_id']."','".$_POST["quantity"]."','','".$data['dp']."','".$data['bv']."',''".$new_product['product_size']."'','1','$date')");  
}
      $totalcounts=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select product_id from cart_autoship where customer_id='".$_SESSION['userpanel_user_id']."'"));
					$_SESSION['autoship_cart']=$totalcounts;       

           // $new_product['fcs']             =   $data['fcs'];

            

            if(isset($_SESSION["cart_eshop_products"])){  //if session var already exist

                if(isset($_SESSION["cart_eshop_products"][$new_product['product_id']])) //check item exist in eshop_products array

                {

                    unset($_SESSION["cart_eshop_products"][$new_product['product_id']]); //unset old array item

                }           

            }


          //  $_SESSION["cart_eshop_products"][$new_product['product_id']] = $new_product; //update or create product session with new item  

            //echo "<pre>";

            //print_r($_SESSION["cart_eshop_products"]); die;

          //  $_SESSION["count"] = count($_SESSION["cart_eshop_products"]);
            
          //  $_SESSION['flash_msg']='Product Added Successfully';
            
            /*header('Location:products.php');
            
            exit;*/
          $page=$_POST["page"];
           if($page=='1'){
            header('Location:products.php?msga=true');
           }else{
               $pId=$new_product['product_id'];

            header('Location:product_details.php?id='.$pId.'&&msga1=true');
           }
            exit;

        }

    }else{
        unset($_SESSION['flash_msg']);
        header('Location:cart3.php?msg=This Product is Out of Stock.');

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

    			//	$_SESSION["cf"][$key]["quantity"] = $value;
    					unset($_SESSION['flash_msg']);

    			}

            }else{

                $query_1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$key."'");

                $pcart_data = $data=mysqli_fetch_array($query_1);

                $pro_name = $pcart_data['product_name'];
     
              

            
                
                	unset($_SESSION['flash_msg']);

                header('Location:cart3.php?msg='.$pro_name.' is less than your desired quantity!');

                exit;

            }

		}

	}

	//remove an item from product session

	if(isset($_POST["remove_code"]) && is_array($_POST["remove_code"])){



		foreach($_POST["remove_code"] as $key){

			unset($_SESSION["cart_eshop_products"][$key]);
				unset($_SESSION['flash_msg']);
				unset($_SESSION['autoship_cart']);
		 mysqli_query($GLOBALS["___mysqli_ston"], "delete from `cart_autoship` WHERE product_id='".$key."'");  		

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

        $pcart1_count = mysqli_num_rows($statement1);

        //if($pcart1_count > 0 && $pcart2_count > 0){

        if($pcart1_count > 0){

			if(is_numeric($value)){

			//	$_SESSION["cart_eshop_products"][$key]["quantity"] = $value;
				
					unset($_SESSION['flash_msg']);
					
					 $query_1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cart_autoship WHERE product_id='".$key."'");
                     $pcart_data = $data=mysqli_fetch_array($query_1);
                      $pro_pv = $pcart_data['pv'];
                       $pro_price = $pcart_data['cart_price'];
                        $pro_pv_qty = $pcart_data['pv']*$value;
                        $pro_price_qty = $pcart_data['cart_price']*$value;

              mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE `cart_autoship` SET quantity='$value',pv='$pro_pv_qty',cart_price='$pro_price_qty' WHERE product_id='".$key."'");  

				echo 'yes';

				exit;

			}

        }else{

            $query_1 =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$key."'");

            $pcart_data = $data=mysqli_fetch_array($query_1);

            $pro_name = $pcart_data['product_name'];
            

            
            	unset($_SESSION['flash_msg']);
            		unset($_SESSION['autoship_cart']);
            echo $pro_name;

            exit;

        }

	}


//remove an item from product session

    if(isset($_GET["product_id"]) && isset($_GET["remove_code"]) &&  $_GET["remove_code"] == '1'){

        $i = $_GET["product_id"];

        unset($_SESSION["cart_eshop_products"][$i]);
        	unset($_SESSION['flash_msg']);
        		unset($_SESSION['autoship_cart']);
		 mysqli_query($GLOBALS["___mysqli_ston"], "delete from `cart_autoship` WHERE product_id='$i'");  		
        echo 'yes';

        exit;

    }

?>