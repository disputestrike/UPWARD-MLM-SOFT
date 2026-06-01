<?php include("includes/header.php");?>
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
        <style>
            .orange-brd{
                border:1px solid #f9a001 !important;
                background:#f9a001;
            }
            .blue-brd{
                border:1px solid #26c9ff !important;
                background:#26c9ff;
            }
           .tree{
          padding-left: 60px;
          width: 1000px;
          overflow-x:scroll;
          height: 700px;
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

                        <br/>
                        <!-- end row -->
<?php $id=$_GET['id'];
if($id!='')
{
  $ids=$id;
}
else
{
  $ids=$f['user_id'];
}
  $x=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM user_registration WHERE user_id='".$ids."'"));
  ?>
                            <div class="col-sm-12">
                                
                                <div class="card-box" style="overflow-x: scroll">

                                    <h4 class="m-t-0"><b>Direct Member Tree</b></h4>
                                    
                                     <div class="col-sm-12 text-right ">
                                                            <div class="names">
                                                                <!--<ul>-->
                                                                  <!--<li><img src="images/member.png" width="50" alt=""> <b>Empty</b></li>-->
                                                                  <img src="images/green.png" width="50" alt=""> <b>Brand Partner</b>
                                                                 <img src="images/red.png" width="50" alt=""> <b>Free User</b>
                                                                  
                                                                <!--</ul>-->
                                                            </div>
                                                          </div>

                                    <div class="tree" style="min-height: 400px;width: 15000px !important;" >
                                        
                                        <ul>
                                            <li>
                                                <a href="#"  class="tooltip1 orange-brd">
                                           <?php
$data111=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$x['user_plan']."'"));
/*if($x['sex']=='Male'){?>
<img src="images/male-av.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php 
}
elseif ($x['sex']=='Female')
{
?>
<img src="images/meb-3.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}
else
{?>
<img src="images/male-av.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}*/
if($x['user_rank_name']!='Free User'){
    ?>
<img src="images/green.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}
else
{?>
<img src="images/red.png" alt="" style="width: 50px;height: 50px;"/><br /> 
<?php }
?>
Name : <?php echo $x['first_name'].' '.$x['last_name'];?><br/>
Username : <?php echo $x['username'];?><br/>
D.O.J : <?= globaldate($x['registration_date']) ?><br/>


                                                <span>
                                <!--<img class="callout" src="images/member.png">-->
                                    <div class="flyout">
                                        <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                            <tbody>
                                                <tr>
                                                    <td align="left">User ID</td>
                                                    <td align="left"><?= $x['user_id']?></td>
                                                </tr>
                                                <tr>
                                                    <td align="left">User Name</td>
                                                    <td align="left"><?= $x['username']?></td>
                                                </tr>
                                                <tr>
                                                    <td align="left">Full Name</td>
                                                    <td align="left"><?= $x['first_name'].' '.$x['last_name']?></td>
                                                </tr>
                                                
                                                 <tr>
                                                    <td align="left">Rank</td>
                                                    <td align="left"><?php if($x['rank']>=1){ echo $x['rank_name'].' ['.$x['rank_slab'].'%]';}else{ echo "Free User[0%]";}?></td>
                                                </tr>

                                                <tr>
                                                    <td align="left">Sponsor  ID</td>
                                                    <td align="left"><?= $x['ref_id']?></td>
                                                </tr>

                                                        <tr>
                                                      <td align="left">User Status:</td>
                                                     <td align="left"><?php 
                                                if ($x['user_rank_name']=='Paid Member') {
                                                 echo "Active User";
                                                }else{
                                                  echo $x['user_rank_name'];
                                                }
                                                      ?></td>
                                                    </tr>
                                                
                                                  <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">Group A: <?php $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$x['user_id']."' and leg='left'")); echo $regf; ?> | Group B: <?php $regf1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$x['user_id']."' and leg='right'")); echo $regf1; ?></td>
                                    </tr>
                                    
                                     <tr>
                                      <td align="left">Total Active Users:</td>
                                      <td align="left">Group A: <?php $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$x['user_id']."' AND leg = 'left') and user_rank_name!='Free User'")); echo $regf; ?> | Group B: <?php $regf1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$x['user_id']."' AND leg = 'right') and user_rank_name!='Free User'")); echo $regf1; ?></td>
                                    </tr> 
                                      <tr>
                                      <td align="left">Total SV:</td>
                                      <td align="left">Group A: <?php
  $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='".$x['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV'"));
     $leftamt1=$querys1['totalleftamount'];
                            if($leftamt1!=''){
                              $leftamt1=$leftamt1;
                            }else{
                              $leftamt1=0;
                            }

