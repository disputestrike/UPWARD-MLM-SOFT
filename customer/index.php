<?php  
include("includes/header.php"); 
/*echo "<pre>";
print_r($_SESSION);die;*/

$first_day_this_month = date('Y-m-01'); 

$last_day_this_month  = date('Y-m-t');

$datesaas=$f['next_repurchase_date'];

$forOdNextMonth= date('Y-m-d', strtotime("-1 month", strtotime($datesaas)));

$check_slabas['receive_date']=$forOdNextMonth; 

$end = date('Y-m-d', strtotime($date. ' - 7 days'));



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


?>
<!DOCTYPE html>
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="JD Dreams PVT LTD" name="description" />
        <meta content="Maxtra Technologies" name="author" />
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
        <!--   <script src="js/modernizr.min.js"></script> -->
        <style type="text/css">
            .bg-info2 {
                background: #f2b636 !important;
            }
            .bg-info1 {
                background: steelblue !important;
            }
            .user-box a.user-link {
                padding-top: 5
            px
             !important;
                padding-bottom: 5
            px
             !important;
                color: #000 !important;
            }
            .card-box {
                border-top: none;
                box-shadow: 0 0 30px 0 rgb(0 0 0 / 10%);
                border-radius: 10px;
            }
            .card-box .font-secondary {
                color: #182141;
            }
            .card-box h4,
            .card-box h2{
                color: #e87600;
            }
            .card-box h2 span,
            .card-box h4 span{
                font-size: 16px;
            }
            .card-box i{
                    border-radius: 50%!important;
            }
        	.widget-box-two .widget-two-icon{
        		color:#fff;
        	}
        	.corl1{
        		background:#182933;
        	}
        	.corl2{
        		background:#15313f;
        	}
        	.corl3{
        		background:#1f4761;
        	}
        	.corl4{
        		background:#ffa300;
        	}
        	.corl5{
        		background:#fec619;
        	}
        	.corl6{
        		background:#e29f5b;
        	}
        	.card-box .font-secondary{
        		color:#fff;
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
            .carousel-inner>.item>img, .img-responsive, .thumbnail a>img, .thumbnail>img {
    display: block;
    max-width: 100%;
    height: 350px;
}


/*mew style*/

.immunity-section .card {
    background-color: #edf8ff;
    border: 5px;
    box-shadow: rgba(0, 0, 0, 0.35) 0px 5px 15px;
    min-height: 427px;
    margin-bottom: 22px;
    padding: 11px;

}


.immunity-section .left-img-part {
    text-align: center;
}

.immunity-section .left-img-part img {
    width: 80%;
}
.immunity-section .new-icon img {
    width:30% !important;
}

.immunity-section .content-part {
    text-align: center;
    margin-top: 20px;
}

.immunity-section .content-part p {
    font-weight: 200;
    font-size: 13px;
    margin-bottom:0;
}

.immunity-section .content-part h3 {
    font-size: 22px;
}

.immunity-section .section-heading {
    text-align: center;
    margin: 40px 0;
}

.immunity-section .section-heading h3 {
    color: #118acb;
    font-size: 40px;
}

@media only screen and (min-width:1650px) and (max-width:1880px){
    .immunity-section .card{
        min-height:444px;
        
    }
}

@media only screen and (min-width:1880px) and (max-width:1950px){
     .immunity-section .card{
        min-height:465px;
        
     }
     
}
@media only screen and (min-width:1950px) and (max-width:2000px){
   .immunity-section .card{
        min-height:480px;
        
     } 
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
<?php 
$countr=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1"));
$derfg=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from promo order by n_id desc limit 1")); 
if($countr>0){
?>
<script type="text/javascript">
    $(document).ready(function(){
        $('#myModal33').modal('show');
    });
</script>
<?php } ?>
<!-- Modal -->
<!--<div class="modal fade" id="myModal33" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
       
    <div class="modal-content" style=" background: #000;text-align: center;">
        <img src="images/happy-holi-festival-of-colors.gif" alt="Offer" style="width:80%;">
   
    </div>
  </div>
</div>-->
            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
            <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">
                        
                           <div class="row">
                               
    
                                <div class="col-xs-12">
                                    <div class="page-title-box">
                                    <div class="row">
                                        <div class="col-md-6 col-sm-6">
                                           <h4 class="page-title"><?php if($f['first_name']!=''){?>Name : <?php echo $f['first_name'];?>,<?php } else{ echo '';}?> User Id : <?php echo $f['user_id'];?>, Username : <?php echo $f['username'];?> </h4>
                                        </div>
                                      
                                    </div>
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                           
          
               </div>



<!--new product start-->
<div class="newproduct">
    
<section class="immunity-section">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="section-heading">
                        <h3 id="boost">TRANSFORM YOUR HEALTH NATURALLY!</h3>
                    </div>
                </div>
                <!--first product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="images/product121.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="images/product-icon1.png" class="rounded-circle">
                                    </div>
                                    <div class="content-part">
                                        <h3>ONFIRE WITH MCT</h3>
                                        <p>Lipotropic Formula, Antioxidant Vitamin C, Botanical Complex</p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports</h3>
                                        <p>Calorie burning and appetite suppression Enhanced cognitive function and physical performance. Gradual release for all-day energy Antioxidant and anti-inflammatory support</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--second product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="images/product2.png">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="images/product-icon1.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>THERMA SLIM</h3>
                                        <p><span class="font-style">Powerful Blend Of Natural Ingredients:</span>
                                        <br>
                                        including Cha de Bugre, Maca, Caralluma Fimbriata, L-Theanine, Banaba Leaf, Pomegranate, Guggul Gum, Chromium, and Caffeine Anhydrous.
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Calorie burning and appetite suppression
Enhance cognitive function and physical performance. Gradual release for all-day energy
Antioxidant and anti-inflammatory support</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--third product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="images/product3.png">
                                    </div>
                                </div>
                                 <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="images/product-icon3.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>RESTORE</h3>
                                        <p>
                                     Contains Chondroitin Sulfate Complex, Glucosamine Sulfate, and MSM (Methylsulfonylmethane)
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Joint health and comfort.
Improved flexibility and reduced inflammation. Relief from joint discomfort.
Consultation with a healthcare provider for suitability.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--fourth product-->
                <div class="col-md-6 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="left-img-part product">
                                        <img src="images/product4.png">
                                    </div>
                                </div>
                               <div class="col-md-7">
                                    <div class="left-img-part new-icon">
                                        <img src="images/product-icon4.png" class="rounded-circle">
                                    </div>
                                     <div class="content-part">
                                        <h3>MAX DETOX</h3>
                                        <p><span class="font-style">Cleansing The 7 Elimination Pathways:</span>
                                            <br>
                                   Liver, Lungs, Blood, Skin, Colon, Kidney, Lymphatic System.
                                        </p>
                                    </div>
                                    <div class="content-part">
                                        <h3>Benefits and What It Supports:</h3>
                                        <p>Gentle and natural body cleansing. Relief from occasional constipation.
Promotion of digestive health and colon function. Elimination of harmful toxins and waste</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
               
            </div>
        </div>
    </section>    
    
    
</div>
<!--new product end-->




                    </div> <!-- container -->

                </div> <!-- content -->




               <?php  include("includes/footer.php"); ?>

            </div>

        </div>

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
        <script>
/*$('.carousel').carousel({
  interval: 1000 * 10
});
    */</script>
    </body>

</html>