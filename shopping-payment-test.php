<script src="https://js.stripe.com/v3/"></script>


<script src="js/checkout.js" STRIPE_PUBLISHABLE_KEY="***STRIPE_TEST_PUBLISHABLE_REMOVED***" defer></script>
<?php 
include('lib/config.php');

//echo '<pre>';print_r($_SESSION);die();
 function unilevel_commission($useridss,$purchaser,$amount,$invoice_no,$package)
  {

    $date=date('Y-m-d');

    $quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=10");
    while($quta1=mysqli_fetch_array($quta))
    {
        $income_id=$quta1['income_id'];
        $level=$quta1['level'];
        
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
        
            
                
             
                
                        
                        
                        if($level==1){ $spc=5;}
                        else if($level==2){ $spc=5; }
                        else if($level==3){ $spc=5; }
                        else if($level==4){ $spc=5; }
                        else if($level==5){ $spc=5; }
                        else if($level==6){ $spc=5; }
                        else if($level==7){ $spc=5; }
                        else if($level==8){ $spc=5; }
                        else if($level==9){ $spc=5; }
                        else if($level==10){ $spc=5; }
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            unilevel_leadership_commission($income_id,$purchaser,$withdrawal_commission,$invoice_no,$package);
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                           mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  

                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  
                            }
                        
        

        
        
      }
       
    }
 function unilevel_leadership_commission($useridss,$purchaser,$amount,$invoice_no,$package)
  {

    $date=date('Y-m-d');

    $quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=3");
    while($quta1=mysqli_fetch_array($quta))
    {
        $income_id=$quta1['income_id'];
        $level=$quta1['level'];
        
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
        
            
                
             
                
                        
                        
                        if($level==1){ $spc=10;}
                        else if($level==2){ $spc=5; }
                        else if($level==3){ $spc=5; }
                      
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                            mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");   
                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  
                            }
                        
        

        
        
      }
       
    }
if($_REQUEST['paymentmethod']=='online'){
    $stringRepresentation= json_encode($_SESSION["cart_eshop_products"]);

if(isset($_SESSION["cart_eshop_products"])) {
    $puc = $_POST['puc'];
    $_SESSION['puc_self']=$_POST['puc'];
   
    $condition = " where user_id ='".$_SESSION['userpanel_user_id']."'";
    $f = $mxDb->get_information('user_registration','username,telephone',$condition,true,'assoc');
                
    $invoice_no     =    _generateInvoiceNo1();
    $session_id     =   session_id();
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
    $country        =   $_POST['country'];
    $state          =   $_POST['states'];
    $city           =   $_POST['citys'];
    $pin            =   $_POST['zipcode'];
//$Landmark       =   trim($_POST['Landmark']);
    $Landmark       =   $_POST['address'];

     $name_billing   =   $_POST['first_nameb'];
    $last_nameb     =   $_POST['last_nameb'];
    $emailb         =   $_POST['emailb'];
    $mobileb        =   $_POST['telephoneb'];
    $lin1b          =   $_POST['addressb'];
    $lin2b          =   $_POST['addressb'];
    //$landmarkb      =   trim($_POST['landmarkb']);
    $landmarkb      =   $_POST['addressb'];
    $countryb       =  $_POST['countryb'];
    $stateb         =   $_POST['stateb'];
    $cityb          =   $_POST['cityb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    
    $shiptype     =    $_POST['shiptype'];
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
    
    //echo $invoice_no; die;
    
    $total_purchase_amount = $_SESSION['final_amount'];
    
    if($_POST['shiptype1']=='2'){ 
        $total_purchase_amount = $_SESSION['final_amount'];
        $_SESSION['delivery_charge'] = $_SESSION['delivery_charge'];
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }elseif($_POST['shiptype1']=='1'){
        $total_purchase_amount = $_SESSION['final_amount']-$_SESSION['delivery_charge'];
        $_SESSION['delivery_charge'] = 0;
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }else{
        header('location:cart.php?msg=please choose shipping method');
        exit();
    }

    $total_purchase_amount = $_SESSION['final_amount'];
    
    if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {
        
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
     
         $querycheck=mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into payment_status_cart(user_id,amount,name,mobile,invoice_no,status,request_id,paygate_id,paygate_req_id,reference,checksum,cart_details,puc,ag_total,discount,vat) values('".$_SESSION['userpanel_user_id']."','".$_SESSION['final_amount']."','".$f['username']."','".$f['telephone']."','".$invoice_no."','0','','','','','','$stringRepresentation','$puc','','".$_SESSION['discount']."','".$_SESSION['vat']."')");

        
    }else{
            $url = 'location:checkout.php?msg=Purchase Amount less';
            if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
                $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
            }
          header($url);
       }
        
        
    }else{
        $url = 'location:checkout.php?msg=All fields are mandatory';
        if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
            $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
        }
      header($url);
   }

   
    //echo "hi"; die();
   // $amount=$_SESSION['dp_amount'];
        $amount=$_SESSION['final_amount'];
  //  header("location:razorpay/index.php?payment_from=eshop&AMOUNT=$amount");
    exit();

}else{

         $url = 'location:checkout.php?msg=Cart is empty';


      header($url);
}

}


