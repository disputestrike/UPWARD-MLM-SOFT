            <div class="main-menu-area theme-color-2 sticky">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-3">
                            <div class="category-toggle-wrap">
                                <div class="category-toggle">
                                    <i class="ion-android-menu"></i>
                                    all categories
                                    <span><i class="ion-android-arrow-dropdown"></i></span>
                                </div>
                                <nav class="category-menu">
                                    <ul class="categories-list">
                                        <?php
                                    $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat=0 ");
                                 while($data1=mysqli_fetch_array($data))
                                       { ?>
                                        <li class="menu-item-has-children"><a href="shop.php?subcat_id=&cat_id=<?php echo base64_encode($data1['category_id']); ?>&pro_id="><?php echo $data1['name']; ?></a>
                                            <!-- Mega Category Menu Start -->
                                            <ul class="category-mega-menu dropdown two-column">
                                          <?php    $data_cat=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat='".$data1['category_id']."'");
                                             $count=mysqli_num_rows($data_cat);
                                              while($data_cat1=mysqli_fetch_array($data_cat))
                                          {?>   
                                                <li class="menu-item-has-children">
                                                    <a href="shop.php?subcat_id=<?php echo base64_encode($data_cat1['category_id']);?>&cat_id=<?php echo base64_encode($data_cat1['parent_cat']);?>&pro_id="><?php echo $data_cat1['name']; ?></a>
                                                <?php if($count > 0){ ?> 
                                                    <ul class="dropdown">
                                       <?php $data_cat11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where sub_category='".$data_cat1['category_id']."'"));?>
                                                        <li><a href="product-details.php?id=<?php echo base64_encode($data_cat11['product_id']);?>"><?php echo $data_cat11['product_name']; ?></a></li>
                                                    </ul>
                                                         <?php } ?>
                                                </li>
                                            <?php }?> 
                                            </ul><!-- Mega Category Menu End -->
                                        </li>
                                        <?php } ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="main-menu home-main">
                                <!-- main menu navbar start -->
                                <nav class="desktop-menu">
                                    <ul>
                                        <li class="active"><a href="index.php">Home</a></li>
                           
                                        <!--<li><a href="sub_category.php">shop <i class="fa fa-angle-down"></i></a>-->
                                        <!--    <ul class="dropdown">-->
                                        <!--        <li><a href="#">shop grid layout <i class="fa fa-angle-right"></i></a>-->
                                        <!--            <ul class="dropdown">-->
                                        <!--                <li><a href="shop.php">shop grid left sidebar</a></li>-->
                                                        <!--<li><a href="shop-grid-right-sidebar.html">shop grid right sidebar</a></li>-->
                                                        <!--<li><a href="shop-grid-full-3-col.html">shop grid full 3 col</a></li>-->
                                                        <!--<li><a href="shop-grid-full-4-col.html">shop grid full 4 col</a></li>-->
                                        <!--            </ul>-->
                                        <!--        </li>-->
                                          
                                        <!--    </ul>-->
                                        <!--</li>-->
                                
                                        <li><a href="contact-us.php">Contact us</a></li>
                                    </ul>
                                </nav>
                                <!-- main menu navbar end -->
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <div class="contact-top">
                                <div class="contact-top-icon">
                                    <img src="assets/img/icon/download.png" alt="">
                                </div>
                                <div class="contact-top-info">
                                    <p>call us now</p>
                                    <a href="#">+91.2345.6789</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
