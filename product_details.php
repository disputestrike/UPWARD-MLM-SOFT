<?php include "webAssets/common/header.php" ;
      include("includes/header.php");
?>
<?php
session_start();
// print_r($_SESSION);die;
/* if(!isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] == ""){
   
    header('Location:dashboard/login.php');
}*/

// if($_GET['id']!=''){     
// $ids = $_GET['id'];  
// }else{  
// header("Location:index.php");
// } 

if($_SESSION['purchase_type']=='first_buy'){

    $purchase_type = $_SESSION['purchase_type'];
    $post_on = 'cart-update2.php';

 }elseif($_SESSION['purchase_type']=='repurchase'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_on = 'cart-update.php';
      
 }elseif($_SESSION['purchase_type']=='guest'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_on = 'cart-update2.php';
 }



?>


<style>
    #rating { font-size: 0; }
#rating span { font-size: 30px; color:#f7a50f; }
#rating span::before { content: "☆"; }
#rating span.active::before {content: "★";}
#rating span:hover { cursor: pointer; }
</style>

 <link href="extra-css.css" rel="stylesheet">
   
 <div class="breadcrumbs">
        <div class="page-header d-flex align-items-center" style="background-image: url('assets/img/well_product_breadcrumb.png');">
            <div class="container position-relative">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-6 text-center">
                        <h2 class="">Wellness Product Details</h2>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php  $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$_GET['id']."'"));  ?>

<section class="shop-section">
        <div class="container">
            <div class="shop-content">
                <div class="row">
                    <div class="col-12 mt-5">
                        <div class="sub-help-health-content">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="row">
                                        <!--<div class="col-md-2">
                                            <div class="thumb-image">
                                                <?php if (!empty($data1['actual_image'])): ?>
                                                    <img src="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>" class="active w-100 img-health img-nohover" onclick="updateProductImage('<?php echo $data1['actual_image'];?>')">
                                                <?php endif; ?>
                                        
                                                <?php if (!empty($data1['image'])): ?>
                                                    <img src="<?php echo './cmsadmin/product_images/'.$data1['image'];?>" class="w-100 img-health img-nohover" onclick="updateProductImage('<?php echo $data1['image'];?>')">
                                                <?php endif; ?>
                                        
                                                <?php if (!empty($data1['m_image'])): ?>
                                                    <img src="<?php echo './cmsadmin/product_images/'.$data1['m_image'];?>" class="w-100 img-health img-nohover" onclick="updateProductImage('<?php echo $data1['m_image'];?>')">
                                                <?php endif; ?>
                                        
                                                <?php if (!empty($data1['l_image'])): ?>
                                                    <img src="<?php echo './cmsadmin/product_images/'.$data1['l_image'];?>" class="w-100 img-health img-nohover" onclick="updateProductImage('<?php echo $data1['l_image'];?>')">
                                                <?php endif; ?>
                                            </div>
                                        </div>-->

                                        <!--<div class="col-md-10">
                                            <div class="product-image">
                                                 <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>"></div>  
                                            </div>
                                        </div>-->
                                        
                    <div class="d-flex align-items-start">
                        <div class="nav flex-column nav-pills me-3" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                            
                        <?php if (!empty($data1['actual_image'])): ?>
                          <button class="nav-link active" id="v-pills-home-tab" data-bs-toggle="pill" data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">
                              <img src="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>" style=" height: 150px; width: 100px !important; ">
                          </button>
                        <?php endif; ?>  
                          
                        <?php if (!empty($data1['image'])): ?>
                          <button class="nav-link" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profile" type="button" role="tab" aria-controls="v-pills-profile" aria-selected="false">
                              <img src="<?php echo './cmsadmin/product_images/'.$data1['image'];?>" style=" height: 150px; width: 100px !important; ">
                          </button>
                        <?php endif; ?>  
                          
                        <?php if (!empty($data1['m_image'])): ?>
                          <button class="nav-link" id="v-pills-messages-tab" data-bs-toggle="pill" data-bs-target="#v-pills-messages" type="button" role="tab" aria-controls="v-pills-messages" aria-selected="false">
                              <img src="<?php echo './cmsadmin/product_images/'.$data1['m_image'];?>" style=" height: 150px; width: 100px !important; ">
                          </button>
                        <?php endif; ?>
                          
                         <?php if (!empty($data1['l_image'])): ?>
                          <button class="nav-link" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">
                              <img src="<?php echo './cmsadmin/product_images/'.$data1['l_image'];?>" style=" height: 150px; width: 100px !important; ">
                          </button>
                        <?php endif; ?>  
                        </div>
                        <div class="tab-content" id="v-pills-tabContent">
                            <div class="tab-pane fade show active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab" tabindex="0">
                              <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>"></div>
                             </div>
                            <div class="tab-pane fade" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab" tabindex="0">
                              <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['image'];?>"></div>
                            </div>
                            <div class="tab-pane fade" id="v-pills-messages" role="tabpanel" aria-labelledby="v-pills-messages-tab" tabindex="0">
                              <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['m_image'];?>"></div>
                            </div>
                            <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab" tabindex="0">
                              <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['l_image'];?>"></div>
                            </div>
                        </div>
