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
header("Content-Disposition: attachment; filename=open-weekly-excel-reports.csv");
header("Pragma: no-cache");
header("Expires: 0");

		   if(isset($_POST['Show']))
		   {
			   $from=$_POST['from'];
               $end_date=$_POST['end_date'];
			   $id=$_POST['list'];
			   $query123=$_POST['qry'];
			   $date=date('Y-m-d');
			   $description=$_POST['description'];

			  

$sas=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT count(DISTINCT(`receive_date`)) as dd FROM `closing_credit_debit` WHERE 1")); 
$week="Week ".($sas['dd']+1);

			  	    $title = '';
             // $title .= "Userid,Matching Income,Referral Income,Reward Bonus,Pool Bonus,Royal Bonus,Level Income,Total,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,IFSC,Start Date,End Date"."\n";
                       // $title .= "Userid,Beneficiary Name,Beneficiary Ac No,Bank Name,Branch Name,IFSC,KYC Status,Matching Income,Total,Start Date,End Date"."\n"; 
             $title .= "Userid, Username, Full Name, Ac No,Swift code, Bank Name, Branch Name, Amount, Date"."\n";
         echo $title;
if(!empty($id))
{
    foreach($id as $check) 
    {
			  
      			$selectuser_id=$check;
      			$request_amount=$amount['amt'];
                $request_amount=$request_amount;// $sql = "select * from user_registration where user_rank_name='Affiliate' and master_account!='Sub Account' and  user_id='$check'";
                $sql = "select * from user_registration where user_rank_name!='Free User' and user_id='$check'";
                $res = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
						$totc_unpaid = 0;
						$total = 0;
						$content = '';

						while($data1=mysqli_fetch_assoc($res))
						{
						    $tot1 = 0;
                          $deductions=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from autoshop_commission where id='1'")); 
               $deduction=$deductions['amount'];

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

                              $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Start Income' and status=1 $block_date $query123")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                                 $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Mentorship Bonus' and status=1 $query123")); 
                                 if($data19['leadtot5']!='')
                                {
                                  $tot3 = $data19['leadtot5'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }
                                
                               $data20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Bonus' and status=1 $block_date $query123")); 
                                 if($data20['leadtot5']!='')
                                {
                                  $tot4 = $data20['leadtot5'];
                                }
                                else
                                {
                                  $tot4 = 0;
                                }
                                
                                
                             
                              $data18a=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Leadership Match Bonus' and status=1 $block_date $query123")); 
                                 if($data18a['leadtot5']!='')
                                {
                                  $tot5 = $data18a['leadtot5'];
                                }
                                else
                                {
                                  $tot5 = 0;
                                }
                                
                                
                                
                               $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Rank Achievement Bonus' and status=1 $block_date $query123")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot6 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot6 = 0;
                                }
                                
                                 $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Retail Bonus' and status=1 $block_date $query123")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot7 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot7 = 0;
                                }
                               
                                
                                   $data20ass=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Global Leadership Bonus' and status=1 $block_date $query123")); 
                                 if($data20ass['leadtot5']!='')
                                {
                                  $tot8 = $data20ass['leadtot5'];
                                }
                                else
                                {
                                  $tot8 = 0;
                                }
                            
                                $dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from id_proof_list where user_id='".$data1['user_id']."' and status=1"));
                                $dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from pancard_proof_list where user_id='".$data1['user_id']."' and status=1 "));
                                $dataq3=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from address_proof_list where user_id='".$data1['user_id']."' and status=1 "));
                                $dataq4=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from bank_statement_proof_list where user_id='".$data1['user_id']."' and status=1 "));

                                // if($tot1>0 || $tot2>0 || $tot3>0 || $tot4>0 || $tot5>0 || $tot6>0 || $tot7>0)
                                if($tot1>0 || $tot2>0 || $tot3>0 || $tot4>0 || $tot5>0 || $tot6>0 || $tot7>0 || $tot8>0)
                                {
                                           
                                            $total=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8;
                                			$total1=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8;
                                		
                                  $tot_amount_dec=$total*$deduction/100;
                                   $tot_amount=$total-$tot_amount_dec;
                             
                                	$content .= escape_csv_value(trim($data1['user_id'])).",";
                                	$content .= escape_csv_value($data1['username']).",";
                                	$content .= escape_csv_value($data1['first_name']." ".$data1['last_name']).",";
                                    //$content .= escape_csv_value(trim($bank['ac_no'])).",";
                                    $content .= escape_csv_value(trim($data1['ac_no'])).",";
                                    $content .= escape_csv_value(trim($data1['swift_code'])).",";
                                    $content .= escape_csv_value($data1['bank_nm']).",";
                                    $content .= escape_csv_value($data1['branch_nm']).",";
                                    $content .= escape_csv_value(number_format($tot_amount,2)).",";
                                    $content .= escape_csv_value($date).",";
                                    //  $content .= escape_csv_value($end_date).",";
                                	$content .= "\n";
                                  } 

                         }

                    $invoice_no=rand(100000,999999);
                    	
                    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                    
                    mysqli_query($GLOBALS["___mysqli_ston"], "insert into closing_credit_debit values(NULL,'$week','$check','$tot_amount','$tot1','$tot2','$date','NA','NA','$tot3','$tot4','$tot5','$tot6','$tot7','$tot8')");	  
   
                  	$z=mysqli_query($GLOBALS["___mysqli_ston"], "update credit_debit set status=0 where user_id='$check' and status=1 and (ttype='Binary Income' || ttype='Fast Start Income' || ttype='Fast Mentorship Bonus' || ttype='Unilevel Bonus' || ttype='Unilevel Leadership Match Bonus' || ttype='Rank Achievement Bonus' || ttype='Retail Bonus' || ttype='Global Leadership Bonus' ) $query123");	
 
                    echo $content;


}	
   }	}   
		 
			
			
			
			 //header("location:withdrwal-request-manage.php");
		
		   
		   
		   ?>
		   