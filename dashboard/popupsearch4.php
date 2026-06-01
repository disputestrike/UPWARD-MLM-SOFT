<?php
include('../lib/config.php');

if(isset($_POST['ifbranch']))
{	
	$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_POST['ifbranch']));
	$sql = "SELECT ifsc FROM `bank_datails` WHERE `branch` ='$username' and bank='".$_POST['ifbank']."' and city='".$_POST['ifcity']."' and state='".$_POST['ifstate']."'";
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
		while($row = mysqli_fetch_assoc($myquery))
		{
			echo $row['ifsc'];
		}
}


?>