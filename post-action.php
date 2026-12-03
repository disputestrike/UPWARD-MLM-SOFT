<?php
ob_start();
include("lib/config.php");
define("Currency",'INR');
$value1 = $_GET['action'];

if($value1!='')
{
$value = $_GET['action'];	
}
else
{
$value = $_POST['action'];
}
switch($value)
{

case "UserRegistration":			
_UserRegistration();
break;

case "NewUserRegistration":			
_NewUserRegistration();
break;

case "CustomerRegistration":			
_CustomerRegistration();
break;

case "Otpverification":			
_Otpverification();
break;

case "Poc_Registration":			
_PocRegistration();
break;

  
case "loginuser":
_LoginUserCode();
break;

case "pocloginuser":
_PocLoginUserCode();
break;


case "ForgotPassword":			
_ForgotPassword();
break;

case "ForgotPasswordPOC":			
_ForgotPasswordPOC();
break;

case "CheckUserEwalletBalance":
_CheckUserEwalletBalance();
break;

case "registrationwithEpin":       
_checkSponsorEpin();
break;

case "AddUser":
_AddUser();
break;

case "UpdateUser":
_UpdateUser();
break;

case "add_autoship":
_add_autoship();
break;

}

function _AddUser()
{

if(isset($_POST['name']) && isset($_POST['email'])  && isset($_POST['username']) && isset($_POST['password']) )
{
if( !empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['username']) && !empty($_POST['password']) )
{

				global $mxDb;
				$user_id = rand(00000,99999);
				$insert = array(
						'name'=>$_POST['name'],
						'user_id'=>$user_id,
						'username'=>$_POST['username'],
						'password'=>$_POST['password'],
						'email'=>$_POST['email'],
						'type'=>'sub_admin',
						'date'=>date('Y-m-d'),
						'add_date_time'=>date('Y-m-d H:i:s'),
						'country'       => $_POST['country']

				);
				
				 $reaas=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where country='".$_POST['country']."' "));
		  //  if($reaas>0){
		  //   	header("Location:cmsadmin/add-sub-admin.php?msg=Already exist this country admin"); 
		  //   	exit();
		  //  }

				if($mxDb->insert_record( 'admin', $insert ))
				{
					$privileage = $_POST['privileage'];

					foreach( $privileage as $privil)
					{

						$insert_array = array(

								'privilege_page'=>$privil,

								'date'=>date('Y-m-d'),

								'add_date_time'=>date('Y-m-d H:i:s'),

								'admin_id'=>$user_id

						           );
						$mxDb->insert_record( 'admin_privileges', $insert_array );

					}
					header("Location:cmsadmin/sub-admin-manage.php?msg=Add user successfully");
				}
				else{
					header("Location:cmsadmin/sub-admin-manage.php?msg=Failed record insertion");
				}
			}
			else
				header("Location:cmsadmin/add-sub-admin.php?msg=Please fill fields information");
		}
		else
			header("Location:cmsadmin/add-sub-admin.php?msg=Please fill fields information");

	}

function _UpdateUser()
{

		if(isset($_POST['name']) && isset($_POST['email'])  && isset($_POST['username']) && isset($_POST['password']) && isset($_POST['id']) )
		{
			if( !empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['username']) && !empty($_POST['password']) && !empty($_POST['id']) )
			{
				global $mxDb;
				$user_id = $_POST['id'];

	            $res=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='$user_id'"));
				$res1=$res['password'];
	            if($res1==$_POST['password'])
				{
					$update = array(
						'name'=>$_POST['name'],
						'username'=>$_POST['username'],
						'email'=>$_POST['email'],
						'country'       => $_POST['country']
				);
				}
				else
				{
				$update = array(
						'name'=>$_POST['name'],
						'username'=>$_POST['username'],
						'password'=>$_POST['password'],
						'email'=>$_POST['email'],
						'country'       => $_POST['country']
				);
				}
				
				// print_r( $update);die;
				$where = " user_id=".$user_id;
				if($mxDb->update_record( 'admin', $update, $where ))
				{
					$mxDb->delete_record('admin_privileges', "admin_id='".$user_id."'");
					$privileage = $_POST['privileage'];
					foreach( $privileage as $privil){
						$insert_array = array(
								'privilege_page'=>$privil,
								'date'=>date('Y-m-d'),
								'add_date_time'=>date('Y-m-d H:i:s'),
								'admin_id'=>$user_id
						);
						$mxDb->insert_record( 'admin_privileges', $insert_array );
					}
					header("Location:cmsadmin/sub-admin-manage.php?msg=Update User successfully!&res=1");
				}
				else{
					header("Location:cmsadmin/sub-admin-manage.php?msg=Failed record updateion!&res=1");
				}
			}
			else
				header("Location:cmsadmin/sub-admin-manage.php?msg=Please fill fields information!&res=0");
		}
		else
			header("Location:cmsadmin/sub-admin-manage.php?msg=Please fill fields information!&res=0");
	
}


function _PocRegistration(){
	global $mxDb;
	$sponsorid=$_POST['sponsorid'];
	$resultcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id = '$sponsorid'"));
	/*if($resultcount<1){
	    header("Location:cmsadmin/poc_registration.php?msg=Sponsor Id not exist");
	    exit();
	}*/
	$pocamount1 = '0';
	$pocamount = $_POST['poc_amount'];

	$walletamount = $pocamount1;
	$firstname=$_POST['firstname'];
	$username=$_POST['username'];
	$lastname=$_POST['lastname'];
	$email=$_POST['email'];
	$password=$_POST['password'];
    $t_code=$_POST['password'];
	$city=$_POST['city'];
    $address=$_POST['address'];
    $lendmark=$_POST['lendmark'];
    $phone=$_POST['phone'];
    $pincode=$_POST['zipcode'];
    $sex=$_POST['sex'];
    $country=$_POST['country'];
    $state=$_POST['state'];
    $stock_point=$_POST['stock_point'];
    //$country="India";
    $franchise_category=$_POST['franchise_category'];
     if($user_id=='123456' || $user_id=='')
			{
                $user_id=userid();
			}
		if($franchise_category=='Master Franchise')
            {
               $franchise_satus=1;
            }else{

               $franchise_satus=0; 
            }	
				
            $gst=$_POST['gst'];
            $date=date('Y-m-d');
            
            if($user_id!='')
            {
            $insert_array = array('ref_id'=>$sponsorid,'user_id'=>$user_id,'username'=>$username,'password'=>$password,'first_name'=>$firstname,'last_name'=>$lastname,'email'=>$email,'user_status'=>"0",'registration_date'=>$date,'t_code'=>$t_code,'telephone'=>$phone, 'address'=>$address,'city'=>$city,'sex'=>$sex,'state'=>$state,'zipcode'=>$pincode,'country'=>$country,'lendmark'=>$lendmark,'franchise_category'=>$franchise_category,'franchise_satus'=>$franchise_satus,'stock_point'=>$stock_point,'gst'=>$gst);
			if($mxDb->insert_record('poc_registration', $insert_array))
			{
			   $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
			   $date = date('Y-m-d');
			   $rand = mt_rand(10000,99999);
			   $invoice_no1 = $user_id.$rand;
    		   mysqli_query($GLOBALS["___mysqli_ston"], "insert into poc_e_wallet values(NULL,'$user_id','$walletamount','0')");
    		  // mysqli_query($GLOBALS["___mysqli_ston"], "insert into poc_order_wallet values(NULL,'$user_id','$walletamount','0')");
    		  // mysqli_query($GLOBALS["___mysqli_ston"], "insert into puc_credit_debit values(NULL,'$invoice_no1','$user_id','$walletamount','0','0','$user_id','Admin','$date','Poc Register','$pocamount1','$company_amount','Poc Register','$invoice_no','Poc Register','0','Poc Wallet',CURRENT_TIMESTAMP,'$urls')");
			
    		   mysqli_query($GLOBALS["___mysqli_ston"], "insert into poc_income_wallet values(NULL,'$user_id','0','0')");
    		 
    		   
			}
		}
	
if ($stock_point!='') {
	header("Location:cmsadmin/poc_registration.php?msg=Registration Successfully");
	exit;
}else{
	header("Location:cmsadmin/poc_registration.php?msg=Registration Successfully");
	exit;
}
	

}

/*User Login Code Starts here*/
function _PocLoginUserCode(){
    // echo "test";die;
	global $mxDb;
	 @$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['username']);
     @$password = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['password']);
       @$url=$_POST['url'];

       
     if($username!='' && $password!='' )
	 {
		if(strlen($username) && strlen($password))
        {
			 $query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			 $result=mysqli_fetch_array($query);
					if($num=mysqli_num_rows($query))
					{ 
						$user_id=$result['user_id'];
						$_SESSION['SD_User_Name']=$result['username'];
					
						$_SESSION['puc_user_id']=$user_id;

						/* store the visitor info in table code start here*/
						$guest_ip   = $_SERVER['REMOTE_ADDR'];
       					$fo=$result['first_name']." ".$result['last_name'];
						mysqli_query($GLOBALS["___mysqli_ston"], "insert into visitor values (NULL,'$user_id','".$result['username']."','$fo','$guest_ip',CURRENT_TIMESTAMP)");
						/* store the visitor info in table code ends here*/	

						if($url!='')
				         { 
				        		
				         ?>		
					 	<script type="text/javascript">
						 window.location.href='franchisepanel/index.php';

						</script>

				         <?php
				         exit();  
				         }
				         else
				         {
				         	?>
				        	<script type="text/javascript">
						 window.location.href='franchisepanel/index.php';

						</script> 	
				         <?php
				         exit();
				          }

					}
					else
					{
						header("location:franchisepanel/login.php?msg=wrong");
	       			}
	 		} 
	}
	
}
/*User Login Code Ends here*/



function _ForgotPasswordPOC(){

	global $mxDb;

	$strSubject = "Password Credential From Smart Shop";  

	if($_POST['email']!='')

	{

		$email=$_POST['email'];

		 $res=mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where email='$email'");

		 $res1=mysqli_num_rows($res);
		 if($res1 == '0')

        {
			  header("location:franchisepanel/forgotpoc.php?msg=Email not found in our database!");

		  }

			  else

					  {

          $res=mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where email='$email'");


		  $res1=mysqli_fetch_array($res);
          $pass=$res1['password'];
          $username=$res1['first_name'];
          $user_id=$res1['user_id'];
          $t_code=$res1['t_code'];

 $desc='Hello '.$username.' Your password is '.$pass.' and your transaction password is '.$t_code.' . Regards Renzglobal'; 
	     
header("location:franchisepanel/forgotpoc.php?msg=Password sent to your email id!");
}
}
else
{
header("location:franchisepanel/forgotpoc.php?msg=Unable to process try another time!");
}
}
/*Forgot Password Code Ends here */




