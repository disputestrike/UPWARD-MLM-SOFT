<?php include("includes/header.php");

unset($_SESSION['scart_products']);
unset($_SESSION['cart_products']);

?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        

        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="js/modernizr.min.js"></script>
        <script>
            var totalCount1 = 0;
            var totalCount2 = 0;
            var totalCountpv = 0;
            var totalCountpv1 = 0;
            var totalprd1 = 0;
            var totalprd = 0;
            var currentValue = 0;
            var currentValue1 = 0;
        </script>
        <style>
            .form-control {
                border: 1px solid #e9edf3;
                border-radius: 4px;
                padding: 7px 12px;
                height: 38px;
                max-width: 100%;
                color: #fff;
                background-color: #00404e;
                font-size: 14px;
                -webkit-box-shadow: none;
                box-shadow: none;
                -webkit-transition: all 300ms linear;
                -moz-transition: all 300ms linear;
                -o-transition: all 300ms linear;
                transition: all 300ms linear;
            }
            
            .card-box {
                padding: 20px;
                margin-top: 30px;
                -webkit-border-radius: 3px;
                border-radius: 3px;
                -moz-border-radius: 3px;
                background-clip: padding-box;
                margin-bottom: 20px;
                background-color: #fff;
                border: 1px solid #004250;
            }
            
             .member-name{
                font-size:13px;
            }
            .team-member{
                   display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
            }
           .proceedButton {
                   padding: 5px 20px;
    font-size: 15px;
    border-radius: 30px;
    color: black;
    background-color: orange;
    border: none;
    top:24px;
    position: absolute;
    right: 110px;
            }
            .cart-product-count{
                position: absolute;
    right: 23px;
    top: 16px;
    background-color: orange;
    padding: 1px 8px;
    border-radius: 50%;
            }
            
            /*add new style 29/11*/
            .modal-header {
    position: sticky;
    top: 0;
    bottom: 0;
    z-index: 1000;
    background: #ffffff;
}


.modal-dialog-centered {
    display: flex;
    align-items: center;
    min-height: calc(100% - var(--bs-modal-margin) * 2);
}


.search-style.form-control{
    background: white;
    width: 27%;
    border: 1px solid #ccc;
    color: #000000;
    margin:0px;
}
 .modal-title {
    /* margin: 12px 0; */
    line-height: 1.42857143;
    margin-top: 8px;
    margin-bottom: 6px;}
    
    .modal .modal-dialog .close{
    top: 1px;
    position: absolute;
    right: -18px;
    height: 32px;
    width: 32px;
    }
    .modal.in .verifyDialog{
        width:60%;
            -webkit-transform: translate(50%,50%);
    -ms-transform: translate(50%,50%);
    -o-transform: translate(50%,50%);
    transform: translate(50%,50%);
     
    }
    
    .scartBtn{
           padding: 7px 35px;
    background-color: orange;
    color: black;
    /* font-weight: bold; */
    font-weight: bold;
    border: none;
    }
    
    .goBtn{
       display: flex;
    justify-content: center;
    margin-top: 35px;
    column-gap: 16px;
    }
    
    .verifyModal.in{
        background: linear-gradient(45deg, rgba(0,0,0,0.7), black);
    }
    
    .modal-dialog{
            margin: 10px 0px 0 -7px !important;
    }
    
            @media (max-width:500px){
                .cart-product-count{
                    top: 40px;
                }
                
                .proceedButton{
                        right: 64px;
                        top: 50px;
                }
            }
        </style>

    </head>


    <body>

        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
            <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->



            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
                 <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">

                         <div class="row">
                            <div class="col-xs-12">
                                <div class="page-title-box">
                                    <h4 class="page-title"> Buy Package
