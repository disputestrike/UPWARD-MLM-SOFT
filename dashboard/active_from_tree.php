<?php 
session_start();
include("includes/header.php");

$uid = $_GET['uid'];
$refid = $_GET['refid'];
$nomid = $_GET['nomid'];
$upos = $_GET['upos'];

    $_SESSION['uid']=$uid;
$_SESSION['refid']=$refid;
$_SESSION['nomid']=$nomid;
$_SESSION['upos']=$upos;







/* Sponsor Commission Code Starts Here*/
function commission_of_referal($ref,$useridss,$invoice_no,$packages){
	$date=date('Y-m-d');
	//$commpac=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from lifejacket_subscription where user_id='".$ref."' order by id desc limit 0,1"));
	//$commpac1=$commpac['package'];
// echo "select * from status_maintenance where id='".$packages."'";die();
	
//	echo $ref.'----'.$useridss.'-----'.$invoice_no.'-----'.$packages;die;
	
	$comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$packages."'"));
	$price=$comm['amount'];
	$spc=$comm['sponsor_commission'];
	$amount=$spc*$price/100;
	$admin=$amount*5/100;
	$tds=$amount*5/100;
	$deduct=$admin+$tds;
	$rwallet=$amount-$deduct;
	
// 	echo $rwallet;die;
	
	if($rwallet!='' && $rwallet!=0){
	    
	       
	    
    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
	//	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");
		
   	mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','$admin','$tds','$ref',
    	'$useridss','$date','Referral Income','$price','$spc','$deduct','$invoice_no','$packages','1','E Wallet',CURRENT_TIMESTAMP,'$urls','')");
    	
   	}

}
/* Sponsor Commission Code Ends Here*/


    $date = date('Y-m-d');
   if(isset($_POST['submit'])){
if(($_POST['package_id']!='') && ($_POST['password']!='') && ($_POST['userid']!=''))
{
//   print_r($_POST);die; 
$pack_idd = $_POST['package_id'];
	$password=$_POST['password'];
	$act_user=$_POST['userid']; // whome i active
	$act_spon=$_POST['sponsor']; // refral whome i active
	$reg_by=$_POST['reg_by']; // activator
	
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$act_user."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_POST['package_id']."'"));
    
    $package_name=$comm['name'];
     $pbs1=$comm['pb'];
     $amnt=$comm['amount'];
$capp=$comm['capping'];
	$ewa='shopping_e_wallet ';
	$walls="E Wallet";
    $invoice_no = rand(0000000001,9000000000);
    $start=date('Y-m-d');
   // $end = date('Y-m-d', strtotime('+12 months'));
    
$old_pack=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='".$act_user."' and pb='$pbs1' and amount='$amnt'"));
if($old_pack>0){
header('location:active_from_tree.php?msg1=Please check You are already activated with this package.');

    exit;
}
    
    

    $t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' and t_code='$password'"));
       $ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'"));
	if($t_code1>0)
	{

		$ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where user_id='$reg_by'"));
		$user_ewalletamt=$ewalletdetail['amount'];
// 		echo $user_ewalletamt.'--'.$amnt;die;
		$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        if($user_ewalletamt>=$amnt)
        {
             $pv=$pbs1;

	    $lfid="MDI".$act_user.$rand;
	   	$yes=mysqli_query($GLOBALS["___mysqli_ston"], "update $ewa set amount=(amount-$amnt) where user_id='$reg_by'");
		if($yes==TRUE)
        {

		mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`)
		VALUES (NULL, '$act_user', '".$_POST['package_id']."', '$amnt', '$walls', 'xx00xx', '$invoice_no', '$start', '$end', 'Package Upgrade', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$reg_by."','".$act_spon."','$pv')");
		
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) 
		values('$invoice_no','$act_user','0','$amnt','0','$act_user','$userid','$start','Package Upgrade','Package Upgrade by $userid','Package Upgrade by $userid ','Package Upgrade for $act_user','$pbs1','Package Upgrade of $pack_idd','0','$walls','$urls')");


	
	/*Inserting Record of BV in manage bv table for all upliners code starts here*/
	        
        	
        	$torall = $amnt*10/100;  // total amount's 10 % rest is my
        	$charges = $torall*10/100;  // my amount
        	
        	$deduct = $charges/2;
        	
        	$admn_chrg= $deduct;
        	$tds_chrg= $deduct;
        	
        	$final = $torall-$charges;
	
	
	$upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$act_user'");
	while($upline=mysqli_fetch_array($upliners))
	{
		$income_id=$upline['income_id'];
		$position=$upline['leg'];
		$user_level=$upline['level'];
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$act_user','$user_level','$pbs1','$position','Package Purchase Amount','$start',CURRENT_TIMESTAMP,'0','$amnt','$walls')");

	}
   /*Inserting Record of BV in manage bv table for all upliners code ends here*/
  if($cure['designation']=='Free User' || $cure['user_rank_name']=='Free User'){
      
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set activation_date='$start',designation='Affiliate',rank='Affiliate',user_rank_name='Affiliate' where user_id='$act_user'");
   
  }
  $self_purchase=$cure['self_purchase'];
  $update_pb=$self_purchase+$pbs1;
  
  $self_capping=$cure['capping'];
  $update_purchase=$capp;
  
  $gst=12;
  
   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_POST['package_id']."',self_purchase='$update_pb',capping='$update_purchase' where user_id='$act_user'");

        $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$package_name,'p_color'=>'NULL','p_size'=>'NULL','p_image'=>'NULL','user_id'=>$act_user,
        'p_id'=>$_POST['package'],'quantity'=>1,'net_price'=>$amnt,'price'=>$amnt,'pay_mode'=>'Shopping Wallet', 'pay_type'=>'Shopping Wallet','purchase_date'=>$date,
        'discount'=>$pack_idd,'shipping'=>'','pv'=>$pbs1,'bv'=>$pbs1,'rp'=>$pbs1, 'gp'=>$pbs1, 'dp'=>$amnt,'basic_dp'=>$_POST['package'],'product_type'=>$userid,'gst'=>$gst, 'gst_percent'=>'12',
        'ttype'=>'Package Purchase','buy_type'=>'');
        $mxDb->insert_record('eshop_purchase_detail', $insert_array);
       
       
        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$act_user,'net_amount'=>$amnt,'payment_mode'=>'Shopping Wallet', 'purchase_type'=>'1',
        'total_amount'=>$amnt, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$amnt,'mrp'=>$amnt,'pp'=>$pbs1,
        'discount'=>$pack_idd,'pin_no'=>'','puc'=>'','delivery_charge'=>'','delivery_type'=>'','ttype'=>'Package Purchase',
        'buy_type'=>'','voucher'=>''); 
        $mxDb->insert_record('amount_detail', $insert_array1);
                        
               
  $ref_1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='$act_user'"));  
                $ref_plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='".$ref_1['ref_id']."'"));
                $req_plan=$ref_plan['user_plan'];
			  	$comm_ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$req_plan."'"));
			  	$ref_pamnt=$comm_ref['amount'];
			  	
if($ref_1['ref_id']!='cmp'){
    
    commission_of_referal($ref_1['ref_id'],$act_user,$invoice_no,$_POST['package_id']);
   // commission_of_referal($_SESSION['sponsorid'],$user_id,$ref_pamnt,$invoice_no,$req_plan);

	}

header('location:eshop-invoice-details.php?inv='.$invoice_no);

    exit;
    }
    
            
        }else { 
                    header('location:active_from_tree.php?msg1=Insufficient Fund In your e-Wallet');
 } 
	    
	} else {
            	header('location:active_from_tree.php?msg1=Please enter valid Password!!');
	}
        } else {
                         header('location:active_from_tree.php?msg1=Validation Error Occurs');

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

                       <div class="row">
<h4 style="color:green;text-align: center;float:right;"><?php echo @$_GET['msg'];?></h4>

            <div class="col-md-7 col-md-offset-2">
<br>
              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Active User Tree</h4>
                </header>
                <?php
                 // $data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin_bank"));
                 
                ?>
                   <div class="panel-body">
                       <p style="color:red;text-align: center; font-size: 20px;"><?php echo $_GET['msg1'];?></p>
                       <?php $data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from shopping_e_wallet where user_id='".$f['user_id']."'"));?>
                       <p style="text-align:center;color:green;font-size:20px">You Balance : INR <strong><?php echo number_format($data['amount'],2);?></p>
                    
                     <form method="POST" enctype="multipart/form-data">
                         
							<?php if($_SESSION['refid']){?>
								<div class="form_grid_12">
									<label class="field_title">Sponsor</label>
									<div class="form_input">
										<input type="hidden" tabindex="1" name="sponsor"  class="form-control" value='<?php echo $_SESSION['refid']?>' required readonly/>
											<input type="hidden" tabindex="1" name="reg_by"  class="form-control" value='<?php echo $f['user_id']?>' required readonly/>
									</div>
								</div>
								<?php } ?>
								</br>
								<div class="form_grid_12">
									<label class="field_title">User Id</label>
									<div class="form_input">
										<input type="text" tabindex="1" name="userid"  id="username" class="form-control" value='<?php if($_SESSION['uid']!=''){ echo $_SESSION['uid'];}else{ echo ''; }  ?>' <?php if($_SESSION['uid']!=''){ echo 'readonly';}  ?> required/>
									<input type="hidden" tabindex="1" name="reg_by"  class="form-control" value='<?php echo $f['user_id']?>' required readonly/>
								
									</div>
								</div>
								<span id="checkuser"></span>
								</br></br>
								
								
									
							
								<div class="form_grid_12">
									<div class="form_input">
										<button type="submit" class="btn btn-primary center-block" id="actuser" name="submit">Submit</button>
									</div>
								</div>
						</form>
						</div>      

              </section>
            

            </div> <!-- /col-md-6 -->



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
        
  <script type="text/javascript">
    $(document).ready(function() {
    $("#username").keyup(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var username = $(this).val();
    // var amount = $('#amnount').val();
 
    if(username.length < 1){$("#checkuser").html('');return;}
    if(username.length >= 1){
    $("#checkuser").html('<img src="images/preloader.gif" />');
    $.post('check_user1.php', {
        'username':username
        
    }, function(data) {
      $("#checkuser").html(data);
        
    });
    }
    }); 
    });
         </script>

         

    </body>
</html>