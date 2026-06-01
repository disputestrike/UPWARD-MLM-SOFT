<?php include("includes/header.php");
 //print_r($_SESSION["cart_products"]);die;
 
//  print_r($_SESSION);
//  exit;

 if($_POST['package_id']==""){
     header("Location:upgrade_package.php?msg=Try Again");
     exit;
 }

    $password=$_POST['password'];

 	/*$t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' and password='$password'"));
    
    if($t_code1>0){
    
        header("Location:upgrade_package.php?msg=Wrong Password");
        exit;
    }*/
		
		
    if($_POST['pay_mode']=='Activation Wallet')
    {
        $ewa='register_e_wallet';
        $walls="Activation Wallet";
    }
    
    // $ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where user_id='$userid'"));
    // $user_ewalletamt=$ewalletdetail['amount'];
   
    // if($user_ewalletamt>=$amount)
    // {
    //   //echo $user_ewalletamt; die;
    // }
    // else
    // {
    //     header("Location:upgrade_package.php?msg=Insufficient Fund");
    // 	exit;
    // }
    
    $package_amt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT amount,name,tax,pb FROM status_maintenance where id = '".$_POST['package_id']."'"));
	$amount = 	$package_amt['amount'];
	$tax = 	$package_amt['tax'];
	$pac_name = 	$package_amt['name'];
	$pac_pv = 	$package_amt['pb'];
	
	$TaxAmount = (($amount * $tax)/100);
	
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
       <link href="css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/buttons.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedHeader.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/responsive.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/scroller.bootstrap.min.css" rel="stylesheet" type="text/css"/>
       <!--  <link href="css/dataTables.colVis.css" rel="stylesheet" type="text/css"/> -->
        <link href="css/dataTables.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedColumns.dataTables.min.css" rel="stylesheet" type="text/css"/>

        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="js/modernizr.min.js"></script>

    </head>
    
    <style>
        table, th, td {
    border: 1px solid #dddddd;
    
    
    
}

.preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: #fff; /* Change the background color if needed */
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    display: none; /* Initially hide the preloader */
}

