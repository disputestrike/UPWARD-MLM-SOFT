<?php include("includes/header.php");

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

                       <div class="row">
<h3 style="color:green;text-align: center;"><?php echo @$_GET['msg'];?></h3>
            <div class="col-md-12">
<br>
              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Raise Ticket</h4>
                </header>
                <div class="panel-body">

 <?php

         $id_no=$_GET['id'];
        if (isset($_POST['chat'])) {
           
           $subject= $_POST['subject'];
           $tasktype= $_POST['tasktype'];
           $user_id= $f['user_id'];
           $username= $f['username'];
           $create_date=date('Y-m-d h:i:s');
           $message=mysqli_real_escape_string($GLOBALS['___mysqli_ston'], $_POST['msg_data']);

           if (preg_match('/(\w)\1{10,}/', $message)) {
   $msg="Repeated characters Occured More than 10 times";
        header("location:tick-support.php?id=$id_no&&msg=$msg");die;
}

               $query="INSERT INTO tickets(user_id,user_name,subject,tasktype,description,t_date,ticket_no) VALUES('$user_id','$username','$subject','$tasktype','$message','$create_date',$id_no)";
               $res=mysqli_query($GLOBALS['___mysqli_ston'], $query) or die("Error"); 
      
      
        $msg="Ticket Updated Successfully !";
        header("location:view_raise_ticket_report.php?msg=$msg");

        }
           $q1=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM tickets WHERE ticket_no='".$id_no."' ORDER BY priority DESC LIMIT 1");
           $tickdata=mysqli_fetch_assoc($q1);
           // echo $tickdata;
 ?>
    <form  method="post" class="form_container left_label">
      <?php 





//echo "select * from tickets where ticket_no='$id'";

$data=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='$id_no'"));?>
<div class="form-group">
                                  
                                 <div class="form_grid_12">
                                   <label class="field_title">Ticket Number&nbsp;:&nbsp;<?php echo $id_no; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                   <label class="field_title">User Name&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;<?php echo $data['user_name']; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                   <label class="field_title">User ID&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;<?php echo $data['user_id']; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                   <label class="field_title">Category Type&nbsp;&nbsp;:&nbsp;<?php echo $data['tasktype']; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                   <label class="field_title">Subject&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;<?php echo $data['subject']; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                   <label class="field_title">Posted Date&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<?php echo $data['t_date']; ?></label>
                                 </div><br>
                                 <div class="form_grid_12">
                                    <label class="field_title">Messages</label>
                                         <?php
                                         // $chek="select * from tickets where (reciver_id='".$_SESSION['user_id']."' and user_id='".$data['user_id']."') and ticket_no='".$data['ticket_no']."' order by priority ASC";
                                         // echo $chek;die;
$select=mysqli_query($GLOBALS['___mysqli_ston'],"select * from tickets where (user_id='".$f['user_id']."' and reciver_id='123456') and ticket_no='".$data['ticket_no']."'order by priority ASC");
$num=mysqli_num_rows($select);
if($num>0)
{
?>
<ul class="chat" id="hids">
<?php
while($row=mysqli_fetch_array($select))
{
if ($row['description']!="") { ?>
<li><b>USER MESSAGE :-</b> <?=$row['description']?><br><?php echo !empty($row['image'])?'<a href="images/'.$row['image'].'" target="_blank"><img style="width:100px;" src="images/'.$row['image'].'"></a>':''?></li><br>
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
                                <div class="form_grid_12">
                                    <label class="field_title">Reply </label>
                                    <div class="form_input">
                                        <input type="hidden" name="subject" value="<?= $tickdata['subject']?>">
                                        <input type="hidden" name="tasktype" value="<?= $tickdata['tasktype']?>">
                                        <textarea name="msg_data" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" cols="50" rows="5" tabindex="5" ></textarea>
                                    </div>
                                </div>
                                <div class="form_grid_12">
                                    <div class="form_input">
                                        <input type="submit" name="chat" class="btn btn-primary" value="Submit">
                                        <!--<a href="support.php"><button type="button" class="btn btn-primary">Back</button></a>-->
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


    </body>
</html>