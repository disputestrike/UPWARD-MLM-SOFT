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
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

    $id=$_GET['id'];
    $f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where id='$id' "));
    $userimage = $f['image'];
    $userid=$f['user_id'];
    $oldusername=$f['username'];

if(isset($_POST['submit']))
{
    

$first1=$_POST['first_name1'];
$first2=$_POST['first_name2'];  
$first3=$_POST['first_name3'];  
$first4=$_POST['first_name4'];  
$first5=$_POST['first_name5'];  
$first6=$_POST['first_name6'];  
$first7=$_POST['first_name7'];  
$first8=$_POST['first_name8'];  
$first9=$_POST['first_name9'];  
$first10=$_POST['first_name10'];  
$first11=$_POST['first_name11'];  
$first12=$_POST['first_name12'];  
$first13=$_POST['first_name13']; 

$first14=$_POST['first_name14'];
$father_name=$_POST['father_name'];
$id_no=$_POST['id_no'];

$business_name			=	$_POST['business_name'];
$business_type			=	$_POST['business_type'];
$business_no			=	$_POST['business_no'];

$fedt1=$_POST['issue'];
$fedt2=$_POST['product_type'];
$capping_slab=$_POST['capping_slab'];

$acctype=$_POST['acctype'];
$appli_name=$_POST['appli_name'];
$relat=$_POST['txtRelation'];
$momdob=$_POST['nom_dob'];

$username=strtoupper($_POST['username']);
$unamecheck = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$username' || username='$username') and user_id!='$userid'"));
if($unamecheck>0)
{
 
   header("location:edit_member_profile.php?id=". $id."&msg1=Username Already Exist!");
   exit;
}

/*$mobilesss = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE telephone='$first11' and user_id!='$userid'"));
if($mobilesss>0)
{
 
   header("location:edit_member_profile.php?id=". $id."&msg1=You can not use this mobile number!");
   exit;
}*/

/*$pansss = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE id_no='$id_no' and user_id!='$userid'"));
if($pansss>0)
{
 
   header("location:edit_member_profile.php?id=". $id."&msg1=You can not use this pan number!");, ,nom_dob
   exit;
}*/

/*$emailssss = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE email='$first3' and user_id!='$userid'"));
if($emailssss>0)
{
 
   header("location:edit_member_profile.php?id=". $id."&msg1=You can not use this Email ID!");
   exit;
}*/

//echo "Ok"; die;
// echo "update user_registration set first_name='$first1', last_name='$first2', email='$first3', password='$first4', t_code='$first5', address='$first6', country='$first7', state='$first8', city='$first9',  telephone='$first11', dob='$first12', sex='$first13'  where user_id='$userid'";
// exit();

$chusername=$_POST['username'];

//echo $f['username']; die;

if($f['username']==$chusername){
    
   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set nom_name='$appli_name',nom_dob='$momdob',nom_relation='$relat',acc_type='$acctype',first_name='$first1', capping_slab='$capping_slab', product_type='$fedt2', issued='$fedt1', last_name='$first2', email='$first3', password='$first4', t_code='$first5', address='$first6', country='$first7', state='$first8', city='$first9', zipcode='$first10', telephone='$first11', dob='$first12', sex='$first13',father_name='$father_name',id_no='$id_no',business_name='$business_name',business_type='$business_type',business_no='$business_no' where user_id='$userid'");

}else{
    
   $seluserf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$chusername' || username='$chusername')"));
    
  if($seluserf>0){
      
      header("location:edit_member_profile.php?id=". $id."&msg=Username Already Exists !!");
      
  }else{
      
      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set nom_name='$appli_name',nom_dob='$momdob',nom_relation='$relat',acc_type='$acctype',username='$chusername',first_name='$first1', capping_slab='$capping_slab', product_type='$fedt2', issued='$fedt1', last_name='$first2', email='$first3', password='$first4', t_code='$first5', address='$first6', country='$first7', state='$first8', city='$first9', zipcode='$first10', telephone='$first11', dob='$first12', sex='$first13',father_name='$father_name',id_no='$id_no',business_name='$business_name',business_type='$business_type',business_no='$business_no' where user_id='$userid'");
      
  }    
    
}


/*header("location:edit_member_profile.php?id=<?php echo $f['id'];?>&msg=Profile Information Updated Successfully !");*/
//echo "<script>window.location.href='edit_member_profile.php?id=". $id."&msg=Profile Information Updated Successfully !'</script>"; 

header("location:edit_member_profile.php?id=". $id."&msg=Profile Information Updated Successfully !");

}


