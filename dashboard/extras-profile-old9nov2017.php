<?php include("includes/header.php");

if(isset($_POST['submit']))
{
$first1=$_POST['first_name1'];
$first2=$_POST['first_name2'];  
$first3=$_POST['first_name3'];  
$first4=$_POST['first_name4'];  
$first5=$_POST['first_name5'];  
$first41=$_POST['first_name41'];  
$first51=$_POST['first_name51']; 
$first6=$_POST['first_name6'];  
$first7=$_POST['first_name7'];  
$first8=$_POST['first_name8'];  
$first9=$_POST['first_name9'];  
$first10=$_POST['first_name10'];  
$first11=$_POST['first_name11'];  
$first12=$_POST['first_name12'];  
$first13=$_POST['first_name13'];  
$first14=$_POST['first_name14'];  
$first15=$_POST['first_name15'];  
$ent=$_POST['ent'];

$nom_name=$_POST['nom_name'];
$nom_relation=$_POST['nom_relation'];
$nom_mobile=$_POST['nom_mobile'];
$nom_dob=$_POST['nom_dob'];


if($first41!=$first4)
{
header("location:extras-profile.php?msg=Password do not match !");
 exit; 
}
if($first51!=$first5)
{
header("location:extras-profile.php?msg=Transaction Password do not match!");
 exit; 
}
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set nom_name='$nom_name', nom_relation='$nom_relation', nom_mobile='$nom_mobile', nom_dob='$nom_dob', first_name='$first1', last_name='$first2', email='$first3', password='$first4', t_code='$first5', address='$first6', country='$first7', state='$first8', city='$first9', zipcode='$first10', telephone='$first11', dob='$first12', sex='$first13', merried_status='$first14', aboutus='$first15' where user_id='$userid'");
header("location:extras-profile.php?msg=Member Profile Updated Successfully !");
}


if(isset($_POST['update']))
{
  $first21=$_POST['Account1'];
  $first22=$_POST['Account2'];
  $first23=$_POST['Account3'];
  $first24=$_POST['Account4'];
  $first25=$_POST['Account5'];

mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set acc_name='$first21', bank_nm='$first22', branch_nm='$first23', ac_no='$first24', swift_code='$first25' where user_id='$userid'");
header("location:extras-profile.php?msg=Bank Detail Updated Successfully !");
}



