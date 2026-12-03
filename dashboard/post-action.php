<?php
ob_start();
include("lib/config.php");
define("Currency",'USD');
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

  
case "loginuser":
_LoginUserCode();
break;

case "ForgotPassword":			
_ForgotPassword();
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

case "registrationwithEpin":
			_checkSponsorEpin();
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

	            $res=mysql_fetch_array(mysql_query("select * from admin where user_id='$user_id'"));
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
					header("Location:cmsadmin/add-sub-admin.php?msg=Update User successfully!&res=1");
				}
				else{
					header("Location:cmsadmin/add-sub-admin.php?msg=Failed record updateion!&res=1");
				}
			}
			else
				header("Location:cmsadmin/add-sub-admin.php?msg=Please fill fields information!&res=0");
		}
		else
			header("Location:cmsadmin/add-sub-admin.php?msg=Please fill fields information!&res=0");
	
}






/*User Login Code Starts here*/
function _LoginUserCode(){
	global $mxDb;
	 @$username = mysql_real_escape_string($_POST['username']);
     @$password = mysql_real_escape_string($_POST['password']);
       @$url=$_POST['url'];

       
     if($username!='' && $password!='' )
	 {
		if(strlen($username) && strlen($password))
        {
			 $query=mysql_query("select * from user_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			 $result=mysql_fetch_array($query);
					if($num=mysql_num_rows($query))
					{ 
						$user_id=$result['user_id'];
						$_SESSION['SD_User_Name']=$result['username'];
					
						$_SESSION['userpanel_user_id']=$user_id;

						/* store the visitor info in table code start here*/
						$guest_ip   = $_SERVER['REMOTE_ADDR'];
						$_SESSION['currency']='USD';
                        $_SESSION['rates']=1;


       					$fo=$result['first_name']." ".$result['last_name'];
						mysql_query("insert into visitor values (NULL,'$user_id','".$result['username']."','$fo','$guest_ip',CURRENT_TIMESTAMP)");
						/* store the visitor info in table code ends here*/	

						if($url!='')
				         { 
				        		
				         ?>		
					 	<script type="text/javascript">
						 window.location.href='<?php echo $url; ?>';

						</script>

				         <?php
				         exit();  
				         }
				         else
				         {
				         	?>
				        	<script type="text/javascript">
						 window.location.href='dashboard/index.php';

						</script> 	
				         <?php
				         exit();
				          }

					}
					else
					{
						header("location:dashboard/login.php?msg=wrong");
	       			}
	 		} 
	}
	
}
/*User Login Code Ends here*/


/*Userid Generate Code Starts Here */
function userid($phone)
{
$table_name='user_registration';

$num_rows=mysql_num_rows(mysql_query("select * from user_registration"));

$rest = substr($phone, -3); 
$pre_userid="CRT".$rest."0".$num_rows;
$checkid=mysql_query("select user_id from $table_name where user_id='$pre_userid'");
if(mysql_num_rows($checkid)>0)
{
userid($phone);
}
else
return $pre_userid;
}
/*Userid Generate Code Ends Here */


/*Registration Spill Code Starts Here for finding the nomid */







function spill($sponserid)

{

	

	global $nom_id1,$lev;

	foreach($sponserid as $key => $val)

	{



	$query1="select * from user_registration where nom_id='$val' order by id";

	$result1=mysql_query($query1);



	$num_ro1[]=mysql_num_rows($result1);



		while($row=mysql_fetch_array($result1))



		{



			$rclid1[]=$row['user_id'];



		}



	   }



	foreach($num_ro1 as $key11 => $valu)



	  {





		if($valu < 2)



		{



		$key1=$key11;





		break;



		}



	}



	   switch ($valu)



	   {





	   case '0':



	   $nom_id1=$sponserid[$key1];



		   break;





	       case '1':





	   $nom_id1=$sponserid[$key1];



		   break;





	       case '2':
    	 
           if(!empty($nom_id1))
        	{
         	 break;
	}



	spill($rclid1);





	}



	return $nom_id1;

}





	


/*User Registration Code Starts Here */
function _UserRegistration(){
	global $mxDb;
	$term_cond=$_POST['term_cond'];
	$firstname=$_POST['firstname'];
	$lastname=$_POST['lastname'];
	$sponsorid=$_POST['sponsorid'];
    $rowsd=mysql_num_rows(mysql_query("select id from user_registration where user_id='$sponsorid' || username='$sponsorid'"));
    if($rowsd>0)
    {
    }
    else
    {
    	header("location:dashboard/register.php?msg=No such sponsor found!");
    	exit;
    }

	if($sponsorid!='')
	{
		$sponsorid=$sponsorid;
	}
	else
	{
		$sponsorid='123456';
	}
	$username=$_POST['username'];
	$email=$_POST['email'];
	$country=$_POST['country'];
	$password=$_POST['password'];
	 $res=mysql_query("select * from user_registration where email='$email'");

		  $res1=mysql_num_rows($res);
		 if($res1>0)

        {
			  header("location:dashboard/register.php?msg=Email Already Exist!");
exit;
		  }
    $state=$_POST['state'];
	$city=$_POST['city'];
    $address=$_POST['address'];
    $pincode=$_POST['pincode'];
    $phone=$_POST['phone'];
    $binary_pos=$_POST['binary_pos'];

	
	
	$platform=$_POST['platform'];
	$passport=$_POST['passport'];
	$dob=$_POST['year']."-".$_POST['month']."-".$_POST['day'];
	$amts=mysql_fetch_array(mysql_query("select * from status_maintenance where id='$platform'"));
	$amount=$amts['amount'];
	$rank='Affiliate';
      
    $tran=$_POST['transaction_pwd'];
	
	$results = mysql_query("SELECT * FROM user_registration WHERE ((user_id='$sponsorid' || username='$sponsorid') and user_status='0')");
	$row_ref=mysql_fetch_assoc($results);
    $ref_id=$row_ref['user_id'];	

	$ref_username=$row_ref['username'];	
	
    


    $ref_id123 = array();

	$ref_id123[]=$ref_id;
    
  	$nom_id123=spill($ref_id123);
  

	
    $resultings = mysql_query("SELECT * FROM user_registration WHERE ((user_id='$nom_id123' || username='$nom_id123') and user_status='0')");
    $row_refing=mysql_fetch_array($resultings);
    $nom_id1=$row_refing['user_id'];
    $nom_id=$nom_id1;
    

  

	      if($platform=='')

	      {

		  header("location:dashboard/register.php?msg=Please Select Package ");
		   exit;
		  }

		    





  
   
    
    $resultings = mysql_query("SELECT * FROM user_registration WHERE ((user_id='$nom_id123' || username='$nom_id123') and user_status='0')");
    $row_refing=mysql_fetch_array($resultings);
    $nom_id1=$row_refing['user_id'];
    
    
    
  
	$_SESSION['firstname']=$firstname;
    $_SESSION['lastname']=$lastname;
	$_SESSION['sponsorid']=$ref_id;
	$_SESSION['username']=$username;
	$_SESSION['ent']=$ent;
	
	$_SESSION['email']=$email;
    $_SESSION['country']=$country;
	$_SESSION['password']=$password;
	$_SESSION['state']=$state;
	$_SESSION['city']=$city;
	$_SESSION['address']=$address;
	$_SESSION['phone']=$phone;

	$_SESSION['lamount']=$amount;
	$_SESSION['platform']=$platform;
	$_SESSION['nomid']=$nom_id;
	$_SESSION['transaction_pwd']=$_SESSION['password'];
    $_SESSION['term_cond']=$term_cond;
	$_SESSION['position']=$posi;
    $_SESSION['passport']=$passport;
    $_SESSION['dob']=$_POST['dob'];
    $_SESSION['gender']=$_POST['gender'];
    $_SESSION['id_no']=$_POST['id_no'];

 
    $_SESSION['pincode']=$pincode;
    $_SESSION['ranks']=$rank;

    
 
    
    $_SESSION['ref_username']=$ref_username;
	if($sponsorid!='')
	{
		  $resos=mysql_query("select * from user_registration where ((user_id='$sponsorid' || username='$sponsorid') and  user_status=='0')");
		  $resos1=mysql_num_rows($resos);
		  if($resos1 == '0')
		  {
		  header("location:dashboard/register.php?msg=sponsor");
		  }
		  else
		  {
			  
					 	$user_id=userid($phone);
					 	if($user_id=='123456' || $user_id=='')
					 	{
                          $user_id=userid($phone);
					 	}
					 	else
					 	{
					 	$_SESSION['user_id']=$user_id;
						}
						$_SESSION['user_id']=$user_id;
						header("location:dashboard/registration-payment.php");  
					
		  }

}
}
/*User Registration Code Ends Here */


function _ForgotPassword(){

	global $mxDb;

	$strSubject = "Password Credential From globi Zero";  

	if($_POST['email']!='')

	{

		$email=$_POST['email'];

		 $res=mysql_query("select * from user_registration where email='$email'");

		 $res1=mysql_num_rows($res);
		 if($res1 == '0')

        {
			  header("location:dashboard/forgot.php?msg=Email not found in our database!");

		  }

			  else

					  {

          $res=mysql_query("select * from user_registration where email='$email'");


		  $res1=mysql_fetch_array($res);
          $pass=$res1['password'];
          $username=$res1['username'];
          $user_id=$res1['user_id'];
          $t_code=$res1['t_code'];


	      $from = 'kamlesh@maxtratechnologies.net';
         $headeruser="Mime-Version: 1.0\r\n";
$headeruser.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1="Mime-Version: 1.0\r\n";
$headeruser1.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1.= "From:globi Zero <$from>" . "\r\n";

                     $res=mysql_query("select * from user_registration where email='$email'");


		  $res1=mysql_fetch_array($res);
          $pass=$res1['password'];
          $username=$res1['username'];
          $user_id=$res1['user_id'];
          $t_code=$res1['t_code'];


	      $from = 'amiymaxtratechnologies@gmail.com';


       date_default_timezone_set('Asia/Kolkata');

require 'mailer/PHPMailerAutoload.php';

//Create a new PHPMailer instance
$mail = new PHPMailer;
//Tell PHPMailer to use SMTP
$mail->isSMTP();
//Enable SMTP debugging
// 0 = off (for production use)
// 1 = client messages
// 2 = client and server messages
$mail->SMTPDebug = 0;

//Ask for HTML-friendly debug output
$mail->Debugoutput = 'html';

//Set the hostname of the mail server
$mail->Host = "mail.smtp2go.com";

//Set the SMTP port number - likely to be 25, 465 or 587
$mail->Port = 587;

//Whether to use SMTP authentication
$mail->SMTPAuth = true;

//Username to use for SMTP authentication
$mail->Username = "REMOVED-rotate-this-credential";

//Password to use for SMTP authentication
$mail->Password = "REMOVED-rotate-this-credential";

$mail->SMTPSecure = 'tls';

//Set who the message is to be sent from
$mail->setFrom('amiymaxtratechnologies@gmail.com', 'F100cf');
//Set an alternative reply-to address
$mail->addReplyTo($email, 'F100cf');
//Set who the message is to be sent to
$mail->addAddress($email, 'F100cf');
//Set the subject line
$mail->Subject = 'F100cf';

//Read an HTML message body from an external file, convert referenced images to embedded,
//convert HTML into a basic plain-text alternative body
 $mail->msgHTML(file_get_contents('contents.html'), dirname(__FILE__));
//Replace the plain text body with one created manually
$mail->Body = '<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Account Credential</title>
    <link href="https://fonts.googleapis.com/css?family=Expletus+Sans" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" type="text/css">
</head>

<body style="margin:0px; padding:0px; font-family: Open Sans, Tahoma, Times, serif; background: rgb(77, 158, 185) none repeat scroll 0% 0%; width: 100%; float: left;">
    <div class="container" style="width:590px; margin:auto;margin-top:50px;margin-bottom:50px;">
        <div class="container1" style="background: #fff;width: 100%;float: left;margin-bottom:50px;">
            <div class="cont" style="width: 490px;float: left;text-align: center;margin: 25px 0px 0px 43px;">
                <img src="http://182.76.237.227/~kamcal/f100cf/images/logo.png" height="70"><br/><br/>
                <div class="header" style="font-weight: 600;color: rgb(255, 255, 255);font-size: 30px;
line-height: 30px;padding: 18px 0px 12px;background-color: rgb(255, 114, 67); font-family: Arial, cursive;">
                   Forgot Password Credential
                </div>
                <div class="pay-head" style="font-family: Lato;font-weight: 400;color: rgb(72, 72, 72);font-size: 25px;line-height: 35px; margin-top: 13px;">
                    Hello '.$username.' below are the credential of your account
                </div>
                <div class="border" style="width: 500px;text-align: left;height: 1px;background-color: #000;float: left;">
                </div>
                <div class="txt" style="font-family: Lato,Arial;font-weight: 400;font-size: 15px;line-height: 23px;
color: rgb(38, 38, 38);width: 100%;margin-top: 24px;">
                    <p style="margin: 0px !important;">Please donot share this information with any one for some security reason please update your password every month.</p>
                </div>
                <div class="amount" style="color: rgb(72, 72, 72);line-height: 35px;font-family: Lato;">
                 
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px">Your User ID : '.$user_id.'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px">Your Username  : '.$username.'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px">Your Password  : '.$pass.'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px">Your Transaction Password : '.$t_code.'</h3>
                </div>
                <div class="ttl" style="margin: 14px 0px 0px 69px;width: 357px;font-family: Lato;font-weight: 400;color: rgb(255, 255, 255);font-size: 25px;line-height: 35px;padding: 6px 0px;background-color: rgb(230, 67, 60);">
                   <a href="http://182.76.237.227/~kamcal/f100cf/dashboard/login.php" style="text-decoration:none;color:#fff;"> Login Now </a>
                </div>
                <div class="line" style="height: 1px;background: rgb(218, 218, 218) none repeat scroll 0% 0%;margin-top: 20px;">
                </div>
                <p style="font-family: Lato, Arial; font-weight: 400; font-size: 15px; line-height: 24px; color: #0c0b0c; -webkit-font-smoothing: antialiased; margin: 26px 0px 0px !important;">
                  F100CF<br/> All rights reserved 2019 </p>
               
            </div>
        </div>
    </div>
    </div><br/><br/>
</body>

</html>';
                
                // Attachment s
               $mail->send(); // @ = No Show Error //
header("location:dashboard/forgot.php?msg=Password sent to your email id!");
}
}
else
{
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
if(isset($args_invoice['invoice_no']))
{
if($args_invoice['invoice_no'] == $rand)
_generateInvoiceNo();
else
return $rand;
}
else
return $rand;
}
/*Generate Invoice Number format code ends here*/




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
		$ewallet_table='final_e_wallet'; 
		$ewallet_table1='Withdrawal Wallet';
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
		$condition = " where user_id='".$paid_id1."' and t_code='".$t_password."'";
		$args_sponsor = $mxDb->get_information('user_registration', 'user_id', $condition, true, 'assoc');
	   	$paid_id=$args_sponsor['user_id'];
		if( isset($args_sponsor['user_id']) ){
			$wallet_amount = mysql_fetch_array(mysql_query("select * from $ewallet_table where user_id='$paid_id'"));
			$cut_wallet=$wallet_amount['amount'];
			
			
		    $wall1=$total_amount;

		     if($ewallet_a_table==1)
		    {
               
		    }
		    else
		    {
		    	if($cut_wallet>=$total_amount)
		    	{
		    	mysql_query("update $ewallet_table set amount=(amount-$wall1) where user_id='".$paid_id."'");
		    	$payok=1;
		        }
		        else
		        {
		        	$payok=0;
		        	header("location:dashboard/ewallet-payment.php?msg=Insufficient fund in your e pin wallet");
		        	exit;
		        }

		    }

            

		   	if($payok>0)
			{
		
		    	$usercountry=$_SESSION['country'];
		   

		    $user_id=$_SESSION['user_id'];
			$_SESSION['newuserid']=$user_id;

			/*echo "User===>".$user_id;print_r("<br/>");
			echo "Sponsor===>".$_SESSION['sponsorid'];print_r("<br/>");
			echo "Nom===>".$_SESSION['nomid'];print_r("<br/>");
			echo "Username===>".$_SESSION['username'];print_r("<br/>");
			exit;*/

			if($user_id!='' && $_SESSION['sponsorid']!='' && $_SESSION['nomid']!='' && $_SESSION['username']!='')
			{
				if(1==1)
				{
			
		


			$insert_array = array('user_id'=>$user_id,'dob'=>$_SESSION['dob'], 'zipcode'=>$_SESSION['pincode'], 'ref_id'=>$_SESSION['sponsorid'],'nom_id'=>$_SESSION['nomid'],'username'=>$_SESSION['username'],'password'=>$_SESSION['password'],'first_name'=>$_SESSION['firstname'],'last_name'=>$_SESSION['lastname'],'email'=>$_SESSION['email'],'country'=>$_SESSION['country'],'admin_status'=>"0",'user_status'=>"0",'registration_date'=>$date,'designation'=>$_SESSION['ranks'],'user_rank_name'=>$_SESSION['ranks'],'t_code'=>$_SESSION['transaction_pwd'], 'state'=>$_SESSION['state'], 'city'=>$_SESSION['city'], 'telephone'=>$_SESSION['phone'], 'address'=>$_SESSION['address'], 'user_plan'=>$_SESSION['platform'], 'id_card'=>'Passport', 'id_no'=>$_SESSION['id_no'], 'sex'=>$_SESSION['gender'], 'dob'=>$_SESSION['dob']);
			if($mxDb->insert_record('user_registration', $insert_array))
			{
		    $nom=$_SESSION['nomid'];
		
			$l=1;
			while($nom!='cmp'){
		    if($nom!='cmp'){
			mysql_query("insert into matrix_downline set down_id='$user_id', income_id='$nom', l_date='".date('Y-m-d')."', status=0, level='$l'");
			$l++;
			$selectnompos=mysql_query("select nom_id from user_registration where user_id='$nom' ");
			$fetchnompos=mysql_fetch_array($selectnompos);
		
			$nom=$fetchnompos['nom_id'];
			}
		}
	}

	


				
			
                $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

			
				$subs_date=date('Y-m-d');
		        $end = date('Y-m-d', strtotime('+12 months'));
				
				$comm=mysql_fetch_array(mysql_query("select * from status_maintenance where id='".$_SESSION['platform']."'"));
				$sponsor_benifit_bonus=$comm['sponsor_commission'];
				$pb=$comm['pb'];
				$returns=$comm['returns'];

				
				
				
				

				$rand = rand(0000001,9999999);
				$invoice_no=$user_id.$rand;
				$lfid="LJ".$user_id.$rand;
				mysql_query("insert into final_e_wallet values(NULL,'$user_id','','0')");
				

				
				

				

				


				
    			
				

				
            
	            mysql_query("INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) VALUES (NULL, '$user_id', '".$_SESSION['platform']."', '".$_SESSION['lamount']."', '$ewallet_table1', '$t_password', '$invoice_no', '$subs_date', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','$paid_id','".$returns."','$pb')");

	            

    			mysql_query("insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$paid_id','0','".$wall1."','0','$user_id','$paid_id','$subs_date','Package Purchase','Package Purchase by $user_id','Package Purchase by $user_id ','Package Purchase $user_id','$invoice_no','Package Purchase by $user_id','0','Withdrawal Wallet','$urls')");
    		   
    		   
                
                $repli="http://182.76.237.227/~kamcal/globi/".$_SESSION['username'];
                $email=$_SESSION['email'];
				$strSubject = "Crowd Funding Tripler Registration Confirmation";
				$from = 'kamlesh@maxtratechnologies.net';
	     		
		    	$headeruser="Mime-Version: 1.0\r\n";
$headeruser.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1="Mime-Version: 1.0\r\n";
$headeruser1.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1.= "From:Crowd Funding Tripler  <$from>" . "\r\n";


$msg = '<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Account Credential</title>
    <link href="https://fonts.googleapis.com/css?family=Expletus+Sans" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" type="text/css">
</head>

<body style="margin:0px; padding:0px; font-family: Open Sans, Tahoma, Times, serif; background: rgb(77, 158, 185) none repeat scroll 0% 0%; width: 100%; float: left;">
    <div class="container" style="width:590px; margin:auto;margin-top:50px;margin-bottom:50px;">
        <div class="container1" style="background: #fff;width: 100%;float: left;margin-bottom:50px;">
            <div class="cont" style="width: 490px;float: left;text-align: center;margin: 25px 0px 0px 43px;">
                <img src="http://182.76.237.227/~kamcal/globi/images/logo.png" style="margin:0 0 20px 0;width:300px;  "><br/><br/>
                <div class="header" style="font-weight: 600;color: rgb(255, 255, 255);font-size: 30px;
line-height: 30px;padding: 18px 0px 12px;background-color: rgb(255, 114, 67); font-family: Arial, cursive;">
                   Registration Confirmation
                </div>
                <div class="pay-head" style="font-family: Lato;font-weight: 400;color: rgb(72, 72, 72);font-size: 25px;line-height: 35px; margin-top: 13px;">
                    Hello '.$_SESSION['username'].' thanks for register with us.
                </div>
                <div class="border" style="width: 500px;text-align: left;height: 1px;background-color: #000;float: left;">
                </div>
                <div class="txt" style="font-family: Lato,Arial;font-weight: 400;font-size: 15px;line-height: 23px;
color: rgb(38, 38, 38);width: 100%;margin-top: 24px;">
                    <p style="margin: 0px !important;">Please do not share this information with anyone.globi Zero management will never ask you for your login information.</p>
                </div>
                <div class="amount" style="color: rgb(72, 72, 72);line-height: 35px;font-family: Lato;">
                 
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> User ID : '.$_SESSION['user_id'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Username  : '.$_SESSION['username'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Sponsor Id  : '.$_SESSION['sponsorid'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Password  : '.$_SESSION['password'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Transaction Password  : '.$_SESSION['transaction_pwd'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Replicated Link  : '.$repli.'</h3>
                  </div>
                
                <div class="line" style="height: 1px;background: rgb(218, 218, 218) none repeat scroll 0% 0%;margin-top: 20px;">
                </div>
                <p style="font-family: Lato, Arial; font-weight: 400; font-size: 15px; line-height: 24px; color: #0c0b0c; -webkit-font-smoothing: antialiased; margin: 26px 0px 0px !important;">
                  Copyrights 2017 Crowd Funding Tripler . All Rights Reserved. </p>
                
            </div>
        </div>
    </div>
    </div><br/><br/>
</body>

</html>';

	mail ( $email, $strSubject, $msg, $headeruser1 );

	
				

				
			    /*Inserting Record of BV in manage bv table for all upliners code starts here*/
				$nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
				mysql_query("insert into matrix_downline_ref set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1'");
				$l1++;
				$selectnompos1=mysql_query("select ref_id from user_registration where user_id='$nom123' ");
				$fetchnompos1=mysql_fetch_array($selectnompos1);
				$nom123=$fetchnompos1['ref_id'];
				}
				}	
			   /*Inserting Record of BV in manage bv table for all upliners code ends here*/
                
                $plan_nameing=$_SESSION['platform'];
			   
			    commission_of_referal($_SESSION['sponsorid'],$user_id,$pb,$invoice_no,$plan_nameing);

			     commission_level($user_id,$plan_nameing,$pb,$invoice_no);
			 		  

			    $_SESSION['userpanel_user_id']=$user_id;




				header("Location:dashboard/index.php");
			   }
			   else
			   {
                   header("Location:dashboard/register.php?msg=Unable to register now");
                   exit;
			   }
		       }
		       else
		       {
		       	header("Location:dashboard/register.php?msg=Unable to register now");
                   exit;

		       }

				}
				else{
				header("Location:dashboard/ewallet-payment.php?msg=Insufficient fund in ewallet or company cash wallet");
				}
				}
				else{
				header("Location:dashboard/ewallet-payment.php?msg=Your username or transaction password is incorrect");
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


function _checkSponsorEpin()
{
	 $date=date('y-m-d');
	 $pin = $_POST['pin'];

	global $mxDb;
	$date=date("Y-m-d");
	 $payment_type=$_POST['payment_method'];print_r("<br/>");
            $pincodes = $_POST['pin'];print_r("<br/>");
            $total_amount = $_POST['amount'];print_r("<br/>");
   if($payment_type=='pin'){

                          $ewallet_table='pins'; 
                          $ewallet_table1='E Pin';
                         }
	
     $aa=mysql_num_rows(mysql_query("select * from user_registration where user_id='".$_SESSION['user_id']."' "));
                        if($aa==0){
                          if( $pincodes != ''  && $payment_type!='' && $_SESSION['nomid']!=''){



                          $condition = mysql_num_rows(mysql_query("select * from pins where pin_no='".$pincodes."' and amount='".$_SESSION['lamount']."' and status='0'"));
                    // echo "select * from pins where pin_no='".$pincodes."' and amount='".$total_amount."' and status='0'";
                    // exit();
                          if($condition>0){
                          
                          $condition1 = mysql_fetch_array(mysql_query("select * from pins where pin_no='".$pincodes."' and amount='".$_SESSION['lamount']."' and status='0'"));
                          $ids=$condition1['id'];
                          $rids=$condition1['receiver_id'];

                          $subs_date=date('Y-m-d');
                          $end = date('Y-m-d', strtotime('+365 days'));
                              
                                $invoice_no = _generateInvoiceNo();
  
                                $rand1 = rand(11111,99999);   
		             		
$usercountry=$_SESSION['country'];
		   

		    $user_id=$_SESSION['user_id'];
			$_SESSION['newuserid']=$user_id;
		             			$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];


		             			if($user_id!='' && $_SESSION['sponsorid']!='' &&  $_SESSION['username']!='')
			{
				
			}
			else
			{
				header("location:dashboard/register.php?msg=Unable to register now");
				exit;
			}



        
        						$insert_array = array('user_id'=>$user_id,'dob'=>$_SESSION['dob'], 'zipcode'=>$_SESSION['pincode'], 'ref_id'=>$_SESSION['sponsorid'],'nom_id'=>$_SESSION['nomid'],'username'=>$_SESSION['username'],'password'=>$_SESSION['password'],'first_name'=>$_SESSION['firstname'],'last_name'=>$_SESSION['lastname'],'email'=>$_SESSION['email'],'country'=>$_SESSION['country'],'admin_status'=>"0",'user_status'=>"0",'registration_date'=>$date,'designation'=>"Affiliate",'user_rank_name'=>"Affiliate",'t_code'=>$_SESSION['transaction_pwd'], 'state'=>$_SESSION['state'], 'city'=>$_SESSION['city'], 'telephone'=>$_SESSION['phone'], 'address'=>$_SESSION['address'], 'user_plan'=>$_SESSION['platform'], 'id_card'=>'Passport', 'id_no'=>$_SESSION['id_no'], 'sex'=>$_SESSION['gender'], 'dob'=>$_SESSION['dob']);
			if($mxDb->insert_record('user_registration', $insert_array))
			{
		    $nom=$_SESSION['nomid'];
		
			$l=1;
			while($nom!='cmp'){
		    if($nom!='cmp'){
			mysql_query("insert into matrix_downline set down_id='$user_id', income_id='$nom', l_date='".date('Y-m-d')."', status=0, level='$l'");
			$l++;
			$selectnompos=mysql_query("select nom_id from user_registration where user_id='$nom' ");
			$fetchnompos=mysql_fetch_array($selectnompos);
		
			$nom=$fetchnompos['nom_id'];
			}
		}
	}


	
	// mysql_query("update user_registration set nom_id='".$_SESSION['nomid']."', binary_pos='".$_SESSION['binary_pos']."' where user_id='$user_id'");
 

                              if($rids!=''){
		                          
		                        mysql_query("update pins set status='1',used_by='".$_SESSION['user_id']."',t_date='$subs_date' where pin_no='$pincodes'");
		                           
		                          }
		                        if($rids==''){

		                       mysql_query("update pins set status='1', receiver_id='".$_SESSION['user_id']."', used_by='".$_SESSION['user_id']."', t_date='$subs_date' where pin_no='$pincodes'");
		                        
		                         }
				//$qur = mysql_query("update $ewallet_table set amount=(amount-$wall1) where user_id='".$paid_id."'");
				if($qur){
                $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

				}
				$subs_date=date('Y-m-d');
		        $end = date('Y-m-d', strtotime('+100 days'));
				
				$comm=mysql_fetch_array(mysql_query("select * from status_maintenance where id='".$_SESSION['platform']."'"));
				$sponsor_benifit_bonus=$comm['sponsor_commission'];
				$pb=$comm['pb'];
				$point=$comm['daily_paypoint'];
				

				$rand = rand(0000001,9999999);
				$invoice_no=$user_id.$rand;
				$lfid="LJ".$user_id.$rand;
				mysql_query("insert into final_e_wallet values(NULL,'$user_id','0','0')");
			    mysql_query("insert into epin_e_wallet values(NULL,'$user_id','0','0')");
		
			//	mysql_query("insert into transfer_e_wallet values(NULL,'$user_id','0','0')");
			
			
				

	                     
	            mysql_query("INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) VALUES (NULL, '$user_id', '".$_SESSION['platform']."', '".$_SESSION['lamount']."', 'E Pin', '$pin', '$invoice_no', '$subs_date', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','$paid_id','".$_SESSION['ref_username']."','$pb')");

    			
                $repli="http://182.76.237.227/~kamcal/globi/".$_SESSION['username'];
                $email=$_SESSION['email'];
				$strSubject = "Crowd Funding Tripler Registration Confirmation";
				$from = 'info@srlimited.in';
	     		
		    	$headeruser="Mime-Version: 1.0\r\n";
$headeruser.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1="Mime-Version: 1.0\r\n";
$headeruser1.= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
$headeruser1.= "From:Crowd Funding Tripler <$from>" . "\r\n";


$msg = '<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Account Credential</title>
    <link href="https://fonts.googleapis.com/css?family=Expletus+Sans" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" type="text/css">
</head>

<body style="margin:0px; padding:0px; font-family: Open Sans, Tahoma, Times, serif; background: rgb(77, 158, 185) none repeat scroll 0% 0%; width: 100%; float: left;">
    <div class="container" style="width:590px; margin:auto;margin-top:50px;margin-bottom:50px;">
        <div class="container1" style="background: #fff;width: 100%;float: left;margin-bottom:50px;">
            <div class="cont" style="width: 490px;float: left;text-align: center;margin: 25px 0px 0px 43px;">
                <img src="http://182.76.237.227/~kamcal/globi/images/logo.png" style="margin:0 0 20px 0;  "><br/><br/>
                <div class="header" style="font-weight: 600;color: rgb(255, 255, 255);font-size: 30px;
line-height: 30px;padding: 18px 0px 12px;background-color: rgb(255, 114, 67); font-family: Arial, cursive;">
                   Registration Confirmation
                </div>
                <div class="pay-head" style="font-family: Lato;font-weight: 400;color: rgb(72, 72, 72);font-size: 25px;line-height: 35px; margin-top: 13px;">
                    Hello '.$_SESSION['username'].' thanks for registering with us.
                </div>
                <div class="border" style="width: 500px;text-align: left;height: 1px;background-color: #000;float: left;">
                </div>
                <div class="txt" style="font-family: Lato,Arial;font-weight: 400;font-size: 15px;line-height: 23px;
color: rgb(38, 38, 38);width: 100%;margin-top: 24px;">
                    <p style="margin: 0px !important;">Please do not share this information with anyone.globi management will never ask you for your login information.</p>
                </div>
                <div class="amount" style="color: rgb(72, 72, 72);line-height: 35px;font-family: Lato;">
                 
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> User ID : '.$_SESSION['user_id'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Username  : '.$_SESSION['username'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Sponsor Id  : '.$_SESSION['sponsorid'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Password  : '.$_SESSION['password'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Transaction Password  : '.$_SESSION['transaction_pwd'].'</h3>
                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> Replicated Link  : '.$repli.'</h3>
                  </div>
                
                <div class="line" style="height: 1px;background: rgb(218, 218, 218) none repeat scroll 0% 0%;margin-top: 20px;">
                </div>
                <p style="font-family: Lato, Arial; font-weight: 400; font-size: 15px; line-height: 24px; color: #0c0b0c; -webkit-font-smoothing: antialiased; margin: 26px 0px 0px !important;">
                  Copyrights 2018 Crowd Funding Tripler. All Rights Reserved. </p>
                
            </div>
        </div>
    </div>
    </div><br/><br/>
</body>

</html>';

	mail ( $email, $strSubject, $msg, $headeruser1 );
	
				/*Inserting Record of BV in manage bv table for all upliners code starts here*/
				// $upliners=mysql_query("select * from level_income_binary where down_id='$user_id'");
				// while($upline=mysql_fetch_array($upliners))
				// {
				// $income_id=$upline['income_id'];
				// $position=$upline['leg'];
				// $user_level=$upline['level'];
				// mysql_query("insert into manage_bv_history values(NULL,'$income_id','$user_id','$user_level','".$pb."','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pb')");
				// }
			   /*Inserting Record of BV in manage bv table for all upliners code ends here*/

				
			    /*Inserting Record of BV in manage bv table for all upliners code starts here*/
				// $nom123=$_SESSION['sponsorid'];
				// $date=date('Y-m-d');
				// $l1=1;
				// while($nom123!='cmp'){
			 //    if($nom123!='cmp'){
				// mysql_query("insert into matrix_downline set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1'");
				// $l1++;
				// $selectnompos1=mysql_query("select ref_id from user_registration where user_id='$nom123' ");
				// $fetchnompos1=mysql_fetch_array($selectnompos1);
				// $nom123=$fetchnompos1['ref_id'];
				// }
				// }	
			   /*Inserting Record of BV in manage bv table for all upliners code ends here*/
                   /*Inserting Record of BV in manage bv table for all upliners code starts here*/
				$nom123=$_SESSION['sponsorid'];
				$date=date('Y-m-d');
				$l1=1;
				while($nom123!='cmp'){
			    if($nom123!='cmp'){
				mysql_query("insert into matrix_downline_ref set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1'");
				$l1++;
				$selectnompos1=mysql_query("select ref_id from user_registration where user_id='$nom123' ");
				$fetchnompos1=mysql_fetch_array($selectnompos1);
				$nom123=$fetchnompos1['ref_id'];
				}
				}	
                $plan_nameing=$_SESSION['platform'];
			   
			    //commission_self($_SESSION['sponsorid'],$user_id,$pb,$invoice_no,$plan_nameing);


			    $un=$_SESSION['username'];

$pw=$_SESSION['password'];

 //$recipient=$_SESSION['phone'];


 //$message=urlencode("Thank you for register with srlimited your username is :".$un." and password is :".$pw." Login here- http://182.76.237.227/~kamcal/globi");
  //commission_level($user_id,$plan_nameing,$pb,$invoice_no);



				//	 $curl11=curl_init();
					
 //curl_exec($curl11);
 //curl_close($curl11); 

			            if($_SESSION['userpanel_user_id']!='')
			            {
			            	$_SESSION['userpanel_user_id']=$_SESSION['sponsorid'];
			            }
			            else
			            {
                    
                    	$_SESSION['userpanel_user_id']=$user_id;
                        }
                        $uid=$_SESSION['userpanel_user_id'];
                    	    $_SESSION['userpanel_user_id']=$user_id;

header("Location:dashboard/index.php");
exit();
                    
			   
					
					
                    }
                      else{
                          	header('location:dashboard/pin.php?msg=Please enter a valid Epin!!!');
                         
                         exit();
                       }
                          }else{
                         header('location:dashboard/pin.php?msg=Please enter a valid Epin!!!');     
                	exit();
                          }
                } else{
    	header('location:dashboard/pin.php?msg=username already exist!!!');
                	exit();
}



}

/* Sponsor Commission Code Starts Here*/
function commission_of_referal($ref,$useridss,$amount,$invoice_no,$packages)
{
	$date=date('Y-m-d');
	
	$commpac1=$packages;

	$comm=mysql_fetch_array(mysql_query("select * from status_maintenance where id='".$commpac1."'"));
	$spc=$comm['sponsor_commission'];
	
	
	$withdrawal_commission=$spc;
	$rwallet=$withdrawal_commission;
	if($withdrawal_commission!='' && $withdrawal_commission!=0)
	{

		
		
    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

	mysql_query("update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");

    mysql_query("insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','0','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");	



	}

}
/* Sponsor Commission Code Ends Here*/




function commission_level($user1,$package,$amount,$invoice_no)
{
$user=$user1;
$date=date('Y-m-d');
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$invoice_no=$invoice_no;
$data_level1=mysql_query("select * from matrix_downline where down_id='$user' and level<10");
	while($data_level12=mysql_fetch_array($data_level1))
	{
	 $income_id=$data_level12['income_id'];
	 $userplan1=mysql_fetch_array(mysql_query("select * from user_registration where user_id='$income_id'"));
	 $userplan=$userplan1['user_plan'];

	 $level=$data_level12['level'];
	 $pay_status=$data_level12['pay_status'];
	 $id=$data_level12['id'];
     if($level==1)
     {
	 $spc=3;
	 }
	 else if($level==2)
     {
	  $spc=3;
	 
	 }
	  else if($level==3)
     {
	  $spc=3;
	 
	 }
	 else if($level==4)
     {
	  $spc=2;
	 
	 }
	 else if($level==5)
     {
	  $spc=2;
	 
	 }
	 else if($level==6)
     {
	  $spc=2;
	 
	 }
	
	 else
     {
	 $spc=0;
	 
	 }





     
	 $withdrawal_commission=$spc;




	if($withdrawal_commission!='' && $withdrawal_commission>0)

	{

	mysql_query("update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");

    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

	mysql_query("insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','$income_id','$user','$date','Leadership Bonus','Leadership Bonus','Leadership Bonus','Leadership Bonus','$invoice_no','Team Bonus','0','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");	

	
	
    
	}

}

}



?>