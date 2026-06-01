<?php include("includes/header.php");?>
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
            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
                 <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container"><br/>
                        <!-- end row -->
                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">
                                    <h4 class="m-t-0"><b>Direct Sponsor</b></h4>
                                    <p class="text-muted font-14 m-b-30"></p>
                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                        <th>#</th>
                                            <th>User ID</th>
                                             <th>Username</th>
                                            <th>Full Name</th>
                                            
                                             <th> Total Personal PV</th>
                                             
                                              <th>Total Team Level PV</th>
                                             
                                           
                                            <th>Package</th>
                                            <th>Position </th>
                                         <!--   <th>Total Personal SRP/RSRP </th>-->
                                           <!--<th>Total Personal BV </th>-->
                                            <!-- <th>Sponsor ID</th>
                                            <th>Sponsor Name</th> -->
                                            
                                          <!--  <th>Total Team SV/RSV</th>-->
                                            
                                            <th>Rank(%)</th>
                                            <th>User Type</th>
                                            <th>Registration Date</th>
                                             <th>Activation Date</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                         <?php
                                         
                      $i=1;
                      $grand_sv=0;
                      $grand_rsv=0;
                      
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid'");
                      while($data1=mysqli_fetch_array($data))
                      {
                          
                        /*$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='".$data1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

                        $leftamt_rank=$querys1_rank['totalleftamount'];
                        
                        if ($leftamt_rank>0) {
                        
                           $leftamt=$leftamt_rank;
                        
                        }else{
                        
                           $leftamt=0; 
                        
                        }
                        
                        $querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='".$data1['user_id']."' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
                        
                        $rightamt_rank=$querys12_rank['totalrightamount'];
                        
                        if ($rightamt_rank>0) {
                        
                           $rightamt=$rightamt_rank;
                        
                        }else{
                        
                           $rightamt=0; 
                        
                        }
                        
                        $total_bv=$leftamt+$rightamt;
                        
                        $grand_bv=$grand_bv+$total_bv;
                        
                        
                        $querys1_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='".$data1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

                        $leftamt_rank_rsv=$querys1_rank_rsv['totalleftamount'];
                        
                        if ($leftamt_rank_rsv>0) {
                        
                           $leftamt_rsv=$leftamt_rank_rsv;
                        
                        }else{
                        
                           $leftamt_rsv=0; 
                        
                        }*/
                        
                        /*$querys12_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='".$data1['user_id']."' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
                        
                        $rightamt_rank_rsv=$querys12_rank_rsv['totalrightamount'];
                        
                        if ($rightamt_rank_rsv>0) {
                        
                           $rightamt_rsv=$rightamt_rank_rsv;
                        
                        }else{
                        
                           $rightamt_rsv=0; 
                        
                        }
                        
                        $total_rsv=$leftamt_rsv+$rightamt_rsv;
                          
                        $grand_rbv=$grand_rbv+$total_rsv;  */
                          
                     ?>
                        
                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['user_id'];?></td>
                        <td><?php echo $data1['username'];?></td>
                        <td><?php echo $data1['first_name']." ".$data1['last_name'];?></td>
                        
                        <td>                       
<?php
 if($data1['self_repurchase_bv']>0){$self_rsv=$data1['self_repurchase_bv']; }else{$self_rsv=0;}
                             
                             if($data1['self_repurchase']>0){$self_svss=$data1['self_repurchase']; }else{$self_svss=0;}
                            
                            echo ($self_svss);
                            
                            $grand_sv=$grand_sv+$self_svss;
                            
                            $grand_rsv=$grand_rsv+$self_rsv;
                            
?>
    </td>
    
    <td>
        <?php
        $downdowninvest_sv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select sum(pb) as downbv from lifejacket_subscription where user_id IN (Select down_id from matrix_downline where income_id='".$data1['user_id']."' order by id asc)"));
        $downdowninv_sv = $downdowninvest_sv['downbv'];
        
        $downdowninvest_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select sum(pp) as downbv from amount_detail where user_id IN (Select down_id from matrix_downline where income_id='".$data1['user_id']."' order by id asc)"));
        $downdowninv_rsv = $downdowninvest_rsv['downbv'];
        
       // $totdownbusiness = $downdowninv_sv+$downdowninv_rsv;
        if($downdowninv_sv>0){ echo $downdowninv_sv;}else{ echo "0";}
       
        
        $grand_businss_sv+=$downdowninv_sv;
        
        $grand_businss_rsv+=$downdowninv_rsv;
        
        ?>
    </td>
    
    
                        
                          <!--  <td><?php

                        $tot_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='".$data1['user_id']."'"));
                     
                        $tot_rpv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history_repurchase where income_id='".$data1['user_id']."'"));
                        
                         echo $data1['user_rank_name'];?> [<?php echo $tot_bv['lcf']; ?> PV : <?php echo $tot_rpv['lcf']; ?> RP]</td>

                        <?php $fdgs=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$f['user_id']."' and down_id='".$data1['user_id']."'")); ?> -->
                          
                     <td>
                        <?php 
                    $direct=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where  user_id='".$data1['user_id']."'")); 
                      $plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where  id='".$direct['user_plan']."'"));  
                      if($plan['name']!=''){ echo  $plan['name'].' ['.CURRENCY.$plan['amount'].']' ; }else { echo "N/A"; }
                       ?>
                      </td>
                        <td>   <?php if($fdgs['leg']=='left'){ echo "Left";}else{ echo "Right"; } ?></td>
                         
                         <!--<td><?php 
                         
                             if($data1['self_repurchase_bv']>0){$self_rsv=$data1['self_repurchase_bv']; }else{$self_rsv=0;}
                             
                             if($data1['self_repurchase']>0){$self_svss=$data1['self_repurchase']; }else{$self_svss=0;}
                            
                            echo ($total_bv);?></td>-->
                            
                      <td><?php if($data1['user_plan']>=1){ echo $data1['rank_name'];}else{ echo "Fresher";}?></td>
                      <td> <?php if($data1['user_plan']>0){ echo 'Paid'; }else{ echo "Free"; } ?></td>  
                         <td><?= globaldate($data1['registration_date']) ?></td>
                         <td><?= globaldate($data1['activation_date']) ?></td>
                       
                      </tr>

                      <?php $i++;} ?>
                                        </tbody>
                                    </table>
                                    
                                   <b>Total Personal PV=<?php echo $grand_sv; ?> </b> <br>
                                  
                                 
                                    <b>Total Team Level PV=<?php echo $grand_businss_sv; ?> </b> <br>
                                  
                                    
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