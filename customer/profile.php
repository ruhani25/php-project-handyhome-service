<?php
require_once '../includes/config.php';

// Check if user is logged in and is a customer
if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Fetch user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if(!$user) {
    redirect('../login.php');
}

// Handle profile update or password change
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['save_profile'])) {
        $full_name = clean_input($_POST['full_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $address = clean_input($_POST['address'] ?? '');
        $city = clean_input($_POST['city'] ?? '');
        $postal_code = clean_input($_POST['postal_code'] ?? '');
        $latitude = clean_input($_POST['latitude'] ?? '');
        $longitude = clean_input($_POST['longitude'] ?? '');

        if(empty($full_name)) $errors[] = "Full name is required";
        if(empty($email)) $errors[] = "Email is required";
        if(empty($phone)) $errors[] = "Phone number is required";

        // Check if email is already in use (by another user)
        $email_check = "SELECT id FROM users WHERE email = '$email' AND id != $user_id";
        $email_check_result = mysqli_query($conn, $email_check);
        if(mysqli_num_rows($email_check_result) > 0) {
            $errors[] = "This email is already in use";
        }

        // Handle profile image upload
        $profile_image = $user['profile_image'];
        if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $uploaded = upload_file($_FILES['profile_image'], PROFILE_PATH);
            if(!$uploaded) {
                $errors[] = "Profile image upload failed: " . get_last_upload_error();
            } else {
                $profile_image = PROFILE_PATH . $uploaded;
            }
        }

        if(empty($errors)) {
            $lat_val = is_numeric($latitude) ? $latitude : "NULL";
            $lng_val = is_numeric($longitude) ? $longitude : "NULL";

            $update_query = "UPDATE users SET 
                            full_name = '$full_name',
                            email = '$email',
                            phone = '$phone',
                            address = '$address',
                            city = '$city',
                            postal_code = '$postal_code',
                            latitude = $lat_val,
                            longitude = $lng_val,
                            profile_image = '$profile_image'
                            WHERE id = $user_id";

            if(mysqli_query($conn, $update_query)) {
                $success = "Profile updated successfully!";
                // Refresh user data
                $user_result = mysqli_query($conn, $user_query);
                $user = mysqli_fetch_assoc($user_result);
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        }
    }

    if(isset($_POST['change_password'])) {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if(!password_verify($old_password, $user['password'])) {
            $errors[] = "Old password is incorrect";
        } elseif($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } elseif(strlen($new_password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $password_query = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";

            if(mysqli_query($conn, $password_query)) {
                $success = "Password changed successfully!";
            } else {
                $errors[] = "Failed to change password";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-home-lg-alt"></i> HandyHome
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../services.php">
                            <i class="fas fa-th-large me-1"></i>Browse Services
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <img src="<?php echo $user['profile_image'] ? '../' . $user['profile_image'] : '../images/default-avatar.jpg'; ?>" 
                                 alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo $user['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="favorites.php"><i class="fas fa-heart me-2"></i>Favorites</a></li>
                            <li><a class="dropdown-item" href="messages.php"><i class="fas fa-comments me-2"></i>Messages</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="messages.php?support=1"><i class="fas fa-headset me-2"></i>Contact Admin</a></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                    </a>
                    <a href="favorites.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-heart me-2"></i>Favorites
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-user me-2"></i>My Profile
                    </a>
                    <a href="messages.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-comments me-2"></i>Messages
                    </a>
                    <a href="settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog me-2"></i>Settings
                    </a>
                    <a href="messages.php?support=1" class="list-group-item list-group-item-action">
                        <i class="fas fa-headset me-2"></i>Contact Admin
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 py-4">
                <?php if(!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="fw-semibold mb-2">Please fix the following errors:</div>
                        <ul class="mb-0">
                            <?php foreach($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="fw-bold mb-1">Edit Profile</h2>
                        <p class="text-muted">Manage your account information</p>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="fw-semibold mb-0">Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="profile_image" class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                                        <small class="text-muted">Accepted formats: JPG, JPEG, PNG, GIF (Max 5MB)</small>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="full_name" class="form-label">Full Name *</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email Address *</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone Number *</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city" 
                                                   value="<?php echo htmlspecialchars($user['city']); ?>">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="postal_code" class="form-label">Postal Code</label>
                                            <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                                   value="<?php echo htmlspecialchars($user['postal_code']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="address" class="form-label">Address</label>
                                            <input type="text" class="form-control" id="address" name="address" 
                                                   value="<?php echo htmlspecialchars($user['address']); ?>">
                                        </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="latitude" class="form-label">Latitude</label>
                                        <input type="text" class="form-control bg-light" id="latitude" name="latitude" value="<?php echo isset($user['latitude']) ? htmlspecialchars($user['latitude']) : ''; ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="longitude" class="form-label">Longitude</label>
                                        <input type="text" class="form-control bg-light" id="longitude" name="longitude" value="<?php echo isset($user['longitude']) ? htmlspecialchars($user['longitude']) : ''; ?>" readonly>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <button type="button" class="btn btn-outline-info btn-sm" onclick="getLocation()">
                                            <i class="fas fa-map-marker-alt me-1"></i> Get My Current Location
                                        </button>
                                        <span class="small ms-2" id="location-status"></span>
                                    </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="fw-semibold mb-0">Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="old_password" class="form-label">Current Password *</label>
                                        <input type="password" class="form-control" id="old_password" name="old_password" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="new_password" class="form-label">New Password *</label>
                                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                                            <small class="text-muted">Minimum 6 characters</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        </div>
                                    </div>

                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Summary Card -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <img src="<?php echo $user['profile_image'] ? '../' . $user['profile_image'] : '../images/default-avatar.jpg'; ?>" 
                                     alt="Profile" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                                <h5 class="fw-bold"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                                <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                                <div class="badge bg-primary mb-3">Customer</div>
                                <hr>
                                <div class="text-start">
                                    <p class="mb-2">
                                        <strong><i class="fas fa-phone me-2 text-primary"></i>Phone:</strong>
                                        <?php echo htmlspecialchars($user['phone']); ?>
                                    </p>
                                    <p class="mb-2">
                                        <strong><i class="fas fa-map-marker-alt me-2 text-primary"></i>City:</strong>
                                        <?php echo $user['city'] ? htmlspecialchars($user['city']) : 'Not specified'; ?>
                                    </p>
                                    <p class="mb-2">
                                        <strong><i class="fas fa-envelope me-2 text-primary"></i>Postal Code:</strong>
                                        <?php echo $user['postal_code'] ? htmlspecialchars($user['postal_code']) : 'Not specified'; ?>
                                    </p>
                                    <p class="mb-0">
                                        <strong><i class="fas fa-calendar-alt me-2 text-primary"></i>Member Since:</strong>
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </p>
                                </div>
                                <hr>
                                <div>
                                    <?php if($user['is_verified']): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check-circle me-1"></i>Email Verified
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-exclamation-circle me-1"></i>Email Not Verified
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Account Info Card -->
                        <div class="card border-0 shadow-sm mt-3">
                            <div class="card-header bg-white py-3">
                                <h6 class="fw-semibold mb-0">Account Status</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <span class="badge bg-info">Account Type: Customer</span>
                                </div>
                                <?php if($user['is_active']): ?>
                                    <div>
                                        <span class="badge bg-success">Status: Active</span>
                                    </div>
                                <?php else: ?>
                                    <div>
                                        <span class="badge bg-danger">Status: Inactive</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/main.js"></script>
    <script>
        function getLocation() {
            const status = document.getElementById('location-status');
            if (navigator.geolocation) {
                status.textContent = "Locating...";
                status.className = "small ms-2 text-info";
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('latitude').value = position.coords.latitude;
                    document.getElementById('longitude').value = position.coords.longitude;
                    status.textContent = "Location updated! Remember to click Save Changes.";
                    status.className = "small ms-2 text-success fw-bold";
                }, function(error) {
                    status.textContent = "Error: " + error.message;
                    status.className = "small ms-2 text-danger";
                });
            } else {
                status.textContent = "Geolocation is not supported by this browser.";
            }
        }
    </script>
</body>
</html>
