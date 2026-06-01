<?php
include('../lib/config.php');

if(isset($_POST['state']))
{	
	$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_POST['state']));
	if ($username!='') {
	$sql = "SELECT distinct(state) FROM `bank_datails` WHERE `state` LIKE '$username%' and bank='".$_POST['bank']."'";
	}else{
	$sql = "SELECT distinct(state) FROM `bank_datails` WHERE bank='".$_POST['bank']."'";	
	}
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
	if(mysqli_num_rows($myquery)!=0)
	{
		while($row = mysqli_fetch_array($myquery ))
		{
			echo '<li >'.$row['state'].'</li>';
		}
	}
	else
	{
	
	}
}




?>