<?php
include("lib/config.php");

                       $date=date('Y-m-d');

                       $rd = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where kyc_status!='1'");

                       while($rds=mysqli_fetch_array($rd)){
                        
                        $user_id = $rds['user_id'];
                        
                      //  echo $user_id; die;
                        
                        $dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from id_proof_list where user_id='$user_id' and status=1"));
                        $dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from pancard_proof_list where user_id='$user_id' and status=1 "));
                        $dataq4=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from bank_statement_proof_list where user_id='$user_id' and status=1 "));

                                if($dataq1>0 && $dataq2>0 && $dataq4>0){  
                       
        			                 $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set kyc_status=1 where user_id='$user_id'");
        				
                                }
                  }

echo "KYC Status Update";
