<?php //echo $_SERVER['HTTP_USER_AGENT'];die;
include("includes/header.php"); 

//echo $_SESSION['userpanel_user_id']; die;
//repurchase status code

$date = date("Y-m-d");

$end = date('Y-m-d', strtotime($date. ' - 7 days'));

$first_day_this_month = date('Y-m-01'); 

$last_day_this_month  = date('Y-m-t');

$datesaas=$f['next_repurchase_date'];



 $forOdNextMonth= date('Y-m-d', strtotime("-1 month", strtotime($datesaas)));

  $check_slabas['receive_date']=$forOdNextMonth; 

$end = date('Y-m-d', strtotime($date. ' - 7 days'));

//$check_slabas=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(`receive_date`) as ss FROM `closing_credit_debit` order by id desc limit 0,1"));

$check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and pay_status=1"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and pay_status=1"));

$anual=0;

if ($tptal_repurchase11['totalleftamount']>0) {

    $tptal_repurchase11['totalleftamount']=$tptal_repurchase11['totalleftamount'];


}else{

    $tptal_repurchase11['totalleftamount']=0;

}

$querys31=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));

$repleftamt=$querys31['totalleftamount'];

if ($repleftamt>0) {

   $repleftamt=$repleftamt;

 //  $repleftamtpp=$repleftamt*100;

}else{

   $repleftamt=0; 

  // $leftamtpp=0;

}

$querys32=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));

$reprightamt=$querys32['totalrightamount'];

if ($reprightamt>0) {

   $reprightamt=$reprightamt;

 //  $reprightamtpp=$reprightamt*100;

}else{

   $reprightamt=0; 

 //   $rightamtpp=0;

}

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));

$leftamt=$querys1['totalleftamount'];

if ($leftamt>0) {

   $leftamt=$leftamt;

 //  $leftamtpp=$leftamt*100;

}else{

   $leftamt=0; 

  // $leftamtpp=0;

}

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));

$rightamt=$querys12['totalrightamount'];

if ($rightamt>0) {

   $rightamt=$rightamt;

 //  $rightamtpp=$rightamt*100;

}else{

   $rightamt=0; 

 //   $rightamtpp=0;

}

$querys11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='2022-03-29' and date<='2022-05-29'"));
$leftamt_target=$querys11['totalleftamount'];

if ($leftamt1>0) {

   $leftamt1=$leftamt1;

}else{

   $leftamt1=0; 

}

$querys122=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='2022-03-29' and date<='2022-05-29'"));
$rightamt_target=$querys122['totalrightamount'];

if ($rightamt2>0) {

   $rightamt2=$rightamt2;

}else{

   $rightamt2=0; 

}

$tptal_repurchase21=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type=0 "));

$tptal_repurchase22=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type=0 "));

$tptal_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and downline_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and purchase_type='0'"));

$anual=0;

if ($tptal_repurchase['totalleftamount']>0) {

    $tptal_repurchase['totalleftamount']=$tptal_repurchase['totalleftamount'];

    $point=$tptal_repurchase['totalleftamount'];

}else{

    $tptal_repurchase['totalleftamount']=0;

    $point=0;

}
$leftamt_rannkk=$leftamt/1000;
$rytamt_rannkk=$rightamt/1000;


$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamtpv=$leftamt_rank;

}else{

   $leftamtpv=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamtpv=$rightamt_rank;

}else{

   $rightamtpv=0; 
    
}

$uid=$userid;

$strong_leg=0;

$weaker_leg=0;

  if($leftamtpv <= $rightamtpv){

    $strong_leg  = $rightamtpv;

    $weaker_leg  = $leftamtpv;

  }else{

    $strong_leg  = $leftamtpv;

    $weaker_leg  = $rightamtpv;

  }
  
  
  $smartship_date = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select plan_period_start from user_smartship where user_id='$userid' order by id desc limit 1"));
  
    $gdgdg = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select plan_period_start from user_smartship where user_id='$userid' order by id desc limit 1"));
  
  
?>

<!DOCTYPE html>

<html>

    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">

        

        <?php include("includes/tittle.php");?>

        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />

        <meta content="Coderthemes" name="author" />

        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <!-- C3 charts css -->

        <link href="css/c3.min.css" rel="stylesheet" type="text/css"  />



        <!-- App css -->

        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />

        <link href="css/core.css" rel="stylesheet" type="text/css" />

        <link href="css/components.css" rel="stylesheet" type="text/css" />

        <link href="css/icons.css" rel="stylesheet" type="text/css" />

        <link href="css/pages.css" rel="stylesheet" type="text/css" />

        <link href="css/menu.css" rel="stylesheet" type="text/css" />

        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="https://code.jquery.com/jquery-3.4.1.js"></script>


    <style type="text/css">
    


.welcome h3 {
    text-align: center;
    font-size: 30px;
    position: relative;
    left: 0;
    top: 80px;
    color: #fff;
    background-color: #0385bd;
    padding: 12px 0;
}
   .card-box {
    border-top: none;
    box-shadow: 0 0 30px 0 rgb(0 0 0 / 10%);
    border-radius: 5px;
    height: 115px;
    border: 1px solid #92ddff;
}
    .card-box .font-secondary {
        color: #363636;
    }
    .card-box h4,
    .card-box h2{
        color: #e87600;
    }
    
    .wigdet-two-content h2 span {
        font-size: 9px;
    color: #000;
    text-align: center !important;
}
   
    .card-box h4 span{
        font-size: 15px;
        color:#000;
    }
    .card-box i{
            border-radius: 50%!important;
    }
	.widget-box-two .widget-two-icon{
		color:#fff;
	}
	.corl1{
		background:#23a9de;
	}
	.corl2{
		background:#fff;
	}
	.corl3{
		background:#d3850b;
	}
	.corl4{
		background:#6c5001;
	}
	.corl5{
		background:#049a85;
	}
	.corl6{
		background-color:#fff;
	}
	.corl7{
		background:#949700;
	}
	.corl8{
		background:#c54609;
	}
	.corl9{
		background:#484848;
	}
	.corl10{
		background:#fff;
	}
	.corl11{
		background:#fff;
	}
	.corl12{
		background:#fff;
	}
	.corl13{
		background:#fff;
	}
	.corl14{
		background:#fff;
	}
	.corl16{
	    background:#fff;
	}
	.card-box .font-secondary{
		color:#363636;
	}
	.card-box h4, .card-box h2{
		color:#fff;
	}
	.header-title{
		color:#333;
	}
    #example2 {

             border: 2px solid gray;

             padding: 15px 10px;

             box-shadow: 1px 1px 3px 2px #888888;

       background:#fff;

        }

    .mxb{

      margin-right:30px; 

      font-weight:700; 

      color:#000;

      float:left;

    }

    .mxb.last{

      margin-right:0;

    }
    
    .modal-open .modal {
    overflow-x: hidden;
    overflow-y: auto;
}

        table, th, td {
            border: 1px solid #73c0e3;
            border-collapse: collapse;
            border-top: 1px solid #73c0e3 !important;
            color: #383838;
            background-color: #fff;
            font-size: 16px;
            font-weight: 600;
            text-align: center !important;
        }

.carousel-control.right{
        background-image: linear-gradient(to right,rgba(0,0,0,.0001) 0,rgb(0 0 0 / 24%) 100%);
}
.carousel-control.left{
        background-image: linear-gradient(to left,rgba(0,0,0,.0001) 0,rgb(0 0 0 / 24%) 100%);
}


    </style>
    
    
    <style>
        .unique-modal {
  display: none;
  position: fixed;
  z-index: 99999;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background-color: rgba(0,0,0,0.7);
}

