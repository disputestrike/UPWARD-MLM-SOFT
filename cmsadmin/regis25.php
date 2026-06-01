<?php
	include("../lib/config.php");
	$_SESSION['impno']=$_POST['impno'];
	//check we have impno post var
	if(isset($_POST["impno"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	//try connect to db
	//trim and lowercase impno
	$impno =  strtolower(trim($_POST["impno"])); 
	//sanitize impno
	$impno = filter_var($impno, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check impno in db
	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM pins WHERE imps='$impno' AND status!='2'");
	//return total count
	$impno_exist = mysqli_num_rows($results); //total records

	//if value is more than 0, impno is not available
	       
           while($usist=mysqli_fetch_array($results))
           {
                    $data[]=$usist['receiver_id'];
           }
	 
	

    echo json_encode($data);

	// else{
	// echo "<font color='#FF0000'><strong>"."  User Not Available"."</strong></font>";
	// }
	//close db connection
	}
?>