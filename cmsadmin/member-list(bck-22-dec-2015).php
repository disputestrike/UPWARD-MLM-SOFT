<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999);

if($_POST[submits])
{

//$page_flag=0;

$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];

$dfrom=explode("/",$frm);

$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];



$username=$_REQUEST['id'];  



  if($username!='')
  {
    
  $query123=" where user_id='$username'";  
    
  }
  
if($frm!='' && $til!='')
{
$query123="where  registration_date>='$fdate' and   registration_date<='$edate' ";  
  
  
}
  //$query123=" and p_date>='$date1' and   p_date<='$date2' ";  


}   

?><!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
    <script>
    function mtcn(admin_remark1,userId,Id)
    {

        if(admin_remark1!='' && admin_remark1!=false)
        {
            $.ajax({
                url:'../ajax/ajax_awb.php',
                type:'post',
                data:{admin_remark1:admin_remark1,userId:userId,id:Id,funtion:'mtcn'},
                success:function(data)
                {
                    
                    if(data==2)
                    {
                            alert("Successfully Updated Remark");
                            location.reload();
                    }
                    else if(data==3)
                    {
                        alert("Due to some Error Occur");
                    }
                }
                
                
                
            });
        }
        
    }
    
    </script>

     <script>
function coderHakan()
{
var sayfa = window.open('','','width=500,height=500');
sayfa.document.open("text/html");
sayfa.document.write(document.getElementById('printArea').innerHTML);
sayfa.document.close();
sayfa.print();
}
</script>
</head>

<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
               <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" >

            <!-- header section start-->
                    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3>
                    Dashboard
                </h3>
                 <?php include("top-menu1.php");?>
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">

                <div class="row">

                    <div class="col-sm-12 text-right">

                        <a href="export_member_list.php" class="btn btn-success">export in excel</a>

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 Registered Member List

                                  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <h5>SEARCHING.....</h5>
        <form name="tree" method="post" action="">
