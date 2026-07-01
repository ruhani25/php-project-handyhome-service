<?php
require_once '../includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Fetch the package details
$package_query = "SELECT * FROM premium_packages WHERE id = 1";
$package_result = mysqli_query($conn, $package_query);
$package = mysqli_fetch_assoc($package_result);

if(!$package) {
    redirect('dashboard.php');
}

// Process SSL Commerz Sandbox payment if confirmed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $transaction_id = 'SSLCZ_PREMIUM_' . strtoupper(uniqid());
    
    $post_data = array();
    $post_data['store_id'] = "handy6a2b07cae544a"; 
    $post_data['store_passwd'] = "handy6a2b07cae544a@ssl";
    $post_data['total_amount'] = $package['price'];
    $post_data['currency'] = "BDT";
    $post_data['tran_id'] = $transaction_id;
    $post_data['success_url'] = SITE_URL . "provider/buy-premium-callback.php?status=success&sid=" . session_id();
    $post_data['fail_url'] = SITE_URL . "provider/buy-premium-callback.php?status=fail&sid=" . session_id();
    $post_data['cancel_url'] = SITE_URL . "provider/buy-premium-callback.php?status=cancel&sid=" . session_id();

    // Provider info
    $post_data['cus_name'] = $_SESSION['user_name'];
    $post_data['cus_email'] = $_SESSION['user_email'];
    $post_data['cus_phone'] = "01700000000"; 
    $post_data['cus_add1'] = "Dhaka";
    $post_data['cus_city'] = "Dhaka";
    $post_data['cus_country'] = "Bangladesh";
    $post_data['shipping_method'] = "NO";
    $post_data['product_name'] = $package['name'];
    $post_data['product_category'] = "Subscription";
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
            // Insert into provider_subscriptions table as 'pending' before redirecting
            $insert_subscription = "INSERT INTO provider_subscriptions (provider_id, package_id, amount_paid, payment_method, transaction_id, status) 
                                    VALUES ($user_id, {$package['id']}, {$package['price']}, 'sslcommerz', '$transaction_id', 'pending')";
            mysqli_query($conn, $insert_subscription);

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
    <title>Upgrade to Premium - HandyHome</title>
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

            <h4 class="mb-3">Purchase <?php echo htmlspecialchars($package['name']); ?></h4>
            <p class="text-muted mb-4"><?php echo htmlspecialchars($package['description']); ?></p>
            
            <div class="bg-light p-3 rounded mb-4 border border-warning border-2">
                <h2 class="text-dark fw-bold mb-0">৳<?php echo number_format($package['price'], 2); ?></h2>
                <small class="text-muted">for <?php echo $package['duration_days']; ?> days</small>
            </div>

            <form method="POST">
                <button type="submit" name="confirm_payment" class="btn btn-warning btn-lg w-100 mb-3 fw-bold text-dark">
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