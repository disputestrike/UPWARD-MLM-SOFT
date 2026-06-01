<?php
	include("../lib/config.php");

    $User=$_GET['user'];
    $status=$_GET['status'];
    $rank=$_GET['rank'];
    
    //echo $rank; die;
    
    $issue_date=date("Y-m-d");
    if($status!='' && $rank!='' && $User!=''){
     //   echo "update rank_achiever set status='$status' where user_id='$User' and reward_id='$rank'"; die;
        mysqli_query($GLOBALS["___mysqli_ston"], "update rank_achiever set status='$status' where user_id='$User' and reward_id='$rank'");
        header("location:plan.php?msg=Status Updated!");
        exit();
    }
?>