/*function _generateInvoiceNo1($userid){

        global $mxDb;

        $rands = mt_rand(1000,9999);
     
       $date=date('Y');
       $newYear = date('y', strtotime($date. ' + 1 years')); 
       
        $rand = $userid.'/DL/'.$date.'-'.$newYear.'/'.$rands;

        $condition = " where invoice_no='".$rand."'";

       $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');

        if(isset($args_invoice['invoice_no'])){

            if($args_invoice['invoice_no'] == $rand)

                _generateInvoiceNo1();

            else

                return $rand;

        }else

            return $rand;

    }*/
    
    function _generateInvoiceNo1(){

        global $mxDb;
        
        $total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) as total_inv FROM `amount_detail` ORDER BY am_id DESC")); 
        $total_inv=$total['total_inv'];
        
        /*$date=date('Y');
        $newYear = date('y', strtotime($date. ' + 1 years')); */
          $date='2022';
          $newYear = '23'; 
        
        $invIDs=$total_inv;
        $invID = str_pad($invIDs+1, 4, '0', STR_PAD_LEFT);
        $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;
        
        $condition = " where invoice_no='".$rand."'";

        $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');

        if(isset($args_invoice['invoice_no'])){

            if($args_invoice['invoice_no'] == $rand)

                _generateInvoiceNo1();

            else

                return $rand;

        }else

            return $rand;

    }
    
    