.unique-modal-content {
  background-color: #fefefe;
  margin: 15% auto;
  padding: 20px;
  border: 1px solid #888;
  border-radius:12px;
  width: 30%;
  position:relative;
}

.unique-close {
     color: #fff;
    /* font-size: 28px; */
    font-weight: bold;
    position: absolute;
    right: -11px;
    top: -14px;
    padding: 2px 9px;
    background: #0795d3;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.unique-close:hover,
.unique-close:focus {
  color: black;
  text-decoration: none;
  cursor: pointer;
}

.unique-modal-content p{
   font-size: 15px;
  text-align: center;
  margin-bottom: 30px;
}

.unique-modal-content a{
     padding: 10px 15px;
  background-color: #0795d3;
  color: white;
  font-weight: bold;
}

@media only screen and (max-width:600px){
    .unique-modal-content{
        width:95%;
    }
}

    </style>

    </head>

    <body>
        
        <div id="uniqueModal" class="unique-modal">
  <div class="unique-modal-content">
    <span class="unique-close" id="closeUniqueModalBtn">&times;</span>
    <div style="padding:20px 0px">
           <p>We regret to inform you that your Smartship is not setup or inactive. Use the button below to setup your Smartship and enjoy full access to grow your business and improve your life.</p>
    <div style="text-align:center">
        <a href="create-smartship.php">Renew Now</a>
    </div>
    </div >
 
    
  </div>
</div>

   <script>
 document.addEventListener("DOMContentLoaded", function () {
  const closeUniqueModalBtn = document.getElementById("closeUniqueModalBtn");
  const uniqueModal = document.getElementById("uniqueModal");
  
  var sdsf = <?php echo $gdgdg ?>
  

   if(sdsf == 0){
       uniqueModal.style.display = "block";
   }
    
 
  closeUniqueModalBtn.addEventListener("click", function () {
    uniqueModal.style.display = "none";
  });

  window.addEventListener("click", function (event) {
    if (event.target === uniqueModal) {
      uniqueModal.style.display = "none";
    }
  });

  window.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && uniqueModal.style.display === "block") {
      uniqueModal.style.display = "none";
    }
  });
});


    </script>

        <!-- Begin page -->

        <div id="wrapper">



            <!-- Top Bar Start -->

              <?php  include("includes/topbar.php"); ?>



            <!-- Top Bar End -->

            <!-- ========== Left Sidebar Start ========== -->

           <?php  include("includes/sidebar.php"); ?>

            <!-- Left Sidebar End -->

<?php 

$countr=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1"));

$derfg=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1")); 

    if($countr>0){

?>

    <!--<script type="text/javascript">

        $(document).ready(function(){

            $('#myModal33').modal('show');

        });

    </script>-->

<?php } ?>

            <!-- Modal -->

<div class="modal fade" id="myModal33" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">

  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header">

        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>

        <h4 class="modal-title" id="myModalLabel">Official Announcement</h4>

      </div>

      <div class="modal-body">

        <p><?php echo $derfg['description'];?></p>

      </div>

      <div class="modal-footer">

        <button type="button" class="btn btn-primary" style="margin-bottom:0;" data-dismiss="modal">Close</button>

      </div>

    </div>

  </div>

</div>

 <?php 
$dataq1=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from id_proof_list where user_id='$userid'"));
$dataq2=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from pancard_proof_list where user_id='$userid'"));
$dataq3=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select id from bank_statement_proof_list where user_id='$userid'"));
                                
if($dataq1==0 || $dataq2==0 || $dataq3==0){?>
    <script type="text/javascript">
    
            $(document).ready(function(){
    
                $('#popupmodal3').modal('hide');
    
            });
    </script>
<?php } ?>


 <?php  
   if($repurchase==0 && $rank>=4){?>
    <script type="text/javascript">
    
            $(document).ready(function(){
    
                $('#popupmodal32').modal('show');
    
            });
    </script>
<?php } ?>

<div class="modal fade" id="popupmodal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">

  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header">

        <button type="button" class="close closeModal"  data-toggle="modal" data-target="#popupmodal4" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>

        <h4 class="modal-title" id="myModalLabel">KYC NOTIFICATION</h4>

      </div>

      <div class="modal-body">
            <p>PLEASE UPLOAD YOUR KYC DETAILS.</p>
      </div>

      <div class="modal-footer">
        <a href="kyc_status.php" class="btn btn-primary" style="float: left;">Lets Upload</a>
          <a href="" class="btn btn-primary closeModal" style="float: right;" data-toggle="modal" data-target="#popupmodal4"  data-dismiss="modal" aria-label="Close">Skip</a>
    
      <!--  <button type="button" class="btn btn-primary" style="margin-bottom:0;" data-dismiss="modal">Close</button>-->

      </div>

    </div>

  </div>