/*User Login Code Starts here*/
function _LoginUserCode(){
	global $mxDb;
 	@$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['username']);
    @$password = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['password']);
    @$url=$_POST['url']; 
    @$type=$_POST['type'];
    @$product_id=$_POST['product_id']; 
    if(!isset($url) && $url == ''){
        $url = $_SESSION['url'];
    }
    if($username!='' && $password!='' ){
		if(strlen($username) && strlen($password)){
		   
		   $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id,username from user_registration where (email = '$username' || username='$username' || user_id='$username')"));
		    if($username == ($user['user_id'] || $user['username'])){
		    
			$query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			$result=mysqli_fetch_array($query);
			if($num=mysqli_num_rows($query)){ 
				$user_id=$result['user_id'];
				$_SESSION['SD_User_Name']=$result['username'];
				$_SESSION['fullname']=$result['first_name'].' '.$result['last_name'];
				$_SESSION['userpanel_user_id']=$user_id;
				$_SESSION['designation']=$result['designation'];
				/* store the visitor info in table code start here*/
				$guest_ip   = $_SERVER['REMOTE_ADDR'];
				$_SESSION['currency']='USD';
                $_SESSION['rates']=1;
                $_SESSION['login_time'] = time();
				$fo=$result['first_name']." ".$result['last_name'];
				
				  $totalcounts=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select product_id from cart_autoship where customer_id='$user_id'"));
					$_SESSION['autoship_cart']=$totalcounts;
					
					
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into visitor values (NULL,'$user_id','".$result['username']."','$fo','$guest_ip',CURRENT_TIMESTAMP)");
				/* store the visitor info in table code ends here*/	

				if($url!='' && $type=='2'){ ?>		
				<script type="text/javascript">
						window.location.href='cart.php';
					</script>
					<?php 	exit();  
				}else if($url!='' && $type=='3'){ ?>		
				<script type="text/javascript">
						window.location.href='product_details.php?id=<?=$product_id?>';
					</script>
					<?php 	exit();  
				}else{ 	?>
				    <script type="text/javascript">
						 //window.location.href='dashboard/dashboard.php';
						  window.location.href='dashboard/index.php';
					</script> 	
		         	<?php
				        exit();
				}
			}else{
				// header("location:login1.php?msg=wrong");
					header("location:dashboard/login.php?msg=wrong");
	       	}
	 	}else{ 
	 			$query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			$result=mysqli_fetch_array($query);
			if($num=mysqli_num_rows($query)){ 
				$user_id=$result['user_id'];
				$_SESSION['customer_name']=$result['username'];
				$_SESSION['fullname']=$result['first_name'].' '.$result['last_name'];
				$_SESSION['customerr_id']=$user_id;
                $_SESSION['guest']=='guest_purchase';
				//$_SESSION['designation']=$result['designation'];
				/* store the visitor info in table code start here*/
				$guest_ip   = $_SERVER['REMOTE_ADDR'];
				$_SESSION['currency']='USD';
                $_SESSION['rates']=1;
				$fo=$result['first_name']." ".$result['last_name'];
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into customer_visit values (NULL,'$user_id','".$result['username']."','$fo','$guest_ip',CURRENT_TIMESTAMP)");
				/* store the visitor info in table code ends here*/	

				if($url!='' && $type!='3'){  ?>
				
					<script type="text/javascript">
						window.location.href='./cart1.php';
					</script>
					<?php 	exit();  
				}else{ 	 ?>
				    <script type="text/javascript">
						 //window.location.href='dashboard/dashboard.php';
						  window.location.href='customer/index.php';
					</script> 	
		         	<?php
				        exit();
				}
			}else{
				// header("location:login1.php?msg=wrong");
					header("location:logout.php?msg=wrong");
	       	}
		}
		    
		    
		}
	 	
	}
	
}
/*User Login Code Ends here*/

/*Userid Generate Code Starts Here */
function userid(){
	$table_name='user_registration';
	$encypt1=uniqid(rand(1000000000,9999999999), true);
	$usid1=str_replace(".", "", $encypt1);
	$pre_userid = substr($usid1, 0,6);
	$checkid=mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from $table_name where user_id='$pre_userid'");
	if(mysqli_num_rows($checkid)>0){
		userid();
	}else
		return $pre_userid;
}
/*Userid Generate Code Ends Here */


/*Registration Spill Code Starts Here for finding the nomid */
function spill_id1s2($sponserid,$posi){
	global $nom_id;
	$query1="select * from user_registration where nom_id='$sponserid' and binary_pos='$posi'";
	$result1=mysqli_query($GLOBALS["___mysqli_ston"], $query1);
	$row=mysqli_fetch_array($result1);
	$rclid1=$row['user_id'];
//	echo $rclid1; die;
	if($rclid1!=""){
		spill_id1s2($rclid1,$posi);
	}else{
		$nom_id=$sponserid;
	}
	return $nom_id;
}

function mem_pos($ref_id123){
	$count_left_count=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from level_income_binary where income_id='$ref_id123' and leg='left'"));
	$count_right_count=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from level_income_binary where income_id='$ref_id123' and leg='right'"));
	// if both leg same 
	if($count_left_count==$count_right_count){
		$posi='left';
	}else{
		// find the weeker leg
		$min=min($count_left_count,$count_right_count);
		if($min==$count_left_count){
			$posi='left';
		}
		if($min==$count_right_count){
			$posi='right';
		}
	}
	return $posi;
}
/*Registration Spill Code Ends Here for finding the nomid */

		


/*User Registration Code Starts Here */
function _UserRegistration(){
    
    //print_r($_POST);die;

	global $mxDb;
	$date = date("Y-m-d");
	$term_cond 		=	$_POST['term_cond'];
	$firstname 		=	($_POST['firstname'])." ".($_POST['middle_name']);;
	$lastname 		=	($_POST['lastname']);
	$sponsorid 		=	$_POST['sponsorid'];
	$my_group       =	$_POST['my_group'];
	$middlename=strtoupper($_POST['middle_name']);
	if($sponsorid!=''){
		$sponsorid 	=	$sponsorid;
	}else{
		$sponsorid 	=	'123456';
	}
	$dob                =   $_POST['dob'];
	
	$_POST['group_type']=$_POST['binary_pos'];
	// 	if($_POST['group_type']!=''){
	// 	$_POST['group_type']=$_POST['group_type'];
	// }else{
	// 	$_POST['group_type']='1';
	// }
//echo $dateOfBirth = date_diff(date_create($dob), date_create('today'))->y;	die;
$enter_date=date('Y',strtotime($dob));
$check_date=date('Y',strtotime($date));

$adult_check=($check_date-$enter_date);
//echo $adult_check;die;

/*if ($adult_check<18)
{
	header("location:dashboard/register.php?msg=minimum age should be 18 year old");
		exit;
}*/

	$username 			=	($_POST['username']);
	$email 				=	$_POST['email'];
	$password 			=	$_POST['password'];
	$gtb_wallet_address	=	$_POST['gtb_wallet_address'];
	
	$country            =    $_POST['country'];
// 	$amtsasas 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from country where name='$country'"));
// 	$country_name            =    $amtsasas['iso'];
    $country = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $country);
    $query = "SELECT * FROM country WHERE name='$country'";
    $amtsasas = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], $query));
    $country_name           =    $amtsasas['iso'];
	
    $state 				=	$_POST['state'];
	$city 				=	$_POST['city'];
    $address 			=	$_POST['address'];
    
     $business_name			=	$_POST['business_name'];
     $business_type			=	$_POST['business_type'];
     $business_no			=	$_POST['business_no'];
    
    $pincode 			=	$_POST['pincode'];
    $phone 				=	$_POST['phone'];
    
    $country_fr 			=	$_POST['country_fr'];
    $state_fr 				=	$_POST['state_fr'];
    $city_fr 			=	$_POST['city_fr'];
    $puc 			=	$_POST['puc'];
    
     $father_name 				=	strtoupper($_POST['father_name']);
     $sex 				=	strtoupper($_POST['gender']);
    $binary_pos 		=	$_POST['binary_pos'];
    $placementid 			=	$_POST['placementid'];
	$nom_id123 			=	$_POST['placementid'];
	$ent 				=	$_POST['ent'];
	$platform 			=	$_POST['platform'];
	$passport 			=	$_POST['passport'];
	//$dob 				=	$_POST['year']."-".$_POST['month']."-".$_POST['day'];
	
	$amts 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='$platform'"));
	$amount 			=	$amts['amount'];

	$group_type         =   $_POST['group_type'];
	$rank 				=	'Affiliate';
    $tran 				=	$_POST['transaction_pwd'];
    
    $acctype 				=	$_POST['acctype'];
    $relation 				=	$_POST['txtRelation'];
    $nomdob 				=	$_POST['nom_dob'];
    $appli_name 				=	$_POST['appli_name'];
    
	//$results 			=	mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid') and user_status='0') and (category='$my_group' or category='Both')");
	$results 			=	mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	$row_ref 			=	mysqli_fetch_assoc($results);
	
    $ref_id 			=	$row_ref['user_id'];	
	$ref_username 		=	$row_ref['username'];	
	$ref_pos 			=	$row_ref['binary_pos'];
    $ref_id123 			=	$ref_id;


/*$phonecheck=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE telephone='$phone'"));
if($phonecheck>0)
{
   header("location:dashboard/register.php?msg=You can not use this mobile number to registration!");
   exit;
}*/

/*$mailcheck=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE email='$email'"));
if($mailcheck>0)
{
   header("location:dashboard/register.php?msg=You can not use this email id to registration!");
   exit;
}*/

$panno=$_POST['id_no'];

$userCaptcha = $_POST["captcha"];
    
// Get the correct answer from the session
$correctAnswer = $_SESSION['captcha_answer'];

if ($userCaptcha != $correctAnswer) {
    
    header("location:dashboard/register-1.php?msg=CAPTCHA is incorrect. Please try again!");exit;
}


 $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$placementid' || username='$placementid')");
    $row_refing=mysqli_fetch_array($resultings);
    $nom_id1=$row_refing['user_id'];
$unamecheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$username' || username='$username')"));
if($unamecheck>0)
{
   header("location:dashboard/register-1.php?msg=Entered Username Already Exist!");exit;
}

$uemailcheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (email='$email')"));
if($uemailcheck>0)
{
   header("location:dashboard/register-1.php?msg=Entered Email Already Exist!");exit;
}

$phoneNoCheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (telephone='$phone')"));
if($phoneNoCheck>0)
{
   header("location:dashboard/register-1.php?msg=Entered Phone No Already Exist!");exit;
}

if($panno!='')
{
    $panNoCheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (id_no='$panno')"));
    if($panNoCheck>0)
    {
       header("location:dashboard/register-1.php?msg=Entered SSN No Already Exist!");exit;
    }
}



	if ($binary_pos!='Auto Placement' && $binary_pos!='') {
		$binary_pos =	$binary_pos;
	}else{
	    $binary_pos =	mem_pos($ref_id123);
	}
	
	if($nom_id123!=''){
    	$nom_id123 	= 	spill_id1s2($nom_id123,$binary_pos);
    }else{
    	$nom_id123 	= 	spill_id1s2($ref_id123,$binary_pos);
    }
    
    $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$nom_id123' || username='$nom_id123'))");
    $row_refing = mysqli_fetch_array($resultings);
    $nom_id1 	= $row_refing['user_id'];
    $nom_id 	= $nom_id1;
   
	$_SESSION['firstname']		=	$firstname;
    $_SESSION['lastname']		=	$lastname;
	$_SESSION['sponsorid']		=	$ref_id123;
	$_SESSION['username']		=	$username;
	$_SESSION['ent']			=	$ent;
	$_SESSION['user_id']        = userid();
	$_SESSION['new_user_id']    = userid();
	$_SESSION['email']			=	$email;
    $_SESSION['father_name']	=	$father_name;
    $_SESSION['sex']	        =	$sex;
	$_SESSION['password']		=	$password;
	$_SESSION['binary_pos']		=	$binary_pos;
	$_SESSION['country']		=	$country;
	$_SESSION['state']			=	$state;
	$_SESSION['city']			=	$city;
	$_SESSION['address']		=	$address;
	$_SESSION['phone']			=	$phone;
    $_SESSION['group_type']     =   $group_type;
	$_SESSION['lamount']		=	$amount;
 	$_SESSION['platform']		=	$platform;
	$_SESSION['nomid']			=	$nom_id;
	$_SESSION['transaction_pwd']=	$password;
    $_SESSION['term_cond']		=	$term_cond;
	$_SESSION['position']		=	$posi;
    $_SESSION['passport']		=	$passport;
    $_SESSION['dob']			=	$dob;
    //$_SESSION['sex']			=	$_POST['sex'];
    $_SESSION['id_no']			=	strtoupper($_POST['id_no']);
    $_SESSION['pincode']		=	$pincode;
    $_SESSION['ranks']			=	$rank;
    $_SESSION['gtb_wallet_address']=	$gtb_wallet_address;    
    $_SESSION['ref_username']	=	$ref_username;
    $_SESSION['my_group']	    = $my_group;
    
    $_SESSION['country_fr']=$country_fr;
    $_SESSION['state_fr']=$state_fr;    
    $_SESSION['city_fr']=$city_fr;
    $_SESSION['puc']=$puc;
    $_SESSION['acctype']=$acctype;
    $_SESSION['txtRelation']=$relation;
    $_SESSION['nom_dob']=$nomdob;
    $_SESSION['appli_name']=$appli_name;
     $_SESSION['business_name']=$business_name;
     $_SESSION['business_type']=$bbusiness_type;
     $_SESSION['business_no']=$business_no;
    

    
	//$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0') and (category='$my_group' or category='Both')");
	
	$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	
	//echo $resos ;
	
	$resos1=mysqli_num_rows($resos);
	if($resos1 == '0'){
		header("location:dashboard/register-1.php?msg=Sponsor not available");
	}else{
	    
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
		    
		    $user_id=$country_name.userid();
    		if($user_id=='123456' || $user_id==''){
      			$user_id=$country_name.userid();
    		}else{
    			$_SESSION['user_id']=$user_id;
    		}
    		
		    $_SESSION['user_id']=$user_id;
            $_SESSION['username']=$username;
	    
		if($user_id!=''){
		    
		    /*------------------------=================================Register=====================================-------------------------------*/
		    	$insert_array = array(
					'user_id'			=>	$_SESSION['user_id'],
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$_SESSION['sponsorid'],
					'nom_id'			=>	$nom_id,
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'		=>	$binary_pos,
					'country'		=>	$country,
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Free User',
					'user_rank_name'	=>	'Free User',
					'rank_name'	        =>	'affiliate',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'], 
				    'country'			=>	$_SESSION['country'], 
				    'state'			=>	$_SESSION['state'], 
				    'city'			=>	$_SESSION['city'], 
					'telephone'			=>	$_SESSION['phone'], 
					'address'			=>	$_SESSION['address'], 
				// 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
                    'business_name'		=>	$_SESSION['business_name'], 
                    'business_type'		=>	$_SESSION['business_type'], 
                    'business_no'		=>	$_SESSION['business_no'], 
					'sex'				=>	$_SESSION['sex'], 
					'dob'				=>	$_SESSION['dob'],
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'middle_name' 		=>	$middlename,
					'reg_from'          =>  'website',
					'group_type'        =>  $_SESSION['group_type'],
					'registration_datetyme' =>  date("Y-m-d H:i:s"),
					'acc_type'=>$acctype,
					'nom_relation'=>$relation,
					'nom_dob'=>$nomdob,
					'nom_name'=>$appli_name,
					
					'ref_leg'           =>  $resultings1

			);
// 			echo '<pre>'; print_r($insert_array);die;

			if($mxDb->insert_record('user_registration', $insert_array)){
		
		    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into register_e_wallet values(NULL,'$user_id','0','0')");
			
		    	$group=$_SESSION['group_type'];

	            $resultings=0;
                $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."' and user_id!='".$_SESSION['user_id']."'"));
                $resultings1=$resultings+1;
                $leg=$resultings1;
                $user_id = $_SESSION['user_id'];
				$nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$binary_pos'");
				$l1++;
				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type from user_registration where user_id='$nom123' ");
				$fetchnompos1=mysqli_fetch_array($selectnompos1);
				$nom123=$fetchnompos1['ref_id'];
				$leg=$fetchnompos1['ref_leg'];
				$group=$fetchnompos1['group_type'];
				}
				}
				
            $nom=$nom_id;
            $pos=$binary_pos;
	        $l = 1;
				while($nom!='cmp'){
					if($nom!='cmp'){
						mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', status=0, level='$l'");
						$l++;
						$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos, nom_id from user_registration where user_id='$nom' ");
						$fetchnompos=	mysqli_fetch_array($selectnompos);
						$pos 		=	$fetchnompos['binary_pos'];
						$nom 		=	$fetchnompos['nom_id'];
					}
				}
				
				 if($_SESSION['user_id'])
				{
                    $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='$sponsorid'")); 
                }
                
                
                $refdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select email,first_name,last_name from user_registration where user_id='".$_SESSION['sponsorid']."'"));
                
                $refemail = $refdata['email'];
                
/****************** NEW DISTRIBUTOR WELCOME LETTER MAIL ***********************/
				 
				 require 'mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                       $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                     $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'Welcome to UPWARD!';
                    $mail->Body    = '<!DOCTYPE html>
                    <html>
                      <head>
                        <title>NEW DISTRIBUTOR WELCOME LETTER</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    <img src="https://upwardint.com/webAssets/img/logo.png" style="margin:0 0 20px 0;width:150px;height:auto" class="CToWUd">
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <p>Dear '.$_SESSION['firstname']." ".$_SESSION['lastname'].',</p>
                           
                            <p>Welcome to UPWARD! Exciting times ahead as you embark on your journey with us.</p>
                        </td>
                      </tr>
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                    	<p style="line-height:1.5em">
                    		Upward Biotechnology International<br>
                    		<a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a> <br>
                    	</p>
                    	<h2>Account Information:</h2>
                    	
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Distributor ID:  '.$_SESSION['user_id'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Username: '.$_SESSION['username'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Your Password is : '.$password.' [Change on First Login] </h3>
                    </center>	
                    </td>	
                    </tr>
                    
                    <tr>
                    	<p>Log in <a href="https://www.upwardint.com/dashboard/login.php" style="display:inline-block;padding:5px 10px;background-color:#FF0000;color:#fff;text-decoration:none;border-radius:5px;">here</a>
                    	using the provided details. <span>Don&#39;t forget to update your password on your first login if necessary.</spam></p>

                    	<h4>Next Steps:</h4>
                    	
                    	<p>1. Explore Your Dashboard: Get familiar with your distributor dashboard for tools and resources. </p>
                    	<p>2. Training Materials: Boost your product knowledge and sales skills with our training materials. </p>
                    	<p>3. Connect with Your Upline: Reach out to your upline for support and team introductions. </p>
                    <p>4. Stay Informed: Watch your inbox for UPWARD updates, promotions, and announcements. </p>
                    	<p>5. Ordering Products: When ready, activate your account and place orders at our online <a href="https://www.upwardint.com/products.php?type=guest"> store</a> or contact support@upwardint.com. </p>
                    	<br>
                    	<p>Questions? Need help? Email support@upwardint.com. We&#39;re here for you! </p>
                    </td>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Cheers to your UPWARD journey!<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved Upward Biotechnology International, LLC</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                    //ref mail
                    
                    //Create a new PHPMailer instance
                    $mail1 = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail1->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail1->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail1->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail1->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail1->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail1->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                     $mail1->Username = "upwardint.com";
                    
                    //Password to use for SMTP authentication
                     $mail1->Password = "11wVnZwNtm8K5esU";
                    
                    $mail1->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail1->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail1->addAddress($refemail, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail1->addReplyTo($refemail, 'Upward International');
                    
                    $mail1->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail1->isHTML(true);                                  // Set email format to HTML
                    $mail1->Subject = 'Exciting News - Your Team is Growing!';
                    $mail1->Body    = '<!DOCTYPE html>
                    
                    <html>
                      <head>
                        <title>NEW Brand Partner SIGN UP UNDER YOU – UPLINE AND SPONSOR</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    
                    <img src="https://upwardint.com/webAssets/img/logo.png" style="margin:0 0 20px 0;width:150px;height:auto" class="CToWUd">
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <h4>We Appreciate Your Business!</h4>
                            
                            <p>Dear '.$refdata['first_name']." ".$refdata['last_name'].',</p>
                           
                            <p>Great news! A new Brand Partner has joined your team, and we&#39;re thrilled about the growth.</p>
                        </td>
                      </tr>
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                
                    	<h2>New IBO Information:</h2>
                    	
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Full Name: '.$_SESSION['firstname']." ".$_SESSION['lastname'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Email:  '.$_SESSION['email'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Phone: '.$_SESSION['phone'].' </h3>
                    	
                    </center>	
                    </td>	
                    </tr>
                    
                    <tr>
                    	<p>Your leadership is making a difference. If you need assistance, reach out to us at support@upwardint.com.</p>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Congratulations on this milestone!<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved Upward Biotechnology International, LLC</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail1->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                    $mail1->send();
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
                    }
                    
/********* WHEN NEW Brand Partner SIGN UP UNDER YOU – UPLINE AND SPONSOR MAIL ****************/

             

                    
                  

	/*Inserting Record of BV in manage bv table for all upliners code ends here*/
    // $plan_nameing=$_SESSION['platform'];
    
	//commission_of_referal($_SESSION['sponsorid'],$user_id,$_SESSION['lamount'],$invoice_no,$plan_nameing);
	$_SESSION['userpanel_user_id']=$_SESSION['user_id'];
	$un=$_SESSION['user_id'];

    $pw=$_SESSION['password'];

    $refid=$_SESSION['sponsorid'];
    
    unset($_SESSION['mobile_otp']);
    unset($_SESSION['captcha_answer']);
    
    header("Location:dashboard/thankyou.php?user_id=$un&password=$pw&sponid=$refid");
	exit;

	 /*------------------------=================================Register=====================================-------------------------------*/	    
		    
			}
		    
		    
		    
		    
            header("location:dashboard/registration-payment.php");
			exit;
		    
		}else{
                header("Location:dashboard/register-1.php?msg=Unable to register now");
                 exit;
		}
	}

	
}


