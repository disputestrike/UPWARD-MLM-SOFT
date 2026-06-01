<?php 
ob_start();
include("../lib/config.php");
/*   CSV Export*/
			  function escape_csv_value($value) {
    $value = str_replace('"', '""', $value); // First off escape all " and make them ""
    if(preg_match('/,/', $value) or preg_match("/\n/", $value) or preg_match('/"/', $value)) { // Check if I have any commas or new lines
        return '"'.$value.'"'; // If I have new lines or commas escape them
    } else {
        return $value; // If no new lines or commas just return the value
    }
}

function redirectURL($url) {
	    echo '<script> window.location.href="'.$url.'"
		</script>"';

}

header("Content-type: text/csv");
header("Content-Disposition: attachment; filename=weekly-payout-excel-reportss.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
 
  $date=date('Y-m-d');
    $query123=$_GET['date_r'];

    $sql=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User'");


                        $totc_unpaid = 0;
						$total = 0;
//$res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
                        while($data1=mysqli_fetch_assoc($sql))
                    {
  $bank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='".$data1['user_id']."'")); 
                       $occDate=$data1['activation_date'];
                        $forOdNextMonth= date("Y-m-d", strtotime("+1 month", strtotime($occDate)));                    
                        $direct=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT id from user_registration where ref_id='".$data1['user_id']."' and user_rank_name='Affiliate'"));
                        
                      
                            $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where user_id='".$data1['user_id']."' and ttype='Binary Income' and status=1 $query123")); 
                               if($data11['leadtot1']!='')
                              {
                                $tot1 = $data11['leadtot1'];
                              }
                              else
                              {
                                $tot1 = 0;
                              }
                              
                              
                             /* $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where user_id='".$data1['user_id']."' and ttype='Level Income' and status=1 $query123")); 
                               if($data19['leadtot1']!='')
                              {
                                $tot2 = $data19['leadtot1'];
                              }
                              else
                              {
                                $tot2 = 0;
                              }*/
                              
                              
                               /*$data12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Loality Income' and status=1 $query123")); 
                                 if($data12['leadtot5']!='')
                                {
                                  $tot3 = $data12['leadtot5'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }*/
                                
                               /* $data20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Perfomers Income' and status=1 $query123")); 
                                 if($data20['leadtot5']!='')
                                {
                                  $tot4 = $data20['leadtot5'];
                                }
                                else
                                {
                                  $tot4 = 0;
                                }
                                
                                
                                 $data21=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='BIKE FUND' and status=1 $query123")); 
                                 if($data21['leadtot5']!='')
                                {
                                  $tot5 = $data21['leadtot5'];
                                }
                                else
                                {
                                  $tot5 = 0;
                                }
                                
                                
                                 $data22=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='CAR FUND' and status=1 $query123")); 
                                 if($data22['leadtot5']!='')
                                {
                                  $tot6 = $data22['leadtot5'];
                                }
                                else
                                {
                                  $tot6 = 0;
                                }
                                
                                 $data23=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='HOME FUND' and status=1 $query123")); 
                                 if($data23['leadtot5']!='')
                                {
                                  $tot7 = $data23['leadtot5'];
                                }
                                else
                                {
                                  $tot7 = 0;
                                }*/
                              



$dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from id_proof_list where user_id='".$data1['user_id']."' and status=1"));
$dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from pancard_proof_list where user_id='".$data1['user_id']."' and status=1 "));
$dataq3=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from address_proof_list where user_id='".$data1['user_id']."' and status=1 "));
$dataq4=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from bank_statement_proof_list where user_id='".$data1['user_id']."' and status=1 "));

                                // if($tot1>0 || $tot2>0 || $tot3>0 || $tot4>0 || $tot5>0 || $tot6>0 || $tot7>0)
                                if($tot1>0 || $tot2>0 || $tot3>0 || $tot4>0 || $tot5>0 || $tot6>0 || $tot7>0)
                                {
                                            $total=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7;
                                			$total1=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7;
                                		
                                	         $content .= escape_csv_value(trim($data1['user_id'])).",";
                                	         $content .= escape_csv_value($data1['first_name']." ".$data1['last_name']).",";
                                	          $content .= "'".escape_csv_value(trim($bank['ac_no'])).",";
                                	           $content .= escape_csv_value(trim($bank['swift_code'])).",";
                                	           $content .= escape_csv_value(number_format($total1,2)).",";
                                	         
                                	         $content .= escape_csv_value($bank['bank_nm']).",";
                                    	     $content .= escape_csv_value($bank['branch_nm']).",";
                                    	     $content .= escape_csv_value(trim($data1['username'])).",";
                                	            
                              	         //  $content .= escape_csv_value(number_format($tot1,2)).",";
                        	               //  $content .= escape_csv_value(number_format($tot2,2)).",";
                    	                   //  $content .= escape_csv_value(number_format($tot3,2)).",";
          	                             //  $content .= escape_csv_value(number_format($tot4,2)).",";
                                        //   $content .= escape_csv_value(number_format($tot5,2)).",";
                                           // $content .= escape_csv_value(number_format($tot6,2)).",";
                                          // $content .= escape_csv_value(number_format($tot7,2)).",";
                               //$content .= escape_csv_value($bank['acc_name']).",";
                                             // $content .= escape_csv_value(trim($bank['ac_no'])).",";
                                           
                                    	    
                              		        
                                    //if($dataq1>0 && $dataq2>0 && $dataq4>0){ $content .= escape_csv_value('Approved').","; }else{ $content .= escape_csv_value('Pending').",";}
                                    	   //$content .= escape_csv_value($data1['first_name']."".$data1['last_name']).",";
                                    	   //  $content .= escape_csv_value(number_format($tot1,2)).",";
                                             
                                        if($dataq1>0 && $dataq2>0 && $dataq4>0){ $content .= escape_csv_value('Approved').","; }else{ $content .= escape_csv_value('Pending').",";}
                                         $content .= escape_csv_value($date).",";

                                					 $content .= "\n";
                                  } 
                          

                         }
            
//$title .= "Userid,Name,Ac No,IFSC,Matching Income,Total,KYC Status"."\n";
//$title .= "Userid,Name,Ac No,IFSC,Total,KYC Status"."\n";


$title .= "Userid, Full Name, Ac No, IFSC, Amount, Bank Name, Branch Name, Username, KYC Status, Date"."\n";



//$title .= "Userid,Beneficiary Name,Beneficiary Ac No,Bank Name,Branch Name,IFSC,KYC Status,Matching Income,Total"."\n";
echo $title;
echo $content;

?>