</div>



            <!-- ============================================================== -->

            <!-- Start right Content here -->

            <!-- ============================================================== -->

            <div class="content-page">

                <!-- Start content -->

                <div class="content">

                    <div class="container">

                           <div class="row">

                        <div class="col-md-12 col-sm-12 col-xs-12">

                            <div class="page-title-box">


                                           <!--  <h4 class="page-title">Dashboard ( Username : <?php echo $f['username'];?>, User Id : <?php echo $f['user_id'];?>, Name : <?php echo $f['full_name'];?>)</h4><br> -->
                                            
                                            <!-- <h4 class="page-title">Dashboard </h4><br> -->
                                        <center> </center> 

                                       

                                     <!--   <div class="col-md-6 col-sm-6">

                                            <ol class="breadcrumb p-0 m-0">
                                                
                                                <li>

                                                    <a href="#" style="color:#000;font-size: 15px;font-weight: bold;">My Account Status : <?php 

                                              
                                                    if($f['user_rank_name']=='Free User')

                                                    {

                                                       echo "Free User";
                                                    }

                                                    else
                                                    {

                                                      echo $f['user_rank_name'];
                                                 
                                                    }
                                                    
                                                    
                                                    ?>
                                                    </a>

                                                </li>

                                                <li>

                                                    <a href="#" style="color:#000;font-size: 15px;font-weight: bold;">My Rank : <?php 

                                              
                                                    if($f['rank_name']=='Free User' || $f['rank_name']=='')

                                                    {

                                                       echo " ";
                                                    }

                                                    else
                                                    {

                                                      echo $f['rank_name'];
                                                 
                                                    }
                                                    
                                                    
                                                    ?>
                                                    </a>

                                                </li></br>
                               

                                            </ol>

                                        </div>-->

                                    
                                   <!-- <div class="clearfix"></div>-->

                                </div>

              </div>

            </div>
            
                                <!--details-->
                                    <div class="row">
                                    <div class="ccol-sm-6 col-md-6 col-lg-6 col-6">
                                            <!--<div class="welcome">-->
                                            <!--    <img class="img-responsive" src="images/welcome.png" />-->
                                            <!--    <h4>WELCOME JEANNINE TO KALLINAN 7CONTINENTS </h4>-->
                                            <!--</div>-->
                                            <div class="welcome">
                                                <div id="myCarousel" class="carousel slide" data-ride="carousel">
                                                    <!-- Indicators -->
                                                    <ol class="carousel-indicators">
                                                      <li data-target="#myCarousel" data-slide-to="0" class="active"></li>
                                                      <li data-target="#myCarousel" data-slide-to="1" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="2" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="3" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="4" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="5" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="6" class=""></li>
                                                      <li data-target="#myCarousel" data-slide-to="7" class=""></li>
                                                    </ol>
                                                
                                                    <!-- Wrapper for slides -->
                                                    <div class="carousel-inner">
                                                           <?php
                                                           $i=1;
                                                           $slide=mysqli_query($GLOBALS["___mysqli_ston"], "select * from gallery_cont where status='1' order by id desc"); 
                                                           while($slide_data=mysqli_fetch_array($slide)){
                                                           ?>
                                                        <div class="item <?php if($i=='1'){echo'active';}else{echo'';}?>">
                                                            <img src="<?php echo'../assets/img/gallery/'.$slide_data['imglink'];?>" alt="abc" style="width:600px; height:250px; object-fit:contain;">
                                                        </div>
                                                     <?php $i++;} ?>
                                                    </div>
                                                
                                                    <!-- Left and right controls -->
                                                    <a class="left carousel-control" href="#myCarousel" data-slide="prev">
                                                      <span class="glyphicon glyphicon-chevron-left"></span>
                                                      <span class="sr-only">Previous</span>
                                                    </a>
                                                    <a class="right carousel-control" href="#myCarousel" data-slide="next">
                                                      <span class="glyphicon glyphicon-chevron-right"></span>
                                                      <span class="sr-only">Next</span>
                                                    </a>
                                                  </div>
                                            </div>
                                            
                                        </div>
                                         <div class="col-sm-6 col-md-6 col-lg-6 col-6">
                                             <div class="topBanner">
                                                <center> 
                                                <?php
                                                if($f['image']){ ?>
                                                    <img src="images/<?= $f['image'] ?>" alt="" class="thumb-lg img-circle">
                                               <?php }else{ ?>
                                                   <img src="images/avatar_04.png" alt="" class="thumb-lg img-circle">
                                               <?php }
                                                ?>
                                                
                                                
                                                </center>
                                                <div class="mobileInfo" style="
                                                    display: flex;
                                                    justify-content: space-between;
                                                    align-items: flex-start;
                                                    width: 100%;
                                                ">
                                                    <div>
                                                       <p style="text-align: left; line-height: 29px; margin-top: 10px;"><span>Name: <?php echo ucwords(strtolower($f['first_name'])); ?></span>  <br>
                                                         <span>Mobile No.: <?php echo $f['telephone']; ?></span><br>
                                                         <span>Sponsor ID: <?php echo $f['ref_id']; ?></span><br>
                                                       <!--  <span>Parent ID: <?php echo $f['nom_id']; ?></span><br>-->
                                                         <span>Logid Registered on: <?php echo $f['registration_date']; ?></span><br>
                                                       <!--  <span>Present Level : <?php if($f['level_name']==''){ echo "Fresher";}else{ echo $f['level_name'];} ?></span>-->
                                                      <!--   <span>My Self PV : <?php if($f['self_repurchase']>0){ echo $f['self_repurchase'];}else{ echo "0";}?></span>-->
                                                         </p>
                                                    </div>
                                                    
                                                    <?php
                                                      $parent_name=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name from user_registration where user_id='".$f['nom_id']."'")); 
                                                      $sponsor_name=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name from user_registration where user_id='".$f['ref_id']."'")); 
                                                      $last_purchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select payment_date from amount_detail where user_id='".$f['user_id']."' ORDER BY am_id DESC limit 1")); 
                                                      ?>
                                                    <div>
                                                       <p style="text-align: left; line-height: 29px; margin-top: 10px;"><span>Logid: <?php echo ucwords(strtolower($f['first_name'])); ?></span>  <br>
                                                         <span>Email ID: <?php echo $f['email']; ?></span><br>
                                                         <span>Sponsor ID Name: <?php echo $sponsor_name['first_name']; ?></span><br>
                                                          <span>Smartship Minimum PV : <?php if($f['req_pb']>0){ echo $f['req_pb'];}else{ echo "0";}?></span>
                                                       <!--  <span>Parent ID Name: <?php echo $parent_name['first_name']; ?></span><br>-->
                                                         <!--<span>Last Purchase Date: <?php echo $last_purchase['payment_date']; ?></span><br>-->
                                                    <!-- <span>Rank Slab : <?php if($f['rank_slab']>=1){ echo $f['rank_slab'].'%';}else{ echo 'N/A';} ?></span>-->
                                                     <br>
                                                     
                                                    
                                                    <!--  <span>My Self PV : <?php if($f['self_repurchase']>0){ echo $f['self_repurchase'];}else{ echo "0";}?></span> <br>-->
                                                     
                                                         </p>
                                                    </div>
                                                </div>
                                             </div>
                                        </div>
                                        <!--<div class="col-md-4">-->
                                        <!--    <div class="welcome">-->
                                        <!--        <h3 id="demo"></p>-->
                                        <!--    </div>-->
                                        <!--</div>-->
                                    </div>
                                
      <br>

<?php 

$previous_weeks1 = strtotime("-1 week +1 day");



$start_weeks1 = strtotime("last sunday midnight",$previous_weeks1);

$end_weeks1 = strtotime("next saturday",$start_weeks1);



$start_weeks1 = date("Y-m-d",$start_weeks1);

$end_weeks1 = date("Y-m-d",$end_weeks1);

$d = strtotime("today");

$start_week = strtotime("last sunday midnight",$d);

$end_week = strtotime("next saturday",$d);

$start = date("Y-m-d",$start_week); //First Day of Week

$end = date("Y-m-d",$end_week);  // Last day of week

$last_date = date('Y-m-d', strtotime('-1 Day')); // Last day date

// Code for display total Binary income //

$binary_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Binary Income' and status=1"));
$personal_sales=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Fast Start Income' and status=1"));

// Code for display total downline member //

$total_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid'"));

$total_referral=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='$userid' and first_buy_status=1"));

$total_referral1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from user_registration where ref_id='$userid' and first_buy_status=0"));

// Code for display total left downline member //

$total_left_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid' and group_type='1'"));

// Code for display total right downline member //

$total_right_downline=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where income_id='$userid' and group_type='2'"));

$level_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Fast Mentorship Bonus' and status=1"));

$binary_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge from credit_debit where user_id='$userid' and ttype='Binary Bonus' and status=1"));

$tot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='$userid' and position='left' and description='Carry Forward BV' and status='0'"));

$tot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history where income_id='$userid' and position='right' and description='Carry Forward BV' and status='0'"));

//$tot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='$userid' and position='left' and status='0'"));

//$tot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history where income_id='$userid' and position='right' and status='0'"));

$reptot_lcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as lcf from manage_bv_history where income_id='$userid' and position='left'  and status='0'"));

$reptot_rcf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pair) as rcf from manage_bv_history where income_id='$userid' and position='right' and status='0'"));

 $total_associate_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and user_rank_name!='Free User'"));

 $total_associate_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and user_rank_name!='Free User'")); 

 $total_associate_left1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and user_rank_name='Free User'"));

 $total_associate_right1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and user_rank_name='Free User'")); 

 // inactive

$lad=date('Y-m-d',strtotime($tod.'-15 days'));

$lst_retailers_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'left') and first_buy_status=0"));

 $lst_retailers_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '$userid' AND leg = 'right') and (first_buy_status=0 || first_buy_status='')")); 

 //  this code is total bonus income //

$total_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total_amt from closing_credit_debit where user_id='$userid'"));

$date = new DateTime('now');

$date->modify('last day of this month');

$lastdate= $date->format('Y-m-d');

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='left' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

$querys2_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrytamount from manage_bv_history1 where income_id='$userid' and description!='Next Pair Forwarded' and position='right' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));

$rytamt_rank=$querys2_rank['totalrytamount'];

