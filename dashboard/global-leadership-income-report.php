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
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

<!--                                    <h4 class="m-t-0 header-title"><b>Super Champion Bonus-->
<!--</b></h4>-->
                                   <h4 class="m-t-0 header-title"><b>Global Leadership Bonus
</b></h4>  
                                   
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                        <th>Sr. No</th>
                                        <th>Date</th>
                                        <th>Rank</th>
                                        <th>Total Business (PV)</th>
                                        
                                        <th>Shared Busniess (2%)</th>
                                          <th>No Of Share</th>
                                        <th>Per Share Price</th>
                                       <th>My Share</th>
                                        <th>  Commission  (<?=CURRENCY?>)</th>
                                            <!--<th>Transaction No</th>-->
                                         <!--   <th>Sender Id</th>
                                            <th>Sender Full Name</th>-->
                                              
                           
                        <!--        <th>  Total Downline Commission  </th>-->
                              
                                <!--   <th>  Level  </th>-->
                              <!--   <th>  Remark</th>
                                            <th>Date</th>-->
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                      $i=1;$gtotal=0;
                     // echo "select * from credit_debit where user_id='$userid' and ttype='Level Income' order by id desc";die;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where user_id='$userid' and ttype='Global Leadership Bonus' order by id desc");
                      while($data1=mysqli_fetch_array($data))
                      {
                          $gtotal=$gtotal+($data1['credit_amt']+$data1['admin_charge']+$data1['tds']);   
                          	$user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['sender_id']."'"));
                                $user1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['current_url']."'"));
                           
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                           <td><?= globaldate($data1['receive_date']) ?></td>
                           
                         <td><?php
$reward_id=$data1['product_name'];
if($reward_id==1){   
$rank_name='Star';
}else if($reward_id==2){ 
$rank_name='Star Maker '; 
}else if($reward_id==3){ 
$rank3='Gold';
}else if($reward_id==4){ 
$rank_name='Platinum';
}else if($reward_id==5){ 
$rank_name='Elite';
}else if($reward_id==6){ 
$rank_name='Sapphire';
}else if($reward_id==7){ 
$rank_name='Ruby';
}else if($reward_id==8){ 
$rank_name='Emerald';
}else if($reward_id==9){ 
$rank_name='Diamond';
}else if($reward_id==10){ 
$rank_name='Blue Diamond';
}else if($reward_id==11){ 
$rank_name='Black Diamond';
}else if($reward_id==12){ 
$rank_name='Crown Diamond';
}else{ 
$rank_name='Upward Crown Ambassador';
}
                         
                         
                         echo $rank_name;?></td>
                       <td><?php echo $data1['TranDescription'];?></td>
                      
                     
                       <td><?php echo $data1['Cause'];?></td>
                        <td><?php echo $data1['current_url'];?></td>
                        <td><?php echo $data1['Remark'];?></td>
                        <td><?php 
$rankid=$data1['product_name'];                        
if($rankid=='9')
{
  $rwallet_rank=1;  
}else if($rankid=='10'){
     $rwallet_rank=2; 
}else if($rankid=='11'){
  $rwallet_rank=4;
}else if($rankid=='12'){
      $rwallet_rank=6;
}else if($rankid=='13'){    
  $rwallet_rank=10;
}else{
     $rwallet_rank=0;
}

echo $rwallet_rank;?></td>
                             <td>
                                     <?php echo number_format($data1['credit_amt'],2);?> <!--( <?php echo $data1['Remark'];?> %)-->
                                </td>
                
                          
                      </tr>

                      <?php $i++;} ?>
                                        </tbody>
                                    </table>
                                    <b>Total Commission = <?php echo CURRENCY.' '.$gtotal; ?> </b> <br>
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