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

case "AddUser":
_AddUser();
break;

case "UpdateUser":
_UpdateUser();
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
						'password'=>hash("sha256",$_POST['password']),
						'email'=>$_POST['email'],
						'type'=>'sub_admin',
						'date'=>date('Y-m-d'),
						'add_date_time'=>date('Y-m-d H:i:s')

				);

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
						'email'=>$_POST['email']
				);
				}
				else
				{
				$update = array(
						'name'=>$_POST['name'],
						'username'=>$_POST['username'],
						'password'=>hash("sha256",$_POST['password']),
						'email'=>$_POST['email']
				);
				}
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
    if(!isset($url) && $url == ''){
        $url = $_SESSION['url'];
    }
    if($username!='' && $password!='' ){
		if(strlen($username) && strlen($password)){
			$query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			$result=mysqli_fetch_array($query);
			if($num=mysqli_num_rows($query)){ 
				$user_id=$result['user_id'];
				$_SESSION['SD_User_Name']=$result['username'];
				$_SESSION['userpanel_user_id']=$user_id;
				$_SESSION['designation']=$result['designation'];
				/* store the visitor info in table code start here*/
				$guest_ip   = $_SERVER['REMOTE_ADDR'];
				$_SESSION['currency']='USD';
                $_SESSION['rates']=1;
				$fo=$result['first_name']." ".$result['last_name'];
				
				mysqli_query($GLOBALS["___mysqli_ston"], "insert into visitor values (NULL,'$user_id','".$result['username']."','$fo','$guest_ip',CURRENT_TIMESTAMP)");
				/* store the visitor info in table code ends here*/	

				if($url!=''){ ?>		
				<!--	<script type="text/javascript">
						window.location.href='products.php';
					</script>-->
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
	 	} 
	}
	
}
/*User Login Code Ends here*/

/*Userid Generate Code Starts Here */
function userid(){
	$table_name='user_registration';
	$encypt1=uniqid(rand(1000000000,9999999999), true);
	$usid1=str_replace(".", "", $encypt1);
	$pre_userid = "TC".substr($usid1, 0,6);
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
	$firstname 		=	strtoupper($_POST['firstname']);
	$lastname 		=	strtoupper($_POST['lastname']);
	$sponsorid 		=	$_POST['sponsorid'];
	$my_group       =	$_POST['my_group'];
	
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

if ($adult_check<18)
{
	header("location:dashboard/register.php?msg=minimum age should be 18 year old");
		exit;
}

	$username 			=	strtoupper($_POST['username']);
	$email 				=	$_POST['email'];
	$password 			=	$_POST['password'];
	$gtb_wallet_address	=	$_POST['gtb_wallet_address'];
	
	$country            =    $_POST['country'];
    $state 				=	$_POST['state'];
	$city 				=	$_POST['city'];
    $address 			=	$_POST['address'];
    
    //$pincode 			=	$_POST['pincode'];
    $phone 				=	$_POST['phone'];
     $father_name 				=	strtoupper($_POST['father_name']);
     $sex 				=	strtoupper($_POST['gender']);
    $binary_pos 		=	$_POST['binary_pos'];
    $placementid 			=	$_POST['placementid'];
	$nom_id123 			=	$_POST['placementid'];
	$ent 				=	$_POST['ent'];
// 	$platform 			=	$_POST['platform'];
	$passport 			=	$_POST['passport'];
	//$dob 				=	$_POST['year']."-".$_POST['month']."-".$_POST['day'];
/*	$amts 				=	mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='$platform'"));
	$amount 			=	$amts['capping'];*/

	$group_type         =   $_POST['group_type'];
	$rank 				=	'Affiliate';
    $tran 				=	$_POST['transaction_pwd'];
    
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
/*$pan_num=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE id_no='$panno'"));
if($pan_num>0)
{
   header("location:dashboard/register.php?msg=You can not use this PAN number to registration!");
   exit;
}*/


 $resultings = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$placementid' || username='$placementid')");
    $row_refing=mysqli_fetch_array($resultings);
    $nom_id1=$row_refing['user_id'];
$unamecheck =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (user_id='$username' || username='$username')"));
if($unamecheck>0)
{
   header("location:dashboard/register.php?msg=Username Already Exist!");exit;
}
 
	if ($binary_pos!='') {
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
// 	$_SESSION['platform']		=	$platform;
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
    
	//$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0') and (category='$my_group' or category='Both')");
	
	$resos=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	
	//echo $resos ;
	
	$resos1=mysqli_num_rows($resos);
	if($resos1 == '0'){
		header("location:dashboard/register.php?msg=Sponsor not available");
	}else{
// 			header("location:dashboard/registration-payment.php");
// 				exit;
			//jaya code
		  $user_id=userid();
		if($user_id=='123456' || $user_id==''){
  			$user_id=userid();
		}else{
			$_SESSION['user_id']=$user_id;
		}
		$_SESSION['user_id']=$user_id;
$_SESSION['username']		=	$username;

$resultings=0;
$resultings = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE ref_id='".$_SESSION['sponsorid']."'"));
$resultings1=$resultings+1;
$_SESSION['leg']=$resultings1;

		if($user_id!='' && $_SESSION['sponsorid']!='' && $_SESSION['username']!='' && $_SESSION['group_type']!=''){
		
			$numcount1=0;
		    $numcount=0;
	        $numcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='".$_SESSION['sponsorid']."'"));
	        $numcount1=$numcount+1;

			$insert_array = array(
					'user_id'			=>	$user_id,
					'dob'				=>	$_SESSION['dob'], 
					'zipcode'			=>	$_SESSION['pincode'], 
					'ref_id'			=>	$_SESSION['sponsorid'],
					'nom_id'			=>	$nom_id,
					'username'			=>	$_SESSION['username'],
					'password'			=>	$_SESSION['password'],
					'first_name'		=>	$_SESSION['firstname'],
					'last_name'			=>	$_SESSION['lastname'],
					'email'				=>	$_SESSION['email'],
					'binary_pos'			=>	$binary_pos,
					'admin_status'		=>	"0",
					'user_status'		=>	"0",
					'registration_date'	=>	$date,
					'designation'		=>	'Free User',
					'user_rank_name'	=>	'Free User',
					'rank_name'	        =>	'affiliate',
					't_code'			=>	$_SESSION['transaction_pwd'], 
					'father_name'		=>	$_SESSION['father_name'], 
					'sex'				=>	$_SESSION['sex'], 
					'country'           =>  $_SESSION['country'],
					'state'             =>  $_SESSION['state'],
					'city'				=>	$_SESSION['city'], 
					'telephone'			=>	$_SESSION['phone'], 
					'address'			=>	$_SESSION['address'], 
				// 	'user_plan'			=>	$_SESSION['platform'], 
					'id_card'			=>	'NRIC', 
					'id_no'				=>	$_SESSION['id_no'], 
					//'sex'				=>	$_SESSION['sex'], 
					'gtb_wallet_address'=>	$_SESSION['gtb_wallet_address'],
					'ref_count' 		=>	$numcount1,
					'reg_from'          =>  'website',
					'group_type'        =>  $_POST['group_type'],
					'registration_datetyme'        =>  date("Y-m-d H:i:s"),
					'ref_leg'          =>  $resultings1,
					'category' 		=>	$my_group
                    );

			if($mxDb->insert_record('user_registration', $insert_array)){
			//	echo $otp; echo "<br>"; echo $_SESSION['user_id']; echo "<br>"; echo $_SESSION['sponsorid']; echo "<br>"; echo $_SESSION['username']; echo "<br>"; echo $_SESSION['nomid']; echo "<br>"; echo $_SESSION['binary_pos']; die;
			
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
    				mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$group', `category`='$my_group'");
    				$l1++;
    				$selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type,category from user_registration where user_id='$nom123' ");
    				$fetchnompos1=mysqli_fetch_array($selectnompos1);
    				$nom123=$fetchnompos1['ref_id'];
    				$leg=$fetchnompos1['ref_leg'];
    				$group=$fetchnompos1['group_type'];
    				//$my_group=$fetchnompos1['category'];
    				
    				if($nom123==''){
					    break;
					}
					
				}
			}
				
            $nom=$nom_id;
            $pos=$binary_pos;
	        $l = 1;
				while($nom!='cmp'){
					if($nom!='cmp'){
						mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', category='$my_group', status=0, level='$l'");
						$l++;
						$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos,nom_id,category from user_registration where user_id='$nom' ");
						$fetchnompos=	mysqli_fetch_array($selectnompos);
						$pos 		=	$fetchnompos['binary_pos'];
						$nom 		=	$fetchnompos['nom_id'];
						//$my_group 	=	$fetchnompos['category'];
						
						if($nom==''){
						    break;
						}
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
			//jaya code end
		}else{
                header("Location:dashboard/register.php?msg=Unable to register now");
                 exit;
		}
	}

	
}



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

// function  _CheckUserEwalletBalance(){
// 	global $mxDb;
// 	$date=date("Y-m-d");
// 	$payment_type=$_POST['payment_method'];print_r("<br/>");
// 	$username = $_POST['pay_username'];print_r("<br/>");
//     $t_password = $_POST['pay_password'];print_r("<br/>");
//     $total_amount = $_SESSION['lamount'];print_r("<br/>");
//     $ewallet_a_table=0;
//     $payok=0;
   
// 	if($payment_type=='E Wallet')
// 	{
// 		$ewallet_table='final_e_wallet'; 
// 		$ewallet_table1='Withdrawal Wallet';
// 		 $ewallet_a_table=0;
// 	}
// 	else
// 	{
// 		$ewallet_table='final_e_wallet'; 
// 		$ewallet_table1='Withdrawal Wallet';
// 		$ewallet_a_table=0;
// 	}
	
//     $condition1 = " where (username='".$username."' || user_id='".$username."')";
// 	$args_sponsor1 = $mxDb->get_information('user_registration', 'user_id', $condition1, true, 'assoc');
// 	$paid_id1=$args_sponsor1['user_id'];
// 	if($paid_id1)
// 		{
// 		if( ($username != '' && $t_password != '') && ($payment_type!='') )
// 		{
// 		$condition = " where user_id='".$paid_id1."' and t_code='".$t_password."'";
// 		$args_sponsor = $mxDb->get_information('user_registration', 'user_id', $condition, true, 'assoc');
// 	   	$paid_id=$args_sponsor['user_id'];
// 		if( isset($args_sponsor['user_id']) ){
// 			$wallet_amount = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from $ewallet_table where user_id='$paid_id'"));
// 			$cut_wallet=$wallet_amount['amount'];
			
			
// 		    $wall1=$total_amount;

// 		     if($ewallet_a_table==1)
// 		    {
               
// 		    }
// 		    else
// 		    {
// 		    	if($cut_wallet>=$total_amount)
// 		    	{
		    	    
// 		    	mysqli_query($GLOBALS["___mysqli_ston"],"update $ewallet_table set amount=(amount-$wall1) where user_id='".$paid_id."'");
// 		    	$payok=1;
// 		        }
// 		        else
// 		        {
// 		        	$payok=0;
// 		        	header("location:dashboard/ewallet-payment.php?msg=Insufficient fund in your e pin wallet");
// 		        	exit;
// 		        }

// 		    }

            

// 		   	if($payok>0)
// 			{
		
// 		    	$usercountry=$_SESSION['country'];
		   

// 		    $user_id=$_SESSION['user_id'];
// 			$_SESSION['newuserid']=$user_id;

// // 			echo "User===>".$user_id;print_r("<br/>");
// // 			echo "Sponsor===>".$_SESSION['sponsorid'];print_r("<br/>");
// // 			echo "Nom===>".$_SESSION['nomid'];print_r("<br/>");
// // 			echo "Username===>".$_SESSION['username'];print_r("<br/>");
// // 			exit;

// 			if($user_id!='' && $_SESSION['sponsorid']!='' && $_SESSION['nomid']!='' && $_SESSION['username']!='')
// 			{
// 				if(1==1)
// 				{
			
		


// 		/*	$insert_array = array('user_id'=>$user_id,'dob'=>$_SESSION['dob'], 'zipcode'=>$_SESSION['pincode'], 'ref_id'=>$_SESSION['sponsorid'],
// 			'nom_id'=>$_SESSION['nomid'],'username'=>$_SESSION['username'],'password'=>$_SESSION['password'],'first_name'=>$_SESSION['firstname'],
// 			'last_name'=>$_SESSION['lastname'],'email'=>$_SESSION['email'],'country'=>$_SESSION['country'],'admin_status'=>"0",'user_status'=>"0",
// 			'registration_date'=>$date,'designation'=>$_SESSION['ranks'],'binary_pos'=>$_SESSION['binary_pos'],'user_rank_name'=>$_SESSION['ranks'],
// 			't_code'=>$_SESSION['transaction_pwd'], 'state'=>$_SESSION['state'], 'city'=>$_SESSION['city'], 'telephone'=>$_SESSION['phone'], 
// 			'address'=>$_SESSION['address'], 'user_plan'=>$_SESSION['platform'], 'id_card'=>'Passport', 'id_no'=>$_SESSION['id_no'], 
// 			'sex'=>$_SESSION['gender'], 'dob'=>$_SESSION['dob']);*/
// 				$insert_array = array('user_id'=>$user_id,'dob'=>$_SESSION['dob'], 'zipcode'=>$_SESSION['pincode'], 'ref_id'=>$_SESSION['sponsorid'],
// 			'nom_id'=>$_SESSION['nomid'],'username'=>$_SESSION['username'],'password'=>$_SESSION['password'],'first_name'=>$_SESSION['firstname'],
// 			'last_name'=>$_SESSION['lastname'],'email'=>$_SESSION['email'],'country'=>$_SESSION['country'],'admin_status'=>"0",'user_status'=>"0",
// 			'registration_date'=>$date,'designation'=>$_SESSION['ranks'],'binary_pos'=>$_SESSION['binary_pos'],'user_rank_name'=>$_SESSION['ranks'],
// 			't_code'=>$_SESSION['transaction_pwd'], 'state'=>$_SESSION['state'], 'city'=>$_SESSION['city'], 'telephone'=>$_SESSION['phone'], 
// 			'address'=>$_SESSION['address'],'id_card'=>'Passport', 'id_no'=>$_SESSION['id_no'], 
// 			'sex'=>$_SESSION['gender'], 'dob'=>$_SESSION['dob']);
			
// 			if($mxDb->insert_record('user_registration', $insert_array))
// 			{
// 		    $nom=$_SESSION['nomid'];
		
// 			$l=1;
// 			while($nom!='cmp'){
// 		    if($nom!='cmp'){
// 			mysqli_query($GLOBALS["___mysqli_ston"],"insert into matrix_downline set down_id='$user_id', income_id='$nom', l_date='".date('Y-m-d')."', status=0, level='$l'");
// 			$l++;
// 			$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"],"select nom_id from user_registration where user_id='$nom' ");
// 			$fetchnompos=mysqli_fetch_array($selectnompos);
		
// 			$nom=$fetchnompos['nom_id'];
// 			}
// 		}
		
// 		$nom=$nom_id;
// $pos=$_SESSION['binary_pos'];
// 	$l 		=	1;
// 				while($nom!='cmp'){
// 					if($nom!='cmp'){
// 						mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', status=0, level='$l'");
// 						$l++;
// 						$selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos, nom_id from user_registration where user_id='$nom' ");
// 						$fetchnompos=	mysqli_fetch_array($selectnompos);
// 						$pos 		=	$fetchnompos['binary_pos'];
// 						$nom 		=	$fetchnompos['nom_id'];
// 					}
// 				}
// 	}

	


				
			
//                 $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

			
// 				$subs_date=date('Y-m-d');
// 		        $end = date('Y-m-d', strtotime('+12 months'));
				
// 			//	$comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$_SESSION['platform']."'"));
// 				$sponsor_benifit_bonus=$comm['sponsor_commission'];
// 				$pb=$comm['pb'];
// 				$returns=$comm['returns'];
            

// 				$rand = rand(0000001,9999999);
// 				$invoice_no=$user_id.$rand;
// 				$lfid="LJ".$user_id.$rand;
// 				mysqli_query($GLOBALS["___mysqli_ston"],"insert into final_e_wallet values(NULL,'$user_id','','0')");

            
// 	           /* mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, 
// 	            `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) 
// 	            VALUES (NULL, '$user_id', '".$_SESSION['platform']."', '".$_SESSION['lamount']."', '$ewallet_table1', '$t_password', '$invoice_no', 
// 	            '$subs_date', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','$paid_id','".$returns."','$pb')");*/
	            
// 	            mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, 
// 	            `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) 
// 	            VALUES (NULL, '$user_id','".$_SESSION['lamount']."', '$ewallet_table1', '$t_password', '$invoice_no', 
// 	            '$subs_date', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','$paid_id','".$returns."','$pb')");
	            
	            


//     			mysqli_query($GLOBALS["___mysqli_ston"],"insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$paid_id','0','".$wall1."','0','$user_id','$paid_id','$subs_date','Package Purchase','Package Purchase by $user_id','Package Purchase by $user_id ','Package Purchase $user_id','$invoice_no','Package Purchase by $user_id','0','Withdrawal Wallet','$urls')");
    		   
    		   
                
//                 $repli="http://182.76.237.227/~kamcal/globi/".$_SESSION['username'];
//                 $email=$_SESSION['email'];
// 				$strSubject = "Crowd Funding Tripler Registration Confirmation";
// 				$from = 'kamlesh@maxtratechnologies.net';
	     		
// 		    	$headeruser="Mime-Version: 1.0\r\n";
// $headeruser.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
// $headeruser1="Mime-Version: 1.0\r\n";
// $headeruser1.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
// $headeruser1.= "From:Crowd Funding Tripler  <$from>" . "\r\n";


// $msg = '<!doctype html>
// <html>

// <head>
//     <meta charset="utf-8">
//     <title>Account Credential</title>
//     <link href="https://fonts.googleapis.com/css?family=Expletus+Sans" rel="stylesheet" type="text/css">
//     <link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" type="text/css">
// </head>

// <body style="margin:0px; padding:0px; font-family: Open Sans, Tahoma, Times, serif; background: rgb(77, 158, 185) none repeat scroll 0% 0%; width: 100%; float: left;">
//     <div class="container" style="width:590px; margin:auto;margin-top:50px;margin-bottom:50px;">
//         <div class="container1" style="background: #fff;width: 100%;float: left;margin-bottom:50px;">
//             <div class="cont" style="width: 490px;float: left;text-align: center;margin: 25px 0px 0px 43px;">
//                 <img src="http://182.76.237.227/~kamcal/globi/images/logo.png" style="margin:0 0 20px 0;width:300px;  "><br/><br/>
//                 <div class="header" style="font-weight: 600;color: rgb(255, 255, 255);font-size: 30px;
// line-height: 30px;padding: 18px 0px 12px;background-color: rgb(255, 114, 67); font-family: Arial, cursive;">
//                   Registration Confirmation
//                 </div>
//                 <div class="pay-head" style="font-family: Lato;font-weight: 400;color: rgb(72, 72, 72);font-size: 25px;line-height: 35px; margin-top: 13px;">
//                     Hello '.$_SESSION['username'].' thanks for register with us.
//                 </div>
//                 <div class="border" style="width: 500px;text-align: left;height: 1px;background-color: #000;float: left;">
//                 </div>
//                 <div class="txt" style="font-family: Lato,Arial;font-weight: 400;font-size: 15px;line-height: 23px;
// color: rgb(38, 38, 38);width: 100%;margin-top: 24px;">
//                     <p style="margin: 0px !important;">Please do not share this information with anyone.globi Zero management will never ask you for your login information.</p>
//                 </div>
//                 <div class="amount" style="color: rgb(72, 72, 72);line-height: 35px;font-family: Lato;">
                 
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> User ID : '.$_SESSION['user_id'].'</h3>
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Username  : '.$_SESSION['username'].'</h3>
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Sponsor Id  : '.$_SESSION['sponsorid'].'</h3>
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Password  : '.$_SESSION['password'].'</h3>
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Transaction Password  : '.$_SESSION['transaction_pwd'].'</h3>
//                     <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Replicated Link  : '.$repli.'</h3>
//                   </div>
                
//                 <div class="line" style="height: 1px;background: rgb(218, 218, 218) none repeat scroll 0% 0%;margin-top: 20px;">
//                 </div>
//                 <p style="font-family: Lato, Arial; font-weight: 400; font-size: 15px; line-height: 24px; color: #0c0b0c; -webkit-font-smoothing: antialiased; margin: 26px 0px 0px !important;">
//                   Copyrights 2017 Crowd Funding Tripler . All Rights Reserved. </p>
                
//             </div>
//         </div>
//     </div>
//     </div><br/><br/>
// </body>

// </html>';

// 	mail ( $email, $strSubject, $msg, $headeruser1 );


				
// 			    /*Inserting Record of BV in manage bv table for all upliners code starts here*/
// 				$nom123=$_SESSION['sponsorid'];
// 				$date=date('Y-m-d');
// 				    	$upliners = mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user_id'");
//                         	while($upline = mysqli_fetch_array($upliners)){
//                         		$income_id = $upline['income_id'];
//                         		$position = $upline['leg'];
//                         		$user_level = $upline['level'];
//                         		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$user_level','".$_SESSION['lamount']."','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','1')");
//                         		}
// 			   /*Inserting Record of BV in manage bv table for all upliners code ends here*/
                
//                 // $plan_nameing=$_SESSION['platform'];
//                 $ref_plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='".$_SESSION['sponsorid']."'"));
//                 $req_plan=$ref_plan['user_plan'];
// 			  	$comm_ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$req_plan."'"));
// 			  	$ref_pamnt=$comm_ref['amount'];
 
// 			   // commission_of_referal($_SESSION['sponsorid'],$user_id,$pb,$invoice_no,$plan_nameing);
// 			    commission_of_referal($_SESSION['sponsorid'],$user_id,$ref_pamnt,$invoice_no,$req_plan);

// 			    // commission_level($user_id,$plan_nameing,$pb,$invoice_no);
			 		  

// 			    $_SESSION['userpanel_user_id']=$user_id;

// //echo "okay";die();


// 				header("Location:dashboard/index.php");
// 			   }
// 			   else
// 			   {
//                   header("Location:dashboard/register.php?msg=Unable to register now");
//                   exit;
// 			   }
// 		       }
// 		       else
// 		       {
// 		           			      echo "okay32";die(); 

// 		       	header("Location:dashboard/register.php?msg=Unable to register now");
//                   exit;

// 		       }

// 				}
// 				else{
// 				header("Location:dashboard/ewallet-payment.php?msg=Insufficient fund in ewallet or company cash wallet");
// 				}
// 				}
// 				else{
// 				header("Location:dashboard/ewallet-payment.php?msg=Your username or transaction password is incorrect");
// 				}
// 				}
// 				else{
// 					header("Location:dashboard/ewallet-payment.php?msg=Please fill the details");
// 			    }

// }
// else
// {
// header("Location:dashboard/ewallet-payment.php?msg=Your Sponsor Id Not Match");
// }
// }

/*Payment and user register Code ends here*/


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
?>