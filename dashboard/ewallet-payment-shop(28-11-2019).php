<?php include("includes/header.php");?>

<?php 

$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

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


// function  Self_cashback_second_time($users,$invoice_no,$total_amount)
// {
//   $date=date('Y-m-d');
//   $total_amount2=$total_amount*10/100;
   
//     $tds=5;
//     $charge=$total_amount2*$tds/100;
//     $amount=$total_amount2-$charge;
  
//   if($total_amount!='' && $total_amount!=0)
//   {

//    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$amount) where user_id='$users'");
//   $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
//   mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$users','$amount','0','$charge','$users','123456','$date','Self Purchase Cashback','Earn Self Purchase Cashback','Earn Self Purchase Cashback for $invoice_no Invoice','Earn Self Purchase Cashback for $invoice_no Invoice','$invoice_no','Earn Self Purchase Cashback for $invoice_no Invoice','1','Withdrawal Wallet',CURRENT_TIMESTAMP,'$urls')");  
//   }

// }

//Pending BV
function commission_level($user1,$invoice_no,$total_bv)
{
$user_id=$user1;
$date=date('Y-m-d');
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$invoice_no=$invoice_no;
$next_date1 = date('Y-m-d', strtotime($date . ' +15 day'));
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_pending values(NULL,'$next_date1','$user_id','$total_bv','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$total_bv')");


  }
//



