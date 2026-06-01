<?php

//session_start();
include "webAssets/common/header.php";



include("includes/header.php");



// echo 5454;
// exit;

//echo '<pre>';print_r($_SESSION);die();
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if(!isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] == ""){
    //header("Location: dashboard/login.php");
    $_SESSION['url'] = $urls;
    echo "<script type='text/javascript'> document.location = 'login.php'; </script>";
  //header('Location: dashboard/login1.php?msg=Please Login before payment.');
  exit();
}else{
     if($_POST['shiptype']=='2'){ $_SESSION['shiptypes'] = 2;}elseif($_POST['shiptype']=='1'){ $_SESSION['shiptypes'] = 1; } 
    $user_id = $_SESSION['userpanel_user_id'];
    $f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$user_id' OR username='$user_id')"));
}
   
   
            foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                     // set variables to use in content below
                      $product_name = $cart_itm["product_name"];
                      $product_qty = $cart_itm["quantity"];
                       $product_id = $cart_itm["product_id"];
          $nwds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from eshop_products where product_id='$product_id'"));
          $qty=$nwds['qty'];
          //echo $qty; die();
          if ($qty<$product_qty) {
            //echo "<script language='javascript'> alert('Stock Not Available!'); window.location.href='cart.php'; </script>";
            echo "<script type='text/javascript'> document.location = 'cart.php?errmsg=$product_name Product is Out of Stock!.'; </script>";
          }
                      } 
 ?>   
 
 <script>
     var amttt = 0;
     var statuuss = 0;
 </script>
 
 <link href="webAssets/css/app.min.css" rel="stylesheet">
    <main class="site-wrapper site-wrapper-reveal">
        <!--== Start Checkout Page Content Wrapper ==-->
        <div class="checkout-page-wrapper">
            <div class="container">
                 <div class="row">
                   <div class="col-lg-10"></div> <div class="col-lg-2"><strong style="text-align:right;color:blue;"><?php echo strtoupper($_SESSION['purchase_typess']);?></strong></div>
                 </div>        
                <br>
                
                <div class="row">
                    <div class="col-12">
                        <div class="checkout-page-coupon-area">
                             <center><p style="color: red;"><?php echo $_GET['msg'];?></p></center>
                        </div>
                    </div>
                </div>


                <form action="shopping-payment.php" method="post" class="myForm" id='myForm'>

                <div class="row">
                    <div class="col-lg-6">
                        <!-- Checkout Form Area Start -->
                        <div class="checkout-billing-details-wrap">
                            <h2>Billing Details</h2>
                            <div class="billing-form-wrap">
                                
                                <input type="hidden" name="stripeToken" id="stripeToken">

                            
                                      <?php if($_POST['shiptype']=='2'){ $_SESSION['shiptypes'] = 2;}elseif($_POST['shiptype']=='1'){ $_SESSION['shiptypes'] = 1; } ?>
                                        <input type="hidden" name="shiptype1" value="<?=$_SESSION['shiptypes'];?>">

                                        
                                        <div id="stype" style="display:block">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-input-item mt-0"><label for="f_name" class="">First Name</label> 

                                            <input type="text" id="first_name" name="first_name" value="<?php echo $f['first_name']; ?>" placeholder="First Name" required></div>
                                        </div>
                                       <div class="col-md-6">
                                            <div class="form-input-item mt-0">
                                                <label for="f_name" class="">Last Name</label> 
                                            <input type="text" id="last_name" name="last_name" value="<?php echo $f['last_name']; ?>" placeholder="Last Name" required></div>
                                        </div>
                                    
                                        <div class="col-md-6">
                                            <div class="form-input-item">
                                            <label for="email" class="">Email Address</label>
                                            <input type="email" id="email" name="email" value="<?php echo $f['email']; ?>" placeholder="Email Address" required></div>
                                        </div>
                                        <div class="col-md-6">
                                             <div class="form-input-item"><label for="phone" class="">Mobile No.</label> 
                                             <input type="text" name="telephone" value="<?php echo $f['telephone']; ?>" id="phone" placeholder="Mobile No." required></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-input-item"><label for="street-address" class="">Street Address</label> <input type="text" id="lin1b" name="address" value="<?php echo $f['address']; ?>" placeholder="Street address Line 1" required></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-input-item">
                                                
                                                          <label>Country</label>
                                                    <select class="form-control" name="country" id="country"  required>
                                                  <!--   <option value="">--Select Country--</option>-->
                                                    <?php 
                                                    
                                                    
                                                    $capitalized = ucwords(strtolower($f['country']));
                                                    
                                                    
                                                        $resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `countries`");
                                                        while($cnrty = mysqli_fetch_array($resos2)){ ?>
                                                        <option value="<?php echo $cnrty['name']?>" <?php if($capitalized==$cnrty['name']){ echo "selected='selected'";}?> main_st="<?php echo $cnrty['id']?>">  <?php echo $cnrty['name']?></option>
                                                    <?php }
                                                    ?>
                                                    </select>
                                                </div>
                                        </div>
                                        <div class="col-md-6">
                                             <div class="form-input-item"><label for="street-address" class="">State</label>
                                               <input type="text" value="<?php echo $f['state'];?>" main_sts="<?php echo $f['state']?>"  id="states"  name="states" placeholder="State" >
                                               </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-input-item"><label for="town" class="">Town / City</label> <input type="text" id="citys" name="citys" value="<?php echo $f['city']; ?>" placeholder="Town / City" required></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-input-item"><label for="postcode" class="">Postcode / ZIP</label> <input type="text" id="zipcode" name="zipcode" value="<?php echo $f['zipcode']; ?>" placeholder="Postcode / ZIP" required></div>
                                        </div>
                                        
                                    </div>
                                   
                           
                      <!--       <div class="form-input-item"><label for="statess" class="">State</label> 
                        
                         <select class="form-control" name="states" id="states" required>
                             <option value="">--select state--</option>
                          <?php 
                               $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM states WHERE 1");
                               while($st=mysqli_fetch_array($q1)){
                          ?>
                          <option value="<?php echo $st['name'];?>"<?php if($f['state']==$st['name']){ echo "selected='selected'";}?> main_st="<?php echo $st['id']?>"><?php echo $st['name'];?></option>
                        <?php }?>
                        </select>
                        </div>-->
                        
                         <!-- <div class="form-input-item"><label for="town" class="">Town / City</label> 
                         <select class="form-control" name="citys" id="citys" required>
                         <option value="<?php echo $f['city'];?>"><?php echo $f['city'];?></option>
                        </select></div>-->
                            

                </div>

                </div>
                
                <div class="checkout-billing-details-wrap">

                            <h2>Shipping Details</h2>

                            <div class="billing-form-wrap">
                              
                                <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                    
                                  <input type="checkbox" name="billingtoo" onclick="FillBilling(this.form)">
                                  <label for="inputEmail1" class="control-label">Click here if same as billing address </label>

                                  </div>
                                  </div>

                                    <div class="row">

                                        <div class="col-md-6">

                                            <div class="form-input-item mt-0"><label for="f_name" class="">First Name</label> 

                                            <input type="text" id="first_nameb" name="first_nameb" value="" placeholder="First Name" required></div>

                                        </div>

                                       <div class="col-md-6">

                                            <div class="form-input-item mt-md-0"><label for="l_name" class="">Last Name</label> 

                                            <input type="text" id="last_nameb" name="last_nameb" value="" placeholder="Last Name" required></div>

                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-input-item"><label for="email" class="">Email Address</label> <input type="email" id="emailb" name="emailb" value="" placeholder="Email Address" required></div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-input-item"><label for="phone" class="">Mobile No.</label> <input type="text" name="telephoneb" value="" id="telephoneb" placeholder="Mobile No." required></div>
                                        </div>
                                         <div class="col-md-6">
                                             <div class="form-input-item"><label for="street-address" class="">Street Address</label> <input type="text" id="addressb" name="addressb" value="" placeholder="Street address Line 1" required></div>
                                         </div>
                                         <div class="col-md-6">
                                             <div class="form-input-item">
                                                      <label>Country</label>
                                                        <select class="form-control" name="countryb" id="countryb"  required>
                                                         <option value="">--Select Country--</option>
                                                        <?php 
                                                            $resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `countries`");
                                                            while($cnrty = mysqli_fetch_array($resos2)){ ?>
                                                            <option value="<?php echo $cnrty['name']?>">  <?php echo $cnrty['name']?></option>
                                                        <?php }
                                                        ?>
                                                        </select>
                                                    </div>
                                         </div>
                                         
                                         <div class="col-md-6">
                                             <div class="form-input-item"><label for="street-address" class="">State</label>
                                               <input type="text" value=""  id="stateb"  name="stateb" placeholder="State" >
                                               </div> 
                                         </div>
                                            <div class="col-md-6">
                                                <div class="form-input-item"><label for="town" class="">Town / City</label> <input type="text" id="cityb" name="cityb" value="" placeholder="Town / City" required></div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-input-item"><label for="postcode" class="">Postcode / ZIP</label> <input type="text" id="zipcodeb" name="zipcodeb" value="" placeholder="Postcode / ZIP" ></div>
                                            </div>

                                    </div>

                
                                     


                                                   

 
                                      <!--<div class="form-input-item"><label for="street-address" class="">Country</label> <input type="text" value="" id="countryb"  name="countryb" placeholder="Country" ></div>-->
