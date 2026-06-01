<?php
session_start();

include("../lib/config.php");
if(isset($_SESSION['customerr_id']) && $_SESSION['customerr_id'] != "")
{
	$idd = $_SESSION['customerr_id'];

	$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_registration where (user_id='$idd' OR username='$idd')"));
	$userimage = $f['image'];
	$userid=$f['user_id'];

	if($userimage !='' && file_exists('images/'.$userimage))
	{
		$userimage = 'images/'.$userimage;
	} 
	else
	{
		if($f['sex'] == 'male' || $f['sex'] == 'Male')
		{
			$userimage = "avatar_04.png";	
		}
		else if($f['sex'] == 'female' || $f['sex'] == 'Female')
		{
			$userimage = "avatar_04.png";		
		}
		else
		{
			$userimage = "avatar_04.png";	
		}
	}
}
else
{
	echo "<script language='javascript'>window.location.href='../logoutguest.php';</script>";exit;
}
if($_SESSION['currency']!='')
{
    $countrycuurency='USD';
    $cntryexrate=1;

}

else
{
     $countrycuurency='USD';
     $cntryexrate='1';
}

?>