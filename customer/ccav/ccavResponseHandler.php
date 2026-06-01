<?php 
ob_start();
session_start();
include('Crypto.php');


($GLOBALS["___mysqli_ston"] = mysqli_connect('localhost', 'renzbal_renzglob', 'N]wA&seJHlF8'));
mysqli_select_db($GLOBALS["___mysqli_ston"],renzbal_renzglob);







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

function commission_of_referal($ref,$useridss,$dp,$invoice_no)
{
  $date=date('Y-m-d');
  
 


  $spc=2.5;
  
  
  $withdrawal_commission=$dp*$spc/100;
  $rwallet=$withdrawal_commission;
    $tds=5;
    $charge=$rwallet*$tds/100;
    $amount=$rwallet-$charge;
  if($withdrawal_commission!='' && $withdrawal_commission!=0 && $ref!='cmp')
  {

    
    
      $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

  //mysql_query("update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$amount','0','$charge','$ref','$useridss','$date','Retail Incentive','Retail Incentive','Retail Incentive','Retail Incentive','$invoice_no','Retail Incentive','1','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");  



  }

}


function  Self_cashback_second_time($users,$invoice_no,$total_amount)
{
  $date=date('Y-m-d');
  $total_amount2=$total_amount*10/100;
   
    $tds=5;
    $charge=$total_amount2*$tds/100;
    $amount=$total_amount2-$charge;
  
  if($total_amount!='' && $total_amount!=0)
  {

   mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$amount) where user_id='$users'");
  $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$users','$amount','0','$charge','$users','123456','$date','Self Purchase Cashback','Earn Self Purchase Cashback','Earn Self Purchase Cashback for $invoice_no Invoice','Earn Self Purchase Cashback for $invoice_no Invoice','$invoice_no','Earn Self Purchase Cashback for $invoice_no Invoice','1','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");  
  }

}



function commission_level($user1,$invoice_no)
{
$user_id=$user1;
$date=date('Y-m-d');
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$invoice_no=$invoice_no;

$l= 1;

  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user1'");
        while($upline=mysqli_fetch_array($upliners))
        {
        $income_id=$upline['income_id'];
        $position=$upline['leg'];
         
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
        $l++;
        }

  
  
    
  


}

                     





                 /*generate invoice number*/
                    function _generateInvoiceNoh(){
                           
                            $rand = mt_rand(100000000000000,99999999999999999);
                              
                                return $rand;
                            }

                      /*make payment*/


$session_id=session_id();

  
   
   $workingKey='4E397A784EF2CE74387C819265045E95';      //Working Key should be provided here.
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
                     $total_amount = $_SESSION['ag'];

                     
                     
                      $ewallet_table='CCavenue Gateway'; 
                      $ewallet_table1='CCavenue Gateway';
                     

                        // $invoice_no = _generateInvoiceNoh();
                        $invoice_no=$orderNo;
                         
                         
                         
                         



  foreach ($_SESSION["cart_products"] as $cart_itm){
                                             // set variables to use in content below
                                              $product_name = $cart_itm["product_name"];
                                              $product_qty = $cart_itm["product_qty"];
                                              $product_price = $cart_itm["product_price"];
                                              $product_id = $cart_itm["product_id"];
                                              $product_color = $cart_itm["color"];
                                              $product_size = $cart_itm["size"];
                                              $product_points = $cart_itm["product_points"];
                                               $product_wholesale_price = $cart_itm["wholesale_price"];
                                              $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                  $total_points = ($product_points * $product_qty); //calculate Price x Qty
                                  $total_dp = ($product_wholesale_price * $product_qty); //calculate Price x Qty

                                  $fsc = $cart_itm["fcs"];
                                  
                                  $pamt=$product_price*$fsc/100;
                                  $pamt1=$pamt*$product_qty;
                                  $pamt2=$pamt2+$pamt1;
                                  $totalsmts=$totalsmts+$pamt2;

                                  $total_points1=$total_points1+$total_points;
                                  $total_dp1=$total_dp1+$total_dp;

                                  
                                            $total = ($total + $subtotal); //add subtotal to total var

                                              $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                 


                                         //   $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'user_id'=>$_SESSION['userpanel_user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'color'=>$product_color,'size'=>$product_size,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'pv'=>$total_points);
                                              
                                        //      $mxDb->insert_record('purchase_detail', $insert_array);
                                      
mysqli_query($GLOBALS["___mysqli_ston"], "insert into purchase_detail (`invoice_no`,`product_name`,`user_id`,`p_id`,`quantity`,`net_price`,`color`,`size`,`price`,`pay_mode`,`pay_type`,`purchase_date`,`pv`)
   values('$invoice_no','$product_name','".$_SESSION['userpanel_user_id']."','$product_id','$product_qty','$subtotal','$product_color','$product_size','$product_price','$ewallet_table1','$ewallet_table1','$date','$total_points')");

                                                 //if($mxDb->insert_record('purchase_detail', $insert_array))

                                              }
                                           // $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$_SESSION['userpanel_user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'total_amount'=>$total_amount, 'payment_date'=>$date, 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'pp'=>$total_points1,'discount'=>$_SESSION['discount'],'tcharge'=>$_SESSION['t_charge']); 
                                          //  $mxDb->insert_record('amount_detail', $insert_array1);

mysqli_query($GLOBALS["___mysqli_ston"], "insert into amount_detail (`invoice_no`,`user_id`,`net_amount`,`payment_mode`,`total_amount`,`payment_date`,`purchase_date`,`date`,`dp`,`pp`,`discount`,`tcharge`)
   values('$invoice_no','".$_SESSION['userpanel_user_id']."','$total_amount','$ewallet_table1','$total_amount','$date','$date','$date','$total_dp1','$total_points1','".$_SESSION['discount']."','".$_SESSION['t_charge']."')");

            
 commission_of_referal($f['ref_id'],$userid,$total_dp1,$invoice_no);

if($f['user_rank_name']!='Free User'){
Self_cashback_second_time($f['user_id'],$invoice_no,$total_dp1); 
}


 $total_dp=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select Sum(pp) as totldp from amount_detail where user_id='".$_SESSION['userpanel_user_id']."'"));

if($total_dp['totldp']>=10000 && $f['user_rank_name']=='Free User'){

  commission_level($userid,$invoice_no);
$qur = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Associate' where user_id='".$f['user_id']."'");

}

  
                       
 //mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`)
 //  values('$invoice_no','".$_SESSION['userpanel_user_id']."','0','".$total_amount."','0','123456','".$_SESSION['userpanel_user_id']."','$date','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','$invoice_no','Shop Product Purchase','0','E Wallet','$urls')");

unset($_SESSION["cart_products"]);
unset($_SESSION["discount"]);
unset($_SESSION["ag_total"]);
unset($_SESSION["t_charge"]);
                                           





  header('location:../shopping-invoice-detail.php?inv='.$invoice_no);



  }    
 
   else if($order_status==="Aborted")
   {
      echo "<br>Thank you for shopping with us.We will keep you posted regarding the status of your order through e-mail";
     header('location:../eshop.php');
   }
   else if($order_status==="Failure")
   {
      echo "<br>Thank you for shopping with us.However,the transaction has been declined.";
      header('location:../eshop.php');
   }
   else
   {
      echo "<br>Security Error. Illegal access detected";
   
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
