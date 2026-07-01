<?php
require_once 'includes/config.php';

$message = '';
$type = 'danger';

if(isset($_GET['token']) && !empty($_GET['token'])) {
    $token = clean_input($_GET['token']);
    
    // Find user with this token
    $query = "SELECT * FROM users WHERE verification_token = '$token'";
    $result = mysqli_query($conn, $query);
    
    if(mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if($user['is_verified'] == 1) {
            $message = "Your email is already verified. You can login now.";
            $type = 'info';
        } else {
            // Update user as verified
            $update_query = "UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = " . $user['id'];
            
            if(mysqli_query($conn, $update_query)) {
                $message = "Email verified successfully! You can now login to your account.";
                $type = 'success';
                
                // Send welcome email
                $subject = "Welcome to " . SITE_NAME;
                $email_message = "
                    <html>
                    <body style='font-family: Arial, sans-serif;'>
                        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                            <h2 style='color: #4F46E5;'>Welcome to " . SITE_NAME . "!</h2>
                            <p>Hi {$user['full_name']},</p>
                            <p>Your email has been successfully verified. You can now access all features of your account.</p>
                            " . ($user['user_type'] == 'provider' ? "
                            <p><strong>Next Steps for Providers:</strong></p>
                            <ol>
                                <li>Wait for admin approval (usually within 24-48 hours)</li>
                                <li>Once approved, you can start adding your services</li>
                                <li>Complete your profile to attract more customers</li>
                            </ol>
                            " : "
                            <p><strong>What's Next?</strong></p>
                            <ul>
                                <li>Browse our service categories</li>
                                <li>Find trusted providers</li>
                                <li>Book services instantly</li>
                            </ul>
                            ") . "
                            <p style='text-align: center; margin: 30px 0;'>
                                <a href='" . SITE_URL . "login.php' style='background: #4F46E5; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    Login to Your Account
                                </a>
                            </p>
                            <p>Thank you for joining us!</p>
                            <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
                            <p style='color: #666; font-size: 12px;'>© 2024 " . SITE_NAME . ". All rights reserved.</p>
                        </div>
                    </body>
                    </html>
                ";
                send_email($user['email'], $subject, $email_message);
            } else {
                $message = "Verification failed. Please try again.";
            }
        }
    } else {
        $message = "Invalid verification link.";
    }
} else {
    $message = "No verification token provided.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-5 col-md-7">
                <div class="card shadow-lg border-0 rounded-3">
                    <div class="card-body p-5 text-center">
                        <?php if($type == 'success'): ?>
                            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
                        <?php elseif($type == 'info'): ?>
                            <i class="fas fa-info-circle fa-5x text-info mb-4"></i>
                        <?php else: ?>
                            <i class="fas fa-exclamation-circle fa-5x text-danger mb-4"></i>
                        <?php endif; ?>
                        
                        <h2 class="fw-bold mb-3">Email Verification</h2>
                        
                        <div class="alert alert-<?php echo $type; ?>">
                            <?php echo $message; ?>
                        </div>
                        
                        <?php if($type == 'success' || $type == 'info'): ?>
                            <a href="login.php" class="btn btn-primary btn-lg mt-3">
                                <i class="fas fa-sign-in-alt me-2"></i>Login Now
                            </a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-primary btn-lg mt-3">
                                <i class="fas fa-home me-2"></i>Go to Homepage
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
