<?php
require_once 'includes/config.php';
require_once 'includes/mailer.php';

$errors = [];
$success = '';

if(isset($_GET['error'])) {
    $errors[] = htmlspecialchars($_GET['error']);
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $password = clean_input($_POST['password']);
    $confirm_password = clean_input($_POST['confirm_password']);
    $address = clean_input($_POST['address']);
    $city = clean_input($_POST['city']);
    $postal_code = clean_input($_POST['postal_code']);
    
    // Validation
    if(empty($full_name)) $errors[] = "Full name is required";
    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if(empty($phone)) $errors[] = "Phone number is required";
    if(empty($password) || strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if($password !== $confirm_password) $errors[] = "Passwords do not match";
    
    // Check if email already exists
    if(empty($errors)) {
        $check_query = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        if(mysqli_num_rows($check_result) > 0) {
            $errors[] = "Email already registered";
        }
    }
    
    // Insert user
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = generate_token();
        
        $insert_query = "INSERT INTO users (user_type, full_name, email, phone, password, address, city, postal_code, verification_token) 
                        VALUES ('customer', '$full_name', '$email', '$phone', '$hashed_password', '$address', '$city', '$postal_code', '$verification_token')";
        
        if(mysqli_query($conn, $insert_query)) {
            // Send verification email
            $verification_link = SITE_URL . "verify-email.php?token=" . $verification_token;
            $subject = "Verify Your Email - " . SITE_NAME;
            $message = "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                        <h2 style='color: #4F46E5;'>Welcome to " . SITE_NAME . "!</h2>
                        <p>Hi $full_name,</p>
                        <p>Thank you for registering. Please verify your email address by clicking the button below:</p>
                        <p style='text-align: center; margin: 30px 0;'>
                            <a href='$verification_link' style='background: #4F46E5; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                Verify Email
                            </a>
                        </p>
                        <p>Or copy this link: <a href='$verification_link'>$verification_link</a></p>
                        <p>If you didn't create an account, please ignore this email.</p>
                        <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
                        <p style='color: #666; font-size: 12px;'>© 2024 " . SITE_NAME . ". All rights reserved.</p>
                    </div>
                </body>
                </html>
            ";
            
            send_email($email, $subject, $message);
            
            $success = "Registration successful! Please check your email to verify your account.";
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.php">
                <i class="fas fa-home-lg-alt text-primary"></i> HandyHome
            </a>
            <div class="d-flex gap-2">
                <a href="login.php" class="btn btn-outline-primary">Login</a>
                <a href="provider-register.php" class="btn btn-success">Register as Provider</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card shadow-lg border-0 rounded-3">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                            <h2 class="fw-bold">Create Account</h2>
                            <p class="text-muted">Join HandyHome as a Customer</p>
                        </div>

                        <?php if(!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            </div>
                            <div class="text-center">
                                <a href="login.php" class="btn btn-primary">Go to Login</a>
                            </div>
                        <?php else: ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required 
                                       value="<?php echo isset($_POST['full_name']) ? $_POST['full_name'] : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required 
                                       value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control" required 
                                       value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo isset($_POST['address']) ? $_POST['address'] : ''; ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" 
                                           value="<?php echo isset($_POST['city']) ? $_POST['city'] : ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Postal Code</label>
                                    <input type="text" name="postal_code" class="form-control" 
                                           value="<?php echo isset($_POST['postal_code']) ? $_POST['postal_code'] : ''; ?>">
                                </div>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="terms.php" target="_blank">Terms & Conditions</a> and 
                                    <a href="privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-3 mb-3">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>

                            <div class="text-center">
                                <p class="text-muted mb-3">Or sign up with</p>
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="google-login.php?action=signup" class="btn btn-outline-secondary flex-fill">
                                        <i class="fab fa-google me-2"></i>Sign Up with Google
                                    </a>
                                </div>
                            </div>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted mb-0">Already have an account? <a href="login.php" class="text-primary fw-semibold">Login</a></p>
                        </div>

                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <p class="text-muted">
                        Are you a service provider? 
                        <a href="provider-register.php" class="text-success fw-semibold">Register as Provider</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