function commission_level1($user1,$invoice_no,$total_bv)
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
         
        $six_chk=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT payment_date FROM amount_detail WHERE user_id='".$income_id."' ORDER BY id ASC LIMIT 1"));
        
          $six_date=($six_chk['payment_date']=='')?date('Y-m-d'):$six_chk['payment_date'];
          //if (strtotime(date('Y-m-d'))<=strtotime('+180 days'.$six_date))
         // {
             mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','$total_bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$total_bv')");
        //  }
        //  else
         // {
         //    mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_expire values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
         // }

        
        $l++;
        }

  
  
    
  


}

                 /*generate invoice number*/
                    function _generateInvoiceNo(){
                            global $mxDb;
                            $rand = mt_rand(100000000000000,99999999999999999);
                              $condition = " where invoice_no='".$rand."'";
                                $args_invoice = $mxDb->get_information('lifejacket_subscription','invoice_no',$condition,true,'assoc');
                              if(isset($args_invoice['invoice_no']))
                              {
                                if($args_invoice['invoice_no'] == $rand)
                                  _generateInvoiceNo();
                                else
                                  return $rand;
                              }
                              else
                                return $rand;
                            }

                      /*make payment*/

                  if(isset($_POST['wallet_pay']))
                  {
                    global $mxDb;
                    $date=date("Y-m-d");
                    //$payment_type="Pin";print_r("<br/>");
                  //  $username = $_POST['pay_username'];print_r("<br/>");
                  //  $pincodes = $_POST['pin'];print_r("<br/>");
                    $total_amount = $_SESSION['ag'];print_r("<br/>");
                    
                    $amounttt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_e_wallet where user_id='".$f['user_id']."' "));
                         
                         if($amounttt['amount']<=$total_amount){
                               header('location:ewallet-payment-shop.php?msg=Insufficient Balance');
                         }
                       
            
                     
                    
                      $ewallet_table='final_e_wallet'; 
                      $ewallet_table1='E Wallet';
                     

              

                                  if($pincodes && $payment_type!=''){

                                   $condition = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pins where pin_no='".$pincodes."' and amount='".$_SESSION['ag']."' and receiver_id='".$_SESSION['userpanel_user_id']."' and status='0'"));
                    // echo "select * from pins where pin_no='".$pincodes."' and amount='".$total_amount."' and status='0'";
                    // exit();
                          if($condition>0){
                          
                          //$condition1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pins where pin_no='".$pincodes."' and amount='".$_SESSION['ag']."' and status='0'"));
                        //  mysqli_query($GLOBALS["___mysqli_ston"], "update pins set status='1',used_by='".$f['user_id']."', t_date='$date' where pin_no='$pincodes'");
                       
                          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amoount-$total_amount)");
                        
                                    $wallet_amount = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewallet_table where user_id='$paid_id'"));
                                     $cut_wallet=$wallet_amount['amount'];  /*total amount of sponsor*/
                                    /*echo "$cut_wallet<br>"; */
                                    
                                     $match_wallet1=$total_amount;
                                    /*echo "$match_wallet1";*/
                                    
                                              
                                                    
                                            //$invoice_no = _generateInvoiceNo();
                                            $invoice_no=$_SESSION['invoice_no'];
                                             $amt=$cut_wallet-$match_wallet1;
                                                      
                                      /*inserting products in purchase detail table*/

                                        $getp=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND (pay_type='' OR pay_mode='')");
                                        while($cart_itm=mysqli_fetch_array($getp))
                                        {
                                             $nepro=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM products WHERE product_id='".$cart_itm['p_id']."'"));
                                             // set variables to use in content below
                                              $product_name = $nepro["product_name"];
                                              $product_qty = $cart_itm["quantity"];
                                              $product_price = $nepro["price"];
                                              $product_id = $cart_itm["p_id"];
                                              $product_color = $cart_itm["color"];
                                              $product_size = $cart_itm["size"];
                                              $product_wholesale_price = $nepro["wholesale_price"];
                                              $product_points = $nepro["points"];
                                              $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                              $total_points = ($product_points * $product_qty); //calculate Price x Qty
                                              $total_dp = ($product_wholesale_price * $product_qty); //calculate Price x Qty

                                              //$fsc = $cart_itm["fcs"];
                                              
                                              $pamt=$product_price;
                                              $pamt1=$pamt*$product_qty;
                                              $pamt2=$pamt2+$pamt1;
                                              $totalsmts=$totalsmts+$pamt2;
                                              $total_points1=$total_points1+$total_points;
                                              $total_dp1=$total_dp1+$total_dp;
                                              $total = ($total + $subtotal); //add subtotal to total var
                                              $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                 


                                            $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'user_id'=>$_SESSION['userpanel_user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'color'=>$product_color,'size'=>$product_size,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'pv'=>$total_points);
                                              
                                              $mxDb->insert_record('purchase_detail', $insert_array);
                                             
                                             mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE products SET qty=(qty-$product_qty) WHERE product_id='".$product_id."'");
                                                 //if($mxDb->insert_record('purchase_detail', $insert_array))

                                              }
                                            $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$_SESSION['userpanel_user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'total_amount'=>$total_amount, 'payment_date'=>$date, 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'pp'=>$total_points1,'discount'=>$_SESSION['discount'],'pin_no'=>$pincodes,'delivery_charge'=>$_SESSION['delivery_charge']); 
                                            $mxDb->insert_record('amount_detail', $insert_array1);

                                            $total_bv=$total_points1*10;

 $check_ref = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['ref_id']."'"));
if($f['user_rank_name']=='Free User' && $check_ref['user_rank_name']=='Free User'){
commission_of_referal($f['ref_id'],$userid,$total_dp1,$invoice_no);
}            
 

if($f['user_rank_name']!='Free User'){
//Self_cashback_second_time($f['user_id'],$invoice_no,$total_dp1); 
}


 $total_dp=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select Sum(pp) as totldp from amount_detail where user_id='".$_SESSION['userpanel_user_id']."'"));


commission_level1($userid,$invoice_no,$total_bv);

if($total_dp['totldp']>0 && $f['user_rank_name']=='Free User'){

  //commission_level($userid,$invoice_no,$total_bv);
  
$qur = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Associate' where user_id='".$f['user_id']."'");

}

  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE purchase_details SET pay_mode='E Pin',pay_type='E Pin' WHERE user_id='".$f['user_id']."' AND (pay_mode='' OR pay_type='')");
                       
 //mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`)
 //  values('$invoice_no','".$_SESSION['userpanel_user_id']."','0','".$total_amount."','0','123456','".$_SESSION['userpanel_user_id']."','$date','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','$invoice_no','Shop Product Purchase','0','E Wallet','$urls')");

unset($_SESSION["cart_products"]);
unset($_SESSION["discount"]);
unset($_SESSION["ag_total"]);
unset($_SESSION['invoice_no']);

  


                                           header('location:shopping-invoice-detail.php?inv='.$invoice_no);
                       
                                          
                                      }
                                      else{
                                         header('location:ewallet-payment-shop.php?msg=Please enter a valid Epin!!!');
                                      }
                                  }
                              
                          } 
                ?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
      <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        

        <!-- App css -->
       <link href="css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/buttons.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedHeader.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/responsive.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/scroller.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.colVis.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedColumns.dataTables.min.css" rel="stylesheet" type="text/css"/>

        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="js/modernizr.min.js"></script>

        <style type="text/css">






