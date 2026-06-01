<?php include("includes/header.php");

if(!$_SESSION['userpanel_user_id'])
{
 header('location:login.php');
}
if($_POST['valid']=='')
{
$idd=$f['user_id'];
$s=mysqli_query($GLOBALS['___mysqli_ston'], "select * from user_registration where user_id='$idd'");

$f=mysqli_fetch_array($s);
$name=$f['username'];

$last=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets order by id desc limit 1"));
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

if (!empty($_FILES['filed07']['name']))
{
	
	$screen=$_FILES['filed07']['name'];
	$tmp=$_FILES['filed07']['tmp_name'];
	$loc='images/'.$screen;
	
$filename12 = time()."main_".$_FILES["filed07"]["name"];


  $target_dir = "images/";
$target_file = $target_dir . basename($_FILES["filed07"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
&& $imageFileType != "gif") {
  
    header("location:support.php?msg=Sorry, file not  allowed.");
       exit();
}
	move_uploaded_file($tmp, $loc);

}else
{
	$screen='';
}




$message=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_REQUEST['filed06']);
$create_date=date('Y-m-d h:i:s');

 if (preg_match('/(\w)\1{10,}/', $message)) {
   $msg="Repeated characters Occured More than 10 times";
        header("location:support.php?msg=$msg");die;
}

$query="INSERT INTO tickets(user_id,user_name,subject,tasktype,description,image,t_date,ticket_no) VALUES('$idd','$name','$subject','$category','$message','$screen','$create_date','$tic')";

$res=mysqli_query($GLOBALS['___mysqli_ston'], $query) or die("Error");
$msg="Ticket Submitted Successfully !";
if($res)
{
	header("location:support.php?msg=$msg");
}
}
else
{
$category=$_REQUEST['category'];
$subject=$_REQUEST['filed01'];
$message=$_REQUEST['filed06'];
$create_date=date("Y-m-d h:i:s");
$query=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets order by id desc limit 1"));
$s=mysqli_query($GLOBALS['___mysqli_ston'], "select * from user_registration where user_id='$idd'");
$f=mysqli_fetch_array($s);
$name=$f['username'];
$tic=$_POST['valid'];
$query="INSERT INTO tickets(user_id,user_name,subject,tasktype,description,t_date,ticket_no) VALUES('$idd','$name','$subject','$category','$message','$create_date',$tic)";

$res=mysqli_query($GLOBALS['___mysqli_ston'], $query) or die("Error"); 
      
      
        $msg="Ticket Updated Successfully !";
    	header("location:support.php?msg=$msg");
}

?>