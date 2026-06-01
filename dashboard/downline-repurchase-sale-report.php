<?php include("includes/header.php");

 if($_POST[submits])
{

//$page_flag=0;

$frm=date('Y-m-d',strtotime($_REQUEST['from']));

$til=date('Y-m-d',strtotime($_REQUEST['to']));

//$dfrom=explode("/",$frm);

//$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

//$dednd=explode("/",$til);
//$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];

//12/21/2019

if($frm!='' && $til!='')
{
      $query123=" and date between '$frm' and '$til' "; 

       $query1234=" and activation_date between '$frm' and '$til' "; 

    //$frm=date('d-m-Y',strtotime($row_config['registration_date']));
  //$query123="where registration_date>='$frm' and registration_date<='$til' ";  
//$query123="where Date(registration_date)>='$frm' and DATE(registration_date)<='$til' ";  
}


   // echo $query123; 
   //die();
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
                            <div class="col-sm-6">
<form method="POST">
<input name="from" value="<?= $frm; ?>"  placeholder="Enter Start Date" id="bdate" type="date">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="<?= $til; ?>" id="bdate1" type="date">&nbsp;&nbsp;
<input type="submit" name="submits" value="Search" class="btn btn-success">           
</form>
                            </div>
                        </div>    

                       <br/>
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0"><b>Downline Repurchase Report</b></h4>
                                    <p class="text-muted font-14 m-b-30">  </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>User Id</th>
                                             <th>Username</th>
                                            <th>Full Name</th>
                                           
                                            <!--<th>PV</th>-->
                                              <!--<th>PV</th>-->
                                               <!--<th>Level</th> -->
                                            <th>Position</th>
                                            
                                             <th>Total BV</th>
                                            
                                            <!-- <th>Sponsor ID</th>
                                            <th>Sponsor Name</th> -->
                                            <th>Registration Date</th>
                                            <th>Activation Date</th>

                                        </tr>
                                        </thead>


                                        <tbody>
                                         <?php
                      $i=1;
                      $total_bv1=0;
                      $total_rp1=0;
                      $total_bv_right=0;
                      $total_bv_left=0;




$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' $query123"));

 $leftamt=$querys1['totalleftamount'];

if ($leftamt>0) {
   $leftamt=$leftamt;
 //  $leftamtpp=$leftamt*100;
}else{
   $leftamt=0; 
  // $leftamtpp=0;
}

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' $query123"));

 $rightamt=$querys12['totalrightamount'];

if ($rightamt>0) {

   $rightamt=$rightamt;

 //  $rightamtpp=$rightamt*100;

}else{

   $rightamt=0; 

 //   $rightamtpp=0;

}

$datap1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_bv_history where income_id='$userid' and pair='1300' $query1234"));
            $datap2=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_bv_history where income_id='$userid' and pair='2650'  $query1234")); 
            $datap3=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_bv_history where income_id='$userid' and pair='4450' $query1234 ")); 

$totalleft=0;
$totalright=0;
                       // echo "select * from level_income_binary where income_id='$userid' $query123 order by level ASC"; die;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='$userid' order by level ASC");
                      while($data1=mysqli_fetch_array($data))
                      {
                          
                     ?>

                     <?php
                       // echo "select * from user_registration where user_id='".$data1['down_id']."' $query123"; die;
                        
            $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['down_id']."'  $query1234"));

            if($data11['user_id']!=''){

                        $selfrepurchase12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalbv from amount_detail where user_id='".$data1['down_id']."' and buy_type='Repurchase'"));

                        $selfrepbv12=$selfrepurchase12['totalbv'];
                        
                        if ($selfrepbv12>0) {
                        
                           $selfrepbv12=$selfrepbv12;
                        
                        }else{
                        
                           $selfrepbv12=0; 
                        
                        }
                        
              if($selfrepbv!='' || $selfrepbv!='0'){      
                  
                  
                if($data1['leg']=='left'){
                    $selfrepurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalbv from amount_detail where user_id='".$data1['down_id']."' and buy_type='Repurchase'"));

                        $selfrepbv=$selfrepurchase['totalbv'];
                        
                        if ($selfrepbv>0) {
                        
                           $selfrepbv=$selfrepbv;
                        
                        }else{
                        
                           $selfrepbv=0; 
                        
                        }
                    
                    $totalleft=$totalleft+$selfrepbv;   
                }  
                
                 if($data1['leg']=='right'){
                    $selfrepurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalbv from amount_detail where user_id='".$data1['down_id']."' and buy_type='Repurchase'"));

                        $selfrepbv=$selfrepurchase['totalbv'];
                        
                        if ($selfrepbv>0) {
                        
                           $selfrepbv=$selfrepbv;
                        
                        }else{
                        
                           $selfrepbv=0; 
                        
                        }
                    
                    $totalright=$totalright+$selfrepbv;   
                }  
                
            ?>


                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['down_id'];?></td>
                        

                        <td><?php echo $data11['username'];?></td>
                       
                        <td><?php echo $data11['first_name'].' '.$data11['last_name'];?></td>

                         <!-- <td>-->
                            <?php
                           // $total_self_purchase=$data11['self_purchase']+$total_self_purchase;
            $data_plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$data11['user_plan']."'")); 
           // echo $data_plan['amount'];
            ?>
                      <!--</td> -->


                    
                         <td><?php echo $data1['leg'];?></td>
                         
                          <td><?php echo $selfrepbv12;?></td>
                       

                        <td><?php echo $data11['registration_date'];?></td>
                         <td><?php echo $data11['activation_date'];?></td>
                      </tr>

                      <?php $i++;}  } }?>
                                        </tbody>
                                    </table>
<!-- Total PV =<?php //echo $total_self_purchase; ?>  -->
                                     <b>Total Repurchase BV =<?php echo $totalleft+$totalright; ?> :</b>  (Total Repurchase BV Left =<?php echo $totalleft; ?>) + (Total Repurchase BV Right =<?php echo $totalright; ?>)<br> 

                                    <!--<b>Total Package1 =<?php echo $datap1; ?>->Points per pack-(0.5)</b><br>-->
                                    <!-- <b>Total Package2 =<?php echo $datap2; ?>->Points per pack-(1)</b><br>-->
                                    <!-- <b>Total Package3 =<?php echo $datap3; ?>->Points per pack-(2)</b><br>-->
                                    <!-- <b>Total Points =<?php $tot=($datap1*0.5+$datap2*1+$datap3*2); echo $tot; ?></b><br>-->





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