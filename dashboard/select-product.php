<?php include("includes/header.php");?>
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
    border: 1px solid orange;
    top:24px;
    /*position: absolute;*/
    right: 110px;
            }
             .proceedButton:hover{
                  background-color: white;
             }
            .cart-product-count{
                 position: absolute;
    right: -14px;
    background-color: orange;
    padding: 1px 8px;
    border-radius: 50%;
    display: inline-block;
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
    .productHeader{
           display: flex;
    justify-content: space-between;
        padding: 0px 10px;
        flex-wrap: wrap;
    }
    .verifyModal.in{
        background: linear-gradient(45deg, rgba(0,0,0,0.7), black);
    }
    
    .modal-dialog{
            margin: 10px 0px 0 -7px !important;
    }
    .proceedDetails{
           display: flex;
    align-items: center;
    column-gap: 20px;
       position: fixed;
    right: 30;
    z-index: 999;
    }
    
            /*@media (max-width:500px){*/
            /*    .cart-product-count{*/
            /*        top: 40px;*/
            /*    }*/
                
            /*    .proceedButton{*/
            /*            right: 64px;*/
            /*            top: 50px;*/
            /*    }*/
            /*}*/
        </style>
<style>

.smartshipModal{
    background-image:linear-gradient(rgba(255,255,255,0.6) , rgba(255,255,255,0.6)) , url(images/logo.png);
        background-size: cover;
}




/* The Modal (background) */
.modal1 {
  display: none; /* Hidden by default */
  position: fixed; /* Stay in place */
  z-index: 1; /* Sit on top */
  padding-top: 100px; /* Location of the box */
  left: 0;
  top: 0;
  width: 100%; /* Full width */
  height: 100%; /* Full height */
  overflow: auto; /* Enable scroll if needed */
  background-color: rgb(0,0,0); /* Fallback color */
  background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
}

/* Modal Content */
.modal-content1 {
  background-color: #fefefe;
  margin: auto;
  padding: 20px;
  border: 1px solid #888;
  width: 50%;
}

/* The Close Button */
.close1 {
    background-color: #313a46;
    opacity: 1;
    border: 2px solid #ffffff;
    text-shadow: none;
    color: #ffffff;
    border-radius: 50%;
           height: 32px;
    width: 32px;
    font-size:21px;
    font-weight:bold;
}

.close1:hover,
.close1:focus {

  text-decoration: none;
  cursor: pointer;
}
.modal-content1 .product-pic{
    width:150px;
}
 table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            margin-top:20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
         .newRow{
            display:flex;
            flex-wrap:wrap;
        }

        @media only screen and (max-width: 600px) {
            
                .newRow{
            display:flex;
            flex-direction:column;
        }
            
            
            
            /*th, td {*/
            /*    display: block;*/
            /*    width: 100%;*/
            /*    box-sizing: border-box;*/
            /*}*/

            /*th, td {*/
            /*    text-align: center;*/
            /*}*/
            

.modal-content1 {
    width:95%;
}
            
            .modal.in .verifyDialog{
                    transform: translate(30%,50%);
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
                                    <h4 class="page-title"> Select Enrolment Pack Product
                        </h4><span style="float:center;color:red"><?php echo @$_GET['msg'];?></span>
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->
                        <div class="row">
                        </div>
                        <!-- end row -->
                    </div> 
                    <!-- container -->

            <!-- content -->

            </div>
            
            <?php
            $pack_id = $_GET['id'];
            $next_pack_id = $pack_id + 1;
            $packQuery=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM status_maintenance where id = '$pack_id'"));
            $nextpackQuery=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM status_maintenance where id = '$next_pack_id'"));
            
             if($nextpackQuery['pb']){
                $nextpb = $nextpackQuery['pb'] - 1;
            }else{
                $nextpb = "1000000000";
            }
         
            ?>
            <form id="cart-form" method="post" action="javascript:void(0)">
             
             <input type="hidden" id="next_pb" name="next_pb" value="<?= $nextpb ?>">
             
             <div class ="container">
                 <div class="productHeader">
                     <div>
                           <h4 class="" style="color:green;"><?= $packQuery['name'] ?> - You have to select between <?php echo $packQuery['pb']; ?> to <?= $nextpb ?> PV products</h4>
                     </div>
                      <div class="proceedDetails">
                          
                          <?php
                          if($f['autoship_status'] == '0'){ ?>
                              <button  type="button" data-toggle="modal" data-target="#verifyDetails" class="proceedButton proceed" style="display:none;">Proceed</button>
                          <?php }else{ ?>
                              <button class="proceedButton proceed" id="skip" style="display:none;">Proceed</button>
                          <?php }
                          ?>
                          
                           
                            <span id="cart-product-info-<?php echo $pack_id; ?>" class="pull-right"><img src="images/shopping-cart.webp" width="30px" style="margin-left:20px"> </span>
                            <p class="cart-product-count" ><span class="cart-num" >0</span></p>
                      </div>
                 </div>
               
            <div class="row newRow">
            <?php 
            $productQuery=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products  where status=0  ORDER BY bv DESC");
            while($productData=mysqli_fetch_array($productQuery)){ 
            ?>
           
                <input type="hidden" name="package_id_<?= $productData['product_id'] ?>" value="<?= $pack_id ?>">
              
                <input type="hidden" name="product_id_<?= $productData['product_id'] ?>" value="<?= $productData['product_id'] ?>">
               
               
	            <!--<span style="visibility: hidden;"><</span>-->
	            <!--<div class="col-md-3 col-sm-6 h-100 w-100">-->
	            <div class="col-md-3 col-sm-6 h-100 w-100 product-item">
					<div class="team-member relative-position text-center">
						<img src="../cmsadmin/product_images/<?= $productData['actual_image'] ?>" class="img-responsive product-pic" alt="" width="75px">
							<div class="member-details headline text-center">
							<h3 class="member-name"><?= $productData['product_name'] ?></h3>
							<p>PV: <?= $productData['bv'] ?></p>
							<button onclick="open_modal(<?php echo $productData['product_id'];?>);">View Detail</button>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:black;background-color: white;">-</button>  
							    <input type="text" name="qty_<?= $productData['product_id'] ?>" id="qty_<?= $productData['product_id'] ?>" class="quantity" value="0" style="width:50px" readonly> 
							    <input type="hidden" name="pvv_<?= $productData['product_id'] ?>" id="pvv_<?= $productData['product_id'] ?>" abc="<?= $productData['bv'] ?>" class="input_pv" value="0" style="width:50px"> 
							    <input type="hidden" name="qty1_<?= $productData['product_id'] ?>" id="qty1_<?= $productData['product_id'] ?>" class="quantity1" value="<?= $packQuery['pb'] ?>" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:black;background-color: white;">+</button>	 
							</div>
						
						</div>
					</div>
				</div>
				
				
			
				    <div id="myModal-<?php echo $productData['product_id']; ?>" class="modal fade" role="dialog">
                                                        <div class="modal-dialog">
                                                        
                                                          <!-- Modal content-->
                                                          <div class="modal-content1">
                        <!--<span class="close">&times;</span>-->
                        <button type="button" class="close1" data-dismiss="modal">×</button>
                        <center>
                            <img src="../cmsadmin/product_images/<?= $productData['actual_image'] ?>" class="img-responsive product-pic" alt="productImg">
                        </center>
                        
                         <table>
                            <!--<thead>-->
                            <!--    <tr>-->
                            <!--        <th> </th>-->
                            <!--        <th>Details</th>-->
                            <!--    </tr>-->
                            <!--</thead>-->
                            <tbody>
                                <tr>
                                    <td>Product Name</td>
                                    <td><?= $productData['product_name'] ?></td>
                                </tr>
                                <tr>
                                    <td>Product Price</td>
                                    <td><?= CURRENCY . $productData['price'] ?></td>
                                </tr>
                                 <tr>
                                    <td>Product DP</td>
                                    <td><?= CURRENCY . $productData['dp'] ?></td>
                                </tr>
                               
                            </tbody>
                        </table>
                        <p id="textM"><?= $productData['description'] ?></p>
                      </div>
                                                          
                                                        </div>
                                                      </div>
				
				
			
				
				
			<?php } ?>
			</div>
          </div>
       </form>
       <!--<div class="text-center">-->
       <!--     <button  type="button" data-toggle="modal" data-target="#verifyDetails" class="proceedButton">Proceed</button>-->
       <!--</div>-->
   
    
    <div class="modal verifyModal fade" id="verifyDetails" role="dialog">
                                                        <div class="modal-dialog verifyDialog  modal-dialog-centered">
                                                        
                                                          <!-- Modal content-->
                                                          <div class="modal-content smartshipModal">
                                                            <!--<div class="modal-header">-->
                                                            <!--  <button type="button" class="close" data-dismiss="modal">&times;</button>-->
                                                            <!--  <h4 class="modal-title">hello</h4>-->
                                                            <!--</div>-->
                                                            <div class="modal-body">
                                                            <h2>Do you want to set up Smartship ?</h2>
                                                            
                                                            <div class="goBtn">
                                                                <button class="Scartbtn" id="yes">Yes</button>
                                                            <button class="Scartbtn" id="skip">Skip</button>
                                                            </div>
                                                            
                                                            </div>
                                                            <!--<div class="modal-footer">-->
                                                            <!--  <button type="button" class="btn btn-success" data-dismiss="modal">Close</button>-->
                                                            <!--</div>-->
                                                          </div>
                                                          
                                                        </div>
                                                    </div>
    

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
 
    $(".increase-btn").on("click", function() {
        
        var nextpv = $('#next_pb').val();
        
       
        var quantityInput = $(this).siblings(".quantity");
      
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
       
       //alert(nextpv);
       
        //alert(totalCountpv);
        if(totalCountpv >= totalprd && totalCountpv <= nextpv){
           $(".proceed").css("display", "block")
          
        }else if(totalCountpv > nextpv){
            alert('you can not add more than '+nextpv+' PV products, if you want add more products please change your package !')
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
        
        if(currentValue1 != '0'){
            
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
        }
    });
    
    $('#skip').on('click', function(){
        $('#cart-form').attr('action', 'prd-add-to-card1.php');
        $('#cart-form').submit();
    })
    
    $('#yes').on('click', function(){
         $('#cart-form').attr('action', 'prd-add-to-cart2.php');
        $('#cart-form').submit();
    })
    	
    	
</script>
<script>
function open_modal(id){
        
		    if(id != '' && id != '0'){
    		    $modal = $('#myModal-'+id);
    		    $modal.modal('show');
    		   
    		}
    	}



</script>



    </body>
</html>