$totall_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Binary Income' || ttype='Fast Start Income' || ttype='Fast Mentorship Bonus' || ttype='Unilevel Bonus' || ttype='Unilevel Leadership Match Bonus' || ttype='Rank Achievement Bonus' || ttype='Retail Bonus' || ttype='Global Pool Income' || ttype='Global Leadership Bonus' ) and status=1"));

$tot_lcf_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as lcf from manage_bv_history where income_id='$userid' and position='left' and description='Carry Forward BV'  and status='0'"));
$tot_rcf_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as rcf from manage_bv_history where income_id='$userid' and position='right' and description='Carry Forward BV' and status='0'"));

$currentMonthStartDate = date('Y-m-01');
$currentMonthEndDate = date('Y-m-t');

$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Lost BV' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' and purchase_type=0"));

$leftamt_bv=$querys1['totalleftamount'];

if ($leftamt_bv>0) {

   $leftamt_bv=$leftamt_bv;

}else{

   $leftamt_bv=0; 

}

$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Lost BV' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate' and purchase_type=0"));

$rightamt_bv=$querys12['totalrightamount'];

if ($rightamt_bv>0) {

   $rightamt_bv=$rightamt_bv;

}else{

   $rightamt_bv=0; 

}


?>

          <div id="app"></div>

     
          <div class="row">

            <div class="col-md-12 no-right-padding">

                   <!--    <div class="desc" style="background: url(images/timer.jpg) 0% 85%;;padding: 10px 20px; font-size: 19px;color: #fff;border-radius: 3px;font-weight: initial;margin-bottom: 11px;text-align: center;">

                      <h2 style="color: #fff; padding-bottom: 14px;font-size: 17px;border-bottom: 1px solid #efefef;text-align: center;letter-spacing: 2px;">Next Re-Order Time</h2>

             <?php

                                   $date = date('Y-m-d');

       

             ?>

                      <center><h1 style="color: #fff; font-family: 'Bree Serif', serif !important;" id="demo"></h1></center>

                      <script>

                                    var countDownDate = new Date("<?php echo date("Y-m-d H:i:s", strtotime($lastdate));?>").getTime();

                                    var x = setInterval(function() {

                                    var now = new Date().getTime();

                                    var distance = countDownDate-now;

                                    var days = Math.floor(distance / (1000 * 60 * 60 * 24));

                                    var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

                                    var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));

                                    var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                                    document.getElementById("demo").innerHTML = days + "d " + hours + "h " + minutes + "m " + seconds + "s ";

                                    if (distance < 0) {

                                                clearInterval(x);

                                                document.getElementById("demo").innerHTML = "EXPIRED";

                                            }

                            }, 1000);

                  </script>

 </div>  --> 

                  </section>

                       </div></div>
             
          
            <div class="row">
                <div class="heading-title">
                  <h2>Business Summary</h2>
                    <div class="col-lg-12 col-md-12 business-summary">
                        <div class="row">
                                    <div class="col-lg-4 col-md-4 ">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Smartship Active Status</p>

                                         <h2 class="text-center"><span data-plugin=""><?php if($f['autoship_status']=='1'){ echo "Active";}else{ echo "Inactive";}?><span></h2>

                                        </div>
                                    </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4 ">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Personal PV</p>

                                        <h2 class="text-center"> <span data-plugin="counterup"><?php if($f['self_repurchase']>0){ echo $f['self_repurchase'];}else{ echo "0";}?></span></h2>

                                    </div>

                                </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4 ">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                      
                                        <h2 class="text-center"> <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Smartship Date</p><span data-plugin=""><?php if($smartship_date['plan_period_start']!=''){ echo 'Expiry Date '.date('d-m-Y', strtotime($smartship_date['plan_period_start']. ' +28 days'));}else{ echo "";}?><span><br>
                                         <?php if($smartship_date['plan_period_start']!=''){ ?>
                                        <span id="demo"></span>
                                        <?php } ?>
                                        </h2>
                                    </div>

                                </div>
                               </div>
                            </div>
                         
                    </div>
                </div> 
                 <div class="heading-title-2">
                  <h2>Volume Summary</h2>
                    <div class="col-lg-12 col-md-12 business-summary">
                        <div class="row">
                             <?php 
                            
                             $direct_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name!='Free User' and binary_pos='left'"));
                            
                            $direct_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name!='Free User' and binary_pos='right'"));
                            
                            ?>
                            
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Active Direct</p>

                                        <h2 class="text-center"><span>[Left: <?php echo $direct_left; ?> : Right: <?php echo $direct_right; ?>]</span></h2>

                                        </div>
                                    </div>
                                    </div>
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->
                         <?php 
                            $direct_left_active=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name='Free User' and binary_pos='left'"));
                            
                            $direct_right_inactive=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name='Free User' and binary_pos='right'"));
                            
                            ?>
                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Inactive Direct</p>

                                        <h2 class="text-center"><span> [Left: <?php echo $direct_left_active; ?> : Right: <?php echo $direct_right_inactive; ?>]</span></h2>

                                    </div>

                                </div>
                                    </div>
                                    
                                <?php 
                            
                             $direct_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name!='Free User' and binary_pos='left'"));
                            
                            $direct_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name!='Free User' and binary_pos='right'"));
                            
                            ?>
                            
                                   <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Active Team</p>

                                        <h2 class="text-center"><span>[Left: <?php echo $total_associate_left; ?> : Right: <?php echo $total_associate_right; ?>]</span></h2>

                                    </div>

                                </div>
                               </div>
                               
                               
                               
                               <?php 
                            
                             $direct_left_active=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name='Free User' and binary_pos='left'"));
                            
                            $direct_right_inactive=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' and user_rank_name='Free User' and binary_pos='right'"));
                            
                            ?>
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics"> Inactive Team</p>

 <h2 class="text-center"><span>  [Left: <?php echo $total_associate_left1; ?> : Right: <?php echo $total_associate_right1; ?>]</span></h2>
                                        </div>
                                    </div>
                                    </div>
                                    
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                      

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Lifetime Total PV</p>

                                        <h2 class="text-center"><span>[Left: <?php echo $leftamt; ?> : Right: <?php echo $rightamt; ?>]</span></h2>

                                    </div>

                                </div>
                               </div>
                               
                               
                                <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Carry Forward PV</p>

                                       

 <h2 class="text-center"><span>[Left: <?php 

if ($tot_lcf['lcf']=='' ) {

 echo "0";

}else{

 echo $tot_lcf['lcf'];

}

  ?> : Right: <?php 


if ($tot_rcf['rcf']=='') {

 echo "0";

}else{

 echo $tot_rcf['rcf'];

}

  ?>]</span></h2>
                                    </div>

                                </div>
                               </div>
                               
                               
                                  
                                            <?php
                  $new_matching   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$userid' and description!='Carry Forward BV' and position='left'"));
                  $new_matching_left  = $new_matching['totalleftamount'];
                  
                  if($new_matching_left>0){
                      $new_matching_left=$new_matching_left;
                  }else{
                      $new_matching_left=0;
                  }
                
                  $new_matching1   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$userid' and description!='Carry Forward BV' and position='right'"));
                  $new_matching_right   = $new_matching1['totalrightamount'];
                  
                  if($new_matching_right>0){
                      $new_matching_right=$new_matching_right;
                  }else{
                      $new_matching_right=0;
                  }
  
                ?>
                                   <div class="col-lg-3 col-md-3">
                                    <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                      

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Current Weekly PV</p>

 <h2 class="text-center"><span> [Left: <?php echo $new_matching_left; ?> : Right: <?php echo $new_matching_right; ?>]</span></h2>

                                    </div>

                                </div>
                               </div>
                                     
                  <?php
                  $new_matching   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$userid'  and position='left'"));
                  $new_matching_left1 = $new_matching['totalleftamount'];
                  
                  if($new_matching_left1>0){
                      $new_matching_left1=$new_matching_left1;
                  }else{
                      $new_matching_left1=0;
                  }
                
                  $new_matching1   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$userid'  and position='right'"));
                  $new_matching_right1   = $new_matching1['totalrightamount'];
                  
                  if($new_matching_right1>0){
                      $new_matching_right1=$new_matching_right1;
                  }else{
                      $new_matching_right1=0;
                  }
  
                ?>              
                               
                                <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Current Binary<br> Matching PV</p>

                                    <h2 class="text-center"><span> [Left: <?php echo $new_matching_left1; ?> : Right: <?php echo $new_matching_right1; ?>]</span></h2>

                                    </div>

                                </div>
                               </div>            
                                                             <?php
            $querys1_new=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as lcf from manage_bv_history where income_id='$userid' and  position='left' and description!='Carry Forward BV'  and status='0'"));

