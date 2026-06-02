<?php
/* Front door now points to the modern storefront (/m/).
   Reversible: delete this block to restore the legacy home page. */
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: /m/index.php'.($qs ? ('?'.$qs) : ''), true, 302);
exit;
?>
<?php include "webAssets/common/header.php" ?>

<!--------- Hero ---Section ------------>

<!--<section class="top-banner">-->
<!--    <img src="webAssets/img/top-banner.jpg" />-->
<!--</section>-->
<style>
.top-banner-section .carousel-indicators{
    opacity:0;
}

.banner-para p{
    margin-bottom:0px;
    text-align: justify;
}

@media (max-width:600px){
    .banner-para p{
        font-size:15px;
        line-height:24px;
    }
}


/*    .carousel .carousel-item {*/
/*  height: 600px;*/
/*}*/

/*.carousel-item img {*/
/*    position: absolute;*/
/*    object-fit: fill;*/
/*    top: 0;*/
/*    left: 0;*/
/*    min-height: 600px;*/
/*}*/

/*  .carousel .carousel-item {*/
/*    height: 80vh;*/
/*  }*/
/*  .carousel-item img {*/
/*    position: absolute;*/
/*    object-fit: cover;*/
/*    background-position: center center;*/
/*    filter: brightness(60%);*/
/*    top: 0;*/
/*    left: 0;*/
/*    min-height: 80vh;*/
/*}*/
/*.top-banner-section .carousel-indicators{*/
/*    display:none;*/
/*}*/


/*@media (max-width:500px){*/
/*    .carousel-item img{*/
/*        position: absolute;*/
/*    object-fit: cover;*/
/*    width: 100%;*/
/*    height: 100%;*/
/*    background-position: center center;*/
/*    filter: brightness(40%);*/
/*    top: 0;*/
/*    left: 0;*/
/*    min-height: 90vh;*/
/*    }*/

</style>
<section class="top-banner-section">
   <!-- Carousel -->
<div id="demo" class="carousel slide" data-bs-ride="carousel">

  <!-- Indicators/dots -->
  <div class="carousel-indicators">
    <button type="button" data-bs-target="#demo" data-bs-slide-to="0" class="active"></button>
    <button type="button" data-bs-target="#demo" data-bs-slide-to="1"></button>
    <!--<button type="button" data-bs-target="#demo" data-bs-slide-to="2"></button>-->
  </div>
  
  <!-- The slideshow/carousel -->
  <div class="carousel-inner">
    <div class="carousel-item active">
      <img src="frontAssets/img/bannerBg-01.jpg" alt="banner" class="d-block" class="img-fluid" >
      <div class="carousel-caption">
        <!--<p>We had such a great time in LA!</p>-->
        <!--<h3>LIVE HEALTHY</h3>-->
      </div>
    </div>
    
    <div class="carousel-item">
     <img src="frontAssets/img/bannerBg-02.jpg" alt="banner" class="d-block" class="img-fluid">
      <div class="carousel-caption">
        <!--<p>Thank you, Chicago!</p>-->
        <!--<a href="#">More Details</a>-->
        <!--<h3>LIVE HEALTHY</h3>-->
      </div> 
    </div>
   
  </div>
  
  <!-- Left and right controls/icons -->
  <button class="carousel-control-prev" type="button" data-bs-target="#demo" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#demo" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
</div>

</section>

<div class="banner-para">
    <div class="container">
        <p>Discover the <strong>NEW YOU</strong>, Empower <strong>YOUR LIFE</strong>, and <strong>LIVE EXTRAORDINARILY</strong> with Upward. We offer more than just <strong>PRODUCTS</strong>; we provide life-altering <strong>TRANSFORMATIONS</strong>.<br> At <strong>UPWARD</strong>, our mission is nothing short of revolutionary. We aim to impact the lives of <strong>1 BILLION</strong> individuals by catalyzing profound change. How do we do this? By delivering products that enhance well-being, create opportunities for wealth, and spread goodwill in our communities and around the globe.</p>
    </div>
</div>

<!--dowload video on pop up-->
<!--
<div class="modal-video">
 <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
 Download Video
</button>

