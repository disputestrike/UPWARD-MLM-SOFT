<?php include("includes/header.php");

if(!$_SESSION['userpanel_user_id'])
{
 header('location:login.php');
}


$ticket_id=mysqli_real_escape_string($GLOBALS['___mysqli_ston'], $_GET['id']);

if (is_numeric($ticket_id) && $ticket_id!="")
{
	$q1=mysqli_query($GLOBALS['___mysqli_ston'], "UPDATE tickets SET status ='0' WHERE ticket_no='".$ticket_id."' AND user_id='".$f['user_id']."'");
	if($q1)
	{
		$msg="Ticket Opened Successfully";
		header("location:close-ticket-manage.php?msg='".$msg."'");
	}
	else
	{
		$msg="Something Goes Wrong";
		header("location:close-ticket-manage.php?msg='".$msg."'");
	}
}
else
{
	    $msg="Inavalid Ticket ID";
		header("location:close-ticket-manage.php?msg='".$msg."'");
}
?>