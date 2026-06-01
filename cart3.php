<?php
session_start();
//print_r($_SESSION["cart_eshop_products"]);die();

include "webAssets/common/header.php";

unset($_SESSION['flash_msg']);

  include("includes/header.php");


 $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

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
                 <form method="post" action="checkout.php">  
                <div class="row">
                    <div class="col-lg-8">
                        <div class="shopping-cart-list-area">
                            <div class="shopping-cart-table table-responsive">
                                <table class="table table-bordered text-center">
                                    <thead>
                                         <tr>
                                            <th>Products</th>
                                           <!--  <th>Name</th>
                                                 <th>Size</th>-->
                                                  <th>Price</th>
                                             <th>DP</th>
                                            <th>Quantity</th>
                                            <th>Sub Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>

<?php  
$total_dp_price = 0;
$total_dp = 0;
$statements =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cart_autoship WHERE customer_id='".$_SESSION['userpanel_user_id']."' and status='1'");
while($statementdata=mysqli_fetch_array($statements)){
$statement =mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products WHERE product_id='".$statementdata['product_id']."'"));

?>

                                      <tr>
                                                  <td class="product-list">
                                                <div class="cart-product-item d-flex align-items-center">
                                                <div class="remove-icon" onclick="remove_product(<?php echo $statement['product_id']; ?>);"><button><i class="fa fa-trash-o"></i></button></div>

                                                    <a href="product_details.php?id=<?php echo $statement['product_id'];?>" class="product-thumb"><img src="<?php echo 'cmsadmin/product_images/'.$statement['actual_image'];?>" alt="Product"> </a><p><?php echo $statement['product_name'];?></p></div>
                                            </td>

                                        <!-- <td><span class="price"><?php echo $statement['product_size'];?></span></td>-->
                                          
 <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
   <td><span class="price"><del><?php echo CURRENCY.$statement['price'];?><del></span></td>
                                            <td><span class="price"><?php echo CURRENCY.$statement['dp'];?><br><?php echo $statement['bv'].'&nbsp;PV';?></span></td>
  <?php }else{ ?>
   <td><span class="price"><?php echo CURRENCY.$statement['price'];?></span></td>
  <?php } ?>
                                             <td>   
                                                  <input type="number" id="qty" name="quantity" class="form-control" onchange="update_cart(<?php echo $statementdata['product_id'];?>,this.value)" value="<?php echo $statementdata['quantity']; ?>" min="1" max="10">
                                            </td>
                                            <td> <span class="product-price text-dark font-w-6"><?php echo CURRENCY.$statement['dp']*$statementdata['quantity'];?><br><?php echo $statement['bv']*$statementdata['quantity'].'&nbsp;PV';?></span></span>
                                            </td>
                                           
                                        </tr>
                                       

                        <?php 

                        $total_dp = $statementdata['quantity'] * $statement['dp'];
                        $total_dp_price = $total_dp_price + $total_dp;

                        $prod = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products WHERE product_id='".$statement['product_id']."'"));
                        $totalamount = $statementdata['quantity'] * $statement['dp'];

                        $total_bv = $statementdata['quantity'] * $statement['bv'];
                        $total_bv1 = $total_bv1 + $total_bv;

                        $total_rp = $statementdata['quantity'] * $statement['rb'];
                        $total_rp1 = $total_rp1 + $total_rp;

                        $total_product_price = $statementdata['quantity'] * $prod['price'];
                        $total_price = $total_product_price + $total_price;

                        $gst_per = $prod['product_gst'];
                        $gst = ($total_dp * $gst_per / 100);
                        $product_gst = $product_gst + $gst;
                        
                        
                         //gst code
                            $netamount=$statement['dp'];
                            
                            $totgst=(100+$gst_per);
                            
                            $unit_amount=($netamount * 100 / $totgst);
                                                    
                            $gst_amount=number_format(($netamount - $unit_amount),2);
                         
                            $unitprice=$netamount-$gst_amount;
                            
                            $totalunitprice=$unit_amount*$statementdata['quantity'];
                            
                           $product_gst = $product_gst + ($gst_amount*$statementdata['quantity']);
                            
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


                       ?>
                               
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

                 
                    <div class="col-lg-4">
                        <!-- Cart Calculate Area -->
                        <div class="cart-calculate-area mt-sm-40 mt-md-60">
                            <h5 class="cal-title">Cart Totals</h5>
                            <div class="cart-cal-table table-responsive">
                                <table class="table table-borderless">
                                    <tr class="cart-sub-total">
                                        <td>Subtotal</td>
                                        <td><?php echo CURRENCY.number_format($subtotal,2); ?></td>
                                       <!-- <td><?php echo CURRENCY.($total_dp_price-$product_gst); ?></td>-->
                                    </tr>
                                    
                                    <tr class="cart-sub-total">
                                        <td>Tax</td>
                                        <td><?php echo CURRENCY.$product_gst; ?></td>
                                    </tr>
                                     <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
                          <tr class="cart-sub-total">
                                        <td>PV</td>
                                        <td><?php echo $total_bv1; ?></td>
                                    </tr>
  <?php } ?>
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
                                        <td><b><?php echo CURRENCY.$total_dp_price; ?></b></td>
                                    </tr>
                                    
                             
                                    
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
                                 <option value="2">By Courier</option>
								</select> 
							</div>
                        </div>
                            
                         <!--   <div class="proceed-checkout-btn"><a href="checkout.php" class="btn btn-brand d-block">Proceed to Checkout</a></div>-->
    <div class="proceed-checkout-btn"><button type="submit" class="btn btn-brand d-block"> Setup Autoship</button></div>
                               <div class="proceed-checkout-btn"><a href="products.php" class="btn btn-brand2 d-block" style="background-color: #079bdb;
    border: 0;">Add More Products To Autoship</a></div>
                            <!--  <div class="line-or"><span>or</span></div>
                              
                              <div class="proceed-checkout-btn"><button type="submit" class="btn btn-brand2 d-block"><a href="register.php" style="    color: #fff;">Checkout as Preferred Customer</a></button></div>
                              -->
                        </div>
                    </div>

              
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
function update_cart(p_id, qty){
           //alert('result');return false;
    $.ajax({
        type: "GET",
        url: "cart-update3.php?update_qty=1&product_id="+p_id+"&qty="+qty, 
        success: function(result){
            refreshUpdatecartpage(); 
        } 
    });
}

function refreshUpdatecartpage() {
    location.reload(true);
}

    function remove_product(p_id){
        if (confirm("Are you sure you want to remove this item from your autoship cart ?")) {

            $.ajax({

                type: "GET",
                url: "cart-update3.php?remove_code=1&product_id="+p_id, 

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