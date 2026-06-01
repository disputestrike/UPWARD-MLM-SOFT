<?php
include('../lib/config.php');


if(isset($_POST['city']))
{	
	$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_POST['city']));
	if ($username!='') {
	$sql = "SELECT distinct(city) FROM `bank_datails` WHERE `city` LIKE '$username%' and state='".$_POST['citystate']."' and bank='".$_POST['citybank']."'";
	}else{
	$sql = "SELECT distinct(city) FROM `bank_datails` WHERE state='".$_POST['citystate']."' and bank='".$_POST['citybank']."'";	
	}
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
	if(mysqli_num_rows($myquery)!=0)
	{
		while($row = mysqli_fetch_array($myquery ))
		{
			echo '<li >'.$row['city'].'</li>';
		}
	}
	else
	{
		
	}
}




?>