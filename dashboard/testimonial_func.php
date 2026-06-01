<?php
session_start();
include("../lib/config.php");
//include('../includes/all_func.php');
if(!$_SESSION['userpanel_user_id'])
{
 header('location:login.php');
}

$idd=$_SESSION['userpanel_user_id'];
$s=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$idd'");

$f=mysqli_fetch_array($s);
$name=$f['username'];

$last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from testimonial order by id desc limit 1"));
if($last['id']=='')
{
	$tic=1;
}
else
{
$tic=$last['id']+1;
}
$category=$_REQUEST['category'];
$subject=$_REQUEST['filed01'];
$message=$_REQUEST['filed06'];
$create_date=date("Y-m-d");


$filename12 = time()."main_".$_FILES["uploadedfile"]["name"];


 move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);



$query="INSERT INTO testimonial(user_id,user_name,subject,tasktype,description,t_date,ticket_no,image) VALUES('$idd','$name','$subject','$category','$message','$create_date',$tic,'$filename12')";

$res=mysqli_query($GLOBALS["___mysqli_ston"], $query) or die("Error");
$msg="Testimonial Submitted Successfully !";
if($res)
{
	header("location:testimonial.php?msg=$msg");
}

?>