echo $leftamt1; ?> | Group B: <?php  $querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='".$x['user_id']."' and position='right'  and description!='Next Pair Forwarded' and description!='Carry Forward BV' "));
                            $rightamt1=$querys12['totalrightamount'];
                            if($rightamt1!=''){
                              $rightamt1=$rightamt1;
                            } else{
                              $rightamt1=0;
                            } echo $rightamt1; ?></td>
                                    </tr>
    
                            <tr>
                                <td align="left">Total RSV:</td>
                                <td align="left">Group A: <?php
  $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='".$x['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV'"));
     $leftamt1=$querys1['totalleftamount'];
                            if($leftamt1!=''){
                              $leftamt1=$leftamt1;
                            }else{
                              $leftamt1=0;
                            }

echo $leftamt1; ?> | Group B: <?php  $querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='".$x['user_id']."' and position='right'  and description!='Next Pair Forwarded' and description!='Carry Forward BV' "));
                            $rightamt1=$querys12['totalrightamount'];
                            if($rightamt1!=''){
                              $rightamt1=$rightamt1;
                            } else{
                              $rightamt1=0;
                            } echo $rightamt1; ?>
                               </td>
                          </tr>
                                               


                                               
                                            </tbody>
                                        </table>
                                        </div>
                                    </span>


                                    </a>
                                                <ul>
                                                <?php
                                                $der=mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where ref_id='$ids'"); 
                                                $i=1;
                                                while($der1=mysqli_fetch_array($der)) { ?>
                                                    <li>
                                                   <?php   if ($der1['group_type']==1) {?>  
                                                        <a href="direct-member-tree.php?id=<?php echo $der1['user_id'];?>" class="tooltip1" style="border: 1px solid #898072 !important;background: #f6c668;">
                                                            <?php }else{ ?>
                                                           <a href="direct-member-tree.php?id=<?php echo $der1['user_id'];?>" class="tooltip1" style="border: 1px solid #898072 !important;background: #e5ff93;">  
                                                            <?php } ?>
                                                       <?php   
$data1111=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from status_maintenance where id='".$der1['user_plan']."'"));
                                                       /* if($der1['sex']=='Male'){?>
<img src="images/meb-3.png" alt="" style="width: 50px;height: 50px;" /><br />  
<?php 
}
elseif ($der1['sex']=='Female')
{
?>
<img src="images/meb-3.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}
else
{?>
<img src="images/meb-3.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}*/



// this code is affiliate user and free user show images 
if($der1['user_rank_name']!='Free User'){
    ?>
<img src="images/green.png" alt="" style="width: 50px;height: 50px;"/><br />  
<?php
}
else
{?>
<img src="images/red.png" alt="" style="width: 50px;height: 50px;"/><br /> 
<?php }?>
 <br/>                                                   
Name : <?php echo $der1['first_name'].' '.$der1['last_name'];?><br/>
Username : <?php echo $der1['username'];?><br/>
D.O.J : <?= globaldate($der1['registration_date']) ?><br/>


<span>
                                <img class="callout" src="images/member.png">
                                    <div class="flyout">
                                        <table width="100%" border="0" cellspacing="1" cellpadding="1">
                                            <tbody>
                                                <tr>
                                                    <td align="left">User ID</td>
                                                    <td align="left">
                                                        <a href="javascript:void(0)" style="border:none;" id="myInput<?= $i?>"><?= $der1['user_id']?></a>
                                                        <a href="javascript:void(0)" style="float: right;background-color: #99a8bb;"  onclick="myFunction(<?= $i;?>)" class="btn btn-info">Copy ID</a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td align="left">User Name</td>
                                                    <td align="left"><?= $der1['username']?></td>
                                                </tr>
                                                <tr>
                                                    <td align="left">Full Name</td>
                                                    <td align="left"><?= $der1['first_name'].' '.$der1['last_name']?></td>
                                                </tr>
                                                
                                                 <tr>
                                                    <td align="left">Rank</td>
                                                    <td align="left"><?php if($der1['rank']>=1){ echo $der1['rank_name'].' ['.$der1['rank_slab'].'%]';}else{ echo "Free User[0%]";}?></td>
                                                </tr>

                                                <tr>
                                                    <td align="left">Sponsor  ID</td>
                                                    <td align="left"><?= $der1['ref_id']?></td>
                                                </tr>
                                                
                                                 <tr>
                                                      <td align="left">User Status:</td>
                                                     <td align="left"><?php 
                                                if ($der1['user_rank_name']=='Paid Member') {
                                                 echo "Active User";
                                                }else{
                                                  echo $der1['user_rank_name'];
                                                }
                                                      ?></td>
                                                    </tr>
                                                
                                                  <tr>
                                      <td align="left">Total Users:</td>
                                      <td align="left">Group A: <?php $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$der1['user_id']."' and leg='left'")); echo $regf; ?> | Group B: <?php $regf1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='".$der1['user_id']."' and leg='right'")); echo $regf1; ?></td>
                                    </tr>
                                    
                                     <tr>
                                      <td align="left">Total Active Users:</td>
                                      <td align="left">Group A: <?php $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$der1['user_id']."' AND leg = 'left') and user_rank_name!='Free User'")); echo $regf; ?> | Group B: <?php $regf1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$der1['user_id']."' AND leg = 'right') and user_rank_name!='Free User'")); echo $regf1; ?></td>
                                    </tr> 
                                      <tr>
                                      <td align="left">Total SV:</td>
                                      <td align="left">Group A: <?php
  $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='".$der1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV'"));
     $leftamt1=$querys1['totalleftamount'];
                            if($leftamt1!=''){
                              $leftamt1=$leftamt1;
                            }else{
                              $leftamt1=0;
                            }

