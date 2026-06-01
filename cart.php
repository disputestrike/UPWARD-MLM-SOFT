<?php
session_start();
//print_r($_SESSION["cart_eshop_products"]);die();

include "webAssets/common/header.php";

unset($_SESSION['flash_msg']);

include("includes/header.php");

if(isset($_SESSION["cart_eshop_products"])){
      $total = 0;
    foreach($_SESSION["cart_eshop_products"] as $key => $val){
      $p_price = $val['quantity'] * $val['price'];
      $total   = $total + $p_price;
      
    }
    $_SESSION["ag"] = round($total, 2);
  }
  
  if(isset($_SESSION["cart_eshop_products"])){

        $_SESSION["count"] = count($_SESSION["cart_eshop_products"]);
   }

?>
    
    <link rel="stylesheet" href="assets/css/app.min.css">
<style>


    .cart-section .card {
    border: 1px solid #118acb;
}

.cart-section .card.product-list {
    border: 1px solid #118acb38;
}

.cart-section .btn-get-started {
    font-family: var(--font-primary);
    font-weight: 500;
    font-size: 15px;
    letter-spacing: 1px;
    display: inline-block;
    padding: 14px 40px;
    border-radius: 50px;
    transition: 0.3s;
    color: #118acb;
    background: rgba(17, 138, 203, 0.1);
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.08);
    border: 2px solid rgba(255, 255, 255, 0.1);
    min-width: max-content;
}

.cart-section .btn-get-started:hover {
    border-color: rgba(17, 138, 203, 0.5);
}

.cart-section .trash-icon {
    color: #ce1313;
}
.cart-section .img-cart-item img {
    width: 65px;
}

</style>
<main id="main">
    
    <section class="cart-section">
        <div class="container">
            <div class="row">
             <main class="site-wrapper site-wrapper-reveal">
        <!--== Start Cart Page Wrapper ==-->
        <div class="cart-page-wrapper sp-y">
            <div class="container">
                
                 <div class="row">
                    <div class="col-lg-12"><strong style="text-align:center; color:red;"><?php if(isset($_GET['errmsg'])){ echo $_GET['errmsg'];}?></strong></div>
                 </div>        
                <br>
                 <div class="row">
                   <div class="col-lg-10"></div> <div class="col-lg-2"><strong style="text-align:right;color:blue;"><?php echo strtoupper($_SESSION['purchase_typess']);?></strong></div>
                 </div>        
                <br>
                 <form method="post" id="checkout_form" class="checkout_form">  
                <div class="row">
                    <div class="col-lg-8">
                        <div class="shopping-cart-list-area">
                            <div class="shopping-cart-table table-responsive">
                                <table class="table table-bordered text-center">
                                    <thead>
                                        <tr>
                                            <th>Products</th>
                                            <!--    <th>Name</th>
                                              <th>Size</th>-->
                                             <th>Retail Price</th>
                                              
                                             <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
                                             <th>DP</th>
                                             <!--<th>RP</th>-->
                                         <!--   <th>PV</th>-->
                                           <?php } ?>
                                          
                                             
                                            <th>Quantity</th>
                                            <th>Sub Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>

<?php if(NULL != $_SESSION["cart_eshop_products"]){ ?>
<?php  
$total_dp_price = 0;
$total_dp = 0;

foreach($_SESSION['cart_eshop_products'] as $val){
$statement =mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$val['product_id']."'"));

