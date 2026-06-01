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
$u_id=$_SESSION['user_id'];
$pd_id=$_GET['product_name'];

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
    
  $query123=" and userid='$username'";  
    
  }
  
if($frm!='' && $til!='')
{
$query123="and  cast(purchase_date as date) between '$fdate' and '$edate' ";  
  
  
}
  //$query123=" and p_date>='$date1' and   p_date<='$date2' ";  


}  

?><!DOCTYPE html>
<html lang="en">
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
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
   
<script type="text/javascript" charset="utf8" src="https://ajax.aspnetcdn.com/ajax/jQuery/jquery-1.11.1.min.js"></script>

  

    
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
                    
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                               Product Wise Report </br><span style="float:right;color:green;"><?php echo @$_GET['msg'];?></span>
<br />
  
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                               <div class="row">
                                   <div class="col-sm-12">
<div class="col-sm-6">
<form name="tree" method="post" action="#" >


<div class="col-sm-4">
    
<input name="from" value=""  placeholder="Start Date" id="bdate" type="text" class="form-control" autocomplete="off">
</div>
<div class="col-sm-4">
<input  placeholder="End Date" name="to" value="" id="bdate1" type="text" class="form-control" autocomplete="off">
</div>

<div class="col-sm-4">
<input type="submit" name="submits" value="Submit" class="btn btn-success">           
</div>
</form>
</div>
<div class="col-sm-6 text-right">
                      <a href="export_retail_income_report.php" class="btn btn-success">Export In Excel</a>
                        
                    </div></div>
</div>

                            </header>

                            <br /><br />
  
                           <div>

                              <div class="table-responsive">
                                  <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search By Userid Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form>

                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                          <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                 <th style="text-align:center;">
                                    Invoice No
                                </th>
                                <th style="text-align:center;">
                                    Userid
                                </th>
                                <th style="text-align:center;">
                                    Username
                                </th>
                                <th style="text-align:center;">
                                  Product Name
                                </th>
                                <th style="text-align:center;">
                                    Product MRP(USD)
                                </th>
                                
                             <!--<th style="text-align:center;">-->
                             <!--       Product DP-->
                             <!--   </th>-->
                                <th style="text-align:center;">
                                    Purchase Date
                                </th>
                                <th style="text-align:center;">
                                    Invoice
                                </th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                             $uidcredit=0;
                             $total_busness=0;
                             
                              
                                if($admincnt['country']=='All'){
                                       $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                       $config_query_count="SELECT count(pd_id) as counter from eshop_purchase_detail where product_name='".$pd_id."' $query123";
                                    //   echo "SELECT * from eshop_purchase_detail where product_name='".$pd_id."' $query123 ";
                                       $config_query_record="SELECT * from eshop_purchase_detail where product_name='".$pd_id."' $query123 ";
                                       	if($search!='')
                                  		{
                                        // echo $search;die;
        
                                  			//$config_query=" AND  (user_id LIKE '%".$search."%' || username LIKE '%".$search."%')";
                                  		$config_query=" AND  (user_id LIKE '%".$search."%')";
                                  				             
                                  		}
                                       $config_query.=" order by pd_id desc";
                                  }else{
                                      
                                      if($frm!='' && $til!='')
                                        {
                                        $query1="and cast(psbd.purchase_date as date) between '$fdate' and '$edate' ";  
                                          
                                          
                                        }
                                       $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                    //   echo "SELECT psbd.* from eshop_purchase_detail psbd inner join user_registration ur on psbd.user_id=ur.user_id where psbd.product_name='".$pd_id."' $query1  $countryand";
                                       $config_query_count="SELECT count(psbd.pd_id) as counter from eshop_purchase_detail psbd inner join user_registration ur on psbd.user_id=ur.user_id where psbd.product_name='".$pd_id."' $query1 $countryand";   
                                       $config_query_record="SELECT psbd.* from eshop_purchase_detail psbd inner join user_registration ur on psbd.user_id=ur.user_id where psbd.product_name='".$pd_id."' $query1  $countryand";
                                       	if($search!='')
                                      		{
                                      		$config_query=" AND  (psbd.userid LIKE '%".$search."%')";
                                      				             
                                      		}
                                       $config_query.=" order by psbd.pd_id desc";
                                      
                                  }

                              	$config_query_count.= $config_query;	
                              	$config_query_record.= $config_query;	
                                // echo $config_query_count;die;
                              	$res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                              	$num_rec= mysqli_fetch_array($res_config_count);
                                $num=$num_rec['counter'];
                                  
                                    $per_page=20;   
                                    $per_page=PER_PAGE_ADMIN;
                              		$values = new Paging();
                              		$valu=$values->getpage_data($num, $per_page);
                              		$val=explode("~",$valu);
                              		$cur=$val[0];
                              		$start=$val[1];
                              		$max_pages=$val[2];
                              		$config_query_record.=" LIMIT $start, $per_page " ;
                          	
                              	 $data=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
                              	 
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
                                        while($row_config=mysqli_fetch_array($data))
                          				{
                          				    
                          			   //  $reciver_uname2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='".$row_config['invoiceno']."'"));
                          			     $reciver_uname2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='".$row_config['invoice_no']."'"));
                                //   echo "<pre>"; print_r($reciver_uname2);
                                
                                   $dataall1 = $reciver_uname2['price']*$reciver_uname2['quantity'];
                                   $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='".$row_config['invoice_no']."' "));
                                //   print_r($dataall1);
                                    ?>
                                    
                                    
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td><?php echo $row_config['invoice_no'];?></td>
                                <td><?php echo $reciver_uname2['userid'];?></td>
                                <td><?php echo $reciver_uname2['FirstName'];?></td>
                                <td><?php echo $row_config['product_name'];?></td>
                                <td><?php echo number_format($lfj['net_amount'],2);?></td>
                                <!--<td> <?php echo $row_config['dp'];?></td>-->
                                <td> <?php echo $reciver_uname2['InsertedDate'];?></td>
                                <td> <a href="eshop-invoice-details.php?invoice_no=<?php echo $row_config['invoice_no'];?>">View</a></td>
                            </tr>
                          <tbody>
                            <?php
                            
                                $sno ++;
            			      }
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
                        </div>
                      </div>
                          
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


 <script type="text/javascript">
/*$( document ).ready(function() {
$('#employee_grid').DataTable({
         "bProcessing": true,
         "serverSide": true,        
  "pageLength": 20,
         "ajax":{
            url :"response.php", // json datasource
            type: "post",  // type of method  ,GET/POST/DELETE
            error: function(){
              $("#employee_grid_processing").css("display","none");
            }
          }
        });   

      
});
*/

</script>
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