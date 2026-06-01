<?php
include("../lib/config.php");
$ids=$_GET['id'];
//echo $ids; die;
if($ids!='')
{
	
  	$query1 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$ids'")) ;
    $detail = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$ids'")) ;
    
  	if($query1>0)
  	{
  		
      $query11 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='$ids'"));
      if($query11>0)
      {
      	header("location:member-list.php?msg=Unable to delete");
  		exit;
      }
      else
      {
      	
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from level_income_binary where down_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from matrix_downline where down_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from user_registration where user_id='$ids'");
        
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from final_e_wallet where user_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from registration_wallet where user_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from shopping_e_wallet where user_id='$ids'");
          
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from manage_bv_history where downline_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from rank_achiever where user_id='$ids'");
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from credit_debit where user_id='$ids'");
           
          mysqli_query($GLOBALS["___mysqli_ston"], "delete from lifejacket_subscription where user_id='$ids'");

         $str="insert into delete_user set user_id='".$ids."', date='".date('Y-m-d')."', type='".$detail['user_rank_name']."'";
         $res=mysqli_query($GLOBALS["___mysqli_ston"], $str);

           header("location:member-list.php?msg=User deleted successfully");
  		exit;

      }

  	}
  	else
  	{
  		header("location:member-list.php?msg=Unable to delete");
  		exit;
  	}

}	
?>