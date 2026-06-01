<?php 
ob_start(); 
session_start();
include("lib/config.php");
$url=$_SERVER['REQUEST_URI'];
// if (@$_SERVER['SCRIPT_URL'] == '/default.asp'){
// header("Location:index.php");
// }
 $url_brk=explode("/",$url);
 $user_name=$url_brk[3];
$user_name=$_GET['url'];
   $str_ref="select * from user_registration where username='$user_name' and user_status='0'";
   //echo $str_ref;exit;
   $res_ref=mysqli_query($GLOBALS["___mysqli_ston"], $str_ref);
   //echo mysql_num_rows($res_ref);exit;
   if(mysqli_num_rows($res_ref) > 0)
   {
   	   $row_ref=mysqli_fetch_array($res_ref);
	   $fname=$row_ref['username'];
	   $image=$row_ref['image'];
	   $aboutus=$row_ref['aboutus'];
	   $user_rank_name=$row_ref['user_rank_name'];
	   $full_name=$fname;
	    $full_name1=$row_ref['first_name']." ".$row_ref['last_name'];
	   $userid=$row_ref['user_id'];
  	  
	  /* if($row_ref['mem_status']==1){*/
	   $_SESSION['Ref_Id']=$userid;
	   $_SESSION['Ref_Name']=$full_name;
	   $_SESSION['full_name']=$full_name1;
	   $_SESSION['image']=$image;
	   $_SESSION['aboutus']=$aboutus;
	   
	header("location:dashboard/register.php");
	exit();	   

}
else
{
	header("location:index.php");
	
?>
<script type="text/javascript">
//alert("Your Account Has Been Not Authorized To Use This Link.");
location.href='index.php';
</script>
<?php
}
?>