<!--
                                 <div class="form-input-item"><label for="statess" class="">State / Divition</label> 
                                        <select class="form-control" name="stateb" id="stateb" required>
                                             <option value="">--select state--</option>
                                          <?php 
                                               $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM states WHERE country_id='101'");
                                               while($st=mysqli_fetch_array($q1)){
                                          ?>
                                          <option value="<?php echo $st['name'];?>" main_sts="<?php echo $st['id']?>"><?php echo $st['name'];?></option>
                                        <?php }?>
                                        </select>
                  
                  </div>-->
                
                  <!--<div class="form-input-item"><label for="town" class="">City</label> 
                    <select class="form-control" name="cityb" id="cityb" required>
                         <option value="<?php echo $f['city'];?>"><?php echo $f['city'];?></option>
                        </select>
                  
                  </div>-->


                         

  <!-- 

                            <div class="form-input-item"><label for="statess" class="">State / Divition</label> <input type="text" id="stateb" name="stateb" value="" placeholder="State / Divition" ></div>
-->


                            


                    </div>

                </div>
                
                
 </div>
        

            </div>
            <div class="col-lg-6 col-xl-5 ml-auto">
                <!-- Checkout Page Order Details -->
                <div class="order-details-area-wrap">
                    <h2>Your Order</h2>
                    <div class="order-details-table table-responsive">
                        <table class="table table-borderless">
                         
                            <tfoot>
                                
                                 <tr class="cart-subtotal">

                                    <td>Shipping Method</td>

                                    <td><?= ($_SESSION['shiptypes'] == 2) ? 'By Courier' : 'Office Pickup'; ?></td>

                                </tr>
                                
                                
                                
                                <tr class="cart-subtotal">
                                    <td>Subtotal</td>
                                    <td><?php echo CURRENCY.($_SESSION['dp_amount']); ?></td>
                                    <!--<td><?php echo CURRENCY.($_SESSION['dp_amount']-$_SESSION['gst']); ?></td>-->
                                </tr>
                              <tr class="cart-subtotal">
                                    <td>Tax</td>
                                    <td><?php echo CURRENCY.$_SESSION['gst']; ?></td>
                                </tr>

                                 <tr class="cart-subtotal">
                                    <td>PV</td>
                                    <td><?php echo $_SESSION['bv_total']; ?></td>
                                </tr>
                                
                                 <?php if($_SESSION['shiptypes']==2){ 
                               
                                
                                ?>
                                <tr class="cart-subtotal" style="display: none;">
                                    <td>Shipping</td>
                                    
                                    <td id="shippingAmount"><?php echo $_SESSION['delivery_charge']; ?></td>
                                </tr>
                                 <tr class="cart-subtotal">
                                    <td>Select Shipping Type:</td>
                                    <td></td>
                                 </tr>
                              
                                 <tr>
                                     <td>
                                          <?php 
                                               $qs1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM shipping_type WHERE status='0'");
                                               while($sst=mysqli_fetch_array($qs1)){
                                          ?>
                                        <input type="radio" id="html" name="delivery_charge" <?php if($sst['id']=='1'){echo 'required';}?> onclick="changeShippingAmount('<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>', this)" 
                                        
                                        
                                        
                                        <?php
                                        // if($sst['id']=='1'){
                                        //     echo 'checked';
                                        // }
                                        
                                        ?>
                                        
                                        
                                        value="<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>">
                                       <!-- <input type="radio" id="html" name="delivery_charge" onclick="changeShippingAmount('<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>', this)" value="<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>">-->
                                            <label for="html" style="font-size: 14px;font-weight: 500;"><?php echo $sst['name'];?> (<?php echo CURRENCY.' '.$sst['amount'];?>)</label><br>
                                        <?php }?>
                                      <td>
                                 </tr>
                                <?php }else{ ?>
                                <tr class="cart-subtotal">
                                    <td>Shipping</td>
                                    <?php $_SESSION['delivery_charge'] = 0;
                                    ?>
                                    <td>0</td>
                                </tr>
                                <?php } ?>
                                
                        
                                                         
                                    <?php
                                  //  echo $_SESSION['delivery_charge']; 
                                    ?>
                                    <!--</td>-->
                                <!--</tr>-->
                                
                                <tr class="final-total">
                                 <!--   <td>Total</td>-->
                                  <!--  <td><span class="total-amount"><?php //echo CURRENCY.$_SESSION['final_amount']; ?></span></td>-->
                                  
                                   <td>Total</td>
                                    <?php 
                                    $_SESSION['final_amount']=$_SESSION['dp_amount']+$_SESSION['delivery_charge']+$_SESSION['gst'];
                                    $fnamt = $_SESSION['final_amount'];
                                    $dch = $_SESSION['delivery_charge'];
                                    $fullamt =$_SESSION['dp_amount']+$_SESSION['gst'];
                                    $product_gst=$_SESSION['gst'];
                                    ?>
                                    <?php if($_SESSION['shiptypes']==2){ ?>
                                    <td>
                                        <span class="total-amount"><?php echo CURRENCY; ?></span>
                                        <span id="totalAmount" hidden><?php echo $fullamt; ?></span>
                                        <span id="amountShow"><?php echo $fullamt; ?></span>
                                    
<!--<input type="hidden" id="direct-bank-transfer" name="paymentmethod" value="DBT" disable>-->
                                    </td>
                                    <?php }else{ ?>
                                    <td>
                                        <span class="total-amount"><?php echo CURRENCY; ?></span>
                                        <span id="totalAmount" hidden><?php echo $fullamt; ?></span>
                                        <span id="amountShow"><?php echo $fullamt; ?></span>
                                    </td>
                                    <?php } ?>
                                </tr>
                                
                               
                                
                            </tfoot>
                        </table>
                    </div>

