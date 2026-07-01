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
        
        // Find the pending subscription record
        $check_query = "SELECT s.*, p.duration_days FROM provider_subscriptions s JOIN premium_packages p ON s.package_id = p.id WHERE s.transaction_id = '$transaction_id' AND s.status = 'pending'";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            $subscription = mysqli_fetch_assoc($check_result);
            $provider_id = $subscription['provider_id'];
            $duration_days = (int)$subscription['duration_days'];

            // Calculate expiration date
            $starts_at = date('Y-m-d H:i:s');
            $expires_at = date('Y-m-d H:i:s', strtotime("+$duration_days days"));

            // Update subscription
            mysqli_query($conn, "UPDATE provider_subscriptions SET status = 'active', starts_at = '$starts_at', expires_at = '$expires_at' WHERE transaction_id = '$transaction_id'");
            
            // Update provider details to set them as premium
            mysqli_query($conn, "UPDATE provider_details SET is_premium = 1, premium_expires_at = '$expires_at' WHERE user_id = $provider_id");

            $_SESSION['success_message'] = "Premium package activated successfully! Your business is now boosted.";
            redirect('dashboard.php');
            exit;
        }
    }
}

// If it reaches here, the payment failed, cancelled, or validation failed
mysqli_query($conn, "UPDATE provider_subscriptions SET status = 'failed' WHERE transaction_id = '$transaction_id'");
redirect('buy-premium.php?error=payment_failed');
?>