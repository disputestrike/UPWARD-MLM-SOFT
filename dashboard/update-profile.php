<?php include("includes/header.php");

//echo $f['user_id']; die;

if(isset($_POST['submit']))
{

$first1=$_POST['first_name1'];
$first2=$_POST['first_name2'];  
$_SESSION['email']=$_POST['first_name3'];  
$first4=$_POST['first_name4'];  
$first5=$_POST['first_name5'];  
$first41=$_POST['first_name41'];  
$first51=$_POST['first_name51']; 
$_SESSION['address']=$_POST['first_name6']; 
$f_name=$_POST['father_name'];
$_SESSION['father_name']=$f_name;  
$_SESSION['state']=$_POST['first_name8'];  
$_SESSION['city']=$_POST['first_name9'];  
$_SESSION['zipcode']=$_POST['first_name10'];  
$_SESSION['telephone']=$_POST['first_name11'];  
$_SESSION['dob']=$_POST['first_name12'];  
$_SESSION['sex']=$_POST['first_name13'];  
/*$first14=$_POST['first_name14'];  
$first15=$_POST['first_name15'];  
$ent=$_POST['ent'];*/
$gst_no=$_POST['gst_no'];  
$_SESSION['gst_no']=$_POST['gst_no']; 
/*$nom_name=$_POST['nom_name'];
$nom_relation=$_POST['nom_relation'];
$nom_mobile=$_POST['nom_mobile'];
$nom_dob=$_POST['nom_dob'];*/
// $nric_no=$_POST['nric_no'];

$_SESSION['country']=$_POST['country'];
$_SESSION['lendmark']=$_POST['lendmark'];
$_SESSION['pan']=strtoupper($_POST['pan']);


$url=$_POST['url'];

	/* AGE VALIDATION  */
	
	$date1 = date('d-m-Y');
    $date2 = $_SESSION['dob'];
    $diff = abs(strtotime($date2) - strtotime($date1));
    $years = floor($diff / (365*60*60*24)); 
   if($years<18){
          header("location:update-profile.php?msg=Only 18+ should be allowed to update profile!");
          exit;

   }
   
	/* AGE VALIDATION  */


if(empty($f['telephone'])){
$check_num=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where telephone='".$_POST['first_name11']."'"));
if($check_num>0)
{
header("location:update-profile.php?msg=Mobile Number already exit!");
 exit; 
}
}


if($_POST['username']!=$f['username']){
$check_num=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where username='".$_POST['username']."'"));
if($check_num>0)
{
header("location:update-profile.php?msg=Username already exit!");
 exit; 
}
}



          $username=strtoupper($_POST['username']);
          $user_id=$f['user_id'];
          $recipient=$_SESSION['telephone'];
          $_SESSION['otp'] = rand(111111,999999);
          
      
          
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set username='".$username."',address='".$_SESSION['address']."',lendmark='".$_SESSION['lendmark']."',email='".$_SESSION['email']."',id_no='".$_SESSION['pan']."', state='".$_SESSION['state']."', city='".$_SESSION['city']."', zipcode='".$_SESSION['zipcode']."', telephone='".$_SESSION['telephone']."', dob='".$_SESSION['dob']."', sex='".$_SESSION['sex']."',profile_status='1',father_name='".$_SESSION['father_name']."',gst_no='".$_SESSION['gst_no']."' where user_id='$userid'");
header("location:update-profile.php?msg=Member Profile Updated Successfully !");
//header("location:check-profile-otp.php");
    
}


