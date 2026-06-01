<?php include("includes/header.php");

if(isset($_REQUEST['Search']))
{
  $level=$_REQUEST['level'];

  if($level!='')
{
  $query2.="and level='$level' and pay_status='Unpaid'";   
}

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
<h5 style="color:green;text-align: center;"><?php echo @$_GET['msg'];?></h5>
                       <div class="row">

            <div class="col-md-12">
<br>
              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">View Ticket Response</h4>
                </header>
                <div class="panel-body table-responsive">

                  <table class="table datatable">
                    <thead>
                      <tr>
                        <th>S.No</th>
                        <th>Name</th>
                        <th>Ticket No.</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <!-- <th>Query</th> -->
                        <th>Last Response Date</th>
                        <th>Response</th>
                        <th colspan="2"><center>Reply/Close</center></th>
                       
                      </tr>
                    </thead>
                    <tbody>
                     
                     <?php

                      $i=1; $userid = $f['user_id'];
                      $data=mysqli_query($GLOBALS['___mysqli_ston'],  "select * from tickets where user_id='$userid' AND status='0' group by ticket_no ORDER BY t_date ASC");
                      while($data1=mysqli_fetch_array($data))
                      {
                        $str=mysqli_query($GLOBALS['___mysqli_ston'],  "select * from user_registration where user_id='".$data1['user_id']."'");
                        $xy=mysqli_fetch_array($str);
                        $name=$xy['first_name']." ".$xy['last_name'];

                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $name; ?></td>
                        <td><?php echo $data1['ticket_no'];?></td>
                        
                        <td><?php echo $data1['subject'];?></td>
                        <td><?php echo $data1['tasktype'];?></td>
                         <td><?php echo $data1['t_date'];?></td>
                          <td align="center" class="ptext"><?php if($data1['status']==0){ echo "Pending";} else { echo "Responded";}?></td>
                       <!-- <td><?php echo $data1['description'];?></td> -->
                        <td><?php echo $data1['c_t_date']; ?></td> 
<div id="myModal<?=$data1['ticket_no']?>" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Admin Response</h4>
      </div>
      <div class="modal-body">
      <!--  <p>Some text in the modal.</p>-->
       
        <?php
        // $check="select * from tickets where (user_id='".$_SESSION['userpanel_user_id']."' and reciver_id='123456') and ticket_no='".$data1['ticket_no']."' order by priority ASC";
        // echo $check;die;
$select=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where (user_id='".$f['user_id']."' and reciver_id='123456') and ticket_no='".$data1['ticket_no']."'order by priority ASC");
$num=mysqli_num_rows($select);
if($num>0)
{
?>
<ul class="chat" id="hids">
<?php
while($row=mysqli_fetch_array($select))
{
if ($row['description']!="") { ?>
<li><b>USER MESSAGE :-</b><p> <?=$row['description']?><br><?php echo !empty($row['image'])?'<a href="images/'.$row['image'].'" target="_blank"><img style="width:100px;" src="images/'.$row['image'].'"></a>':''?><p></li><br>
<?php 
}
if ($row['response']!="") { ?>
  
<li><b>ADMIN MESSAGE :-</b> <?=$row['response']?></li><br>

<?php } 
}
?>
</ul>
<?php
}

     ?>
  
     
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>

  </div>
</div>
  
  
                        <td align="center" class="ptext"><button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal<?=$data1['ticket_no']?>">View Response</button></td>
<?php

if($data1['status']==0)
{
$select2=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where (user_id='".$_SESSION['userpanel_user_id']."' and reciver_id='123456') and ticket_no='".$data1['ticket_no']."'order by priority ASC");
$numero=mysqli_num_rows($select2);
// echo $numero;die;
if($numero>0)
     {

     ?>

<td>
  <a class="btn btn-success" href="tick-support-messages.php?id=<?=$data1['ticket_no']?>">Reply Again</a>

</td>
<td><a class="btn btn-danger" href="close-open-ticket.php?id=<?=$data1['ticket_no']?>" title="close"  onclick="return confirm('Are you sure you want to close ticket?');">Close</a></td>
<?php
}
else
{
?>
<td>Wait For Admin Response</td>
<td><a class="btn btn-danger" href="close-open-ticket.php?id=<?=$data1['ticket_no']?>" title="close"  onclick="return confirm('Are you sure you want to close ticket?');">Close</a></td>
<?
}

}
else
{
    
    ?>
    <td>Ticket Closed</td>
    <?

}
?>
                      </tr>


                      <?php $i++;} ?>
                     
                    </tbody>
                  </table>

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


    </body>
</html>