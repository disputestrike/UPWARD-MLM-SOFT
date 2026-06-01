<?php include "webAssets/common/header.php";

include("includes/header.php");

 if($_GET['type']!=''){

    $_SESSION['purchase_type']=$_GET['type'];
 
 }
 
 if($_SESSION['purchase_type']=='first_buy'){

    $purchase_type = $_SESSION['purchase_type'];
    $post_ons = 'cart-update1.php';

 }elseif($_SESSION['purchase_type']=='repurchase'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_ons = 'cart-update.php';
      
 }elseif($_SESSION['purchase_type']=='guest'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_ons = 'cart-update2.php';
 }
?>
<style>

#qty_display {
    border-width: 0px;
    border-color: white;
    background-color:transparent;
    width: 35%;
    margin:0px 10px;
    padding-left: 5px;
    margin-top:-12px;
    
}
    #qty_display:focus {
        outline: none;
    }
    i:hover, a:hover {
        background-color: transparent;
    }
#qty_select {
    border: 1px solid #0d6efd;
    border-radius: 5px;
    margin: 0 auto;
    width: 115px;
}

    #qty_select:hover {
        border-width:2px 2px;
        box-shadow: 0 0 10px 2px rgba(13, 110, 253, 0.2);
    }
    .shop-section .accordion-button::after {
    background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='%23333' xmlns='http://www.w3.org/2000/svg'%3e%3cpath fill-rule='evenodd' d='M8 0a1 1 0 0 1 1 1v6h6a1 1 0 1 1 0 2H9v6a1 1 0 1 1-2 0V9H1a1 1 0 0 1 0-2h6V1a1 1 0 0 1 1-1z' clip-rule='evenodd'/%3e%3c/svg%3e");
    transform: scale(.7) !important;
}
.shop-section .accordion-button:not(.collapsed)::after {
    background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='%23333' xmlns='http://www.w3.org/2000/svg'%3e%3cpath fill-rule='evenodd' d='M0 8a1 1 0 0 1 1-1h14a1 1 0 1 1 0 2H1a1 1 0 0 1-1-1z' clip-rule='evenodd'/%3e%3c/svg%3e");
}

.shop-section .rating-box {
    padding: 6px 0;
    border-radius: 25px;
    text-align: center;
    display: flex;
}
.shop-section .rating-box h3 {
    font-size: 22px;
    font-weight: 600;
    margin-bottom: 20px;
}
.shop-section .rating-box .stars {
    display: flex;
    align-items: center;
    gap: 4px;
}


.shop-section .stars i {
    font-size: 15px;
    color: #b5b8b1;
    transition: all 0.2s;
    cursor: pointer;
}
.shop-section .stars i.active 
    color: #ffb851;
    transform: scale(1.2);
}

.shop-section .btn-write-review {
    margin-left: 20px;
}

/*.card-detail{*/
/*    height:890px;*/
/*}*/

.stemaxii-btn a i{
    margin: 0px 8px 0 0;
}

.shop-section .cart-content {
    display: flex;
    margin-top: 40px;
}

.shop-section .icon-wishlist {
    margin-left: 30px;
}

.shop-section .icon-wishlist i {
    padding: 12px;
    border-radius: 50%;
    font-size: 24px;
    color: #118acb;
    cursor: pointer;
    border: 2px solid rgba(17, 138, 203, 0.5);
    transition: 0.3s;
}

.shop-section .icon-wishlist i:hover {
    color: #096ea4;
    border-color: rgba(17, 138, 203, 0.8);
}

.main-button1{
        justify-content: center;
}
.card-detail{
    min-height: 562px;
    margin-bottom: 10px;
}

@media (max-width:600px){
    .main-button1 {
    justify-content: center !important;
}
}

</style>
<!--------------- Start-----main -------->
<main id="main">
    <!-- ======= Breadcrumbs ======= -->
 <!--<div class="breadcrumbs">-->
 <!--       <div class="page-header d-flex align-items-center" style="background-image: url('assets/img/products.jpg');  height: auto;">-->
 <!--           <div class="container position-relative">-->
 <!--               <div class="row d-flex justify-content-center">-->
 <!--                   <div class="col-lg-6 text-center">-->
                        <!--<h2 class="text-danger">Shop</h2>-->
                        
 <!--                   </div>-->
 <!--               </div>-->
 <!--           </div>-->
 <!--       </div> -->
 <!--   </div>-->
   
<!--add new banner-->
   <div class="science-banner">
    <img src="frontAssets/img/UPWARDPP-2.jpg"/>