.col-item
{
    border: 1px solid #E1E1E1;
    border-radius: 5px;
    background: #FFF;
}
.col-item .photo img
{
    margin: 0 auto;
    width: 100%;
}

.col-item .info
{
    padding: 10px;
    border-radius: 0 0 5px 5px;
    margin-top: 1px;
}

.col-item:hover .info {
    background-color: #F5F5DC;
}
.col-item .price
{
    /*width: 50%;*/
    float: left;
    margin-top: 5px;
    margin-bottom: 8px;
}

.col-item .price h5
{
    line-height: 20px;
    margin: 0;
}

.price-text-color
{
    color: #219FD1;
}

.col-item .info .rating
{
    color: #777;
}

.col-item .rating
{
    /*width: 50%;*/
    float: left;
    font-size: 17px;
    text-align: right;
    line-height: 52px;
    margin-bottom: 10px;
    height: 52px;
}

.col-item .separator
{
    border-top: 1px solid #E1E1E1;
}

.clear-left
{
    clear: left;
}

.col-item .separator p
{
    line-height: 20px;
    margin-bottom: 0;
    margin-top: 10px;
    text-align: center;
}

.col-item .separator p i
{
    margin-right: 5px;
}
.col-item .btn-add
{
    width: 50%;
    float: left;
}

.col-item .btn-add
{
    border-right: 1px solid #E1E1E1;
}

.col-item .btn-details
{
    width: 50%;
    float: left;
    padding-left: 10px;
}
.controls
{
    margin-top: 20px;
}
[data-slide="prev"]
{
    margin-right: 10px;
}


.margin-bottom-20{
    margin-bottom:20px;
}

.px th{
    padding:14px 7px !important;
    background:#ecf0f1;
}

.px td{
    padding:25px 10px !important;
    background:#fff;
}

.modal-header-primary {
    color:#fff;
    padding:9px 15px;
    border-bottom:1px solid #eee;
    background-color: #428bca;
    -webkit-border-top-left-radius: 5px;
    -webkit-border-top-right-radius: 5px;
    -moz-border-radius-topleft: 5px;
    -moz-border-radius-topright: 5px;
     border-top-left-radius: 5px;
     border-top-right-radius: 5px;
}

.scss{
    background:#5cbb5c;
}</style>

    </head>


    <body>
 

        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
            <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->



            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
                 <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">

                      <br/>
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0 header-title"><b><?php echo $_GET['wallet'];?> Shopping Wallet Payment


</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                         <div class="item active">
                        
                                           <div class="row">
       
            <div class="col-md-6" style="float:none; margin-left:auto; margin-right:auto;">

           <form name="bankinfo" method="post">
           <input type="hidden" name="pay_method" value="final_e_wallet_pay">
              <section class="panel">