</h4><span style="float:center;color:red"><?php echo @$_GET['msg'];?></span>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->

                        <div class="row">
                            <div class="col-lg-10 center-page">
                                

                                <div class="row">
                                    <?php      
                                        $ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from register_e_wallet where user_id='$userid'"));
                                        $user_ewalletamt=$ewalletdetail['amount'];
                                    ?>

                                  <?php
            
            if($f['country'] != 'UNITED STATES'){ ?>
            
            <h3 style="text-align:center;"> Available Amount in Activation Wallet : <?=CURRENCY?> <?php echo number_format($user_ewalletamt,2); ?> </h3><br/><br/>
            
            
            <?php } ?>

                                

                               <?php
                               
                                $alredy=mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='$userid' order by id desc limit 1");
                                $yesno=mysqli_num_rows($alredy); 
                                $der=mysqli_fetch_array($alredy);
                                 
                                $activepack=$der['package'];
                                $old_amt=$der['amount'];
                                $old_pb=$der['pb'];
                                 
                                    $i=1;
                                    $mst=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id>'".$f['user_plan']."'");
                                    while($mst1=mysqli_fetch_array($mst))
                                    {
                                        $next_pack_id = $mst1['id'] + 1;
                                        $nextpackQuery=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT pb FROM status_maintenance where id = '$next_pack_id'"));
                                
                                        if($nextpackQuery['pb']){
                                            $nextpb = $nextpackQuery['pb'] - 1;
                                        }else{
                                            $nextpb = "Unlimited";
                                        }
                                        
                                
                                
                                ?>

                                  <!--   <form name="infos<?php echo $i;?>" method="post" action="lifejacket_buy_code.php">-->
                                    <form name="infos<?php echo $i;?>" method="post" action="javascript:void(0)" id='form_id<?php echo $mst1['id'];?>'>

	                  <!--  <form name="input<?php echo $i;?>" method="post"  action="lifejacket_buy_code.php" id='form_id<?php echo $mst1['id'];?>'>-->
                                    <!--Pricing Column-->
                                    <article class="pricing-column col-md-4">
                                        <div class="inner-box card-box">
                                            <div class="ribbon-pricing"><span>PACKAGE</span></div>
                                            <div class="plan-header text-center">
                                             
                                                <h3 class="plan-title"><?php echo $mst1['name']; ?></h3>
                                                <!--<h2 class="plan-price"><?=CURRENCY?> <?php echo $mst1['amount']; ?></h2>-->
                                                 <h5 class="plan-title"><?php echo $mst1['pb']; ?> TO <?= $nextpb ?> PV</h5>
                                           
                                            </div>
                                            <ul class="plan-stats list-unstyled text-center">
                                                <!--<li><b><?php echo $mst1['sponsor_commission']; ?> %</b> Direct Income</li>-->
                                         
                                                <input type="hidden" name="package_id" value="<?php echo $mst1['id'];?>">
                                                <input type="hidden" name="amount" value="<?php echo $mst1['amount']; ?>">
                                                <input type="hidden" name="pay_pb" value="<?php echo $mst1['pb']; ?>">
                                                
                                                <input type="hidden" name="namess" value="<?php echo $mst1['name'];?>">
                                                
                                                <!--<input type="hidden" name="namess" value="<?php //echo $mst1['name'];?>">-->
                                                
                                                <input type="hidden" name="pay_mode" value="Activation Wallet">
                                                
                                                  <button type="button" class="btn btn-success btn-sm btn-bordred btn-rounded" data-toggle="modal" data-target="#myModal<?php echo $mst1['id'];?>">View Details</button>
                                                
                                                
                                                
                                                
                                                  <!-- Modal -->
                                                      <div class="modal fade" id="myModal<?php echo $mst1['id'];?>" role="dialog">
                                                        <div class="modal-dialog">
                                                        
                                                          <!-- Modal content-->
                                                          <div class="modal-content">
                                                            <div class="modal-header">
                                                              <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                              <h4 class="modal-title"><?php echo $mst1['name']; ?></h4>
                                                            </div>
                                                            <div class="modal-body">
                                                              <p><?php echo $mst1['description']; ?></p>
                                                            </div>
                                                            <div class="modal-footer">
                                                              <button type="button" class="btn btn-success" data-dismiss="modal">Close</button>
                                                            </div>
                                                          </div>
                                                          
                                                        </div>
                                                      </div>
                                                
                                                
                                                
                                              
                                            </ul>
                                            
                                          <!-- <div class="plan-info">
                                               <select class="form-control text-center" name="pay_mode" onchange="selectmode(<?php //echo $mst1['id'];?>)" id="mode<?php echo $mst1['id'];?>" required>
                                                    <option value="">Select Payment Mode</option>
                                                    <option value="Activation Wallet">Activation Wallet</option>
                                                  
                                                </select>
                                                <br>
                                                <input type="text" class="form-control" name="pin" placeholder="Enter Pin No" id="Pin<?php //echo $mst1['id'];?>" style="display:none">
                                                <input type="password" class="form-control password" name="password" placeholder="Enter Password" id="Password<?php echo $mst1['id'];?>" style="display:none">
                                           
                                            </div>-->
                                         
                                           <!--<div class="plan-info">
                                               <input type="text" class="form-control" required name="pin" placeholder="Enter Pin No">
                                              <input type="text" class="form-control" required name="password" placeholder="Enter Password">
                    
                                            </div>-->
                                            
                                            <div class="text-center">
                                                <a href="select-product.php?id=<?= $mst1['id'] ?>" type="button" class="btn btn-success w-lg btn-md w-md btn-bordred btn-rounded waves-effect waves-light">Buy Now</a>
                                            </div>
                                        </div>
                                    </article>  </form> 

                                    <?php $i++; }
                                   ?>
                                </div>
                            </div><!-- end col -->
                        </div>
                       
                        <!-- end row -->

                    </div> <!-- container -->

            <!-- content -->

            </div>
            
    <?php 
   $packQuery=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM status_maintenance ORDER BY id ASC");
    while($packData=mysqli_fetch_array($packQuery)){
        $pack_id    =   $packData['id'];
        $pack_amount=   $packData['amount'];
        $product_count=   $packData['pb'];
    ?>
<!--=================PRODUCT MODAL STARTS HERE==================-->
   <div id="myModal-<?php echo $pack_id; ?>" class="modal fade" role="dialog">
      <div class="modal-dialog modal-xl">
        <!-- Modal content-->
       <div class="modal-content">
            <form id="cart-form" method="post" action="prd-add-to-card1.php">
            <div class="modal-header">
                <h4 class="modal-title" style="color:green;"><?= $packData['name'] ?> - You have to select <?php echo $product_count; ?> PV products<button  type="button" data-toggle="modal" data-target="#verifyDetails" class="proceedButton proceed" style="display:none;">Proceeddd</button><span id="cart-product-info-<?php echo $pack_id; ?>" class="pull-right"><img src="images/shopping-cart.webp" width="30px" style="margin-left:20px"> </span></h4>
                <input type="hidden" name="ref" class="ref">
                <input type="hidden" name="pos" class="pos">
                <input type="search" class="form-control ds-input search-style" id="prosearch" name="prosearch" placeholder="Search..." aria-label="Search for..." autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="algolia-autocomplete-listbox-0" dir="auto" style="position: relative; vertical-align: top;">
               
                <p class="cart-product-count" ><span class="cart-num" >0</span></p>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
               
            <div class ="container">
            <div class="row">
            <?php 
            $productQuery=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products where status=0 ORDER BY bv DESC");
            while($productData=mysqli_fetch_array($productQuery)){ 
            ?>
           
                <input type="hidden" name="package_id_<?= $productData['product_id'] ?>" value="<?= $pack_id ?>">
              
                <input type="hidden" name="product_id_<?= $productData['product_id'] ?>" value="<?= $productData['product_id'] ?>">
               
               
	            <span style="visibility: hidden;"><</span>
	            <!--<div class="col-md-3 col-sm-6 h-100 w-100">-->
	            <div class="col-md-3 col-sm-6 h-100 w-100 product-item">
					<div class="team-member relative-position text-center">
						<img src="../cmsadmin/product_images/<?= $productData['actual_image'] ?>" class="img-responsive product-pic" alt="" width="50px">
							<div class="member-details headline text-center">
							<h3 class="member-name"><?= $productData['product_name'] ?></h3>
							<p>PV: <?= $productData['bv'] ?></p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="text" name="qty_<?= $productData['product_id'] ?>" id="qty_<?= $productData['product_id'] ?>" class="quantity" value="0" style="width:50px" readonly> 
							    <input type="hidden" name="hqty_<?= $productData['product_id'] ?>" id="hqty_<?= $productData['product_id'] ?>" class="hquantity" value="0" abc="0"> 
							    <input type="hidden" name="pvv_<?= $productData['product_id'] ?>" id="pvv_<?= $productData['product_id'] ?>" abc="<?= $productData['bv'] ?>" class="input_pv" value="0" style="width:50px"> 
							     <input type="hidden" name="qty1_<?= $productData['product_id'] ?>" id="qty1_<?= $productData['product_id'] ?>" class="quantity1" value="<?= $product_count ?>" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div>
						</div>
					</div>
				</div>
				
			<?php } ?>
			</div>
          </div>
          </div>
         
          </form>
        </div>
      </div>
    </div>
    <?php } ?>
    
    
                                                    <div class="modal verifyModal fade" id="verifyDetails" role="dialog">
                                                        <div class="modal-dialog verifyDialog  modal-dialog-centered">
                                                        
                                                          <!-- Modal content-->
                                                          <div class="modal-content">
                                                            <!--<div class="modal-header">-->
                                                            <!--  <button type="button" class="close" data-dismiss="modal">&times;</button>-->
                                                            <!--  <h4 class="modal-title">hello</h4>-->
                                                            <!--</div>-->
                                                            <div class="modal-body">
                                                            <h2>Do you want to set up Smartship ?</h2>
                                                            
                                                            <div class="goBtn">
                                                                <button class="Scartbtn"  data-toggle="modal" data-target="#scartModal">Yes</button>
                                                            <button class="Scartbtn" id="skip">Skip</button>
                                                            </div>
                                                            
                                                            </div>
                                                            <!--<div class="modal-footer">-->
                                                            <!--  <button type="button" class="btn btn-success" data-dismiss="modal">Close</button>-->
                                                            <!--</div>-->
                                                          </div>
                                                          
                                                        </div>
                                                    </div>
    
    
    
   
    
    
    
    <!--=================PRODUCT MODAL END HERE==================-->

              <?php  include("includes/footer.php"); ?>

            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->


        </div>
        <!-- END wrapper -->



        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!-- Sparkline charts -->
        <script src="js/jquery.sparkline.min.js"></script>
        <script src="js/jquery.profile.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>
        
        <script>
    function selectmode(id){
        var ids = id;
        var choosed = $("#mode"+ids).val();
        if(choosed=='Activation Wallet'){
           $("#Password"+ids).css("display","block");
            $("#Password"+ids).prop('required',true);
            
             $("#Pin"+ids).css("display","none");
            $("#Pin"+ids).prop('required',false);
            
           // $("#form_id"+ids).attr("action","lifejacket_buy_code.php");
        }else if(choosed=='pin'){
            $("#Password"+ids).css("display","none");
            $("#Password"+ids).prop('required',false);
            
           $("#Pin"+ids).css("display","block");
            $("#Pin"+ids).prop('required',true);
            
           // $("#form_id"+ids).attr("action","lifejacket_buy_code.php");
        } else{
            $("#Password"+ids).css("display","none");
             $("#Password"+ids).prop('required',false);
              $("#Pin"+ids).css("display","none");
              $("#Pin"+ids).prop('required',false);
             //$("#form_id"+ids).attr("action","making-deposit.php");
        }
    }
