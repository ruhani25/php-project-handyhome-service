<?php
require_once 'includes/config.php';

$message = '';
$message_type = '';
$show_form = true;

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $message = 'Invalid or missing reset token!';
    $message_type = 'danger';
    $show_form = false;
} else {
    $token = clean_input($_GET['token']);
    
    // Check if token exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE reset_token='$token'");
    if(mysqli_num_rows($check) == 0) {
        $message = 'Invalid or expired reset token!';
        $message_type = 'danger';
        $show_form = false;
    }
}

if (isset($_POST['reset']) && $show_form) {
    $token = clean_input($_POST['token']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate password
    if(empty($password) || empty($confirm_password)) {
        $message = 'Please fill in all fields!';
        $message_type = 'danger';
    } elseif($password !== $confirm_password) {
        $message = 'Passwords do not match!';
        $message_type = 'danger';
    } elseif(strlen($password) < 6) {
        $message = 'Password must be at least 6 characters!';
        $message_type = 'danger';
    } else {
        $pass = password_hash($password, PASSWORD_DEFAULT);
        
        $update = mysqli_query($conn, "UPDATE users SET password='$pass', reset_token=NULL WHERE reset_token='$token'");
        
        if($update) {
            $message = 'Password updated successfully! Redirecting to login...';
            $message_type = 'success';
            $show_form = false;
            header("Refresh: 2; url=login.php");
        } else {
            $message = 'Error updating password. Please try again!';
            $message_type = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h2 class="card-title text-center mb-4">Reset Password</h2>
                        
                        <?php if($message): ?>
                            <div class="alert alert-<?=$message_type?>" role="alert">
                                <?=$message?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($show_form): ?>
                        <form method="POST">
                            <input type="hidden" name="token" value="<?=htmlspecialchars($_GET['token'])?>">
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password" required>
                                <small class="form-text text-muted">Minimum 6 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                            </div>
                            
                            <button type="submit" name="reset" class="btn btn-primary w-100">Reset Password</button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <p><a href="login.php">Back to Login</a></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
