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
            
            @media (max-width:500px){
                .cart-product-count{
                    top: 40px;
                }
                
                .proceedButton{
                        right: 70px;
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


                                <h3 style="text-align:center;"> Available Amount in Activation Wallet : <?=CURRENCY?> <?php echo $user_ewalletamt; ?> </h3><br/><br/>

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
                                ?>

                                  <!--   <form name="infos<?php echo $i;?>" method="post" action="lifejacket_buy_code.php">-->
                                    <form name="infos<?php echo $i;?>" method="post" action="billing.php" id='form_id<?php echo $mst1['id'];?>'>

	                  <!--  <form name="input<?php echo $i;?>" method="post"  action="lifejacket_buy_code.php" id='form_id<?php echo $mst1['id'];?>'>-->
                                    <!--Pricing Column-->
                                    <article class="pricing-column col-md-4">
                                        <div class="inner-box card-box">
                                            <div class="ribbon-pricing"><span>PACKAGE</span></div>
                                            <div class="plan-header text-center">
                                             
                                                <h3 class="plan-title"><?php echo $mst1['name']; ?></h3>
                                                <h2 class="plan-price"><?=CURRENCY?> <?php echo $mst1['amount']; ?></h2>
                                                 <h3 class="plan-title"><?php echo $mst1['pb']; ?> PV</h3>
                                           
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
                                                <button type="button" class="btn btn-success w-lg btn-md w-md btn-bordred btn-rounded waves-effect waves-light" onclick="open_modal(<?php echo $mst1['id'];?>);">Buy Now</button>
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
        $product_count=   $packData['description'];
    ?>
<!--=================PRODUCT MODAL STARTS HERE==================-->
    <div id="myModal-<?php echo $pack_id; ?>" class="modal fade" role="dialog">
      <div class="modal-dialog modal-lg">

        <!-- Modal content-->
        <div class="modal-content">
            <form id="cart-form" method="post" action="prd-add-to-card.php">
            <div class="modal-header">
                <h4 class="modal-title" style="color:green;"><?= $packData['name'] ?> - You have to select products<button class="proceedButton" >Submit</button><span id="cart-product-info-<?php echo $pack_id; ?>" class="pull-right"><img src="images/shopping-cart.webp" width="30px" style="margin-left:20px"> </span> </h4>
                
                <input type="hidden" name="ref" class="ref">
                <input type="hidden" name="pos" class="pos">
                <p class="cart-product-count" ><span class="cart-num" >0</span></p>
                
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class ="container">
                    <div class="row  " >
            	    <div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
			 <!--</form>-->
			
			</div>
        
    </div>
          </div>
         
            <button type="submit" class="btn btn-default proceed" style="display:none;">Proceed</button>  
          </div>
          </form>
        </div>

      </div>
    </div>
    <?php } ?>
    
    
    <div class ="container">
        <div class="row  " >
            	<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
					<div class="col-md-3 col-sm-6 h-100 w-100">
					<div class="team-member relative-position text-center">
						<img src="" class="img-responsive product-pic" alt="" width="70px">
						<div class="member-details headline text-center">
							<h3 class="member-name">Restore Complete Joint Care</h3>
							<p>PV: 26</p>
							<div class="checkout">
							    <button type="button" class="decrease-btn" style="background:red;color:white;background-color: red;">-</button>  
							    <input type="hidden"  class="quantity" value="0" style="width:50px"> 
							    <input type="number"  class="bv"  value="0" style="width:50px"> 
							     <input type="hidden"   class="quantity1" style="width:50px"> 
							    <button type="button" class="increase-btn" style="background:green;color:white;background-color: green;">+</button>	 
							</div></br>
						
						</div>
					</div>
				</div>
			 <!--</form>-->
			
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
    		        totalprd = 0;
    		        totalprd1 = 0;
    		        currentValue1 = 0;
    		        currentValue = 0;
                    $(".cart-product-count").text(0);
                    var quantityInputs = $(".increase-btn").siblings(".quantity");
                    quantityInputs.val(0);
    		        
    		        $(".ref").val($(".sponsorid").val())
    		        $(".pos").val($(".binary_pos").val())
    		        
    		        $modal.modal('show');
    		        
    		    //}
    		}
    	}
    	
    	
    	$(".increase-btn").on("click", function() {
            var quantityInput = $(this).siblings(".quantity");
            
            var bvInput = $(this).siblings(".bv");
            
            var bvvv = parseInt($('.bv').attr('abc'));

        // Get the current value of the input box
        currentValue = parseInt(quantityInput.val());
        currentbvValue = parseInt(bvInput.val());
        
         var quantityInput1 = $(this).siblings(".quantity1");

        // Get the current value of the input box
       totalprd = parseInt(quantityInput1.val());

        // Increment the value by 1
        var newValue = currentValue + 1;
        var newbvValue = currentbvValue + bvvv;

        // Update the input box with the new value
        quantityInput.val(newValue);
        bvInput.val(newbvValue);

        // Reset totalCount before recalculating
        totalCount1 = 0;
        currentValue = 0;

        // Loop through each quantity input
        $(".quantity").each(function() {
            // Get the current value of the input box
            currentValue = parseInt($(this).val());

            // Increment the total count by the current value
            totalCount1 += currentValue;
        });
        
       $(".cart-product-count").text(newbvValue);
        
        if(totalCount1 == totalprd){
           $(".proceed").css("display", "block")
        }else{
            $(".proceed").css("display", "none")
        }
    });
    
    
    $(".decrease-btn").on("click", function() {
        // Find the associated quantity input box
        var quantityInput1 = $(this).siblings(".quantity");

        // Get the current value of the input box
        currentValue1 = parseInt(quantityInput1.val());
        
         var quantityInput2 = $(this).siblings(".quantity1");

        // Get the current value of the input box
        totalprd1 = parseInt(quantityInput2.val());

        // Increment the value by 1
        var newValue1 = currentValue1 - 1;
        
      
        // Update the input box with the new value
        quantityInput1.val(newValue1);
        totalCount2 = 0;
        currentValue1 = 0;

        $(".quantity").each(function() {
            currentValue1 = parseInt($(this).val());

            totalCount2 += currentValue1;
        });
        $(".cart-product-count").text(totalCount2);
        if(totalCount2 == totalprd1){
          $(".proceed").css("display", "block")
        }else{
            $(".proceed").css("display", "none")
        }
    });
    	
    	
</script>

    </body>
</html>