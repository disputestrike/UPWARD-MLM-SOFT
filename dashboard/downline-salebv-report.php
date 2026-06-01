<?php include("includes/header.php");
include("pagignation.php");
 if($_POST['submits'])
{

//$page_flag=0;

$frm=date('Y-m-d',strtotime($_REQUEST['from']));

$til=date('Y-m-d',strtotime($_REQUEST['to']));

$frm11=$_REQUEST['from'];
$til11=$_REQUEST['to'];

//$dfrom=explode("/",$frm);

//$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

//$dednd=explode("/",$til);
//$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];

//12/21/2019

if($frm!='' && $til!='')
{
       $query123=" and purchase_date between '$frm' and '$til' "; 
       $query1234=" and activation_date between '$frm' and '$til' "; 
          $query12345=" and date between '$frm' and '$til' "; 
       $type=1;
    //$frm=date('d-m-Y',strtotime($row_config['registration_date']));
  //$query123="where registration_date>='$frm' and registration_date<='$til' ";  
//$query123="where Date(registration_date)>='$frm' and DATE(registration_date)<='$til' ";  
}


   // echo $query123; 
   //die();
}   
if($type==0){
$currentMonthStartDate = date('Y-m-01');
$currentMonthEndDate = date('Y-m-t');
//  $query123=" and purchase_date between '$currentMonthStartDate' and '$currentMonthEndDate' "; 
$query123='';
$query12345='';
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
                            <div class="col-sm-12">
                                
                       <!-- <form name="frm" action="export_purchase_report.php" method="post">-->
                        <form name="frm" action="" method="post">
                          <div class="col-md-3">
                              <input type="date" name="from" class="form-control"  value="<?=$frm11;?>" required>
                          </div>
                         <div class="col-md-3">
                              <input type="date" name="to" class="form-control"   value="<?=$til11;?>" required>
                              
                              
                          </div>
                           <input type="hidden" name="user_id" value="<?php echo $userid;?>" class="form-control" >
                          
                          
                         <div class="col-md-3">
                              <input type="submit" class="btn btn-success" name="submits" value="Submit">
                          </div>
                          
                          
                        </form>
                        
                     <!--   <div class="col-md-3">
                                <a href="export_purchase_report.php?user_id=<?php echo $userid;?>" class="btn btn-success">All Export in excel</a> 
                        </div>-->
                                
                                
<!--<form method="POST">
<input name="from" value="<?= $frm; ?>"  placeholder="Enter Start Date" id="bdate" type="date">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="<?= $til; ?>" id="bdate1" type="date">&nbsp;&nbsp;
<input type="submit" name="submits" value="Search" class="btn btn-success">           
</form>-->

   <a href="export_downlineSalebvreport_list.php?query123=<?php echo $query123;?>" class="btn btn-success">Export in excel</a>

                            </div>
                        </div>    

                       <br/>
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0"><b>Downline BV Sales Report</b></h4>
                                    <p class="text-muted font-14 m-b-30">  </p>


<?php 
$totalpvleft=0;
$totalpvright=0;
$config_query_record1="SELECT * from amount_detail where user_id IN (SELECT down_id from level_income_binary where income_id='$userid' )  $query123 ";
$res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record1);
 while($data11=mysqli_fetch_array($res_config_count))
                          				{
$part11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='".$data11['user_id']."' and income_id='$userid'"));

  if($part11['leg']=='left'){
                   $totalpvleft=$totalpvleft+$data11['pp'];  
                  
              }else{
                   $totalpvright=$totalpvright+$data11['pp'];  
                  
              }
  	}  
  	
  	
  	 $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as bv1 from manage_bv_history where 1 $query12345 and income_id='".$userid."' and position='left' and description='Package Purchase Amount'"));
    $powerleftamt=$querys1['bv1'];
    
     $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as bv1 from manage_bv_history where 1 $query12345 and income_id='".$userid."' and position='right' and description='Package Purchase Amount'"));
    $powerrighttamt=$querys1['bv1'];
?>
</br>
                                     <b>Total Product Sales PV=<?php echo $totalpvleft+$totalpvright; ?> :</b>  (Total left =<?php echo $totalpvleft; ?>) + (Total Right =<?php echo $totalpvright; ?>)<br> 
                                 <br>
                                  <b>Total Package Purchase  PV=<?php echo $powerleftamt+$powerrighttamt; ?> :</b>  (Total Purchase  PV Left =<?php echo $powerleftamt; ?>) + (Total Purchase  PV Right =<?php echo $powerrighttamt; ?>)<br> 



