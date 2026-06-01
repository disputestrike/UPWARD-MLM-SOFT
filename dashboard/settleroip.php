<?php
include("lib/config.php");
$date='2017-10-28';
/* Sponsor Commission Code Starts Here*/
function commission_of_level($useridss,$amount,$invoice_no,$packages)
{
    $date='2017-10-26';
    $ques=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline_ref where down_id='$useridss' and level<7");
    while($ques1=mysqli_fetch_array($ques))
    {
    $ref=$ques1['income_id'];
    $level=$ques1['level'];
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$ref'"));
    if($comm['user_rank_name']=='Cadet' && $level==2)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Cadet' && $level==3)
    {
        $spc=1;
    }
    else if($comm['user_rank_name']=='Rising Star' && $level==2)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Rising Star' && $level==3)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Flying Star' && $level==2)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Flying Star' && $level==3)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Flying Star' && $level==4)
    {
        $spc=1;
    }
    else if($comm['user_rank_name']=='Champion' && $level==2)
    {
        $spc=5;
    }
    else if($comm['user_rank_name']=='Champion' && $level==3)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Champion' && $level==4)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Champion' && $level==5)
    {
        $spc=1;
    }
    else if($comm['user_rank_name']=='Elite' && $level==2)
    {
        $spc=5;
    }
    else if($comm['user_rank_name']=='Elite' && $level==3)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Elite' && $level==4)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Elite' && $level==5)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Elite' && $level==6)
    {
        $spc=1;
    }
    else if($comm['user_rank_name']=='Co Founder' && $level==2)
    {
        $spc=5;
    }
    else if($comm['user_rank_name']=='Co Founder' && $level==3)
    {
        $spc=4;
    }
    else if($comm['user_rank_name']=='Co Founder' && $level==4)
    {
        $spc=3;
    }
    else if($comm['user_rank_name']=='Co Founder' && $level==5)
    {
        $spc=2;
    }
    else if($comm['user_rank_name']=='Co Founder' && $level==6)
    {
        $spc=1;
    }
    else 
    {
        $spc=0;
    }
    
    $withdrawal_commission=$spc*$amount/100;
    
    $rwallet=$withdrawal_commission;
    if($withdrawal_commission!='' && $withdrawal_commission!=0)
    {
        
    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='$ref'");
     $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','0','$ref','$useridss','$date','Unilevel Bonus','Earn Unilevel Bonus from $useridss for $packages Package','Commission of USD $rwallet For Package ".$packages." ','Unilevel $level Bonus','$invoice_no','Bonus From Profit','0','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");  
     //Rank_update($useridss);

    }
    }

}
/* Sponsor Commission Code Ends Here*/

$query=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `credit_debit` where ttype='Profit Sharing Bonus' and product_name='Bonus From Profit' and receive_date='2017-10-26'");
while($query1=mysqli_fetch_array($query))
{
   $useridss=$query1['user_id'];
   $amount=$query1['credit_amt'];
   $invoice_no=$query1['transaction_no'];
   $packages=$amount;

    commission_of_level($useridss,$amount,$invoice_no,$packages);
	
}



?>