/*New User Registration Code Starts Here */
function _NewUserRegistration(){
    
    //print_r($_POST);die;

	global $mxDb;
	$date = date("Y-m-d");
	$term_cond 		=	$_POST['term_cond'];
	$firstname 		=	strtoupper($_POST['firstname'])." ".strtoupper($_POST['middle_name']);;
	$lastname 		=	strtoupper($_POST['lastname']);
	$sponsorid 		=	$_POST['sponsorid'];
	$my_group       =	$_POST['my_group'];
	$middlename=strtoupper($_POST['middle_name']);
	if($sponsorid!=''){
		$sponsorid 	=	$sponsorid;
	}else{
		$sponsorid 	=	'123456';
	}
	$dob                =   $_POST['dob'];
	
	$_POST['group_type']=$_POST['binary_pos'];
	// 	if($_POST['group_type']!=''){
	// 	$_POST['group_type']=$_POST['group_type'];
	// }else{
	// 	$_POST['group_type']='1';
	// }
	
$enter_date=date('Y',strtotime($dob));
$check_date=date('Y',strtotime($date));

$adult_check=($check_date-$enter_date);
// echo $adult_check;die;

/*if ($adult_check<18)
{
	header("location:dashboard/register.php?msg=minimum age should be 18 year old");
		exit;
}*/

	$username 			=	strtoupper($_POST['username']);
	$email 				=	$_POST['email'];
	$password 			=	$_POST['password'];
	$gtb_wallet_address	=	$_POST['gtb_wallet_address'];
	
	$country            =    $_POST['country'];
	$amtsasas 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from country where name='$country'"));
	$country_name            =    $amtsasas['iso'];
    $state 				=	$_POST['state'];
	$city 				=	$_POST['city'];
	$zipcode 				=	$_POST['zipcode'];
    $address 			=	$_POST['address'];
    
     $business_name			=	$_POST['business_name'];
     $business_type			=	$_POST['business_type'];
     $business_no			=	$_POST['business_no'];
    
    $pincode 			=	$_POST['pincode'];
    $phone 				=	$_POST['phone'];
    
    $country_fr 			=	$_POST['country_fr'];
    $state_fr 				=	$_POST['state_fr'];
    $city_fr 			=	$_POST['city_fr'];
    $puc 			=	$_POST['puc'];
    
     $father_name 				=	strtoupper($_POST['father_name']);
     $sex 				=	strtoupper($_POST['gender']);
    $binary_pos 		=	$_POST['binary_pos'];
    $placementid 			=	$_POST['placementid'];
	$nom_id123 			=	$_POST['placementid'];
	$ent 				=	$_POST['ent'];
	$platform 			=	$_POST['platform'];
	$passport 			=	$_POST['passport'];
	//$dob 				=	$_POST['year']."-".$_POST['month']."-".$_POST['day'];
	
	$amts 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='$platform'"));
	$amount 			=	$amts['amount'];

	$group_type         =   $_POST['group_type'];
	$rank 				=	'Affiliate';
    $tran 				=	$_POST['transaction_pwd'];
    
    $acctype 				=	$_POST['acctype'];
    $relation 				=	$_POST['txtRelation'];
    $nomdob 				=	$_POST['nom_dob'];
    $appli_name 				=	$_POST['appli_name'];
    
	//$results 			=	mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid') and user_status='0') and (category='$my_group' or category='Both')");
	$results 			=	mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	$row_ref 			=	mysqli_fetch_assoc($results);
	
    $ref_id 			=	$row_ref['user_id'];	
	$ref_username 		=	$row_ref['username'];	
	$ref_pos 			=	$row_ref['binary_pos'];
    $ref_id123 			=	$ref_id;


$panno=$_POST['id_no'];


 $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$placementid' || username='$placementid')");
    $row_refing=mysqli_fetch_array($resultings);
    $nom_id1=$row_refing['user_id'];
$unamecheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$username' || username='$username')"));
if($unamecheck>0)
{
   header("location:dashboard/binary-tree.php?msg=Username Already Exist!");exit;
}
 
	if ($binary_pos!='Auto Placement' && $binary_pos!='') {
		$binary_pos =	$binary_pos;
	}else{
	    $binary_pos =	mem_pos($ref_id123);
	}
	
	if($nom_id123!=''){
    	$nom_id123 	= 	spill_id1s2($nom_id123,$binary_pos);
    }else{
    	$nom_id123 	= 	spill_id1s2($ref_id123,$binary_pos);
    }
    
    $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$nom_id123' || username='$nom_id123'))");
    $row_refing = mysqli_fetch_array($resultings);
    $nom_id1 	= $row_refing['user_id'];
    $nom_id 	= $nom_id1;
   
	$firstname		=	$firstname;
    $lastname		=	$lastname;
	$sponsorid	=	$ref_id123;
	$username		=	$username;
	$ent			=	$ent;
	$user_id       = userid();
	$new_user_id   = userid();
	$email			=	$email;
    $father_name	=	$father_name;
    $sex        =	$sex;
	$password	=	$password;
	$binary_pos	=	$binary_pos;
	//$country	=	$country;
	$state		=	$state;
	$city		=	$city;
	$zipcode	=	$zipcode;
	$address	=	$address;
	$phone		=	$phone;
    $group_type     =   $group_type;
	$lamount	=	$amount;
 	$platform	=	$platform;
	$nomid		=	$nom_id;
	$transaction_pwd =	$password;
    $term_cond	=	$term_cond;
	$position	=	$posi;
    $passport	=	$passport;
    $dob			=	$dob;
    //$_SESSION['sex']			=	$_POST['sex'];
    $id_no			=	strtoupper($_POST['id_no']);
    $pincode		=	$pincode;
    $ranks			=	$rank;
    $gtb_wallet_address=	$gtb_wallet_address;    
    $ref_username	=	$ref_username;
    $my_group    = $my_group;
    
    $country_fr=$country_fr;
    $state_fr=$state_fr;    
    $city_fr=$city_fr;
    $puc=$puc;
    $acctype=$acctype;
    $txtRelation=$relation;
    $nom_dob=$nomdob;
    $appli_name=$appli_name;
     $business_name=$business_name;
     $business_type=$bbusiness_type;
     $business_no=$business_no;
    

    
	//$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0') and (category='$my_group' or category='Both')");
	
	$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	
	//echo $resos ;
	
	$resos1=mysqli_num_rows($resos);
	if($resos1 == '0'){
		header("location:dashboard/binary-tree.php?msg=Sponsor not available");
	}else{
	    
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='$sponsorid'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
		    
		    $user_id=$country_name.userid();
    		if($user_id=='123456' || $user_id==''){
      			$user_id=$country_name.userid();
    		}else{
    			$user_id=$user_id;
    		}
    		$country            =    $_POST['country'];
		   // $_SESSION['user_id']=$user_id;
         // $_SESSION['username']=$username;
	    
		if($user_id!=''){
		    
		    /*------------------------=================================Register=====================================-------------------------------*/
                        $insert_array = array(
                        'user_id'			=>	$user_id,
                        'dob'				=>	$dob, 
                        'zipcode'			=>	$pincode, 
                        'ref_id'			=>	$sponsorid,
                        'nom_id'			=>	$nom_id,
                        'username'			=>	$username,
                        'password'			=>	$password,
                        'first_name'		=>	$firstname,
                        'last_name'			=>	$lastname,
                        'email'				=>	$email,
                        'binary_pos'		=>	$binary_pos,
                        'country'	     	=>	$country,
                        'admin_status'		=>	"0",
                        'user_status'		=>	"0",
                        'registration_date'	=>	$date,
                        'designation'		=>	'Free User',
                        'user_rank_name'	=>	'Free User',
                        'rank_name'	        =>	'affiliate',
                        't_code'			=>	$transaction_pwd, 
                        'father_name'		=>	$father_name, 
                        'sex'				=>	$sex, 
                        'country'			=>	$country, 
                        'state'		    	=>	$state, 
                        'city'		    	=>	$city, 
                        'zipcode'           =>  $zipcode,
                        'telephone'			=>	$phone, 
                        'address'			=>	$address, 
                        // 	'user_plan'			=>	$platform, 
                        'id_card'			=>	'NRIC', 
                        'id_no'				=>	$id_no, 
                        'business_name'		=>	$business_name, 
                        'business_type'		=>	$business_type, 
                        'business_no'		=>	$business_no, 
                        'sex'				=>	$sex, 
                        'dob'				=>	$dob,
                        'gtb_wallet_address'=>	$gtb_wallet_address,
                        'ref_count' 		=>	$numcount1,
                        'middle_name' 		=>	$middlename,
                        'reg_from'          =>  'website',
                        'group_type'        =>  $group_type,
                        'registration_datetyme' =>  date("Y-m-d H:i:s"),
                        'acc_type'=>$acctype,
                        'nom_relation'=>$relation,
                        'nom_dob'=>$nomdob,
                        'nom_name'=>$appli_name,
                        
                        'ref_leg'           =>  $resultings1

			);
		//	echo '<pre>'; print_r($insert_array);die;

			if($mxDb->insert_record('user_registration', $insert_array)){
		
		    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into register_e_wallet values(NULL,'$user_id','0','0')");
			
		    	$group=$group_type;

	            $resultings=0;
                $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='$sponsorid' and user_id!='$user_id'"));
                $resultings1=$resultings+1;
                $leg=$resultings1;
                $user_id = $user_id;
				$nom123=$sponsorid;
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$binary_pos'");
				$l1++;
				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type from user_registration where user_id='$nom123' ");
				$fetchnompos1=mysqli_fetch_array($selectnompos1);
				$nom123=$fetchnompos1['ref_id'];
				$leg=$fetchnompos1['ref_leg'];
				$group=$fetchnompos1['group_type'];
				}
				}
				
            $nom=$nom_id;
            $pos=$binary_pos;
	        $l = 1;
				while($nom!='cmp'){
					if($nom!='cmp'){
						mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', status=0, level='$l'");
						$l++;
						$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos, nom_id from user_registration where user_id='$nom' ");
						$fetchnompos=	mysqli_fetch_array($selectnompos);
						$pos 		=	$fetchnompos['binary_pos'];
						$nom 		=	$fetchnompos['nom_id'];
					}
				}
				
				
	 $refdata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select email,first_name,last_name from user_registration where user_id='".$sponsorid."'"));
     $refemail = $refdata['email'];
                
/****************** NEW DISTRIBUTOR WELCOME LETTER MAIL ***********************/
				 
				 require 'mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                       $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                     $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'Welcome to UPWARD!';
                    $mail->Body    = '<!DOCTYPE html>
                    <html>
                      <head>
                        <title>NEW DISTRIBUTOR WELCOME LETTER</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    <img src="https://upwardint.com/webAssets/img/logo.png" style="margin:0 0 20px 0;width:150px;height:auto" class="CToWUd">
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <p>Dear '.$firstname." ".$lastname.',</p>
                           
                            <p>Welcome to UPWARD! Exciting times ahead as you embark on your journey with us.</p>
                        </td>
                      </tr>
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                    	<p style="line-height:1.5em">
                    		Upward Biotechnology International<br>
                    		<a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a> <br>
                    	</p>
                    	<h2>Account Information:</h2>
                    	
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Distributor ID:  '.$user_id.' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Username: '.$username.' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Your Password is : '.$password.' [Change on First Login] </h3>
                    </center>	
                    </td>	
                    </tr>
                    
                    <tr>
                    	<p>Log in <a href="https://www.upwardint.com/dashboard/login.php" style="display:inline-block;padding:5px 10px;background-color:#FF0000;color:#fff;text-decoration:none;border-radius:5px;">here</a>
                    	using the provided details. <span>Don&#39;t forget to update your password on your first login if necessary.</spam></p>

                    	<h4>Next Steps:</h4>
                    	
                    	<p>1. Explore Your Dashboard: Get familiar with your distributor dashboard for tools and resources. </p>
                    	<p>2. Training Materials: Boost your product knowledge and sales skills with our training materials. </p>
                    	<p>3. Connect with Your Upline: Reach out to your upline for support and team introductions. </p>
                    <p>4. Stay Informed: Watch your inbox for UPWARD updates, promotions, and announcements. </p>
                    	<p>5. Ordering Products: When ready, activate your account and place orders at our online <a href="https://www.upwardint.com/products.php?type=guest"> store</a> or contact support@upwardint.com. </p>
                    	<br>
                    	<p>Questions? Need help? Email support@upwardint.com. We&#39;re here for you! </p>
                    </td>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Cheers to your UPWARD journey!<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved Upward Biotechnology International, LLC</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                    //ref mail
                    
                    //Create a new PHPMailer instance
                    $mail1 = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail1->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail1->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail1->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail1->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail1->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail1->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                     $mail1->Username = "upwardint.com";
                    
                    //Password to use for SMTP authentication
                     $mail1->Password = "11wVnZwNtm8K5esU";
                    
                    $mail1->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail1->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail1->addAddress($refemail, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail1->addReplyTo($refemail, 'Upward International');
                    
                    $mail1->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail1->isHTML(true);                                  // Set email format to HTML
                    $mail1->Subject = 'Exciting News - Your Team is Growing!';
                    $mail1->Body    = '<!DOCTYPE html>
                    
                    <html>
                      <head>
                        <title>NEW Brand Partner SIGN UP UNDER YOU – UPLINE AND SPONSOR</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    
                    <img src="https://upwardint.com/webAssets/img/logo.png" style="margin:0 0 20px 0;width:150px;height:auto" class="CToWUd">
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <h4>We Appreciate Your Business!</h4>
                            
                            <p>Dear '.$refdata['first_name']." ".$refdata['last_name'].',</p>
                           
                            <p>Great news! A new Brand Partner has joined your team, and we&#39;re thrilled about the growth.</p>
                        </td>
                      </tr>
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                
                    	<h2>New IBO Information:</h2>
                    	
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Full Name: '.$firstname." ".$lastname.' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Email:  '.$email.' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Phone: '.$phone.' </h3>
                    	
                    </center>	
                    </td>	
                    </tr>
                    
                    <tr>
                    	<p>Your leadership is making a difference. If you need assistance, reach out to us at support@upwardint.com.</p>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Congratulations on this milestone!<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved Upward Biotechnology International, LLC</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail1->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                    $mail1->send();
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
                    }
                    
/********* WHEN NEW Brand Partner SIGN UP UNDER YOU – UPLINE AND SPONSOR MAIL ****************/
			


    header("Location:dashboard/binary-tree.php?id=$nom_id");
	exit;

	 /*------------------------=================================Register=====================================-------------------------------*/	    
		    
			}
		    
		    
		    
		    
          //  header("location:dashboard/registration-payment.php");
		//	exit;
		    
		}else{
                header("Location:dashboard/binary-tree.php?msg=Unable to register now");
                 exit;
		}
	}

	
}

