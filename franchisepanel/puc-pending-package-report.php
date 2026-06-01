<?php include("header.php");
   if(isset($_POST['submits'])){
        $frm=date('Y-m-d',strtotime($_POST['from']));
        $til=date('Y-m-d',strtotime($_POST['to']));

        if($_POST['from']!='' && $_POST['to']!=''){
            $query123 =" AND purchase_date BETWEEN '$frm' AND '$til' ";
        }else{
            $query123="";
        }
    }
    
    
    if(isset($_POST['btndel'])){
    $date=date('Y-m-d');
    $amid=$_POST['amid'];
    $del_type=$_POST['del_type'];
    $fullname=$_POST['fullname'];
    $umobile=$_POST['umobile'];
    $co_name=$_POST['co_name'];
    $track_url=$_POST['track_url'];
    $awb_number=$_POST['awb_number'];
    $useridddd=$_POST['useridddd'];
    $invoiceno=$_POST['invoiceno'];
    $issue_date=date("Y-m-d");
    $pv=$_POST['pv'];
    
    if($del_type==1 && $fullname!=''){
          
      $user_check = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$fullname' || username='$fullname') and user_rank_name!='Free User'");
      $countss=mysqli_num_rows($user_check);
      if($countss=="" || $countss=='0'){ 
        header('location:puc-pending-purchaseinvoice-report.php?msg=You enter invalid User Id.');exit;
      }
         
     }
     
    // echo $fullname; die;
    
    $urls =	"http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select net_amount,puc from amount_detail WHERE am_id='".$amid."'"));
    $total_amount=$lfj['net_amount'];
    $puc=$lfj['puc'];
    //echo $amid; echo "<br>"; echo $del_type; die;
    
    if (!empty($amid) && !empty($del_type)){
      mysqli_query($GLOBALS['___mysqli_ston'],"insert into manage_deliver_order(deliver_type, fullname, mobile,co_name,track_url,awb_number, invoice_no, user_id,deliver_status,deliver_date) values('$del_type','$fullname','$umobile','$co_name','$track_url','$awb_number','$invoiceno','$useridddd','0','$date') "); 
             
      $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET delst='2', dtdcno='$awb_number', delivery_type='".$del_type."',delivery_date='$issue_date',status='1' WHERE am_id='".$amid."'"); 
  
        header('location:puc-pending-purchaseinvoice-report.php?msg=Submitted Successfully..');exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <?php include("title.php");?>

    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Fonts -->
    <link href='http://fonts.googleapis.com/css?family=Ubuntu:300,400,700' rel='stylesheet' type='text/css'>

    <link href="css/epoch.min.css" rel="stylesheet" type="text/css">
    <link href="css/style.css" rel="stylesheet" type="text/css">

    <!-- SugarRush CSS -->
    <!-- <link href="css/sugarrush.css" rel="stylesheet"> -->

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
  </head>

  <body class="">
    <div class="animsition">  
    
    <?php include("sidebar.php");?>
      <main id="playground">
 
      
         <?php include("top.php");?>
        <!-- PAGE TITLE -->
        <section id="page-title" class="row">

          <div class="col-md-8">
            <!--<h1>My Package Invoice</h1>-->
            <!--<p><a href="#" target="_blank" class="btn btn-danger btn-sm">DataTables documentation</a></p>-->
          </div>

          <div class="col-md-4" style="float:right;">

           <ol class="breadcrumb pull-right no-margin-bottom">
              <!--<li><a href="#">Invoice</a></li>-->
              <!--<li><a href="#">My Package Invoice</a></li>-->
            </ol>

          </div>
        </section> <!-- / PAGE TITLE -->

        <div class="container-fluid">
          <center><p style='color:red;'><?php echo $_GET['msg']; ?></p></center>
          <div class="row">

            <div class="col-md-12">

              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title"> Package Invoices</h4>
                </header>
                <div class="panel-body">
              <!-- <div class="row">  
                    <div class="col-sm-12">
                        <form name="tree" method="post" action="#" >
                            <div class="col-sm-2">
                                <input name="from" value="<?php echo $frm;?>"  placeholder="MM/DD/Yr" id="bdate" type="text" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-sm-2">
                                <input  placeholder="MM/DD/Yr" name="to" value="<?php echo $til;?>" id="bdate1" type="text" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-sm-1">
                              <input type="submit" name="submits" value="Submit" class="btn btn-success">         
                            </div>
                        </form>
                    </div>
                </div><br><br>-->
                  <table class="table datatable">
                    <thead>
                      <tr>
                        <th>S.no</th>
                        <th>User id</th>
                         <th>Full Name</th>
                     
                        <th>Total Amount (<?=CURRENCY?>)</th>
                       
                        <th>Total SV</th>
                            
                        <th>Purchase Date</th>
                        
                         <th>View Invoice</th>
                        <!--  <th>Manage Delivery Status </th>-->
                        
                     
                      
                      </tr>
                    </thead>
                    <tbody>
                     
                     <?php
                      $i=1;
                      $total=0;
                   
                      $data=mysqli_query($GLOBALS["___mysqli_ston"],  "select * from  lifejacket_subscription where puc='$userid' and delst='0' $query123 order by id desc");
                      while($data1=mysqli_fetch_array($data))
                      {
                          $total=$total+$data1['amount'];
                        
                          
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td scope="row"><?php echo $data1['user_id'];?></td>
                             <?php $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT * FROM `user_registration` where  user_id='".$data1['user_id']."'"));?>
                        <td><?php echo $user['first_name']." ".$user['last_name'];?></td>
                       
                        <td><?php echo $data1['amount'];?></td>
                    
                      <td>
                                  <?php  echo $data1['pb'];?> 
                                </td>
                           
                        <td><?php echo $data1['date'];?></td>
                        
                         <td><a href="puc-package-invoice-detail.php?inv=<?php echo $data1['lifejacket_id'];?>"><?php echo $data1['lifejacket_id'];?></a></td>
                       
                         <!-- <td>
                        <?php if($data1['delst']=='0'){ ?>
                                    <a href="update-package-status.php?id=<?php echo $data1['am_id'];?>&user_id=<?php echo $data1['puc'];?>&status=1" title="Click To Delivered"  class='btn btn-primary' onclick="return confirm('Are you sure you want to delivered?');">Delivered</a>
                              
                                 <?php } ?> 
                                 </td>-->

                     
                      </tr>

                      <?php $i++;} ?>
                     
                    </tbody>
                   <table align="center" >
                            <tr></tr>
                            <tr>
                      <td></td>
                      <td></td>
                      <td style="font-weight:bold;text-align:center;"><h4>Total Amount = </h4></td>
                      <td><span><h4><?=CURRENCY?> <?php echo number_format($total,2); ?></h4></span></td>
                      </tr>

                      </table>


                </div>
              </section>
            

            </div> <!-- /col-md-6 -->

  

          </div>

      
        </div> <!-- / container-fluid -->

          <!-- <div id="myModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <div class="modal-content">
<form name="inactive" method="post" action="update-delivery-status.php">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Description</h4>
        
      </div>
      <div class="modal-body">
        <input type="hidden" id="setid" name="id" />
        <input type="hidden" id="setval" name="status"/>
        <input type="text" id="remark" name="remark" class="form-control" placeholder="Enter Description" autocomplete="off">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        <input type="submit" name="subremark" value="Submit" class="btn btn-success">
      </div>
       </form>
    </div>

  </div>
</div>-->

<?php 
 $data=mysqli_query($GLOBALS["___mysqli_ston"],  "select * from  amount_detail where puc='$userid' and delst='0' order by am_id desc");
 while($data1=mysqli_fetch_array($data))
{
?>

<div class="modal fade" id="mydeltype<?php echo $data1['am_id'];?>" role="dialog">
    <div class="modal-dialog">
    
      <!-- Modal content-->
      <div class="modal-content">
        <form name="fname" method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Delivery Type</h4>
        </div>
        <div class="modal-body">
        <div class="serch-wrap">
        <div class="form-wrapper cf">
          <input type="hidden" name="amid" value="<?php echo $data1['am_id'];?>">
          <input type="hidden" name="useridddd" value="<?php echo $data1['user_id'];?>">
          <input type="hidden" name="invoiceno" value="<?php echo $data1['invoice_no'];?>">
          <select class="form-control" name="del_type" id="test<?php echo $data1['user_id'];?>" required>
              <option value="">Select delivery type</option>
              <option value="1">By Hand</option>
              <option value="2">By Courier</option>
          </select>
        </div> 
        
       <!-- <div class="form-wrapper cf" id="byhand1<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="fullname" id="test" type="text" placeholder="Full name" >
        </div>-->
         <div class="form-wrapper cf" id="byhand1<?php echo $data1['user_id'];?>" style="display:none;">
               <input class="form-control" name="fullname" id="username<?php echo $data1['am_id'];?>" type="text" onkeyup="myFunction('username<?php echo $data1['am_id'];?>','checkuser<?php echo $data1['am_id'];?>')" placeholder="User ID">
           <span id="checkuser<?php echo $data1['am_id'];?>" ></span> 
          <!-- <input class="form-control" name="fullname" id="username" type="text" placeholder="User ID" required>
           <span id="checkuser"></span> -->
        </div>
        
         <div class="form-wrapper cf" id="byhand2<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="umobile" id="test" type="number"  placeholder="Contact"  >
        </div>
        
        
          <div class="form-wrapper cf" id="bycourier1<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="co_name" id="test" type="text"  placeholder="Courier Name"  >
        </div>
        
          <div class="form-wrapper cf" id="bycourier2<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="track_url" id="test" type="text"  placeholder="Tracking url"  >
        </div>
        
          <div class="form-wrapper cf" id="bycourier3<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="awb_number" id="test" type="text"  placeholder="AWB Number"  >
           <input class="form-control" name="pv" type="hidden" value="<?php echo $data1['pp'];?>">
        </div>
        
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
          <!-- <button type="button" class="btn btn-primary" data-dismiss="modal">Submit</button> -->
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
       <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>
      <script>
        $('#test<?php echo $data1['user_id'];?>').on('change', function() {
    //alert( this.value ); // or $(this).val()
    if(this.value == "") {
        
          $('#byhand1<?php echo $data1['user_id'];?>').val('');
    $('#byhand2<?php echo $data1['user_id'];?>').val('');
    $('#bycourier1<?php echo $data1['user_id'];?>').val('');
     $('#bycourier2<?php echo $data1['user_id'];?>').val('');
      $('#bycourier3<?php echo $data1['user_id'];?>').val('');
        
         $('#byhand1<?php echo $data1['user_id'];?>').hide();
    $('#byhand2<?php echo $data1['user_id'];?>').hide();
    $('#bycourier1<?php echo $data1['user_id'];?>').hide();
     $('#bycourier2<?php echo $data1['user_id'];?>').hide();
      $('#bycourier3<?php echo $data1['user_id'];?>').hide();
    }
  if(this.value == "1") {
    $('#byhand1<?php echo $data1['user_id'];?>').show();
    $('#byhand2<?php echo $data1['user_id'];?>').show();
    
    $('#bycourier1<?php echo $data1['user_id'];?>').hide();
     $('#bycourier2<?php echo $data1['user_id'];?>').hide();
      $('#bycourier3<?php echo $data1['user_id'];?>').hide();
      
      $('#bycourier1<?php echo $data1['user_id'];?>').val('');
     $('#bycourier2<?php echo $data1['user_id'];?>').val('');
      $('#bycourier3<?php echo $data1['user_id'];?>').val('');
      
  } 
  if(this.value == "2")  {
       $('#byhand1<?php echo $data1['user_id'];?>').hide();
    $('#byhand2<?php echo $data1['user_id'];?>').hide();
    
       $('#byhand1<?php echo $data1['user_id'];?>').val('');
    $('#byhand2<?php echo $data1['user_id'];?>').val('');
    
    $('#bycourier1<?php echo $data1['user_id'];?>').show();
     $('#bycourier2<?php echo $data1['user_id'];?>').show();
      $('#bycourier3<?php echo $data1['user_id'];?>').show();
   
  }
});
      </script>
      
    </div>
  </div>
<?php } ?>      


     <?php include("footer.php");?>


    </main> <!-- /playground -->


    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->
     <?php include("rightside-panel.php");?>
    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->

    <div class="scroll-top">
      <i class="ti-angle-up"></i>
    </div>
  </div> <!-- /animsition -->

  <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
  <script src="js/raphael-min.js"></script>
  <script src="js/jquery-1.11.2.min.js"></script>
  <script src="js/jquery-ui.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <!-- Include all compiled plugins (below), or include individual files as needed -->
  <script src="js/jquery.animsition.min.js"></script>
  <script src="js/jquery.dataTables.min.js"></script>

  <script src="js/includes.js"></script>
  <script src="js/sugarrush.js"></script>
  <script src="js/sugarrush.tables.js"></script>

  <script>
$(document).change(function(){
  $(".openmodel").click(function() {

     var ide=$(this).attr('id');

     var value=$(this).val();

     var setid=$("#setid").val(ide);
     var setvalue=$("#setval").val(value);
     $('#myModal').modal();
     //$("#myModal").dialog("open"); 
     
    //alert("hii");
  });
});
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
       <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="/resources/demos/style.css">
  
  <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
 $( function() {
    $( "#bdate" ).datepicker();
  } );
  </script>
    <script>
  $( function() {
    $( "#bdate1" ).datepicker();
  } );
</script>

<script type="text/javascript">
function myfun(url) {
   // alert(url);
    var conf = confirm("Are you sure you want to delivered product?");
    if(conf == true){
    window.location = url;
    }
    else{ 
        event.preventDefault();
    }
}
</script>

<script>
function myFunction(username,showss) {
 // var x = document.getElementById("username");
 // console.log(username);
    //$(this).val($(this).val().replace(/\s/g, ''));
    var username = $("#"+username).val();
    //console.log(username);
    if(username.length < 6){$("#checkuser").html('');return;}
    if(username.length >= 6){
    $("#checkuser").html('<img src="../dashboard/images/preloader.gif" />');
    $.post('user_check.php', {'username':username}, function(data) {
      
     // $("#checkuser").html(data);
    $("#"+showss).html(data);
        
    });
    }
    
}
</script>

   
  </body>
</html>