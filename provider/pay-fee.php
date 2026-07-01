<?php
require_once '../includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Calculate total due
$due_query = "SELECT SUM(service_charge) as total_due FROM orders WHERE provider_id = $user_id AND status = 'completed' AND platform_fee_status = 'pending'";
$due_result = mysqli_query($conn, $due_query);
$total_due = mysqli_fetch_assoc($due_result)['total_due'] ?? 0;

if ($total_due <= 0) {
    redirect('dashboard.php');
}

// Process SSL Commerz Sandbox payment if confirmed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $transaction_id = 'SSLCZ_FEE_' . strtoupper(uniqid());  //ssl e taka dewa
    
    $post_data = array();
    $post_data['store_id'] = "handy6a2b07cae544a"; 
    $post_data['store_passwd'] = "handy6a2b07cae544a@ssl"; 
    $post_data['total_amount'] = $total_due;
    $post_data['currency'] = "BDT";
    $post_data['tran_id'] = $transaction_id;
    $post_data['success_url'] = SITE_URL . "provider/pay-fee-callback.php?status=success&sid=" . session_id();
    $post_data['fail_url'] = SITE_URL . "provider/pay-fee-callback.php?status=fail&sid=" . session_id();
    $post_data['cancel_url'] = SITE_URL . "provider/pay-fee-callback.php?status=cancel&sid=" . session_id();

    // Provider info
    $post_data['cus_name'] = $_SESSION['user_name'];
    $post_data['cus_email'] = $_SESSION['user_email'];
    $post_data['cus_phone'] = "01700000000"; // Fallback, normally fetched from user record
    $post_data['cus_add1'] = "Dhaka";
    $post_data['cus_city'] = "Dhaka";
    $post_data['cus_country'] = "Bangladesh";
    $post_data['shipping_method'] = "NO";
    $post_data['product_name'] = "Platform Fee Payment";
    $post_data['product_category'] = "Fee";
    $post_data['product_profile'] = "non-physical-goods";

    $direct_api_url = "https://sandbox.sslcommerz.com/gwprocess/v4/api.php";

    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, $direct_api_url );
    curl_setopt($handle, CURLOPT_TIMEOUT, 30);
    curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($handle, CURLOPT_POST, 1 );
    curl_setopt($handle, CURLOPT_POSTFIELDS, $post_data);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, FALSE);

    $content = curl_exec($handle);
    $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);

    if($code == 200 && !( curl_errno($handle))) {
        curl_close( $handle);
        $sslcz = json_decode($content, true );

        if(isset($sslcz['GatewayPageURL']) && $sslcz['GatewayPageURL']!="" ) {
            // Insert into platform_fee_payments table as 'pending' before redirecting
            $insert_payment = "INSERT INTO platform_fee_payments (provider_id, amount, transaction_id, payment_method, status) 
                               VALUES ($user_id, $total_due, '$transaction_id', 'sslcommerz', 'pending')";
            mysqli_query($conn, $insert_payment);

            // Redirect user to SSL Commerz Payment Gateway
            echo "<meta http-equiv='refresh' content='0;url=".$sslcz['GatewayPageURL']."'>";
            exit;
        } else {
            $error = "Gateway integration failed: " . ($sslcz['failedreason'] ?? 'Unknown Error');
        }
    } else {
        curl_close( $handle);
        $error = "FAILED TO CONNECT WITH SSLCOMMERZ API";
    }
}

if (isset($_GET['error']) && $_GET['error'] == 'payment_failed') {
    $error = "Your payment was cancelled or failed. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSL Commerz Dummy Payment - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .ssl-box { max-width: 500px; margin: 80px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .ssl-logo { font-size: 2rem; font-weight: bold; color: #166534; margin-bottom: 30px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="ssl-box text-center">
            <div class="ssl-logo">
                <i class="fas fa-shield-check"></i> SSL Commerz (Sandbox)
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <h4 class="mb-3">Platform Fee Payment</h4>
            <p class="text-muted mb-4">You will be redirected to the secure SSL Commerz checkout page to pay your outstanding platform fee.</p>
            
            <div class="bg-light p-3 rounded mb-4">
                <h2 class="text-success fw-bold mb-0">৳<?php echo number_format($total_due, 2); ?></h2>
            </div>

            <form method="POST">
                <button type="submit" name="confirm_payment" class="btn btn-success btn-lg w-100 mb-3">
                    <i class="fas fa-lock me-2"></i> Pay securely with SSL Commerz
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary w-100">Cancel & Return</a>
            </form>
            
            <div class="mt-4 text-muted small">
                <i class="fas fa-shield-alt"></i> Safe and secure payments.
            </div>
        </div>
    </div>
</body>
</html>