/*============================Customer Registration================================*/

function _CustomerRegistration(){
    
    // print_r($_POST);die;

	global $mxDb;
	$date = date("Y-m-d");
	$term_cond 		=	$_POST['term_cond'];
	$firstname 		=	($_POST['firstname']);
	$lastname 		=	($_POST['lastname']);
	$sponsorid 		=	$_POST['sponsorid'];
	$my_group       =	$_POST['my_group'];
	
	
		if($sponsorid!=''){
		$sponsorid 	=	$sponsorid;
        	}else{
        		$sponsorid 	=	'123456';
        	}
	

	$dob                =   $_POST['dob'];
	
	$_POST['group_type']=$_POST['binary_pos'];

$enter_date=date('Y',strtotime($dob));
$check_date=date('Y',strtotime($date));

$adult_check=($check_date-$enter_date);


	$username 			=	($_POST['username']);
	$email 				=	$_POST['email'];
	$password 			=	$_POST['password'];
	$gtb_wallet_address	=	$_POST['gtb_wallet_address'];
	
	$country            =    $_POST['country'];
// 	$amtsasas 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from country where name='$country'"));
// 	$country_name           =    $amtsasas['iso'];
	
	$country = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $country);
    $query = "SELECT * FROM country WHERE name='$country'";
    $amtsasas = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], $query));
    $country_name           =    $amtsasas['iso'];
    
    $state 				=	$_POST['state'];
	$city 				=	$_POST['city'];
    $address 			=	$_POST['address'];
    
      $business_name			=	$_POST['business_name'];
     $business_type			=	$_POST['business_type'];
     $business_no			=	$_POST['business_no'];
    
    
    $pincode 			=	$_POST['pincode'];
    $phone 				=	$_POST['phone'];
    
    $country_fr 			=	$_POST['country_fr'];
    $state_fr 				=	$_POST['state_fr'];
    $city_fr 			=	$_POST['city_fr'];
    $puc 			=	$_POST['puc'];
    
     $father_name 				=	strtoupper($_POST['father_name']);
     $sex 				=	strtoupper($_POST['gender']);
    $binary_pos 		=	$_POST['binary_pos'];
    $placementid 			=	$_POST['placementid'];
	$nom_id123 			=	$_POST['placementid'];
	$ent 				=	$_POST['ent'];
	$platform 			=	$_POST['platform'];
	$passport 			=	$_POST['passport'];
	//$dob 				=	$_POST['year']."-".$_POST['month']."-".$_POST['day'];
	

	$group_type         =   $_POST['group_type'];
	$rank 				=	'Affiliate';
    $tran 				=	$_POST['transaction_pwd'];
    $acc_type 				=	$_POST['acctype'];


$panno=$_POST['id_no'];


$userCaptcha = $_POST["captcha"];
    
// Get the correct answer from the session
$correctAnswer = $_SESSION['captcha_answer'];

if ($userCaptcha != $correctAnswer) {
    
    header("location:dashboard/register-2.php?msg=CAPTCHA is incorrect. Please try again!");exit;
}

$unamecheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM guest_registration WHERE (user_id='$username' || username='$username')"));
if($unamecheck>0)
{
   header("location:dashboard/register-2.php?msg=Username Already Exist!");exit;
}
 
    $resultingsw = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid'))");
    $row_refingw = mysqli_fetch_array($resultingsw);
    $sponsorid 	= $row_refingw['user_id'];
    
    // $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM guest_registration WHERE ((user_id='$nom_id123' || username='$nom_id123'))");
    // $row_refing = mysqli_fetch_array($resultings);
    // $nom_id1 	= $row_refing['user_id'];
    // $nom_id 	= $nom_id1;
   
	$_SESSION['firstname']		=	$firstname;
    $_SESSION['lastname']		=	$lastname;
	$_SESSION['sponsorid']		=	$sponsorid;
	$_SESSION['username']		=	$username;
	$_SESSION['ent']			=	$ent;
	$_SESSION['user_id']        = userid();
	$_SESSION['new_user_id']    = userid();
	$_SESSION['email']			=	$email;
    $_SESSION['father_name']	=	$father_name;
    $_SESSION['sex']	        =	$sex;
	$_SESSION['password']		=	$password;
	$_SESSION['binary_pos']		=	$binary_pos;
	$_SESSION['country']		=	$country;
	$_SESSION['state']			=	$state;
	$_SESSION['city']			=	$city;
	$_SESSION['address']		=	$address;
	$_SESSION['phone']			=	$phone;
    $_SESSION['group_type']     =   $group_type;
	$_SESSION['lamount']		=	$amount;
 	$_SESSION['platform']		=	$platform;
	$_SESSION['nomid']			=	$sponsorid;
	$_SESSION['transaction_pwd']=	$password;
    $_SESSION['term_cond']		=	$term_cond;
	$_SESSION['position']		=	$posi;
    $_SESSION['passport']		=	$passport;
    $_SESSION['dob']			=	$dob;
    //$_SESSION['sex']			=	$_POST['sex'];
    $_SESSION['id_no']			=	strtoupper($_POST['id_no']);
    $_SESSION['pincode']		=	$pincode;
    $_SESSION['ranks']			=	$rank;
    $_SESSION['gtb_wallet_address']=	$gtb_wallet_address;    
    $_SESSION['ref_username']	=	$ref_username;
    $_SESSION['my_group']	    = $my_group;
    
    $_SESSION['country_fr']=$country_fr;
    $_SESSION['state_fr']=$state_fr;    
    $_SESSION['city_fr']=$city_fr;
    $_SESSION['puc']=$puc;
     $_SESSION['acctype']=$acc_type;
         $_SESSION['business_name']=$business_name;
     $_SESSION['business_type']=$business_type;
     $_SESSION['business_no']=$business_no;

	    
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM guest_registration WHERE ref_id='$nom_id'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
		    
		    $user_id=$country_name.userid();
    		if($user_id=='123456' || $user_id==''){
      			$user_id=$country_name.userid();
    		}else{
    			$_SESSION['user_id']=$user_id;
    		}
    		
		    $_SESSION['user_id']=$user_id;
            $_SESSION['username']=$username;
	    
		if($user_id!=''){
		    
		    /*------------------------=================================Register=====================================-------------------------------*/
		    	$insert_array = array(
					'user_id'			=>	$_SESSION['user_id'],
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$sponsorid,
					'nom_id'			=>	$sponsorid,
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'		=>	$binary_pos,
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Free User',
					'user_rank_name'	=>	'Free User',
					'rank_name'	        =>	'affiliate',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'], 
					'country'			=>	$_SESSION['country'], 
					'state'			=>	$_SESSION['state'],
					'city'			=>	$_SESSION['city'],
					'telephone'			=>	$_SESSION['phone'], 
					'address'			=>	$_SESSION['address'], 
				// 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
					'business_name'		=>	$_SESSION['business_name'], 
                    'business_type'		=>	$_SESSION['business_type'], 
                    'business_no'		=>	$_SESSION['business_no'], 
					'sex'				=>	$_SESSION['sex'], 
					'dob'				=>	$_SESSION['dob'],
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'reg_from'          =>  'website',
					'group_type'        =>  $_SESSION['group_type'],
					'registration_datetyme' =>  date("Y-m-d H:i:s"),
					'acc_type'              =>$acc_type,
					
					'ref_leg'           =>  $resultings1

			);
// 			echo '<pre>'; print_r($insert_array);die;

			if($mxDb->insert_record('guest_registration', $insert_array)){
		
		    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
		    	
		    		mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_e_wallet values(NULL,'$user_id','0','0')");
		    	
		    /*	mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into register_e_wallet values(NULL,'$user_id','0','0')");
			*/
			
			if($_SESSION['user_id'])
				{
                    $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='$sponsorid'")); 
                }
				 
				 require 'mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                       $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                     $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'Welcome to UPWARD!';
                    $mail->Body    = '<!DOCTYPE html>
                    <html>
                      <head>
                        <title>NEW DISTRIBUTOR WELCOME LETTER</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                 
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                  
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <p>Dear '.$_SESSION['firstname']." ".$_SESSION['lastname'].',</p>
                           
                            <p>Welcome to UPWARD! Exciting times ahead as you embark on your journey with us.</p>
                        </td>
                      </tr>
                    <tr>
                    <td colspan="2">
                  
                    	
                    	<p style="line-height:1.5em">
                    		Upward Biotechnology International<br>
                    		<a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a> <br>
                    	</p>
                    	<h2>Account Information:</h2>
                    	
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Distributor ID:  '.$_SESSION['user_id'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Username: '.$_SESSION['username'].' </h3>
                    	<h3 style="line-height:1.5em;font-weight: bold;"> Your Password is : '.$password.' [Change on First Login] </h3>
                  
                    </td>	
                    </tr>
                    
                    <tr>
                    	<p>Log in <a href="https://www.upwardint.com/dashboard/login.php" style="display:inline-block;padding:5px 10px;background-color:#FF0000;color:#fff;text-decoration:none;border-radius:5px;">here</a>
                    	using the provided details. <span>Don&#39;t forget to update your password on your first login if necessary.</spam></p>

                    	<h4>Next Steps:</h4>
                    	
                    	<p>1. Explore Your Dashboard: Get familiar with your distributor dashboard for tools and resources. </p>
                    	<p>2. Training Materials: Boost your product knowledge and sales skills with our training materials. </p>
                    	<p>3. Connect with Your Upline: Reach out to your upline for support and team introductions. </p>
                    <p>4. Stay Informed: Watch your inbox for UPWARD updates, promotions, and announcements. </p>
                    	<p>5. Ordering Products: When ready, activate your account and place orders at our online <a href="https://www.upwardint.com/products.php?type=guest"> store</a> or contact support@upwardint.com. </p>
                    	<br>
                    	<p>Questions? Need help? Email support@upwardint.com. We&#39;re here for you! </p>
                    </td>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                   
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Cheers to your UPWARD journey!<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved Upward Biotechnology International, LLC</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                   
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>
                    
                  ';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
                    }


	/*Inserting Record of BV in manage bv table for all upliners code ends here*/
    // $plan_nameing=$_SESSION['platform'];
    
	//commission_of_referal($_SESSION['sponsorid'],$user_id,$_SESSION['lamount'],$invoice_no,$plan_nameing);
	$_SESSION['userpanel_user_id']=$_SESSION['user_id'];
	$un=$_SESSION['user_id'];

    $pw=$_SESSION['password'];

    $refid=$_SESSION['sponsorid'];
    
    unset($_SESSION['mobile_otp']);
    unset($_SESSION['captcha_answer']);
    
    header("Location:dashboard/customer_thanks.php?cust_id=$un&password=$pw&sponid=$refid");
	exit;

	 /*------------------------=================================Register=====================================-------------------------------*/	    
		    
			}
		    
		    
		    
		    
            header("location:dashboard/registration-payment.php");
			exit;
		    
		}else{
                header("Location:dashboard/register-2.php?msg=Unable to register now");
                 exit;
		}
	

	
}

/*=======================================End Customer Registration=====================================*/


/*Payment and user register Code starts here*/

function _Otpverification(){
    	global $mxDb;
    $otp=$_POST['otp'];
    
    if($otp==$_SESSION['mobile_otp']){
        
        
		if($_SESSION['user_id']!='' && $_SESSION['sponsorid']!='' && $_SESSION['username']!='' && $_SESSION['nomid']!='' && $_SESSION['group_type']!=''){
		    
			$numcount1=0;
		    $numcount=0;
	        $numcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='".$_SESSION['sponsorid']."'"));
	        $numcount1=$numcount+1;
	        
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
	        
	        $user_id=$_SESSION['user_id'];
	        $nom_id=$_SESSION['nomid'];
	        $date=date("Y-m-d");
	        $binary_pos=$_SESSION['binary_pos'];

			$insert_array = array(
					'user_id'			=>	$_SESSION['user_id'],
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$_SESSION['sponsorid'],
					'nom_id'			=>	$nom_id,
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'		=>	$binary_pos,
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Free User',
					'user_rank_name'	=>	'Free User',
					'rank_name'	        =>	'affiliate',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'], 
					//'city'			=>	$_SESSION['city'], 
					'telephone'			=>	$_SESSION['phone'], 
					//'address'			=>	$_SESSION['address'], 
				// 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
					//'sex'				=>	$_SESSION['sex'], 
					//'dob'				=>	$_SESSION['dob'],
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'reg_from'          =>  'website',
					'group_type'        =>  $_SESSION['group_type'],
					'registration_datetyme' =>  date("Y-m-d H:i:s"),
					
					'ref_leg'           =>  $resultings1

			);

			if($mxDb->insert_record('user_registration', $insert_array)){
			//	echo $otp; echo "<br>"; echo $_SESSION['user_id']; echo "<br>"; echo $_SESSION['sponsorid']; echo "<br>"; echo $_SESSION['username']; echo "<br>"; echo $_SESSION['nomid']; echo "<br>"; echo $_SESSION['binary_pos']; die;
			
		    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

		    	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
			
		    	$group=$_SESSION['group_type'];

	            $resultings=0;
                $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."' and user_id!='".$_SESSION['user_id']."'"));
                $resultings1=$resultings+1;
                $leg=$resultings1;
                $user_id = $_SESSION['user_id'];
				$nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$group'");
				$l1++;
				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type from user_registration where user_id='$nom123' ");
				$fetchnompos1=mysqli_fetch_array($selectnompos1);
				$nom123=$fetchnompos1['ref_id'];
				$leg=$fetchnompos1['ref_leg'];
				$group=$fetchnompos1['group_type'];
				}
				}
				
            $nom=$nom_id;
            $pos=$binary_pos;
	        $l = 1;
				while($nom!='cmp'){
					if($nom!='cmp'){
						mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', status=0, level='$l'");
						$l++;
						$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos, nom_id from user_registration where user_id='$nom' ");
						$fetchnompos=	mysqli_fetch_array($selectnompos);
						$pos 		=	$fetchnompos['binary_pos'];
						$nom 		=	$fetchnompos['nom_id'];
					}
				}


	/*Inserting Record of BV in manage bv table for all upliners code ends here*/
    // $plan_nameing=$_SESSION['platform'];
    
	//commission_of_referal($_SESSION['sponsorid'],$user_id,$_SESSION['lamount'],$invoice_no,$plan_nameing);
	$_SESSION['userpanel_user_id']=$_SESSION['user_id'];
	$un=$_SESSION['user_id'];

    $pw=$_SESSION['password'];

    $refid=$_SESSION['sponsorid'];
    
    unset($_SESSION['mobile_otp']);
    
    header("Location:dashboard/thankyou.php?user_id=$un&password=$pw&sponid=$refid");
	exit;

    }else{
                	header("Location:dashboard/register.php?msg=Unable to register now");
                	exit;
			 }
			
		}else{
                header("Location:dashboard/register.php?msg=Unable to register now");
                exit;
		}  
		
    }else{
                header("Location:dashboard/verify-otp.php?msg1=INVALID OTP");
                exit; 
    }	
    
}

/*Payment and user register Code ends here*/


/*Payment and user register Code starts here*/

