<?php
	include("../lib/config.php");
	//$_SESSION['sponsorid']=$_POST['sponsorid'];
	//check we have username post var
	if(isset($_POST["siddd"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	//try connect to db
	//trim and lowercase username
	$sponsorid =  strtolower(trim($_POST["siddd"])); 
	//sanitize username
	$sponsorid = filter_var($sponsorid, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db
	//$results = mysql_query("SELECT * FROM user_registration WHERE ((user_id='$sponsorid' or username='$sponsorid') and  user_status=0 and user_rank_name!='Free User')");


	$resos=mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='$sponsorid' || username='$sponsorid'");
	//return total count
	$username_exist = mysqli_num_rows($resos); //total records
	$row_ref=mysqli_fetch_assoc($resos);
	//if value is more than 0, username is not available
	if($username_exist==0) {
	echo "<font color='#FF0000'><strong>"."  Sponsor Not Available !"."</strong></font>";
	}else{
	echo "<font color='#009999'><strong>".  $row_ref['first_name']." ".$row_ref['last_name']." Is Your Sponsor !</strong></font>";
	}
	//close db connection
	}
?>