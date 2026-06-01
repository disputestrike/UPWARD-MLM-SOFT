<?php
session_start();
//include('lib/config.php');
//print_r($_SESSION["cart_products"]);die();
  if(isset($_SESSION["cart_products"])){
      $total = 0;
    foreach($_SESSION["cart_products"] as $key => $val){
      $p_price = $val['quantity'] * $val['price'];
      $total   = $total + $p_price;
      
    }
    $_SESSION["ag"] = round($total, 2);
  }

?>
<!DOCTYPE html>
<html lang="en">

<head>

<!-- meta tags -->
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<!-- Title -->
<title>Welcome</title>

<!-- Favicon Icon -->
<link rel="shortcut icon" href="assets/images/favicon.ico" />

<!-- inject css start -->

<link href="assets/css/theme-plugin.css" rel="stylesheet" />
<link href="assets/css/theme.min.css" rel="stylesheet" />

<!-- inject css end -->

</head>

<body>

<!-- page wrapper start -->

<div class="page-wrapper">
  
<!-- preloader start -->

<div id="ht-preloader">
  <div class="loader clear-loader">
    <img class="img-fluid" src="assets/images/loader.gif" alt="">
  </div>
</div>

<!-- preloader end -->


<!--header start-->
<?php include("includes/header.php"); ?>
<!--header end-->


<!--hero section start-->

<section class="bg-light">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-6">
        <h1 class="h2 mb-0">Product Cart</h1>
      </div>
      <div class="col-md-6 mt-3 mt-md-0">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb justify-content-md-end bg-transparent p-0 m-0">
            <li class="breadcrumb-item"><a class="text-dark" href="index.php"><i class="las la-home mr-1"></i>Home</a>
            </li>
            <li class="breadcrumb-item">Shop</li>
            <li class="breadcrumb-item active text-primary" aria-current="page">Product Cart</li>
          </ol>
        </nav>
      </div>
    </div>
    <!-- / .row -->
  </div>
  <!-- / .container -->
</section>

<!--hero section end--> 


<!--body content start-->

<div class="page-content">

