<?php include("includes/header.php");

$uid = $_GET['uid'];
$refid = $_GET['refid'];
$nomid = $_GET['nomid'];
$upos = $_GET['upos'];



    $data=mysqli_query($GLOBALS["___mysqli_ston"],"select * from pins where pin_no='$epins'  and status='0'");
                    $data1=mysqli_fetch_array($data);
                    $pinsamount = $data1['amount'];
     
    $data2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where amount='$pinsamount'"));
    $pack_id = $data2['id'];
    $pb = $data2['pb'];
    $capp = $data2['capping'];
                    

/*if(isset($_POST['submit'])){
    
    $date = date('Y-m-d');


	$password=$_POST['epin'];
	
	$actve_usr=$_POST['username'];
	
	$reff_usr=$_POST['reff_id'];
	
	  $pbs1=$_POST['pb'];
     $amnt=$_POST['capp'];
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$actve_usr."'"));

	$ewa='pins';
	$walls="E-PINS";
    $invoice_no = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    
//  $condition =mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from pins where pin_no='".$pincodes."' and amount='$amount' and status='0' "));
//   $ref=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='$userid'"));  
//   if($condition>0){
 //$pin=mysqli_query($GLOBALS["___mysqli_ston"],"update pins set status='1',used_by='".$userid."' where pin_no='".$pincodes."'");
    $t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$actve_usr'"));
       $ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$actve_usr'"));
	if($t_code1>0)
	{
		$epinfet=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where pin_no='$password'"));
		$epincont=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where pin_no='$password'"));
		
	if($epincont>0){
	    
		$user_pin=$epinfet['pin_no'];
		
		$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
            
             $pv=$pbs1;
             $date = date('Y-m-d');

	    $lfid="TWM".$actve_usr.$rand;
	    
	    
	   	$yes=mysqli_query($GLOBALS["___mysqli_ston"], "update $ewa set status=1,receiver_id='$actve_usr',t_date='$date' where pin_no='$password'");
		if($yes)
        {
   

		mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) VALUES (NULL, '$userid', '".$pack_id."', '$amnt', '$walls', '$password', '$invoice_no', '$start', '$end', 'Package Upgrade', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$userid."','".$ref['ref_id']."','$pv')");
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$userid','0','$amount','0','$userid','$userid','$start','Package Upgrade','Package Upgrade by $reff_usr','Package Upgrade by $reff_usr ','Package Upgrade $reff_usr','$rand','Package Upgrade by $reff_usr','0','$walls','$urls')");


	
// 	Inserting Record of BV in manage bv table for all upliners code starts here
	
	$upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$actve_usr'");
	while($upline=mysqli_fetch_array($upliners))
	{
		$income_id=$upline['income_id'];
		$position=$upline['leg'];
		$user_level=$upline['level'];
	//	echo "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$amount','$position','Package Purchase Amount','$start',CURRENT_TIMESTAMP,'0','$amount')";die();
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$actve_usr','$user_level','$pbs1','$position','Package Purchase Amount','$start',CURRENT_TIMESTAMP,'0','$amnt','')");
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history1 values(NULL,'$income_id','$actve_usr','$user_level','$pbs1','$position','Package Purchase Point','$start',CURRENT_TIMESTAMP,'0','$pv','')");
   mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','".$f['user_id']."','$pbs1','0','0','0','$income_id','".$f['user_id']."','$date','Daily Purchase Level Income','Daily Purchase Level Income','Daily Purchase Level Income','Daily Purchase Level Income','$invoice_no','Daily Purchase Level Income','0','Shopping Wallet',CURRENT_TIMESTAMP,'$urls')");

	}
//   /*Inserting Record of BV in manage bv table for all upliners code ends here
  if($cure['designation']=='Free User' || $cure['user_rank_name']=='Free User'){
      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set activation_date='$start',designation='Affiliate',rank='Affiliate',user_rank_name='Affiliate' where user_id='$actve_usr'");
   
  }
  $self_purchase=$cure['self_purchase'];
  $update_pb=$self_purchase+$pbs1;
  
  $self_capping=$cure['capping'];
  $update_purchase=$self_capping+$amnt;
  
   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$pack_id."',self_purchase='$update_pb',capping='$update_purchase' where user_id='$actve_usr'");

           $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$package_name,'p_color'=>'NULL','p_size'=>'NULL','p_image'=>'NULL','user_id'=>$f['user_id'],'p_id'=>$pack_id,'quantity'=>1,'net_price'=>$amnt,'price'=>$amnt,'pay_mode'=>'Epin', 'pay_type'=>'Epin','purchase_date'=>$date,'discount'=>'','shipping'=>'','pv'=>$pbs1,'bv'=>$pbs1,'rp'=>$pbs1, 'gp'=>$pbs1, 'dp'=>$amnt,'basic_dp'=>$basic_dp,'product_type'=>'','gst'=>$gst, 'gst_percent'=>'','ttype'=>'Package Purchase','buy_type'=>'By Ref "'.$income_id.'"');
        $mxDb->insert_record('eshop_purchase_detail', $insert_array);
   
     $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$actve_usr,'net_amount'=>$amnt,'payment_mode'=>'Epin', 'purchase_type'=>'1',
        'total_amount'=>$amnt, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$amnt,'mrp'=>$amnt,'pp'=>$pbs1,
        'discount'=>'','pin_no'=>'','puc'=>'','delivery_charge'=>'','delivery_type'=>'','ttype'=>'',
        'buy_type'=>'','voucher'=>''); 
        $mxDb->insert_record('amount_detail', $insert_array1);
        
   
               
  $ref_1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='$actve_usr'"));  
                $ref_plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='".$ref_1['ref_id']."'"));
                $req_plan=$ref_plan['user_plan'];
			  	$comm_ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$req_plan."'"));
			  	$ref_pamnt=$comm_ref['amount'];
// /*if($ref_1['ref_id']!='cmp'){
//     commission_of_referal($ref_1['ref_id'],$userid,$invoice_no,$_POST['package_id']);
//   // commission_of_referal($_SESSION['sponsorid'],$user_id,$ref_pamnt,$invoice_no,$req_plan);

// 	}
?>
<script type="text/javascript">
window.location.href='eshop-invoice-details.php?inv=<?php echo $invoice_no;?>';
</script>
<?php
exit;
}
					
	}else{
	    ?>
	    <script type="text/javascript">

						   window.location.href='active-user-withepin.php?msg1=Please enter valid Pins !!';

						   </script>
<?php	}
			}
			
}*/

    
  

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
 <script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.9/jquery-ui.js"></script>
   <style>
   button.btn.btn-primary.waves-effect.waves-light {
    margin-bottom: 17px;
}
   </style>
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



            <div class="col-md-8 col-md-offset-2">
              
