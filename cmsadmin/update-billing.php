<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// 
$invoice_no=$_GET['inv'];
$uid=$_GET['user_id'];

if(isset($_POST['submit']))
{
   $name=$_POST['name'];
   $lastname=$_POST['lastname'];
   
   $email=$_POST['email'];
   $mobile=$_POST['mobile'];

   $_SESSION['name']=$name." ".$lastname;
    $_SESSION['email']=$email;
     $_SESSION['mobile']=$mobile;
  
   $line1=$_POST['line1'];
   $line2=$_POST['line2'];
   
   $Landmark=trim($_POST['Landmark']);
   
   $country=$_POST['country11'];
   $state=$_POST['state'];
   $stateb=$_POST['stateb'];
   $city=$_POST['city'];
   $pin=$_POST['pin'];
   
   $name_billing=$_POST['name_billing'];
   $last_nameb=$_POST['last_nameb'];
   
   $emailb=$_POST['emailb'];
   $mobileb=$_POST['mobileb'];
   
   $lin1b=$_POST['lin1b'];
   $lin2b=$_POST['lin2b'];
   
   $landmarkb=trim($_POST['landmarkb']);
   
   $countryb=$_POST['countryb'];
   $cityb=$_POST['cityb'];
   $pincodeb=$_POST['pincodeb'];
   
   if($name!='' && $email!='' && $lastname!='' && $mobile!='' && $line1!='' && $country!='' && $city!='' && $pin!='' && $name_billing!='' && $last_nameb!='' && $emailb!='' && $mobileb!='' && $lin1b!='' && $countryb!='' && $cityb!='' && $pincodeb!='')
   {
       $incount=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM product_shipping_billing_address WHERE invoiceno='".$invoice_no."' AND userid='".$uid."' ORDER BY id DESC LIMIT 1"));
       
       if($incount>=1)
       {
         mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE product_shipping_billing_address  SET FirstName='".$name."',LastName='".$lastname."', EmailID='".$email."',MobileNumber='".$mobile."',Line1='".$line1."',Line2='".$line2."',Landmark='".$Landmark."',Country='".$country."',state='".$state."',City='".$city."',Pincode='".$pin."',FirstNameB='".$name_billing."',LastNameB='".$last_nameb."',EmailIDB='".$emailb."',MobileNumberB='".$mobileb."',Line1B='".$lin1b."',Line2B='".$lin2b."',LandMarkB='".$landmarkb."',CountryB='".$countryb."',stateB='".$stateb."',CityB='".$cityb."',PinCodeB='".$pincodeb."' WHERE invoiceno='".$invoice_no."'");  
       }
       else
       {
         mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO product_shipping_billing_address  SET FirstName='".$name."',LastName='".$lastname."', EmailID='".$email."',MobileNumber='".$mobile."',Line1='".$line1."',Line2='".$line2."',Landmark='".$Landmark."',Country='".$country."',state='".$state."',City='".$city."',Pincode='".$pin."',FirstNameB='".$name_billing."',LastNameB='".$last_nameb."',EmailIDB='".$emailb."',MobileNumberB='".$mobileb."',Line1B='".$lin1b."',Line2B='".$lin2b."',LandMarkB='".$landmarkb."',CountryB='".$countryb."',stateB='".$stateb."',CityB='".$cityb."',PinCodeB='".$pincodeb."', invoiceno='".$invoice_no."', userid='".$uid."'");    
       }
        
    

    header('location:update-billing.php?inv='.$invoice_no.'&msg=Update Successfully');

  }else
  {
    header('location:update-billing.php?msg=Fill The Details');
  }
  if($_POST['consignment']!=''){
               mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE amount_detail  SET dtdcno='".$_POST['consignment']."' WHERE invoice_no='".$invoice_no."'");  
    header('location:member-package-reports.php?inv='.$invoice_no.'&msg=Update Successfully');

      
  }
  
  
  
  
  
}