$tot_lcf_bv1=$querys1_new['lcf'];

if ($tot_lcf_bv1>0) {

   $tot_lcf_bv1=$tot_lcf_bv1;

}else{

   $tot_lcf_bv1=0; 

}

$querys12_new=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(bv) as rcf from manage_bv_history where income_id='$userid' and position='right' and description!='Carry Forward BV'  and status='0'"));

$tot_rcf_bv1=$querys12_new['rcf'];

if ($tot_rcf_bv1>0) {

   $tot_rcf_bv1=$tot_rcf_bv1;

}else{

   $tot_rcf_bv1=0; 

}

            ?>                                    <?php

         $grand_sv=0;
                      $grand_rsv=0;
          $level=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `matrix_downline` WHERE income_id='$userid' ORDER BY level ASC");
          while($levels=mysqli_fetch_array($level))
          {
               $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$levels['down_id']."'"));
               
                if($data1['self_repurchase']>0){$self_rsv=$data1['self_repurchase']; }else{$self_rsv=0;}
                             
                             if($data1['self_repurchase']>0){$self_svss=$data1['self_repurchase']; }else{$self_svss=0;}
                            
                          //  echo ($self_svss).'/'.($self_rsv);
                            
                            $grand_sv=$grand_sv+$self_svss;
                            
                            $grand_rsv=$grand_rsv+$self_rsv;
          }
            ?>   
                     
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Lifetime Unilevel PV</p>

 <h2 class="text-center"><span><?php echo $grand_sv;?></span></h2>

                                    </div>

                                </div>
                                    </div>
            <?php
$this_week_start = date('l - Y-m-d', strtotime("monday this week"));
//echo $this_week_start;
$this_week_last = date('l - Y-m-d', strtotime("sunday this week"));
//echo $this_week_last;
            
         $grand_svs=0;
          $level=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `matrix_downline` WHERE income_id='$userid' ORDER BY level ASC");
          while($levels=mysqli_fetch_array($level))
          {
               $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$levels['down_id']."' and activation_date>='$this_week_start' and activation_date<='$this_week_last' "));
               
                if($data1['self_repurchase']>0){$self_rsv=$data1['self_repurchase']; }else{$self_rsv=0;}
                             
                             if($data1['self_repurchase']>0){$self_svss=$data1['self_repurchase']; }else{$self_svss=0;}
                            
                            $grand_svs=$grand_svs+$self_svss;
          
          }
          
          $cur_wek_unil=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level  from manage_bv_history_direct where income_id='$userid' and status=0 "));
$cur_week_ulvl = $cur_wek_unil['asasas'];
          ?>   
                                
                                    <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                      

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Current Weekly Unilevel PV</p>

 <h2 class="text-center"><span> <?php echo $cur_week_ulvl;?></h2>

                                    </div>

                                </div>
                               </div>
             
                               
                               
                               
                               
                                                             <?php
//RBV
$querys1_rbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Lost BV' and description!='Carry Forword PV Edit By Admin'"));

$leftamt_rank_rbv=$querys1_rbv['totalleftamount'];

if ($leftamt_rank_rbv>0) {

   $leftamt_rbv=$leftamt_rank_rbv;

}else{

   $leftamt_rbv=0; 

}

$querys12_rbv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Lost BV' and description!='Carry Forword PV Edit By Admin'"));

$rightamt_rank_rbv=$querys12_rbv['totalrightamount'];

if ($rightamt_rank_rbv>0) {

   $rightamt_rbv=$rightamt_rank_rbv;

}else{

   $rightamt_rbv=0; 

}

//RBV Close

?>
                                   <!--  <div class="col-lg-3 col-md-3">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                 

                                    <div class="wigdet-two-content">

                                      

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Total BV</p>

                                       <h2 class="text-center"><span>[Left: <?php echo $leftamt_rbv; ?> : Right: <?php echo $rightamt_rbv; ?>]</span></h2>

                                    </div>
-->
                                </div>
                               </div>
                            </div>
                         
                    </div>
                </div> 
                <div class="heading-title-3">
                  <h2>Ranking Summary</h2>
                    <div class="col-lg-12 col-md-12 business-summary">
                        <div class="row">
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">My Current Paid Rank</p>

                                       <h2 style="font-size: 15px;text-align: center !important;"><span>

<?php   
//echo "select * from rank_achiever where user_id='$userid' and status=0 order by reward_id desc";
$rank_current=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='$userid' and status=0 order by reward_id desc"));

      $rankid=  $rank_current['reward_id'];                                 
if ($rank_current['reward']!='') { ?>
    <?php echo $rank_current['reward']; ?>
<?php  }else{ 
    if ($f['user_rank_name']=='Free User') {
      echo "Free User";
    }else{
         echo "Brand Partner";
    }

 } ?> <br>
<?php  
    
  $queryspvd   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(self_repurchase) as total_pv from user_registration where user_id='$userid' and `rank`>0"));
      $queryspv=$queryspvd['total_pv'];
      
     
if ($rankid==1) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
          $capping=250;  
           
     }elseif($rankid==2) {
         
    if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
          $capping=1000;  
           
     }elseif ($rankid==3) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=1500;
           
     }elseif ($rankid==4) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=2000;
           
     }elseif ($rankid==5) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=3000;
           
     }elseif ($rankid==6) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=4000;
           
     }elseif ($rankid==7) {
       
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=6000;
           
     }elseif ($rankid==8) {
      if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=8000;
           
     }elseif ($rankid==9) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=12500;
           
     }elseif ($rankid==10) {
     if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=25000;
           
     }elseif ($rankid==11) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==12) {
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==13) {
         if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==14) {
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
     }else{
          $per=0;
           $capping='0';
           
     }
   
   
    ?>
    My  Capping: <?php if($capping=='Unlimited'){
        echo "Unlimited";
        
    }else{
    
    if($capping>0){ echo $capping;}else{ echo"0";} 
    
    } ?> USD<br>
    
        My  Binary %: <?php  if($per>0){ echo $per;}else{ echo"0";}?>
                                    </span></h2>

                                        </div>
                                    </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Last Week</p>

                                       <h2 class="text-center"><span><?php     $rank_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='$userid' and status=1 and week(date) = week(now())-1 order by reward_id desc"));

                                             
if ($rank_last['reward']!='') { ?>
    <?php echo $rank_last['reward']; ?>
<?php  }else{ 
echo "N/A";
 } ?></span></h2>

                                    </div>

                                </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Life Time Rank</p>