<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body">
       
       <video class="main-video" autoplay muted controls>
           <source src="webAssets/video/VID-20231216-WA0003.mp4" type="video/mp4">
       </video>
       
      </div>
     <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary">Understood</button>
      </div>
    </div>
  </div>
</div>
</div>
-->

<div class="welcome-video">
    <div class="container">
<video class="main-video" autoplay muted controls>
           <source src="webAssets/video/new-video.mp4" type="video/mp4">
</video>
</div>
</div>


<!--<section id="hero" class="hero">
    <div class="container position-relative">
        <div class="row gy-5" data-aos="fade-in">
            <div class="col-lg-6 order-2 order-lg-1 d-flex flex-column justify-content-center text-center text-lg-start text-content">
                <h2> Welcome to the Upward Biotechnology International Community of the united people working and achieving real dream
 </h2>
                <p>The Upward Way is more than just a philosophy; it&#39;s our way of life. We wholeheartedly believe that by
                    cleansing our bodies, minds, and spirits, we create the foundation for transformation. Embracing this
                    journey of change, we understand that true vitality and well-being are the ultimate outcomes.</p>
                <div class="d-flex justify-content-center justify-content-lg-start">
                    <a href="#" class="btn-get-started">More Details</a>
                </div>
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <img src="webAssets/img/slider.png" class="img-fluid" alt="" data-aos="zoom-out" data-aos-delay="100">
            </div>
        </div>
    </div>
</section>-->
<!-- ----------Start-Health-Section----------- -->

