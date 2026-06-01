<?php 
ob_start();
include_once("../lib/config.php");

error_reporting(0);
   
/* CSV Export*/
function escape_csv_value($value) 
{
    $value = str_replace('"', '""', $value); // First off escape all " and make them ""
    if (preg_match('/,/', $value) or preg_match("/\n/", $value) or preg_match('/"/', $value))
    { 
        // Check if I have any commas or new lines
        return '"' . $value . '"'; // If I have new lines or commas escape them
    } 
    elseif ($value === "") 
    {
        return '-'; // If the value is empty, replace with a hyphen
    } 
    else 
    {
        return $value; // If no new lines or commas, just return the value
    }
}

function redirectURL($url) 
{
    $url = $_SERVER['HTTP_REFERER'];
    echo '<script> window.location.href="' . $url . '"</script>"';
}

header("Content-type: text/csv");
header("Content-Disposition: attachment; filename=export-member-package-reports.csv");
header("Pragma: no-cache");
header("Expires: 0");

$content = '';
$title = '';
$ii = 1;
$sql = "select * from lifejacket_subscription order by date desc ";
$res = mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while ($row = mysqli_fetch_assoc($res)) 
{
    $user = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='" . $row['user_id'] . "'"));
    $user1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='" . $row['package'] . "'"));
    $address = mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "SELECT * FROM product_shipping_billing_address_package WHERE invoiceno='" . $row['lifejacket_id'] . "'"));

    $content .= escape_csv_value($ii) . ",";
    $content .= escape_csv_value($row['user_id']) . ",";
    $content .= escape_csv_value($user['username']) . ",";
    $content .= escape_csv_value($user['first_name'] . " " . $user['last_name']) . ",";
    $content .= escape_csv_value($user1['name']) . ",";
    $content .= escape_csv_value($user1['amount']) . ",";
    $content .= escape_csv_value($user1['pb']) . ",";
    $content .= escape_csv_value($row['date']) . ",";
    $content .= escape_csv_value($row['pay_type']) . ",";
    $content .= escape_csv_value($row['invoice_no']) . ",";
    $content .= escape_csv_value($address['Line1B']) . ",";
    $content .= escape_csv_value($address['Line2B']) . ",";
    $content .= escape_csv_value($address['LandMarkB']) . ",";
    $content .= escape_csv_value($address['CityB']) . ",";
    $content .= escape_csv_value($address['stateB']) . ",";
    $content .= escape_csv_value($address['PinCodeB']) . ",";
    $content .= escape_csv_value($address['CountryB']) . ",";
    $content .= escape_csv_value($address['MobileNumberB']) . ",";

    $content .= "\n";

    $ii++;
}

$title .= "S.No,Userid,Username,Member Name,Package Name,Package Amount,Package PV,Purchase Date,Payment Mode,Invoice No, Shipping Address, Area, Landmark, City, State, Pincode, Country, Phone " . "\n";
echo $title;
echo $content;
?>
