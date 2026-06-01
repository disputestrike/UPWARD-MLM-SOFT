<?php include("includes/header.php");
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
                <section id="example2">
          <div class="row">
            <div class="col-md-12">
              <!--<h1>Withdrawal Request</h1>-->
              <p><div align="center" style="color:green;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>
            </div>
           
           
          </div>
          
          
        </section> <!-- / PAGE TITLE -->
        <div class="container-fluid">
          <div class="row">
              
        <?php
  if($f['user_rank_name']!='Free User'){
      
    // $totaldirect=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' ORDER BY id"));
	   // if($totaldirect>=4){
	    
         $bank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'"));
         
      //  print_r($bank); 
            if($bank['bank_nm']!="" && $bank['ac_no']!="")
            {
        ?>
              
            <div class="col-md-6 center-block">
          <div class="text-center" style="margin-bottom:20px;">
                <a href="update-bank-info.php"><input type="submit" name="update" style="margin-bottom:0;" value="Update Bank Details" class="btn btn-primary"></a> 
            </div>
           <form name="bankinfo" method="post" action="withdrawal-request-confirm.php" class="bankinfo">
              <section class="panel">

                <header class="panel-heading">
                 <h4 class="m-t-none text-primary-lt font-thin-bold inline font-semi-bold">Withdrawal Request Form</h4>
               
              <?php 
                $walletAmountdata = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select amount from final_e_wallet where user_id='$userid'")); 
                $walletamount = $walletAmountdata['amount']; ?>
                 <h4 class="m-t-none text-primary-lt font-thin-bold inline font-semi-bold">Income Wallet Balance: <?=CURRENCY?> <?php echo number_format($walletamount,2);?></h4>
            
                <br/></header>
                <div class="panel-body">
<input name="wallet" id="wallet" type="hidden" tabindex="1" required class="" style="width:4%;" value="final_e_wallet" checked="checked" />
            
           <div class="form-group">
                      <label for="exampleInputAddress">Full Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input name="subject1" type="text" tabindex="1" value="<?php echo $f['first_name'];?>"  style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                  
                      </div>
                    </div>

                     <!-- <div class="form-group">
                      <label for="exampleInputAddress">Last Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input name="subject2" type="text" tabindex="1" value="<?php echo $f['last_name'];?>"  style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                  
                      </div>
                    </div>-->

                     <div class="form-group">
                      <label for="exampleInputAddress">Account Holder Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input name="subject3" type="text" tabindex="1" value="<?php echo $bank['acc_name'];?>" <?php if($bank['acc_name']!=''){ echo "readonly"; }?> style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                  
                      </div>
                    </div>

                 <div class="form-group">
                      <label for="exampleInputAddress">Account / IBAN Number</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input name="subject4" type="text" tabindex="1" value="<?php echo $bank['ac_no'];?>" <?php if($bank['ac_no']!=''){ echo "readonly"; }?> style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                  
                      </div>
                    </div>


  <div class="form-group">
                      <label for="exampleInputAddress">Bank Name</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input name="subject5" type="text" tabindex="1" value="<?php echo $bank['bank_nm'];?>" <?php if($bank['bank_nm']!=''){ echo "readonly"; }?> style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                      </div>
                    </div>
                   <div class="form-group">
                        <label for="exampleInputAddress">Branch Name</label>
                        <div class="input-group">
                            <span class="input-group-addon"></span>
                            <input name="subject6" type="text" tabindex="1" value="<?php echo $bank['branch_nm'];?>" <?php if($bank['branch_nm']!=''){ echo "readonly"; }?> style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="exampleInputAddress">Swift Code</label>
                        <div class="input-group">
                            <span class="input-group-addon"></span>
                            <input name="subject7" type="text" tabindex="1" value="<?php echo $bank['swift_code'];?>" <?php if($bank['swift_code']!=''){ echo "readonly"; }?> style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                        </div>
                    </div>
                   
                    <div class="form-group">
                        <label for="exampleInputAddress">Enter Amount</label>
                        <div class="input-group">
                            <span class="input-group-addon"></span>
                            <input name="subject8" type="number" tabindex="1" value=""  style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                        </div>
                    </div>
                   <!-- <div class="form-group">
                        <label for="exampleInputAddress">Description</label>
                        <div class="input-group">
                            <span class="input-group-addon"></span>
                            <input name="subject9" type="text" tabindex="1" value=""  style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                        </div>
                    </div>-->
                    <div class="form-group">
                        <label for="exampleInputAddress">Enter Password</label>
                        <div class="input-group">
                            <span class="input-group-addon"></span>
                            <input name="password" type="password" tabindex="1" value="" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required />
                        </div>
                    </div>
                    <input name="wallet_from" id="wallet_from" type="hidden" tabindex="1" value="withdrawal" />
                    <input type="hidden" id="id" name="id" value="<?php echo $userid;?>" />
                    <div class="form-group">
                        <div class="input-group">
                          <input type="submit" name="submit" value="Submit" class="btn btn-primary"> 
                        </div>
                    </div>
                </section>
            </form>    

 <?php }else{ ?> 
                          <div class="col-md-12">
                               <center><strong style="color:red; font-size:16px;">Please First Update Your Bank Details.</strong></center>
                       <!-- <center><strong style="color:red; font-size:16px;">Please First Verify Your Kyc!!</strong></center>-->
                        </div>
                        <?php } 
                        
	    //}else{ ?>
	                   <!-- <div class="col-md-12">
                               <center><strong style="color:red; font-size:16px;">You must have 4 direct member, then you can withdrawal.</strong></center>
                        </div>-->
	    <?php //}   
	    
	   } else{ ?>
	                    <div class="col-md-12">
                               <center><strong style="color:red; font-size:16px;">Please activate your account first, then you can withdrawal.</strong></center>
                       <!-- <center><strong style="color:red; font-size:16px;">Please First Verify Your Kyc!!</strong></center>-->
                        </div>
	    <?php }  
            ?> 

          </div> 
          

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
          <script>
                         $(document).ready(function(){
                         $("#demo1,#demo").blur(function(){
                         var pinnumber= $('#demo1').val();
                         var amount= $('#demo').val();
                         var total = pinnumber*amount;
                        $("#demo2").val(total);
                      });
                });
         </script>

    </body>
</html>