</div>

    <section class="product-section">
        <div class="container">
            <div class="help-health-content">
                <div class="row">

                    <div class="col-12 mt-5">
                        <div class="sub-help-health-content">
                            <div class="row"> 
                             <div class="col-md-3 text-center">
                                <div class="sidebar-item">
                                    <div class="sidebar-search-box">
                                        
                                        <form role="form" method="post">
                                            <div class="form-input-item"><label for="search" class="sr-only">search</label>
                                            <input type="text" id="prosearch" name="prosearch" placeholder="Search Products..."> 
                                            <button type="submit" name="search" value="search" class="btn-src"><i class="fa-solid fa-magnifying-glass"></i></button></div>
                                        </form>
                                    </div>
                                    <div class="product-name">
                                       <h5 class="sidebar-title">PRODUCT CATEGORIES</h5>
                                      <ul class="all-product-name">
                                  <?php     $datacat=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where 1");
                                              while($dataca1=mysqli_fetch_array($datacat)){ ?>
                                          <li><a href="?cat_id=<?php echo $dataca1['category_id'];?>"> <?php echo $dataca1['name'];?></a></li>
                                        <?php } ?>
                                      </ul>
                                    </div>
                                </div>
                                </div>
                                <!--<img src="assets/img/immune1.jpg" class="img-health img-nohover">-->
                                
        <?php
        
              if($_SESSION['purchase_type']=='repurchase'){

            $query="product_type='0' || product_type='2'";
         }
          if($_SESSION['purchase_type']=='first_buy'){
            $query="product_type='0' || product_type='2'";
         }
         
          if($_SESSION['purchase_type']=='guest'){
            $query="product_type='0' || product_type='2' || product_type='1'";
         }

                       
          if(isset($_GET['cat_id']))
          {
          $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where status='0' and category='".$_GET['cat_id']."' and ($query) ");
          }
          elseif(isset($_POST['search']))
          {
              $search = $_POST['prosearch'] ;
             
              $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where status='0' and product_name LIKE '%" . $search . "%' and ($query) ");
          }
          else
          {
            $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where status='0'  and ($query)");
          } 
         //echo $_SESSION['userpanel_user_id'];die;
          while($data1=mysqli_fetch_array($data)){
          ?>
                                
                            <div class="col-md-3 text-center">
                                    <div class="card-detail">
                                        
                                        <a href="product_details.php?id=<?php echo $data1['product_id'];?>"><img src="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>" class="img-health img-hover"></a>
                                     <div class="health-bodys">
                                                      <div class="text-center">
                                                        <h5 class="health-text" style="margin-top:20px;"><a href="product_details.php?id=<?php echo $data1['product_id'];?>"><?php echo $data1['product_name'];?></a></h5>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span>5.0 (0)</span>
                                                       </div>
                                                       <hr>        
                                                 
									   <?php if(isset($_SESSION['userpanel_user_id']) ){ ?>
									    <div class="prices">Retail Price:<del class="old-price"><?php echo CURRENCY.$data1['price'];?></del></div>
									    <?php
                                            $originalPrice = $data1['price'];
                                            $discountedPrice = $data1['dp'];
                                            $discountAmount = $originalPrice - $discountedPrice;
                                            $discountPercentage = ($discountAmount / $originalPrice) * 100;
                                    
                                            // Format discount amount without decimals
                                            $formattedDiscountAmount = number_format($discountAmount, 0);
                                            
                                            // Round the discount percentage
                                            $formattedDiscountPercentage = round($discountPercentage);
                                            
                                            //echo '<span style="color: darkgreen; font-weight: bold;">Saved Amount: $' . $formattedDiscountAmount . '</span><br>';
                                            //echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                            ?>
                                        <div class="prices"><span class="price">DP:<?php echo CURRENCY.$data1['dp'];?></span></div>
                                        <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>
                                                  
									   <?php }elseif(isset($_SESSION['customerr_id']) ){ ?>
									    <div class="prices">Retail Price:<?php echo CURRENCY.$data1['price'];?></div>
									    <?php
                                            $originalPrice = $data1['price'];
                                            $discountedPrice = $data1['dp'];
                                            $discountAmount = $originalPrice - $discountedPrice;
                                            $discountPercentage = ($discountAmount / $originalPrice) * 100;
                                    
                                            // Format discount amount without decimals
                                            $formattedDiscountAmount = number_format($discountAmount, 0);
                                            
                                            // Round the discount percentage
                                            $formattedDiscountPercentage = round($discountPercentage);
                                            
                                          //  echo '<span style="color: darkgreen; font-weight: bold;">Saved Amount: $' . $formattedDiscountAmount . '</span><br>';
                                         //   echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                            ?>
                                       <!-- <div class="prices"><span class="price">Preferred Customer Price:<?php echo CURRENCY.$data1['dp'];?></span></div>-->
                                        <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>
                                        <?php }else{ ?>
                                
                                    <!--<div class="prices"><span class="price">Retail Price: <?php echo CURRENCY.$data1['price'];?></span></div>-->
                                    <div class="prices">Retail Price:<?php echo CURRENCY.$data1['price'];?></div>
									    <?php
                                            $originalPrice = $data1['price'];
                                            $discountedPrice = $data1['dp'];
                                            $discountAmount = $originalPrice - $discountedPrice;
                                            $discountPercentage = ($discountAmount / $originalPrice) * 100;
                                    
                                            // Format discount amount without decimals
                                            $formattedDiscountAmount = number_format($discountAmount, 0);
                                            
                                            // Round the discount percentage
                                            $formattedDiscountPercentage = round($discountPercentage);
                                            
                                           // echo '<span style="color: darkgreen; font-weight: bold;">Saved Amount: $' . $formattedDiscountAmount . '</span><br>';
                                           // echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                            ?>
                                       <!-- <div class="prices"><span class="price">Preferred Customer Price:<?php echo CURRENCY.$data1['dp'];?></span></div>-->
                                        <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>
                                    <?php } ?>
                                    
                               
                                                            <!-- BUTTON GROUP -->
                                                         <!--   <div class="d-flex flex-row justify-content-between align-items-center mt-3 rounded">
                                                             <div class="d-flex flex-row align-self-center product_data"  id="qty_select">
                                                               <input type="hidden" value=" 1 " class="prod_id">
                                                               <div class="input-group text-center" id="qty_selector">
                                                                 <a class="decrement-btn">
                                                                   <i class="fa fa-minus" style="padding-left:9px"></i>
                                                                 </a>
                                                                 <input type="text" readonly="readonly" id="qty_display" class="qty-input text-center" value="1"/>
                                                                 <a class="increment-btn">
                                                                   <i class="fa fa-plus" ></i>
                                                                 </a>
                                                               </div>
                                                            </div>
                                                            </div>-->
                                                           
                                          <div class="main-button1 stemaxii-btn mt-4">
                                               <?php 
if($data1['qty']>0){
?>
 <form id="cart-form" action="<?php echo $post_ons; ?>" method="post">
    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
    <input type="hidden" name="type" value="add" />
     <input type="hidden" name="page" value="1" />
     <?php 

    if(NULL != $_SESSION["cart_eshop_products"]){ 
   
    $qty=$_SESSION["cart_eshop_products"][$data1['product_id']]["quantity"];

?>
     
    <input type="hidden" name="quantity" value="<?php if($qty>=1){echo $qty+1;}else{echo '1';}?>" min="1" max="10">
     <?php   }else{ ?>
      <input type="hidden" name="quantity" value="1" min="1" max="10">
     <?php }?>              
    <button type="submit" name="submit"  class="btn-secondary btn-xs">Add to Cart </button>
</form>
<?php }else{ ?>
<strong style="color:red">OUT OF STOCK</strong>
<?php }?>
<?php  if($data1['qty']>0){
?>
 <form id="cart-form" action="cart-update3.php" method="post">
    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
    <input type="hidden" name="type" value="add" />
       <input type="hidden" name="page" value="1" />
    <input type="hidden" name="quantity" value="1" min="1" max="10">
                     
    <!--<button type="submit" name="submit"  class="btn btn-more"><i class="fa-solid fa-clock"></i>Add to Autoship</button>-->
    </form>
<?php }else{ ?>
<strong style="color:red">OUT OF STOCK</strong>
<?php }?>
                                          </div>
                                        </div>
                                        
                                    </div>
                                </div>
                                    <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
   <style>
        #msg,
        #msg1{
            position: fixed;
            bottom: 50px;
            right: 9px;
            z-index: 99;
            box-shadow: 0 0 10px 0 rgb(0 0 0 / 20%);
        }
        #msg i,
        #msg1 i{
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            background: #fd8d2d;
            border-radius: 50px;
            color: #fff;
            margin-right: 10px;
        }
    </style>

    <div class="alert alert-success  alert-dismissible fade d-none" id="msg" role="alert">
        <div class="d-flex align-items-center">
          <i class="fa fa-check" aria-hidden="true"></i>
          <div>
            Product has been added to cart.
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    </div>
    
      <div class="alert alert-success  alert-dismissible fade d-none" id="msg1" role="alert">
        <div class="d-flex align-items-center">
          <i class="fa fa-check" aria-hidden="true"></i>
          <div>
            Your order has been saved in your autoshiped cart.
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    </div>


