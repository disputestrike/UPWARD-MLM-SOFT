 <?php include("../lib/config.php");

if (isset($_POST['rate']) && isset($_POST['country_id'])) {
    $rate = $_POST['rate'];
    $countryId = $_POST['country_id'];
    $sql = "UPDATE country SET rate = '$rate' WHERE id = '$countryId'";
    
$res=mysqli_query($GLOBALS["___mysqli_ston"], $sql)or die("error");

if($res)
{
 echo "Rate updated successfully.";

}
}

?>