</div>
                                        
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="right-content-details">
                                        <div class="health-body mt-5">
                                             <h4 class="product-title"><?php echo $data1['product_name'];?></h4>
                                          <?php if(isset($_SESSION['userpanel_user_id'])){ ?>
                               <div class="prices">Retail Price :<del class="old-price"><?php echo CURRENCY.$data1['price'];?></del><br>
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
                                  //  echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                    ?>
                                <div class="prices"><span class="price">DP:<?php echo CURRENCY.$data1['dp'];?></span></div>
                                <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>

                                     <!--<div class="prices"><span class="price">DP:<?php echo $data1['dp'];?></span></div> -->
                                    <!--<div class="prices"><span class="price">PV:<?php echo $data1['bv'];?></span></div> -->
                   
                                    <?php }elseif(isset($_SESSION['customerr_id'])){ ?>
                               <div class="prices">Retail Price :<?php echo CURRENCY.$data1['price'];?><br>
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
                                   // echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                    ?>
                          <!--      <div class="prices"><span class="price">Preferred Customer Price:<?php echo CURRENCY.$data1['dp'];?></span></div>-->
                                <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>

                                     <!--<div class="prices"><span class="price">DP:<?php echo $data1['dp'];?></span></div> -->
                                    <!--<div class="prices"><span class="price">PV:<?php echo $data1['bv'];?></span></div> -->
                   
                                <?php }else{ ?>
                                
                                
                                    <!--<div class="prices"><span class="price">Retail Price: <?php echo CURRENCY.$data1['price'];?></span></div>-->
                                    <div class="prices">Retail Price :<del class="old-price"><?php echo CURRENCY.$data1['price'];?></del><br>
                               <?php
                                    $originalPrice = $data1['price'];
                                    $discountedPrice = $data1['dp'];
                                    $discountAmount = $originalPrice - $discountedPrice;
                                    $discountPercentage = ($discountAmount / $originalPrice) * 100;
                            
                                    // Format discount amount without decimals
                                    $formattedDiscountAmount = number_format($discountAmount, 0);
                                    
                                    // Round the discount percentage
                                    $formattedDiscountPercentage = round($discountPercentage);
                                    
                                //    echo '<span style="color: darkgreen; font-weight: bold;">Saved Amount: $' . $formattedDiscountAmount . '</span><br>';
                                //    echo 'Discount Percentage: ' . $formattedDiscountPercentage . '%';
                                    ?>
                              <!--  <div class="prices"><span class="price">Preferred Customer Price:<?php echo CURRENCY.$data1['dp'];?></span></div>-->
                                <div class="prices"><span class="price">PV: <?php echo $data1['bv'];?></span></div>
                                
                                <?php } ?>
                                            
                                            <?php
                                    if($data1['size_ids']!=''){
                                    ?>
                                     <div class="config-item">
                                         
                                        <h5 class="config-name">Size:</h5>
                                       
                                        <select class="form-control" name="size">
                                                     <?php 
                                                        $size_ids=$data1['size_ids'];
                                                        $size_arr= explode(",",$size_ids);
                                                        $action2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size order by id asc");
                                                            while($data2=mysqli_fetch_array($action2)) { 
                                                                if(in_array($data2['id'],$size_arr)){ 
                                                                    ?>
                                                     <option value="<?php echo $data2['size']; ?>"><?php echo $data2['size']; ?></option>
                                                     <?php } } ?>
                                        </select>    
                                       
                                    </div> 
                                   <?php } ?> 
                                            
                                            
                                            <p class="description mt-4"><?php echo $data1['description'];?></p>
                                            <hr>
                                            <div class="rating-box">
                                                <!--<div class="stars">
                                                    <i class="fa-solid fa-star active"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                </div>-->
                                                
                                                
                                                <div id='rating'>
                                                <span></span>
                                                <span></span>
                                                <span></span>
                                                <span></span>
                                                <span></span>
                                                </div>
                                                
                                                
                                                
                                                
                                                
                                                
                                                <a class="btn-write-review" href="#">Write a review</a>
                                            </div>
                                            <div class="input-group qty-container">
                                                <input type="button" value="-" class="button-minus" data-field="quantity">
                                                <input type="number" step="1" id="showProductQty" max="" value="1" name="quantity" class="quantity-field">
                                                <input type="button" value="+" class="button-plus" data-field="quantity">
                                             </div>
                                             
                                             
                                     <?php  if($data1['qty']>0){ ?>      
                        
                                            <div class="cart-content">
                                                                                               <?php 
if($data1['qty']>0){
?>
 <form id="cart-form" action="<?php echo $post_on; ?>" method="post">
    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
    <input type="hidden" name="type" value="add" />
    <input type="hidden" name="page" value="2" />
      <?php 

    if(NULL != $_SESSION["cart_eshop_products"]){ 
   
    $qty=$_SESSION["cart_eshop_products"][$data1['product_id']]["quantity"];

?><input type="hidden" name="quantity" value="<?php if($qty>=1){echo $qty+1;}else{echo '1';}?>" id="productQty" min="1" max="10">
     <?php   }else{ ?>
     <input type="hidden" name="quantity" value="1" id="productQty" min="1" max="10">
     <?php }?>  
    
                     
    <button type="submit" name="submit"  class="btn btn-add-cart">Add to Cart </button>
</form>
<?php }else{ ?>
<strong style="color:red">OUT OF STOCK</strong>
<?php }?>
                                                   <?php if(isset($_SESSION['userpanel_user_id'])  || isset($_SESSION['customerr_id'])){ ?>
                                                 <form id="cart-form" action="cart-update3.php" method="post">
    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
    <input type="hidden" name="type" value="add" />
    <input type="hidden" name="quantity" value="1" id="productQty" min="1" max="10">
                     
    <a class="btn btn-add-cart" data-bs-toggle="modal" data-bs-target="#exampleModal"><i class="fa-solid fa-clock"></i> Add to Autoship </a>
                                                 <?php }else{ ?>
 <a class="btn btn-add-cart" data-bs-toggle="modal" data-bs-target="#exampleModal"><i class="fa-solid fa-clock"></i> Add to Autoship </a>
 <?php } ?>
                                                <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                 <div class="modal-dialog">
                                                  <div class="modal-content">
                                                   <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLabel">Item Added to Cart</h5>
                                                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                       </div>
                                                       
                                                       
                                                       <!--Added to Cart -->   
                                                <form id="cart-form" action="cart-update3.php" method="post">
                                                    <div class="modal-body">
                                                       
                                                    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
                                                    <input type="hidden" name="type" value="add" />
                                                    <input type="hidden" name="page" value="2" />
                                                    <input type="text" name="quantity" value="1" id="productQty" min="1" max="10">
                                                     <h5 class="config-name">Size:</h5>
                                       
                                        <select class="form-control" name="size">
                                                     <?php 
                                                        $size_ids=$data1['size_ids'];
                                                        $size_arr= explode(",",$size_ids);
                                                        $action2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size order by id asc");
                                                            while($data2=mysqli_fetch_array($action2)) { 
                                                                if(in_array($data2['id'],$size_arr)){ 
                                                                    ?>
                                                     <option value="<?php echo $data2['size']; ?>"><?php echo $data2['size']; ?></option>
                                                     <?php } } ?>
                                        </select> 
                                                        
                                                       <table>
                                                        <tr>
                                                        <th><img src="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>" class="immune-img"></th>
                                                        <th  class="plus"><?php echo $data2['size'].'-'.$data1['product_name'];?></th>
                                                                       
                                                                         <?php if(isset($_SESSION['userpanel_user_id']) || isset($_SESSION['customerr_id'])){ ?>
                                               <th>MRP : <del><?php echo CURRENCY.' '.$data1['price'];?><del></th>
                                                 <th>DP:<?php echo CURRENCY.' '.$data1['dp'];?></th>
                                                <th>PV:<?php echo $data1['bv'];?></th>
                                     <?php }else{ ?>
                                          <th>MRP : <?php echo CURRENCY.' '.$data1['price'];?></th>
                                     <?php } ?>
                                                                 </tr>
                                                      </table>
                                                     </div>
                                                    <div class="modal-footer">
                                                     
                                                      <button type="submit" name="submit" class="btn btn-go-to-bag">Go to bag</button>
                                                     </div>
                                                </form>
                                                
                                                <!--end Added to Cart --> 
                                                         </div>
                                                        </div>
                                                     </div>
                                                        <div class="modal fade" id="exampleModals" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                 <div class="modal-dialog">
                                                  <div class="modal-content">
                                                   <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLabel">Item Added to Cart</h5>
                                                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                       </div>
                                                       
                                                       
                                                       <!--Added to Cart -->   
                                                <form id="cart-form" action="cart-update3.php" method="post">
                                                    <div class="modal-body">
                                                       
                                                    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
                                                    <input type="hidden" name="type" value="add" />
                                                    <input type="hidden" name="page" value="2" />
                                                    <input type="text" name="quantity" value="1" id="productQty" min="1" max="10">
                                                    <input type="hidden" name="autoship" value="1">
                                                     <h5 class="config-name">Size:</h5>
                                       
                                        <select class="form-control" name="size">
                                                     <?php 
                                                        $size_ids=$data1['size_ids'];
                                                        $size_arr= explode(",",$size_ids);
                                                        $action2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size order by id asc");
                                                            while($data2=mysqli_fetch_array($action2)) { 
                                                                if(in_array($data2['id'],$size_arr)){ 
                                                                    ?>
                                                     <option value="<?php echo $data2['size']; ?>"><?php echo $data2['size']; ?></option>
                                                     <?php } } ?>
                                        </select> 
                                                        
                                                       <table>
                                                        <tr>
                                                        <th><img src="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>" class="immune-img"></th>
                                                        <th  class="plus"><?php echo $data2['size'].'-'.$data1['product_name'];?></th>
                                                        <?php if(isset($_SESSION['userpanel_user_id']) || isset($_SESSION['customerr_id'])){ ?>
                                               <th>MRP : <del><?php echo CURRENCY.' '.$data1['price'];?><del></th>
                                                 <th>DP:<?php echo CURRENCY.' '.$data1['dp'];?></th>
                                                <th>PV:<?php echo $data1['bv'];?></th>
                                     <?php }else{ ?>
                                          <th>MRP : <?php echo CURRENCY.' '.$data1['price'];?></th>
                                     <?php } ?>
                                                                 </tr>
                                                      </table>
                                                     </div>
                                                    <div class="modal-footer">
                                                     
                                                      <button type="submit" name="submit" class="btn btn-go-to-bag">Go to bag</button>
                                                     </div>
                                                </form>
                                                
                                                <!--end Added to Cart --> 
                                                         </div>
                                                        </div>
                                                     </div>
                                                     
                                                <div class="icon-wishlist">
                                                    <i class="icon-wishlist fa-solid fa-heart"></i>
                                                </div>
                                            </div>
                                            <?php }else{ ?> <strong style="color:red">OUT OF STOCK</strong> <?php }?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!--<div class="accordion-content">-->
            <!--    <div class="row">-->
            <!--        <div class="col-12 mt-5">-->
            <!--            <div class="accordion" id="myAccordion">-->
            <!--                <div class="accordion-item">-->
            <!--                    <h2 class="accordion-header" id="headingOne">-->
            <!--                        <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseOne">Primary Benefit</span>-->
            <!--                    </h2>-->
            <!--                    <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#myAccordion">-->
            <!--                        <div class="card-body">-->
            <!--                            <ul>-->
            <!--                                <li>Improves blood flow and circulatory system</li>-->
            <!--                                <li>Optimizes the circulation of stem cells for regeneration</li>-->
            <!--                                <li>Protects blood vessels and their elasticity</li>-->
            <!--                                <li>Improves heart health</li>-->
            <!--                                <li>Enhances physical performance</li>-->
            <!--                                <li>Supports the delivery of oxygen-rich blood to organs</li>-->
            <!--                            </ul>-->
            <!--                        </div>-->
            <!--                    </div>-->
            <!--                </div>-->
            <!--                <div class="accordion-item">-->
            <!--                    <h2 class="accordion-header" id="headingTwo">-->
            <!--                        <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseTwo">How It Works</span>-->
            <!--                    </h2>-->
            <!--                    <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#myAccordion">-->
            <!--                        <div class="card-body">-->
            <!--                            <p>circulastem��� uses natural, powerful ingredients such as ginseng and ginger, to help improve blood flow and the delivery of stem cells to the right organs. A necessary step for the regeneration of organ tissues and healthy new cells to maintain and renew your organs for a healthy body.</p>-->
            <!--                        </div>-->
            <!--                    </div>-->
            <!--                </div>-->
            <!--                <div class="accordion-item">-->
            <!--                    <h2 class="accordion-header" id="headingThree">-->
            <!--                        <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseThree">Disclaimer</span>-->
            <!--                    </h2>-->
            <!--                    <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#myAccordion">-->
            <!--                        <div class="card-body">-->
            <!--                            <p>This product is not intended to diagnose, treat, cure or prevent any disease. Please consult your primary care doctor for a medical consultation.</p>-->
            <!--                        </div>-->
            <!--                    </div>-->
            <!--                </div>-->
            <!--            </div>-->
            <!--        </div>-->
            <!--    </div>-->
            <!--</div>-->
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
        
        
        /*new style*/
        .nav-pills .nav-link.active, .nav-pills .show>.nav-link{
            border: 2px solid #0b6cac;
            background:none;
        }
        
    </style>
