<?php 
ob_start();
exit;
include_once("../lib/config.php");

			     $sql="select * from level_income_binary where income_id = '123456'";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
                    
                    
                    $sql1="select * from user_registration where user = '123456'";
                    $res1=mysqli_query($GLOBALS["___mysqli_ston"], $sql1);
                    $key = 1;
                    
                    
                    
while($row1=mysqli_fetch_assoc($res))
{
    
    $count = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id = '".$row1['down_id']."'"));
    
    if($count == 0){
        echo $row1['down_id'].'<br>';
    }
    
    // echo $key .'--'. $row1['down_id'].'<br>';
    // $key++;
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from amount_detail where user_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from credit_debit where user_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from final_e_wallet where user_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from manage_bv_history where downline_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from matrix_downline where down_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from user_registration where user_id='".$row1['down_id']."'");
     
    //  mysqli_query($GLOBALS["___mysqli_ston"], "delete from level_income_binary where down_id='".$row1['down_id']."'");
     
     
    
}




exit;

error_reporting(0);
   
/*   CSV Export*/
function escape_csv_value($value) 
{
	$value = str_replace('"', '""', $value); // First off escape all " and make them ""
	if(preg_match('/,/', $value) or preg_match("/\n/", $value) or preg_match('/"/', $value))
	{ // Check if I have any commas or new lines
		return '"'.$value.'"'; // If I have new lines or commas escape them
	} 
	else 
	{
		return $value; // If no new lines or commas just return the value
	}
}

function redirectURL($url) 
{
	$url=$_SERVER['HTTP_REFERER'];
    echo '<script> window.location.href="'.$url.'"</script>"';
}

header("Content-type: text/csv");
header("Content-Disposition: attachment; filename=exportSponsorIncome.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			     //$sql="select * from user_registration where binary_pos = 'left'";
			     $sql="select * from level_income_binary where income_id = '123456' and leg='left'";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row1=mysqli_fetch_assoc($res))
{
    $row=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row1['down_id']."'"));
     $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select username from user_registration where user_id='".$row['ref_id']."'")); 
     
     $user1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select username from user_registration where user_id='".$row['nom_id']."'")); 
      $user['username'];

     

$content .= escape_csv_value($ii).",";
	//$content .= escape_csv_value(date('m/d/Y',strtotime($row['lead_generation_date ']))).",";
	$content .= escape_csv_value($row['user_id']).",";

	$content .= escape_csv_value($row['username']).",";
	
	$content .= escape_csv_value($row['first_name']." ".$row['last_name']).",";
	$content .= escape_csv_value($row['user_rank_name']).",";
	//$content .= escape_csv_value($row['email']).",";

	//$content .= escape_csv_value($row['phoner']).",";
	
	//$content .= escape_csv_value($row['country']).",";
     //$content .= escape_csv_value($row['mem_status']).",";
      $content .= escape_csv_value($row['ref_id']).",";
       $content .= escape_csv_value($user['username']).",";
       $content .= escape_csv_value($row['nom_id']).",";
       $content .= escape_csv_value($user1['username']).",";
       $content .= escape_csv_value($row['email']).",";
     $content .= escape_csv_value($row['telephone']).",";

      $content .= escape_csv_value($row['address']).",";
       $content .= escape_csv_value($user['country']).",";
       $content .= escape_csv_value($row['state']).",";
     $content .= escape_csv_value($row['city']).",";

     $content .= escape_csv_value($row['dob']).",";
       $content .= escape_csv_value($row['sex']).",";
       $content .= escape_csv_value($row['binary_pos']).",";
       

      //$content .= escape_csv_value($data1['package_name']).",";
     
     
     
		 $content .= escape_csv_value(date('m/d/Y',strtotime($row['registration_date']))).",";



		 if($row['user_status']=='0')
            {   
               $status_d='Active';
           }
           else{
                	
                		$status_d='Inactive';
                		
                }

                  
           $content.=escape_csv_value($status_d).","; 
		  // $content .= escape_csv_value($row['user_status']).",";
		    
	  
	  
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No ,Userid,Username,Member Name,Member Rank,Sponser Id,Sponser Username,Placement Id,Placement Username,Email,Contactno,Address,Country,State,City,Date Of Birth,Gender,Binary Position ,Registration Date,Status  "."\n";
echo $title;
echo $content;

?>