if(isset($_POST['update']))
{
  $first21=$_POST['Account1'];
  $first22=$_POST['Account2'];
  $first23=$_POST['Account3'];
  $first24=$_POST['Account4'];
  $first25=$_POST['Account5'];

mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set acc_name='$first21', bank_nm='$first22', branch_nm='$first23', ac_no='$first24', swift_code='$first25' where user_id='$userid'");
//header("location:update-profile.php?msg=Bank Detail Updated Successfully !"); 
//header("location:member-list.php"); 
//echo "<script>window.location.href='edit_member_profile.php?id=". $id."&msg1=Bank Detail Updated Successfully !'</script>"; 
header("location:edit_member_profile.php?id=". $id."&msg1=Bank Detail Updated Successfully !");
}




// if(isset($_POST['modify']))
// {
// $filename12 = time()."main_".$_FILES["uploadedfile"]["name"];
// move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);
// mysql_query("update user_registration set image='$filename12' where user_id='$userid'");
// header("location:update-profile.php?msg=Profile Picture Updated Successfully !");  
// }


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
                <div class="col-lg-6">
                    <section class="panel">
                        <header class="panel-heading">
                            Update member Profile<span style="float:right;color:red;"><?php echo @$_GET['msg1'];?> <span style="float:right;color:green;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post">
                            <!--  <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Present</label>
                                    <div class="col-lg-10">
                                         <?php $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_e_wallet where user_id='".$_GET['id']."'")); echo number_format($user['amount'],2);?> Amount in wallet
                                
                                    </div>
                                </div> -->
                                <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Sponsor ID</label>
                                    <input type="text" name="sponsorid" class="form-control" placeholder="Enter Userid / Username" required value="<?php echo $f['ref_id'];?>" readonly>
                                </div>
                                <?php $ref_name=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['ref_id']."'")); ?>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Sponsor Name</label>
                                    <input type="text" name="sponsorname" class="form-control" id="inputPassword1" value="<?php echo $ref_name['first_name'];?>"required readonly>
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">User Registration Date</label>
                                    <input type="test" name="regdate" class="form-control"  placeholder="Enter the description" value="<?php echo $f['registration_date'];?>" required readonly>
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label"><!-- Personal Information --></label>
                                    <h3 class="font_16">Personal Information</h3>
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Userid</label>
                                    <input type="text" name="userid" class="form-control" placeholder="Enter Userid / Username" required value="<?php echo $f['user_id'];?>" readonly readonly>
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Username</label>
                                    <input type="text" name="username" class="form-control" id="username"  value="<?php echo $f['username'];?>" required >
                                    <span id="checkuser"></span>
                                </div>
                                <div class="form-group">
                                     <?php $signi= $f['acc_type']; ?>
                                    <label for="inputPassword1" class="control-label">Account Type</label><br>
                                   <input type="radio" id="acctype" onchange="toggleBusiness(1)" name="acctype" <?php echo ($signi== 'Individual') ?  "checked" : "" ;  ?> value="Individual">
                                     <label for="Individual">Individual</label><br>
                                     <input type="radio" id="acctype"  onchange="toggleBusiness(2)" name="acctype" <?php echo ($signi== 'Business') ?  "checked" : "" ;  ?> value="Business">
                                     <label for="Business">Business</label>
                                                         
                                   </div>
                                                           <script>
                                                             function toggleBusiness(type){
                                                                 if(type == 1){
                                                                     document.getElementById("individual").style.display = "block"
                                                                     document.getElementById("business").style.display = "none"
                                                                 }else{
                                                                     document.getElementById("business").style.display = "block"
                                                                     document.getElementById("individual").style.display = "none"
                                                                 }
                                                             }
                                                         </script>
                                                         
                                                    </div><div class="clearfix"></div>
                                                    <div id='individual' style='<?php if($signi=='Individual'){echo'';}else{echo'display:none';}?>'>
                                                 <div class="form-group">
                                                      <label for="inputPassword1" class="control-label">Enter SSN No:</label>
                                                      <input class="form-control" name="id_no" id="id_no" type="text" maxlength="9" value="<?php echo $f['id_no'];?>">
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    </div>
                                                    <div id='business' style='<?php if($signi=='Business'){echo'';}else{echo'display:none';}?>'>
                                                 <div class="form-group">
                                                      <label for="inputPassword1" class="control-label">Enter Business Name:</label>
                                                      <input class="form-control" name="business_name" id="business_name" type="text" value="<?php echo $f['business_name'];?>" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                    <div class="form-group">
                                                      <label for="inputPassword1" class="control-label">Enter Business Type:</label>
                                                      <input class="form-control" name="business_type" id="business_type" type="text" value="<?php echo $f['business_type'];?>" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                     <div class="form-group">
                                                      <label for="inputPassword1" class="control-label">Enter Business TIN/EIN:</label>
                                                      <input class="form-control" name="business_no" id="business_no" type="text" value="<?php echo $f['business_no'];?>" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                   </div>
                                   <div class="clearfix"></div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Full Name</label>
                                    <input type="test"name="first_name1" value="<?php echo $f['first_name']." ".$f['last_name'];?>" class="form-control" placeholder="Enter the First Name"  required>
                                </div>
                               <!-- <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Father Name</label>
                                    <input type="text" name="father_name" class="form-control" placeholder="Enter Father Name" required value="<?php echo $f['father_name'];?>" >
                                </div> -->
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Email</label>
                                    <input type="text" name="first_name3" class="form-control"    value="<?php echo $f['email'];?>"  placeholder="Enter the Email">
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Contactno</label>
                                    <input type="number" name="first_name11" value="<?php echo $f['telephone'];?>" class="form-control" placeholder="Enter the Contactno">
                                </div>
                                <!-- <div class="form-group">
                                    <label for="inputPassword1" class="control-label">PAN No.</label>
                                    <input type="text" name="id_no" value="<?php echo $f['id_no'];?>" class="form-control" placeholder="Enter the Pan No.">
                                </div>-->
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Address</label>
                                    <input type="test" name="first_name6" class="form-control" id="inputPassword1" placeholder="Enter the Address" value="<?php echo $f['address'];?>" required>
                                </div>
                               <!--!--  <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Country</label>
                                    <select class="form-control" name="first_name7">
                                          <option value="<?php echo $f['country'];?>"><?php echo $f['country'];?></option>
                                          <option value="United States">United States</option> 
                                          <option value="United Kingdom">United Kingdom</option> 
                                          <option value="Afghanistan">Afghanistan</option> 
                                          <option value="Albania">Albania</option> 
                                          <option value="Algeria">Algeria</option> 
                                          <option value="American Samoa">American Samoa</option> 
                                          <option value="Andorra">Andorra</option> 
                                          <option value="Angola">Angola</option> 
                                          <option value="Anguilla">Anguilla</option> 
                                          <option value="Antarctica">Antarctica</option> 
                                          <option value="Antigua and Barbuda">Antigua and Barbuda</option> 
                                          <option value="Argentina">Argentina</option> 
                                          <option value="Armenia">Armenia</option> 
                                          <option value="Aruba">Aruba</option> 
                                          <option value="Australia">Australia</option> 
                                          <option value="Austria">Austria</option> 
                                          <option value="Azerbaijan">Azerbaijan</option> 
                                          <option value="Bahamas">Bahamas</option> 
                                          <option value="Bahrain">Bahrain</option> 
                                          <option value="Bangladesh">Bangladesh</option> 
                                          <option value="Barbados">Barbados</option> 
                                          <option value="Belarus">Belarus</option> 
                                          <option value="Belgium">Belgium</option> 
                                          <option value="Belize">Belize</option> 
                                          <option value="Benin">Benin</option> 
                                          <option value="Bermuda">Bermuda</option> 
                                          <option value="Bhutan">Bhutan</option> 
                                          <option value="Bolivia">Bolivia</option> 
                                          <option value="Bosnia and Herzegovina">Bosnia and Herzegovina</option> 
                                          <option value="Botswana">Botswana</option> 
                                          <option value="Bouvet Island">Bouvet Island</option> 
                                          <option value="Brazil">Brazil</option> 
                                          <option value="British Indian Ocean Territory">British Indian Ocean Territory</option> 
                                          <option value="Brunei Darussalam">Brunei Darussalam</option> 
                                          <option value="Bulgaria">Bulgaria</option> 
                                          <option value="Burkina Faso">Burkina Faso</option> 
                                          <option value="Burundi">Burundi</option> 
                                          <option value="Cambodia">Cambodia</option> 
                                          <option value="Cameroon">Cameroon</option> 
                                          <option value="Canada">Canada</option> 
                                          <option value="Cape Verde">Cape Verde</option> 
                                          <option value="Cayman Islands">Cayman Islands</option> 
                                          <option value="Central African Republic">Central African Republic</option> 
                                          <option value="Chad">Chad</option> 
                                          <option value="Chile">Chile</option> 
                                          <option value="China">China</option> 
                                          <option value="Christmas Island">Christmas Island</option> 
                                          <option value="Cocos (Keeling) Islands">Cocos (Keeling) Islands</option> 
                                          <option value="Colombia">Colombia</option> 
                                          <option value="Comoros">Comoros</option> 
                                          <option value="Congo">Congo</option> 
                                          <option value="Congo, The Democratic Republic of The">Congo, The Democratic Republic of The</option> 
                                          <option value="Cook Islands">Cook Islands</option> 
                                          <option value="Costa Rica">Costa Rica</option> 
                                          <option value="Cote D'ivoire">Cote D'ivoire</option> 
                                          <option value="Croatia">Croatia</option> 
                                          <option value="Cuba">Cuba</option> 
                                          <option value="Cyprus">Cyprus</option> 
                                          <option value="Czech Republic">Czech Republic</option> 
                                          <option value="Denmark">Denmark</option> 
                                          <option value="Djibouti">Djibouti</option> 
                                          <option value="Dominica">Dominica</option> 
                                          <option value="Dominican Republic">Dominican Republic</option> 
                                          <option value="Ecuador">Ecuador</option> 
                                          <option value="Egypt">Egypt</option> 
                                          <option value="El Salvador">El Salvador</option> 
                                          <option value="Equatorial Guinea">Equatorial Guinea</option> 
                                          <option value="Eritrea">Eritrea</option> 
                                          <option value="Estonia">Estonia</option> 
                                          <option value="Ethiopia">Ethiopia</option> 
                                          <option value="Falkland Islands (Malvinas)">Falkland Islands (Malvinas)</option> 
                                          <option value="Faroe Islands">Faroe Islands</option> 
                                          <option value="Fiji">Fiji</option> 
                                          <option value="Finland">Finland</option> 
                                          <option value="France">France</option> 
                                          <option value="French Guiana">French Guiana</option> 
                                          <option value="French Polynesia">French Polynesia</option> 
                                          <option value="French Southern Territories">French Southern Territories</option> 
                                          <option value="Gabon">Gabon</option> 
                                          <option value="Gambia">Gambia</option> 
                                          <option value="Georgia">Georgia</option> 
                                          <option value="Germany">Germany</option> 
                                          <option value="Ghana">Ghana</option> 
                                          <option value="Gibraltar">Gibraltar</option> 
                                          <option value="Greece">Greece</option> 
                                          <option value="Greenland">Greenland</option> 
                                          <option value="Grenada">Grenada</option> 
                                          <option value="Guadeloupe">Guadeloupe</option> 
                                          <option value="Guam">Guam</option> 
                                          <option value="Guatemala">Guatemala</option> 
                                          <option value="Guinea">Guinea</option> 
                                          <option value="Guinea-bissau">Guinea-bissau</option> 
                                          <option value="Guyana">Guyana</option> 
                                          <option value="Haiti">Haiti</option> 
                                          <option value="Heard Island and Mcdonald Islands">Heard Island and Mcdonald Islands</option> 
                                          <option value="Holy See (Vatican City State)">Holy See (Vatican City State)</option> 
                                          <option value="Honduras">Honduras</option> 
                                          <option value="Hong Kong">Hong Kong</option> 
                                          <option value="Hungary">Hungary</option> 
                                          <option value="Iceland">Iceland</option> 
                                          <option value="India">India</option> 
                                          <option value="Indonesia">Indonesia</option> 
                                          <option value="Iran, Islamic Republic of">Iran, Islamic Republic of</option> 
                                          <option value="Iraq">Iraq</option> 
                                          <option value="Ireland">Ireland</option> 
                                          <option value="Israel">Israel</option> 
                                          <option value="Italy">Italy</option> 
                                          <option value="Jamaica">Jamaica</option> 
                                          <option value="Japan">Japan</option> 
                                          <option value="Jordan">Jordan</option> 
                                          <option value="Kazakhstan">Kazakhstan</option> 
                                          <option value="Kenya">Kenya</option> 
                                          <option value="Kiribati">Kiribati</option> 
                                          <option value="Korea, Democratic People's Republic of">Korea, Democratic People's Republic of</option> 
                                          <option value="Korea, Republic of">Korea, Republic of</option> 
                                          <option value="Kuwait">Kuwait</option> 
                                          <option value="Kyrgyzstan">Kyrgyzstan</option> 
                                          <option value="Lao People's Democratic Republic">Lao People's Democratic Republic</option> 
                                          <option value="Latvia">Latvia</option> 
                                          <option value="Lebanon">Lebanon</option> 
                                          <option value="Lesotho">Lesotho</option> 
                                          <option value="Liberia">Liberia</option> 
                                          <option value="Libyan Arab Jamahiriya">Libyan Arab Jamahiriya</option> 
                                          <option value="Liechtenstein">Liechtenstein</option> 
                                          <option value="Lithuania">Lithuania</option> 
                                          <option value="Luxembourg">Luxembourg</option> 
                                          <option value="Macao">Macao</option> 
                                          <option value="Macedonia">Macedonia</option> 
                                          <option value="Madagascar">Madagascar</option> 
                                          <option value="Malawi">Malawi</option> 
                                          <option value="Malaysia">Malaysia</option> 
                                          <option value="Maldives">Maldives</option> 
                                          <option value="Mali">Mali</option> 
                                          <option value="Malta">Malta</option> 
                                          <option value="Marshall Islands">Marshall Islands</option> 
                                          <option value="Martinique">Martinique</option> 
                                          <option value="Mauritania">Mauritania</option> 
                                          <option value="Mauritius">Mauritius</option> 
                                          <option value="Mayotte">Mayotte</option> 
                                          <option value="Mexico">Mexico</option> 
                                          <option value="Micronesia, Federated States of">Micronesia, Federated States of</option> 
                                          <option value="Moldova, Republic of">Moldova, Republic of</option> 
                                          <option value="Monaco">Monaco</option> 
                                          <option value="Mongolia">Mongolia</option> 
                                          <option value="Montserrat">Montserrat</option> 
                                          <option value="Morocco">Morocco</option> 
                                          <option value="Mozambique">Mozambique</option> 
                                          <option value="Myanmar">Myanmar</option> 
                                          <option value="Namibia">Namibia</option> 
                                          <option value="Nauru">Nauru</option> 
                                          <option value="Nepal">Nepal</option> 
                                          <option value="Netherlands">Netherlands</option> 
                                          <option value="Netherlands Antilles">Netherlands Antilles</option> 
                                          <option value="New Caledonia">New Caledonia</option> 
                                          <option value="New Zealand">New Zealand</option> 
                                          <option value="Nicaragua">Nicaragua</option> 
                                          <option value="Niger">Niger</option>
                                          <option value="Nigeria">Nigeria</option>
                                          <option value="Niue">Niue</option> 
                                          <option value="Norfolk Island">Norfolk Island</option> 
                                          <option value="Northern Mariana Islands">Northern Mariana Islands</option> 
                                          <option value="Norway">Norway</option> 
                                          <option value="Oman">Oman</option> 
                                          <option value="Pakistan">Pakistan</option> 
                                          <option value="Palau">Palau</option> 
                                          <option value="Palestinian Territory, Occupied">Palestinian Territory, Occupied</option> 
                                          <option value="Panama">Panama</option> 
                                          <option value="Papua New Guinea">Papua New Guinea</option> 
                                          <option value="Paraguay">Paraguay</option> 
                                          <option value="Peru">Peru</option> 
                                          <option value="Philippines">Philippines</option> 
                                          <option value="Pitcairn">Pitcairn</option> 
                                          <option value="Poland">Poland</option> 
                                          <option value="Portugal">Portugal</option> 
                                          <option value="Puerto Rico">Puerto Rico</option> 
                                          <option value="Qatar">Qatar</option> 
                                          <option value="Reunion">Reunion</option> 
                                          <option value="Romania">Romania</option> 
                                          <option value="Russian Federation">Russian Federation</option> 
                                          <option value="Rwanda">Rwanda</option> 
                                          <option value="Saint Helena">Saint Helena</option> 
                                          <option value="Saint Kitts and Nevis">Saint Kitts and Nevis</option> 
                                          <option value="Saint Lucia">Saint Lucia</option> 
                                          <option value="Saint Pierre and Miquelon">Saint Pierre and Miquelon</option> 
                                          <option value="Saint Vincent and The Grenadines">Saint Vincent and The Grenadines</option> 
                                          <option value="Samoa">Samoa</option> 
                                          <option value="San Marino">San Marino</option> 
                                          <option value="Sao Tome and Principe">Sao Tome and Principe</option> 
                                          <option value="Saudi Arabia">Saudi Arabia</option> 
                                          <option value="Senegal">Senegal</option> 
                                          <option value="Serbia and Montenegro">Serbia and Montenegro</option> 
                                          <option value="Seychelles">Seychelles</option> 
                                          <option value="Sierra Leone">Sierra Leone</option> 
                                          <option value="Singapore">Singapore</option> 
                                          <option value="Slovakia">Slovakia</option> 
                                          <option value="Slovenia">Slovenia</option> 
                                          <option value="Solomon Islands">Solomon Islands</option> 
                                          <option value="Somalia">Somalia</option> 
                                          <option value="South Africa">South Africa</option> 
                                          <option value="South Georgia">South Georgia</option> 
                                          <option value="Spain">Spain</option> 
                                          <option value="Sri Lanka">Sri Lanka</option> 
                                          <option value="Sudan">Sudan</option> 
                                          <option value="Suriname">Suriname</option> 
                                          <option value="Svalbard and Jan Mayen">Svalbard and Jan Mayen</option> 
                                          <option value="Swaziland">Swaziland</option> 
                                          <option value="Sweden">Sweden</option> 
                                          <option value="Switzerland">Switzerland</option> 
                                          <option value="Syrian Arab Republic">Syrian Arab Republic</option> 
                                          <option value="Taiwan, Province of China">Taiwan, Province of China</option> 
                                          <option value="Tajikistan">Tajikistan</option> 
                                          <option value="Tanzania, United Republic of">Tanzania, United Republic of</option> 
                                          <option value="Thailand">Thailand</option> 
                                          <option value="Timor-leste">Timor-leste</option> 
                                          <option value="Togo">Togo</option> 
                                          <option value="Tokelau">Tokelau</option> 
                                          <option value="Tonga">Tonga</option> 
                                          <option value="Trinidad and Tobago">Trinidad and Tobago</option> 
                                          <option value="Tunisia">Tunisia</option> 
                                          <option value="Turkey">Turkey</option> 
                                          <option value="Turkmenistan">Turkmenistan</option> 
                                          <option value="Turks and Caicos Islands">Turks and Caicos Islands</option> 
                                          <option value="Tuvalu">Tuvalu</option> 
                                          <option value="Uganda">Uganda</option> 
                                          <option value="Ukraine">Ukraine</option> 
                                          <option value="United Arab Emirates">United Arab Emirates</option> 
                                          <option value="United Kingdom">United Kingdom</option> 
                                          <option value="United States">United States</option> 
                                          <option value="United States Minor Outlying Islands">United States Minor Outlying Islands</option> 
                                          <option value="Uruguay">Uruguay</option> 
                                          <option value="Uzbekistan">Uzbekistan</option> 
                                          <option value="Vanuatu">Vanuatu</option> 
                                          <option value="Venezuela">Venezuela</option> 
                                          <option value="Viet Nam">Viet Nam</option> 
                                          <option value="Virgin Islands, British">Virgin Islands, British</option> 
                                          <option value="Virgin Islands, U.S.">Virgin Islands, U.S.</option> 
                                          <option value="Wallis and Futuna">Wallis and Futuna</option> 
                                          <option value="Western Sahara">Western Sahara</option> 
                                          <option value="Yemen">Yemen</option> 
                                          <option value="Zambia">Zambia</option> 
                                          <option value="Zimbabwe">Zimbabwe</option>
                                      </select>
                                </div>-->
                                 <div class="form-group">
                                    <label for="inputPassword1" class="control-label">State</label>
                                    <input type="test" name="first_name8" class="form-control"  value="<?php echo $f['state'];?>" placeholder="Enter the State">
                                </div>
                                 <div class="form-group">
                                    <label for="inputPassword1" class="control-label">City</label>
                                    <input type="text" name="first_name9" value="<?php echo $f['city'];?>" class="form-control" id="inputPassword1" placeholder="Enter the City" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Zip Code</label>
                                    <input type="text" name="first_name10" value="<?php echo $f['zipcode'];?>" class="form-control" id="inputPassword1" placeholder="Enter the City" required>
                                </div>

                                 <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Password</label>
                                    <input type="text" name="first_name4" class="form-control"  value="<?php echo $f['password'];?>" placeholder="Enter the Password" >
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Date Of Birth</label>
                                    <input type="test" name="first_name12" value="<?php echo $f['dob'];?>" class="form-control" id="inputPassword1" placeholder="Enter the Date Of Birth (yyyy-mm-dd)" >
                                </div>

                                <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Gender</label>
                                    <select class="form-control" name="first_name13" id="exampleInputState">
                                        <option value="<?php echo $f['sex'];?>"><?php echo $f['sex'];?></option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select> 
                                </div>
                             
                              <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Co-Applicant Name</label>
                                   <input class="form-control" type="text" name="appli_name" id="appli_name" placeholder="Co-applicant Name" autocomplete="off" value="<?php echo $f['nom_name'];?>">
                            </div>
                                
                                
                                 <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Co-Applicant Relation</label>
                                        <select name="txtRelation" id="txtRelation" class="form-control" style="width:100%;">
                        			  <option value="<?php echo $f['nom_relation'];?>"><?php echo $f['nom_relation'];?></option>
                        			<option value="Husband">Husband</option>
                        			<option value="Wife">Wife</option>
                        			<option value="Father">Father</option>
                        			<option value="Mother">Mother</option>
                        			<option value="Brother">Brother</option>
                        			<option value="Sister">Sister</option>
                        			<option value="Cousin">Cousin</option>
                        			<option value="Uncle">Uncle</option>
                        			<option value="Aunt">Aunt</option>
                        			<option value="Son">Son</option>
                        			<option value="Daughter">Daughter</option>
                        			<option value="Father-in-law">Father-in-law</option>
                        			<option value="Mother-in-law">Mother-in-law</option>
                        			<option value="Brother-in-law">Brother-in-law</option>
                        			<option value="Sister-in-law">Sister-in-law</option>
                        			<option value="Partner">Partner</option>
                        			<option value="Proprietor">Proprietor</option>
                        
                        		</select>
                                  </div>
                                  
                                  <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Co-applicant DOB:</label>
                                   <input class="form-control" type="date" name="nom_dob" id="bdate" value="<?php echo $f['nom_dob'];?>" placeholder="Co-applicant DOB:" autocomplete="off">
                            </div>
                             
                             
                                   <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Issued</label>
                                    <div class="col-lg-10">
                                        <select class="form-control" name="issue" id="exampleInputState">
                                       
                                        <option value="YES"  <?php if($f['issued']=='YES'){ echo "selected";}?>>YES</option>
                                        <option value="NO" <?php if($f['issued']=='NO'){ echo "selected";}?>>NO</option>
 <option value="UPG" <?php if($f['issued']=='UPG'){ echo "selected";}?>>UPG</option>


                                      </select> 
                                        
                                    </div>
                                </div> -->

                                 <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Type</label>
                                    <div class="col-lg-10">
                                        <input type="test" name="product_type" value="<?php echo $f['product_type'];?>" class="form-control" id="inputPassword1" >
                                       
                                        
                                    </div>
                                </div> -->
                                
                                <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                        <input type="submit" class="btn btn-primary"  name="submit" value="Update">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
               <!-- <div class="col-lg-6">
                    <section class="panel">
                        <header class="panel-heading">
                            UPDATE BANK INFORMATION<span style="float:right;color:red;"><?php echo @$_GET['msg1'];?></span>
                        </header>
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post">
                          
                                <div class="form-group">
                                    <label for="inputEmail1" class=" control-label">Account Name</label>
                                    <input type="text" name="Account1" value="<?php echo $f['acc_name'];?>" class="form-control" placeholder="Enter the Account Name"  >
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Account Number</label>
                                    <input type="text" name="Account2" value="<?php echo $f['ac_no'];?>" class="form-control" id="inputPassword1" placeholder="Enter the Account Number" >
                                </div>
                              <div class="form-group">
                                    <label for="inputPassword1" class="control-label">Bank Name</label>
                                    <input type="text" name="Account3" value="<?php echo $f['bank_nm'];?>" class="form-control" placeholder="Enter the Bank Name" >
                                </div> 

                                <div class="form-group">
                                    <label for="inputEmail1" class="control-label">Branch Name</label>
                                    <input type="text" name="Account4" value="<?php echo $f['branch_nm'];?>" class="form-control" placeholder="Enter the Branch Name">
                                </div>
                                <div class="form-group">
                                    <label for="inputPassword1" class="control-label">
                                    Ifsc / Swift Code</label>
                                        <input type="text"name="Account5" value="<?php echo $f['swift_code'];?>" class="form-control" placeholder="Ifsc / Swift Code">
                                </div>


                               
                                <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                   <input type="submit" name="update" value="Update" class="btn btn-primary" >
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>-->
            </div>
            
            

            </div>
            <!--body wrapper end-->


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

</body>
</html>