<div class="payment-method">
    <h6>Payment Method</h6>
<!-- <p>

<input type="radio" id="direct-bank-transfer" name="paymentmethod" value="DBT" disable>
<label for="direct-bank-transfer">Direct Bank Transfer</label>

<br>

<input type="radio" id="direct-bank-transfer" name="paymentmethod" value="COF" checked>
<label for="direct-bank-transfer">Cash On Delivery </label>

<br>
Make your payment directly into our bank account. Please use your Order ID as the payment reference.
</p> -->

 <?php  //echo "select amount from final_e_wallet where user_id='".$f['user_id']."'";
        $shoppamount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from register_e_wallet where user_id='".$f['user_id']."'"));
     /*   $shoppamount1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from reorder_wallet where user_id='".$f['user_id']."'"));
 $shoppamount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from shopping_e_wallet where user_id='".$f['user_id']."'"));*/
        ?>
        
        <div class="cart-detail my-5">

          <!-- <input type="hidden" name="paymentmethod" value="Ewallet"> -->
          <!-- <strong>Ewallet</strong> -->
           <?php
            
            //if($f['country'] != 'UNITED STATES'){ 
           // if($f['country'] != 'UNITED STATES'){ ?>
          <div class="form-group">
            <div class="">
              <input type="radio" onclick="show2('ewallet');" id="paymentmethod" name="paymentmethod" value="Ewallet" class="" required>
              <label class="" for="customRadio1">E Wallet [Total Amount : <?php echo CURRENCY.$shoppamount['amount'];?>]</label>
            </div>
            
               <?php //}
            
            ?>
            
            
            <!--  <div class="">
              <input type="radio" onclick="show2();" id="paymentmethod" name="paymentmethod" value="Rwallet" class="" required>
              <label class="" for="customRadio1">Reorder Wallet [Total Amount : $<?php echo $shoppamount1['amount'];?>]</label>
            </div> -->
            <?php// if($_GET['type']=='admin1'){ ?>
            <div class="">
            <input type="radio" id="paymentmethod" onclick="show1('online');" name="paymentmethod" value="online" class="" required>
             <label class="" for="customRadio1">Credit Card Payment</label>
            </div>

        <?php// } ?>
          </div>
          
          <div class="form-group" id="div1" style="display: none;">
            <div class="">
                <label class="" for="customRadio1">Enter Password</label>
                <input class="form-control" id="transactionpass" name="transactionpass" placeholder="Enter Password"  type="password" required >
            </div>
          </div>
         </div>
        </div>

        <div class="order-details-footer">
            
            <p id="message">
             
            </p>

            <!--<div class="custom-control custom-checkbox mt-10"><input type="checkbox" id="privacy" class="custom-control-input" required> <label for="privacy" class="custom-control-label">I AGREE THAT I have carefully read and agree to comply with the UPWARD’s Policies and Procedures. Your payment is now being processed, and your card will be charged the amount above. </label></div>-->
            
          
            <button type="submit" name="placeorder" id="place_order" class="btn btn-bordered mt-25 buy_now btn login-button" style="display: none;">Place Order</button></div>
            
            <button type="button" name="placeorder" id="place_with_card" class="btn btn-bordered mt-25 buy_now btn login-button" style="display: none;">Place Order With Card</button></div>
       </div>
            </div>

        </div>

    </form>

        </div>
        </div>
        <!--== End Checkout Page Content Wrapper ==-->
    </main>
    <!--== Start Footer Area Wrapper ==-->
     <?php include "webAssets/common/footer.php" ?>
     
     
 
     <script>
            function changeShippingAmount(typ, event){
                
                // if($('#radio_button').is(':checked')) {
                    $("#shippingAmount").text(typ)
                    var oldamountTxt = $("#totalAmount").text()
                    var amounttoShow = (Number(oldamountTxt)+Number(typ))
                    $("#amountShow").text(amounttoShow.toFixed(2))
                    statuuss = 0;
                    amttt = amounttoShow;
                    
                    //alert(amttt);
                    
                    $.ajax({
        type: "POST",
        url: "update_session.php",
        data: { amttt: amttt },
        success: function (response) {
            console.log(response); // Log the server response
        },
        error: function (error) {
            console.error("Error updating session variable: ", error);
        }
    });
                // }
            }
            
            
            
              function show2(){
                document.getElementById('div1').style.display = 'block';
                document.getElementById('place_order').style.display = 'block';
                
                document.getElementById("message").innerHTML = `<input type='checkbox' required> I have read and agree to the E-WALLET Auto Charging
By submitting an Autoship order I understand my E-WALLET balance will be charged for the selected Autoship products every twenty eight(28) days, and will continue to be charged until its cancelled on UPWARD's website by the distributor or customer or when UPAWRAD receives my written or verbal notification requesting cancellation. If no SUFFICEINT balance is available in the account, the Autoship will be automatically cancelled and the account will become INACTIVE.`
              }
            
                function show1(){
                     $('#transactionpass').removeAttr('required');
                      document.getElementById('div1').style.display = 'none';
                document.getElementById('place_order').style.display = 'none';
                 document.getElementById('place_with_card').style.display = 'block';
                  
                     document.getElementById("message").innerHTML = `<input type='checkbox' id="i_agree" required> I AGREE THAT I have carefully read and agree to comply with the UPWARD’s Policies and Procedures. Your payment is now being processed, and your card will be charged the amount above. 
`
              
                 }
          </script>


          <script>