?>

                                        <tr>
                                            <td class="product-list">
                                                <div class="cart-product-item d-flex align-items-center">
                                                <div class="remove-icon" onclick="remove_product(<?php echo $val['product_id']; ?>);"><button><i class="fa fa-trash-o"></i></button></div>

                                                    <a href="product_details.php?id=<?php echo $val['product_id'];?>" class="product-thumb"><img src="<?php echo 'cmsadmin/product_images/'.$statement['actual_image'];?>" alt="Product"> </a><p><?php echo $statement['product_name'];?></p></div>
                                            </td>

                                        <!-- <td><span class="price"><?php echo $val['product_size'];?></span></td>-->
                        <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
  <td><span class="price"><del><?php echo CURRENCY.$val['product_price'];?><del></span></td>
   
                        <?php
                                            
                            $originalPrice = $val['product_price'];
                            $discountedPrice = $val['product_dp'];
                            $discountAmount = $originalPrice - $discountedPrice;
                            $discountPercentage = ($discountAmount / $originalPrice) * 100;
                        ?>
   
   
                    <td>
                        <span class="price"><?php echo CURRENCY . $val['product_dp']; ?> <span style="color: red; font-weight: bold;">(Saved <?php echo round($discountPercentage) . "%"; ?>)</span>
                        <br>
                        <?php echo $val['product_bv'] . '&nbsp;PV'; ?>
                        </span>
                    </td>
                    <?php }else{ ?>
   <td><span class="price"><?php echo CURRENCY.$val['product_price'];?></span></td>
  <?php } ?>

 
                                            <td>
                                                <!-- <div class="pro-qty">
                                                    <input type="number" id="qty" class="quantity" title="Quantity" name="quantity" value="<?php echo $val['quantity']; ?>" onclick="update_cart(<?php echo $val['product_id'];?>,this.value)" min="1" max="10"></div> -->

                                                     <input type="number" id="qty" name="quantity" class="form-control" onchange="update_cart(<?php echo $val['product_id'];?>,this.value)" value="<?php echo $val['quantity']; ?>" min="1" max="10">
                                            </td>
                                            <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
                                            <td> <span class="product-price text-dark font-w-6"><?php echo CURRENCY.$val['product_dp']*$val['quantity'];?><br><?php echo $val['product_bv']*$val['quantity']. '&nbsp;PV';?></span>
                                            </td>
                                            <?php }else{ ?>
                                               <td> 
                                               <span class="product-price text-dark font-w-6"><?php echo CURRENCY.$val['product_price']*$val['quantity'];?>
                                               <br><?php echo $val['product_bv']*$val['quantity']. '&nbsp;PV';?>
                                               </span>
                                            </td>
  <?php } ?>
                                           
                                        </tr>
                                       

                        <?php 

                        if(isset($_SESSION['userpanel_user_id']))
                        { 
                            $total_dp = $val['quantity'] * $val['product_dp'];
                            $total_dp_price = $total_dp_price + $total_dp;
                         }
                         else
                         { 
                            $total_dp = $val['quantity'] * $val['product_price'];
                            $total_dp_price = $total_dp_price + $total_dp;
                        }
                        
                    if(isset($_SESSION['userpanel_user_id']))
                        {
                        $prod = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products WHERE product_id='".$val['product_id']."'"));
                        $totalamount = $val['quantity'] * $val['product_dp'];
                        }
                        else
                         {
                            $prod = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products WHERE product_id='".$val['product_id']."'"));
                            $totalamount = $val['quantity'] * $val['product_price']; 
                         }

                        $total_bv = $val['quantity'] * $val['product_bv'];
                        $total_bv1 = $total_bv1 + $total_bv;

                        $total_rp = $val['quantity'] * $val['product_rp'];
                        $total_rp1 = $total_rp1 + $total_rp;

                        $total_product_price = $val['quantity'] * $prod['price'];
                        $total_price = $total_product_price + $total_price;

                        $gst_per = $prod['product_gst'];
                        $gst = ($total_dp * $gst_per / 100);
                        //$product_gst = $product_gst + $gst;
                        
                        
                         //gst code
                        if(isset($_SESSION['userpanel_user_id']))
                             { 
                                $netamount=$val['product_dp'];
                             }
                        else
                            { 
                                $netamount=$val['product_price'];
                            }
                            
                            $totgst=($gst_per);
                            // print_r($totgst.'GST');die;
                            $unit_amount=($netamount *$totgst/ 100);
                            // print_r($unit_amount.'TEST');die; 
                                                   
                            $gst_amount=number_format( $unit_amount,2);
                        //  print_r($gst_amount.'TEST');die;
                        
                            $unitprice=$gst_amount;
                            
                            $totalunitprice=$netamount*$val['quantity'];
                            
                           $product_gst = $product_gst + ($gst_amount*$val['quantity']);
                            
                            $subtotal = $subtotal + $totalunitprice;
                        //gst code close
                        

                        //$ttl=($total_dp_price+$product_gst);
                        $ttl=$total_dp_price;

                    }
                        $_SESSION['dp_amount']=$ttl;

                        $_SESSION['gst']=$product_gst;
                         $_SESSION['rp']=$total_rp1;
                     $_SESSION['bv_total']=$total_bv1;
                        $_SESSION['mrp_amount']=$total_price;

                        // if($ttl<3000){
                        //     $_SESSION['delivery_charge']=100;
                        // }else{
                        //      $_SESSION['delivery_charge']=0;
                        // }
                           // $_SESSION['delivery_charge']=0;
                         $_SESSION['final_amount']=$_SESSION['dp_amount'];


                        }else{ ?>
                                <tr><td colspan="4"><center><strong style="color: red;">Your Cart is Empty!</strong></center></td></tr>
                          
                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                           <!--  <div class="cart-coupon-update-area d-sm-flex justify-content-between align-items-center">
                                <div class="coupon-form-wrap">
                                    <form action="#" method="post"><input type="text" placeholder="Coupon Code"> <button class="btn-apply">Apply Button</button></form>
                                </div>
                                <div class="cart-update-buttons mt-xs-14"><button class="btn-clear-cart">Clear Cart</button> <button class="btn-update-cart">Update Cart</button></div>
                            </div> -->
                        </div>
                    </div>

                    <?php if(NULL != $_SESSION["cart_eshop_products"]){ ?>
                    <div class="col-lg-4">
                        <!-- Cart Calculate Area -->
                        <div class="cart-calculate-area mt-sm-40 mt-md-60">
                            <h5 class="cal-title">Cart Total</h5>
                            <div class="cart-cal-table table-responsive">
                                <table class="table table-borderless">
                                    <tr class="cart-sub-total">
                                        <td>Subtotal</td>
                                        <td><?php echo CURRENCY.number_format($subtotal,2);?></td>
                                       <!-- <td><?php echo CURRENCY.($total_dp_price-$product_gst); ?></td>-->
                                    </tr>
                                    
                                    <tr class="cart-sub-total">
                                        <td>Tax</td>
                                        <td><?php echo CURRENCY.$product_gst; ?></td>
                                    </tr>
                                     
                          <tr class="cart-sub-total">
                                        <td>PV</td>
                                        <td><?php echo $total_bv1; ?></td>
                                    </tr>
 
                                  <!--  <tr class="cart-sub-total">
                                        <td>PV</td>
                                        <td><?php echo $total_rp1; ?></td>
                                    </tr>-->
                                    <!-- <tr class="shipping">
                                        <td>Shipping</td>
                                        <td>
                                            <ul class="shipping-method">
                                                <li>
                                                    <div class="custom-control custom-radio"><input type="radio" id="flat_shipping" name="shipping_method" class="custom-control-input" checked="checked"> <label class="custom-control-label" for="flat_shipping">Flat Rate : $10</label></div>
                                                </li>
                                                <li>
                                                    <div class="custom-control custom-radio"><input type="radio" id="free_shipping" name="shipping_method" class="custom-control-input"> <label class="custom-control-label" for="free_shipping">Free Shipping</label></div>
                                                </li>
                                                <li>
                                                    <div class="custom-control custom-radio"><input type="radio" id="cod_shipping" name="shipping_method" class="custom-control-input"> <label class="custom-control-label" for="cod_shipping">Cash on Delivery</label></div>
                                                </li>
                                            </ul>
                                        </td>
                                    </tr> -->
                                    <tr class="order-total">
                                        <td>Total</td>
                                        <td><b><?php echo CURRENCY.number_format($total_dp_price+$product_gst,2);?></b></td>
                                    </tr>
                                    
                                    
                                <?php
                                 $total_bv=0;
                                 $total_quantity=0;
                                 foreach($_SESSION["cart_eshop_products"] as $check){

                                  $holiday_product = $check['product_id'];
                                 
                                //  if($holiday_product==4 || $holiday_product==9){
                                if($holiday_product==34 || $holiday_product==35){
                                     $total_bv=$total_bv+($check['product_rp']*$check['quantity']);
                                     $total_quantity=$total_quantity+$check['quantity'];
                                     
                                  }else{
                                     
                                     //$total_bv=0;
                                     //$total_quantity=0;
                                  }
                            
                                }
                                
                                ?>
                       
                                </table>
                            </div>
                            
                            
                             <div class="row">
						 <div class="col-md-12">
							    <label for="exampleInputUrl"></label>
								 <h6>Shipping Type:</h6>
							</div>
							<div class="col-md-12">
								<span class="input-group-addon"><i class="ti-world"></i></span>
								<select name="shiptype" id="shiptype" class="form-control" required>
                                <!--  <option value="">--Please select--</option>-->
								 	 <option value="1">Office Pickup</option>
                                <!-- <option value="2">Shipping</option>-->
								</select> 
							</div>
                        </div>
                        
                        <?php
                        
                        $user_plan = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT user_plan FROM user_registration WHERE user_id='".$_SESSION['userpanel_user_id']."'"));
                        
                        ?>
                            
                         <!--   <div class="proceed-checkout-btn"><a href="checkout.php" class="btn btn-brand d-block">Proceed to Checkout</a></div>-->
    <?php
                            if($user_plan['user_plan']!=''){ ?>
                            
                            <div class="proceed-checkout-btn"><button type="button" <?php if($user_plan['user_plan']>=1){ echo "";}else{ echo "disabled";}?> onclick="updateFormActionAndSubmit('checkout.php')" class="btn btn-brand d-block proceed_to_checkout"> <?php if($user_plan['user_plan']>=1){ echo "Proceed to Checkout";}else{ echo "First Activate Your Account !";}?> </button></div>
                               <div class="proceed-checkout-btn">
                                   <a href="products.php" class="btn btn-brand2 d-block" style="background-color: #079bdb;  border: 0;">Continue shopping</a>
                                </div>
                        <?php    } ?>
   
   
   
    
                            <?php
                            if($user_plan['user_plan']==''){ ?>
                                 <div class="line-or"><span>or</span></div>
                              
                            <div class="proceed-checkout-btn">
                                <button type="submit" class="btn btn-brand2 d-block"><a href="register.php" style="color: #fff;">Join As Distributor or Perferred Customer</a></button>
                                </div>
                            <div class="proceed-checkout-btn">
                              <button type="submit" class="btn btn-brand2 d-block" style=" margin-left: 60px; ">
                                <?php if (!empty($_SESSION["cart_eshop_products"])) { ?> 
                                  <a href="javascript:void(0)" onclick="updateFormActionAndSubmit('checkout3.php')" class="checkout_as_guest" style="color: #fff;">Checkout As Guest</a>
                                <?php } else { ?>
                                  <a href="../logout.php" style="color: #fff;">Checkout As Guest</a>
                                <?php } ?>
                              </button>
                            </div>
                           <?php }
                            
                            ?>
    
                             
                <?php } ?>
                </div>
                  </form>
            </div>
        </div>
        <!--== End Cart Page Wrapper ==-->
    </main>
            </div>
        </div>
    </section>

<!--</main>-->

<?php include "webAssets/common/footer.php" ?>

<script>

function updateFormActionAndSubmit(action) {

var myForm = document.getElementById('checkout_form');

    // Set the form action
    myForm.action = action; // Replace 'new_action.php' with your desired action

    // Submit the form
    myForm.submit();
    
}


function update_cart(p_id, qty){
           //alert('result');return false;
    $.ajax({
        type: "GET",
        url: "cart-update.php?update_qty=1&product_id="+p_id+"&qty="+qty, 
        success: function(result){
            refreshUpdatecartpage(); 
        } 
    });
}

function refreshUpdatecartpage() {
    location.reload(true);
}

    function remove_product(p_id){
        if (confirm("Are you sure you want to remove this item from your order cart ?")) {

            $.ajax({

                type: "GET",
                url: "cart-update.php?remove_code=1&product_id="+p_id, 

                success: function(result){
                   
                    /*if(result == 'yes'){
                        location.reload(true);
                    }*/
                    refreshPageRemovecartpage(); 

                } 

            });
        }else{
            return false;
        }
    };

    function refreshPageRemovecartpage() {
    location.reload(true);
    }

     function DeleteCart(cart_id){
        // alert('richa');return false;
      $.ajax({
            url: "delete_cart.php",
            method: "POST",
            data: {cart_id: cart_id},
            success: function (json) {
        json=jQuery.parseJSON(json);
        if(json['cart_count']){
          $(".cartlist"+cart_id).remove();
          $('.subtotalamount').text(json['total']); 
          $('.discountamount').text(json['discountamount']);            
          $('.payamount').text(json['total']); 
          $('.cart_count').text(json['cart_count']); 
            $('#123').hide(); 
        }else{
          location.reload();
        }
        }
           
    });
     } 

</script>