</main><!-- End #main -->

<script>
   
    let msg = window.location.href.split("/").at(-1).split("?").at(-1).split("=")[0];
        console.log(msg,"out")
    if(msg == "msg"){
        console.log(msg)
        document.getElementById("msg").classList.remove("d-none");
        document.getElementById("msg").classList.add("show");
    }
    let msga = window.location.href.split("/").at(-1).split("?").at(-1).split("=")[0];
        console.log(msg,"out")
    if(msga == "msga"){
        console.log(msg)
        document.getElementById("msg1").classList.remove("d-none");
        document.getElementById("msg1").classList.add("show");
    }
    


    $(document).ready(function () {
      $('.increment-btn').click(function (e) {
        e.preventDefault();

        var inc_value = $(this).closest('.product_data').find('.qty-input').val();
        var value = parseInt(inc_value, 10);
        value = isNaN(value) ? 0 : value;
        if (value < 10) {
            value++;
            $(this).closest('.product_data').find('.qty-input').val(value);
        }
    });

    $('.decrement-btn').click(function (e) {
        e.preventDefault();

        var dec_value = $(this).closest('.product_data').find('.qty-input').val();
        var value = parseInt(dec_value, 10);
        value = isNaN(value) ? 0 : value;
        if (value > 1) {
            value--;
            $(this).closest('.product_data').find('.qty-input').val(value);
        }
    });
});
</script>

<?php include "webAssets/common/footer.php" ?>