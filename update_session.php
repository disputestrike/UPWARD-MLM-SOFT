<?php
session_start();

if (isset($_POST['amttt'])) {
    $_SESSION['final_amount'] = $_POST['amttt'];
    echo "Session variable 'amttt' updated successfully.".$_POST['amttt'];
} else {
    echo "Error: 'amttt' not provided.";
}
?>
