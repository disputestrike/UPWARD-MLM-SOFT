<?php include("includes/header.php");

if($_POST['submits'])
{

//$page_flag=0;

$frm=date('Y-m-d',strtotime($_REQUEST['from']));

$til=date('Y-m-d',strtotime($_REQUEST['to']));

if($frm!='' && $til!='')
{
    $query1234="and l_date>='$frm' and l_date<='$til' ";  
    $query12345="and date>='$frm' and date<='$til' ";  
    //$frm=date('d-m-Y',strtotime($row_config['registration_date']));
  //$query123="and activation_date>='$frm' and activation_date<='$til' ";  
//$query123="where Date(registration_date)>='$frm' and DATE(registration_date)<='$til' ";  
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
                            <div class="col-sm-6">
<form method="POST">
<input name="from" value="<?= $frm; ?>"  placeholder="Enter Start Date" id="bdate"  type="date">&nbsp;&nbsp;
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
                                    <h4 class="m-t-0"><b>Binary Level Information</b></h4>
                                    <p class="text-muted font-14 m-b-30"> </p>
                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>User Id</th>
                                             <th>Username</th>
                                            <th>Full Name</th>
                                         
                                            <th>User Type</th>
                                             <th>Package</th>
                                            
                                            <!--  <th>PV</th>
                                            <th>Level</th> -->
                                            <th>Level</th>
                                            <th>Position</th>
                                            
                                           <!--  <th>Total Team SV/RSV</th>-->
                                            
                                              <!--  <th>Total Personal SRP/RSRP </th>-->
                                           <th>Sponsor ID</th>
                                            <th>Sponsor Name</th>
                                            
                                             <th>Upline ID</th>
                                            <th>Upline Name</th>
                                            
                                             <th>Self PV</th>
                                            
                                            
                                             <th>Rank(%)</th>
                                            
                                            <th>Registration Date</th>
                                            <th>Activation Date</th>

                                        </tr>
                                        </thead>


                                        <tbody>
                                         <?php
                                         
      $new_matching   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and description!='Carry Forward BV' and position='left' $query12345"));
                  $new_matching_left  = $new_matching['totalleftamount'];
                  
                  if($new_matching_left>0){
                      $new_matching_left=$new_matching_left;
                  }else{
                      $new_matching_left=0;
                  }
                
                  $new_matching1   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and description!='Carry Forward BV' and position='right' $query12345"));
                  $new_matching_right   = $new_matching1['totalrightamount'];
                  
                  if($new_matching_right>0){
                      $new_matching_right=$new_matching_right;
                  }else{
                      $new_matching_right=0;
                  }  
                       
                                         
                      $i=1;
                     
$grand_sv=0;
$grand_rsv=0;
                       // echo "select * from level_income_binary where income_id='$userid' $query123 order by level ASC"; die;
                     //  echo "select * from level_income_binary where income_id='$userid' $query1234 order by level ASC";
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='$userid' $query1234 order by level ASC");
                     while($data1=mysqli_fetch_array($data))
                      {
                          
                       
                        
                       /* $total_bv=$leftamt+$rightamt;
                        
                        
                        $querys1_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='".$data1['down_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

                        $leftamt_rank_rsv=$querys1_rank_rsv['totalleftamount'];
                        
                        if ($leftamt_rank_rsv>0) {
                        
                           $leftamt_rsv=$leftamt_rank_rsv;
                        
                        }else{
                        
                           $leftamt_rsv=0; 
                        
                        }
                        
                        $querys12_rank_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='".$data1['down_id']."' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
                        
                        $rightamt_rank_rsv=$querys12_rank_rsv['totalrightamount'];
                        
                        if ($rightamt_rank_rsv>0) {
                        
                           $rightamt_rsv=$rightamt_rank_rsv;
                        
                        }else{
                        
                           $rightamt_rsv=0; 
                        
                        }
                        
                        $total_rsv=$leftamt_rsv+$rightamt_rsv;
                          
                              */
                          
                          
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['down_id'];?></td>
                         

                        <?php
                       // echo "select * from user_registration where user_id='".$data1['down_id']."' $query123"; die;
                        
                        $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['down_id']."'"));?>

                        <td><?php echo $data11['username'];?></td>
                       
                        <td><?php echo $data11['first_name'].' '.$data11['last_name'];?></td>

    
                                                 <td> <?php 
                  
                                                echo $data11['user_rank_name'];?> 

                       </td>
                       
                        <td>
                        <?php 
                    $direct=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where  user_id='".$data11['user_id']."'")); 
                      $plan=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where  id='".$direct['user_plan']."'"));  
                      if($plan['name']!=''){ echo  $plan['name'].' ['.CURRENCY.$plan['amount'].']' ; }else { echo "N/A"; }
                       ?>
                      </td>
                       
                          <td>level-<?php echo $data1['level'];?></td> 
                        <td>   <?php if($data1['leg']=='left'){ echo "Left";}else{ echo "Right"; } ?></td>
                        
                        
                          <?php $data112=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data11['ref_id']."'"));?>
                         <td><?php echo $data112['user_id'];?></td>
                       
                        <td><?php echo $data112['username'];?></td>
                        
                         <?php $data1123=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data11['nom_id']."'"));?>
                         <td><?php echo $data1123['user_id'];?></td>
                       
                        <td><?php echo $data1123['username'];?></td>
                            
                            <td>                       
<?php
 if($data11['self_repurchase_bv']>0){$self_rsv=$data11['self_repurchase_bv']; }else{$self_rsv=0;}
                             
                             if($data11['self_repurchase']>0){$self_svss=$data11['self_repurchase']; }else{$self_svss=0;}
                            echo $self_svss;
                            
                            
                            $grand_sv=$grand_sv+$self_svss;
                            
                            $grand_rsv=$grand_rsv+$self_rsv;
                            
?>
    </td>
                            
                            
                          <td><?php if($data11['user_plan']>=1){ echo $data11['rank_name'];}else{ echo "Fresher";}?></td>

                         <td><?= globaldate($data11['registration_date']) ?></td>
                         <td><?= globaldate($data11['activation_date']) ?></td>
                      </tr>

                      <?php $i++;} ?>
                                        </tbody>
                                    </table>
                               
                    <!--  <b>Total PV=<?php echo $grand_sv; ?> </b> <br>-->
                                  
                                 
                                  
                                  <b>Total PV=<?php echo $new_matching_left+$new_matching_right; ?> :</b>  (Total PV Group A =<?php echo $new_matching_left; ?>) + (Total PV Group B =<?php echo $new_matching_right; ?>)<br>                                 <!--Total RP =<?php echo $total_rp1; ?>-->
                                    <br>
                                    <!-- Total Left PV =<?php echo $total_left_pv; ?> :  Total Right PV =<?php echo $total_right_pv; ?> -->

                                     <!--<b>Total Package1 =<?php echo $datap1; ?>->Points per pack-(0.5)</b><br>-->
                                     <!--<b>Total Package2 =<?php echo $datap2; ?>->Points per pack-(1)</b><br>-->
                                     <!--<b>Total Package3 =<?php echo $datap3; ?>->Points per pack-(2)</b><br>-->
                                     <!--<b>Total Points =<?php $tot=($datap1*0.5+$datap2*1+$datap3*2); echo $tot; ?></b><br>-->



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