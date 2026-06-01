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
                                                <h2 class="plan-price"><?=CURRENCY?> <?php echo $mst1['amount']; ?></h2>
                                                 <h5 class="plan-title"><?php echo $mst1['pb']; ?> PV</h5>
                                           
                                            </div>
                                            <ul class="plan-stats list-unstyled text-center">
                                                <!--<li><b><?php echo $mst1['sponsor_commission']; ?> %</b> Direct Income</li>-->
                                         
                                                <input type="hidden" name="package_id" value="<?php echo $mst1['id'];?>">
                                                <input type="hidden" name="amount" value="<?php echo $mst1['amount']; ?>">
                                                <input type="hidden" name="pay_pb" value="<?php echo $mst1['pb']; ?>">
                                                <input type="hidden" name="namess" value="<?php echo $mst1['name'];?>">
                                                
                                                <!--<input type="hidden" name="namess" value="<?php //echo $mst1['name'];?>">-->
                                                
                                                <input type="hidden" name="pay_mode" value="Activation Wallet">
                                                        
                                                  <button type="button" class="btn btn-success btn-sm btn-bordred btn-rounded" data-toggle="modal" data-target="#myModal<?php echo $mst1['id'];?>">View Package Details</button>


                                            
                                            <div class="text-center">

                                                <!--<a href="select-product.php?id=<?= $mst1['id'] ?>" type="button" class="btn btn-success w-lg btn-md w-md btn-bordred btn-rounded waves-effect waves-light">Buy Now</a>-->
                                            </div>
                                        </div>
                                    </article>  </form> 

 


  <div class="modal fade" id="myModal<?php echo $mst1['id'];?>" role="dialog">
                    <div class="modal-dialog modal-lg">
                    
                      <!-- Modal content-->
                        <form  method="post" action="billing1.php">

                      <div class="modal-content">
                        <div class="modal-header">
                          <button type="button" class="close" data-dismiss="modal">&times;</button>
                      <h3 class="plan-title"  style="color: #000;"><?php echo $mst1['name']; ?></h3>
                                                <h2 class="plan-price"  style="color: #000;"><?=CURRENCY?> <?php echo $mst1['amount']; ?></h2>
                                                 <h5 class="plan-title"  style="color: #000;"><?php echo $mst1['pb']; ?> PV</h5>
                                           
                          <input type="hidden" name="package_id" value="<?php echo $mst1['id'];?>">
<input type="hidden" name="amount" value="<?php echo $mst1['amount']; ?>">
<input type="hidden" name="pay_pb" value="<?php echo $mst1['pb']; ?>">
<input type="hidden" name="namess" value="<?php echo $mst1['name'];?>">
<input type="hidden" name="pay_mode" value="Activation Wallet">
                        </div>
                        <div class="modal-body">
                          <p><?php echo $mst1['description']; ?></p>
                        </div>
                        <div class="modal-footer">
                    <input type="submit" name="submit<?php echo $i;?>" value="Proceed To Checkout" class="add-to-cart btn btn-success">

                          <button type="button" class="btn btn-success" data-dismiss="modal">Close</button>
                        </div>
                      </div>
                      </form>
                    </div>
                  </div>
                                    <?php $i++; 
                                        }
                                   ?>
                                </div>
                            </div><!-- end col -->
                        </div>
                       
                        <!-- end row -->

                    </div> <!-- container -->

            <!-- content -->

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
        
        //  alert(ddsfdsf);
    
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