<h2 class="text-center"><span><?php     $rank_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='$userid'  order by reward_id desc"));

                                             
if ($rank_last['reward']!='') { ?>
    <?php echo $rank_last['reward']; ?>
<?php  }else{ 
echo "N/A";
 } ?> </span></h2>
                                    </div>

                                </div>
                               </div>
                                   <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                  <?php 
                  
                    $querys1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where  income_id='$userid' and position='left' "));
  $leftamt1  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where  income_id='$userid' and position='right'"));
  $rightamt1   = $querys12['totalrightamount'];
  
  if($leftamt1 <= $rightamt1){
    $lesser_bv  = $leftamt1;
    $carry    = $rightamt1-$leftamt1;
    $pos    = 'right';
  }else{
    $lesser_bv  = $rightamt1;
    $carry    = $leftamt1-$rightamt1;
    $pos    = 'left';
  }
	
 $weaker_leg1 = $lesser_bv;
                  ?>                    

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Lifetime LTV</p>

                                        <h2 class="text-center"> <span data-plugin="counterup"><?php echo $weaker_leg1; ?></span></h2>

                                    </div>

                                </div>
                               </div>
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">
<?php 
/*$grand_businss_sv=0;
$downdowninvest_sv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select sum(pb) as downbv from lifejacket_subscription where user_id IN (Select down_id from matrix_downline where income_id='$userid' order by id asc)"));
        $downdowninv_sv = $downdowninvest_sv['downbv'];
         $grand_businss_sv+=$downdowninv_sv;*/


$grand_sv=0;
                      $grand_rsv=0;
          $level=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `matrix_downline` WHERE income_id='$userid' ORDER BY level ASC");
          while($levels=mysqli_fetch_array($level))
          {
               $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$levels['down_id']."'"));
               
                if($data1['self_repurchase']>0){$self_rsv=$data1['self_repurchase']; }else{$self_rsv=0;}
                             
                             if($data1['self_repurchase']>0){$self_svss=$data1['self_repurchase']; }else{$self_svss=0;}
                            
                          //  echo ($self_svss).'/'.($self_rsv);
                            
                            $grand_sv=$grand_sv+$self_svss;
                            
                            $grand_rsv=$grand_rsv+$self_rsv;
          }

?>
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Lifetime STV </p>

<h2 class="text-center"> <span data-plugin="counterup"><?php echo $grand_sv; ?></span></h2></span></h2>

                                        </div>
                                    </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow" style="padding-top:0px;">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics"><a href='direct-sponsor-member-report.php'>Top 5-Max STV Legs</a></p>

 <h2 style="font-size: 12px;text-align: center !important;"><span>
<?php     $activation1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 0,1"));
$activation2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 1,1"));

$activation3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 2,1"));
                  
                  $activation4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 3,1"));
                  
                  $activation5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 4,1"));
                                             
if ($activation1['user_id']!='') { ?>
     [User ID: <?php echo $activation1['user_id']; ?>-<?php echo $activation1['username']; ?> : Lifetime Total PV: <?php echo $activation1['direct_bv_ds']; ?>]
<?php  }else{ 
echo "[ N/A ]";
 } ?> <br>

 <?php  if ($activation2['user_id']!='') { ?>
          [User ID: <?php echo $activation2['user_id']; ?>-<?php echo $activation2['username']; ?> : Lifetime Total PV: <?php echo $activation2['direct_bv_ds']; ?>]
<?php  }else{ 
echo "[ N/A ]";
 } ?><br>
 
 <?php  if ($activation3['user_id']!='') { ?>
          [User ID: <?php echo $activation3['user_id']; ?>-<?php echo $activation3['username']; ?> : Lifetime Total PV: <?php echo $activation3['direct_bv_ds']; ?>]
<?php  }else{ 
echo "[ N/A ]";
 } ?>
 
  <?php  if ($activation4['user_id']!='') { ?>
          [User ID: <?php echo $activation4['user_id']; ?>-<?php echo $activation4['username']; ?> : Lifetime Total PV: <?php echo $activation4['direct_bv_ds']; ?>]
<?php  }else{ 
echo "[ N/A ]";
 } ?>
 
  <?php  if ($activation5['user_id']!='') { ?>
          [User ID: <?php echo $activation5['user_id']; ?>-<?php echo $activation5['username']; ?> : Lifetime Total PV: <?php echo $activation5['direct_bv_ds']; ?>]
<?php  }else{ 
echo "[ N/A ]";
 } ?>
 
 
 
 </span></h2>
                                    </div>

                                </div>
                                    </div>
                                       <?php 
                  
                    $querys1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$userid' and position='left' "));
  $leftamt1  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$userid' and position='right'"));
  $rightamt1   = $querys12['totalrightamount'];
  
  if($leftamt1 <= $rightamt1){
    $lesser_bv  = $leftamt1;
    $carry    = $rightamt1-$leftamt1;
    $pos    = 'right';
  }else{
    $lesser_bv  = $rightamt1;
    $carry    = $leftamt1-$rightamt1;
    $pos    = 'left';
  }
	
 $weaker_leg = $lesser_bv;
                  ?>         
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Current LTV</p>

                                        <h2 class="text-center"><span><?php echo $weaker_leg;?></span></h2>

                                    </div>

                                </div>
                               </div>
                                           <?php
$this_week_start = date('l - Y-m-d', strtotime("monday this week"));
//echo $this_week_start;
$this_week_last = date('l - Y-m-d', strtotime("sunday this week"));
//echo $this_week_last;

$cur_wek_unil=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level  from manage_bv_history_direct where income_id='$userid' and status=0 "));
$cur_week_ulvl = $cur_wek_unil['asasas'];
        ?> 
                 
                               <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                   <!-- <i class="mdi mdi-currency-inr widget-two-icon"></i>-->

                                    <div class="wigdet-two-content">

                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">Current STV</p>

                                        <h2 class="text-center"><span><?php echo $cur_week_ulvl;?></span></h2>

                                    </div>

                                </div>
                               </div>
                                    
                                    <div class="col-lg-4 col-md-4">
                                        <div class="card-box widget-box-two widget-two-custom bg-yellow">

                                        <div class="wigdet-two-content">
<?php 
$reward_id=$f['rank'];
if($reward_id==10){ 
$rank_name='1';
}else if($reward_id==11){ 
$rank_name='2';
}else if($reward_id==12){ 
$rank_name='4';
}else if($reward_id==13){ 
$rank_name='6';
}else if($reward_id==14){ 
$rank_name='10';  
}else{ 
$rank_name='0';
}
  
?>
                                          <p class="m-0 font-bold font-secondary text-overflow" title="Statistics">This Week Shares </p>

                                <h2 class="text-center"> <span data-plugin="counterup"><?php echo $rank_name; ?></span></h2></span></h2>

                                        </div>
                                    </div>
                                    </div>
                            </div>
                         
                    </div>
                </div> 
                <div class="heading-title-4 summary-section">
                
                    <!--<div class="col-lg-12 col-md-12 business-summary">-->
                        <div class="row">
                            
                            <!--current week table-->
                                    <div class="col-lg-7 col-md-7">
                                        <div class="current-week">
                                          <h2>Current Week Earning Summary</h2>
                                          <div class ="table-responsive">
                                            <table class ="table" style="width:100%">
      
                                             <tbody>
                                                <tr>
                                                <td rowspan="5" class="totle-income">Total Income 
                                                <br>
                                        <h2 class="top-head"><span><i class=""></i></span> <span data-plugin=""> <?php if($totall_earning['total66']=='' || $totall_earning['total66']==0) { echo '0.00'; } else  { echo CURRENCY.' '.number_format($totall_earning['total66']+$totall_earning['ad_charge']+$totall_earning['tds_charge'],2); } ?></span></h2>
                                                </td>
                                                
                                              </tr>
