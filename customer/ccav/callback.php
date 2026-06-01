<?php 
ob_start();
session_start();
include('Crypto.php');


($GLOBALS["___mysqli_ston"] = mysqli_connect('localhost', 'wyahegih_wayuser', '*OJGq~3b{dnV'));
mysqli_select_db($GLOBALS["___mysqli_ston"], wyahegih_way2height_4_may);







if(isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] != "")
{
   $idd = $_SESSION['userpanel_user_id'];
   $f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$idd' OR username='$idd')"));
   $userimage = $f['image'];
   $userid=$f['user_id'];

   if($userimage !='' && file_exists('images/'.$userimage))
   {
      $userimage = 'images/'.$userimage;
   } 
   else
   {
      if($f['sex'] == 'male' || $f['sex'] == 'Male')
      {
         $userimage = "images/male.jpg";  
      }
      else if($f['sex'] == 'female' || $f['sex'] == 'Female')
      {
         $userimage = "images/female.jpg";      
      }
      else
      {
         $userimage = "images/male.jpg";  
      }
   }
}
else
{
   echo "<script language='javascript'>window.location.href='../logout.php';</script>";exit;
}



function find_personal_income_cummulative($user)
{
                                                  
    $bv=0;
    $amts1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pv) as bv FROM `purchase_detail` where user_id='$user'"));
    $bvc=$amts1['bv'];
    if($bvc=='')
    {
      $bvc=0;
    }
    else
    {
      $bvc=$bvc;  
    }
    return $bvc;

}
                     
function find_team_income_cummulative($user)
{
                                                    
    $allbv=0;
    
    $teambv=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$user'");
    while($teambv1=mysqli_fetch_array($teambv))
    {
        $down_id=$teambv1['down_id'];

        $tbv=0;
        $amts1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pv) as tbv FROM `purchase_detail` where user_id='$down_id'"));
        $tbvk=$amts1['tbv'];
        if($tbvk=='')
        {
          $tbvk=0;
        }
        else
        {
          $tbvk=$tbvk;  
        }

        $allbv=$allbv+$tbvk;
    }
 
  return $allbv;
}




function Check_rank_slb1($userid)
{

$personal=find_personal_income_cummulative($userid);
$team=find_team_income_cummulative($userid);
$tbv1=$personal+$team;
$tbv=$tbv1/20;



  if($tbv>7501) { $pecent=20; }  
    else if($tbv>6001 && $tbv<=7500) { $pecent=17.5; }
      else if($tbv>4501 && $tbv<=6000) { $pecent=15; }
        else if($tbv>3001 && $tbv<=4500) { $pecent=12.5; }
        else if($tbv>1501 && $tbv<=3000) { $pecent=10; }
  else if($tbv>501 && $tbv<=1500) { $pecent=7.5; }
 else if($tbv>0 && $tbv<=500) { $pecent=5; }
  else { $pecent=0; } 



  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set slab='$pecent' where user_id='$userid' and slab<$pecent and id>59");



}


$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];


function Check_rank_slb($userid)
{

$personal=find_personal_income_cummulative($userid);
$team=find_team_income_cummulative($userid);
$tbv1=$personal+$team;
$tbv=$tbv1/20;
if($tbv>7501) { $pecent=20; }  
  else if($tbv>6001 && $tbv<=7500) { $pecent=17.5; }
    else if($tbv>4501 && $tbv<=6000) { $pecent=15; }
      else if($tbv>3001 && $tbv<=4500) { $pecent=12.5; }
       else if($tbv>1501 && $tbv<=3000) { $pecent=10; }
         else if($tbv>501 && $tbv<=1500) { $pecent=7.5; }
 else if($tbv>0 && $tbv<=500) { $pecent=5; }

    
  else { $pecent=0; } 

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set slab='$pecent' where user_id='$userid' and slab<$pecent and id>59");



}



/* Retail Commission Code Starts Here*/
function  Retail_Commission($users,$invoice_no,$total_amount)
{
  $date=date('Y-m-d');
  if($total_amount!='' && $total_amount!=0)
  {
    
  //mysqli_query($GLOBALS["___mysqli_ston"], "update commission_e_wallet set amount=(amount+$total_amount) where user_id='$users'");
  $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$users','$total_amount','0','0','$users','123456','$date','Retail Income','Earn Retail Income','Earn Retail Bonuses for $invoice_no Invoice','Earn Retail for $invoice_no Invoice','$invoice_no','Earn Retail Bonuses for $invoice_no Invoice','0','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");  
  }
}
/* Retail Commission Code Ends Here*/