<div class="alert alert-success  alert-dismissible fade d-none" id="msg1" role="alert">
        <div class="d-flex align-items-center">
          <i class="fa fa-check" aria-hidden="true"></i>
          <div>
           Product has been added to cart.
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    </div>
    <div class="alert alert-success  alert-dismissible fade d-none" id="msg" role="alert">
        <div class="d-flex align-items-center">
          <i class="fa fa-check" aria-hidden="true"></i>
          <div>
            Your order has been saved in your autoshiped cart.
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    </div>

</main>





<script>
// star rating script
document.querySelector('#rating').addEventListener('click', function (e) {
   let action = 'add';
   for (const span of this.children) {
       span.classList[action]('active');
       if (span === e.target) action = 'remove';
   }
});
</script>



<script>
var buttonPlus  = $(".button-plus");
var buttonMinus = $(".button-minus");

var incrementPlus = buttonPlus.click(function() {
  var $n = $(this)
  .parent(".qty-container")
  .find(".quantity-field");
  $("#productQty").val(Number($n.val())+1)
  $n.val(Number($n.val())+1 );
});

var incrementMinus = buttonMinus.click(function() {
  var $n = $(this)
  .parent(".qty-container")
  .find(".quantity-field");
  var amount = Number($n.val());
  if (amount > 0) {
    $("#productQty").val(amount-1 )
    $n.val(amount-1);
  }
});
    // function handleProductCount(type){
        
    //     let valtoUpdate = document.getElementById("productQty").value
    //     let valtoShow = document.getElementById("showProductQty").value
    //     if(type == "INC"){
    //         console.log(parseFloat(valtoShow)+1, "INC")
    //         valtoShow.value = parseFloat(valtoShow)+1
    //         valtoUpdate.value = parseFloat(valtoShow)+1
    //     }else{
    //         console.log(valtoShow.value-1, "DEC")
    //         valtoShow.value = parseFloat(valtoShow)-1
    //         valtoUpdate.value = parseFloat(valtoShow)-1
    //     }
    // }