function  _CheckUserEwalletBalance(){
	global $mxDb;
	$date=date("Y-m-d");
	$payment_type=$_POST['payment_method'];print_r("<br/>");
	$username = $_POST['pay_username'];print_r("<br/>");
    $t_password = $_POST['pay_password'];print_r("<br/>");
    $total_amount = $_SESSION['lamount'];print_r("<br/>");
    $ewallet_a_table=0;
    $payok=0;
   
	if($payment_type=='E Wallet')
	{
		$ewallet_table='register_e_wallet'; 
		$ewallet_table1='Activation Wallet';
		 $ewallet_a_table=0;
	}
	else
	{
		$ewallet_table='final_e_wallet'; 
		$ewallet_table1='Withdrawal Wallet';
		$ewallet_a_table=0;
	}
	
    $condition1 = " where (username='".$username."' || user_id='".$username."')";
	$args_sponsor1 = $mxDb->get_information('user_registration', 'user_id', $condition1, true, 'assoc');
	$paid_id1=$args_sponsor1['user_id'];
	if($paid_id1)
		{
		if( ($username != '' && $t_password != '') && ($payment_type!='') )
		{
		$condition = " where user_id='".$paid_id1."' and password='".$t_password."'";
		$args_sponsor = $mxDb->get_information('user_registration', 'user_id', $condition, true, 'assoc');
	   	$paid_id=$args_sponsor['user_id'];
		if(isset($args_sponsor['user_id']) ){
		    
			$wallet_amount = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from $ewallet_table where user_id='$paid_id'"));
			$cut_wallet=$wallet_amount['amount'];
			
		    $wall1=$total_amount;

		    	if($cut_wallet>=$total_amount)
		    	{
		    	    
		    //	mysqli_query($GLOBALS["___mysqli_ston"],"update $ewallet_table set amount=(amount-$wall1) where user_id='".$paid_id."'");
		    	$payok=1;
		        }
		        else
		        {
		        	$payok=0;
		        	header("location:dashboard/ewallet-payment.php?msg=Insufficient fund in your Activation wallet");
		        	exit;
		        }

		   	if($payok>0)
			{
		
		        $user_id=$_SESSION['new_user_id'];
			    $_SESSION['newuserid']=$user_id;


		if($user_id!='' && $_SESSION['sponsorid']!='' && $_SESSION['nomid']!='' && $_SESSION['username']!='')
		{
		    
		    
		   // echo 'Frenchise '.$_SESSION['puc']; echo "<br>"; echo 'Package '.$_SESSION['platform']; echo "<br>"; echo 'userid '.$user_id;  echo "<br>"; echo 'Sponsorid '.$_SESSION['sponsorid']; echo "<br>"; echo 'Nomid '.$_SESSION['nomid']; echo "<br>"; echo 'Username '.$_SESSION['username']; die;
				
			$numcount1=0;
		    $numcount=0;
	        $numcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='".$_SESSION['sponsorid']."'"));
	        $numcount1=$numcount+1;
	        
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
            $leg=$resultings1;
            
            $group=$_SESSION['group_type'];
            $my_group=$_SESSION['my_group'];
			
				$insert_array = array(
					'user_id'			=>	$_SESSION['new_user_id'],
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$_SESSION['sponsorid'],
					'nom_id'			=>	$_SESSION['nomid'],
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'		=>	$_SESSION['binary_pos'],
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Paid Member',
					'user_rank_name'	=>	'Paid Member',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'],
					'state'			    =>	$_SESSION['state'], 
					'country'			=>	$_SESSION['country'], 
					'city'			    =>	$_SESSION['city'], 
					'telephone'			=>	$_SESSION['phone'], 
					'address'			=>	$_SESSION['address'], 
				 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
					'sex'				=>	$_SESSION['sex'], 
					'dob'				=>	$_SESSION['dob'],
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'reg_from'          =>  'website',
					'group_type'        =>  $_SESSION['group_type'],
					'registration_datetyme' =>  date("Y-m-d H:i:s"),
					'ref_leg'           =>  $resultings1
                );
			
			
			if($mxDb->insert_record('user_registration', $insert_array))
			{
			    
		        $nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
    				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$group', `category`='$my_group'");
    				$l1++;
    				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type,category from user_registration where user_id='$nom123' ");
    				$fetchnompos1=mysqli_fetch_array($selectnompos1);
    				$nom123=$fetchnompos1['ref_id'];
    				$leg=$fetchnompos1['ref_leg'];
    				$group=$fetchnompos1['group_type'];
    			
    				if($nom123==''){
					    break;
					}
					
				}
			}
		
		
		
		$nom=$_SESSION['nomid'];
        $pos=$_SESSION['binary_pos'];
        
	    $l = 1;
		while($nom!='cmp'){
			if($nom!='cmp'){
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', category='$my_group', status=0, level='$l'");
				$l++;
				$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos,nom_id,category from user_registration where user_id='$nom' ");
				$fetchnompos=	mysqli_fetch_array($selectnompos);
				$pos 		=	$fetchnompos['binary_pos'];
				$nom 		=	$fetchnompos['nom_id'];
				
				if($nom==''){
				    break;
				}
			}
		}
		
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
	
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into register_e_wallet values(NULL,'$user_id','0','0')");
	
	}

	
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    $puc=$_SESSION['puc'];
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$user_id."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_SESSION['platform']."'"));
    $pv=$comm['pb'];
    $category=$comm['category'];
   
    $rand = rand(000001,900000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));

	$lfid="LJ".$user_id.$rand;
    $invoice_no=$rand;
    
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `amount_diff`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`,`puc`) VALUES (NULL, '$user_id', '".$_SESSION['platform']."', '$total_amount', '$total_amount', '$ewallet_table1', '$t_password', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$user_id."','".$cure['ref_id']."','$pv','$pv','$category','$puc')");
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$user_id','0','$total_amount','0','$user_id','$user_id','$start','Package Purchase','$category','Package Purchase by $user_id ','Package Purchase $user_id','$rand','Package Purchase by $user_id','0','$ewallet_table1','$urls')");

    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Paid Member',designation='Paid Member',activation_date='$start' where user_id='$user_id'");
   
    $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user_id'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$user_level','$pv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pv','0')");
    } 
    
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$pv) where user_id='$user_id'");

    $package=$_SESSION['platform'];

    if($package==5){
         mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('$user_id','1','MANAGER','5','$date','0')");
        
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='1',`rank_name`='MANAGER',`rank_slab`='5' where user_id='$user_id'");
    }
    
    
    commission_of_personal($user_id,$pv,$invoice_no,$package);
    
    level_commission($user_id,$pv,$invoice_no,$package);
    
    
    //shipping details
    
    $name           =   $_SESSION['firstname'];
    $lastname       =   $_SESSION['lastname'];
    $line1          =   $_SESSION['address'];
    $line2          =   $_SESSION['address'];
    $email          =   $_SESSION['email'];
    $mobile         =   $_SESSION['phone'];
    $state          =   $_SESSION['state'];
    $city           =   $_SESSION['city'];
    $pin            =   $_SESSION['pincode'];
    $Landmark       =   $_SESSION['address'];

    $name_billing   =   $_SESSION['firstname'];
    $last_nameb     =   $_SESSION['lastname'];
    $emailb         =   $_SESSION['email'];
    $mobileb        =   $_SESSION['phone'];
    $lin1b          =    $_SESSION['address'];
    $lin2b          =   $_SESSION['address'];
    $landmarkb      =   $_SESSION['address'];
    $stateb         =   $_SESSION['state'];
    $cityb          =   $_SESSION['city'];
    $pincodeb       =   $_SESSION['pincode'];
    
    $country       =   $_SESSION['country'];
    
    $countryb       =   $_SESSION['country'];
    
    $session_id     =   session_id();
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address_package (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$_SESSION['platform']."','','$user_id','".$lfid."','1')");
    
			    $_SESSION['userpanel_user_id']=$user_id;
			    
			  //  header('location:package_purchase_invoice.php?inv='.$lfid);
   
				header("Location:dashboard/index.php");
			  
		       }
		       else
		       {
		           			     
		       	header("Location:dashboard/register-1.php?msg=Unable to register now");
                exit;

		       }

				}
				else{
				header("Location:dashboard/ewallet-payment.php?msg=Insufficient fund in ewallet or Activation wallet");
				}
				}
				else{
				header("Location:dashboard/ewallet-payment.php?msg=Your username or password is incorrect");
				}
				}
				else{
					header("Location:dashboard/ewallet-payment.php?msg=Please fill the details");
			    }

}
else
{
header("Location:dashboard/ewallet-payment.php?msg=Your Sponsor Id Not Match");
}
}

/*Payment and user register Code ends here*/

function  _checkSponsorEpin(){

global $mxDb;
	
	 $date=date('y-m-d');
	 
	        $payment_type=$_POST['payment_method'];
            $pincodes = trim($_POST['pin']);
            $total_amount = $_SESSION['lamount'];
            
            if($payment_type=='Pin')
            {
                $ewallet_table='pins'; 
                $ewallet_table1='E Pin';
                $ewallet_a_table=0;
            }
                
                $user_id=$_SESSION['new_user_id'];
			    $_SESSION['newuserid']=$user_id;
            
                if($user_id!='' && $_SESSION['sponsorid']!='' && $_SESSION['nomid']!='' && $_SESSION['username']!=''){
                
                    $condition = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pins where pin_no='".$pincodes."' and amount='".$total_amount."' and status='0' "));
                    if($condition>0){
                        
                        $pp=mysqli_query($GLOBALS["___mysqli_ston"], "update pins set status='1',used_by='".$_SESSION['user_id']."',t_date='$date' where pin_no='$pincodes'");
                        
			$numcount1=0;
		    $numcount=0;
	        $numcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='".$_SESSION['sponsorid']."'"));
	        $numcount1=$numcount+1;
	        
	        $resultings=0;
            $resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."'"));
            $resultings1=$resultings+1;
            $_SESSION['leg']=$resultings1;
            $leg=$resultings1;
            
            $group=$_SESSION['group_type'];
            $my_group=$_SESSION['my_group'];
			
				$insert_array = array(
					'user_id'			=>	$_SESSION['new_user_id'],
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$_SESSION['sponsorid'],
					'nom_id'			=>	$_SESSION['nomid'],
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'		=>	$_SESSION['binary_pos'],
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Paid Member',
					'user_rank_name'	=>	'Paid Member',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'],
					'state'			    =>	$_SESSION['state'], 
					'country'			=>	$_SESSION['country'], 
					'city'			    =>	$_SESSION['city'], 
					'telephone'			=>	$_SESSION['phone'], 
					'address'			=>	$_SESSION['address'], 
				 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
					'sex'				=>	$_SESSION['sex'], 
					'dob'				=>	$_SESSION['dob'],
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'reg_from'          =>  'website',
					'group_type'        =>  $_SESSION['group_type'],
					'registration_datetyme' =>  date("Y-m-d H:i:s"),
					'ref_leg'           =>  $resultings1
                );
			
			
			if($mxDb->insert_record('user_registration', $insert_array))
			{
			    
		        $nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
    				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$group', `category`='$my_group'");
    				$l1++;
    				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type,category from user_registration where user_id='$nom123' ");
    				$fetchnompos1=mysqli_fetch_array($selectnompos1);
    				$nom123=$fetchnompos1['ref_id'];
    				$leg=$fetchnompos1['ref_leg'];
    				$group=$fetchnompos1['group_type'];
    			
    				if($nom123==''){
					    break;
					}
					
				}
			}
		
		
		
		$nom=$_SESSION['nomid'];
        $pos=$_SESSION['binary_pos'];
        
	    $l = 1;
		while($nom!='cmp'){
			if($nom!='cmp'){
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', category='$my_group', status=0, level='$l'");
				$l++;
				$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos,nom_id,category from user_registration where user_id='$nom' ");
				$fetchnompos=	mysqli_fetch_array($selectnompos);
				$pos 		=	$fetchnompos['binary_pos'];
				$nom 		=	$fetchnompos['nom_id'];
				
				if($nom==''){
				    break;
				}
			}
		}
		
			mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'$user_id','0','0')");

	mysqli_query($GLOBALS["___mysqli_ston"], "insert into shopping_e_wallet values(NULL,'$user_id','0','0')");
	
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into register_e_wallet values(NULL,'$user_id','0','0')");
	
	}

	
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    $puc=$_SESSION['puc'];
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$user_id."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_SESSION['platform']."'"));
    $pv=$comm['pb'];
    $category=$comm['category'];
   
    $rand = rand(000001,900000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));

	$lfid="LJ".$user_id.$rand;
    $invoice_no=$rand;
    
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `amount_diff`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`,`puc`) VALUES (NULL, '$user_id', '".$_SESSION['platform']."', '$total_amount', '$total_amount', '$ewallet_table1', '$pincodes', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$user_id."','".$cure['ref_id']."','$pv','$pv','$category','$puc')");
   // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$user_id','0','$total_amount','0','$user_id','$user_id','$start','Package Purchase','$category','Package Purchase by $user_id ','Package Purchase $user_id','$rand','Package Purchase by $user_id','0','$ewallet_table1','$urls')");

    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Paid Member',designation='Paid Member',activation_date='$start' where user_id='$user_id'");
   
    $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user_id'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$user_level','$pv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pv','0')");
    } 
    
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$pv) where user_id='$user_id'");

    $package=$_SESSION['platform'];

    if($package==5){
         mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('$user_id','1','MANAGER','5','$date','0')");
        
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='1',`rank_name`='MANAGER',`rank_slab`='5' where user_id='$user_id'");
    }
    
    
    commission_of_personal($user_id,$pv,$invoice_no,$package);
    
    level_commission($user_id,$pv,$invoice_no,$package);
    
    
    //shipping details
    
    $name           =   $_SESSION['firstname'];
    $lastname       =   $_SESSION['lastname'];
    $line1          =   $_SESSION['address'];
    $line2          =   $_SESSION['address'];
    $email          =   $_SESSION['email'];
    $mobile         =   $_SESSION['phone'];
    $state          =   $_SESSION['state'];
    $city           =   $_SESSION['city'];
    $pin            =   $_SESSION['pincode'];
    $Landmark       =   $_SESSION['address'];

    $name_billing   =   $_SESSION['firstname'];
    $last_nameb     =   $_SESSION['lastname'];
    $emailb         =   $_SESSION['email'];
    $mobileb        =   $_SESSION['phone'];
    $lin1b          =    $_SESSION['address'];
    $lin2b          =   $_SESSION['address'];
    $landmarkb      =   $_SESSION['address'];
    $stateb         =   $_SESSION['state'];
    $cityb          =   $_SESSION['city'];
    $pincodeb       =   $_SESSION['pincode'];
    
    $country       =   $_SESSION['country'];
    
    $countryb       =   $_SESSION['country'];
    
    $session_id     =   session_id();
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address_package (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$_SESSION['platform']."','','$user_id','".$lfid."','1')");
    
			    $_SESSION['userpanel_user_id']=$user_id;
			    
			  //  header('location:package_purchase_invoice.php?inv='.$lfid);
   
				header("Location:dashboard/index.php");
			  
                    }else{
			    
			           	header('location:dashboard/pin.php?msg=Please enter a valid Epin!!!');
                         exit();
                       }
        
                
                }else{
			    
			           	header("Location:dashboard/register-1.php?msg=Unable to register now");
                        exit;
                     }
                        
    }