echo $leftamt1; ?> | Group B: <?php  $querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='".$der1['user_id']."' and position='right'  and description!='Next Pair Forwarded' and description!='Carry Forward BV' "));
                            $rightamt1=$querys12['totalrightamount'];
                            if($rightamt1!=''){
                              $rightamt1=$rightamt1;
                            } else{
                              $rightamt1=0;
                            } echo $rightamt1; ?></td>
                                    </tr>
    
                            <tr>
                                <td align="left">Total RSV:</td>
                                <td align="left">Group A: <?php
  $querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='".$der1['user_id']."' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV'"));
     $leftamt1=$querys1['totalleftamount'];
                            if($leftamt1!=''){
                              $leftamt1=$leftamt1;
                            }else{
                              $leftamt1=0;
                            }

echo $leftamt1; ?> | Group B: <?php  $querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='".$der1['user_id']."' and position='right'  and description!='Next Pair Forwarded' and description!='Carry Forward BV' "));
                            $rightamt1=$querys12['totalrightamount'];
                            if($rightamt1!=''){
                              $rightamt1=$rightamt1;
                            } else{
                              $rightamt1=0;
                            } echo $rightamt1; ?>
                               </td>
                          </tr>
                                                
                                            </tbody>
                                        </table>
                                        </div>
                                    </span>


</a>
                                                    </li>
                                                    
                                                    <?php 
                                                    $i++;
                                                    } ?>
                                                </ul>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="clearfix"></div>

                                    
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
        
<script>
    function myFunction(jag) {
    var $temp = $("<input>");
    $("body").append($temp);
    $temp.val($('#myInput'+jag).text()).select();
    document.execCommand("copy");
    $temp.remove();
    alert("Copied");
}
</script>


    </body>
</html>