</script>

<script type="text/javascript">
    
    let msga1 = window.location.href.split("/").at(-1).split("&&").at(-1).split("=")[0];
    console.log(msga1,"out")
    if(msga1 == "msga1"){
        console.log(msg)
        document.getElementById("msg").classList.remove("d-none");
        document.getElementById("msg").classList.add("show");
    }
    let msg1 = window.location.href.split("/").at(-1).split("&&").at(-1).split("=")[0];
    console.log(msg,"out")
    if(msg1 == "msg1"){
        console.log(msg)
        document.getElementById("msg1").classList.remove("d-none");
        document.getElementById("msg1").classList.add("show");
    }
    
    
    
    
$('.product-img-main')
        // tile mouse actions
.on('mouseover', function(){
  $(this).children('.product-img-main__image').css({'transform': 'scale('+ $(this).attr('data-scale') +')'});
})
.on('mouseout', function(){
  $(this).children('.product-img-main__image').css({'transform': 'scale(1)'});
})
.on('mousemove', function(e){
  $(this).children('.product-img-main__image').css({'transform-origin': ((e.pageX - $(this).offset().left) / $(this).width()) * 100 + '% ' + ((e.pageY - $(this).offset().top) / $(this).height()) * 100 +'%'});
})
// tiles set up
.each(function(){
  $(this)
    // add a image container
    .append('<div class="product-img-main__image"></div>')
    // set up a background image for each tile based on data-image attribute
    .children('.product-img-main__image').css({'background-image': 'url('+ $(this).attr('data-image') +')'});
});


</script>
<!--<script type="text/javascript" src="./webAssets/js/main.js"></script>  -->

<?php include "webAssets/common/footer.php" ?>

