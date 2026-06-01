<?php include("includes/header.php");


// $getp=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND pay_type='' AND pay_mode=''");
// $myprocount=mysqli_num_rows($getp);
// while($cart_itm=mysqli_fetch_array($getp))
// {
//     // set variables to use in content below
//     $product_name = $cart_itm["product_name"];
//     $product_qty = $cart_itm["quantity"];
//     $product_id = $cart_itm["p_id"];
//     $nwds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from products where product_id='$product_id'"));
//     $qty=$nwds['qty'];
//     if ($qty<$product_qty)
//     {
//         echo "<script language='javascript'> alert('stock not available!'); window.location.href='cart-view.php'; </script>";
//     }
// }



function _generateInvoiceNo($i)
{
  global $mxDb;
  $nwds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT invoice_no,pd_id from eshop_purchase_detail ORDER BY pd_id DESC LIMIT 1"));
 // print_r($nwds);die;
  // $rand = mt_rand(100000000000000,99999999999999999);
  $rand = ($nwds['invoice_no']+$i);
    $condition = " where invoice_no='".$rand."'";
      $args_invoice = $mxDb->get_information('eshop_purchase_detail','invoice_no',$condition,true,'assoc');
    if(isset($args_invoice['invoice_no']))
    {

      if($args_invoice['invoice_no'] == $rand)
      {
        $j=$i+1;
       // echo "Hi";die;
      $rand= _generateInvoiceNo($j);
       return $rand;
      }
      else
      {

        return $rand;
      }
    }
    else
    {

      return $rand;
    }
}
if(isset($_POST['submit']))
{


// print_r($_POST);die;
   $session_id=session_id();
   
   $name=$_POST['name'];
   $lastname=$_POST['lastname'];
   
   $email=$_POST['email'];
   $mobile=$_POST['mobile'];

   $_SESSION['name']=$name." ".$lastname;
    $_SESSION['email']=$email;
     $_SESSION['mobile']=$mobile;
  
   $line1=$_POST['line1'];
   $line2=$_POST['line2'];
   
   $Landmark=trim($_POST['Landmark']);
   
   $country=$_POST['country11'];
   $state=$_POST['state'];
   $stateb=$_POST['stateb'];
   $city=$_POST['city'];
   $pin=$_POST['pin'];
   
   $name_billing=$_POST['name_billing'];
   $last_nameb=$_POST['last_nameb'];
   
   $emailb=$_POST['emailb'];
   $mobileb=$_POST['mobileb'];
   
   $lin1b=$_POST['lin1b'];
   $lin2b=$_POST['lin2b'];
   
   $landmarkb=trim($_POST['landmarkb']);
   
   $countryb=$_POST['countryb'];
   $cityb=$_POST['cityb'];
   

    $invoice_no = _generateInvoiceNo(1);
   // echo $invoice_no;die;
    $_SESSION['invoice_no']=$invoice_no;
   $pincodeb=$_POST['pincodeb'];
 
   if($name!='' && $email!='' && $lastname!='' && $mobile!='' && $line1!='' && $country!='' && $city!='' && $pin!='' && $name_billing!='' && $last_nameb!='' && $emailb!='' && $mobileb!='' && $lin1b!='' && $countryb!='' && $cityb!='' && $pincodeb!='' && $invoice_no!='')
   {
       $getp=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND pay_type='' AND pay_mode=''");
     $myprocount=mysqli_num_rows($getp);
     if($myprocount>=1) 
     {
        while($cart_itm=mysqli_fetch_array($getp))
        {
            
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,product_size,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["p_id"]."','".$cart_itm["color"]."','".$cart_itm["size"]."','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
        }
     }
    //  header('location:shopping-payment.php');
   }
   else
   {
      header('location:cart-view.php?msg=All fields are mandatory');
   }
}


//die;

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
 <?php 
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from products");
                                  while($data1=mysqli_fetch_array($data))
                                    { 
                                    ?>
  <!-- Modal -->
<div class="modal fade" id="pro<?php echo $data1['product_id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Product Details</h4>
      </div>
      <div class="modal-body">
        
            <table class="table table-bordered table-hover table-striped">
                <tr>
                    <td colspan="2"><center><img src="../cmsadmin/product_images/<?php echo $data1['image']; ?>" class="img-responsive" alt="" style="max-height:200px;" /></center></td>
                </tr>
                <tr>
                    <td><strong>Product Name : </strong></td>
                    <td><?php echo $data1['product_name'];?></td>
                </tr>
                <tr>
                    <td><strong>Product E Wallet : </strong></td>
                    <td><?php echo $data1['points'];?></td>
                </tr>
                <tr>
                    <td><strong>Details : </strong></td>
                    <td><?php echo $data1['description'];?></td>
                </tr>
            
            </table>
        
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php } ?>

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

                                    <h4 class="m-t-0 header-title"><b>Payment option


</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                         <div class="item active">
                        
                                           <div class="row" style="margin-left: 20px;"><a href="ewallet-payment-shop.php"><input type="button" name="E Pin" value="Shopping Wallet" class="btn btn-primary"></a>&nbsp;&nbsp;&nbsp;&nbsp;
                                            &nbsp;&nbsp;&nbsp;&nbsp;<a href="#"><input type="button" name="Online" value="Online Payment" class="btn btn-primary"></a>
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