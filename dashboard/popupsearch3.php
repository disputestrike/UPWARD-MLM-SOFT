<?php
include('../lib/config.php');


if(isset($_POST['branch']))
{	
	$username = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_POST['branch']));
	if ($username!='') {
		$sql = "SELECT distinct(branch),ifsc FROM `bank_datails` WHERE `branch` LIKE '$username%' and city='".$_POST['branchcity']."' and state='".$_POST['branchstate']."' and bank='".$_POST['branchbank']."'";
	}else{
	$sql = "SELECT distinct(branch),ifsc FROM `bank_datails` WHERE city='".$_POST['branchcity']."' and state='".$_POST['branchstate']."' and bank='".$_POST['branchbank']."'";	
	}
	
	$myquery = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
	if(mysqli_num_rows($myquery)!=0)
	{
		while($row = mysqli_fetch_array($myquery))
		{
			echo '<li data-ifsc="'.$row['ifsc'].'" class="brch" >'.$row['branch'].'</li>';
			
		}
	}
	else
	{
		
	}
}



?>