// jQuery('#shiptype').on('change',function(){
//     if($(this).val()=='2'){
//         $('#stype').show();
//         $("#first_name").prop('required',true);
//         $("#last_name").prop('required',true);
//         $("#email").prop('required',true);
//         $("#telephone").prop('required',true);
//         $("#address").prop('required',true);
//         $("#city").prop('required',true);
//         $("#state").prop('required',true);
//         $("#zipcode").prop('required',true);

//         $('#stype1').hide();
//         $("#puc").prop('required',false);


//     } else {

//         $('#stype').hide();
//         $("#first_name").prop('required',false);
//         $("#last_name").prop('required',false);
//         $("#email").prop('required',false);
//         $("#telephone").prop('required',false);
//         $("#address").prop('required',false);
//         $("#city").prop('required',false);
//         $("#state").prop('required',false);
//         $("#zipcode").prop('required',false);

//          $('#stype1').show();
//         $("#puc").prop('required',true);

//     }
// });
</script>
<!--  <script>
jQuery('#shiptype').on('change',function(){
    if($(this).val()=='1'){
        $('#stype1').show();
        $("#puc").prop('required',true);
    } else {
        $('#stype1').hide();
        $("#puc").prop('required',false);
   
    }
});
</script> -->


<!--<script>
$(document).ready(function() {
   $('#country-dropdown').on('change', function() {
      var country_id = this.value;
      $.ajax({
         url: "state-by-country.php",
         type: "POST",
         data: {
            country_id: country_id
         },
         cache: false,
         success: function(result){
            $("#state-dropdown").html(result);
         }
      });
   });    

});
</script>

 <script>