<main id="main">
    <section class="hero health-section">
        <div class="icon-boxes position-relative">
            <div class="container position-relative">
                <div class="row gy-4">

                    <div class="col-xl-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                        <div class="icon-box">
                            <div class="icon">
                                <img src="webAssets/img/thrive3.jpg" class="img-fluid">
                            </div>
                            <h5 class=""><a href="" class="stretched-link">Shop</a></h5>
                            <h4 class="title"><a href="products.php?type=guest" class="stretched-link">CELLIFEIQ </a></h4>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                        <div class="icon-box">
                            <div class="icon">
                                <img src="webAssets/img/thrive2.jpg" class="img-fluid">
                            </div>
                             <h5 class=""><a href="" class="stretched-link">Shop</a></h5>
                            <h4 class="title"><a href="products.php?type=guest" class="stretched-link">LIVEVITAL TEA</a></h4>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                        <div class="icon-box">
                            <div class="icon">
                                <img src="webAssets/img/k.jpg" class="img-fluid">
                            </div>
                             <h5 class=""><a href="" class="stretched-link">Shop</a></h5>
                            <h4 class="title"><a href="products.php?type=guest" class="stretched-link">INFUZE</a></h4>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
    <section id="call-to-action" class="call-to-action">
        <div class="container text-center" data-aos="zoom-out">
        </div>
    </section>
    <section id="services" class="services sections-bg">
        <div class="container" data-aos="fade-up">
            <div class="row gy-4" data-aos="fade-up" data-aos-delay="100">
                <div class="col-lg-4 col-md-6 text-center">
                    <div class="service-item  position-relative">
                        <div class="icon">
                            <img src="webAssets/img/help-health.png">
                        </div>
                        <h3>Revitalize Your Health</h3>
                        <p>Transform your total health with our naturally formulated products, enriched with functional ingredients that promote overall well-being. Rediscover a younger, revitalized you as our products are guaranteed to yield the most positive results. Nature made, and approved by science! Explore the secret to a healthier and more youthful life.</p>
                        <!--<a href="#" class="readmore stretched-link">Read more <i class="bi bi-arrow-right"></i></a>-->
                    </div>
                </div><!-- End Service Item -->

                <div class="col-lg-4 col-md-6 text-center">
                    <div class="service-item position-relative">
                        <div class="icon">
                            <img src="webAssets/img/help-health1.png">
                        </div>
                        <h3>Enhance Your Immunity</h3>
                        <p>Strengthen your defenses and fortify your body with a potent blend of natural ingredients. Genuine vitality transcends basic well-being; it involves optimizing every cell in your body for peak performance. This transformation cultivates robust health and enhances your overall quality of life. Our formulas are expertly crafted to guide you on a transformative path toward comprehensive well-being and unwavering resilience</p>
                        <!--<a href="#" class="readmore stretched-link">Read more <i class="bi bi-arrow-right"></i></a>-->
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 text-center">
                    <div class="service-item position-relative">
                        <div class="icon">
                            <img src="webAssets/img/help-health2.png">
                        </div>
                        <h3>Embrace the Upward life</h3>
                        <p>Don't hold back, as working towards your desires and having the opportunity to enjoy the rewards is well within your reach. Experience the freedom of managing your time and potential financial success, working alongside friends and at your own pace. Take control of your time to work towards enhancing your earnings. Live with Fulfillment! Live with Happiness! Live in Health and Live in Wealth! Get Started.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--<section id="about" class="about">-->
    <!--    <div class="container" data-aos="fade-up">-->
    <!--        <div class="row gy-4">-->
    <!--            <div class="col-lg-6">-->
    <!--                <div class="content ps-0 ps-lg-5">-->
    <!--                    <h3>Stem cell and Immune Booster</h3>-->
    <!--                    <p class="fst-italic">-->
    <!--                       Your health heralds the realization of your dreams and visions. Our stem cell-->
    <!--                        and immune booster are functional products that offer anti -aging benefits,-->
    <!--                        vitality and ultimate immune system support.-->
    <!--                        Control the way you age. Be ageless with Stemaxii!-->
    <!--                    </p>-->
    <!--                    <ul>-->
    <!--                        <li><i class="bi bi-check-circle-fill"></i> 1. Prepare: This first step is designed to gently detoxify your body, by removing dead cells and improving the circulation in the body.</li>-->
    <!--                        <li><i class="bi bi-check-circle-fill"></i> 2. Renew: Once your body is detoxified, its able to absorb the rich nutrients of the products in the Renew Step. Stem cells begin to multiply, telomeres begin to strengthen and organs feel nourished and renewed.</li>-->
    <!--                        <li><i class="bi bi-check-circle-fill"></i> 3. Nourish: In the Nourish Step, the recommended products are providing health and protection to all major organs, keeping cells healthy and nourished.</li>-->
    <!--                    </ul>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--            <div class="col-lg-6">-->
    <!--                <img src="webAssets/img/girl-fit-health.jpg" class="img-fluid roun   GAded-4 mb-4" alt="">-->
    <!--            </div>-->
    <!--        </div>-->
    <!--    </div>-->
    <!--</section>-->

    <section class="immunity-section">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="section-heading">
                        <h3 id="boost">TRANSFORM YOUR HEALTH NATURALLY!</h3>
                    </div>
                </div>
                <!--first product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product121.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon1.png" class="rounded-circle">
                                    </div>
                                    <div class="content-part">
                                        <h3>ONFIRE WITH MCT</h3>
                                        <p>Lipotropic Formula, Antioxidant Vitamin C, Botanical Complex</p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports</h3>
                                        <p>Calorie burning and appetite suppression Enhanced cognitive function and physical performance. Gradual release for all-day energy Antioxidant and anti-inflammatory support</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--second product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product2.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon2.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>THERMA SLIM</h3>
                                        <p><span class="font-style">Powerful Blend Of Natural Ingredients:</span>
                                        <br>
                                        including Cha de Bugre, Maca, Caralluma Fimbriata, L-Theanine, Banaba Leaf, Pomegranate, Guggul Gum, Chromium, and Caffeine Anhydrous.
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Calorie burning and appetite suppression
Enhance cognitive function and physical performance. Gradual release for all-day energy
Antioxidant and anti-inflammatory support</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--third product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product3.png">
                                    </div>
                                </div>
                                 <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon3.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>RESTORE</h3>
                                        <p>
                                     Contains Chondroitin Sulfate Complex, Glucosamine Sulfate, and MSM (Methylsulfonylmethane)
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Joint health and comfort.
Improved flexibility and reduced inflammation. Relief from joint discomfort.
Consultation with a healthcare provider for suitability.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--fourth product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product4.png">
                                    </div>
                                </div>
                               <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon4.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>MAX DETOX</h3>
                                        <p><span class="font-style">Cleansing The 7 Elimination Pathways:</span>
                                            <br>
                                   Liver, Lungs, Blood, Skin, Colon, Kidney, Lymphatic System.
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Gentle and natural body cleansing. Relief from occasional constipation.
Promotion of digestive health and colon function. Elimination of harmful toxins and waste</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--fifth product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product5.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon5.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>THRIVE</h3>
                                        <p><span class="font-style">Broad Spectrum Multivitamin with 42 Fruits And Vegetables Proprietary Blend </span>
                                            
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p> Comprehensive nutritional support Heart, brain, and nerve health Antioxidant protection. Immunity and inflammation support Bio available vitamins and minerals. </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--sixth product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product6.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon6.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>SE.RENE ADAPTOGEN</h3>
                                        <p>Contains Nine Adaptogenic Herbs</p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p> Stress management and mood enhancement Cognitive and physical performance improvement. Neuroprotective, anti-inflammatory,
