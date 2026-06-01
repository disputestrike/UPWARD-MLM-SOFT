<?php
session_start();
include('lib/config.php');
//print_r($_SESSION["cart_eshop_products"]);die();
  if(isset($_SESSION["cart_eshop_products"])){
      $total = 0;
    foreach($_SESSION["cart_eshop_products"] as $key => $val){
      $p_price = $val['quantity'] * $val['price'];
      $total   = $total + $p_price;
      
    }
    $_SESSION["ag"] = round($total, 2);
  }

?><!doctype html>
<html lang="zxx">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/animate.min.css">
<link rel="stylesheet" href="assets/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/css/magnific-popup.min.css">
<link rel="stylesheet" href="assets/css/owl.theme.default.min.css">
<link rel="stylesheet" href="assets/css/owl.carousel.min.css">
<link rel="stylesheet" href="assets/css/odometer.min.css">
<link rel="stylesheet" href="assets/css/rangeSlider.min.css">
<link rel="stylesheet" href="assets/css/showMoreItems-theme.min.css">
<link rel="stylesheet" href="assets/css/flaticon.css">
<link rel="stylesheet" href="assets/css/meanmenu.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/responsive.css">
<title>Welcome</title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body>

<?php include("includes/header.php"); ?>


<div class="page-title-area transparent-bg3">
<div class="container">
<div class="page-title-content text-start">
<h2>Cart</h2>
<ul>
<li><a href="home-startup.php">Home</a></li>
<li>Cart</li>
</ul>
</div>
</div>
</div>


<div class="cart-area ptb-100">
<div class="container">
<form>
<div class="row">
<div class="col-lg-8 col-md-12">
<div class="cart-table-desc table-responsive">
<table class="table">
<thead>
<tr>
<th scope="col">Product</th>
<th scope="col">Name</th>
<th scope="col">MRP</th>
<th scope="col">PV</th>
<th scope="col">DP</th>
<th scope="col">Quantity</th>
<th scope="col">Total</th>
     <th scope="col"></th>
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
<td class="product-thumbnail">
<a href="products-details.php">
<img src="<?php echo 'cmsadmin/product_images/'.$statement['actual_image'];?>" alt="item">
</a>
</td>
<td class="product-name">
<a href="products-details.php"><?php echo $statement['product_name'];?></a>
</td>
<td class="product-price">
<span class="unit-amount"><?php echo $statement['price'];?></span>
</td>
<td class="product-price">
<span class="unit-amount"><?php echo $statement['points'];?></span>
</td>
<td class="product-price">
<span class="unit-amount"><?php echo $statement['wholesale_price'];?></span>
</td>

<td class="product-quantity">
<div class="input-counter">
     <input type="number" id="qty" name="quantity" class="form-control" onchange="update_cart(<?php echo $val['product_id'];?>,this.value)" value="<?php echo $val['quantity']; ?>" min="1" max="10">
</div>
</td>
<td class="product-subtotal">
<span class="subtotal-amount"><?php echo CURRENCY.$val['product_price']*$val['quantity'];?></span>
<a href="cart.php" class="remove"><i class='bx bx-x'></i></a>
</td>
<td class="product-subtotal">
  <a href="javascript:void(0)" class="btn btn-primary btn-sm ml-5" onclick="remove_product(<?php echo $val['product_id']; ?>);">
                    <img class="card-img-top card-img-back" src="<?php echo SITE_URL.'images/delete.png'?>" style="height: 20px; width: 20px;" alt=""></a></td>
</tr>
    <?php }
 
                     $total_dp = $val['quantity'] * $val['product_price'];
                     $total_dp_price = $total_dp_price + $total_dp;
                            
                      $prod = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products WHERE product_id='".$val['product_id']."'"));
                      $totalamount = $val['quantity'] * $val['product_price'];
                        $total_points = $val['quantity'] * $val['product_points'];
                        $total_points1 = $total_points1 + $total_points;
                        $total_product_price = $val['quantity'] * $prod['price'];
                      $total_price = $total_product_price + $total_price;
                  
                     $gst_per = $prod['product_gst'];
                      $gst = ($total_dp * $gst_per / 100);
                     $product_gst = $product_gst + $gst;
   
                    $ttl=($total_dp_price+$product_gst);
                    $_SESSION['dp_amount']=$ttl;
                      
                                
                                $_SESSION['gst']=$product_gst;
                                $_SESSION['bv_total']=$total_points1;
                               $_SESSION['mrp_amount']=$total_price;




  }else{ ?>
                                <tr><td colspan="4"><center><strong style="color: red;">Your Cart is Empty!</strong></center></td></tr>
                          
                        <?php } ?>



