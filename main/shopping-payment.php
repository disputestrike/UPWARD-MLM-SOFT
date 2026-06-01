<?php 
include('lib/config.php');
 
//print_r($_SESSION);die();
function _generateInvoiceNo1(){
        global $mxDb;
        $rand = mt_rand(100000000000000,99999999999999999);
        $condition = " where invoice_no='".$rand."'";
        $args_invoice = $mxDb->get_information('lifejacket_subscription','invoice_no',$condition,true,'assoc');
        if(isset($args_invoice['invoice_no'])){
            if($args_invoice['invoice_no'] == $rand)
                _generateInvoiceNo();
            else
                return $rand;
        }else
            return $rand;
    }
    

    
if(isset($_POST['submit'])){
    echo"as";
     // if($_POST['paymentmethod1']==''){
                         
     //                      header('location:checkout.php?msg=Please Select Delivery Mode!!!');
     //                      exit;
     //             }
$pucself=$_POST['puc_self'];
// if($pucself!='' && $_POST['paymentmethod1']=='self_pickup'){
//     $pucself=$pucself;
//        $nskt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT stock_point from poc_registration where user_id='$pucself'")); 
//        $nskt=$nskt1['stock_point'];
// }else{
//     $nskt="RP4344860";
// }

    $invoice_no     =    _generateInvoiceNo1($_SESSION['userpanel_user_id'],$nskt);
    $session_id     =   session_id();
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
    
    $country        =   "India";
    $state          =   $_POST['state'];
    $city           =   $_POST['city'];
    $pin            =   $_POST['zipcode'];
    //$Landmark       =   trim($_POST['Landmark']);
    $Landmark       =   $_POST['address'];
    
    $name_billing   =   $_POST['first_name'];
    $last_nameb     =   $_POST['last_name'];
    $emailb         =   $_POST['email'];
    $mobileb        =   $_POST['telephone'];
    $lin1b          =   $_POST['address'];
    $lin2b          =   $_POST['address'];
    //$landmarkb      =   trim($_POST['landmarkb']);
    $landmarkb      =   $_POST['address'];
    $countryb       =  "India";
    $stateb         =   $_POST['state'];
    $cityb          =   $_POST['city'];
    $pincodeb       =   $_POST['pincode'];
    
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
   if($name!='' && $email!='' && $mobile!=''&& $country!='' && $city!=''  && $invoice_no!='')
   {
     //  echo "Richa";die();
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
        $total_amount = $_SESSION['dp_amount'];

        //echo $total_amount; die;
         if($payment_type=='COF'){
        //     $ewallet_table='final_e_wallet'; 
             $ewallet_table1= 'Cash On Franchise';
         }else{
             $ewallet_table1= 'Direct Bank Transfer';
         }
     
        $condition1 = " where (username='".$username."' || user_id='".$id."')";
        $args_sponsor1 = $mxDb->get_information('user_registration', 'user_id', $condition1, true, 'assoc');
        $paid_id1 = $args_sponsor1['user_id'];
        
        if($paid_id1){
           
               $detail = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$id'"));
           
                    $match_wallet1 = $total_amount;
              
                        $invoice_no = $_SESSION['invoice_no'];
                    
                        $final_discount = 0;
                        foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                          
                          $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_price"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                 $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                               // $product_size = $cart_itm["size"];
                                $price = $cart_itm["price"];
                                
                             $product_points = $nepro["points"];
                                $total_points = ($product_points * $product_qty); //calculate PP x Qty
                                $final_pp = ($final_pp + $total_points);
                               
                            //    $gp = $nepro["gp"];
                             //   $total_gp = ($gp * $product_qty); //calculate GP x Qty
                             //   $final_gp = ($final_gp + $total_gp);
                                
                                $basic_dp = $nepro["wholesale_price"];
                                $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                                
                                
                                $total_dp1=$total_dp1+$total_dp;
                                $discount = 0;
                                if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                    $discount = ($subtotal * $cart_itm['discount'] / 100);
                                }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>'100','pv'=>$total_points,'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                                $product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                // $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                          
                        }
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$final_pp,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                   
               
                         $amount=$total_amount;
                         $uname = $_SESSION['name'];
                         $invoiceno = $_SESSION['invoice_no'];
                         $recipient=$_SESSION['mobile'];
          
                       
               
                     unset($_SESSION['product_tty']);
                        unset($_SESSION['cart_eshop_products']);
                         unset($_SESSION['dp_amount']);
                          unset($_SESSION['mrp_amount']);
                           unset($_SESSION['bv_total']);
                         
                        header('location:dashboard/eshop-invoice-details.php?inv='.$invoice_no);
                        
                    }else{
                        header('location:checkout.php?msg=Insufficient Credits!!!');
                    }
              //      }
                   



































    }else{
        $url = 'location:checkout.php?msg=All fields are mandatory';
        if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
            $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
        }
      header($url);
   }

}
?>

