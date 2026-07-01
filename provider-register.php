<?php
require_once 'includes/config.php';

$errors = [];
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $business_name = clean_input($_POST['business_name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $password = clean_input($_POST['password']);
    $confirm_password = clean_input($_POST['confirm_password']);
    $address = clean_input($_POST['address']);
    $city = clean_input($_POST['city']);
    $postal_code = clean_input($_POST['postal_code']);
    $description = clean_input($_POST['description']);
    $experience_years = clean_input($_POST['experience_years']);
    $nid_number = clean_input($_POST['nid_number']);
    
    // Validation
    if(empty($full_name)) $errors[] = "Full name is required";
    if(empty($business_name)) $errors[] = "Business name is required";
    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if(empty($phone)) $errors[] = "Phone number is required";
    if(empty($password) || strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if($password !== $confirm_password) $errors[] = "Passwords do not match";
    if(empty($nid_number)) $errors[] = "NID number is required";
    
    // Check if email already exists
    if(empty($errors)) {
        $check_query = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        if(mysqli_num_rows($check_result) > 0) {
            $errors[] = "Email already registered";
        }
    }
    
    // Handle file uploads
    $nid_image = '';
    $trade_license = '';
    $profile_image = '';
    
    if(empty($errors)) {
        // Upload NID image
        if(isset($_FILES['nid_image']) && $_FILES['nid_image']['error'] == 0) {
            $nid_image = upload_file($_FILES['nid_image'], DOCUMENT_PATH);
            if(!$nid_image) $errors[] = "NID image upload failed";
        } else {
            $errors[] = "NID image is required";
        }
        
        // Upload Trade License (optional)
        if(isset($_FILES['trade_license']) && $_FILES['trade_license']['error'] == 0) {
            $trade_license = upload_file($_FILES['trade_license'], DOCUMENT_PATH);
        }
        
        // Upload Profile Image (optional)
        if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $profile_image = upload_file($_FILES['profile_image'], PROFILE_PATH);
        }
    }
    
    // Insert user and provider details
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = generate_token();
        
        $insert_user_query = "INSERT INTO users (user_type, full_name, email, phone, password, address, city, postal_code, profile_image, verification_token) 
                             VALUES ('provider', '$full_name', '$email', '$phone', '$hashed_password', '$address', '$city', '$postal_code', '$profile_image', '$verification_token')";
        
        if(mysqli_query($conn, $insert_user_query)) {
            $user_id = mysqli_insert_id($conn);
            
            // Insert provider details
            $insert_provider_query = "INSERT INTO provider_details (user_id, business_name, description, experience_years, nid_number, nid_image, trade_license) 
                                     VALUES ('$user_id', '$business_name', '$description', '$experience_years', '$nid_number', '$nid_image', '$trade_license')";
            
            if(mysqli_query($conn, $insert_provider_query)) {
                // Send verification and approval notification email
                $verification_link = SITE_URL . "verify-email.php?token=" . $verification_token;
                $subject = "Verify Your Provider Account - " . SITE_NAME;
                $message = "
                    <html>
                    <body style='font-family: Arial, sans-serif;'>
                        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                            <h2 style='color: #10B981;'>Welcome to " . SITE_NAME . "!</h2>
                            <p>Hi $full_name,</p>
                            <p>Thank you for registering as a service provider. Please follow these steps:</p>
                            <ol>
                                <li>Verify your email address by clicking the button below</li>
                                <li>Wait for admin approval of your account (usually within 24-48 hours)</li>
                                <li>Start offering your services once approved</li>
                            </ol>
                            <p style='text-align: center; margin: 30px 0;'>
                                <a href='$verification_link' style='background: #10B981; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    Verify Email
                                </a>
                            </p>
                            <p><strong>Your Business Details:</strong></p>
                            <ul>
                                <li>Business Name: $business_name</li>
                                <li>Experience: $experience_years years</li>
                                <li>NID: $nid_number</li>
                            </ul>
                            <p>If you didn't create an account, please ignore this email.</p>
                            <hr style='margin: 30px 0; border: none; border-top: 1px solid #ddd;'>
                            <p style='color: #666; font-size: 12px;'>© 2024 " . SITE_NAME . ". All rights reserved.</p>
                        </div>
                    </body>
                    </html>
                ";
                
                send_email($email, $subject, $message);
                
                $success = "Registration successful! Please check your email to verify your account. Your provider account will be reviewed by our admin team within 24-48 hours.";
            } else {
                $errors[] = "Provider details insertion failed.";
            }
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
    <title>Provider Registration - HandyHome</title>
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
                <a href="register.php" class="btn btn-primary">Register as Customer</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-lg border-0 rounded-3">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-briefcase fa-3x text-success mb-3"></i>
                            <h2 class="fw-bold">Become a Provider</h2>
                            <p class="text-muted">Join our platform and grow your business</p>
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
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <h5 class="fw-semibold mb-3 text-primary">Personal Information</h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="full_name" class="form-control" required 
                                           value="<?php echo isset($_POST['full_name']) ? $_POST['full_name'] : ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Business Name <span class="text-danger">*</span></label>
                                    <input type="text" name="business_name" class="form-control" required 
                                           value="<?php echo isset($_POST['business_name']) ? $_POST['business_name'] : ''; ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" required 
                                           value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                    <input type="tel" name="phone" class="form-control" required 
                                           value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password" class="form-control" required minlength="6">
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>

                            <hr class="my-4">
                            <h5 class="fw-semibold mb-3 text-primary">Business Details</h5>

                            <div class="mb-3">
                                <label class="form-label">Business Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Tell us about your services and expertise..."><?php echo isset($_POST['description']) ? $_POST['description'] : ''; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Years of Experience</label>
                                <input type="number" name="experience_years" class="form-control" min="0" 
                                       value="<?php echo isset($_POST['experience_years']) ? $_POST['experience_years'] : ''; ?>">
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

                            <hr class="my-4">
                            <h5 class="fw-semibold mb-3 text-primary">Verification Documents</h5>

                            <div class="mb-3">
                                <label class="form-label">NID Number <span class="text-danger">*</span></label>
                                <input type="text" name="nid_number" class="form-control" required 
                                       value="<?php echo isset($_POST['nid_number']) ? $_POST['nid_number'] : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">NID Image <span class="text-danger">*</span></label>
                                <input type="file" name="nid_image" class="form-control" accept="image/*,application/pdf" required>
                                <small class="text-muted">Upload a clear photo of your National ID card (JPG, PNG, or PDF, max 5MB)</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Trade License (Optional)</label>
                                <input type="file" name="trade_license" class="form-control" accept="image/*,application/pdf">
                                <small class="text-muted">Upload your trade license if available (JPG, PNG, or PDF, max 5MB)</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Profile Photo (Optional)</label>
                                <input type="file" name="profile_image" class="form-control" accept="image/*">
                                <small class="text-muted">Upload a professional profile photo (JPG, PNG, max 5MB)</small>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Note:</strong> Your account will be reviewed by our admin team within 24-48 hours after email verification. You'll be notified once approved.
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="terms.php" target="_blank">Terms & Conditions</a> and 
                                    <a href="privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-success w-100 py-3">
                                <i class="fas fa-briefcase me-2"></i>Register as Provider
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted mb-0">Already have an account? <a href="login.php" class="text-primary fw-semibold">Login</a></p>
                        </div>

                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <p class="text-muted">
                        Looking for services? 
                        <a href="register.php" class="text-primary fw-semibold">Register as Customer</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
