<?php 

error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors','Off');
@ini_set('error_reporting',0);
ob_start();
include_once("../header.php");
include("../../lib/config.php");
$session_id=session_id();
$idd = $_SESSION['userpanel_user_id'];
$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$idd' OR username='$idd')"));

	
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>CCAvenue Payment</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
	window.onload = function() {
		var d = new Date().getTime();
		document.getElementById("tid").value = d;
	};
</script>
</head>
<body>
	<div class="container">
  <h2>Confirm the details</h2>
	<form method="post" name="customerData" action="ccavRequestHandler.php">
<?php $amount = $_REQUEST['amount'];
$_SESSION['amount'] = $_REQUEST['amount'];

?>

<div class="form-group">
      
     Name :  <input type="text" class="form-control" id="name" value="<?php echo $f['first_name'] ;?> <?php echo $f['last_name'] ;?>" readonly placeholder="Enter name" name="name">
    </div>
    <div class="form-group">
      
     Email : <input type="text" class="form-control" id="address" value="<?php echo $f['email'];?>" readonly placeholder="Enter address" name="address">
    </div>
 <div class="form-group">
      
    Amount:  <input type="text" class="form-control" id="amount" value="<?php echo $amount;?>" readonly name="amount">
    </div>

				<input type="hidden" name="tid" id="tid" readonly />
				<input type="hidden" name="merchant_id" value="206331"/>
				<input type="hidden" name="order_id" value="123654789"/>
				
				<input type="hidden" name="currency" value="INR"/>
				<input type="hidden" name="redirect_url" value="https://renzglobal.com/dashboard/ccav/callback.php"/>
				<input type="hidden" name="cancel_url" value="https://way2height.com/dashboard/ccav/callback.php"/><input type="hidden" name="language" value="EN"/>
				<button type="submit" class="btn btn-default">Pay Now</button>
	      </form>
	  </div>
	  
	     

    </main> <!-- /playground -->


    <?php include("rightside-panel.php");?>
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
  <script src="js/d3.min.js"></script>
  <script src="js/epoch.min.js"></script>

  <script src="js/includes.js"></script>
  <script src="js/sugarrush.js"></script>
	  
	</body>
</html>