function _ForgotPassword(){
	global $mxDb;
	$strSubject = "Password Credential From Smart Shop. Ltd";  
	if($_POST['user_id']!=''){
		


		// $email=$_POST['email'];
		$user_id=$_POST['user_id'];
		$contact=$_POST['contact'];
		$dob=$_POST['dob'];


		$res=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$user_id'");
		$res1=mysqli_num_rows($res);
		if($res1 == '0'){
			header("location:dashboard/forgot.php?msg=Invalid Data");

		}else{
          	$res=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$user_id'");
			$res1=mysqli_fetch_array($res);
          	$email=$res1['email'];
          	$pass=$res1['password'];
          	$username=$res1['first_name'];
          	$user_id=$res1['user_id'];
          	$t_code=$res1['t_code'];
		    $contact=$res1['telephone'];

            $recipient=$res1['telephone'];
            
   /*  $message=urlencode("Your password of log id ".$username." is ".$pass.". SUCCESS PTH MARKETING PVT LTD");
     $curl11=curl_init();
     curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=2d712c9e2f4f353c218751eeeea05a&message=$message&senderId=SUCPTH&routeId=1&mobileNos=$recipient&smsContentType=english");
    
     curl_exec($curl11);
     curl_close($curl11);*/
  
            //$message=urlencode("Hello ".$username." Your password is ".$pass."  . Regards Success path Marketing Pvt. Ltd."); 
                  
			header("location:dashboard/forgot.php?msg=Password sent to your phone no!");
		}
	}else{
		header("location:dashboard/forgot.php?msg=Unable to process try another time!");
	}
}
/*Forgot Password Code Ends here */



/*Generate Invoice Number format code starts here*/
function _generateInvoiceNo(){
	global $mxDb;
	$rand = mt_rand(100000000000000,99999999999999999);
	$condition = " where invoice_no='".$rand."'";
	$args_invoice = $mxDb->get_information('lifejacket_subscription','invoice_no',$condition,true,'assoc');
	if(isset($args_invoice['invoice_no'])){
		if($args_invoice['invoice_no'] == $rand)
			_generateInvoiceNo();
		else
			return $rand;
	}else
		return $rand;
}
/*Generate Invoice Number format code ends here*/


/* Sponsor Commission Code Starts Here*/
function commission_of_referal($ref,$useridss,$amount,$invoice_no,$packages){
	$date=date('Y-m-d');
	//$commpac=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from lifejacket_subscription where user_id='".$ref."' order by id desc limit 0,1"));
	//$commpac1=$commpac['package'];

	$comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$packages."'"));
	$spc=$comm['sponsor_commission'];
	$withdrawal_commission=$spc*$amount/100;
	$rwallet=$withdrawal_commission;
	if($withdrawal_commission!='' && $withdrawal_commission!=0){		
    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");

    /*	mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','$rwalletss','$ref',
    	'$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD 
    	$rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','E Wallet',CURRENT_TIMESTAMP,'$urls')");*/
    	
    		mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','$rwalletss','$ref',
    	'$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD 
    	$rwallet For Package','Referral Income','$invoice_no','Referral Income','0','E Wallet',CURRENT_TIMESTAMP,'$urls')");
   	}

}
/* Sponsor Commission Code Ends Here*/

/* Personal Sales Income */

   function commission_of_personal($useridss,$amount,$invoice_no,$package)
  {
    	$date=date('Y-m-d');
    	
    	$spc=10;
    	
    	$withdrawal_commission=$amount*$spc/100;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$useridss."'");
    	
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$useridss','$withdrawal_commission','0','0','0','$useridss','$useridss','$date','Personal Sales Income','Earn Personal Sales Income from $useridss for $amount Package','$amount','$spc','$invoice_no','$package','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
    
       	}
  }
  
  /* Level Commission Code Starts Here*/
      
   function level_commission($useridss,$amount,$invoice_no,$package)
  {
	$date=date('Y-m-d');

	$quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=5");
	while($quta1=mysqli_fetch_array($quta))
	{
		$income_id=$quta1['income_id'];
		$level=$quta1['level'];
		
		//$ref_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id,rank,ref_id from user_registration where user_id='$income_id'"));
	
    	$der=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select package from lifejacket_subscription where user_id='$income_id' order by id desc limit 1"));
        $current_pack=$der['package'];
        
        $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sponsor_commission from status_maintenance where id='$current_pack'"));
        $direct_per=$comm['sponsor_commission'];
      
        if($level==1){
            
           $spc=$direct_per; 
           
        }else if($level==2){
            
            $spc=5; 

         }else if($level==3 && $current_pack>=2){
                    
            $spc=5; 
                    
         }else if($level==4 && $current_pack>=3){
                    
            $spc=5;
                    
         }else if($level==5 && $current_pack>=4){
                    
            $spc=5;
            
         }else{
            
            $spc=0;
         }
		
    	$withdrawal_commission=$amount*$spc/100;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0 && $current_pack>0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
    	
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Level Income','$current_pack','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
    
       	}
       	
      }
       
	}
	
	function _add_autoship()
	{
    	global $mxDb;
    	$pocamount1 = '0';
     
        if($_POST['action'] == "add_autoship"){
           
            $product_id = $_POST['product_id'];
            $user_id = $_POST['user_id'];
            $qty = $_POST['qty_autoship'];
            
            if($user_id!='')
            {
                $unamecheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM autoships WHERE (user_id='$username' and product_id='$product_id')"));
                if($unamecheck>0)
                {
                   header("location:shop.php?msg= Already Exist!");exit;
                }
                $insert_array = array('user_id'=>$user_id,'product_id'=>$product_id,'qty'=>$qty);
        		if($mxDb->insert_record('autoships', $insert_array))
        		{
        		    header("Location:shop.php");exit;
        		}
        	}
        }
	
    // if ($stock_point!='') {
    // 	header("Location:cmsadmin/poc_registration.php?msg=Registration Successfully");
    // 	exit;
    // }else{
    // 	header("Location:cmsadmin/poc_registration.php?msg=Registration Successfully");
    // 	exit;
    // }
	

    }
	
?>