</tbody>
</table>
</div>
<div class="cart-buttons-desc">
<div class="row align-items-center">
<div class="col-lg-8 col-sm-8 col-md-8">
<!-- <div class="shopping-coupon-code">
<input type="text" class="form-control" placeholder="Coupon code" name="coupon-code" id="coupon-code">
<button type="submit">Apply Coupon</button>
</div> -->
</div> 
 <div class="col-lg-4 col-sm-4 col-md-4 text-end">
<a href="products.php" class="default-btn"><i class='bx bx-refresh'></i> Continue Shopping <i class="fas fa-chevron-right"></i></a>
</div> 
</div>
</div>
</div>
<div class="col-lg-4 col-md-12">
<div class="cart-totals-desc">
<h3>Cart Totals</h3>
<ul>
  <li>Total PV<span><?php echo $total_price; ?></span></li>
<li>Subtotal <span><?php echo $total_dp_price; ?></span></li>
<li>GST <span><?php echo $product_gst; ?></span></li>
<li>Payable Total <span><?php echo $ttl; ?></span></li>
</ul>
<a href="checkout.php" class="default-btn">Proceed to Checkout <i class="fas fa-chevron-right"></i></a>
</div>
</div>
</div>
</form>
</div>
</div>


<div class="partner-area bg-1b2232 ptb-70">
<div class="container">
<div class="partner-slides owl-carousel owl-theme">
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white1.png" alt="image">
</a>
</div>
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white2.png" alt="image">
</a>
</div>
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white3.png" alt="image">
 </a>
</div>
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white4.png" alt="image">
</a>
</div>
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white5.png" alt="image">
</a>
</div>
<div class="partner-item">
<a href="#" class="d-inline-block" target="_blank">
<img src="assets/img/partner/partner-white6.png" alt="image">
</a>
</div>
</div>
</div>
</div>


<?php include("includes/footer.php.php"); ?>

<div class="go-top"><i class="fas fa-chevron-up"></i></div>

<div class="modal fade productsQuickView" id="productsQuickView" tabindex="-1" role="dialog" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered" role="document">
<div class="modal-content">
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
<div class="row align-items-center">
<div class="col-lg-6 col-md-6">
<div class="products-image">
<img src="assets/img/products/products-img13.jpg" alt="image">
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="products-content">
<h3><a href="products-details.php">Ergonomic Desk Sofa</a></h3>
<div class="price">
<span class="old-price">$99.00</span>
<span class="new-price">$69.00</span>
</div>
<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
<div class="products-add-to-cart">
<div class="quantities">
<span class="sub-title">Qty:</span>
<div class="input-counter">
<span class="minus-btn"><i class='fas fa-minus'></i></span>
<input type="text" value="1">
<span class="plus-btn"><i class='fas fa-plus'></i></span>
</div>
</div>
<button type="submit" class="default-btn shop-color">Add to Cart <i class="fas fa-chevron-right"></i></button>
</div>
<ul class="social-share">
<li><span>Share:</span></li>
<li><a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-instagram"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-twitter"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a></li>
</ul>
</div>
</div>
</div>
 </div>
</div>
</div>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/magnific-popup.min.js"></script>
<script src="assets/js/appear.min.js"></script>
<script src="assets/js/odometer.min.js"></script>
<script src="assets/js/parallax.min.js"></script>
<script src="assets/js/smooth-scroll.js"></script>
<script src="assets/js/rangeSlider.min.js"></script>
<script src="assets/js/showMoreItems.min.js"></script>
<script src="assets/js/mixitup.min.js"></script>
<script src="assets/js/meanmenu.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>
<script src="assets/js/form-validator.min.js"></script>
<script src="assets/js/contact-form-script.js"></script>
<script src="assets/js/ajaxchimp.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
function update_cart(p_id, qty){
           //alert('result');return false;
    $.ajax({
        type: "GET",
        url: "cart-update.php?update_qty=1&product_id="+p_id+"&qty="+qty, 
        success: function(result){
          //  alert(result);return false;
            /*if(result == 'yes'){
                location.reload(true);
            }else{
                 alert(result+" is less than your desired quantity!");
                 location.reload(true);
            }*/
            refreshUpdatecartpage(); 
        } 
    });
}

function refreshUpdatecartpage() {
    location.reload(true);
}

    function remove_product(p_id){
        if (confirm("Are you sure?")) {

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
</body>

</html>