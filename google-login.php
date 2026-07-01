<?php
require_once 'includes/config.php';
require_once 'includes/mailer.php';

// Google OAuth 2.0 Settings
// IMPORTANT: Replace with your actual Client ID and Secret from Google Cloud Console
$google_client_id = $_ENV['GOOGLE_CLIENT_ID'];
$google_client_secret = $_ENV['GOOGLE_CLIENT_SECRET'];
$google_redirect_uri = SITE_URL . 'google-login.php';

// Handle the callback from Google
if (isset($_GET['code'])) {
    $code = $_GET['code'];

    // Exchange authorization code for access token
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code' => $code,
        'client_id' => $google_client_id,
        'client_secret' => $google_client_secret,
        'redirect_uri' => $google_redirect_uri,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];

        // Fetch user profile info from Google
        $userinfo_url = 'https://www.googleapis.com/oauth2/v3/userinfo';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $userinfo_url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $userinfo_response = curl_exec($ch);
        curl_close($ch);

        $user_data = json_decode($userinfo_response, true);

        if (isset($user_data['email'])) {
            $email = clean_input($user_data['email']);
            $full_name = clean_input($user_data['name']);
            $profile_image = isset($user_data['picture']) ? clean_input($user_data['picture']) : '';
            
            // Check if user already exists
            $check_query = "SELECT * FROM users WHERE email = '$email'";
            $result = mysqli_query($conn, $check_query);
            
            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                
                // Prevent Google login if deactivated
                if ($user['is_active'] == 0) {
                    redirect("login.php?error=" . urlencode("Your account has been deactivated. Please contact support."));
                }
                
                // Check if email is verified
                if ($user['is_verified'] == 0) {
                    redirect("login.php?error=" . urlencode("Please verify your email address first. Check your inbox for the verification link."));
                }
                
                // Set Login Sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Redirect to homepage
                redirect('index.php');
            } else {
                $action = isset($_SESSION['google_auth_action']) ? $_SESSION['google_auth_action'] : 'login';
                
                if ($action === 'signup') {
                    // Automatically Create a new customer account and require verification
                    $random_password = password_hash(generate_token(), PASSWORD_DEFAULT); // secure random unused password
                    $verification_token = generate_token();
                    $insert_query = "INSERT INTO users (user_type, full_name, email, phone, password, profile_image, is_verified, verification_token) 
                                     VALUES ('customer', '$full_name', '$email', '', '$random_password', '$profile_image', 0, '$verification_token')";
                    
                    if (mysqli_query($conn, $insert_query)) {
                        // Send verification email
                        $verification_link = SITE_URL . "verify-email.php?token=" . $verification_token;
                        $subject = "Verify Your Email - " . SITE_NAME;
                        $message = "
                            <html>
                            <body style='font-family: Arial, sans-serif;'>
                                <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                                    <h2 style='color: #4F46E5;'>Welcome to " . SITE_NAME . "!</h2>
                                    <p>Hi $full_name,</p>
                                    <p>Thank you for signing up with Google. Please verify your email address by clicking the button below:</p>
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
                        
                        redirect("login.php?success=" . urlencode("Registration successful! Please check your email to verify your account before logging in."));
                    } else {
                        redirect("register.php?error=" . urlencode("Database error during registration. Please try again."));
                    }
                } else {
                    // User does not exist and action was login. Redirect them to the registration page.
                    redirect("register.php?error=" . urlencode("Account not found. Please sign up first."));
                }
            }
        } else {
            die("Failed to get email from Google.");
        }
    } else {
        die("Failed to get access token from Google.");
    }
} else {
    // Track whether this is a login or signup attempt
    if (isset($_GET['action']) && $_GET['action'] === 'signup') {
        $_SESSION['google_auth_action'] = 'signup';
    } else {
        $_SESSION['google_auth_action'] = 'login';
    }

    // Initiate the flow: Redirect user to Google Login Page
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?';
    $auth_params = [
        'client_id' => $google_client_id,
        'redirect_uri' => $google_redirect_uri,
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'online'
    ];
    header('Location: ' . $auth_url . http_build_query($auth_params));
    exit();
}
?>