<input name="id" value="" type="text" placeholder="Enter User Id">&nbsp;&nbsp;
<input name="from" value=""  placeholder="Enter Start Date" id="bdate" type="text">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="" id="bdate1" type="text">&nbsp;&nbsp;
<input type="submit" name="submits" value="Submit" class="btn btn-success">           
</form>
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>

                              </br>
     <tr>
    <td width="3%" align="right">&nbsp;</td>
    <td width="94%" align="right"><img src="images/document-print.png" width="32" height="32" onClick="coderHakan()" /></td>
    <td width="3%" align="right">&nbsp;</td>
    </tr>
    <div class="total_invoice"  id="printArea">

                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    User ID
                                </th>
                               
                                <th style="text-align:center;">
                                    Member Name
                                </th>
                                <th style="text-align:center;">
                                    Sponsor ID
                                </th>
                               
                                <th style="text-align:center;">
                                    Registration Date
                                </th>
                                 <th style="text-align:center;">
                                    Issued
                                </th>
                                 <th style="text-align:center;">
                                   Product Type
                                </th>
                                <!-- <th style="text-align:center;">
                                    Status
                                </th> -->
                                 <th style="text-align:center;">
                                    Issued date
                                </th>
                                 <th style="text-align:center;">
                                    Remark
                                </th>
                                <th style="text-align:center;">
                                    Edit
                                </th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration $query123");
                                  while($data1=mysqli_fetch_array($data))
                                    { ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    <?php echo $data1['user_id'];?>
                                </td>
                             
                                <td>
                                    <?php echo $data1['first_name']." ".$data1['last_name'];?>
                                </td>
                                
                                <td>
                                     <?php echo $data1['ref_id'];?>
                                </td>
                               
                                <td>
                                     <?php echo $data1['registration_date'];?>
                                </td>
                                 <td>
                                    
                                     <select onchange="window.location.href = this.value" name="select">
        <option value="update-issued.php?user=<?php echo $data1['user_id'];?>&status=YES"  <?php if($data1['issued']=='YES'){ echo "selected";}?>>YES</option>
         <option value="update-issued.php?user=<?php echo $data1['user_id'];?>&status=NO" <?php if($data1['issued']=='NO'){ echo "selected";}?>>NO</option>
    <option value="update-issued.php?user=<?php echo $data1['user_id'];?>&status=UPG" <?php if($data1['issued']=='UPG'){ echo "selected";}?>>UPG</option>
  </select>
                                </td>
                                 <td>

                                     <select onchange="window.location.href = this.value" name="select">

   <?php $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='".$data1['user_id']."'")); $pack=$user['package'];?>
                <option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=NA"  <?php if($data1['product_type']=='NA'){ echo "selected";}?>>NA</option>
                    
<?php if($pack==1) { ?>

        <option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=B1"  <?php if($data1['product_type']=='B1'){ echo "selected";}?>>B1</option>
         <option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=B2" <?php if($data1['product_type']=='B2'){ echo "selected";}?>>B2</option>
    <option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=B3" <?php if($data1['product_type']=='B3'){ echo "selected";}?>>B3</option>
 <option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=B4" <?php if($data1['product_type']=='B4'){ echo "selected";}?>>B4</option> <?php } ?>
 
 <?php if($pack==2) { ?>

<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G1" <?php if($data1['product_type']=='G1'){ echo "selected";}?>>G1</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G2" <?php if($data1['product_type']=='G2'){ echo "selected";}?>>G2</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G3" <?php if($data1['product_type']=='G3'){ echo "selected";}?>>G3</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G4" <?php if($data1['product_type']=='G4'){ echo "selected";}?>>G4</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G5" <?php if($data1['product_type']=='G5'){ echo "selected";}?>>G5</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G6" <?php if($data1['product_type']=='G6'){ echo "selected";}?>>G6</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=G7" <?php if($data1['product_type']=='G7'){ echo "selected";}?>>G7</option>
<?php } ?>

<?php if($pack==4) { ?>

<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P1" <?php if($data1['product_type']=='P1'){ echo "selected";}?>>P1</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P2" <?php if($data1['product_type']=='P2'){ echo "selected";}?>>P2</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P3" <?php if($data1['product_type']=='P3'){ echo "selected";}?>>P3</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P4" <?php if($data1['product_type']=='P4'){ echo "selected";}?>>P4</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P5" <?php if($data1['product_type']=='P5'){ echo "selected";}?>>P5</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P6" <?php if($data1['product_type']=='P6'){ echo "selected";}?>>P6</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=P7" <?php if($data1['product_type']=='P7'){ echo "selected";}?>>P7</option>
<?php } ?>

<!--  <?php if($pack==3) { ?>

<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U1" <?php if($data1['product_type']=='U1'){ echo "selected";}?>>U1</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U2" <?php if($data1['product_type']=='U2'){ echo "selected";}?>>U2</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U3" <?php if($data1['product_type']=='U3'){ echo "selected";}?>>U3</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U4" <?php if($data1['product_type']=='U4'){ echo "selected";}?>>U4</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U5" <?php if($data1['product_type']=='U5'){ echo "selected";}?>>U5</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U6" <?php if($data1['product_type']=='U6'){ echo "selected";}?>>U6</option>
<option value="update-issued1.php?user=<?php echo $data1['user_id'];?>&status=U7" <?php if($data1['product_type']=='U7'){ echo "selected";}?>>U7</option>
<?php } ?> -->
 </select>
                                </td>
                               <!--  <td>
                                     <?php if($data1['user_status']==0) echo "Active"; else echo "Deactive";?>
                                </td> -->
                                 <td>
                                    <?php echo $data1['issue_date'];?>
                                </td>
                               <td>
                                
 <input type="text" placeholder="Enter Remark" onblur="return mtcn(this.value,'<?php echo $data1['user_id']; ?>','<?php echo $data1['id']; ?>');" value="<?php echo $data1['admin_remark1']; ?>" class="form-control" name="awb">
                                </td>
                                <td>
                                     <a href="edit_member_profile.php?id=<?php echo $data1['id'];?>">Edit</a>
                                </td>
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
                            </table>
                            </div></div>
                        </section>

                    </div>

                </div>

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
           <?php include("footer.php");?>
            <!--footer section end-->



        </div>
        <!-- body content end-->
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>

<!--common scripts for all pages-->

<script src="js/scripts.js"></script>


<script type="text/javascript">

    $(document).ready(function() {

        //countTo

        $('.timer').countTo();

        //owl carousel

        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>

<script type="text/javascript" src="js/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/jquery-ui-1.10.4.custom.min.js">
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
       
  <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>

       <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate1").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>

</body>
</html>