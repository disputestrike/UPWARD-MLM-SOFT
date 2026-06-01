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


if($_POST['submits'])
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
    
  $query123=" user_id='$username' and";
    
  }
  
if($frm!='' && $til!='')
{
$query123="  registration_date>='$fdate' and   registration_date<='$edate' ";  
  
  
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

                        <a href="export_total_inocme.php" class="btn btn-success">Export in excel</a>

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                               All User Income Report
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        <h5>SEARCHING.....</h5>
        <form name="tree" method="post" action="">
<input name="id" value="" type="text" placeholder="Enter User Id">&nbsp;&nbsp;
<!-- <input name="from" value=""  placeholder="Enter Start Date" id="bdate" type="text">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="" id="bdate1" type="text">&nbsp;&nbsp; -->
<input type="submit" name="submits" value="Submit"  class="btn btn-success">           
</form>
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>

    <!-- </br>
     <tr>
    <td width="3%" align="right">&nbsp;</td>
    <td width="94%" align="right"><img src="images/document-print.png" width="32" height="32" onClick="coderHakan()" /></td>
    <td width="3%" align="right">&nbsp;</td>
    </tr>-->
    <div class="total_invoice"  id="printArea">


                            <div class="table-responsive">
                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                            <thead>
                            <tr style="text-align:center;">
                            <th style="text-align:center;">S.No</th>
                            <th style="text-align:center;">Userid </th>
                            <th style="text-align:center;">Full Name </th> 
                            <th style="text-align:center;">Retail Bonus  </th>
                            <th style="text-align:center;">Fast Start </th>
                            <th style="text-align:center;">Fast Mentorship </th>
                            <th style="text-align:center;">Infinity Team </th>
                            <th  style="text-align:center;">Unilevel Team   </th>
                            <th  style="text-align:center;"> Generational Matching </th>
                            <th  style="text-align:center;">  Rank Achievement  </th>
                            <th  style="text-align:center;">Global Leadership Bonus</th>
                            <th style="text-align:center;">  Total Income</th> 
                                <!-- 
                                <th style="text-align:center;">Registration Date </th>
                                <th style="text-align:center;">Status </th> -->
                                
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;$total_amt1=0;
                         
                            if($admincntwh['country']=='All'){
                                  if($username!='')
                                      {
                                        
                                      $query1=" where user_id='$username'";
                                        
                                      }
                                $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                $config_query_count="SELECT count(id) as counter from user_registration $query1";
                                $config_query_record="SELECT * from user_registration $query1";
                                if($search!='')
                          		{
                             // echo $search;die;

                          			$config_query=" WHERE  (telephone LIKE '%".$search."%'  || id_no LIKE '%".$search."%' || user_id LIKE '%".$search."%'  || ref_id LIKE '%".$search."%' || username LIKE '%".$search."%' || first_name  LIKE '%".$search."%' || registration_date LIKE '%".$search."%' ||  last_name LIKE '%".$search."%'  ||  user_rank_name LIKE '%".$search."%')";
                          				             
                          		}
                            }else{
                                $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                $config_query_count="SELECT count(id) as counter from user_registration where $query123 $countrywh";
                                $config_query_record="SELECT * from user_registration where $query123 $countrywh";
                                
                                if($search!='')
                          		{
                                // echo ',dgkdgkdsng'; die;
                                $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                $config_query_count="SELECT count(id) as counter from user_registration where $query1  $countrywh  ";
                                $config_query_record="SELECT * from user_registration where $query1 $countrywh ";

                          			$config_query=" and (telephone LIKE '%".$search."%'  || id_no LIKE '%".$search."%' || user_id LIKE '%".$search."%'  || ref_id LIKE '%".$search."%' || username LIKE '%".$search."%' || first_name  LIKE '%".$search."%' || registration_date LIKE '%".$search."%' ||  last_name LIKE '%".$search."%'  ||  user_rank_name LIKE '%".$search."%')";
                          				             
                          		}else{
                          		   $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                  $config_query_count="SELECT count(id) as counter from user_registration where $query123 $countrywh";
                                  $config_query_record="SELECT * from user_registration where $query123 $countrywh"; 
                          		    
                          		}
                            }

                              	$config_query.=" order by id asc";
                              	$config_query_count.= $config_query;	
                              	$config_query_record.= $config_query;	
                            //   	echo $config_query_record;die;
                              	$res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                              	$num_rec= mysqli_fetch_array($res_config_count);
                                  $num=$num_rec['counter'];
                                  
                                       
                                 // $per_page=PER_PAGE_ADMIN;
                                   $per_page=100;
                              		$values = new Paging();
                              		$valu=$values->getpage_data($num, $per_page);
                              		$val=explode("~",$valu);
                              		$cur=$val[0];
                              		$start=$val[1];
                              		$max_pages=$val[2];
                              		$config_query_record.=" LIMIT $start, $per_page " ;
                          	
                              	 $data=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
                               // echo 'ssssssssss'.mysqli_info($GLOBALS["___mysqli_ston"]);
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
                                        while($data1=mysqli_fetch_array($data))
                          				{            
                                        
                                        
                            $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Start Income'  ")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                                 $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Mentorship Bonus'")); 
                                 if($data19['leadtot5']!='')
                                {
                                  $tot3 = $data19['leadtot5'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }
                                        $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where user_id='".$data1['user_id']."' and ttype='Binary Income' ")); 
                                 if($data11['leadtot1']!='')
                                {
                                  $tot1 = $data11['leadtot1'];
                                }
                                else
                                {
                                  $tot1 = 0;
                                }
                               $data20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Bonus' ")); 
                                 if($data20['leadtot5']!='')
                                {
                                  $tot4 = $data20['leadtot5'];
                                }
                                else
                                {
                                  $tot4 = 0;
                                }
                                
                                
                             
                              $data18a=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Leadership Match Bonus' ")); 
                                 if($data18a['leadtot5']!='')
                                {
                                  $tot5 = $data18a['leadtot5'];
                                }
                                else
                                {
                                  $tot5 = 0;
                                }
                                
                                
                                
                               $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Rank Achievement Bonus' ")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot6 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot6 = 0;
                                }
                                
                                 $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Retail Bonus'  ")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot7 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot7 = 0;
                                }

                                   $data20ass=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Global Leadership Bonus' ")); 
                                 if($data20ass['leadtot5']!='')
                                {
                                  $tot8 = $data20ass['leadtot5'];
                                }
                                else
                                {
                                  $tot8 = 0;
                                }        
                                    
                                    ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>

                                   <a href="jumpto_member_office.php?id=<?php echo $data1['user_id'];?>" target="_blank"><?php echo $data1['user_id'];?></a>
                                </td> 
                                
                                <td>
                                    <?php echo $data1['first_name']."".$data1['last_name'];?>
                                </td> 
                                <td><?php echo number_format($tot7,2);?> </td>
                             <td><?php echo number_format($tot2,2);?> </td>
                                <td><?php echo number_format($tot3,2);?> </td>
                                    <td><?php echo number_format($tot1,2);?> </td>
                              <td><?php echo number_format($tot4,2);?> </td>
                                    <td><?php echo number_format($tot5,2);?> </td>
                                  <td><?php echo number_format($tot6,2);?> </td>
                                
                                  <td><?php echo number_format($tot8,2);?> </td>
                                    <td><?php 
                                    $total_amt=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8; 
                                    $total_amt1=$total_amt1+$total_amt;
                                    echo number_format($total_amt,2);?></td>
                                    
                               <!-- <td>
                                     <?php echo $data1['registration_date'];?>
                                </td>
                                <td>
                                     <?php if($data1['user_status']==0) echo "Active"; else echo "Deactive";?>
                                </td> -->
                                
                            </tr>
                             <tbody>
                            <?php
                            
                                        $sno ++;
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
                               
                          <table class="table">
                                        
                                        <tr>
                                             <td> <h3 style="    text-align: center;"> Total Income:  <?php echo CURRENCY.number_format($total_amt1,2); ?></h3> </td>
                                        </tr>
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