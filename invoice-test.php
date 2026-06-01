<?php
include('lib/config.php');
echo  _generateInvoiceNo1();
function _generateInvoiceNo1() {
    global $mxDb;

    // Get the total count of invoices
    $total = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) AS total_inv FROM `amount_detail`"));
    $total_inv = $total['total_inv'];
    
    // Get the current year and the next year suffix (e.g., '23' for 2023)
    $date = date('Y'); // Current year in full (e.g., 2023)
    $newYear = date('y', strtotime('+1 year')); // Next year (e.g., '24' for 2024)

    // Generate the invoice ID
    $invIDs = $total_inv;
    $invID = str_pad($invIDs + 1, 4, '0', STR_PAD_LEFT); // Pad the ID with leading zeros

    // Generate the invoice number format
    $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;

    // Check if the generated invoice number already exists
    $condition = "WHERE invoice_no='".$rand."'";
    $args_invoice = $mxDb->get_information('amount_detail', 'invoice_no', $condition, true, 'assoc');

    // If the invoice number already exists, generate a new one by looping
    while (isset($args_invoice['invoice_no']) && $args_invoice['invoice_no'] == $rand) {
        $invIDs++;
        $invID = str_pad($invIDs + 1, 4, '0', STR_PAD_LEFT);
        $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;
        $args_invoice = $mxDb->get_information('amount_detail', 'invoice_no', $condition, true, 'assoc');
    }

    // Return the unique invoice number
    return $rand;
}


?>