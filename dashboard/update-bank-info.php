<?php include("includes/header.php");


if(isset($_POST['update']))
{
 
  $first22=$_POST['Account2'];
  $first23=$_POST['Account3'];
  $first24=$_POST['Account4'];
  $first25=$_POST['Account5'];

  $bank_state=$_POST['bank_state'];
  
  $acc_name = $_POST['acc_name'];

  $url=$_GET['url'];


mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set acc_name='$acc_name', bank_nm='$first23', branch_nm='$first24', ac_no='$first22', swift_code='$first25', bank_state='$bank_state' where user_id='$userid'");
header("location:update-bank-info.php?msg=Bank Detail Updated Successfully !");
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

        <script src="js/modernizr.min.js"></script>
 <style>
        .required {
            color: red;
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

                        <!--<div class="row">
                            <div class="col-xs-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">Update Bank Info</h4>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>-->
                        <!-- end row -->


                     
                        <!-- end row -->

                       

<!-- <div class="row">
                            <div class="col-md-12">
                               
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Personal Information</h3>
                                    </div>
                                    <div class="panel-body">
                                       

                                        <div class="text-left">
                <div class="panel-body">

                   <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Username:</label>
                      <input type="text" name="username" class="form-control" id="exampleInputName" value="<?php echo $f['username'];?>" readonly></div>

                   
                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Country:</label>
                      <input type="text" name="country" class="form-control" id="exampleInputName" value="<?php echo $f['country'];?>" readonly>
                    </div>

                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Full Name:</label>
                      <input type="text" name="nric" class="form-control" id="exampleInputName" value="<?php echo $f['first_name']." ".$f['last_name'];?>" readonly>
                    </div>

                    
                </div>
                </div>
                
                 
          </div>
                </div>
                </div>
                </div>-->

                <div class="row">
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Update Bank Information </h3>
                                        <p><div align="center" style="color:green;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p> 
                                    </div>
                                    <div class="panel-body">
                                       

<form name="bankinfo" method="post">

                                        <div class="text-left">
                <div class="panel-body">
                    
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Account Holder Name <span class="required">*</span></label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="acc_name" value="<?php echo $f['acc_name'];?>" class="form-control" id="exampleInputAddress" required>
                      </div>
                    </div>

                  <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Bank Name <span class="required">*</span></label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account3" value="<?php echo $f['bank_nm'];?>" class="form-control" id="exampleInputAddress" required>
                      </div>
                    </div>

                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress"> Swift Code / Routing Number / SORT Code (If Available)</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account5" value="<?php echo $f['swift_code'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Bank State (If Available)</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="bank_state" value="<?php echo $f['bank_state'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>   <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Account Number <span class="required">*</span></label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account2" value="<?php echo $f['ac_no'];?>" class="form-control" id="exampleInputAddress" required>
                      </div>
                    </div>
               
               
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Bank Branch <span class="required">*</span></label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account4" value="<?php echo $f['branch_nm'];?>" class="form-control" id="exampleInputAddress" required>
                      </div>
                    </div>

                </div>
                </div>
                
                 <div class="row">
            <div class="col-md-12">
                 <input type="submit" name="update" value="Update" class="btn btn-primary" >
                 </div>
          </div>
          </div>
                </div>
                </div>
                </form>
                </div>

              </section>



                                <!-- <div class="row">

                                    <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-1" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Total Revenue">Total Revenue</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div><!- end col -->

                                    <!-- <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-2" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Total Unique Visitors">Total Unique Visitors</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div> --><!-- end col -->

                                    <!-- <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-3" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Number of Transactions">Number of Transactions</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div> --><!-- end col -->

                                </div>
                                <!-- end row -->


                                <!-- <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Experience</h3>
                                    </div>
                                    <div class="panel-body">
                                        <div class="">
                                            <h5 class="text-custom m-b-5">Lead designer / Developer</h5>
                                            <p class="m-b-0">websitename.com</p>
                                            <p><b>2010-2015</b></p>

                                            <p class="text-muted font-13 m-b-0">Lorem Ipsum is simply dummy text
                                                of the printing and typesetting industry. Lorem Ipsum has
                                                been the industry's standard dummy text ever since the
                                                1500s, when an unknown printer took a galley of type and
                                                scrambled it to make a type specimen book.
                                            </p>
                                        </div>

                                        <hr>

                                        <div class="">
                                            <h5 class="text-custom m-b-5">Senior Graphic Designer</h5>
                                            <p class="m-b-0">coderthemes.com</p>
                                            <p><b>2007-2009</b></p>

                                            <p class="text-muted font-13">Lorem Ipsum is simply dummy text
                                                of the printing and typesetting industry. Lorem Ipsum has
                                                been the industry's standard dummy text ever since the
                                                1500s, when an unknown printer took a galley of type and
                                                scrambled it to make a type specimen book.
                                            </p>
                                        </div>

                                    </div>
                                </div> -->

                                <!-- <div class="card-box">
                                    <div class="table-responsive">
                                        <table class="table m-b-0">
                                            <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Project Name</th>
                                                <th>Start Date</th>
                                                <th>Due Date</th>
                                                <th>Status</th>
                                                <th>Assign</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <tr>
                                                <td>1</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-info">Work in Progress</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>2</td>
                                                <td>Tme Network Frontend</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-success">Pending</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>3</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-pink">Done</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>4</td>
                                                <td>Tme Network Frontend</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-purple">Work in Progress</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>5</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-warning">Coming soon</span></td>
                                                <td>Coderthemes</td>
                                            </tr>

                                            </tbody>
                                        </table>
                                    </div>
                                </div> -->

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

    </body>
</html>