<br>
              <section class="panel panel-primary">
                  <!-- Nav tabs -->
<ul class="nav nav-tabs" role="tablist" id="myTab">
  <li  class="active"><a href="#previousIssue" role="tab" data-toggle="tab">Active User by Tree</a></li>
  <li><a href="#currentIssue" role="tab" data-toggle="tab">Active User By Referral Link</a></li>
</ul>

              
               <div class="panel-body">
                    <div class="tab-content">
                   <div class="tab-pane active" id="previousIssue">
                   
                        <header class="panel-heading">
                  <h4 class="panel-title">Active User by Tree</h4>
                </header>
                     <form  method="POST" action="../post-action.php">
                         <input type="hidden" name="action" value="NewUserRegistration"> 
							
							
								<div class="col-sm-12 mar-t-b">
									<label class="field_title">Sponsor</label>
									
									<div class="form_input">
							  <input type="text" class="form-control" placeholder="Sponsor Id"  name="sponsorid" required autocomplete="off" id="sponsorid" value='<?=$uid?>'  readonly>
									</div>
									
								</div>
								
								</br>
								
								 <div class="col-sm-6 mar-t-b">
								     <label class="field_title">Placement</label>
                                <input class="form-control" type="text" name="placementid" id="placementid1" value="<?=$nomid?>" placeholder="Placement ID" readonly/>
                                
                                
                              </div>
							
								<div class="col-sm-12 mar-t-b">
								    <label class="field_title">Position</label>
								
									<div class="form_input">
										<input type="text" name="binary_pos"  class="form-control" value='<?=$upos?>' required readonly/>
									</div>
								</div></br>

								
                          <div class="clearfix"></div>
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;"><h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;"> Personal Information</h3></div><br/> 
                                                    
                                                    
                                                    
                                                    <div class="col-sm-4 mar-t-b">
                                                        <label for="firstname">Enter First Name:</label>
                                                      <input class="form-control" name="firstname" required type="text">
                                                    </div>
                                                    <!-- <div class="col-sm-4 mar-t-b">-->
                                                    <!--    <label for="firstname">Enter Middle Name:</label>-->
                                                    <!--  <input class="form-control" name="middle_name" required type="text">-->
                                                    <!--</div>-->
                                                      <div class="col-sm-4 mar-t-b">
                                                        <label for="firstname">Enter Last Name:</label>
                                                      <input class="form-control" name="lastname" required type="text">
                                                    </div> <div class="clearfix"></div>
                                                    <div class="col-sm-4 mar-t-b">
                                                      <label for="dob">Account Type:</label><br>
                                                       <input type="radio" id="acctype" onchange="toggleBusiness(1)" name="acctype" value="Individual">
                                                         <label for="Individual">Individual</label><br>
                                                         <input type="radio" id="acctype" onchange="toggleBusiness(2)" name="acctype" value="Business">
                                                         <label for="Business">Business</label>
                                                         
                                                         <script>
                                                             function toggleBusiness(type){
                                                                 if(type == 1){
                                                                     document.getElementById("individual").style.display = "block"
                                                                     document.getElementById("business").style.display = "none"
                                                                 }else{
                                                                     document.getElementById("business").style.display = "block"
                                                                     document.getElementById("individual").style.display = "none"
                                                                 }
                                                             }
                                                         </script>
                                                         
                                                    </div><div class="clearfix"></div>
                                                     <div id='individual' style='display:none;'>
                                                         
                                                  <div class="col-sm-6 mar-t-b" id="ssn">
                                                      <label for="id_no">Enter SSN No:</label>
                                                      <input class="form-control" name="id_no" id="id_no" type="text" maxlength="9" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                    
                                                    </div>
                                                    <div id='business' style='display:none;'>
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business Name:</label>
                                                      <input class="form-control" name="business_name" id="business_name" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business Type:</label>
                                                      <input class="form-control" name="business_type" id="business_type" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                     <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business TIN/EIN:</label>
                                                      <input class="form-control" name="business_no" id="business_no" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                   </div>
                                                  <!-- <div class="col-sm-6 mar-t-b">
                                                       <label for="father_name">Enter Father/Husband Name:</label>
                                                      <input class="form-control" type="text" name="father_name" required>
                                                    </div>-->
                                                 
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="dob">Select Date Of Birth:</label>
                                                       <input class="form-control" type="date" name="dob" id="bdate" autocomplete="off" max='2004-01-01'  required>
                                                     <!-- <input class="form-control" type="text" name="dob" id="bdate" autocomplete="off">-->
                                                    </div> 

                                                    <!-- <div class="col-sm-6 mar-t-b">
                                                         <label for="gender">Select Gender:</label>
                                                      <select class="form-control" name="gender" required>
                                                        <option value="">Select Gender</option>
                                                        <option value="Male">Male</option>
                                                        <option value="Female">Female</option>
                                                      </select>
                                                    </div> -->
                                                    <div class="col-sm-6 mar-t-b">
                                                    <label for="phone">Enter New Member's Phone Number:</label>
                                                    <input class="form-control" type="text" id="numberss" required name="phone" maxlength="10">
                                                     <!-- <span id="epan" style="color:#FF0000;"></span>-->
                                                     <span id="checkphone"></span>
                                                    </div>
                                                  
                                                   <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Email Address:</label>
                                                     <input class="form-control" type="email" name="email" id="email" required>
                                                      <span id="checkemail"></span>
                                                    </div>
                                                     <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Your Street Address :</label>
                                                     <input class="form-control" type="text" name="address" id="address" required>
                                                    </div>
                                                    
                                                     <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter City Name:</label>
                                                     <input class="form-control" type="text" name="city" id="city" required>
                                                    </div>
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter State Name:</label>
                                                     <input class="form-control" type="text" name="state" id="state" required>
                                                    </div>
                                                    
                                                   
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Zip code:</label>
                                                     <input class="form-control" type="text" name="zipcode" id="zipcode" required>
                                                    </div>
                                                     <div class="col-sm-6 mar-t-b">
                                                      <label>Country</label>
                                                        <select class="form-control" name="country" id="country"  required >
                                                         <option value=''>--Select Country--</option>
                                                        <?php 
                                                            $resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
                                                            while($cnrty = mysqli_fetch_array($resos2)){ ?>
                                                            <option value="<?php echo $cnrty['name']?>">  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']'?></option>
                                                        <?php }
                                                        ?>
                                                        </select>
                                                    </div>
                                                   
                                                    
                                                    <div class="clearfix"></div>
                          
                                                       
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;">
                                                        <h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;">Co-Applicant  
                                                       &nbsp;&nbsp;  <input type="radio" name='typs' id="checkbox1" value='Yes'/>Yes
                                                        <input type="radio" name='typs' id="checkbox2" value='No'/>No
                                                          <script>
                                                  
                                                                    $(document).ready(function(){
                                                                    $("#checkbox2").click(function(){
                                                                    $("#cofounder").fadeOut();
                                                                    });
                                                                    $("#checkbox1").click(function(){
                                                                    $("#cofounder").fadeIn();
                                                                    });
                                                                    });
                                                          
                                                         </script>
                                                                          
                                                        </h3></div>
                                                        <br/> 
                                                     <div id='cofounder' style='display:none;'> 
                                                    <div class="col-sm-4 mar-t-b">
                                                      <label for="dob">Co-Applicant Name:</label>
                                                     
                                                     <input class="form-control" type="text" name="appli_name" id="appli_name" placeholder="Co-applicant Name" autocomplete="off" >
                                                  </div>
                                                    <div class="col-sm-4 mar-t-b">
                                                        <label for="dob">Co-Applicant:</label>
                                 <!--<input class="form-control" placeholder="Nominee Name" type="text" name="nominee_name" required>-->
                                 <select name="txtRelation" id="txtRelation" class="form-control" style="width:100%;" >
                        			<option selected="selected" value="">Select Relation</option>
                        			<option value="Husband">Husband</option>
                        			<option value="Wife">Wife</option>
                        			<option value="Father">Father</option>
                        			<option value="Mother">Mother</option>
                        			<option value="Brother">Brother</option>
                        			<option value="Sister">Sister</option>
                        			<option value="Cousin">Cousin</option>
                        			<option value="Uncle">Uncle</option>
                        			<option value="Aunt">Aunt</option>
                        			<option value="Son">Son</option>
                        			<option value="Daughter">Daughter</option>
                        			<option value="Father-in-law">Father-in-law</option>
                        			<option value="Mother-in-law">Mother-in-law</option>
                        			<option value="Brother-in-law">Brother-in-law</option>
                        			<option value="Sister-in-law">Sister-in-law</option>
                        			<option value="Partner">Partner</option>
                        			<option value="Proprietor">Proprietor</option>
                        
                        		</select>
                              </div>
                              <div class="col-sm-4 mar-t-b">
                                  <label for="dob">Co-Applicant DOB:</label>
                                 
                                 <input class="form-control" type="date" name="nom_dob" id="bdate" placeholder="Select Date Of Birth" autocomplete="off" max='2004-01-01' autocomplete="off" >
                              </div>
                                        </div>            
							 <div class="clearfix"></div>
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;"><h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;"> Account Details</h3></div><br/>
                                                    <div class="col-sm-12 mar-t-b">
                                                      <label for="username">Enter Username:</label>
                                                     <input class="form-control" name="username" required id="username" type="text" autocomplete="username_off">
                                                    <span id="checkuser"></span>
                                                    </div>
									  <div class="col-sm-6 mar-t-b">
									        <label for="username">Enter Password:</label>
                                 <input class="form-control" placeholder="Enter Login Password"  type="password" name="password" required id="txtNewPassword" >
                              </div>
                              <div class="col-sm-6 mar-t-b">
                                    <label for="username">Enter Confirm Password:</label>
                                 <input class="form-control" placeholder="Confirm Login Password" type="password" name="confirm_password" required  id="txtConfirmPassword" onkeyup="checkPasswordMatch();">
                                 <div class="registrationFormAlert" id="divCheckPasswordMatch" style="font-size:16px;color:#009999;"></div>
                              </div>
									<br>
							   <div class="col-sm-12 mar-t-b">
                                 <!--<p class="text-info"><span>Note</span>:- TDS will be deduct 20% untill you update PAN number </p>-->
                              <input type="radio" name="term_cond" required> <font class="bldf"><a href="terms-of-use.php" target="_blank">I Have Read And Agree to the Terms & Conditions, Disclaimer, Agreement & Policy in Free Registration</a></font>
                                </div><br>
								<div class="form_grid_12">
									<div class="form_input">
									 <button type="submit" name="submit" id="submit_button" class="btn btn-primary btn-lg">Continue</button>
									</div>
								</div>
						</form>
						</div>      

					   <div class="tab-pane" id="currentIssue">
                   
                        <header class="panel-heading">
                  <h4 class="panel-title">Active User by Referral Link</h4>
                </header>
                     <div class="card-box" style="text-align: left;">
                                                                                                       
                                 Referral Link :  <a href="https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>" rel="gallery" target="_blank">
                               https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>
                           </a>  <br/>
                           <br/>

                            <a href="http://www.facebook.com/sharer.php?u=https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Facebook</button> </a> 

                            <a href="http://twitter.com/share?url=https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Twitter</button> </a> 

                            <a href="https://api.whatsapp.com/send?text=https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Whatsapp</button> </a>
                           
                               <a href="https://plusone.google.com/_/+1/confirm?hl=en&url=https://upwardint.com/dashboard/register-1.php?ref=<?=$uid?>&&group_type=<?=$upos?>&&pl_id=<?=$nomid?>" target="_blank"><button class="btn btn-primary waves-effect waves-light">Share on Google+</button> </a>
                            <br/>

                                    <!-- sample modal content -->
                                </div>
						</div>   	
					</div>	
						</div>
              </section>
            

            </div> <!-- /col-md-6 -->



          </div>
                    </div> <!-- container -->

            <!-- content -->
 <script>
            document.getElementById("country").addEventListener("change", (e) => {
                if (e.target.value == "NIGERIA") {
                    $("#ssn").hide();
                   
                }else{
                     $("#ssn").show();
                }
                
                 
            })
        </script>
 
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
        
      <script type="text/javascript"><!--
         function checkPasswordMatch() {
         var password = $("#txtNewPassword").val();
         var confirmPassword = $("#txtConfirmPassword").val();
         if (password != confirmPassword)
         $("#divCheckPasswordMatch").html("Login Password Do Not Match!");
         else
         $("#divCheckPasswordMatch").html("Passwords match.");
         }
         //-->
      </script>
 
         

    </body>
</html>