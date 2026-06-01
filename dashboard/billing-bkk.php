<?php include("includes/header.php");
 //print_r($_SESSION["cart_products"]);die;
 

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
    
    $package_amt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT amount,name,pb FROM status_maintenance where id = '".$_POST['package_id']."'"));
	$amount = 	$package_amt['amount'];
	$pac_name = 	$package_amt['name'];
	$pac_pv = 	$package_amt['pb'];
	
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

    </style>


    <body>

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
                            <form action="lifejacket_buy_code.php" method="post">

                      
                                <div class="col-md-6 col-sm-6 col-xs-12">
                                        <h3 class="text-center">Billing Address</h3>
                         
                                        <hr>

                                              <div class="col-xs-12 col-sm-6 col-md-6">
                                                 <div class="form-group">
                                                     <input type="text" required="required" name="first_name" id="first_name" class="form-control input-sm" placeholder="Full Name" value="<?php echo $f['first_name']; ?>">
                                                </div>
                                 </div>
                              

                                          <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="email" required="required" id="email" value="<?php echo $f['email'];?>" class="form-control input-sm" placeholder="Email id">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required" name="telephone" value="<?php echo $f['telephone'];?>" id="telephone" class="form-control input-sm" placeholder="Mobile no">
                                    </div>
                                </div>
                                  <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                  <input type="text" name="address" required="required" id="address" value="<?php echo $f['address']; ?>" class="form-control input-sm" placeholder="Enter Complete Address">
                                  </div>
                                  </div>
   
                               
                                   <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="citys" required="required" id="citys" value="<?php echo $f['city'];?>"  class="form-control input-sm" placeholder="Town / City">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required" name="zipcode" id="zipcode" value="<?php echo $f['zipcode'];?>"  class="form-control input-sm" placeholder="Postcode / ZIP">
                                    </div>
                                </div>
                                              
                                   


                                  </div>
                                  
                                  
                                  <div class="col-md-6 shipping col-sm-6 col-xs-12">
                                        <h3 class="text-center">Shipping Address</h3>

                                        <hr>

                                    <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                    
                                  <input type="checkbox"  name="billingtoo" onclick="FillBilling(this.form)">
                                  <label for="inputEmail1" class="control-label">Click here if same as billing address </label>

                                  </div>
                                  </div>

                                              <div class="col-xs-12 col-sm-6 col-md-6">
                                                 <div class="form-group">
                                                     <input type="text" required="required" name="first_nameb" id="first_nameb" class="form-control input-sm" placeholder="Full Name">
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
                                        <input required="required" type="text" name="zipcodeb" id="zipcodeb" class="form-control input-sm" placeholder="Postcode / ZIPCODE">
                                    </div>
                                   
                                </div>

    <div id="continue"  class="col-md-12">
                                    
                  <input type="hidden" name="package_id" value="<?php echo $_POST['package_id'];?>">
                  <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                  <input type="hidden" name="pay_pb" value="<?php echo $pac_pv; ?>">
                  
                  <input type="hidden" name="password" value="<?php echo $_POST['password']; ?>">
                  <input type="hidden" name="pay_mode" value="<?php echo $_POST['pay_mode']; ?>">
                                              
                                              
<div class="payment-method">
                                                  
     <div class="payment-method">
       <strong>PACKAGE DETAILS</strong><br>
       <br>
          <span>Package Name : <?php echo $pac_name; ?></span>
          <br>
          <span>Amount : <?=CURRENCY?> <?php echo $amount;?></span><br>
          <span>Package PV : <?php echo $pac_pv; ?></span>
         <br> <br>
<!--<strong>Select Location :</strong>-->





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
    
 <?php 
        
          $shoppamount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from register_e_wallet where user_id='".$f['user_id']."'"));
        ?>
        
        <div class="cart-detail my-5">
          <h3 class="mb-3">Payment Method</h3>
         
           <div class="form-group">
            <div class="">
              <input type="radio" onclick="show2();" id="paymentmethod" name="paymentmethod" value="Ewallet" class="" required>
              <label class="" for="customRadio1">Activation Wallet [ Amount : <?=CURRENCY?> <?php echo $shoppamount['amount'];?>]</label>
            </div>
            
          
          </div>
          
          <div class="">
            <input type="radio" id="paymentmethod" onclick="show1('online');" name="paymentmethod" value="online" class="" required>
             <label class="" for="customRadio1">Credit Card Payment</label>
            </div>
          
          <div class="form-group" id="div1" style="display: none;">
            <div class="">
                <label class="" for="customRadio1">Enter Password</label>
                <input class="form-control" id="password" name="password" placeholder="Enter Password"  type="password" required >
            </div>
          </div>
         </div>
         
          
        </div>
                                              
                                              
                                              
                                              <input type="submit" name="submit" id="place_order" value="Submit" class="btn btn-primary pull-right" style="display: none;"/>
                                              <input type="button" name="submit" id="place_with_card" value="Online" class="btn btn-primary pull-right" style="display: none;"/>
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
                
              if(f.billingtoo.checked == true) {
                f.first_nameb.value = f.first_name.value;
                f.emailb.value = f.email.value;
                f.telephoneb.value = f.telephone.value;
                f.addressb.value = f.address.value;
                f.cityb.value = f.citys.value;
                f.zipcodeb.value = f.zipcode.value;
            
              }
            }
            
        </script>
        
         <script>
              function show2(){
             document.getElementById('div1').style.display = 'block';
                document.getElementById('place_order').style.display = 'block';
                // $("#form_id").attr("action","shopping-payment.php");
              }
            
            function show1(){

             $('#transactionpass').removeAttr('required');
              document.getElementById('div1').style.display = 'none';
                document.getElementById('place_order').style.display = 'none';
                 document.getElementById('place_with_card').style.display = 'block';
             // $("#form_id").attr("action","PaytmKit/pgRedirect_repurchase.php");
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

<script src="https://checkout.stripe.com/checkout.js"></script>

 
 <script>
 
 var amttt = '<?= $amount ?>';
 var package_id = '<?= $_POST['package_id'] ?>';
  var pay_pb = '<?= $pac_pv ?>';
 
  $(document).ready(function() {
    $('#place_with_card').on('click', function() {
      
      var handler = StripeCheckout.configure({
        key: '***STRIPE_TEST_PUBLISHABLE_REMOVED***',
        locale: 'auto',
        currency: 'usd',
        token: function(token) {
          $.ajax({
             url: 'lifejacket_buy_online.php',
             method: 'POST',
             dataType : 'json',
             data: { stripeToken: token.id,package_id:package_id,pay_pb:pay_pb,amount:amttt },
             success: function(response) {
             window.location.href='package-purchase-report.php';
          },
          error: function(response) {
            
          }
          });
        }
      });

      handler.open({
        name: 'Upward',
        description: 'Payment With Card',
        amount: amttt 
      });
    });
  });
</script>


    </body>
</html>