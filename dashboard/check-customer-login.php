<?php
 	//echo "Sorry! Website is undermaintenance.";	  die; 
 	//exit;	  
	// header("location:../login.php");
// header("Location:../index.php");

 include("../lib/config.php");
 session_start();

 	$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['username']);
    $password = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['password']);

    $url=$_POST['url']; 
    if(!isset($url) && $url == ''){
        $url = $_SESSION['url'];
       
    }
   
    if($username!='' && $password!='' ){
			if(strlen($username) && strlen($password)){
			$query=mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_registration where ((user_status='0' && admin_status='0') && ((email = '$username' || username='$username' || user_id='$username') && password = '$password'))");
			$result=mysqli_fetch_array($query);
			if($num=mysqli_num_rows($query)){ 
				$user_id=$result['user_id'];
				$_SESSION['customer_name']=$result['username'];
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

				if($url!=''){  ?>
				
					<script type="text/javascript">
						window.location.href='../cart1.php';
					</script>
					<?php 	exit();  
				}else{ 	 ?>
				    <script type="text/javascript">
						 //window.location.href='dashboard/dashboard.php';
						  window.location.href='../customer/index.php';
					</script> 	
		         	<?php
				        exit();
				}
			}else{
				// header("location:login1.php?msg=wrong");
					header("location:perferred_login.php?msg=wrong");
	       	}
	 	} 
	}
	
?>