<?php $leadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Retail Bonus' and status=1"));
?>
                                                <td>Retail Profit 
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning_self['total5']=='' || $leadership_earning_self['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning_self['total5']+$leadership_earning_self['ad_charge']+$leadership_earning_self['tds_charge'],2); } ?></h4>
                                                </td>
                                                <td>Fast Start
                                                <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($personal_sales['total5']=='' || $personal_sales['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($personal_sales['total5']+$personal_sales['ad_charge']+$personal_sales['tds_charge'],2); } ?></h4>
                                                </td>
                                                <td>Fast Mentorship
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;">
                                                <?php if($level_income['total5']=='' || $level_income['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($level_income['total5']+$level_income['ad_charge']+$level_income['tds_charge'],2); } ?></h4>
                                                </td>
                                              </tr>
                                               <?php
                
                $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Unilevel Bonus' and status=1"));

                ?>
                                              <tr>
                                                  
                                     <?php
                  $new_matching   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$userid'  and position='left'"));
                  $new_matching_left1 = $new_matching['totalleftamount'];
                  
                  if($new_matching_left1>0){
                      $new_matching_left1=$new_matching_left1;
                  }else{
                      $new_matching_left1=0;
                  }
                
                  $new_matching1   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$userid'  and position='right'"));
                  $new_matching_right1   = $new_matching1['totalrightamount'];
                  
                  if($new_matching_right1>0){
                      $new_matching_right1=$new_matching_right1;
                  }else{
                      $new_matching_right1=0;
                  }
  
  if($new_matching_left1 <= $new_matching_right1){
    $lesser_bv  = $new_matching_left1;
  }else{
    $lesser_bv  = $new_matching_right1;
  }
                ?>                     
                                                  
                                               
                                                <td>Infinity Binary
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;">
                                                 Actual Binary :
                                                <?php if($binary_earning['total5']=='' || $binary_earning['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($binary_earning['total5']+$binary_earning['ad_charge']+$binary_earning['tds_charge'],2); } ?>
                                              <br>
                                              Potential Binary : <?php if($lesser_bv!='' || $binary_earning['total5']!=0){echo number_format($lesser_bv*$per/100,2);}else{echo '0.00';} ?>
                                               </h4>
                                                
                                                
                                                </td>
                                                <td>Unilevel Team
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning['total5']=='' || $leadership_earning['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning['total5']+$leadership_earning['ad_charge']+$leadership_earning['tds_charge'],2); } ?></h4>
                                                </td>
                                                  <?php
                
                $leadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Unilevel Leadership Match Bonus' and status=1"));

                ?>
                                                <td>Unilevel Matching
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning_self['total5']=='' || $leadership_earning_self['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning_self['total5']+$leadership_earning_self['ad_charge']+$leadership_earning_self['tds_charge'],2); } ?></h4>
                                                </td>
                                              </tr>
                                              
   
                                                <?php
                
                $rank_achiev=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Rank Achievement Bonus' and status=1"));

                ?>
                           
                                              <tr>
                                                <td>Rank Achievement 
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($rank_achiev['total5']=='' || $rank_achiev['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($rank_achiev['total5']+$rank_achiev['ad_charge']+$rank_achiev['tds_charge'],2); } ?></h4>
                                                </td>
                                                  <?php
                
                $global_pool=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Global Pool Income' and status=1"));

                ?><!--
                                                <td>Global Pool
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($global_pool['total5']=='' || $global_pool['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($global_pool['total5']+$global_pool['ad_charge']+$global_pool['tds_charge'],2); } ?></h4>
                                                </td>
-->   
  <?php
                
                $life_style_leader=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Lifestyle Leadership Bonus' and status=1"));

                ?>
                                                <td>Life Style Leadership
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($life_style_leader['total5']=='' || $life_style_leader['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($life_style_leader['total5']+$life_style_leader['ad_charge']+$life_style_leader['tds_charge'],2); } ?></h4>
                                                </td>
<?php
                
                $global_leader=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Global Leadership Bonus' and status=1"));

                ?>
                                                <td> Global Leadership Pool
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($global_leader['total5']=='' || $global_leader['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($global_leader['total5']+$global_leader['ad_charge']+$global_leader['tds_charge'],2); } ?></h4>
                                                </td>
                                              
                                                
                                              </tr>
                                              
                                              
                              <tr>
                                         
             <?php
                
                //$current_wek_unil=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level  from manage_bv_history_direct where income_id='$userid' and status=0 group by level"));

                ?>
                                                <!--<td>Current Week Unilevel
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($current_wek_unil['asasas']=='' || $current_wek_unil['asasas']==0) { echo '0.00'; }

                                               else  { echo number_format($current_wek_unil['asasas'],2); } ?></h4>
                                                </td>-->
                                                
                                                
                                              </tr>
                                              
                                              
                                              
                                             </tbody>
                                          </table>

                                   
                                    </div>
                                    </div>
                            </div>
                        
                        
                        <!--last week earning table-->
                         <div class="col-lg-5 col-md-5" style="margin-top: 50px;">
                             <div class="last-week">
                         <h2>Last Week Earning Summary</h2>
                                          <div class ="table-responsive">
                                            <table class ="table" style="width:100%;">
      
                                             <tbody>
                                                <tr>
                                                <td rowspan="5" class="totle-income">Total Income 
                                                <br>
                                        <h2 class="top-head"><span><i class=""></i></span> <span data-plugin=""> <?php 
                                        
            $cur_wek_unil=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `closing_credit_debit` GROUP by receive_date order by id desc limit 1"));

$this_week_startnew = $cur_wek_unil['receive_date'];                            
                                        
            $totall_earning_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and (ttype='Binary Income' || ttype='Fast Start Income' || ttype='Fast Mentorship Bonus' || ttype='Unilevel Bonus' || ttype='Unilevel Leadership Match Bonus' || ttype='Rank Achievement Bonus' || ttype='Retail Bonus' || ttype='Global Pool Income' || ttype='Global Leadership Bonus' ) and status = '0'  "));
                            
                                        if($totall_earning_last['total66']=='' || $totall_earning_last['total66']==0) { echo '0.00'; } else  { echo CURRENCY.' '.number_format($totall_earning_last['total66']+$totall_earning_last['ad_charge']+$totall_earning_last['tds_charge'],2); } ?></span></h2>
                                                </td>
                                                
                                              </tr>
<?php $leadership_earning_self_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Retail Bonus' and status = '0' "));
?>
                                                <td>Retail Profit 
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning_self_last['total5']=='' || $leadership_earning_self_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning_self_last['total5']+$leadership_earning_self_last['ad_charge']+$leadership_earning_self_last['tds_charge'],2); } ?></h4>
                                                </td>
                                                <td>Fast Start
                                                <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;">
                                                <?php
                                            $personal_sales_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) from credit_debit where user_id='$userid' and ttype='Fast Start Income' and status = '0' "));
    
                                                
                                                if($personal_sales_last['total5']=='' || $personal_sales_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($personal_sales_last['total5']+$personal_sales_last['ad_charge']+$personal_sales_last['tds_charge'],2); } ?></h4>
                                                </td>
                                                <td>Fast Mentorship
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;">
                                                <?php 
                                                $level_income_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Fast Mentorship Bonus' and status = '0'"));

                                                if($level_income_last['total5']=='' || $level_income_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($level_income_last['total5']+$level_income_last['ad_charge']+$level_income_last['tds_charge'],2); } ?></h4>
                                                </td>
                                              </tr>
                                               <?php
                
                $leadership_earning_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Unilevel Bonus' and status = '0'"));

                ?>
                                              <tr>
                                                  
                                     <?php
                  $new_matching   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$userid'  and position='left'"));
                  $new_matching_left1 = $new_matching['totalleftamount'];
                  
                  if($new_matching_left1>0){
                      $new_matching_left1=$new_matching_left1;
                  }else{
                      $new_matching_left1=0;
                  }
                
                  $new_matching1   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$userid'  and position='right'"));
                  $new_matching_right1   = $new_matching1['totalrightamount'];
                  
                  if($new_matching_right1>0){
                      $new_matching_right1=$new_matching_right1;
                  }else{
                      $new_matching_right1=0;
                  }
  
  if($new_matching_left1 <= $new_matching_right1){
    $lesser_bv  = $new_matching_left1;
  }else{
    $lesser_bv  = $new_matching_right1;
  }
                ?>                     
                                                  
                                               
                                                <td>Infinity Binary
                                                 <br>
                                                <?php 
                                                $binary_earning_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Binary Income' and status = '0'"));

                                                if($binary_earning_last['total5']=='' || $binary_earning_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($binary_earning_last['total5']+$binary_earning_last['ad_charge']+$binary_earning_last['tds_charge'],2); } ?>
                                             
                                                </td>
                                                <td>Unilevel Team
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning_last['total5']=='' || $leadership_earning_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning_last['total5']+$leadership_earning_last['ad_charge']+$leadership_earning_last['tds_charge'],2); } ?></h4>
                                                </td>
                                                  <?php
                
                $leadership_earning_self_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Unilevel Leadership Match Bonus' and status = '0' "));

                ?>
                                                <td>Unilevel Matching
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($leadership_earning_self_last['total5']=='' || $leadership_earning_self_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($leadership_earning_self_last['total5']+$leadership_earning_self_last['ad_charge']+$leadership_earning_self_last['tds_charge'],2); } ?></h4>
                                                </td>
                                              </tr>
                                              
   
                                                <?php
                
                $rank_achiev_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Rank Achievement Bonus' and status = '0'"));

                ?>
                           
                                              <tr>
                                                <td>Rank Achievement 
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($rank_achiev_last['total5']=='' || $rank_achiev_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($rank_achiev_last['total5']+$rank_achiev_last['ad_charge']+$rank_achiev_last['tds_charge'],2); } ?></h4>
                                                </td>
                                                  <?php
                
                $global_pool=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Global Pool Income' and status=1"));

                ?><!--
                                                <td>Global Pool
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($global_pool['total5']=='' || $global_pool['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($global_pool['total5']+$global_pool['ad_charge']+$global_pool['tds_charge'],2); } ?></h4>
                                                </td>
-->   
  <?php
                
                $life_style_leader_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Lifestyle Leadership Bonus' and status = '0'"));

                ?>
                                                <td>Life Style Leadership
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($life_style_leader['total5']=='' || $life_style_leader_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($life_style_leader_last['total5']+$life_style_leader_last['ad_charge']+$life_style_leader_last['tds_charge'],2); } ?></h4>
                                                </td>
<?php
                
                $global_leader_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where user_id='$userid' and ttype='Global Leadership Bonus' and status = '0'"));

                ?>
                                                <td> Global Leadership Pool
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($global_leader_last['total5']=='' || $global_leader_last['total5']==0) { echo '0.00'; }

                                               else  { echo number_format($global_leader_last['total5']+$global_leader_last['ad_charge']+$global_leader_last['tds_charge'],2); } ?></h4>
                                                </td>
                                              
                                                
                                              </tr>
                                              
                                              
                              <tr>
                                         
             <?php
                
                //$current_wek_unil=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level  from manage_bv_history_direct where income_id='$userid' and status=0 group by level"));

                ?>
                                                <!--<td>Current Week Unilevel
                                                 <br>
                                                <h4 style="font-weight:600; font-size:15px; text-align:center;"><?php if($current_wek_unil['asasas']=='' || $current_wek_unil['asasas']==0) { echo '0.00'; }

                                               else  { echo number_format($current_wek_unil['asasas'],2); } ?></h4>
                                                </td>-->
                                                
                                                
                                              </tr>
                                              
                                              
                                              
                                             </tbody>
                                          </table>

                                   
                                    </div>
                                      
                            </div>
                        
                        
                        
                        
                        
                        
                        
                        
                        
                         
                    </div>
                    </div>
                <!--</div> -->
                </div>
                
                
                
  <!--<div class="heading-title-4">-->
  <!--                <h2>Last Week Earning Summary</h2>-->
  <!--                  <div class="col-lg-12 col-md-12 business-summary">-->
  <!--                      <div class="row">-->
                                    
                                    
                                   
                         
  <!--                  </div>-->
  <!--              </div> -->
  <!--              </div>-->
                        </div>
          

                 
      
                        
                        
          </div> <!-- container -->
                </div> <!-- content -->
                
                
                
                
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



        <!-- Counter js  -->

        <script src="js/jquery.waypoints.min.js"></script>

        <script src="js/jquery.counterup.min.js"></script>



        <!--C3 Chart-->

        <script type="text/javascript" src="js/d3.min.js"></script>

        <script type="text/javascript" src="js/c3.min.js"></script>



        <!--Echart Chart-->

    <script src="js/echarts-all.js"></script>



        <!-- Dashboard init -->

        <script src="js/jquery.dashboard.js"></script>



        <!-- App js -->

        <script src="js/jquery.core.js"></script>

        <script src="js/jquery.app.js"></script>



<script type="text/javascript" src="js/squareCountDownClock.js"></script>

    <script>
		   $('#popupmodal').modal('show')
	</script>

       <script>
		    $('#popupmodal5').modal('show')
		</script>


    <script type="text/javascript" src="js/jquery.final-countdown.js"></script>
<script type="text/javascript">  
    $('document').ready(function() {
        'use strict';
        var expire = "1682892000";
        var end = "1685484000";
        var now = "1683103178";
           
    	$('.countdown').final_countdown({
            'start':expire,
            'end': end,
            'now': now 
            
        });
    });
</script>
<script>
// Set the date we're counting down to
<?php 
 $autoship=date('Y-m-d', strtotime('+28 days', strtotime($smartship_date['plan_period_start'])));
?>
var countDownDate = new Date("<?php echo date("Y-m-d", strtotime($autoship));?>").getTime();

// Update the count down every 1 second
var x = setInterval(function() {

  // Get today's date and time
  var now = new Date().getTime();
    
  // Find the distance between now and the count down date
  var distance = countDownDate - now;
    
  // Time calculations for days, hours, minutes and seconds
  var days = Math.floor(distance / (1000 * 60 * 60 * 24));
  var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
  var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
  var seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
  // Output the result in an element with id="demo"
  document.getElementById("demo").innerHTML = days + "d " + hours + "h "
  + minutes + "m " + seconds + "s ";
    
  // If the count down is over, write some text 
  if (distance < 0) {
    clearInterval(x);
    document.getElementById("demo").innerHTML = "EXPIRED";
  }
}, 1000);
</script>


	<script type="text/javascript">
		$(document).ready(function(){
			dt = new Date();

	
			   var date = new Date();
                        var time = new Date(date.getTime());
                        time.setMonth(date.getMonth() + 1);
                        time.setDate(0);
                        var days =time.getDate() > date.getDate() ? time.getDate() - date.getDate() : 0;
                     
                   
dt.setDate(dt.getDate() + days);
dt.setHours(24);
dt.setMinutes(0);
dt.setSeconds(0);

			$('#app').squareCountDownClock({
				countdownDate: dt,
				topColor: 'gold',//orange,red,yellow
				innerLabelColor: 'skyblue'
			}).startTimer();
		});

	</script>
 
        
        
    </body>

</html>