if(isset($_POST['modify']))
{
$url=$_GET['url'];

$filename12 = time()."main_".$_FILES["uploadedfile"]["name"];


  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["uploadedfile"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:update-profile.php?msg=Sorry, file not  allowed.");
       exit();
}
move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set image='$filename12' where user_id='$userid'");
header("location:update-profile.php?msg=Member Profile Photo Updated Successfully !");  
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
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.0/jquery.min.js"></script>

        <script type="text/javascript" src="../js/jquery-1.9.0.min.js"></script>
          <script src="//code.jquery.com/jquery-migrate-1.2.1.min.js"></script> 
 <script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.9/jquery-ui.js"></script>
  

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

                                                    <i class="mdi mdi-account-settings-variant m-r-5"></i> Change Photo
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
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Personal Information</h3>
                                    </div>
                                    <div class="panel-body">
                                       


                                        <div class="text-left">
                                            

                                              <div class="panel-body">
                  <form name="input" method="post" name="user">


                    <input name="url" type="hidden" value="<?php echo $_GET['url'];?>">
                 <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Username:</label>
                      <input type="text" name="username" class="form-control" id="username" value="<?php echo $f['username'];?>"  required>
                     <span id="checkuser"></span>
                    </div>
                    
                    
                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Full Name:</label>
                      <input type="text" name="firstname" class="form-control" id="exampleInputName" value="<?php echo $f['first_name']." ".$f['last_name'];?>" readonly required>
                    </div>
                    <!-- <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">Last Name:</label>
                      <input type="text" name="lastname" class="form-control" id="exampleInputName" value="<?php echo $f['last_name']." ".$f['last_name'];?>" readonly>
                    </div>-->


                    <!-- <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputName">NRIC Number:</label>
                      <input type="text" name="nric_no" class="form-control" id="exampleInputName" value="<?php echo $f['id_no'];?>">
                    </div> -->



                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputState">Gender:</label>
                      <select class="form-control" name="first_name13" id="exampleInputState" required>
                       <!-- <option value="<?php echo $f['sex'];?>"><?php echo $f['sex'];?></option>-->
                        <option value="Male" <?php if($f['sex']=='Male') { echo 'selected="selected"';} ?>>Male</option>
                        <option value="Female" <?php if($f['sex']=='Female') { echo 'selected="selected"';} ?>>Female</option>
                        <!--<option value="Other" <?php if($f['sex']=='Other') { echo 'selected="selected"';} ?>>Other</option>-->
                      </select>       
                    </div>
 <!--<div class="form-group col-md-12 no-right-padding">
                      <label for="exampleInputZip">Father's /Husband's Name :</label>
                      <input type="text" name="father_name" value="<?php echo $f['father_name'];?>" class="form-control" id="bdate" placeholder="Enter Father Name" required >
                    </div>-->
                    <br>
                 <div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">Date Of Birth :</label>
                      <input type="date" name="first_name12" value="<?php echo date('Y-m-d',strtotime($f['dob']));?>" class="form-control" id="bdate" placeholder="Enter Dob (yyyy-mm-dd)" required >
                    </div>
                    <!--<br>-->
                  

                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputEmail1">Email:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-email"></i></span>
                        <input type="email" name="first_name3" class="form-control" id="exampleInputEmail1" value="<?php echo $f['email'];?>" <?php if($f['email']!=''){ ?> <?php } ?> required>
                      </div>
                    </div><br>
                    <div class="clearfix"></div>
                    
                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">Mobile Number:</label>
                   
                      <input type="text" name="first_name11" value="<?php echo $f['telephone'];?>"placeholder="Enter Mobile No." class="form-control"  id='number' <?php if($f['telephone']!=''){ ?> <?php } ?> required>
                      <?php if($f['profile_status']=='0'){ ?>
                       <span id="checkuser"style="color:#FF0000;"></span>
                       <?php } ?>
                     
                    </div>
                 
                  <!--    
                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">PAN Number:</label>
                   
                      <input type="text" name="pan" value="<?php echo $f['id_no'];?>" class="form-control" id='passport'  <?php if($f['profile_status']==1){ ?> readonly  <?php } ?> style="text-transform:uppercase" required>-->
                           <?php if($f['profile_status']=='0'){ ?>
                  <!--   <span id="epan" style="color:#FF0000;"></span>-->
                   <?php } ?>
                      

                    
                
                    <!--<div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">City:</label>
                      <select class="form-control" name="first_name9" id="main_city" required>
                         <option value="<?php echo $f['city'];?>"><?php echo $f['city'];?></option>
                        </select>
                    </div>-->
                    <!--<select class="form-control" name="first_name9" id="main_city">
                    <option value="<?php echo $f['city'];?>"><?php echo $f['city'];?></option>
                    <div class="form-group col-md-6 no-right-padding">
                    <label for="exampleInputZip">Pin Code:</label>
                    <input type="text" name="first_name10" value="<?php echo $f['zipcode'];?>" class="form-control" id="exampleInputZip" required>
                    </div>-->
   <!--<div class="form-group col-md-6 no-right-padding">
                      <label for="exampleInputZip">GST No:</label>
                      <input type="text" name="gst_no" value="<?php echo $f['gst_no'];?>" class="form-control" id="gst_no" >
                    </div>-->
                   
                      <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Address:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-home"></i></span>
                        <textarea name="first_name6" class="form-control" row="5" cols="" id="exampleInputAddress" required>  <?php echo $f['address'];?></textarea>
                      </div>
                    </div>
                   
                    </div>
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputCity">City:</label>
                      
                      <input type="text" name="first_name9" class="form-control" id="exampleInputEmail1" value="<?php echo $f['city'];?>" <?php if($f['city']!=''){ ?> <?php } ?> required>
                      
                      <!--<select class="form-control" name="first_name9" id="main_city" required>-->
                      <!--   <option value="<?php echo $f['city'];?>"><?php echo $f['city'];?></option>-->
                      <!--  </select>-->
                    </div>
                    
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputUrl">State:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-world"></i></span>
                         <select class="form-control" name="first_name8" id="main_state" required>
                             <option value="">--select state--</option>
                          <?php 
                          echo "SELECT * FROM `country` where name='".$f['country']."'";
                            $resos2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where name='".$f['country']."'"));
                                    
                               $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM states WHERE country_id='".$resos2['phonecode']."'");
                               while($st=mysqli_fetch_array($q1)){
                          ?>
                          <option value="<?php echo $st['name'];?>"<?php if($f['state']==$st['name']){ echo "selected='selected'";}?> main_st="<?php echo $st['id']?>"><?php echo $st['name'];?></option>
                        <?php }?>
                        </select>
                      </div>
                    </div>
                    
                     <div class="clearfix"></div>
                     
                    <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputUrl">Country:</label>
                      
                      
                      <input type="text" disabled  class="form-control" id="exampleInputEmail1" value="<?php echo $f['country'];?>" <?php if($f['country']!=''){ ?> <?php } ?>>
                      <!--<div class="input-group">-->
                      <!--  <span class="input-group-addon"><i class="ti-world"></i></span>-->
                      <!--  <select class="form-control" name="country" id="main_country" required>-->
                      <!--    <option value="">--select country--</option>-->
                          <?php 
                            // $country_query = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM countries");
                            // while ($cntry = mysqli_fetch_array($country_query)) {
                              ?>
                              <!--<option disabled value="<?php echo $cntry['name']; ?>" <?php if (ucwords(strtolower($f['country'])) == $cntry['name']) { echo "selected='selected'"; } ?>>-->
                                <?php 
                                // echo $cntry['name']; 
                                ?>
                              <!--</option>-->
                            <?php 
                            //} 
                            ?>
                      <!--  </select>-->
                      <!--</div>-->
                      
                    </div>

                    
                    <div class="form-group col-md-6 no-right-padding">
                    <label for="exampleInputZip">Zip Code:</label>
                    <input type="text" name="first_name10" value="<?php echo $f['zipcode'];?>" class="form-control" id="exampleInputZip" required>
                    </div>
                    
                    <!--<div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputAddress">Landmark:</label>
                      <div class="input-group">
                        <span class="input-group-addon"><i class="ti-home"></i></span>
                        <textarea name="lendmark" class="form-control" row="5" cols="" id="exampleInputAddress" required><?php echo $f['lendmark'];?></textarea>
                      </div>
                    </div>-->

                 <div class="form-group col-md-12 no-left-padding">
                       <input type="radio" name="term_cond" required> <font class="bldf"><a href="#" target="_blank">I Have Read And Agree to the Terms & Conditions, Disclaimer, Agreement & Policy in Free Registration</a></font>
                                                  
                    </div>


                    
                      

                  

                  

                    <div class="row">
            <div class="col-md-12 ">
             
                  <input type="submit" name="submit" value="Proceed" class="btn btn-primary" >
                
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
<script type="text/javascript">
 
 $(document).ready(function() {
    $("#passport").blur(function (e) {
 var regExp = /[a-zA-z]{5}\d{4}[a-zA-Z]{1}/; 
 var txtpan = $(this).val(); 

 if (txtpan.length == 10 ) { 
  if( txtpan.match(regExp) ){ 
 
   $("#epan").html('PAN match found');
  }
  else {
  
   $("#epan").html('Not a valid PAN number');
  // event.preventDefault(); 
   $("#passport").val('');
  } 
 } 
 else { 
      
       $("#epan").html('Please enter 10 digits for a valid PAN number');
       $("#passport").val('');
     //  event.preventDefault(); 
 } 

 // var pan_number = $(this).val();
 //   $.post('pan.php', {'pan_number':pan_number}, function(data) {
 //         $("#epan").html(data);
 //        });
});
    });
</script>


<script type="text/javascript">
 
 $(document).ready(function() {
    $("#passport").blur(function (e) {

var pan_number = $(this).val();
   $.post('pan.php', {'pan_number':pan_number}, function(data) {
         $("#epan").html(data);
        });
});
    });
</script>


<script type="text/javascript">
 
 $(document).ready(function() {
    $("#number").blur(function (e) {
 var regExp = /[0-9]{10}/; 
 var txtpan = $(this).val(); 

 if (txtpan.length == 10 ) { 
  if( txtpan.match(regExp) ){ 
 
   $("#checkuser").html('Mobile number match found');
  }
  else {
  
   $("#checkuser").html('Not a valid Mobile number');
   event.preventDefault(); 
   $("#number").val('');
  } 
 } 
 else { 
      
       $("#checkuser").html('Please enter 10 digits for a valid Mobile number');
       $("#number").val('');
       event.preventDefault(); 
 } 

 var number = $(this).val();
   $.post('number.php', {'number':number}, function(data) {
         $("#checkuser").html(data);
        });
});
    });
</script>



<script type="text/javascript">
         $(document).ready(function(){
               $('#main_state').on('change',function(){
                   
                   var s_id=$('option:selected',this).attr('main_st');
                  $.ajax({
                       url : 'city-resp.php',
                       type : 'POST',
                       data :{'s_id':s_id},
                       success:function(data){
                        // console.log(data);
                            $('#main_city').html(data);
                       }
                  });


               })
         });
          
       </script>
<!-- <script type="text/javascript">
    $(document).ready(function() {
   $("#number").keyup(function (e) {
   $(this).val($(this).val().replace(/\s/g, ''));
    var number = $(this).val();
    if(number.length < 1){$("#checkuser").html('');return;}
   if(number.length >= 1){
   $("#number").html('<img src="images/preloader.gif" />');
    $.post('number.php', {'number':number}, function(data) {
      
      $("#checkuser").html(data);
        
   });
   }
   }); 
    });</script> -->
<script type="text/javascript">

    $(document).ready(function() {
        
    $("#username").keyup(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var username = $(this).val();
    if(username.length < 1){$("#checkuser").html('');return;}
    if(username.length >= 1){
    // $("#checkuser").html('<img src="images/preloader.gif" />');
    $.post('checkusername.php', {'username':username}, function(data) {
      if(data==1){
         $("#checkuser").html('<font color="#FF0000"><strong>Username Already Exists !</strong></font>');  
          
          //	echo "<font color='#FF0000'><strong>"."  Username Already Exists !"."</strong></font>";

      }else{
          
        $("#checkuser").html('<font color="#009999"><strong>You can use it.</strong></font>');     
      }
      
      
      
    //   $("#checkuser").html(data);
        
    });
    }
    }); 
    });
    </script>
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