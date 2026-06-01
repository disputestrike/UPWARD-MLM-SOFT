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

                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and user_status=0");
                                  $total_sum=0;
                                  while($data1=mysqli_fetch_array($data))
                                    {
                                        
                                    $deductions=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from autoshop_commission where id='1'")); 
                                    $deduction=$deductions['amount'];
                                    $direct=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT id from user_registration where ref_id='".$data1['user_id']."' and user_rank_name!='Free User'"));
                                                                          // $next_date = date('Y-m-d', strtotime($data1['activation_date'] . ' +1 day'));
                                    $occDate=$data1['activation_date'];
                                    $forOdNextMonth= date("Y-m-d", strtotime("+1 month", strtotime($occDate)));
                                    $date=$frm;
                                     
                                        /*if($data1['block_date']!=''){
                                             $block_date=$data1['block_date'];
                                             $block_date=" and receive_date>='$block_date'"; 
                                        }else{
                                             $block_date='';
                                        }*/
                                     		
                        

                              $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Start Income' and status=1 ")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                                 $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Mentorship Bonus' and status=1 ")); 
                                 if($data19['leadtot5']!='')
                                {
                                  $tot3 = $data19['leadtot5'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }
                                        $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where user_id='".$data1['user_id']."' and ttype='Binary Income' and status=1 ")); 
                                 if($data11['leadtot1']!='')
                                {
                                  $tot1 = $data11['leadtot1'];
                                }
                                else
                                {
                                  $tot1 = 0;
                                }
                               $data20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Bonus' and status=1")); 
                                 if($data20['leadtot5']!='')
                                {
                                  $tot4 = $data20['leadtot5'];
                                }
                                else
                                {
                                  $tot4 = 0;
                                }
                                
                                
                             
                              $data18a=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Leadership Match Bonus' and status=1")); 
                                 if($data18a['leadtot5']!='')
                                {
                                  $tot5 = $data18a['leadtot5'];
                                }
                                else
                                {
                                  $tot5 = 0;
                                }
                                
                                
                                
                               $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Rank Achievement Bonus' and status=1")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot6 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot6 = 0;
                                }
                                
                                 $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Retail Bonus' and status=1 ")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot7 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot7 = 0;
                                }

                                   $data20ass=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Global Leadership Bonus' and status=1")); 
                                 if($data20ass['leadtot5']!='')
                                {
                                  $tot8 = $data20ass['leadtot5'];
                                }
                                else
                                {
                                  $tot8 = 0;
                                }
                               
                                if($tot1>0 || $tot2>0 || $tot3>0 || $tot4>0 || $tot5>0 || $tot6>0 || $tot7>0 || $tot8>0)
                                {
                                    $total_amt=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8; 
                                    $total_amt=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8; 
                                    $tot_amount_dec=$total_amt*$deduction/100;
                                    $tot_amount=$total_amt-$tot_amount_dec;

                                $dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from id_proof_list where user_id='".$data1['user_id']."' and status=1"));
                                $dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from pancard_proof_list where user_id='".$data1['user_id']."' and status=1 "));
                                $dataq3=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from address_proof_list where user_id='".$data1['user_id']."' and status=1 "));
                                $dataq4=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from bank_statement_proof_list where user_id='".$data1['user_id']."' and status=1 "));

                         
                                $content .= escape_csv_value(trim($data1['user_id'])).",";
                                $content .= escape_csv_value(trim($data1['country'])).",";
                                $content .= escape_csv_value($data1['first_name']." ".$data1['last_name']).",";
                                
                                // $content .= "'".escape_csv_value(trim($bank['ac_no'])).",";
                                // $content .= escape_csv_value(trim($bank['swift_code'])).",";
                                // $content .= escape_csv_value(number_format($total1,2)).",";
                                // $content .= escape_csv_value($bank['bank_nm']).",";
                                // $content .= escape_csv_value($bank['branch_nm']).",";
                                // $content .= escape_csv_value(trim($data1['username'])).",";
                                	            
                                $content .= escape_csv_value(number_format($tot7,2)).",";
                                $content .= escape_csv_value(number_format($tot2,2)).",";
                                $content .= escape_csv_value(number_format($tot3,2)).",";
                                $content .= escape_csv_value(number_format($tot1,2)).",";
                                $content .= escape_csv_value(number_format($tot4,2)).",";
                                $content .= escape_csv_value(number_format($tot5,2)).",";
                                $content .= escape_csv_value(number_format($tot6,2)).",";
                                $content .= escape_csv_value(number_format($tot8,2)).",";
                                $content .= escape_csv_value(number_format($total_amt,2)).",";
                                $content .= escape_csv_value(number_format($tot_amount_dec,2).'('.$deduction.'%)').",";
                                $content .= escape_csv_value(number_format($tot_amount,2)).",";

                                    	    
                              		        
                                    //if($dataq1>0 && $dataq2>0 && $dataq4>0){ $content .= escape_csv_value('Approved').","; }else{ $content .= escape_csv_value('Pending').",";}
                                    	   //$content .= escape_csv_value($data1['first_name']."".$data1['last_name']).",";
                                    	   //  $content .= escape_csv_value(number_format($tot1,2)).",";
                                             
                                        // if($dataq1>0 && $dataq2>0 && $dataq4>0){ $content .= escape_csv_value('Approved').","; }else{ $content .= escape_csv_value('Pending').",";}
                                        //  $content .= escape_csv_value($date).",";

                                $content .= "\n";
                                  } 

                                }      
            
//$title .= "Userid,Name,Ac No,IFSC,Matching Income,Total,KYC Status"."\n";
//$title .= "Userid,Name,Ac No,IFSC,Total,KYC Status"."\n";


// $title .= "Userid, Full Name, Ac No, IFSC, Amount, Bank Name, Branch Name, Username, KYC Status, Date"."\n";
$title .= "Userid, Country, Fullname, Retail Bonus, Fast Start, Fast Mentorship, infinity team, unilevel team, genrational matching, rank achievement,global leadership bonus, total,autoship deduction amount,payable"."\n";



//$title .= "Userid,Beneficiary Name,Beneficiary Ac No,Bank Name,Branch Name,IFSC,KYC Status,Matching Income,Total"."\n";
echo $title;
echo $content;

?>