/* Retail Commission Code Starts Here*/
function  Referral_Commission($users,$ref,$invoice_no,$total_amount)
{
  $date=date('Y-m-d');
  //$total_amount1=$total_amount*10/100;
  //$total_amount2=$total_amount*90/100;
  
  
  $select=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$ref' and status='1'")); 
  if ($select['status']=='1') {
  $totat_tax=$total_amount*10/100;
  $total_amount1=$total_amount*5/100;
  $total_amount_admin=$total_amount*5/100;
  $total_amount2=$total_amount*90/100;
  $Remark='Refferal Commission';
  if($total_amount!='' && $total_amount!=0)
  {
  $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_amount."','1')");
  }
  }
  else{
   $totat_tax=$total_amount*25/100;
   $total_amount1=$total_amount*20/100;
   $total_amount_admin=$total_amount*5/100;
   $total_amount2=$total_amount*75/100; 
   $Remark='Refferal Commission';
 if($total_amount!='' && $total_amount!=0)
  {
   $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_amount."','2')");
  }
  }
   
   
  
  if($total_amount!='' && $total_amount!=0)
  {
  mysqli_query($GLOBALS["___mysqli_ston"], "update commission_e_wallet set amount=(amount+$total_amount2) where user_id='$ref'");
  $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$total_amount2','0','$total_amount1','$ref','$users','$date','Referral Income','Earn Referral Income','Earn Referral Bonuses for $invoice_no Invoice','Earn Referral for $invoice_no Invoice','$invoice_no','Earn Referral Bonuses for $invoice_no Invoice','0','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");  
  }
  

}
/* Retail Commission Code Ends Here*/



/* Retail Commission Code Starts Here*/
function  Referral_Commission1($users,$ref,$invoice_no,$total_amount)
{
  $date=date('Y-m-d');
 // $total_amount1=$total_amount*10/100;
 // $total_amount2=$total_amount*90/100;
 
 
 
 $select=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$ref' and status='1'")); 
  if ($select['status']=='1') {
  $totat_tax=$total_amount*10/100;
  $total_amount1=$total_amount*5/100;
  $total_amount_admin=$total_amount*5/100;
  $total_amount2=$total_amount*90/100;
  $Remark='Refferal Commission';
  if($total_amount!='' && $total_amount!=0)
  {
  $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_amount."','1')");
  }
  }
  else{
   $totat_tax=$total_amount*25/100;
   $total_amount1=$total_amount*20/100;
   $total_amount_admin=$total_amount*5/100;
   $total_amount2=$total_amount*75/100; 
   $Remark='Refferal Commission';
 if($total_amount!='' && $total_amount!=0)
  {
   $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_amount."','2')");
  }
  }
   
   
  
  if($total_amount!='' && $total_amount!=0)
  {
  mysqli_query($GLOBALS["___mysqli_ston"], "update commission_e_wallet set amount=(amount+$total_amount2) where user_id='$ref'");
  $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$total_amount2','0','$total_amount1','$ref','$users','$date','Referral Income','Earn Referral Income','Earn Referral Bonuses for $invoice_no Invoice','Earn Referral for $invoice_no Invoice','$invoice_no','Earn Referral Bonuses for $invoice_no Invoice','0','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");  
  }
  

}
/* Retail Commission Code Ends Here*/






/* Retail Commission Code Starts Here*/
function  Self_Purchase_Commission($users,$invoice_no,$total_pointsw,$tbv)
{ 
  $gers=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$users'")); 

  $total_amount=$total_pointsw*$gers['slab']/100;

  $date=date('Y-m-d');
 // $total_amount1=$total_amount*10/100;
  //$total_amount2=$total_amount*90/100;
  
  
  
   $select=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$users' and status='1'")); 
  $total_amount=$total_pointsw*$gers['slab']/100;
  if ($select['status']=='1') {
  $totat_tax=$total_amount*10/100;
  $total_amount1=$total_amount*5/100;
  $total_amount_admin=$total_amount*5/100;
  $total_amount2=$total_amount*90/100;
  $Remark='Self Purchase';
  if($total_amount!='' && $total_amount!=0)
  {
  $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_pointsw."','1')");
  }
  }
  else{
   $totat_tax=$total_amount*25/100;
   $total_amount1=$total_amount*20/100;
   $total_amount_admin=$total_amount*5/100;
   $total_amount2=$total_amount*75/100; 
   $Remark='Self Purchase';
 if($total_amount!='' && $total_amount!=0)
  {
   $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$users."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_pointsw."','2')");
  }
  }
   
  
  if($total_amount!='' && $total_amount!=0)
  {
  mysqli_query($GLOBALS["___mysqli_ston"], "update commission_e_wallet set amount=(amount+$total_amount2) where user_id='$users'");
  $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$users','$total_amount2','0','$total_amount1','$users','123456','$date','Self Purchase Income','Earn Self Purchase','Earn Self Purchase for $invoice_no Invoice','Earn Self Purchase for $invoice_no Invoice','$invoice_no','Earn Self Purchase for $invoice_no Invoice','0','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");  
  }
  

}
/* Retail Commission Code Ends Here*/


