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
			     $sql="select * from user_registration where kyc_status=0 order by id desc";
                 $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
               
                 while($row=mysqli_fetch_assoc($res))
                 {
                     
                    $dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'], "select * from id_proof_list where user_id='".$row['user_id']."' and status=0"));
                    $dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'], "select * from pancard_proof_list where user_id='".$row['user_id']."' and status=0 "));
                 
                    $dataq4=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'], "select * from bank_statement_proof_list where user_id='".$row['user_id']."' and status=0 "));
                    
                    $dataq11=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from id_proof_list where user_id='".$row['user_id']."' and status=0"));
                    $dataq22=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from pancard_proof_list where user_id='".$row['user_id']."' and status=0 "));

                    $dataq44=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from bank_statement_proof_list where user_id='".$row['user_id']."' and status=0 "));
                    
                    if($dataq22['pancard_name']==''){
                                     $full=$row['first_name']." ".$row['last_name'];
                                      
                                      }else{
                                     $full=$dataq22['pancard_name'];
                                          
                                      }  
                
                 if($dataq1>0 || $dataq2>0 || $dataq4>0)
{     
   $content .= escape_csv_value($ii).",";
	//$content .= escape_csv_value(date('m/d/Y',strtotime($row['lead_generation_date ']))).",";
	$content .= escape_csv_value($row['user_id']).",";
	$content .= escape_csv_value($row['dob']).",";

	$content .= escape_csv_value($row['first_name']." ".$row['last_name']).",";

	$content .= "'".escape_csv_value($dataq11['id_number']).",";
$content .= "'".escape_csv_value($dataq22['pancard_number']).",";
$content .= escape_csv_value($full).",";
$content .= escape_csv_value($dataq44['bank_name']).",";
	
$content .= escape_csv_value($dataq44['acc_name']).",";
   $content .= "'".escape_csv_value($dataq44['ac_no']).",";
    $content .= escape_csv_value($dataq44['branch_nm']).",";
    $content .= escape_csv_value($dataq44['swift_code']).",";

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
}}
						
$title .= "Sr.No ,Userid,DOB,Username,ID Card No,Pan Card No,Pan Card Name,Bank Name,Account Name,Account NO,Branch Name,IFSC Code "."\n";
echo $title;
echo $content;

?>