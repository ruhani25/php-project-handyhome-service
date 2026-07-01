<?php
session_start();

/* =======================
   DATABASE CONFIG
======================= */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'home_services_platform');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

/* =======================
   SITE CONFIG
======================= */
define('SITE_NAME', 'HandyHome');
define('SITE_URL', 'http://localhost/home-services-fixed-v2/');
define('ADMIN_EMAIL', 'cse_0182220012101105@lus.ac.bd');

/* =======================
   SMTP CONFIG
======================= */
define('SMTP_EMAIL', 'farhanchow999@gmail.com');
define('SMTP_PASS', 'roam dpna egmk vjrq');

/* =======================
   UPLOAD PATHS
======================= */
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname(__DIR__)), '/') . '/');
define('UPLOAD_PATH', 'uploads/');
define('PROFILE_PATH', UPLOAD_PATH . 'profile/');
define('SERVICE_PATH', UPLOAD_PATH . 'services/');
define('DOCUMENT_PATH', UPLOAD_PATH . 'documents/');

/* =======================
   HELPER FUNCTIONS
======================= */

// Clean input
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

// Auth helpers
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function is_provider() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'provider';
}

function is_customer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer';
}

function get_admin_user_id() {
    global $conn;
    static $admin_user_id = null;

    if($admin_user_id !== null) {
        return $admin_user_id;
    }

    $admin_query = "SELECT id FROM users WHERE user_type = 'admin' ORDER BY id ASC LIMIT 1";
    $admin_result = mysqli_query($conn, $admin_query);
    $admin = $admin_result ? mysqli_fetch_assoc($admin_result) : null;

    $admin_user_id = $admin ? (int)$admin['id'] : 0;
    return $admin_user_id;
}

// Redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Token generator
function generate_token() {
    return bin2hex(random_bytes(32));
}

// Email function (using PHPMailer)
function send_email($to, $subject, $message) {
    require_once __DIR__ . '/mailer.php';
    return sendMail($to, $subject, $message);
}

$last_upload_error = '';

function get_last_upload_error() {
    global $last_upload_error;
    return $last_upload_error;
}

function is_absolute_path($path) {
    if (!is_string($path) || $path === '') {
        return false;
    }
    if (preg_match('~^[A-Za-z]:[\\/]~', $path) === 1) {
        return true;
    }
    if (substr($path, 0, 1) === '/' || substr($path, 0, 2) === '\\') {
        return true;
    }
    return false;
}

// File upload
function upload_file($file, $target_dir) {
    global $last_upload_error;
    $last_upload_error = '';

    if(!isset($file) || $file['error'] != 0) {
        $last_upload_error = 'No file uploaded or upload error.';
        return false;
    }
    
    $file_name = time() . '_' . basename($file['name']);
    $upload_dir = $target_dir;
    if(!is_absolute_path($upload_dir)) {
        $upload_dir = BASE_PATH . ltrim(str_replace('\\', '/', $upload_dir), '/');
    }
    $upload_dir = rtrim($upload_dir, '/\\') . '/';
    if(!is_dir($upload_dir)) {
        if(!mkdir($upload_dir, 0775, true)) {
            $last_upload_error = 'Failed to create upload directory.';
            return false;
        }
    }

    $target_file = $upload_dir . $file_name;
    $file_ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check file type for images
    if($file_ext != 'pdf') {
        $check = @getimagesize($file['tmp_name']);
        if($check === false) {
            $last_upload_error = 'File is not a valid image.';
            return false;
        }
    }
    
    // Check file size (5MB max)
    if($file['size'] > 5000000) {
        $last_upload_error = 'File exceeds 5MB limit.';
        return false;
    }
    
    // Allow certain formats
    $allowed = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
    if(!in_array($file_ext, $allowed)) {
        $last_upload_error = 'File type is not allowed.';
        return false;
    }
    
    // Upload file
    if(move_uploaded_file($file['tmp_name'], $target_file)) {
        return $file_name;
    }

    $last_upload_error = 'Failed to move uploaded file.';
    
    return false;
}
?>