?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
     <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>

</head>

<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
     <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">

            <!-- header section start-->
    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php");?>
           
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">
                    <div class="row">
                        

                        <div class="col-sm-12">
                            <div class="card-box table-responsive">

                                 <section id="page-title" class="row">

          <div class="col-md-8">
            <h1>Address</h1>
          <!--  <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>-->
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
                                      
                                      $shipdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='$invoice_no' "));
                                      $cobsshipdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='$invoice_no' "));
                                    
                                    
                                    
                                    ?>
<div class="">

            <form  method="post">
                      
                                <div class="col-md-6 col-sm-6 col-xs-12">
                                        <h3 class="text-center">Billing Address</h3>
                         
                                        <hr>

                                              <div class="col-xs-12 col-sm-6 col-md-6">
                                                 <div class="form-group">
                                                     <input type="text" required="required" name="name" id="first_name" class="form-control input-sm" placeholder="First Name" value="<?php echo $shipdata['FirstName'];?>">
                                                </div>
                                 </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required"  name="lastname" value="<?php echo $shipdata['LastName'];?>" id="last_name" class="form-control input-sm" placeholder="Last Name">
                                    </div>
                                </div>

                                          <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="email" required="required" id="first_name" value="<?php echo $shipdata['EmailID'];?>" class="form-control input-sm" placeholder="Email id">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="mobilenumber" required="required" name="mobile" value="<?php echo $shipdata['MobileNumber'];?>" id="last_name" class="form-control input-sm" placeholder="Mobile no">
                                    </div>
                                </div>
                                  <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                  <input type="text" name="line1" required="required" id="first_name" value="<?php echo $shipdata['Line1']." ".$shipdata['Line2'];?>" class="form-control input-sm" placeholder="Enter Complete Address">
                                  </div>
                                  </div>


                                 
                                          <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                        <lable>Nearest LandMark</lable>
                                            <textarea required="required" class="form-control" name="Landmark" placeholder="landmark"><?php echo $shipdata['Landmark'];?>                                 
                                            </textarea>
                                    </div>
                                </div>

                                          <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                            <input type="text" name="country11" required="required" value="<?php echo $shipdata['Country'];?>"  id="country" class="form-control input-sm" placeholder="country">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                            <!-- <input type="text" name="state" required="required" id="state" value="<?php echo $shipdata['state'];?>"  class="form-control input-sm" placeholder="state"> -->
                                  <select name="state" id="state" class="form-control input-sm" required>
                                    
                                    <?php  
                                    $data22=mysqli_query($GLOBALS["___mysqli_ston"], "select * from states");

                                   while($data11=mysqli_fetch_array($data22)){?>

                                    <option value="<?php echo $data11['name'];?>" <?php if($shipdata['state']==$data11['name']){echo "selected='selected'";}?>><?php echo $data11['name'];?></option>
                                    <?php } ?>
                                  </select>
                                </div>
                                </div>
                                   <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                            <input type="text" name="city" required="required" id="country" value="<?php echo $shipdata['City'];?>"  class="form-control input-sm" placeholder="city">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                                        <input type="text" required="required" name="pin" id="pin" value="<?php echo $shipdata['Pincode'];?>"  class="form-control input-sm" placeholder="pincode">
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
                                                     <input type="text" required="required" name="name_billing" id="first_name" class="form-control input-sm" placeholder="First Name" value="<?php echo $shipdata['FirstNameB'];?>">
                                                </div>
                                 </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text" required="required" name="last_nameb" id="last_name" class="form-control input-sm" placeholder="Last Name" value="<?php echo $shipdata['LastNameB'];?>">
                                    </div>
                                </div>

                                          <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                            <input type="text" name="emailb" required="required" id="first_name" class="form-control input-sm" placeholder="Email id" value="<?php echo $shipdata['EmailIDB'];?>">
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <input type="text"  required="required" name="mobileb" id="last_name" class="form-control input-sm" placeholder="Mobile no" value="<?php echo $shipdata['MobileNumberB'];?>">
                                    </div>
                                </div>
                                  <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                        <input type="text" required="required" name="lin1b" id="" class="form-control input-sm" placeholder="Enter Complete Address" value="<?php echo $shipdata['Line1B'];?>">
                                    </div>
                                </div>
                               

                                          <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                             <lable>LandMark</lable>
                                            <textarea required="required" class="form-control" placeholder="Landmark" name="landmarkb"> <?php echo $shipdata['LandMarkB'];?>                                               
                                            </textarea>
                                    </div>
                                </div>
                               
                              

                                          <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                            <input type="text" required="required" name="countryb" id="countryb" class="form-control input-sm" placeholder="country" value="<?php echo $shipdata['CountryB'];?>">
                                    </div>
                                </div>

                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                           <!--  <input type="text" required="required" name="stateb" id="stateb" class="form-control input-sm" placeholder="state"> -->

                                 <select name="stateb" id="stateb" class="form-control input-sm" required>
                                    <option value="" >Select State</option> 
                                    <?php  
                                    $data44=mysqli_query($GLOBALS["___mysqli_ston"], "select * from states");

                                   while($data66=mysqli_fetch_array($data44)){?>

                                    <option value="<?php echo $data66['name'];?>" <?php if($shipdata['stateB']==$data66['name']){echo "selected='selected'";}?>><?php echo $data66['name'];?></option>
                                    <?php } ?>
                                  </select>
                                </div>
                                </div>


                                   <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                                      <input type="text" required="required" name="cityb" id="cityb" class="form-control input-sm" placeholder="city" value="<?php echo $shipdata['CityB'];?>">
                                    </div>
                                </div>

                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <div class="form-group">
                                        <input required="required" type="text" name="pincodeb" id="pincodeb" class="form-control input-sm" placeholder="pincode" value="<?php echo $shipdata['PinCodeB'];?>">
                                    </div>
                                   
                                </div>

                                <!--<div id="continue"  class="col-md-12">-->
                                <!--      <input type="submit" name="submit" value="continue" class="btn btn-primary pull-right"/>-->
                                <!--  </div>-->
                              </div> 
                                 <!--<div class="col-md-6 shipping col-sm-6 col-xs-12">-->
                                 <!--       <h3 class="text-center">consignment Detail </h3>-->

                                 <!--       <hr>-->


                                  

                                <!--<div class="col-xs-12 col-sm-12 col-md-12">-->
                                <!--    <div class="form-group">-->
                                <!--        <input required="required" type="text" name="consignment" id="" class="form-control input-sm" placeholder="consignment" value="<?php echo $shipdata['PinCodeB'];?>">-->
                                <!--    </div>-->
                                   
                                <!--</div>-->

                                <div id="continue"  class="col-md-12">
                                      <input type="submit" name="submit" value="continue" class="btn btn-primary pull-right"/>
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
       

            <!--footer section start-->
           <?php include("footer.php");?>
            <!--footer section end-->


        </div>
        <!-- body content end-->
        
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>

<!--common scripts for all pages-->

<script src="js/scripts.js"></script>


<script type="text/javascript">

    $(document).ready(function() {

        //countTo

        $('.timer').countTo();

        //owl carousel

        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>
<script language="javascript" type="text/javascript">


function FillBilling(f) {
  if(f.billingtoo.checked == true) {
    f.name_billing.value = f.name.value;
    f.last_nameb.value = f.lastname.value;
    f.emailb.value = f.email.value;
    f.mobileb.value = f.mobile.value;
    f.lin1b.value = f.line1.value;


    f.landmarkb.value = f.Landmark.value;
    f.countryb.value = f.country11.value;
    

    f.cityb.value = f.city.value;
    f.stateb.value = f.state.value;
    f.pincodeb.value = f.pin.value;

  }
}

</script>



    </body>
</html>