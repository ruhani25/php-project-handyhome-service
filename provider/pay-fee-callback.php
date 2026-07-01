<?php
if (isset($_GET['sid'])) {
    session_id(trim($_GET['sid']));
}
require_once '../includes/config.php';

// Reject if transaction ID is missing from the POST payload
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['tran_id'])) {
    redirect('dashboard.php');
}

$transaction_id = clean_input($_POST['tran_id']);
$status = isset($_GET['status']) ? clean_input($_GET['status']) : 'fail';
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
$ssl_status = isset($_POST['status']) ? clean_input($_POST['status']) : '';
$val_id = isset($_POST['val_id']) ? clean_input($_POST['val_id']) : '';

// Only process if SSL Commerz tells us it was a success AND provided a validation ID
if ($status === 'success' && $ssl_status === 'VALID' && $val_id !== '') {
    
    // Securely validate the transaction via Server-to-Server call
    $store_id = urlencode("handy6a2b07cae544a"); 
    $store_passwd = urlencode("handy6a2b07cae544a@ssl"); 
    $requested_url = "https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php?val_id=".$val_id."&store_id=".$store_id."&store_passwd=".$store_passwd."&v=1&format=json";

    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, $requested_url);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($handle);
    $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);

    $validation = json_decode($result, true);

    // Only update the database if the transaction was securely validated
    if ($code == 200 && isset($validation['status']) && ($validation['status'] == 'VALID' || $validation['status'] == 'VALIDATED')) {
        
        // Find the pending payment record
        $check_query = "SELECT * FROM platform_fee_payments WHERE transaction_id = '$transaction_id' AND status = 'pending'";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            $payment = mysqli_fetch_assoc($check_result);
            $provider_id = $payment['provider_id'];

            // Update payment and orders tables
            mysqli_query($conn, "UPDATE platform_fee_payments SET status = 'completed' WHERE transaction_id = '$transaction_id'");
            mysqli_query($conn, "UPDATE orders SET platform_fee_status = 'paid' WHERE provider_id = $provider_id AND status = 'completed' AND platform_fee_status = 'pending'");

            $_SESSION['success_message'] = "Payment of ৳" . number_format($amount, 2) . " was successful via SSL Commerz!";
            redirect('dashboard.php');
            exit;
        }
    }
}

// If it reaches here, the payment failed, cancelled, or validation failed
mysqli_query($conn, "UPDATE platform_fee_payments SET status = 'failed' WHERE transaction_id = '$transaction_id'");
redirect('pay-fee.php?error=payment_failed');
?>