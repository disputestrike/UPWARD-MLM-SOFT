<?php 
include("includes/header.php");
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if($_POST['password']==$f['t_code'])
{

    $quest=$_POST['priceid'];
     $eshare_price=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_group where id='$quest'")); 
     $remain=$eshare_price['remain'];

     if($remain<$_POST['amount'])
     {
         header("location:sell-share.php?msg=You cannot sell more than available unit !");
              exit;

     }

    $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'"));

      $amount=$_POST['amount'];
      $amount_twenty=$walletamt['amount']*20/100;
      if($amount>$amount_twenty && $f['user_id']!='123456')
      {
           header("location:sell-share.php?msg=You cannot sell more than E Share Max List !");
              exit;
      }



    
    if($walletamt['amount']>=$_POST['amount'])
    {
    }
    else
    {
         header("location:sell-share.php?msg=Insufficient E Share in your wallet !");
        exit;
    }

}
else
{
    header("location:sell-share.php?msg=Wrong Transaction Password !");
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
  $next_due_date = date('Y-m-d', strtotime($old_date. ' +30 days'));

  $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'"));
  if($walletamt['amount']>=$total_amt)
          {
            $newdate=date('Y-m-d h:i:s');
          
            $eshareprice=$_POST['rate'];

            $ehsare_units=$amount*$eshareprice;

            $derf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshare_group where group_value>='$amount' order by id asc limit 0,1"));
            $availeamont=$derf['group_value'];
            $availid=$_POST['priceid'];
            if($availid=='')
            {
                $availid=1;
            }
            else
            {
                $availid=$availid;
            }

            $batch_no=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from lifejacket_subscription where user_id='".$f['user_id']."'"));

            $remainspin=$walletamt['amount']-$amount;
            mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `sell_eshare` (`id`, `user_id`, `available_eshare`, `eshare_purchase_amount`, `eshare_rate`, `units_sold`, `eshare_group_id`, `purchase_date`, `present_spin`, `remaining_spin`, `status`, `posted_date`, `lock_date`,`unlock_date`,`invoice_no`,`pin_type`,`batch_no`) VALUES (NULL, '".$f['user_id']."', '$availeamont', '$amount', '$eshareprice', '$ehsare_units', '$availid', '$newdate', '".$walletamt['amount']."', '$remainspin', '0', '".date('Y-m-d')."','".date('Y-m-d')."','Success','$invoice_no','E Share Sell','$batch_no')");

           
          
            $rand=rand(0000000001,999999999);
            $date=date('Y-m-d');
            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
            mysqli_query($GLOBALS["___mysqli_ston"], "update final_eshare_wallet set amount=(amount-$total_amt) where user_id='$user_id'");

            mysqli_query($GLOBALS["___mysqli_ston"], "update final_sellpeshare_wallet set amount=(amount+$ehsare_units) where user_id='$user_id'");


            mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no', '".$f['user_id']."', '0', '$total_amt', '0', '123456', '".$f['user_id']."', '$date', 'E Share Sell', 'E Share Sell by user', '0', 'E Share Sell', '$invoice_no', 'E Share Sell', '0', 'E Share Wallet','$urls')");

            mysqli_query($GLOBALS["___mysqli_ston"], "update eshare_group set listed=(listed+$total_amt) where id='$availid'");
            mysqli_query($GLOBALS["___mysqli_ston"], "update eshare_group set remain=(remain-$total_amt) where id='$availid'");

          header("location:sharelisting.php?msg=E Share Sell Successfully !");
          exit;
          }
          else
          {
            header("location:sell-share.php?msg=Insufficient E Share in your wallet !");
          }
  }
  else
  {
    header("location:sell-share.php?msg=Wrong Transaction Password !");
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

                                <p class="label label-primary" style="font-size:14px;">E Share Listing Confirmation</p>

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


                                            <?php 
            $eshareprice=$_POST['rate'];

         

          
           
            $availid=$_POST['priceid'];
            ?>

                                            <tr>
                                            <td colspan="3"> <strong>Price ID </strong></td>
                                            <td colspan="2"><strong><?php echo $availid; ?></strong></td>
                                            </tr>

                                            <tr>
                                            <td colspan="3"> <strong>Price </strong></td>
                                            <td colspan="2"><strong><?php echo $eshareprice; ?></strong></td>
                                            </tr>
 <?php
                                             $walletamt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from final_eshare_wallet where user_id='$userid'"));

 
                                            ?>
                                            <tr>
                                            <td colspan="3"> <strong>Available E Share </strong></td>
                                            <td colspan="2"><strong><?php echo $walletamt['amount'];?></strong></td>
                                            </tr>

                                           
                                            <tr>
                                            <td colspan="3"> <strong>E Share Max List</strong></td>
                                            <td colspan="2"><strong><?php 
                                            if($f['user_id']!='123456')
                                            {
                                                 echo $dfg=$walletamt['amount']*20/100;
                                            }
                                            else
                                            {
                                                echo $dfg=$walletamt['amount'];

                                            }


                                            ?></strong></td>
                                            </tr>

                                             <tr>
                                            <td colspan="3"> <strong>Listed E Share</strong></td>
                                            <td colspan="2"><strong><?php echo $_POST['amount'];?></strong></td>
                                            </tr>

                                            <tr>
                                            <td colspan="3"> <strong>Listed E Share Value</strong></td>
                                            <td colspan="2"><strong><?php echo $_POST['amount']*$eshareprice;?></strong></td>
                                            </tr>


                                            <input type="hidden" name="rate" value="<?php echo $eshareprice;?>">
                                            <input type="hidden" name="priceid" value="<?php echo $availid;?>">


                                            <input type="hidden" name="amount" value="<?php echo $_POST['amount'];?>">
                                            <input type="hidden" name="password" value="<?php echo $_POST['password'];?>">

                                            <tr><td colspan="3"><a href="sell-eshare.php"><input type="button" value="Back" class="btn btn-primary stepy-finish"></a></td><td colspan="2"> <input name="submits" type="submit" value="Confirm" class="btn btn-primary stepy-finish"></td></tr>
                                            
                                          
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