$(document).ready(function() {
   $('#state-dropdown').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "city-by-state.php",
         type: "POST",
         data: {
            state_id: state_id
         },
         cache: false,
         success: function(result){
            $("#city-dropdown").html(result);
         }
      });
   });    

});
</script>-->




<!--<script>
$(document).ready(function() {
   $('#city-dropdown').on('change', function() {
      var st_id = this.value;
      $.ajax({
         url: "stockist-by-country.php",
         type: "POST",
         data: {
            st_id: st_id
         },
         cache: false,
         success: function(result){
            $("#extra1").html(result);
         }
      });
   });    

});
</script>-->

<script>
$(document).ready(function() {
   $('#main_state').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "city-by-state.php",
         type: "POST",
         data: {
            state_id: state_id
         },
         cache: false,
         success: function(result){
            $("#main_city").html(result);
         }
      });
   });    

});
</script>

<script type="text/javascript">
 $(document).ready(function(){
       $('#main_city').on('change',function(){
           
           var s_id=$('option:selected',this).attr('value');
          $.ajax({
               url : 'poc_resp.php',
               type : 'POST',
               data :{'s_id':s_id},
               success:function(data){
                // console.log(data);
                    $('#extra1').html(data);
               }
          });


       })
 });
  
  
   $(document).ready(function(){
       $('#main_city').on('change',function(){
           
           var s_id=$('option:selected',this).attr('value');
          $.ajax({
               url : 'poc_resp2.php',
               type : 'POST',
               data :{'s_id':s_id},
               success:function(data){
                // console.log(data);
                    $('#extra2').html(data);
               }
          });


       })
 });
  
