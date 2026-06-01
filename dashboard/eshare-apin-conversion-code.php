<?php 
include("includes/header.php");
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if($_POST['password']==$f['t_code'])
{
    $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'"));
    if($walletamt['amount']>=$_POST['amount'])
    {
    }
    else
    {
         header("location:eshare-apin-conversion.php?msg=Insufficient S Pin in your wallet !");
        exit;
    }

}
else
{
    header("location:eshare-apin-conversion.php?msg=Wrong Transaction Password !");
    exit;
}


 if(isset($_POST['submits'])){
  if($_POST['password']==$f['t_code'])
  {
 
  $amount=$_POST['amount'];
  $user_id=$f['user_id'];
  $total_amt=$amount;
  $invoice_no='INV'.rand(1000000,9999999);

  $old_date = date('Y-m-d');
 

  $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'"));
  if($walletamt['amount']>=$total_amt)
          {
            $newdate=date('Y-m-d h:i:s');
            $price_id=$_POST['price_id'];
            $price=$_POST['price'];
            $eshare_available=$_POST['eshare_available'];
            $eshare_value=$_POST['eshare_value'];
            $eshare_convert_charges=$_POST['eshare_convert_charges'];
            $apin_collected=$_POST['apin_collected'];
            $rpin_collected=$_POST['rpin_collected'];



            $rand=rand(0000000001,999999999);
            $date=date('Y-m-d');
            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

            mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `share_to_pin_conversion` (`id`, `user_id`, `price_id`, `price`, `eshare_available`, `eshare_value`, `eshare_convert_charges`, `apin_collected`, `rpin_collected`, `convertedamount`, `posted_date`, `posted_date_time`,`url`,`ttype`) VALUES (NULL, '".$f['user_id']."', '$price_id', '$price', '$eshare_available', '$eshare_value', '$eshare_convert_charges', '$apin_collected', '$rpin_collected', '$total_amt', '$date', '$newdate','$urls','E Share to A Pin')");



            mysqli_query($GLOBALS["___mysqli_ston"], "update final_eshare_wallet set amount=(amount-$total_amt) where user_id='$user_id'");

            mysqli_query($GLOBALS["___mysqli_ston"], "update final_apin_wallet set amount=(amount+$apin_collected) where user_id='$user_id'");

            mysqli_query($GLOBALS["___mysqli_ston"], "update final_rpin_wallet set amount=(amount+$rpin_collected) where user_id='$user_id'");

           mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '".$f['user_id']."', '0', '$total_amt', '0', '123456', '".$f['user_id']."', '$date', 'E Share Convertion', 'E Share to Apin Convertion', '0', 'E Share to Apin Convertion', '$invoice_no', 'E Share Convert', '0', 'E Share Wallet','$urls')");

           mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '".$f['user_id']."', '$apin_collected', '0', '0', '123456', '".$f['user_id']."', '$date', 'A Pin Coverted', 'E Share to A pin Converted', '0', 'E Share to A pin Converted', '$invoice_no', 'E Share to A pin Converted', '0', 'A Pin Wallet','$urls')");


           mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '".$f['user_id']."', '$rpin_collected', '0', '0', '123456', '".$f['user_id']."', '$date', 'R Pin Coverted', 'E Share to R pin Converted', '0', 'E Share to R pin Converted', '$invoice_no', 'E Share to R pin Converted', '0', 'R Pin Wallet','$urls')");



          header("location:eshare-apin-conversion.php?msg=E Share Converted Successfully !");
          exit;
          }
          else
          {
            header("location:eshare-apin-conversion.php?msg=Insufficient E Share in your wallet !");
          }
  }
  else
  {
    header("location:eshare-apin-conversion.php?msg=Wrong Transaction Password !");
  }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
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


                        <div class="row">

                            <div class="col-xs-4">

                                <p class="label label-primary" style="font-size:14px;">E Share Convert A Pin</p>

                            </div>

                            <div class="col-xs-4">

                               

                            </div>

                            <div class="col-xs-4">

                                

                            </div>

                        </div>





                        