</br>
<table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">                                   <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Invoice No.</th>
                                            <th>Invoice Date</th>
                                            <!--<th>Purchase Type</th>-->
                                        
                                            <th>User Id</th>
                                             <th>Username</th>
                                            <th>Full Name</th>
                                            <th>Rank</th>
                                            
                                            <th>Position</th>
                                            <th>PV</th>
                                            <!--<th>Franchise Id</th>-->
                                            <!--<th>Franchise Name</th>-->
                                        </tr>
                                        </thead>


                                        <tbody>
                                         <?php
                         $totalpv=0;$totalpvleft=0;$totalpvright=0;
                            $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                             $config_query_count="SELECT count(am_id) as counter from amount_detail where user_id IN (SELECT down_id from level_income_binary where income_id='$userid')  $query123 ";
                              $config_query_record="SELECT * from amount_detail where user_id IN (SELECT down_id from level_income_binary where income_id='$userid' )  $query123 ";

                          		if($search!='')
                          		{
                          			$config_query=" WHERE  (user_id LIKE '%".$search."%'  || invoice_no LIKE '%".$search."%'   || buy_type LIKE '%".$search."%' )";
                          				             
                          		}
                          		
                          	
                              	$config_query.="order by am_id ASC";
                              	$config_query_count.= $config_query;	
                              	$config_query_record.= $config_query;	
                              	//echo $config_query_record;die;
                              	$res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                              	$num_rec= mysqli_fetch_array($res_config_count);
                                  $num=$num_rec['counter'];
                                  
                                       
                                 // $per_page=PER_PAGE_ADMIN;
                                   $per_page=100;
                              		$values = new Paging();
                              		$valu=$values->getpage_data($num, $per_page);
                              		$val=explode("~",$valu);
                              		$cur=$val[0];
                              		$start=$val[1];
                              		$max_pages=$val[2];
                              		$config_query_record.=" LIMIT $start, $per_page " ;
                          	
                              	 $data=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
                              		if($num>0)
                                      {	
                                           $row = 0;
                                           if($_REQUEST['startp']!='' || $_REQUEST['startp']!=0){
                                              $row = 0;
                                              $allcount = $num;

                                              $val = $row + $_REQUEST['startp'];
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          if($start!='0')
                                          {
                                              $row = $start;
                                              $allcount = $num;

                                              $val =  $start;
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          
                                         $sno = $row + 1;
                                        while($data1=mysqli_fetch_array($data))
                          				{
                     $totalpp=$totalpp+$data1['pp'];

            $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['user_id']."' "));
            if($data11['user_id']!=''){
  
//echo "select * from level_income_binary where down_id='".$data1['user_id']."' and income_id='$userid' ".'<br>';
$fan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where user_id='".$data1['puc']."'"));

$part=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='".$data1['user_id']."' and income_id='$userid'"));

            ?>


                      <tr>
                        <th scope="row"><?php echo $sno;?></th>
                        
                   <td><a href="eshop-invoice-details.php?inv=<?php echo $data1['invoice_no'];?>"><?php echo $data1['invoice_no'];?></a></td>
                        <td><?php echo $data1['payment_date'];?></td>
                        <!--<td><?php echo $data1['buy_type'];?></td>-->
                        <td><?php echo $data1['user_id'];?></td>
                        <td><?php echo $data11['username'];?></td>
                        <td><?php echo $data11['first_name'].' '.$data11['last_name'];?></td>
                        <td><?php echo $data11['rank_name'];?></td>
                        <td><?php if($part['leg']=='left'){ echo "Left";}else{ echo "Right"; } ?></td>
                        <td><?php echo $data1['pp'];?></td>
                        <!--<td><?php echo $data1['puc'];?></td>-->
                        <!--<td><?php echo $fan['franchise_name'];?></td>-->
                      </tr>

                    
                            <?php
                            
                                        $sno ++;
                    			      } }
                    			       ?>
                    			         <input type="hidden" name="row" value="<?php echo $row; ?>">
                    			          <input type="hidden" name="allcount" value="<?php echo $num; ?>">
                    			       <?
                    					$p="search=".$search;
                    					$getpaging = new Paging();
                    					$getpage=$getpaging->get_paging($num, $start, $cur, $max_pages, $p, $per_page);
                    				} 
                                    else
                    				{
                    					
                    					?>
                             <!--   <tr>
                                  <td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td>
                                </tr>-->
                                <?
                    					
                    					}
                                    
                                
                              ?>       
                      
                            </tbody>
                                    </table>
                                     </div>
                            </div>
                        </div>

<?php //echo  $totalpp;?>
                       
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