if(isset($_POST['placeorder'])){

$pucself=$_POST['puc'];

// if($pucself!='' && $_POST['paymentmethod1']=='self_pickup'){
//     $pucself=$pucself;

//        $nskt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT stock_point from poc_registration where user_id='$pucself'")); 

//        $nskt=$nskt1['stock_point'];

// }else{

//     $nskt="RP4344860";

// }


   // $invoice_no     =    _generateInvoiceNo1($_SESSION['userpanel_user_id'],$nskt);
    $invoice_no     =    _generateInvoiceNo1();
    $session_id     =   session_id();
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
        $country        =   $_POST['country'];
    $state          =   $_POST['states'];
    $city           =   $_POST['citys'];
    $pin            =   $_POST['zipcode'];
//$Landmark       =   trim($_POST['Landmark']);
$Landmark       =   $_POST['address'];

     $name_billing   =   $_POST['first_nameb'];
    $last_nameb     =   $_POST['last_nameb'];
    $emailb         =   $_POST['emailb'];
    $mobileb        =   $_POST['telephoneb'];
    $lin1b          =   $_POST['addressb'];
    $lin2b          =   $_POST['addressb'];
    //$landmarkb      =   trim($_POST['landmarkb']);
    $landmarkb      =   $_POST['addressb'];
    $countryb       =  $_POST['countryb'];
    $stateb         =   $_POST['stateb'];
    $cityb          =   $_POST['cityb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    
     $shiptype     =    $_POST['shiptype'];
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
    
    //echo  $_SESSION['invoice_no']; die;
    
    $total_purchase_amount = $_SESSION['final_amount'];
    
    if($_POST['shiptype1']=='2'){ 
        $total_purchase_amount = $_SESSION['final_amount'];
        $dc = $_SESSION['delivery_charge'];
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }elseif($_POST['shiptype1']=='1'){
        $total_purchase_amount = $_SESSION['final_amount']-$_SESSION['delivery_charge'];
        $dc = 0;
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }else{
        header('location:cart.php?msg=please choose shipping method');
        exit();
    }

   if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {

        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
        }
        $val = $_POST['paymentmethod'];
        $puc = $_POST['puc'];
     // if($val=='COF'){
        global $mxDb;
        $date=date("Y-m-d");
       $payment_type=$val;
       $username = $_SESSION['SD_User_Name'];
      $id = $_SESSION['userpanel_user_id'];
      $f['user_id']=$id;

        $total_amount = $_SESSION['final_amount'];
        if($payment_type=='Ewallet'){
            $ewallet_table1="Register Wallet";
            $wallet_type="register_e_wallet";
          //  $wallet_type="shopping_e_wallet";
        }
      
        $condition1 = " where (username='".$username."' || user_id='".$id."')";
        $args_sponsor1 = $mxDb->get_information('user_registration', 'user_id', $condition1, true, 'assoc');
        $paid_id1 = $args_sponsor1['user_id'];
     //  $tran=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select password from user_registration where user_id='".$_SESSION['userpanel_user_id']."'"));
          $tran212_check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where user_id='".$_SESSION['userpanel_user_id']."' and password='".$_POST['transactionpass']."'"));
        if($tran212_check>0){

           $selecting=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from $wallet_type where user_id='".$f['user_id']."'"));
            $request_amount1=$selecting['amount'];
       
        if($request_amount1>=$total_amount)
        {

            $request_amounts1=$request_amount1-$_SESSION['final_amount'];

       mysqli_query($GLOBALS["___mysqli_ston"], "update $wallet_type set amount='$request_amounts1' where user_id='".$f['user_id']."'");

          $total_amount = $_SESSION['final_amount'];
         
            $bv_total = $_SESSION['bv_total'];
        
                $invoice_no = $_SESSION['invoice_no'];
            
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','".$f['user_id']."','0','$total_amount','0','0','".$f['user_id']."','Admin','$date','Product Purchase','Product Purchase','Product Purchase','Product Purchase','$invoice_no','Product Purchase','0','Shopping Wallet',CURRENT_TIMESTAMP,'$urls')");
            
            
                $final_discount = 0;
                if($_SESSION["cart_eshop_products"]!=''){
                    foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                      $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_dp"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $cart_itm['product_size'];
                                $price = $cart_itm["price"];
                                $product_bv = $nepro["bv"];;
                                $product_rp = $nepro["rp"];
                                $total_bv = ($product_bv * $product_qty); //calculate PP x Qty
                                $total_rp = ($product_rp * $product_qty); 
                                $final_pp = ($final_pp + $total_rp);
                            //    $gp = $nepro["gp"];
                             //   $total_gp = ($gp * $product_qty); //calculate GP x Qty
                             //   $final_gp = ($final_gp + $total_gp);
                                $basic_dp = $nepro["dp"];
                                $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                                $total_dp1=$total_dp1+$total_dp;
                                $discount = 0;
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                                $product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                        }
                        
                          if($dc>0){
                            $dtype = '2';
                        }else{
                            $dtype = '1';
                        }
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_SESSION['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'0'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                        
                }else{
                    $statements =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cart_autoship WHERE customer_id='".$_SESSION['userpanel_user_id']."' and status='1'");
while($statementdata=mysqli_fetch_array($statements)){
           $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$statementdata['product_id']."'"));       
                                 $product_qty = $statementdata["quantity"];
                            $product_name = $nepro["product_name"];
                            $product_id = $nepro["product_id"];
                                $product_price = $nepro["dp"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $nepro['size_ids'];
                                $price = $nepro["price"];
                                $product_bv = $nepro["bv"];;
                                $product_rp = $nepro["rp"];
                                $total_bv = ($product_bv * $product_qty); //calculate PP x Qty
                                $total_rp = ($product_rp * $product_qty); 
                                $final_pp = ($final_pp + $total_rp);
                            //    $gp = $nepro["gp"];
                             //   $total_gp = ($gp * $product_qty); //calculate GP x Qty
                             //   $final_gp = ($final_gp + $total_gp);
                                $basic_dp = $nepro["dp"];
                                $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                                $total_dp1=$total_dp1+$total_dp;
                                $discount = 0;
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$nepro['color_ids'],'p_size'=>$nepro['size_ids'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$nepro["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                                $product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                }
                  if($dc>0){
                            $dtype = '2';
                        }else{
                            $dtype = '1';
                        }
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_SESSION['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'1'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                
                }     
                      
                        
                 

    $income_id1=$f['user_id'];
    $position1='right';
    $user_level1='0';
    
    $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_buy_status,repurchase_status from user_registration where user_id='$income_id1'"));
    $first_buy_status  = $udata['first_buy_status'];
    $rep_buy_status  = $udata['repurchase_status'];
    
    
$userid=$f['user_id'];
    
      $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");


    } 
    
   $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
 //       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_direct values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");
 //   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds=(direct_bv_ds+$bv_total) where user_id='$income_id'");

    } 

             $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$bv_total) where user_id='".$f['user_id']."'");
     
 
      $user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select rank from user_registration where user_id='".$f['user_id']."'"));
      $rank=$user_rank['rank'];
    

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_pv_history values(NULL,'".$f['user_id']."','$bv_total','Package Repurchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','1')");
    
   // unilevel_commission($f['user_id'],$f['user_id'],$bv_total,$invoice_no,$bv_total);
       

 
 
            $amount=$total_amount;
            $uname = $_SESSION['name'];
            $invoiceno = $_SESSION['invoice_no'];
            $recipient=$_SESSION['mobile'];
                     unset($_SESSION['product_tty']);

                        unset($_SESSION["cart_eshop_products"]);

                         unset($_SESSION['dp_amount']);

                          unset($_SESSION['mrp_amount']);

                           unset($_SESSION['bv_total']);

                           unset($_SESSION['final_amount']);
                           
                            unset($_SESSION['purchase_typess']);

                           unset($_SESSION['delivery_charge']);
                           
                            unset($_SESSION['holiday_active']);
                           unset($_SESSION['holiday_voucher1']);
                           
                           unset($_SESSION['my_urll']);
                           
                        header('location:dashboard/eshop-invoice-details.php?inv='.$invoice_no);
                    // }else{
                    //     header('location:checkout.php?msg=Insufficient Credits!!!');
                    // }
                    }else{
                        header('location:checkout.php?msg=Insufficient Fund In Your Shopping Wallets!');
                    }
                    }else{
                        header('location:checkout.php?msg=Please Enter Correct  Password!!!');
                }      

      }else{
            $url = 'location:checkout.php?msg=Purchase Amount less';
            if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
                $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
            }
          header($url);
       }
    }else{
        $url = 'location:checkout.php?msg=All fields are mandatory';
        if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
            $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
        }
      header($url);
   }
}
?>