<div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">
<form id="default-wizard" name="info" method="post">
                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        


                                        <tbody>
                                        
                                          
                                            <tr>
                                            <td colspan="3"> <strong>Today Date </strong></td>
                                            <td colspan="2"><strong><?php echo date('Y-m-d'); ?></strong></td>
                                            </tr>


                                            <tr>
                                            <td colspan="3"> <strong>Login ID </strong></td>
                                            <td colspan="2"><strong><?php echo $f['username']; ?></strong></td>
                                            </tr>

                                            <tr>
                                            <td colspan="3"> <strong>Rank </strong></td>
                                            <td colspan="2"><strong><?php echo $f['user_rank_name']; ?></strong></td>
                                            </tr>


                                            <?php $eshare_price=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_point where id=1")); 
            $eshareprice=$eshare_price['amount'];

         

            $derf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_group where group_value>='$amount' order by id asc"));
           
            $availid=$derf['id'];
            ?>

                                            <tr>
                                            <td colspan="3"> <strong>Price ID </strong></td>
                                            <td colspan="2"><strong><?php echo $availid; ?></strong></td>
                                            </tr>

                                            <tr>
                                            <td colspan="3"> <strong>Price </strong></td>
                                            <td colspan="2"><strong><?php echo $eshareprice; ?></strong></td>
                                            </tr>
 <?php $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'")); ?>


 
                                            <tr>
                                            <td colspan="3"> <strong> E Share Available</strong></td>
                                            <td colspan="2"><strong><?php echo $walletamt['amount'];?></strong></td>
                                            </tr>


                                            <tr>
                                            <td colspan="3"> <strong> E Share Convert to A Pin</strong></td>
                                            <td colspan="2"><strong><?php echo $_POST['amount'];?></strong></td>
                                            </tr>




                                            <tr>
                                            <td colspan="3"> <strong>E Share Value</strong></td>
                                            <td colspan="2"><strong><?php echo $exc=$_POST['amount']*$eshareprice;?></strong></td>
                                            </tr>



                                            <tr>
                                            <td colspan="3"> <strong>E Share Convert Charges</strong></td>
                                            <td colspan="2"><strong><?php echo $ec1=$exc*15/100;?></strong></td>
                                            </tr>



                                            <tr>
                                            <td colspan="3"> <strong>
                                            A Pin Collected</strong></td>
                                            <td colspan="2"><strong><?php echo $apins=(($exc-$ec1)*70/100);?></strong></td>
                                            </tr>

   

                                             <tr>
                                            <td colspan="3"> <strong>
                                            R Pin Collected</strong></td>
                                            <td colspan="2"><strong><?php echo $rpins=(($exc-$ec1)*30/100);?></strong></td>
                                            </tr>

   <input type="hidden" name="price_id" value="<?php echo $availid;?>">
   <input type="hidden" name="price" value="<?php echo $eshareprice;?>">
   <input type="hidden" name="eshare_available" value="<?php echo $walletamt['amount'];?>">
   <input type="hidden" name="eshare_value" value="<?php echo $exc;?>">
   <input type="hidden" name="eshare_convert_charges" value="<?php echo $ec1;?>">
   <input type="hidden" name="apin_collected" value="<?php echo $apins;?>">
   <input type="hidden" name="rpin_collected" value="<?php echo $rpins;?>">
   <input type="hidden" name="amount" value="<?php echo $_POST['amount'];?>">
   <input type="hidden" name="password" value="<?php echo $_POST['password'];?>">


                                            <tr><td colspan="3"><a href="eshare-apin-conversion.php"><input type="button" value="Back" class="btn btn-primary stepy-finish"></a></td><td colspan="2"> <input name="submits" type="submit" value="Confirm" class="btn btn-primary stepy-finish"></td></tr>
                                            
                                          
                                        </tbody>
                                    </table>
                                    </form>
                                </div>
                            </div>
                        </div>
                       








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