/* Retail Commission Code Starts Here*/
function  Performance_Commission($users,$invoice_no,$total_pointsw,$tbv)
{ 
   $usersc=$users;
   $matrix=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$users'");
   while($matrix1=mysqli_fetch_array($matrix))
   { 

    $incomeids=$matrix1['income_id'];

    Check_rank_slb($incomeids);
    $gers=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$incomeids'")); 
    $inco_slab=$gers['slab'];

    $gers1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$users'")); 
    $down_slab=$gers1['slab'];

    if($down_slab<$inco_slab)
    {
    $diff=$inco_slab-$down_slab;

    $total_amount=$total_pointsw*$diff/100;

    $date=date('Y-m-d');
   // $total_amount1=$total_amount*10/100;
   // $total_amount2=$total_amount*90/100;
   
   
     $select=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pancard_proof_list where user_id='$incomeids' and status='1'")); 
  if ($select['status']=='1') {
  $totat_tax=$total_amount*10/100;
  $total_amount1=$total_amount*5/100;
  $total_amount_admin=$total_amount*5/100;
  $total_amount2=$total_amount*90/100;
  $Remark='Performance Commission';
  if($total_amount!='' && $total_amount!=0)
  {
  $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$incomeids."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_pointsw."','1')");
  }
  }
  else{
   $totat_tax=$total_amount*25/100;
   $total_amount1=$total_amount*20/100;
   $total_amount_admin=$total_amount*5/100;
   $total_amount2=$total_amount*75/100; 
   $Remark='Performance Commission';
 if($total_amount!='' && $total_amount!=0)
  {
   $insert=mysqli_query($GLOBALS["___mysqli_ston"],"insert into tds_charge(user_id,invoice_number,tds_charge,admin_charge,amount_after_tds,remark,amount,status)values('".$incomeids."','".$invoice_no."','".$total_amount1."','".$total_amount_admin."','".$total_amount2."','".$Remark."','".$total_pointsw."','2')");
  }
  }
     
    
    if($total_amount!='' && $total_amount!=0)
    {
    mysqli_query($GLOBALS["___mysqli_ston"], "update commission_e_wallet set amount=(amount+$total_amount2) where user_id='$incomeids'");
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$incomeids','$total_amount2','0','$total_amount1','$incomeids','$usersc','$date','Performance Bonus','Earn Performance Bonus','Performance Bonus for $invoice_no Invoice','Earn Performance Bonus for $invoice_no Invoice','$invoice_no','Earn Performance Bonus for $invoice_no Invoice','0','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");  
    
    $users=$incomeids;

    }

    }

  }
}
/* Retail Commission Code Ends Here*/






                 /*generate invoice number*/
                    function _generateInvoiceNoh(){
                           
                            $rand = mt_rand(100000000000000,99999999999999999);
                              
                                return $rand;
                            }

                      /*make payment*/


$session_id=session_id();

  
   
   $workingKey='4280F5F2FE1D2A9838265F078CF0F3FB';      //Working Key should be provided here.
   $encResponse=$_POST["encResp"];        //This is the response sent by the CCAvenue Server
   $rcvdString=decrypt($encResponse,$workingKey);     //Crypto Decryption used as per the specified working key.
   $order_status="";
   $decryptValues=explode('&', $rcvdString);
   $dataSize=sizeof($decryptValues);
   echo "<center>";

   for($i = 0; $i < $dataSize; $i++) 
   {
      $information=explode('=',$decryptValues[$i]);
     
      if($i==3)   $order_status=$information[1];
   }

   if($order_status==="Success")
   {
      echo "<br>Thank you for shopping with us. Your credit card has been charged and your transaction is successful. We will be shipping your order to you soon.";


$orderNo=$_POST["orderNo"];
$update=mysqli_query($GLOBALS["___mysqli_ston"], "update ccavenuegateway set status='1' where order_id='".$orderNo."'");


                    $date=date("Y-m-d");
                    $payment_type='CCAvenue';
                    $username = $f['username'];
                    $t_password = $f['username'];
                    

                     $rand = rand(1000,9999);
                     
                      $ewallet_table='CCavenue Gateway'; 
                      $ewallet_table1='CCavenue Gateway';
                      $total_amount = $_SESSION['amount'];
                     $user_id = $_SESSION['userpanel_user_id'];
                    $remark = 'Fund Credited By '.$user_id;
                    $trans = 'W2h'.$rand;



mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$total_amount) where user_id='$user_id'");

mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`,`transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `receiver_id`, `ttype`, `Remark`, `ewallet_used_by`) VALUES (NULL, ' $trans', ' $user_id', '".$total_amount."', '0','$user_id', 'ADD Fund', '$remark', 'Add Fund')");

  

    header('location:../check-ewallet-ballance.php');











exit;







      
   }
   else if($order_status==="Aborted")
   {
         
      echo "<br>Thank you for shopping with us.We will keep you posted regarding the status of your order through e-mail";
   header('location:../check-ewallet-ballance.php');
   }
   else if($order_status==="Failure")
   {
      echo "<br>Thank you for shopping with us.However,the transaction has been declined.";
      header('location:../check-ewallet-ballance.php');
   }
   else
   {
      echo "<br>Security Error. Illegal access detected";
      header('location:../check-ewallet-ballance.php');
   
   }

   echo "<br><br>";

   echo "<table cellspacing=4 cellpadding=4>";
   for($i = 0; $i < $dataSize; $i++) 
   {
      $information=explode('=',$decryptValues[$i]);
         echo '<tr><td>'.$information[0].'</td><td>'.$information[1].'</td></tr>';
   }

   echo "</table><br>";
   echo "</center>";
?>

<a href="../login.php">Login</a>