<?php 
$balance12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT amount from final_e_wallet where user_id='$userid' "));
$balance123 = $balance12['amount'];
?>
                <header class="panel-heading">
                  <h3 class="panel-title"><strong>Shopping Wallet Total Amount <?php echo $balance123;?></strong></h3>
                  <h4 style="float: right;color: red;"><b><?php echo $_GET['msg'];?> </b></h4>
                </header>
                
                <div class="panel-body">
                  <input name="payaction" id="wallet" type="hidden" tabindex="1" required class="" style="width:4%;" value="final_e_wallet_pay">
              <!-- <div class="form-group">
                      <label for="exampleInputAddress"> <strong>Available E Pin :  <?php $reds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_e_wallet where user_id='".$_SESSION['userpanel_user_id']."'")); echo $_SESSION['rates']*$reds['amount']; ?></strong></label>
                      
                    </div> -->
                <div class="form-group">
                      <label for="exampleInputAddress"><strong> Pay Amount :   <?php echo $_SESSION['ag'];?></strong></label>
                      
                    </div>
                    
                               <input type="hidden" name="pay_username" value="<?php echo $f['user_id'];?>">
                       
                    <!--<div class="form-group">
                        <label for="exampleInputAddress">Enter Epin</label>
                          <div class="input-group">
                             <span class="input-group-addon"></span>
                               <input type="text" name="pin" required value="" class="form-control" id="exampleInputAddress">
                        </div>
                    </div>-->
                 <div class="row">
            <div class="col-md-12">
              <div class="panel">
                <div class="panel-body">
                  <input type="submit" name="wallet_pay" value="Submit" class="btn btn-success">             
                  </div>
              </div>
            </div>
          </div>

              </section>

</form>

            </div> <!-- / col-md-6 -->

          

          </div>              
                            </div>  
                                </div>
                            </div>
                        </div>


                       
                        <!-- end row -->

                    </div> <!-- container -->

            <!-- content -->

              <?php  include("includes/footer.php"); ?>
            </div>


            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->


        </div>
        <!-- END wrapper -->



        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <script src="js/jquery.dataTables.min.js"></script>
        <script src="js/dataTables.bootstrap.js"></script>

        <script src="js/dataTables.buttons.min.js"></script>
        <script src="js/buttons.bootstrap.min.js"></script>
        <script src="js/jszip.min.js"></script>
        <script src="js/pdfmake.min.js"></script>
        <script src="js/vfs_fonts.js"></script>
        <script src="js/buttons.php5.min.js"></script>
        <script src="js/buttons.print.min.js"></script>
        <script src="js/dataTables.fixedHeader.min.js"></script>
        <script src="js/dataTables.keyTable.min.js"></script>
        <script src="js/dataTables.responsive.min.js"></script>
        <script src="js/responsive.bootstrap.min.js"></script>
        <script src="js/dataTables.scroller.min.js"></script>
        <script src="js/dataTables.colVis.js"></script>
        <script src="js/dataTables.fixedColumns.min.js"></script>

        <!-- init -->
        <script src="js/jquery.datatables.init.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

        <script type="text/javascript">
            $(document).ready(function () {
                $('#datatable').dataTable();
                $('#datatable-keytable').DataTable({keys: true});
                $('#datatable-responsive').DataTable();
                $('#datatable-colvid').DataTable({
                    "dom": 'C<"clear">lfrtip',
                    "colVis": {
                        "buttonText": "Change columns"
                    }
                });
                $('#datatable-scroller').DataTable({
                    ajax: "",
                    deferRender: true,
                    scrollY: 380,
                    scrollCollapse: true,
                    scroller: true
                });
                var table = $('#datatable-fixed-header').DataTable({fixedHeader: true});
                var table = $('#datatable-fixed-col').DataTable({
                    scrollY: "300px",
                    scrollX: true,
                    scrollCollapse: true,
                    paging: false,
                    fixedColumns: {
                        leftColumns: 1,
                        rightColumns: 1
                    }
                });
            });
            TableManageButtons.init();

        </script>


    </body>
</html>