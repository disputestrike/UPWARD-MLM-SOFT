<?php include "webAssets/common/header.php";

include("includes/header.php");


 if($_GET['type']!=''){

    $_SESSION['purchase_type']=$_GET['type'];
 
 }
 if($_SESSION['purchase_type']=='repurchase'){
     $purchase_type = $_SESSION['purchase_type'];
      $post_on = 'cart-update.php';
      
 }
?>
<style>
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
.shop-section .stars i.active {
    color: #ffb851;
    transform: scale(1.2);
}

.shop-section .btn-write-review {
    margin-left: 20px;
}

.card-details{
    height:754px;
}

.stemaxii-btn{
    margin-top:137px;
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
                        <h2 class="text-danger">Wellness Product Details</h2>
                        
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
                                   <h5 class="sidebar-title">Product Categories</h5>
                                   <ul class="all-product-name">
                                      <li><a href="product-category.php">WELLNESS</a></li>
                                      <li><a href="products.php">VITALITY</a></li>
                                      <li><a href="product--2.php">SKIN CARE</a></li>
                                  </ul>
                                </div>
                            </div>
                                </div>
                                
                                    <div class="col-md-4 text-center">
                                    <div class="card-details">
                                        <img src="assets/img/immune1.jpg" class="img-health img-nohover">
                                        <img src="assets/img/immune2.jpg" class="img-health img-hover">
                                        <div class="health-body">
                                            <h5 class="health-text">Stemaxii</h5>
                                            <p>Stemaxii is a proprietary blend of 23 natural ingredient designed to
                                                    support DNA repair, stem cell activation, cellular detoxification and activate
                                                    longevity.
                                                    Stemaxii brings maximum benefits to your health. A miracle to your stem cells
                                                    with unbelievable and unimaginable results.
                                                    Storage: store in a cool and dry place
                                                    Usage: 1 tablet a day (30 Tablets in a bottle).</p>
                                                    
                                                     <p>Stemaxii is a proprietary blend of 23 natural ingredient designed to
                                                    support DNA repair, stem cell activation, cellular detoxification and activate
                                                    longevity.
                                                    Stemaxii brings maximum benefits to your health. A miracle to your stem cells
                                                    with unbelievable and unimaginable results.
                                                    Storage: store in a cool and dry place
                                                    Usage: 1 tablet a day (30 Tablets in a bottle).</p>
                                               <div class="main-button stemaxii-btn">
                                            <a href="product_details.php?id=<?php echo $data1['product_id'];?>" class="btn btn-more-details mb-4">Add to Cart</a>
                                                <a class="btn btn-more mb-4" href="cart.php"> <i class="fa-solid fa-clock"></i> Autoship</a>
                                          </div>
                                        </div>
                                        
                                        <span class="top-left"></span>
                                        <span class="bottom-right"></span>
                                    </div>
                                </div>
                            
                                <!--<div class="col-md-4 text-center">-->
                                <!--    <div class="card-details">-->
                                <!--        <img src="assets/img/immune2.jpg" class="img-health img-nohover">-->
                                <!--        <img src="assets/img/immune1.jpg" class="img-health img-hover">-->
                                <!--        <div class="health-body">-->
                                <!--            <h5 class="health-text">Stemforte速 Plus</h5>-->
                                <!--            <p>It is an advanced all-in-one adult stem cell and telomere support formula that helps delay the aging process by optimizing your cell health and longevity through the rejuvenation of your cells and adult stem cells. Begin to feel young, look better, and improve your overall health at the cellular level.</p>-->
                                <!--          <div class="main-button">-->
                                <!--                <a class="btn btn-more-details mb-4">More Details</a>-->
                                <!--                <a class="btn btn-more mb-4" href="product_details.php"> <i class="fa-regular fa-plus"></i>Add To Cart</a>-->
                                <!--          </div>-->
                                <!--        </div>-->
                                <!--        <span class="top-left"></span>-->
                                <!--        <span class="bottom-right"></span>-->
                                <!--    </div>-->

                                <!--</div>-->
                                
                                <div class="col-md-4 text-center">
                                    <div class="card-details">
                                        <img src="assets/img/immune3.jpg" class="img-health img-nohover">
                                        <img src="assets/img/immune2.jpg" class="img-health img-hover">
                                        <div class="health-body">
                                            <h5 class="health-text">FORMULATION</h5>
                                            <p>Active ingredients include: Sea Buckthorn Berry Extract StemberryTM
                                                        (Hippophae rhamnoides 30% proanthocyanidins),
                                                        AFA Blue-Green Algae Extract, Fucus vesiculosus extract (70% fucoidan & 20%
                                                        Phlorotannins), Notoginseng Extract (10% Notoginsenosides), Aloe macroclada
                                                        StemAloeTM, BFG-Immune (Beta glucans {1-3} fermentation, 85%),Highly
                                                        Fractionated Colostrum, Piper Nigrum Extract (Black pepper extract).
                                                        
                                                        Inactive ingredients include Magnesium stearate, Hydroxypropyl Methyl
                                                        Cellulose (Vegetarian capsules).
                                                        PRIMARY BENEFITS
                                                        • Supports liberation of stem cells within the body
                                                        • Completely natural formulation of 24 ingredients
                                                        • Free of transgenics
                                                        • Enhanced immune activity and function
                                                        • Healthy cardiovascular system</p>
                                        <div class="main-button stemaxii-btn">
                                            <a href="product_details.php?id=<?php echo $data1['product_id'];?>" class="btn btn-more-details mb-4">Add to Cart</a>
                                                <a class="btn btn-more mb-4" href="cart.php"> <i class="fa-solid fa-clock"></i> Autoship</a>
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

<?php include "webAssets/common/footer.php" ?>