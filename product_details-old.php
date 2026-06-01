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

 if($_SESSION['purchase_type']=='repurchase' || $_SESSION['purchase_type']==''){
     $purchase_type = $_SESSION['purchase_type'];
      $post_on = 'cart-update.php';
      
 }

?>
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
                                        <div class="col-md-2">
                                            <div class="thumb-image">
                                                <img src="<?php echo 'assets/img/first-product.jpg'.$data1['actual_image'];?>" class="active w-100 img-health img-nohover">
                                                <img src="<?php echo 'assets/img/first-product.jpg'.$data1['image'];?>" class="w-100 img-health img-nohover">
                                                <img src="<?php echo 'assets/img/first-product.jpg'.$data1['m_image'];?>" class="w-100 img-health img-nohover">
                                                <img src="<?php echo 'assets/img/first-product.jpg'.$data1['l_image'];?>" class="w-100 img-health img-nohover">
                                           </div>

                                        </div>
                                        <div class="col-md-10">
                                            <div class="product-image">
                                                <!--<img src="assets/img/immune1.jpg" class="img-health img-nohover">-->
                                                 <div class="product-img-main" data-scale="2.2" data-image="<?php echo './cmsadmin/product_images/'.$data1['actual_image'];?>"></div>  
                                            </div>

                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="right-content-details">
                                        <div class="health-body mt-5">
                                            <h4 class="product-title"><?php echo $data1['product_name'];?></h4>
                                            <span class="product-sku">SKU : <?php echo $data1['product_code'];?></span><br>
                                            <span class="product-amount"><del><?php echo CURRENCY.' '.$data1['price'];?></del></span>
                                            <span class="product-amount"><?php echo CURRENCY.' '.$data1['dp'];?></span>
                                            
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
                                                <div class="stars">
                                                    <i class="fa-solid fa-star active"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                    <i class="fa-solid fa-star"></i>
                                                </div>
                                                <a class="btn-write-review" href="#">Write a review</a>
                                            </div>
                                            <div class="input-group">
                                                <input type="button" value="-" class="button-minus" data-field="quantity">
                                                <input type="number" step="1" max="" value="1" name="quantity" class="quantity-field">
                                                 <input type="button" value="+" class="button-plus" data-field="quantity">
                                             </div>
                                             
     <?php  if($data1['qty']>0){ ?>      
                        
                                            <div class="cart-content">
                                                <a  class="btn btn-add-cart" data-bs-toggle="modal" data-bs-target="#exampleModal">Add to cart</a>
                                                <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                 <div class="modal-dialog">
                                                  <div class="modal-content">
                                                   <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLabel">Item Added to Cart</h5>
                                                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                       </div>
                                                       
                                                       
                                                       <!--Added to Cart -->   
                                                <form id="cart-form" action="<?php echo $post_on; ?>" method="post">
                                                    <div class="modal-body">
                                                       
                                                    <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
                                                    <input type="hidden" name="type" value="add" />
                                                    <input type="text" name="quantity" value="1" min="1" max="10">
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
                                                                        <th><?php echo 'MRP'.CURRENCY.' '.$data1['price'];?></th>
                                                                        <th><?php //echo CURRENCY.' '.$data1['price'];?></th>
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

            <div class="accordion-content">
                <div class="row">
                    <div class="col-12 mt-5">
                        <div class="accordion" id="myAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingOne">
                                    <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseOne">Primary Benefit</span>
                                </h2>
                                <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#myAccordion">
                                    <div class="card-body">
                                        <ul>
                                            <li>Improves blood flow and circulatory system</li>
                                            <li>Optimizes the circulation of stem cells for regeneration</li>
                                            <li>Protects blood vessels and their elasticity</li>
                                            <li>Improves heart health</li>
                                            <li>Enhances physical performance</li>
                                            <li>Supports the delivery of oxygen-rich blood to organs</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingTwo">
                                    <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseTwo">How It Works</span>
                                </h2>
                                <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#myAccordion">
                                    <div class="card-body">
                                        <p>circulastem��� uses natural, powerful ingredients such as ginseng and ginger, to help improve blood flow and the delivery of stem cells to the right organs. A necessary step for the regeneration of organ tissues and healthy new cells to maintain and renew your organs for a healthy body.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingThree">
                                    <span class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseThree">Disclaimer</span>
                                </h2>
                                <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#myAccordion">
                                    <div class="card-body">
                                        <p>This product is not intended to diagnose, treat, cure or prevent any disease. Please consult your primary care doctor for a medical consultation.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<script type="text/javascript">
    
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