if(isset($_POST['modify']))
{
$filename12 = time()."main_".$_FILES["uploadedfile"]["name"];
move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set image='$filename12' where user_id='$userid'");
header("location:extras-profile.php?msg=Member Profile Photo Updated Successfully !");  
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
                                    <h4 class="page-title">Profile</h4>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->


                        <div class="row">
                            <div class="col-sm-12">
                                
                                <!-- meta -->
                                <div class="profile-user-box">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <span class="pull-left m-r-15"><img src="<?php echo $userimage;?>" alt="" class="thumb-lg img-circle"></span>
                                            <div class="media-body">

                                                <form name="image" method="post" enctype="multipart/form-data">

                                                <input type="file" name="uploadedfile" id="exampleInputFile" class="waves-effect waves-light" required> <br><br>
                   
                                                <button type="submit" name="modify" class="btn btn-success waves-effect waves-light">

                                                    <i class="mdi mdi-account-settings-variant m-r-5"></i> Change Avatar
                                                </button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="text-right">
                                           <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>    
                     
                     
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!--/ meta -->
                            </div>
                        </div>
                        <!-- end row -->

                        <div class="row">
                            <div class="col-md-6">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Personal Information</h3>
                                    </div>
                                    <div class="panel-body">
                                       


                                        <div class="text-left">
                                            

                                              <div class="panel-body">
                  <form name="input" method="post" name="user">

                     <div class="form-group">
                      <label for="exampleInputName">Full Name:</label>
                      <input type="text" name="nric" class="form-control" id="exampleInputName" value="<?php echo $f['first_name']." ".$f['last_name'];?>" readonly>
                    </div>

                    <div class="form-group">
                      <label for="exampleInputName">NRIC Number:</label>
                      <input type="text" name="nric_no" class="form-control" id="exampleInputName" value="<?php echo $f['id_no'];?>" readonly>
                    </div>



                  <!--<div class="form-group">
                      <label for="exampleInputName">Username:</label>
                      <input type="text" name="username" class="form-control" id="exampleInputName" value="<?php echo $f['username'];?>" readonly>
                    </div>
                     <div class="form-group">
                      <label for="exampleInputName">Current Rank:</label>
                      <input type="text" name="current_rank" class="form-control" id="exampleInputName" value="<?php echo $f['user_rank_name'];?>" readonly>
                    </div>
                     <div class="form-group">
                      <label for="exampleInputName">Register Date:</label>
                      <input type="text" name="register_date" class="form-control" id="exampleInputName" value="<?php echo $f['registration_date'];?>" readonly>
                    </div>
                    <?php $redf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='".$f['user_id']."' order by id asc limit 0,1")); ?> 
                     <div class="form-group">
                      <label for="exampleInputName">Activation Date:</label>
                      <input type="text" name="activation_date" class="form-control" id="exampleInputName" value="<?php echo $redf['date'];?>" readonly>
                    </div>-->

                   
                     <div class="form-group">
                      <label for="exampleInputName">Country:</label>
                      <input type="text" name="country" class="form-control" id="exampleInputName" value="<?php echo $f['country'];?>" readonly>
                    </div>



                    <!--<div class="form-group">
                      <label for="exampleInputName">First Name:</label>
                      <input type="text" name="first_name1" class="form-control" id="exampleInputName" value="<?php echo $f['first_name'];?>">
                    </div>
                    <div class="form-group">
                      <label for="exampleInputLName">Last Name:</label>
                      <input type="text" name="first_name2" class="form-control" id="exampleInputLName" value="<?php echo $f['last_name'];?>">
                    </div>-->

                    <div class="form-group">
                      <label for="exampleInputEmail1">Email:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-email"></i></span>
                        <input type="email" name="first_name3" class="form-control" id="exampleInputEmail1" value="<?php echo $f['email'];?>">
                      </div>
                    </div>

                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputPassword1">Password:</label>
                      <input type="password" name="first_name4" class="form-control" id="exampleInputPassword1" value="<?php echo $f['password'];?>">
                    </div>
                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputPassword1">Confirm Password:</label>
                      <input type="password" name="first_name41" class="form-control" id="exampleInputPassword1" value="<?php echo $f['password'];?>">
                    </div>
                   <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputPassword2">Transaction Password:</label>
                      <input type="password" name="first_name5" class="form-control" id="exampleInputPassword2" value="<?php echo $f['t_code'];?>">
                    </div>

                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputPassword2">Confirm Transaction Password:</label>
                      <input type="password" name="first_name51" class="form-control" id="exampleInputPassword2" value="<?php echo $f['t_code'];?>">
                    </div>
                     <br>
                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Address:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-home"></i></span>
                        <input type="text" name="first_name6" class="form-control" id="exampleInputAddress"value="<?php echo $f['address'];?>">
                      </div>
                    </div>



                    

                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputUrl">State:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-world"></i></span>
                        <input type="text" name="first_name8" class="form-control" id="exampleInputUrl" value="<?php echo $f['state'];?>">
                      </div>
                    </div>

                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">City:</label>
                      <input type="text" name="first_name9" value="<?php echo $f['city'];?>" class="form-control" id="exampleInputCity">
                    </div>

                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Zip Code:</label>
                      <input type="text" name="first_name10" value="<?php echo $f['zipcode'];?>" class="form-control" id="exampleInputZip">
                    </div>

                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">Contact Number:</label>
                      <input type="text" name="first_name11" value="<?php echo $f['telephone'];?>" class="form-control" id="exampleInputCity">
                    </div>

                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Date Of Birth (yyyy-mm-dd):</label>
                      <input type="text" name="first_name12" value="<?php echo $f['dob'];?>" class="form-control" id="exampleInputZip">
                    </div>
                    <br>
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputState">Gender:</label>
                      <select class="form-control" name="first_name13" id="exampleInputState">
                        <option value="<?php echo $f['sex'];?>"><?php echo $f['sex'];?></option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                      </select>       
                    </div>

                     <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputState">Marital Status:</label>
                      <select class="form-control" name="first_name14" id="exampleInputState">
                        <option value="<?php echo $f['merried_status'];?>"><?php echo $f['merried_status'];?></option>
                         <option value="Single">Single</option>
                        <option value="Married">Married</option>
                        <option value="Other">Other</option>
                      </select>       
                    </div>

                       <br/>
                        <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">Nominee Name :</label>
                      <input type="text" name="nom_name" value="<?php echo $f['nom_name'];?>" class="form-control" id="exampleInputCity">
                    </div>

                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Nominee Relation:</label>
                      <input type="text" name="nom_relation" value="<?php echo $f['nom_relation'];?>" class="form-control" id="exampleInputZip">
                    </div>
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">Nominee Contact :</label>
                      <input type="text" name="nom_mobile" value="<?php echo $f['nom_mobile'];?>" class="form-control" id="exampleInputCity">
                    </div>

                    <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Nominee Date Of Birth (yyyy-mm-dd):</label>
                      <input type="text" name="nom_dob" value="<?php echo $f['nom_dob'];?>" class="form-control" id="exampleInputZip">
                    </div>

                  

                     <!--<div class="form-group">
                      <label for="exampleInputAddress">Profile Description:</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="first_name15" value="<?php echo $f['aboutus'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>-->

                    <div class="row">
            <div class="col-md-12">
             
                  <input type="submit" name="submit" value="Update" class="btn btn-primary">
                
            </div>
          </div>
                  </form>
                </div>

                                        </div>

                                        <!-- <ul class="social-links list-inline m-t-20 m-b-0">
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Facebook"><i class="fa fa-facebook"></i></a>
                                            </li>
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Twitter"><i class="fa fa-twitter"></i></a>
                                            </li>
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Skype"><i class="fa fa-skype"></i></a>
                                            </li>
                                        </ul> -->
                                    </div>
                                </div>
                                <!-- Personal-Information -->

                             <!--    <div class="card-box ribbon-box">
                                    <div class="ribbon ribbon-primary">Messages</div>
                                    <div class="clearfix"></div>
                                    <div class="inbox-widget">
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-2.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Tomaslau</p>
                                                <p class="inbox-item-text">I've finished it! See you so...</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-3.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Stillnotdavid</p>
                                                <p class="inbox-item-text">This theme is awesome!</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-4.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Kurafire</p>
                                                <p class="inbox-item-text">Nice to meet you</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>

                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-5.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Shahedk</p>
                                                <p class="inbox-item-text">Hey! there I'm available...</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-6.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Adhamdannaway</p>
                                                <p class="inbox-item-text">This theme is awesome!</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                    </div>
                                </div>
 -->
                            </div>

 <div class="row">
                            <div class="col-md-6">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Update Bank Information</h3>
                                    </div>
                                    <div class="panel-body">
                                       

<form name="bankinfo" method="post">

                                        <div class="text-left">
                <div class="panel-body">

           <div class="form-group">
                      <label for="exampleInputAddress">Account Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account1" value="<?php echo $f['acc_name'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>

           <div class="form-group">
                      <label for="exampleInputAddress">Account Number</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account2" value="<?php echo $f['ac_no'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
                <div class="form-group">
                      <label for="exampleInputAddress">Bank Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account3" value="<?php echo $f['bank_nm'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
              
                <div class="form-group">
                      <label for="exampleInputAddress">Branch Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account4" value="<?php echo $f['branch_nm'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
              
                <div class="form-group">
                      <label for="exampleInputAddress">Ifsc / Swift Code</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="text" name="Account5" value="<?php echo $f['swift_code'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
              

                </div>
                </div>
                
                 <div class="row">
            <div class="col-md-12">
              
                  <input type="submit" name="update" value="Update" class="btn btn-primary">             </div>
              
          </div>
          </div>
                </div>
                </div>
                </div>

              </section>

</form>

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