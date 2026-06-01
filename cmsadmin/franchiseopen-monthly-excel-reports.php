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
header("Content-Disposition: attachment; filename=open-monthly-excel-reports.csv");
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
			   
			  //$title = '';$title .= "Userid,Username,Member Name,Amount,Transaction Type,Account Name ,Account Number,Bank Name,Branch Name,IFSC Code"."\n";
			  	    $title = '';$title .= "Userid,Sales Income,Total,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,IFSC,Date"."\n";
echo $title;
if(!empty($id))
{
    foreach($id as $check) 
    {
			  
      			$selectuser_id=$check;
      			$request_amount=$amount['amt'];
            $request_amount=$request_amount;// $sql = "select * from user_registration where user_rank_name='Affiliate' and master_account!='Sub Account' and  user_id='$check'";
            $sql = "select * from poc_registration where user_id='$check'";
            $res = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
						$totc_unpaid = 0;
						$total = 0;
						$content = '';

						while($data1=mysqli_fetch_assoc($res))
						{

                       $occDate=$data1['activation_date'];
                        $forOdNextMonth= date("Y-m-d", strtotime("+1 month", strtotime($occDate)));                    
                        $direct=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT id from poc_registration where ref_id='".$data1['user_id']."'"));
                        
                      
                              $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1,sum(admin_charge) as admin_charges,sum(product_name) as total_pp from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 $query123")); 
                               if($data11['leadtot1']!='')
                              {
                               $tot1 = $data11['leadtot1'];
                               $adm_chrages = $data11['admin_charges'];
                               $total_pp = $data11['total_pp'];
                              }
                              else
                              {
                                $tot1 = 0;
                              }
                              
                              
                               $pv_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select SUM(product_name) as totalpv from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 AND Cause='First Buy' $query123")); 
                             if($pv_data['totalpv']!='')
                            {
                              $mypv = $pv_data['totalpv'];
                              
                            }
                            else
                            {
                              $mypv = 0;
                            }
                            
                            
                            $bv_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select SUM(product_name) as totalbv from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 AND Cause='Repurchase' $query123")); 
                             if($bv_data['totalbv']!='')
                            {
                              $mybv = $bv_data['totalbv'];
                              
                            }
                            else
                            {
                              $mybv = 0;
                            }

                            
                                if($tot1>0)
                                {
                                     $total=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7;
                                			
                                	         $content .= escape_csv_value(trim($data1['user_id'])).",";
                              	           $content .= escape_csv_value(number_format($tot1,2)).",";
                        	                 
                                           $content .= escape_csv_value(number_format($total,2)).",";
                                           $content .= escape_csv_value($data1['acc_name']).",";
                                           $content .= "'".escape_csv_value(trim($data1['ac_no'])).",";
                                    	     $content .= escape_csv_value($data1['bank_nm']).",";
                                    	     $content .= escape_csv_value($data1['branch_nm']).",";
                              		         $content .= escape_csv_value(trim($data1['swift_code'])).",";
                                	         $content .= escape_csv_value($date).",";
                                          // $content .= escape_csv_value($from).",";
                                            //$content .= escape_csv_value($end_date).",";
                                					 $content .= "\n";
                                  } 
                          

                         }

                    $invoice_no=rand(100000,999999);
                    	
                    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                    
                      mysqli_query($GLOBALS["___mysqli_ston"], "insert into puc_closing_credit_debit values(NULL,'$invoice_no','$check','$total','$tot1','$adm_chrages','$date','NA','NA','$total_pp','$mypv','$mybv')");	  
                    
                   	  $z=mysqli_query($GLOBALS["___mysqli_ston"], "update puc_credit_debit set status=0 where user_id='$check' and status!=0 and (ttype='Sales Income') $query123");	
 
                    echo $content;


}	
   }	}   
		 
			
			
			
			 //header("location:withdrwal-request-manage.php");
		
		   
		   
		   ?>
		   