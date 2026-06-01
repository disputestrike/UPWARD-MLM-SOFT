<?php
ob_start();
include("../lib/config.php");
$id=$_GET['id'] ;
$del=$_GET['del'] ;

if ($del==1) {
	$query=mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE testimonial SET status='0' where id='$id'") ;

if($query) {

	header('location:open-testimonial.php') ;
}
}

}
exit() ;
?>