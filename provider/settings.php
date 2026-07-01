<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$errors = [];
$success = '';

$provider_query = "SELECT u.*, pd.business_name FROM users u JOIN provider_details pd ON u.id = pd.user_id WHERE u.id = $user_id";
$provider_result = mysqli_query($conn, $provider_query);
$provider = mysqli_fetch_assoc($provider_result);

if(!$provider) {
    redirect('../login.php');
}

$settings_result = mysqli_query($conn, "SELECT * FROM user_settings WHERE user_id = $user_id LIMIT 1");
$settings = mysqli_fetch_assoc($settings_result);

if(!$settings) {
    mysqli_query($conn, "INSERT INTO user_settings (user_id) VALUES ($user_id)");
    $settings_result = mysqli_query($conn, "SELECT * FROM user_settings WHERE user_id = $user_id LIMIT 1");
    $settings = mysqli_fetch_assoc($settings_result);
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['save_profile'])) {
        $full_name = clean_input($_POST['full_name']);
        $email = clean_input($_POST['email']);
        $phone = clean_input($_POST['phone']);
        $address = clean_input($_POST['address']);
        $city = clean_input($_POST['city']);
        $postal_code = clean_input($_POST['postal_code']);

        if(empty($full_name)) $errors[] = 'Full name is required';
        if(empty($email)) $errors[] = 'Email is required';
        if(empty($phone)) $errors[] = 'Phone number is required';

        $email_check = "SELECT id FROM users WHERE email = '$email' AND id != $user_id";
        $email_check_result = mysqli_query($conn, $email_check);
        if(mysqli_num_rows($email_check_result) > 0) {
            $errors[] = 'This email is already in use';
        }

        $profile_image = $provider['profile_image'];
        if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $uploaded = upload_file($_FILES['profile_image'], PROFILE_PATH);
            if(!$uploaded) {
                $errors[] = 'Profile image upload failed: ' . get_last_upload_error();
            } else {
                $profile_image = PROFILE_PATH . $uploaded;
            }
        }

        if(empty($errors)) {
            $update_query = "UPDATE users SET full_name = '$full_name', email = '$email', phone = '$phone', address = '$address', city = '$city', postal_code = '$postal_code', profile_image = '$profile_image' WHERE id = $user_id";
            if(mysqli_query($conn, $update_query)) {
                $success = 'Profile updated successfully.';
                $provider_result = mysqli_query($conn, $provider_query);
                $provider = mysqli_fetch_assoc($provider_result);
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
        }
    }

    if(isset($_POST['change_password'])) {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if(!password_verify($old_password, $provider['password'])) {
            $errors[] = 'Old password is incorrect';
        } elseif($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        } elseif(strlen($new_password) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            if(mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE id = $user_id")) {
                $success = 'Password changed successfully.';
            } else {
                $errors[] = 'Failed to change password';
            }
        }
    }

    if(isset($_POST['save_preferences'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
        $order_updates = isset($_POST['order_updates']) ? 1 : 0;
        $support_updates = isset($_POST['support_updates']) ? 1 : 0;
        $language = clean_input($_POST['language'] ?? 'en');
        $privacy_mode = clean_input($_POST['privacy_mode'] ?? 'public');

        if(!in_array($language, ['en', 'bn'], true)) {
            $language = 'en';
        }
        if(!in_array($privacy_mode, ['public', 'private'], true)) {
            $privacy_mode = 'public';
        }

        $preferences_query = "UPDATE user_settings SET email_notifications = $email_notifications, sms_notifications = $sms_notifications, order_updates = $order_updates, support_updates = $support_updates, language = '$language', privacy_mode = '$privacy_mode' WHERE user_id = $user_id";
        if(mysqli_query($conn, $preferences_query)) {
            $success = 'Preferences saved successfully.';
            $settings_result = mysqli_query($conn, "SELECT * FROM user_settings WHERE user_id = $user_id LIMIT 1");
            $settings = mysqli_fetch_assoc($settings_result);
        } else {
            $errors[] = 'Failed to save preferences.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome</a>
            <div class="ms-auto d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../contact.php" class="btn btn-light btn-sm">Contact Admin</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="services.php" class="list-group-item list-group-item-action"><i class="fas fa-briefcase me-2"></i>My Services</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-shopping-bag me-2"></i>Orders</a>
                    <a href="messages.php" class="list-group-item list-group-item-action"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action active"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="mb-4">
                    <h2 class="fw-bold mb-1">Settings</h2>
                    <p class="text-muted mb-0">Manage your account, password, and provider notifications.</p>
                </div>

                <?php if(!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            <?php foreach($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white py-3"><h5 class="fw-semibold mb-0">Account Profile</h5></div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="save_profile" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($provider['full_name']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($provider['email']); ?>">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($provider['phone']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">City</label>
                                            <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($provider['city']); ?>">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Postal Code</label>
                                            <input type="text" class="form-control" name="postal_code" value="<?php echo htmlspecialchars($provider['postal_code']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Address</label>
                                            <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($provider['address']); ?>">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i>Save Profile</button>
                                </form>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white py-3"><h5 class="fw-semibold mb-0">Security</h5></div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="change_password" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" class="form-control" name="old_password" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">New Password</label>
                                            <input type="password" class="form-control" name="new_password" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Confirm Password</label>
                                            <input type="password" class="form-control" name="confirm_password" required>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-outline-success"><i class="fas fa-key me-2"></i>Change Password</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h5 class="fw-semibold mb-0">Provider Preferences</h5></div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="save_preferences" value="1">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?php echo $settings && $settings['email_notifications'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_notifications">Email notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" <?php echo $settings && $settings['sms_notifications'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="sms_notifications">SMS notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="order_updates" id="order_updates" <?php echo $settings && $settings['order_updates'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="order_updates">Order updates</label>
                                    </div>
                                    <div class="form-check form-switch mb-4">
                                        <input class="form-check-input" type="checkbox" name="support_updates" id="support_updates" <?php echo $settings && $settings['support_updates'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="support_updates">Support updates</label>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Language</label>
                                        <select class="form-select" name="language">
                                            <option value="en" <?php echo $settings && $settings['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                            <option value="bn" <?php echo $settings && $settings['language'] === 'bn' ? 'selected' : ''; ?>>Bangla</option>
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label">Privacy Mode</label>
                                        <select class="form-select" name="privacy_mode">
                                            <option value="public" <?php echo $settings && $settings['privacy_mode'] === 'public' ? 'selected' : ''; ?>>Public</option>
                                            <option value="private" <?php echo $settings && $settings['privacy_mode'] === 'private' ? 'selected' : ''; ?>>Private</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100"><i class="fas fa-sliders-h me-2"></i>Save Preferences</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>