<section>
  <div class="container">
    <div class="row">
      <div class="col-lg-8">
        <div class="table-responsive">
          <table class="cart-table table">
            <thead>
              <tr>
                <th scope="col">Product</th>
                <th scope="col">Price</th>
                  <th scope="col">Pv</th>
                <th scope="col">Quantity</th>
                <th scope="col">Total</th>
                        <th scope="col"></th>
              </tr>
            </thead>
            <?php if(NULL != $_SESSION["cart_products"]){ ?>
                             <?php  
                             $total_dp_price = 0;
                             $total_dp = 0;
                             //$total_product_price = 0;
                             foreach($_SESSION['cart_products'] as $val){  //echo "<pre>"; print_r($val);?>
            <tbody>
              <tr>
                <td>
                  <div class="media align-items-center">
                    <a href="product-details.php?id=<?php echo $val['product_id'];?>">
                      <img class="img-fluid" src="<?php echo SITE_URL; ?>cmsadmin/product_images/<?php echo $val['image'];?>" alt="">
                    </a>
                    <div class="media-body ml-3">
                      <div class="product-title mb-2"><a class="link-title" href="#"><?= $val['product_name']; ?></a>
                      </div>
                    </div>
                  </div>
                </td>
                <td> <span class="product-price text-muted"><?= $val['product_price']; ?></span>
                </td>
                 <td> <span class="product-price text-muted"><?= $val['product_points']; ?></span>
                </td>
                <td>
                  <div class="d-flex justify-content-center align-items-center">
                    <!-- <button class="btn-product btn-product-up"> <i class="las la-minus"></i>
                    </button> -->
                      <input type="number" id="qty" name="quantity" class="form-control" onchange="update_cart(<?php echo $val['product_id'];?>,this.value)" value="<?php echo $val['quantity']; ?>" min="1" max="10">

                    <!-- <input class="form-product" type="number" id="qty" name="quantity" onchange="update_cart(<?php echo $val['product_id'];?>,this.value)" value="<?php echo $val['quantity']; ?>" min="1" max="10"> -->
                    <!-- <button class="btn-product btn-product-down"> <i class="las la-plus"></i>
                    </button> -->
                  </div>
                </td>
                <td> <span class="product-price text-dark font-w-6"><?php echo CURRENCY.$val['product_price']*$val['quantity'];?></span>
                  <!-- <button type="submit" class="btn btn-primary btn-sm ml-5"><i class="las la-times"></i>
                  </button> -->
                  <!-- <a href="javascript:void(0)" class="btn btn-primary btn-sm ml-5" onclick="remove_product(<?php echo $val['product_id']; ?>);"><i class="fa fa-trash" aria-hidden="true"></i></a> -->
                  <a href="javascript:void(0)" class="btn btn-primary btn-sm ml-5" onclick="remove_product(<?php echo $val['product_id']; ?>);">
                    <img class="card-img-top card-img-back" src="<?php echo SITE_URL.'images/delete.png'?>" style="height: 20px; width: 20px;" alt=""></a>
                </td>
              </tr>


                    <?php
                     $total_dp = $val['quantity'] * $val['product_price'];
                     $total_dp_price = $total_dp_price + $total_dp;
                                //$total_product_price = $val['quantity'] * $val['product_price'];
                                /*$total_price = $total_product_price + $total_price;
                                $prod = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from products WHERE product_id='".$val['product_id']."'"));
                                $totalamount = $val['quantity'] * $val['product_price'];*/
                                  $total_points = $val['quantity'] * $val['product_points'];
                                  $total_points1 = $total_points1 + $total_points;

                               // $total_dp_price = $total_dp_price + $total_dp;

                               // $gst_per = 12;
                               // $gst = ($total_dp * $gst_per / 100);
                               // $product_gst = $product_gst + $gst;
               } 
                                //$ttl=($total_dp_price+$product_gst) + 100;
                                //$_SESSION['dp_amount']=$product_price;
                                
                                
                                
                                $_SESSION['bv_total']=$total_points1;
                               $_SESSION['mrp_amount']=$total_dp_price;

                             ?>

              <!-- <tr>
                <td>
                  <div class="media align-items-center">
                    <a href="#">
                      <img class="img-fluid" src="assets/images/product-thumb/02.jpg" alt="">
                    </a>
                    <div class="media-body ml-3">
                      <div class="product-title mb-2"><a class="link-title" href="#">Unpaired Running Shoe</a>
                      </div>
                    </div>
                  </div>
                </td>
                <td> <span class="product-price text-muted">$24.00</span>
                </td>
                <td>
                  <div class="d-flex justify-content-center align-items-center">
                    <button class="btn-product btn-product-up"> <i class="las la-minus"></i>
                    </button>
                    <input class="form-product" type="number" name="form-product" value="1">
                    <button class="btn-product btn-product-down"> <i class="las la-plus"></i>
                    </button>
                  </div>
                </td>
                <td> <span class="product-price text-dark font-w-6">$24.00</span>
                  <button type="submit" class="btn btn-primary btn-sm ml-5"><i class="las la-times"></i>
                  </button>
                </td>
              </tr> -->
            </tbody>
          </table>
          <?php }else{ ?>
                                <tr><td colspan="4"><center><strong style="color: red;">Your Cart is Empty!</strong></center></td></tr>
                            </tbody>
                        </table>
                        
                        <?php } ?>


        </div>
        <!-- <div class="d-md-flex align-items-end justify-content-between border-top pt-5">
          <div>
            <label class="text-black h4" for="coupon">Coupon</label>
            <p>Enter your coupon code if you have one.</p>
            <div class="row form-row">
              <div class="col">
                <input class="form-control" id="coupon" placeholder="Coupon Code" type="text">
              </div>
              <div class="col col-auto">
                <button class="btn btn-dark btn-animated">Apply Coupon</button>
              </div>
            </div>
          </div>
          <button class="btn btn-primary btn-animated mt-3 mt-md-0">Update Cart</button>
        </div> -->
      </div>
      <?php if(NULL != $_SESSION["cart_products"]){ ?>
      <div class="col-lg-4 pl-lg-5 mt-8 mt-lg-0">
        <div class="shadow rounded p-5">
          <h4 class="text-black text-center mb-2">Cart Totals</h4>
             <div class="d-flex justify-content-between align-items-center border-bottom py-3"> <span class="text-muted">Subtotal</span>  <span class="text-dark"><?php echo CURRENCY.$total_dp_price; ?></span> 
          </div>
          <div class="d-flex justify-content-between align-items-center border-bottom py-3"> <span class="text-muted">Subtotal</span>  <span class="text-dark"><?php echo CURRENCY.$total_dp_price; ?></span> 
          </div>
<!--           <div class="d-flex justify-content-between align-items-center border-bottom py-3"> <span class="text-muted">Tax</span>  <span class="text-dark">$00.00</span> 
          </div> -->
          <div class="d-flex justify-content-between align-items-center pt-3 mb-5"> <span class="text-dark h5">Total</span>  <span class="text-dark font-weight-bold h5"><?php echo CURRENCY.$total_dp_price; ?></span> 
          </div> <a class="btn btn-primary btn-animated btn-block" href="checkout.php">Proceed To Checkout</a>
          <a class="btn btn-dark btn-animated mt-3" href="index.php">Continue Shopping</a>
        </div>
      </div>
    <?php } ?>


    </div>
  </div>
