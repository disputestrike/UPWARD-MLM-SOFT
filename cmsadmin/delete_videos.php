<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from web_videos where id='".$_GET['id']."'");
header("location:manage_video_gallery.php?msg=Videos Deleted Successfully!");
?>