<?php include("includes/header.php");
$invoice_no=$_GET['inv'];

if(isset($_POST['submit']))
{


// print_r($_POST);die;
   $session_id=session_id();
   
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
       $incount=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM product_shipping_billing_address WHERE invoiceno='".$invoice_no."' AND user_id='".$f['user_id']."' ORDER BY id Desc LIMIT 1"));
       
       if($incount>=1)
       {
         mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE product_shipping_billing_address  SET FirstName='".$name."',LastName='".$lastname."', EmailID='".$email."',MobileNumber='".$mobile."',Line1='".$line1."',Line2='".$line2."',Landmark='".$Landmark."',Country='".$country."',state='".$state."',City='".$city."',Pincode='".$pin."',FirstNameB='".$name_billing."',LastNameB='".$last_nameb."',EmailIDB='".$emailb."',MobileNumberB='".$mobileb."',Line1B='".$lin1b."',Line2B='".$lin2b."',LandMarkB='".$landmarkb."',CountryB='".$countryb."',stateB='".$stateb."',CityB='".$cityb."',PinCodeB='".$pincodeb."' WHERE invoiceno='".$invoice_no."'");  
       }
       else
       {
         mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO product_shipping_billing_address  SET FirstName='".$name."',LastName='".$lastname."', EmailID='".$email."',MobileNumber='".$mobile."',Line1='".$line1."',Line2='".$line2."',Landmark='".$Landmark."',Country='".$country."',state='".$state."',City='".$city."',Pincode='".$pin."',FirstNameB='".$name_billing."',LastNameB='".$last_nameb."',EmailIDB='".$emailb."',MobileNumberB='".$mobileb."',Line1B='".$lin1b."',Line2B='".$lin2b."',LandMarkB='".$landmarkb."',CountryB='".$countryb."',stateB='".$stateb."',CityB='".$cityb."',PinCodeB='".$pincodeb."', invoiceno='".$invoice_no."', userid='".$f['user_id']."'");    
       }

    header('location:update-billing.php?inv='.$invoice_no.'&msg=Update Successfully');

  }else
  {
    header('location:update-billing.php?msg=Fill The Details');
  }
}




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
                                      
                                      $shipdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id Desc LIMIT 1"));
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
                                    <option value="<?php 
                                     if($shipdata['state']="")
                                    { 
                                      echo "";
                                    }
                                    else{
                                      echo $shipdata['state'];
                                    }?>">
                                    <?php 
                                    if($shipdata['state']=""){echo "Select State";}else{ echo $shipdata['state'];}?>
                                      
                                    </option> 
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
                                            <textarea required="required" class="form-control" placeholder="Landmark" name="landmarkb" ><?php echo $shipdata['LandMarkB'];?>                                               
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
                  </div><!-- container -->
                </div> 

              <?php  include("includes/footer.php"); ?>
            </div>
            <!-- content -->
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

        <script src="js/jquery.dataTables.min.js"></script>
        <script src="js/dataTables.bootstrap.js"></script>

        <script src="js/dataTables.buttons.min.js"></script>
        <script src="js/buttons.bootstrap.min.js"></script>
        <script src="js/jszip.min.js"></script>
        <script src="js/pdfmake.min.js"></script>
        <script src="js/vfs_fonts.js"></script>
        <script src="js/buttons.php5.min.js"></script>
        <script src="js/buttons.print.min.js"></script>
        <script src="js/dataTables.fixedHeader.min.js"></script>
        <script src="js/dataTables.keyTable.min.js"></script>
        <script src="js/dataTables.responsive.min.js"></script>
        <script src="js/responsive.bootstrap.min.js"></script>
        <script src="js/dataTables.scroller.min.js"></script>
        <script src="js/dataTables.colVis.js"></script>
        <script src="js/dataTables.fixedColumns.min.js"></script>

        <!-- init -->
        <script src="js/jquery.datatables.init.js"></script>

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
            TableManageButtons.init();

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