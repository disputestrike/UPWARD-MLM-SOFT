<?php
// define path constant for include file
define('ABSPATH','../lib/');

// include main file
include(ABSPATH.'functions.php'); 

// check point for login user and logout user

if( isset($_POST['username']) && isset($_POST['password']) && isset($_POST['action']) && isset($_POST['token']) ){
    

	
	if( !empty($_POST['username']) && !empty($_POST['password']) && !empty($_POST['action']) && !empty($_POST['token']) ){
	        
		// check token no and hit url
		if( $_POST['token'] == $_SESSION['rand_no']){
		
			// check user credential
			$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['username']);
			$password = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['password']);
			/* security: removed debug echo of the submitted password */
// $password1= hash("sha256",$password);
$password1= $password;
// echo $password1;die;
//echo $username; print_r("<br/>");echo $password;print_r("<br/>");echo $password1;exit();
			$condition = " where username ='".$username."'"; // fetch by username; verify password in PHP
			$args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
		
			if($args_user['username']){
				
				// check password: bcrypt hash if migrated, else legacy plaintext (auto-upgraded on login)
				$stored = (string)$args_user['password'];
				$ok = false;
				if( password_get_info($stored)['algo'] ){
					$ok = password_verify($password1, $stored);
				} else if( hash_equals($stored, (string)$password1) ){
					$ok = true;
					$mxDb->update_record('admin', array('password'=>password_hash($password1, PASSWORD_DEFAULT)), " username ='".$username."'");
				}
				if( $ok ){
					
					unset($_SESSION['salt']);
					unset($_SESSION['rand_no']);
					
					// check admin account status
					if( $args_user['stutus'] == 0 ){
						
						// update login of user
						$condition = " username ='".$username."'";
						$update_array = array('last_login'=>date('Y-m-d H:i:s'),'login_status'=>1);
						if($mxDb->update_record('admin', $update_array, $condition)){
								
							$_SESSION['token_id'] = md5($args_user['user_id']);
							$_SESSION['user_id'] = $args_user['user_id'];
							
							header("Location:index.php");
						
						}
						else{
							header("Location:login.php?msg=Login Failed. Please try again");
						}
					}
					else{
						header("Location:login.php?msg=Your account is suspent contact to Super admin");
					}
				}
				else{
					header("Location:login.php?msg=Your password is incorrect");
				}
				
			}
			else{
				header("Location:login.php?msg=Please enter correct username");
			}
		}
		else{
			header("Location:login.php?msg=Please enter correct username and password !!");
		}
	}
	else
		header("Location:".$_SERVER['HTTP_REFERER']);
}



// logout user 
if(isset($_REQUEST['logout'])){
	
	$condition = " user_id ='".$_SESSION['user_id']."'";
	$update_array = array('last_logout'=>date('Y-m-d H:i:s'),'login_status'=>0);
	if($mxDb->update_record('admin', $update_array, $condition)){
		
		// destroy login session
		unset($_SESSION['token_id']);
		unset($_SESSION['user_id']);
		header("Location:login.php?msg=Logout successfully!");
	}
	else{
		header("Location:".$_SERVER['HTTP_REFERER']);
	}
}
?>