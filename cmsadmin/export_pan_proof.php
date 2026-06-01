<?php 
ob_start();
include_once("../lib/config.php");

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
			     $sql="SELECT * from pancard_proof_list where status='1'";
                 $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
               
                 while($row=mysqli_fetch_assoc($res))
                 {
                      $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='".$row['user_id']."'"));
                if($row['pancard_name']==''){
                                     $full=$dataq1['first_name']." ".$dataq1['last_name'];
                                      
                                      }else{
                                     $full=$row['pancard_name'];
                                          
                                      }    
                       $content .= escape_csv_value($ii).",";
                    	//$content .= escape_csv_value(date('m/d/Y',strtotime($row['lead_generation_date ']))).",";
                    	$content .= escape_csv_value($row['user_id']).",";
                    
                    	$content .= escape_csv_value($dataq1['username']).",";
                    	
                    	$content .= escape_csv_value($full).",";
                    	$content .= "'".escape_csv_value($row['pancard_number']).",";
                    	$content .= escape_csv_value($row['admin_date']).",";

                        	//$content .= escape_csv_value($row['phoner']).",";
                        	
                        	//$content .= escape_csv_value($row['country']).",";
                             //$content .= escape_csv_value($row['mem_status']).",";
                             // $content .= escape_csv_value($row['ref_id']).",";
                            //   $content .= escape_csv_value($user['username']).",";
                            //   $content .= escape_csv_value($row['email']).",";
                            //  $content .= escape_csv_value($row['telephone']).",";
                        
                            //   $content .= escape_csv_value($row['address']).",";
                            //   $content .= escape_csv_value($user['country']).",";
                            //   $content .= escape_csv_value($row['state']).",";
                            //  $content .= escape_csv_value($row['city']).",";
                        
                            //  $content .= escape_csv_value($row['dob']).",";
                            //   $content .= escape_csv_value($row['sex']).",";
                            //   $content .= escape_csv_value($row['binary_pos']).",";select * from poc_registration
                               
                        
                              //$content .= escape_csv_value($data1['package_name']).",";
                             
                             
                             
                        // 		 $content .= escape_csv_value(date('m/d/Y',strtotime($row['registration_date']))).",";
                        // 		  $content .= escape_csv_value(date('m/d/Y',$row['activation_date'])).",";
                        
                        
                        
                        // 		 if($row['user_status']=='0')
                        //             {   
                        //               $status_d='Active';
                        //           }
                        //           else{
                                        	
                        //                 		$status_d='Inactive';
                                        		
                        //                 }
                        
                                          
                        //           $content.=escape_csv_value($status_d).","; 
                        		  // $content .= escape_csv_value($row['user_status']).",";
                        		    
	  
	  
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No ,Distributor ID,Username,Pan Card Name, Pan Card Number,Approve Date"."\n";
echo $title;
echo $content;

?>