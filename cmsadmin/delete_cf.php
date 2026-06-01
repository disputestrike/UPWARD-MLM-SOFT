<?php
ob_start();
include("../lib/config.php");
if($_GET['id']!=''){
 mysqli_query($GLOBALS["___mysqli_ston"], "delete from manage_bv_history where id='".$_GET['id']."'");
}
header("location:carry_forword_history.php?msg=Deleted Successfully!");
?>