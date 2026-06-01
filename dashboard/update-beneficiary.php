<?php include("includes/header.php");

if(isset($_POST['submit']))
{

$first11=$_POST['first_name11'];  
$first12=$_POST['first_name12'];  
$first13=$_POST['first_name13'];  
$nom_relation=$_POST['relation'];
$ben_fullname=$_POST['ben_fullname'];
$url=$_GET['url'];

mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set ben_telephone='$first11', ben_dob='$first12', ben_sex='$first13', ben_fullname='$ben_fullname', ben_rel='$nom_relation' where user_id='$userid'");
header("location:update-beneficiary.php?msg=Nominee Details Updated Successfully !");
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
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="/resources/demos/style.css">
 
        <script src="js/modernizr.min.js"></script>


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
                                    <p><div align="center" style="color:green;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>    
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>

                        <!--<div class="row">
                            <div class="col-xs-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">My Beneficiary</h4>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>-->
                        <!-- end row -->


                     
                        <!-- end row -->

                        <div class="row">
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Update Beneficiary Info</h3>
                                    </div>
                                    <div class="panel-body">
                                       


                                        <div class="text-left">
                                            

                                              <div class="panel-body">
                  <form name="input" method="post" name="user">

                   

                   

                   
                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Nominee Full Name:</label>
                      <input type="text" name="ben_fullname" class="form-control" id="exampleInputName" value="<?php echo $f['ben_fullname'];?>" <?php if(!empty($f['ben_fullname'])){?>  <?php } ?>>
                    </div>

                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputState">Gender:</label>
                      <select class="form-control" name="first_name13" id="exampleInputState" <?php if(!empty($f['ben_sex'])){?>  <?php } ?>>
                        <option value="<?php echo $f['ben_sex'];?>"><?php echo $f['ben_sex'];?></option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                      </select>       
                    </div>

                 <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Date Of Birth :</label>
                      <input type="text" name="first_name12" value="<?php echo $f['ben_dob'];?>" class="form-control" id="bdate" <?php if(!empty($f['ben_dob'])){?>  <?php } ?>>
                    </div>
                    <br>


                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Relation:</label>
                      <input type="text" name="relation" value="<?php echo $f['ben_rel'];?>" class="form-control"  <?php if(!empty($f['ben_rel'])){?>  <?php } ?>>
                    </div>
                    <br>


                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">Contact Number:</label>
                      <input type="text" name="first_name11" value="<?php echo $f['ben_telephone'];?>" class="form-control" id="exampleInputCity" <?php if(!empty($f['ben_telephone'])){?>  <?php } ?>>
                    </div>
 

                    <div class="row">
            <div class="col-md-12 ">
             
                  <input type="submit" name="submit" value="Update" class="btn btn-primary">
                
            </div>
          </div>
                  </form>
                </div>

                                        </div>


                                </div>

                            </div>



              </section>

</form>


                                </div>
                                <!-- end row -->


                            </div>
                            <!-- end col -->

                        </div>
                        <!-- end row -->

                    </div> <!-- container -->

                </div> <!-- content -->

              <?php  include("includes/footer.php"); ?>
            </div>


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

 <script src="//code.jquery.com/jquery-1.11.3.min.js"></script>
  <script src="//code.jquery.com/jquery-migrate-1.2.1.min.js"></script> 
 <script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.9/jquery-ui.js"></script>
<!--<script type="text/javascript">
$(function() {
    $( "#bdate" ).datepicker({
      dateFormat: 'yy-mm-dd',
      changeMonth: true,
      changeYear: true,
    });
});
</script>-->
<script>
$(function() {
    $( "#bdate" ).datepicker({
      minDate: new Date(1944,1-1,1), maxDate: '-18Y',
      dateFormat: 'yy-mm-dd',
      changeMonth: true,
      changeYear: true,
      yearRange: '-65:-18'
    


    });
});
</script>
    </body>
</html>