</section>

</div>

<!--body content end--> 



<!--footer start-->

<?php include("includes/footer.php"); ?>

<!--footer end-->

</div>

<!-- page wrapper end -->

<!-- Cart Modal -->
<div class="modal fade cart-modal" id="cartModal" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="ModalLabel">Your Cart (2)</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div>
          <div class="row align-items-center">
            <div class="col-5 d-flex align-items-center">
              <div class="mr-4">
                <button type="submit" class="btn btn-primary btn-sm"><i class="las la-times"></i>
                </button>
              </div>
              <!-- Image -->
              <a href="product-left-image.html">
                <img class="img-fluid" src="assets/images/product/01.jpg" alt="...">
              </a>
            </div>
            <div class="col-7">
              <!-- Title -->
              <h6><a class="link-title" href="product-left-image.html">Women Lather Jacket</a></h6>
              <div class="product-meta"><span class="mr-2 text-primary">$25.00</span><span class="text-muted">x 1</span>
              </div>
            </div>
          </div>
        </div>
        <hr class="my-5">
        <div>
          <div class="row align-items-center">
            <div class="col-5 d-flex align-items-center">
              <div class="mr-4">
                <button type="submit" class="btn btn-primary btn-sm"><i class="las la-times"></i>
                </button>
              </div>
              <!-- Image -->
              <a href="product-left-image.html">
                <img class="img-fluid" src="assets/images/product/13.jpg" alt="...">
              </a>
            </div>
            <div class="col-7">
              <!-- Title -->
              <h6><a class="link-title" href="product-left-image.html">Men's Brand Tshirts</a></h6>
              <div class="product-meta"><span class="mr-2 text-primary">$27.00</span><span class="text-muted">x 1</span>
              </div>
            </div>
          </div>
        </div>
        <hr class="my-5">
        <div class="d-flex justify-content-between align-items-center mb-8"> <span class="text-muted">Subtotal:</span>  <span class="text-dark">$52.00</span> 
        </div> <a href="product-cart.html" class="btn btn-primary btn-animated mr-2"><i class="las la-shopping-cart mr-1"></i>View Cart</a>
        <a href="product-checkout.html" class="btn btn-dark"><i class="las la-money-check mr-1"></i>Continue To Checkout</a>
      </div>
    </div>
  </div>
</div>