and antioxidant effects.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--seventh product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product7.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon7.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>SYGNAL</h3>
                                        <p>Herbal Extracts Tumeric and Ginger, Formulated with Bromelain</p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>  Reduced Inflammation
                                        <br>
                                        Improved Circulation
                                        <br>
                                       Improved Flexibility
                                       <br>
                                       Relief from Body aches and Pain
                                        
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--eight product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="webAssets/img/product/product8.png">
                                    </div>
                                </div>
                               <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="webAssets/img/product icons/product-icon8.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>PB-30</h3>
                                        <p><span class="font-style">Probiotics with 30 Billion Colony Forming Units (cfu) From 10 Beneficial Bacterial Strains </span></p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Gut health and microbiome balance Digestive wellness Immune system enhancement. High probiotic count for maximum effectiveness. 
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                
            </div>
        </div>
    </section>
    
    <section class="philosophy-info">
    <div class="container">
        <div class="main-info">
            <h3>The Upward Way</h3>
            <h5>Cleanse Transform Thrive</h5>
            <p>The Upward Way is more than just a philosophy; it's our way of life. We wholeheartedly believe that by cleansing our bodies, minds, and spirits, we create the foundation for transformation. Embracing this journey of change, we understand that true vitality and well-being are the ultimate outcomes. At UPWARD, we are dedicated to guiding you through this process, assisting you in achieving a life where thriving in health, happiness, and abundance is not merely a goal but a tangible reality.</p>
        </div>
    </div>        
    </section>
    
    
    
    <section id="about2" class="about mission-section">
        <div class="container" data-aos="fade-up">
            <div class="row gy-4">
                <div class="col-lg-6">
                    <img src="webAssets/img/mission-left1.jpg" class="img-fluid rounded-4 mb-4" alt="">
                </div>
                <div class="col-lg-6 text-center">
                    <div class="content ps-0 ps-lg-5 content-part">
                        <h3>Preferred Customers</h3>
                        <p>Unlock an exclusive savings of 25% or more off the regular retail prices for all our exceptional products. Gain access to a diverse range of bundles, special promotions, and exclusive perks that are not available to the general public. Additionally, participate in our Loyalty Program to earn complimentary products as a token of our appreciation for your loyalty and support!</p>
                        <!--<a href="#" class="link-para">Learn more about the Preferred Customer Program here. </a>-->
                        <a class="btn btn-primary" href="https://upwardint.com/dashboard/register-2.php">Join as a Preferred Customer</a>
                    </div>
                </div>
            </div>
            <div class="row gy-4 mt-5">
                <div class="col-lg-6">
                    <div class="content ps-0 ps-lg-5 content-part">
                        <h3>Brand Partner</h3>
                        <p>Open the door to a realm of boundless opportunities! We equip you with the necessary tools and training to kickstart your business, allowing you the freedom to work from any location, at any time, and begin your journey to earning. Become a part of our supportive community, driven by a shared passion for health and wellness, and a collective vision to introduce life-changing products to the world!</p>
                        <!--<a href="#" class="link-para">Learn more about IBO rewards here.</a>-->
                        <a class="btn btn-primary" href="https://upwardint.com/dashboard/register-1.php">Become a Brand Partner</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="webAssets/img/mission-left2.jpg" class="img-fluid rounded-4 mb-4" alt="">
                </div>
            </div>

        </div>
    </section>
</main>
<?php include "webAssets/common/footer.php" ?>