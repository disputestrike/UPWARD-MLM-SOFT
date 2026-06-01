<?php
include("../lib/config.php");
include("pagignation.php");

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


if(isset($_POST['submits']))
{
    
$user=$_POST['user'];


if($user!='')
  {
   
    $query123=" WHERE (user_id='$user' || username='$user')";
  
  }
  else
  {
    $query123="";
  }
 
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
            
            <form name="frm" action="export_total_tds.php" method="post">
             <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                          <div class="col-md-3">
                              <input type="date" name="start_date" class="form-control" required>
                          </div>
                         <div class="col-md-3">
                              <input type="date" name="end_date" class="form-control" required>
                          </div>
                          
                         <div class="col-md-3">
                              <input type="submit" class="btn btn-success" name="submit" value="Export TDS by date in excel">
                          </div>
                            <div class="col-md-3">
                       <a href="export_total_tds.php" class="btn btn-success">Export all TDS in excel</a> 
                          </div>

                      </div>
              </form>        
                      

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 TDS Report
                 
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>

                   </br>
<!--      <div class="row">
    <div class="col-sm-12">
      <form name="tree" method="post" action="#" >
        <div class="col-sm-3">
          <input name="user" value=""  placeholder="Enter Userid/Username" type="text" class="form-control">
        </div>
        <div class="col-sm-2">
          <input type="submit" name="submits" value="Submit" class="btn btn-success">           
        </div>
      </form>
    </div>
</div></br> -->
    <div class="total_invoice"  id="printArea">

                            <div class="table-responsive">
                                                    <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search By Member ID</strong> <strong>:</strong>
                                    <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
                                    <input type="submit" name="submit"  value="submit" class="btn btn-success" />
                                  </div>
                                  </form>
                                  
                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">

                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">SR.No</th>
                                <th style="text-align:center;">DATE OF PAYMENT</th>
                                <th style="text-align:center;">MEMBER ID</th>
                                <th style="text-align:center;">NAME</th>
                                <th style="text-align:center;">ADDRESS</th>
                               <!-- <th style="text-align:center;">STATE</th>
                                <th style="text-align:center;">PIN CODE</th>-->
                                <th style="text-align:center;">PAN NO</th>
                               <!-- <th style="text-align:center;">TYPE OF PAYMENT</th>-->
                                <th style="text-align:center;">TOTAL AMOUNT</th>
                                 <th style="text-align:center;">TOTAL AMOUNT AFTER DEDUCTION</th>
                                <th style="text-align:center;">RATE OF TDS(%)</th>
                                <th style="text-align:center;">TDS AMOUNT</th>
                              
                                <!--<th style="text-align:center;">MONTHS QUATER ANNUAL</th>-->
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                            
                            
                            $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              $config_query_count="SELECT count(id) as counter from closing_credit_debit";
                              $config_query_record="SELECT * from closing_credit_debit ";

                                if($search!=''){
                                  $config_query=" where  (receive_date LIKE '%".$search."%'  || user_id LIKE '%".$search."%' )";
                                }
                                
                            
                                $config_query.=" order by id desc";
                                $config_query_count.= $config_query;    
                                $config_query_record.= $config_query;   
                                $res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                                $num_rec= mysqli_fetch_array($res_config_count);
                                  $num=$num_rec['counter'];
                                  
                                       
                                  $per_page=PER_PAGE_ADMIN;
                                    $values = new Paging();
                                    $valu=$values->getpage_data($num, $per_page);
                                    $val=explode("~",$valu);
                                    $cur=$val[0];
                                    $start=$val[1];
                                    $max_pages=$val[2];
                                    $config_query_record.=" LIMIT $start, $per_page " ;
                            
                                 $res=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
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
                        

                            
                            
                                  while($data1=mysqli_fetch_array($res))
                                    { 
                                     $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name,address,state,zipcode,id_no from user_registration where user_id='".$data1['user_id']."'"));
                               $config_query_record=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * from pancard_proof_list where status='1' and  user_id='".$data1['user_id']."'"));
                              if($config_query_record['pancard_name']==''){
                                      $name=$user['first_name']." ".$user['last_name'];
                                      
                                      }else{
                                           $name=$config_query_record['pancard_name'];
                                          
                                      }
                                     ?>
                            <tr style="text-align:center;">
                                <td><?php echo $sno;?></td>
                                <td><?php echo $data1['receive_date'];?></td>
                                <td><?php echo $data1['user_id'];?></td>
                                <td><?php echo $name;?></td>
                                <td><?php echo $user['address'];?></td>
                               <!-- <td><?php echo $user['state'];?></td>-->
                               <!-- <td><?php echo $user['zipcode'];?></td>-->
                                <td><?php echo $config_query_record['pancard_number'];?></td>
                              <!--  <td><?php echo $data1['ttype'];?></td>-->
                                <td><?php echo ((($data1['credit_amt'])/95)*100);?></td>
                                    <td><?php echo $data1['credit_amt'];?></td>
                                <td> 5</td>
                            <td><?php echo ((($data1['credit_amt'])/95)*100)-($data1['credit_amt']);?></td>
                           
                             
                              <!--  <td><?php echo date('F', strtotime($data1['receive_date']));?></td>-->
                            </tr>
                             
                            <?php 
                            
                                 $sno ++; 
                             ?>
                      
                          <tbody>
                            <?php
                            
                                 
                                      }
                                      
                                       // $_SESSION['start_page']=$i;    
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
                                <tr>
                                  <td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td>
                                </tr>
                                <?
                                        
                                        }
                                    
                                
                              ?>       
                      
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