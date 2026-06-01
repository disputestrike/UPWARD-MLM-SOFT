<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from gallery_cont where id='".$_GET['id']."'");
header("location:manage_gallery.php?msg=Image Deleted Successfully!");
?>