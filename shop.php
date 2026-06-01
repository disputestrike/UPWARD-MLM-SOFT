<?php include "webAssets/common/header.php";

include("includes/header.php");


 if($_GET['type']!=''){
    $_SESSION['purchase_type']=$_GET['type'];
 }
 if($_SESSION['purchase_type']=='repurchase'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_on = 'cart-update.php';  
 }
 
 
 


		if(isset($_POST['btn_autoship']) && $_POST['btn_autoship'] =="autoship")
		{
			if( !empty($_POST['product_id']) && !empty($_SESSION['user_id']))
			{
				global $mxDb;
				$user_id = $_SESSION['user_id'];
				$product_id = $_POST['product_id'];

				$update = array(
						'name'=>$_POST['name'],
						'username'=>$_POST['username'],
						'password'=>hash("sha256",$_POST['password']),
						'email'=>$_POST['email']
				);
			
				if($mxDb->update_record( 'admin', $update, $where ))
				{
					$mxDb->delete_record('admin_privileges', "admin_id='".$user_id."'");
					$privileage = $_POST['privileage'];
					foreach( $privileage as $privil){
						$insert_array = array(
								'privilege_page'=>$privil,
								'date'=>date('Y-m-d'),
								'add_date_time'=>date('Y-m-d H:i:s'),
								'admin_id'=>$user_id
						);
						$mxDb->insert_record( 'admin_privileges', $insert_array );
					}
					header("Location:cmsadmin/sub-admin-manage.php?msg=Update User successfully!&res=1");
				}
				else{
					header("Location:cmsadmin/sub-admin-manage.php?msg=Failed record updateion!&res=1");
				}
			}
			else
				header("Location:cmsadmin/sub-admin-manage.php?msg=Please fill fields information!&res=0");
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

</style>
<!--------------- Start-----main -------->
<main id="main">
    <!-- ======= Breadcrumbs ======= -->
 <div class="breadcrumbs">
        <div class="page-header d-flex align-items-center" style="background-image: url('assets/img/about-img.jpg');">
            <div class="container position-relative">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-6 text-center">
                        <h2 class="text-danger">Product Details</h2>
                        
                    </div>
                </div>
            </div>
        </div> 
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
                                        
                                        <form action="#" method="post">
                                            <div class="form-input-item"><label for="search" class="sr-only">search</label>
                                            <input type="text" id="prosearch" name="prosearch" placeholder="Search Products..."> 
                                            <button type="submit" name="search" class="btn-src"><i class="fa-solid fa-magnifying-glass"></i></button></div>
                                        </form>
                                    </div>
                                    <div class="product-name">
                                       <h5 class="sidebar-title">PRODUCT CATEGORIES</h5>
                                      <ul class="all-product-name">
                                          <li><a href="product-category.php"> Wellness</a></li>
                                          <li><a href="products.php"> Vitality</a></li>
                                          <li><a href="product--2.php"> Skin Care</a></li>
                                      </ul>
                                    </div>
                                </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="card-detail">
                                        <img src="assets/img/immune1.jpg" class="img-health img-nohover">
                                        <img src="assets/img/immune2.jpg" class="img-health img-hover">
                                        <div class="health-body">
                                            <!--<h5 class="health-text">Stemaxii</h5>-->
                                                      <div class="text-center">
                                                        <h5 class="health-text" style="margin-top:20px;">Stemaxii</h5>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span>5.0 (0)</span>
                                                       </div>
                                                       <hr>
                                                       
                                                          <div>
                                                               <h6> Retail $ 250.95(PV)(130pv)</h6>
                                                               
                                                           </div>
                                                                     
                                                            <div>
                                                             <h6 style="color:red;"><span style="font-size:16px; color:black;">Preferred </span>$ 188.00(130pv)</h6>
                                                           </div>                                             
                                                            <!-- BUTTON GROUP -->
                                                            <div class="d-flex flex-row justify-content-between align-items-center mt-3 rounded">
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
                                                            </div>
                                                           
                                          <div class="main-button1 stemaxii-btn mt-4">
                                                <a class="btn btn-more-details mb-4" href="product_details.php"><i class="fa-solid fa-cart-shopping"></i>Add to Cart</a>
                                                <a class="btn btn-more mb-4" href="cart.php"> <i class="fa-solid fa-clock"></i> Autoship</a>
                                          </div>
                                        </div>
                                        
                                        <span class="top-left"></span>
                                        <span class="bottom-right"></span>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="card-detail text-center">
                                        <img src="assets/img/immune3.jpg" class="img-health img-nohover">
                                        <img src="assets/img/immune2.jpg" class="img-health img-hover">
                                        <div class="health-body">
                                                       <div class="all-star text-center">
                                                        <h5 class="health-text" style="margin-top:20px;">Formulation</h5>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span><i class="fa-solid fa-star"></i></span>
                                                        <span>5.0 (0)</span>
                                                       </div>
                                                       <hr>
                                                            <div>
                                                               <h6>Retail $ 250.95(PV)(130pv)</h6>
                                                            </div>
                                                              <div>
                                                             <h6 style="color:red;">
                                                                 <span style="font-size:16px; color:black;">Preferred </span>$ 188.00(130pv)</h6>
                                                           </div>
                                                                                                                  
                                                            <!-- BUTTON GROUP -->
                                                            <div class="d-flex flex-row justify-content-between align-items-center mt-3 rounded">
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
                                                            </div>
                                                       
                                              <div class="main-button1 stemaxii-btn mt-4">
                                                <a class="btn btn-more-details mb-4" href="product-category.php" ><i class="fa-solid fa-cart-shopping"></i>Add to Cart</a>
                                                <a class="btn btn-more mb-4" href="cart.php"> <i class="fa-solid fa-clock"></i> Autoship</a>
                                          </div>
                                        </div>
                                        <span class="top-left"></span>
                                        <span class="bottom-right"></span>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="card-detail">
                                        <img src="assets/img/immune1.jpg" class="img-health img-nohover">
                                        <img src="assets/img/immune2.jpg" class="img-health img-hover">
                                        <div class="health-body">
                                              <div class="text-center">
                                                <h5 class="health-text" style="margin-top:20px;">Stemaxii</h5>
                                                <span><i class="fa-solid fa-star"></i></span>
                                                <span><i class="fa-solid fa-star"></i></span>
                                                <span><i class="fa-solid fa-star"></i></span>
                                                <span><i class="fa-solid fa-star"></i></span>
                                                <span><i class="fa-solid fa-star"></i></span>
                                                <span>5.0 (0)</span>
                                               </div>
                                               <hr>
                                                  <div>
                                                       <h6>Retail $ 250.95(PV)(130pv)</h6>
                                                       
                                                   </div>        
                                                    <div>
                                                     <h6 style="color:red;"><span style="font-size:16px; color:black;">Preferred </span>$ 188.00(130pv)</h6>
                                                   </div>                                             
                                                    <!-- BUTTON GROUP -->
                                                    <div class="d-flex flex-row justify-content-between align-items-center mt-3 rounded">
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
                                                    </div>         
                                          <div class="main-button1 stemaxii-btn mt-4">
                                                <a class="btn btn-more-details mb-4" href="product_details.php"><i class="fa-solid fa-cart-shopping"></i>Add to Cart</a>
                                                <form action="post-action.php" method="POST">
                                                    <input name="action" type="hidden" value="add_autoship" />
                                                    <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                                                    <input type="hidden" name="qty_autoship" id="qty_autoship" value="1">
                                                    
                                                    <input type="hidden" name="product_id" value="1">
                                                    <button class="btn btn-more mb-4" type="submit" value="autoship" name="btn_autoship"> <i class="fa-solid fa-clock"></i> Autoship</button>
                                                </form>
                                                
                                          </div>
                                        </div>
                                        
                                        <span class="top-left"></span>
                                        <span class="bottom-right"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main><!-- End #main -->

<script>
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