</script>

                                                    <script language="javascript" type="text/javascript">
                        
                                                        function FillBilling(f)
                                                        {
                                                          if(f.billingtoo.checked == true)
                                                          {
                                                            f.first_nameb.value = f.first_name.value;
                                                            f.last_nameb.value = f.last_name.value;
                                                            f.emailb.value = f.email.value;
                                                            f.telephoneb.value = f.telephone.value;
                                                            f.addressb.value = f.address.value;
                                                            f.stateb.value = f.states.value;
                                                            f.cityb.value = f.citys.value;
                                                            f.zipcodeb.value = f.zipcode.value;
                                                            f.countryb.value = f.country.value;
                                                          }
                                                          else
                                                          {
                                                            f.first_nameb.value = '';
                                                            f.last_nameb.value = '';
                                                            f.emailb.value = '';
                                                            f.telephoneb.value = '';
                                                            f.addressb.value = '';
                                                            f.stateb.value = '';
                                                            f.cityb.value = '';
                                                            f.zipcodeb.value = '';
                                                             f.countryb.value = '';
                                                          }
                                                        }
                                
                                                    </script>   


<script type="text/javascript">
         $(document).ready(function(){
               $('#states').on('change',function(){
                   
                   var s_id=$('option:selected',this).attr('main_st');
                  $.ajax({
                       url : 'city-resp.php',
                       type : 'POST',
                       data :{'s_id':s_id},
                       success:function(data){
                        // console.log(data);
                            $('#citys').html(data);
                       }
                  });


               })
         });
         
          $(document).ready(function(){
               $('#stateb').on('change',function(){
                   
                   var s_id=$('option:selected',this).attr('main_sts');
                  $.ajax({
                       url : 'city-resp2.php',
                       type : 'POST',
                       data :{'s_id':s_id},
                       success:function(data){
                        // console.log(data);
                            $('#cityb').html(data);
                       }
                  });


               })
               
               
         });
          
       </script>


 <!--<script src="https://checkout.stripe.com/checkout.js"></script>-->
 
 <script src="https://js.stripe.com/v3/"></script>

 
 <script>
 
 const stripe = Stripe('<?php echo STRIPE_PUBLISHABLE_KEY; ?>');

 
 
 
  $(document).ready(function() {
    $('#place_with_card').on('click', function() {
        
        
        
        
        if(amttt){
            if(statuuss == 0){
                 amttt = amttt * 100;
                statuuss = 1;
            }
           
        }else{
            amttt = <?= $_SESSION['final_amount'] * 100 ?>;
            statuuss = 1;
            
        }
        
        ship_typee = <?= $_SESSION['shiptypes'] ?>;
        
        if(ship_typee == 2){
            var isAnyChecked = document.querySelector('input[name="delivery_charge"]:checked');
        }else{
            var isAnyChecked = 1;
        }
        
        var checkbox = document.getElementById("i_agree");
        
        var selectElement = document.getElementById("country");
        var inputElement = document.getElementById("zipcode");
        var firstnameb = document.getElementById("first_nameb");
        
            if (isAnyChecked) {
                if (checkbox.checked) {
                    if (selectElement.value !== "") {
                        if (inputElement.value.trim() !== "") {
                            if (firstnameb.value.trim() !== "") {
                                
                                
                                createCheckoutSession().then(function (data) {
                                        if(data.sessionId){
                                            stripe.redirectToCheckout({
                                                sessionId: data.sessionId,
                                            });
                                        }
                                    });
                                
                                
                            //   var handler = StripeCheckout.configure({
                            //       key : '***STRIPE_LIVE_PUBLISHABLE_REMOVED***',
                            //     //key: '***STRIPE_TEST_PUBLISHABLE_REMOVED***',
                            //     locale: 'auto',
                            //     currency: 'usd',
                            //     token: function(token) {
                            //       // You can handle the token here
                            //       //console.log(token);
                            //       $('#stripeToken').val(token.id);
                            //       $('#myForm').submit();
                            //       var preloader = document.querySelector(".preloader");
                            //       preloader.style.display = "flex";
                            //     }
                            //   });
                        
                            //   handler.open({
                            //     name: 'Upward',
                            //     description: 'Payment With Card',
                            //     amount: amttt 
                            //   });
                
               
                } else {
                alert("Please Fill All Billing Details.");
            }
                        } else {
                alert("Please fill zip code.");
            }
                    } else {
                alert("Please select country.");
            }
                } else {
                alert("Please agree to the terms and conditions.");
            }
            } else {
                
                alert("Please select shipping type.");
            }
        
    });
  });
  
  
  
  // Create a Checkout Session with the selected product
const createCheckoutSession = function (stripe) {
    
    // var formData = $('#myForm').serializeArray();
    
        var formData = new FormData(document.getElementById('myForm'));
        
        // Create an object to represent your form data
        var formDataObject = {};
        formData.forEach(function(value, key) {
          formDataObject[key] = value;
        });
        
        // Adding additional fields to the form data object
        formDataObject.createCheckoutSession = 1;
        formDataObject.amountt = amttt;
        
        // Send the form data in the fetch request
        return fetch("payment_init.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify(formDataObject),
        }).then(function (result) {
            return result.json();
        });
};

  
</script>
 