.loader {
    border: 8px solid #f3f3f3;
    border-top: 8px solid #3498db; /* Change the border color if needed */
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

    </style>
    
     <script>
     var amttt = 0;
     var statuuss = 0;
    var ship_typee = 0;
 </script>


    <body>

        <div id="wrapper">
  <div class="preloader">
        <div class="loader"></div>
        </div>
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
                        

                        <div class="col-sm-12">
                            <div class="card-box table-responsive">

                                 <section id="page-title" class="row">

          <div class="col-md-8">
            <h1>Address</h1>
            <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>
          </div>

             
             
          <div class="col-md-4">

            <ol class="breadcrumb pull-right no-margin-bottom">
              <li><a href="#">Home</a></li>
              <li><a href="#">Your Cart</a></li>
            </ol>

          </div>
        </section> 


 <div class="">
          <div class="row">
            <div class="col-md-12">
                      <section class="">
                           <!-- Cart View Detail-->
                        <div class="table-responsive">
                                    <?php
                                    error_reporting(0);
                                    if($_REQUEST['msg']!='')
                                    {
                                    
                                    ?>
                                    <div class="" style="margin-top:20px; margin-bottom:20px; text-align:center; ">
                                        <h3 style="color:green;"><?=$_REQUEST['msg']?></h3>
                                    </div>
                                    <?php
                                    }
                                      
                                      $shipdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address_package where userid='".$f['user_id']."' order by id desc"));
                                    ?>
                            <div class="">

                                    <!--<form action="shopping-payment.php" method="post">-->
                            <form action="" method="post" id="myFrommm">

                                <div class="col-md-6 col-sm-6 col-xs-12">
                                        <h3 class="text-center">Billing Address</h3>
                         
                                        <hr>
                                            <div class="col-xs-12 col-sm-6 col-md-6">
                                            <div class="form-group">
                                                <input type="text" name="first_name" id="first_name" class="form-control input-sm" placeholder="First Name" value="<?php echo $f['first_name']; ?>" required="required">
                                            </div>
                                            </div>
                                            
                                            <div class="col-xs-12 col-sm-6 col-md-6">
                                            <div class="form-group">
                                                <input type="text" name="last_name" id="last_name" class="form-control input-sm" placeholder="Last Name" value="<?php echo $f['last_name']; ?>" required="required">
                                            </div>
                                            </div>
                              
                                    <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="email" id="email" value="<?php echo $f['email'];?>" class="form-control input-sm" placeholder="Email id" required="required">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" name="telephone" value="<?php echo $f['telephone'];?>" id="telephone" class="form-control input-sm" placeholder="Mobile no" required="required">
                                    </div>
                                </div>
                                
                                  <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                  <input type="text" name="address" id="address" value="<?php echo $f['address']; ?>" class="form-control input-sm" placeholder="Enter Complete Address" required="required">
                                  </div>
                                  </div>
   
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="citys" id="citys" value="<?php echo $f['city'];?>"  class="form-control input-sm" placeholder="Town / City" required="required">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="states" id="states" value="<?php echo $f['state'];?>"  class="form-control input-sm" placeholder="Enter state" required="required">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="countrys" value="<?php echo $f['country'];?>"  class="form-control input-sm" placeholder="Enter Country" required="required">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" name="zipcode" id="zipcode" value="<?php echo $f['zipcode'];?>"  class="form-control input-sm" placeholder="Postcode / ZIP" required="required">
                                    </div>
                                </div>
                                          


                                  </div>
                                  
                                  
                                  <div class="col-md-6 shipping col-sm-6 col-xs-12">
                                        <h3 class="text-center">Shipping Address</h3>

                                        <hr>

                                    <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                    
                                  <input type="checkbox"  name="billingtoo" onclick="FillBilling(this.form)">
                                  <label for="inputEmail1" class="control-label" required>Click here if same as billing address </label>

                                  </div>
                                  </div>

                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required" name="first_nameb" id="first_nameb" class="form-control input-sm" placeholder="First Name">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required" name="last_nameb" id="last_nameb" class="form-control input-sm" placeholder="Last Name">
                                    </div>
                                </div>
                               

                             <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="emailb" required="required" id="emailb" class="form-control input-sm" placeholder="Email id">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text"  required="required" name="telephoneb" id="telephoneb" class="form-control input-sm" placeholder="Mobile no">
                                    </div>
                                </div>
                                  <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                        <input type="text" required="required" name="addressb" id="addressb" class="form-control input-sm" placeholder="Enter Complete Address">
                                    </div>
                                </div>
                               
                                   <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                      <input type="text" required="required" name="cityb" id="cityb" class="form-control input-sm" placeholder="Town / City">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                      <input type="text" required="required" name="stateb" id="stateb" class="form-control input-sm" placeholder="Enter State">
                                    </div>
                                </div>
                                
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                      <input type="text" required="required" name="countryb" id="countryb" class="form-control input-sm" placeholder="Enter country">
                                    </div>
                                </div>

                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input required="required" type="text" name="zipcodeb" id="zipcodeb" class="form-control input-sm" placeholder="Postcode / ZIPCODE">
                                    </div>
                                   
                                </div>

    <div id="continue"  class="col-md-12">
                                    
                  <input type="hidden" name="package_id" value="<?php echo $_POST['package_id'];?>">
                  <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                  <input type="hidden" name="tax" value="<?php echo $TaxAmount; ?>">
                  <input type="hidden" name="pay_pb" value="<?php echo $pac_pv; ?>">
                   <input type="hidden" name="stripeToken" id="stripeToken">
                  <input type="hidden" name="password" value="<?php echo $_POST['password']; ?>">
                  <input type="hidden" name="pay_mode" value="<?php echo $_POST['pay_mode']; ?>">
                                              
                                              
<div class="payment-method">
                                                  
     <div class="payment-method">
       <strong>PACKAGE DETAILS</strong><br>
       <br>
          <span>Package Name : <?php echo $pac_name; ?></span>
          <br>
          <span>Amount : <?=CURRENCY?> <?php echo $amount;?></span>
          <br>
          <span>Tax : <?php echo CURRENCY.number_format($TaxAmount,2);?></span>
          <br>
          <span>Package PV : <?php echo $pac_pv; ?></span>
        <br> <br>
<!--<strong>Select Location :</strong>-->


<?php
                                             
                                             if($_SESSION["cart_products"]){ ?>
                                                 <div class="col-sm-12 mar-t-b">
                                                  <table class="table">
                                                  <tr>
                                                    <th style="width:70px; text-align:center">SR. NO.</th>
                                                    <th style="width:150px; text-align:center">Product Name</th>
                                                    <th style="width:70px; text-align:center">Quantity</th>
                                                  </tr>
                                               <?php
                                               
                                               //echo $_SESSION["cart_products"][1]['pack_id'];
                                               
                                                    $nooo = 1;
                                                    foreach($_SESSION["cart_products"] as $key => $val){
                                                    
                                                    ?>
                                                    
                                                    
                                                   
                                                  <tr>
                                                    <td style="text-align:center;"><?= $nooo ?></td>
                                                    <td style="text-align:center;"><?= $val['product_name'] ?></td>
                                                    <td style="text-align:center;"><?= $val['product_qty'] ?></td>
                                                  </tr>
                                                        <!--echo '<b>Product</b> - ' .$val['product_name'] . ' - ' . $val['product_qty'];-->
                                                        <!--echo '<br>';-->
                                                    <?php $nooo++;
                                                        
                                                    } 
                                               
                                               ?>
                                                 </table>
                                                 
                                               
                                                 
                                                 </div>
                                             <?php }
                                             
                                             
                                             
                                             
                                             ?>



                    <div class="row">
                        
                        
                        
                        
                        
						 
                       <!--        <div class="col-sm-4 ">
                                   
                                     <select class="form-control" name="country" id="main_country" required>
                                         <option value="">--Select Country--</option>
                                        <?php
                                           $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(country) FROM `poc_registration` where user_status=0");       
                                          
                                           while($st=mysqli_fetch_array($q1)){
                                               
                                          $countryr= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT name FROM `country_management` where id='".$st['country']."'"));          
                                      ?>
                                      <option value="<?php echo $st['country'];?>"><?php echo $countryr['name'];?></option>
                                    <?php }?>
                                    </select>
                                    
                           </div>-->
                           
       <!--                     <div class="col-sm-4 ">-->
                                
       <!--                         <select class="form-control" name="state" id="main_state" required>-->
       <!--                             <option value="">--select state--</option>-->
                                    
       <!--                         </select>-->
       <!--                    </div> -->
                        
       <!--                    <div class="col-sm-4 mar-t-b">-->
                                
       <!--                         <select class="form-control" name="city" id="main_city" required>-->
       <!--                             <option value="">--select city--</option>-->
                                    
       <!--                         </select>-->
       <!--                    </div>  -->
                           
       <!--                    <div class="col-md-12">-->
							<!--    <label for="exampleInputUrl"></label>-->
							<!--	<strong>Select Franchise :</strong>-->
							<!--</div>-->
							<!--<div class="col-md-12">-->
						
							<!--	<select  name="puc" id='extra1' class="form-control" required>-->
       <!--                           <option value="">--Please select--</option>-->
								
							<!--	</select> -->
							<!--</div>-->
                           
                           
                        </div>
						<br />

        </div>
        
        
        <div class="row">
						 <div class="col-md-12">
							    <label for="exampleInputUrl"></label>
								 <h6>Shipping Type:</h6>
							</div>
							<div class="col-md-12">
							
								<select name="shiptype" id="shiptype" class="form-control" required onchange="toggleDivVisibility()">
                                <!--  <option value="">--Please select--</option>-->
								 	 <!--<option value="1">Office Pickup</option>-->
                                 <option value="2">Shipping</option>
								</select> 
							</div>
                        </div>
                        
                        <div class="row" id="shipping_type">
						 <div class="col-md-12">
                         <tr class="cart-subtotal">
                                    <td>Select Shipping Type:</td><br>
                                    <td></td>
                                 </tr>
                              
                                 <tr>
                                     <td>
                                          <?php 
                                               $qs1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM shipping_type WHERE status='0'");
                                               while($sst=mysqli_fetch_array($qs1)){
                                          ?>
                                        <input type="radio"  name="delivery_charge"  onclick="changeShippingAmount('<?php echo $sst['amount'];?>', this)" 
                                        
                                        
                                    
                                        
                                        value="<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>">
                                       <!-- <input type="radio" id="html" name="delivery_charge" onclick="changeShippingAmount('<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>', this)" value="<?php echo $_SESSION['delivery_charge']=$sst['amount'];?>">-->
                                            <label for="html" style="font-size: 14px;font-weight: 500;"><?php echo $sst['name'];?> (<?php echo CURRENCY.' '.$sst['amount'];?>)</label><br>
                                        <?php }?>
                                      <td>
                                 </tr>
    </div>
    </div>
 <?php 
        
          $shoppamount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from register_e_wallet where user_id='".$f['user_id']."'"));
        ?>
        
        <div class="cart-detail my-5">
          <h3 class="mb-3">Payment Method</h3>
         
            <?php
            
            //if($f['country'] != 'UNITED STATES'){ ?>
                
                <div class="form-group">
            <div class="">
              <input type="radio" onclick="show2();"  name="paymentmethod" value="Ewallet" class="" required>
              <label class="" for="customRadio1">Wallet [ Amount : <?=CURRENCY?> <?php echo round($shoppamount['amount']);?>]</label>
            </div>
                
           <?php //}
            
            ?>
           
            
          
          </div>
          
          <div class="">
            <input type="radio"  onclick="show1('online');" name="paymentmethod" value="online" class="" required>
             <label class="" for="customRadio1">Credit Card Payment</label>
            </div>
          
          <div class="form-group" id="div1" style="display: none;">
            <div class="">
                <label class="" for="customRadio1">Enter Password</label>
                <input class="form-control" id="password" name="password" placeholder="Enter Password"  type="password" >
            </div>
          </div>
         </div>
          
        </div>

            <input type="button" name="place_order" id="place_order" value="Place Order" class="btn btn-primary pull-right" style="display: none;"/>
            <input type="button" name="place_with_card" id="place_with_card" value="Proceed to checkout" class="btn btn-primary pull-right" style="display: none;"/>
            </div>
        </div> 
                              
        </div>
        </form>

     <div class="vc_row-full-width vc_clearfix"></div>
    </section>
    <div class="vc_row-full-width vc_clearfix"></div>
    </div>
                            <!-- .entry-content -->
    </article>
                        <!-- #post-2964 -->
</div>
                     
                        <!-- Cart View Detail ends-->
              </section>
                            </div>  
                        </div>
                   
                    </div><!-- end row -->
                  </div><!-- container -->
                </div> 

            </div>
            <!-- content -->
            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->
              <?php  include("includes/footer.php"); ?>


        </div>
        <!-- END wrapper -->



        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <script src="js/jquery.dataTables.min.js"></script>
        <script src="js/dataTables.bootstrap.js"></script>

        <script src="js/dataTables.buttons.min.js"></script>
        <script src="js/buttons.bootstrap.min.js"></script>
        <script src="js/jszip.min.js"></script>
        <script src="js/pdfmake.min.js"></script>
        <script src="js/vfs_fonts.js"></script>
        <!--<script src="js/buttons.php5.min.js"></script>-->
        <script src="js/buttons.print.min.js"></script>
        <script src="js/dataTables.fixedHeader.min.js"></script>
        <script src="js/dataTables.keyTable.min.js"></script>
        <script src="js/dataTables.responsive.min.js"></script>
        <script src="js/responsive.bootstrap.min.js"></script>
        <script src="js/dataTables.scroller.min.js"></script>
        <script src="js/dataTables.colVis.js"></script>
        <script src="js/dataTables.fixedColumns.min.js"></script>

        <!-- init -->
        <!--<script src="js/jquery.datatables.init.js"></script>-->

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>
        
        

        <script type="text/javascript">
            $(document).ready(function () {
                $('#datatable').dataTable();
                $('#datatable-keytable').DataTable({keys: true});
                $('#datatable-responsive').DataTable();
                $('#datatable-colvid').DataTable({
                    "dom": 'C<"clear">lfrtip',
                    "colVis": {
                        "buttonText": "Change columns"
                    }
                });
                $('#datatable-scroller').DataTable({
                    ajax: "",
                    deferRender: true,
                    scrollY: 380,
                    scrollCollapse: true,
                    scroller: true
                });
                var table = $('#datatable-fixed-header').DataTable({fixedHeader: true});
                var table = $('#datatable-fixed-col').DataTable({
                    scrollY: "300px",
                    scrollX: true,
                    scrollCollapse: true,
                    paging: false,
                    fixedColumns: {
                        leftColumns: 1,
                        rightColumns: 1
                    }
                });
            });
            //TableManageButtons.init();

        </script>
        
        <script language="javascript" type="text/javascript">

            function FillBilling(f) {
                
              if(f.billingtoo.checked == true){
                f.first_nameb.value = f.first_name.value;
                f.last_nameb.value = f.last_name.value;
                f.emailb.value = f.email.value;
                f.telephoneb.value = f.telephone.value;
                f.addressb.value = f.address.value;
                f.cityb.value = f.citys.value;
                f.stateb.value = f.states.value;
                f.countryb.value = f.countrys.value;
                f.zipcodeb.value = f.zipcode.value;
            
              }
            }
            
        </script>
        
         <script>
              function show2(){
             document.getElementById('div1').style.display = 'block';
                document.getElementById('place_order').style.display = 'block';
                $("#myFrommm").attr("action","lifejacket_buy_code.php");
                document.getElementById('place_with_card').style.display = 'none';
              }
            
            function show1(){

             $('#transactionpass').removeAttr('required');
              document.getElementById('div1').style.display = 'none';
                document.getElementById('place_order').style.display = 'none';
                 document.getElementById('place_with_card').style.display = 'block';
              $("#myFrommm").attr("action","lifejacket_buy_online-bk.php");
         }
          </script>
          
<script>
$(document).ready(function() {
   $('#main_country').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "../state-by-country-id.php",
         type: "POST",
         data: {
            state_id: state_id
         },
         cache: false,
         success: function(result){
            $("#main_state").html(result);
         }
      });
   });    

});
</script>

