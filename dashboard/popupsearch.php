<?php
include("includes/header.php");

if(isset($_POST['bank']))
{

	 $username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_POST['bank']));

	if ($username!='') {
	$sql = "SELECT distinct(bank) FROM `bank_datails` WHERE `bank` LIKE '$username%'";
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql) ;
	}else{
	$sql = "SELECT distinct(bank) FROM `bank_datails`";
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
	}
	if(mysqli_num_rows($myquery)!=0)
	{
		while($row = mysqli_fetch_array($myquery))
		{
			echo '<li>'.$row['bank'].'</li>';
		}
	}
	else
	{
		
	}
}





?>