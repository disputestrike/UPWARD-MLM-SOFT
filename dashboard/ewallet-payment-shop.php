<?php include("includes/header.php");?>

<?php 

$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];







function commission_pv($user1,$invoice_no,$total_bv)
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
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','$total_bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$total_bv')");
        
     $l++;
        }

  }



function _generateInvoiceNo(){
    global $mxDb;
  
      $nwds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT invoice_no,am_id from amount_detail ORDER BY am_id DESC LIMIT 1"));
                
                  $rand = "AG20210000".($nwds['am_id']+1);
    $condition = " where invoice_no='".$rand."'";
    $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');
    if(isset($args_invoice['invoice_no'])){
        if($args_invoice['invoice_no'] == $rand)
            _generateInvoiceNo();
        else
            return $rand;
    }else
        return $rand;
 }





                 /*generate invoice number*/
              

                      /*make payment*/

                  if(isset($_POST['wallet_pay']))
                  {
                     
                    global $mxDb;
                    $date=date("Y-m-d");
                    //$payment_type="Pin";print_r("<br/>");
                  $password = $_POST['password'];print_r("<br/>");
                  //  $pincodes = $_POST['pin'];print_r("<br/>");
                        $total_amount = $_SESSION['ag'];print_r("<br/>");
                   
                       $amounttt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_e_wallet where user_id='".$f['user_id']."' "));
                        
                         if($amounttt['amount']<$total_amount){
                               header('location:ewallet-payment-shop.php?msg=Insufficient Balance');
                               exit;
                         }
                       $check = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['user_id']."' and password='".$password."' "));
                        
                         if($check==0){
                               header('location:ewallet-payment-shop.php?msg=Wrong Transaction Password');
                               exit;
                         }
            
                     
                    
                      $ewallet_table='final_e_wallet'; 
                      $ewallet_table1='Shopping Wallet';
                     

              

                                  

                        
                                  if($amounttt['amount']>=$total_amount){
                                    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount-$total_amount) where user_id='".$f['user_id']."'");
                                    $wallet_amount = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewallet_table where user_id='$paid_id'"));
                                     $cut_wallet=$wallet_amount['amount'];  /*total amount of sponsor*/
                                    /*echo "$cut_wallet<br>"; */
                                    
                                     $match_wallet1=$total_amount;
                                    /*echo "$match_wallet1";*/
                                    
                                              
                                                    
                                            $invoice_no = _generateInvoiceNo();
                                            $renddd=$_SESSION['invoice_no'];
                                             $amt=$cut_wallet-$match_wallet1;
                                                      
                                      /*inserting eshop_products in purchase detail table*/
  mysqli_query($GLOBALS["___mysqli_ston"], "update product_shipping_billing_address set invoiceno='$invoice_no' where invoiceno='$renddd'");
                                        $getp=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM  purchase_details WHERE user_id='".$f['user_id']."' AND (pay_type='' OR pay_mode='')");
                                        while($cart_itm=mysqli_fetch_array($getp))
                                        {
                                             $nepro=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM eshop_products WHERE product_id='".$cart_itm['p_id']."'"));
                                             // set variables to use in content below
                                              $product_name = $nepro["product_name"];
                                              $product_qty = $cart_itm["quantity"];
                                              $product_price = $nepro["price"];
                                              $product_id = $cart_itm["p_id"];
                                              $product_color = $cart_itm["color"];
                                              $product_size = $cart_itm["size"];
                                              $product_wholesale_price = $nepro["wholesale_price"];
                                              $product_points = $nepro["points"];
                                              $subtotal1 = ($product_price * $product_qty); //calculate Price x Qty
                                               $subtotal11 = ($subtotal1 + $subtotal11); 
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
                                              $subtotal = ($product_wholesale_price * $product_qty); //calculate Price x Qty
                                         $product_gst_amount = $subtotal*$nepro["product_gst"]/(100+$nepro["product_gst"]);
                                        $total_gst=($product_gst_amount+$total_gst);

$pay_status=1;
if($f['user_rank_name']!="Free User"){
   $product_type='Repurchae';
}else{
  $product_type='Activation';
}


                                            $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'user_id'=>$_SESSION['userpanel_user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'pv'=>$total_points,'dp'=>$product_wholesale_price,'gst'=>$product_gst_amount,'gst_percent'=>$nepro['product_gst'],'pay_status'=>$pay_status,'product_type'=>$product_type);
                                              
                                              $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                                             
                                          
                                                 //if($mxDb->insert_record('eshop_purchase_detail', $insert_array))
                                               

if ($_SESSION['puc']=='') {
  

 //                                                 $poc_product_details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `poc_product` where puc='".$_SESSION['puc']."' and product_id='$product_id'"));
 //                                             $poc_product_details1=$poc_product_details['qty']-$product_qty;
 // $qur = mysqli_query($GLOBALS["___mysqli_ston"], "update poc_product set qty='$poc_product_details1' where puc='".$_SESSION['puc']."' and product_id='$product_id'");

}else{


     mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE eshop_products SET qty=(qty-$product_qty) WHERE product_id='".$product_id."'");
}


                                              }


$status=1;
                                            $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$_SESSION['userpanel_user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'total_amount'=>$total_amount, 'payment_date'=>$date, 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'pp'=>$total_points1,'discount'=>$_SESSION['discount'],'pin_no'=>$pincodes,'delivery_charge'=>$_SESSION['delivery_charge'],'puc'=>$_SESSION['puc'],'payment_mode2'=>$_SESSION['mode_name'],'mrp'=>$subtotal11,'status'=>$status); 
                                            $mxDb->insert_record('amount_detail', $insert_array1);

                                            $total_bv=$total_points1;


      

 $check_ref = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['ref_id']."'"));
            
mysqli_query($GLOBALS["___mysqli_ston"], "DELETE FROM `purchase_details` WHERE  user_id='".$f['user_id']."'");

 $total_dp=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select Sum(pp) as totldp from amount_detail where user_id='".$_SESSION['userpanel_user_id']."'"));




if($total_dp['totldp']>=500){


  
$qur = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Affiliate',activation_date='$date',self_purchase='".$total_dp['totldp']."' where user_id='".$f['user_id']."'");

}



commission_pv($userid,$invoice_no,$total_bv);

 // mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE eshop_purchase_details SET pay_mode='E Pin',pay_type='E Pin' WHERE user_id='".$f['user_id']."' AND (pay_mode='' OR pay_type='')");
                       
 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`)
   values('$invoice_no','".$_SESSION['userpanel_user_id']."','0','".$total_amount."','0','123456','".$_SESSION['userpanel_user_id']."','$date','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','Shop Product Purchase','$invoice_no','Shop Product Purchase','0','Shopping Wallet','$urls')");

unset($_SESSION["cart_eshop_products"]);
unset($_SESSION["discount"]);
unset($_SESSION["ag_total"]);
unset($_SESSION['invoice_no']);
unset($_SESSION['mode_name']);
unset($_SESSION['puc']);
  


                                           header('location:eshop-invoice-details.php?inv='.$invoice_no);
                       
                                          
                                      }
                                      else{
                                         header('location:ewallet-payment-shop.php?msg=Insufficient Balance!!!');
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
                  <h3 class="panel-title"><strong>Activation Wallet : <?php echo CURRENCY.$balance123;?></strong></h3>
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
                    
                               
                       
                    <div class="form-group">
                        <label for="exampleInputAddress">Enter  Password</label>
                          <div class="input-group">
                             <span class="input-group-addon"></span>
                               <input type="password" name="password" required value="" class="form-control" id="exampleInputAddress">
                        </div>
                    </div>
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