</script>

<script>
    function open_modal(id){
        
		    if(id != '' && id != '0'){
    		    $modal = $('#myModal-'+id);
    		    //if($(this).val() === 'donations'){
    		        totalCount1 = 0;
    		        totalCount2 = 0;
    		        totalCountpv = 0;
    		        totalCountpv1 = 0;
    		        totalprd = 0;
    		        totalprd1 = 0;
    		        currentValue1 = 0;
    		        currentValue = 0;
                    $(".cart-product-count").text(0);
                    var quantityInputs = $(".increase-btn").siblings(".quantity");
                    quantityInputs.val(0);
                    var pvvInputs = $(".increase-btn").siblings(".input_pv");
                    pvvInputs.val(0);
    		        
    		        $(".ref").val($(".sponsorid").val())
    		        $(".pos").val($(".binary_pos").val())
    		        
    		        $modal.modal('show');
    		        
    		    //}
    		}
    	}
    	
    	
    	$(".increase-btn").on("click", function() {
        var quantityInput = $(this).siblings(".quantity");
        var hquantityInput = $(this).siblings(".hquantity");
        var pvInput = $(this).siblings(".input_pv");
        
        var pvvv = parseInt(pvInput.attr('abc'));
        
        currentValue = parseInt(quantityInput.val());
        currentpvValue = parseInt(pvInput.val());
        
         var quantityInput1 = $(this).siblings(".quantity1");

        totalprd = parseInt(quantityInput1.val());

       
        var newValue = currentValue + 1;
        var newpvValue = currentpvValue + pvvv;

        
        quantityInput.val(newValue);
         pvInput.val(newpvValue);
        // alert(newValue);
         hquantityInput.attr('abc',newValue);
        
      
        totalCount1 = 0;
        currentValue = 0;
        currentpvValue = 0;
        totalCountpv = 0;
        

       
        $(".quantity").each(function() {
            currentValue = parseInt($(this).val());
            totalCount1 += currentValue;
        });
        
        $(".input_pv").each(function() {
            currentpvValue = parseInt($(this).val());

            // Increment the total count by the current value
            totalCountpv += currentpvValue;
        });
        
      
       $(".cart-product-count").text(totalCountpv);
        
        if(totalCountpv <= totalprd){
           $(".proceed").css("display", "block")
          
        }else{
            alert('you can not add more products !')
            quantityInput.val(newValue-1);
            pvInput.val(newpvValue - pvvv);
            $(".cart-product-count").text(totalCountpv - pvvv);
            //$(".proceed").css("display", "none")
        }
    });
    
    
    $(".decrease-btn").on("click", function() {
        // Find the associated quantity input box
        var quantityInput1 = $(this).siblings(".quantity");
        var pvInput1 = $(this).siblings(".input_pv");
        
        var pvvv1 = parseInt(pvInput1.attr('abc'));

        // Get the current value of the input box
        currentValue1 = parseInt(quantityInput1.val());
        currentpvValue1 = parseInt(pvInput1.val());
        
         var quantityInput2 = $(this).siblings(".quantity1");

        // Get the current value of the input box
        totalprd1 = parseInt(quantityInput2.val());

        // Increment the value by 1
        var newValue1 = currentValue1 - 1;
         var newpvValue1 = currentpvValue1 - pvvv1;
         
        
      
        // Update the input box with the new value
        quantityInput1.val(newValue1);
         pvInput1.val(newpvValue1);
         
        totalCount2 = 0;
        currentValue1 = 0;
         currentpvValue1 = 0;
        totalCountpv1 = 0;

        $(".quantity").each(function() {
            currentValue1 = parseInt($(this).val());

            totalCount2 += currentValue1;
        });
        
        $(".input_pv").each(function() {
            currentpvValue1 = parseInt($(this).val());

            // Increment the total count by the current value
            totalCountpv1 += currentpvValue1;
        });
        
        $(".cart-product-count").text(totalCountpv1);
        if(totalCountpv1 <= 0){
          $(".proceed").css("display", "none")
        }
    });
    
    $('#skip').on('click', function(){
        //  $('#cart-form').submit();
        
          var ddsfdsf = $('#hqty_13').attr('abc');
        
          alert(ddsfdsf);
    
        //var formData = $('#cart-form').serialize();
        //console.log(formData);
    })
    	
    	
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('prosearch');
    var productItems = document.querySelectorAll('.product-item');

    searchInput.addEventListener('input', function () {
        var searchTerm = searchInput.value.toLowerCase();

        productItems.forEach(function (item) {
            var productName = item.querySelector('.member-name').innerText.toLowerCase();

            if (productName.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });
});
</script>

    </body>
</html>