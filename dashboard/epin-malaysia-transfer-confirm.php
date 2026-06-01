<?php 
ob_start();
include("includes/header.php");
if($_POST['amounts']=='' || $_POST['user']=='')
{
   echo "<script language='javascript'> alert('Enter Details!'); window.location.href='epin-malaysia-transfer.php'; </script>"; exit;
}

if(is_numeric($_POST['amounts']))
{
}
else
{
   echo "<script language='javascript'> alert('Enter Numbers only!'); window.location.href='epin-malaysia-transfer.php'; </script>"; exit;
}


 if( $_POST['t_password'] != $f['t_code'] )
      {
        
          echo "<script language='javascript'> alert('Wrong Transaction Password!'); window.location.href='epin-malaysia-transfer.php'; </script>"; exit;
        }

      $newcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where user_id='".$_POST['user']."' || username='".$_POST['user']."'"));  

      if($newcount>0)
      {
          $newcountrd=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where user_id='".$_POST['user']."' || username='".$_POST['user']."'"));  
          $nwdr=$newcountrd['user_id'];


          if($nwdr==$f['user_id'])
          {
            
              echo "<script language='javascript'> alert('You Cannot transfer to your own account!'); window.location.href='epin-malaysia-transfer.php'; </script>"; exit;
          }
          else
          {

             $mysql_num_rows_count1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$f['user_id']."' and down_id='$nwdr'"));
             $mysql_num_rows_count2=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='".$f['user_id']."' and income_id='$nwdr'"));
             if($mysql_num_rows_count1>0 || $mysql_num_rows_count2>0)
             {

             }
             else
             {
                 echo "<script language='javascript'> alert('Sorry you cannot transfer to other line member!'); window.location.href='epin-malaysia-transfer.php'; </script>"; exit;
             }

          }
      }
      else
      {
          echo "<script language='javascript'> alert('Sorry no such member found!'); window.location.href='epin-malaysia-transfer.php'; </script>";
          exit;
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
                        <!-- end row -->

                      <div class="row">
                             <div class="col-md-12">
                                <div class="card-box">
                                    
  <form name="bankinfo" method="post" action="epin-malaysia-transfer-code.php">
              <section class="panel">

                <header class="panel-heading">
                  <h3 class="panel-title">E Pin Malaysia Transfer Confirmation</h3>
                </header>
               
                <div class="panel-body">
<input name="wallet" id="wallet" type="hidden" tabindex="1" required class="" style="width:4%;" value="final_e_wallet" checked="checked" />
            
           <div class="form-group">
                      <label for="exampleInputAddress">Confirm Userid / Username</label>
                      <div class="input-group">
                      
                        <?php echo $_POST['user'];?> / <?php 



                        $restd=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_POST['user']."' || username='".$_POST['user']."'"));
                        echo substr($restd['first_name'], 0, -3) . 'xxx'." ".substr($restd['last_name'], 0, -4) . 'xxxx'; ?>
                        <input type="hidden" name="user" required value="<?php echo $_POST['user'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>

           <div class="form-group">
                      <label for="exampleInputAddress">Confirm pin to transfer</label>
                      <div class="input-group">
                       
                        <?php echo $_POST['amounts'];?>
                        <input type="hidden" name="amounts" required value="<?php echo $_POST['amounts'];?>" class="form-control" id="exampleInputAddress">
                      </div>
                    </div>
                         
              <input type="hidden" name="t_password" required value="<?php echo $_POST['t_password'];?>" class="form-control" id="exampleInputAddress">
                     
                 <div class="row">
            <div class="col-md-12">
              <div class="panel">
                <div class="panel-body">
                  <input type="submit" name="update" value="Transfer" class="btn btn-primary">             </div>
              </div>
            </div>
          </div>

              </section>

</form>
                                




                                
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