<!-- Quick View Modal -->
<div class="modal fade view-modal" id="quick-view" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header border-bottom-0 pb-0">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="row align-items-center">
          <div class="col-lg-5 col-12">
            <img class="img-fluid rounded" src="assets/images/product/large/01.jpg" alt="" />
          </div>
          <div class="col-lg-7 col-12 mt-5 mt-lg-0">
            <div class="product-details">
              <h3 class="mb-0">Women Sweater</h3>
              <div class="star-rating mb-4"><i class="las la-star"></i><i class="las la-star"></i><i class="las la-star"></i><i class="las la-star"></i><i class="las la-star"></i>
              </div> <span class="product-price h4">$25.00 <del class="text-muted h6">$35.00</del></span>
              <ul class="list-unstyled my-4">
                <li class="mb-2">Availibility: <span class="text-muted"> In Stock</span> 
                </li>
                <li>Categories :<span class="text-muted"> Women's</span>
                </li>
              </ul>
              <p class="mb-4">Nulla eget sem vitae eros pharetra viverra Nam vitae luctus ligula suscipit risus nec eleifend Pellentesque eu quam sem, ac malesuada</p>
              <div class="d-sm-flex align-items-center mb-5">
                <div class="d-flex align-items-center mr-sm-4">
                  <button class="btn-product btn-product-up"> <i class="las la-minus"></i>
                  </button>
                  <input class="form-product" type="number" name="form-product" value="1">
                  <button class="btn-product btn-product-down"> <i class="las la-plus"></i>
                  </button>
                </div>
                <select class="custom-select mt-3 mt-sm-0" id="inputGroupSelect01">
                  <option selected>Size</option>
                  <option value="1">XS</option>
                  <option value="2">S</option>
                  <option value="3">M</option>
                  <option value="3">L</option>
                  <option value="3">XL</option>
                  <option value="3">XXL</option>
                </select>
                <div class="d-flex text-center ml-sm-4 mt-3 mt-sm-0">
                  <div class="form-check pl-0 mr-3">
                    <input type="radio" class="form-check-input" id="color-filter01" name="Radios">
                    <label class="form-check-label" for="color-filter01" data-bg-color="#3cb371"></label>
                  </div>
                  <div class="form-check pl-0 mr-3">
                    <input type="radio" class="form-check-input" id="color-filter02" name="Radios" checked>
                    <label class="form-check-label" for="color-filter02" data-bg-color="#4876ff"></label>
                  </div>
                  <div class="form-check pl-0 mr-3">
                    <input type="radio" class="form-check-input" id="color-filter03" name="Radios">
                    <label class="form-check-label" for="color-filter03" data-bg-color="#0a1b2b"></label>
                  </div>
                  <div class="form-check pl-0">
                    <input type="radio" class="form-check-input" id="color-filter04" name="Radios">
                    <label class="form-check-label" for="color-filter04" data-bg-color="#f94f15"></label>
                  </div>
                </div>
              </div>
              <div class="d-sm-flex align-items-center mt-5">
                <button class="btn btn-primary btn-animated mr-sm-4 mb-3 mb-sm-0"><i class="las la-shopping-cart mr-1"></i>Add To Cart</button>
                <a class="btn btn-animated btn-dark" href="#"> <i class="lar la-heart mr-1"></i>Add To Wishlist</a>
              </div>
              <div class="d-sm-flex align-items-center border-top pt-4 mt-5">
                <h6 class="mb-sm-0 mr-sm-4">Share It:</h6>
                <ul class="list-inline">
                  <li class="list-inline-item"><a class="bg-white shadow-sm rounded p-2" href="#"><i class="la la-facebook"></i></a>
                  </li>
                  <li class="list-inline-item"><a class="bg-white shadow-sm rounded p-2" href="#"><i class="la la-dribbble"></i></a>
                  </li>
                  <li class="list-inline-item"><a class="bg-white shadow-sm rounded p-2" href="#"><i class="la la-instagram"></i></a>
                  </li>
                  <li class="list-inline-item"><a class="bg-white shadow-sm rounded p-2" href="#"><i class="la la-twitter"></i></a>
                  </li>
                  <li class="list-inline-item"><a class="bg-white shadow-sm rounded p-2" href="#"><i class="la la-linkedin"></i></a>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Subscribe Modal -->
<!-- <div class="modal fade" id="mailchimpModal" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content" data-bg-img="assets/images/bg/08.png">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <div class="mb-4">
          <h6 class="text-primary mb-1">
                  — Newsletter
              </h6>
          <h2 class="mb-0">Subscribe get notified!</h2>
        </div>
        <div class="subscribe-form">
          <form id="mc-form1" class="row align-items-center no-gutters mb-3">
            <div class="col">
              <input value="" name="EMAIL" class="email form-control input-2 bg-white" id="mc-email1" placeholder="Email Address" required="" type="email">
            </div>
            <div class="col-auto">
              <input class="btn btn-primary overflow-auto" name="subscribe" value="Subscribe" type="submit">
            </div>
          </form> <small>Get started for 1 Month free trial No Purchace required.</small>
        </div>
      </div>
    </div>
  </div>
</div> -->

 
<!--back-to-top start-->

<div class="scroll-top"><a class="smoothscroll" href="#top"><i class="las la-angle-up"></i></a></div>

<!--back-to-top end-->

<!-- inject js start -->

<script src="assets/js/theme-plugin.js"></script>
<script src="assets/js/theme-script.js"></script>

<!-- inject js end -->

</body>

<!-- Mirrored from themeht.com/ekocart/html/product-cart.html by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 26 Jun 2020 04:50:58 GMT -->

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
</html>