<script>
$(document).ready(function() {
   $('#main_state').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "../city-by-state.php",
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
               url : '../poc_resp.php',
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
          url : '../poc_resp2.php',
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

<script src="https://js.stripe.com/v3/"></script>

<!--<script src="https://checkout.stripe.com/checkout.js"></script>-->
 
 <script>
 
  const stripe = Stripe('<?php echo STRIPE_PUBLISHABLE_KEY; ?>');
 
 amttt = '<?= $amount * 100 ?>';
 var package_id = '<?= $_POST['package_id'] ?>';
  var pay_pb = '<?= $pac_pv ?>';
 
  $(document).ready(function() {
    $('#place_with_card').on('click', function() {
        
        // if(ship_typee == 1){
        //     var isAnyChecked = document.querySelector('input[name="delivery_charge"]:checked');
        // }else{
        //     var isAnyChecked = 1;
        // }
        var inputElement12 = document.getElementById("zipcode");
        var isAnyChecked = document.querySelector('input[name="delivery_charge"]:checked');
        
         if (isAnyChecked) {
             if (inputElement12.value.trim() !== "") {
                 
                  createCheckoutSession().then(function (data) {
                                        if(data.sessionId){
                                            stripe.redirectToCheckout({
                                                sessionId: data.sessionId,
                                            });
                                        }
                                    });
                 
            //  var handler = StripeCheckout.configure({
            //                     key : '***STRIPE_LIVE_PUBLISHABLE_REMOVED***',
            //                     //key: '***STRIPE_TEST_PUBLISHABLE_REMOVED***',
            //                     locale: 'auto',
            //                     currency: 'usd',
            //                     token: function(token) {
            //                       // You can handle the token here
            //                       //console.log(token);
            //                       //console.log(token.id);
            //                       $('#stripeToken').val(token.id);
            //                       $('#myFrommm').submit();
            //                       var preloader = document.querySelector(".preloader");
            //                       preloader.style.display = "flex";
            //                     }
            //                   });
                        
            //                   handler.open({
            //                     name: 'Upward',
            //                     description: 'Payment With Card',
            //                     amount: amttt 
            //                   });
         
         }else{
             alert("Please fill zip code.");
         }
         }else{
             alert("Please select shipping method.");
         }
        
    //   var handler = StripeCheckout.configure({
    //     key: '***STRIPE_TEST_PUBLISHABLE_REMOVED***',
    //     locale: 'auto',
    //     currency: 'usd',
    //     token: function(token) {
    //       $.ajax({
    //          url: 'lifejacket_buy_online.php',
    //          method: 'POST',
    //          dataType : 'json',
    //          data: { stripeToken: token.id,package_id:package_id,pay_pb:pay_pb,amount:amttt },
    //          success: function(response) {
    //          window.location.href='package-purchase-report.php';
    //       },
    //       error: function(response) {
            
    //       }
    //       });
    //     }
    //   });

    //   handler.open({
    //     name: 'Upward',
    //     description: 'Payment With Card',
    //     amount: amttt 
    //   });
    });
  });
</script>

<script>
        function toggleDivVisibility() {
            // Get the select element
            var selectElement = document.getElementById("shiptype");

            // Get the value selected in the dropdown
            var selectedValue = selectElement.value;

            // Get the target div
            var targetDiv = document.getElementById("shipping_type");

            // Toggle the display property based on the selected value
            if (selectedValue === "2") {
                targetDiv.style.display = "block";  // Show the div
                ship_typee = 1;
            } else {
                targetDiv.style.display = "none";   // Hide the div
                ship_typee = 0;
                
                amttt = '<?= $amount * 100 ?>';
            }
        }
        
        
        function changeShippingAmount(typ, event) {
    var postamt = <?= $amount + $TaxAmount ?>;
    
    // Take the absolute value of typ to ensure it's positive
    var absoluteTyp = Math.abs(typ);
    
    var amttt1 = parseFloat(postamt) + parseFloat(absoluteTyp);
    
    result = amttt1.toFixed(2);
    
    amttt = result * 100;
    // You can use amttt as needed in the rest of your code
}
            
            
            
        
        $('#place_order').on('click', function() {
            
            var passwordd = document.getElementById("password");
            var inputElement = document.getElementById("zipcode");
            
            if (passwordd.value.trim() !== "") {
                if (inputElement.value.trim() !== "") {
                $('#myFrommm').submit();
                
            }else{
                alert("Please fill zip code.");
            }
            }else{
                alert ('Password is empty !')
            }
            
            
        });
        
        
        const createCheckoutSession = function (stripe) {
    
   
    
        var formData = new FormData(document.getElementById('myFrommm'));
        
        // Create an object to represent your form data
        var formDataObject = {};
        formData.forEach(function(value, key) {
          formDataObject[key] = value;
        });
        
        // Adding additional fields to the form data object
        formDataObject.createCheckoutSession = 1;
        formDataObject.amountt = amttt;
        
        // Send the form data in the fetch request
        return fetch("payment_init3.php", {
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


    </body>
</html>