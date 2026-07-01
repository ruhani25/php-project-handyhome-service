<?php
require_once '../includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Fetch provider details
$provider_query = "SELECT u.*, pd.* FROM users u 
                   JOIN provider_details pd ON u.id = pd.user_id 
                   WHERE u.id = $user_id";
$provider_result = mysqli_query($conn, $provider_query);
$provider = mysqli_fetch_assoc($provider_result);

if(!$provider) {
    redirect('dashboard.php');
}

$profile_image_path = $provider['profile_image']
    ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image'])
    : 'images/default-avatar.jpg';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['save_profile'])) {
        $full_name = clean_input($_POST['full_name'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $address = clean_input($_POST['address'] ?? '');
        $city = clean_input($_POST['city'] ?? '');
        $postal_code = clean_input($_POST['postal_code'] ?? '');
        $latitude = clean_input($_POST['latitude'] ?? '');
        $longitude = clean_input($_POST['longitude'] ?? '');
        $business_name = clean_input($_POST['business_name'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $experience_years = (int)clean_input($_POST['experience_years'] ?? 0);
        $bank_name = clean_input($_POST['bank_name'] ?? '');
        $bank_account = clean_input($_POST['bank_account'] ?? '');
        $account_holder_name = clean_input($_POST['account_holder_name'] ?? '');

        if(empty($full_name)) $errors[] = "Full name is required";
        if(empty($phone)) $errors[] = "Phone number is required";
        if(empty($business_name)) $errors[] = "Business name is required";

        $profile_image = $provider['profile_image'];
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

            $update_user = "UPDATE users SET 
                            full_name = '$full_name',
                            phone = '$phone',
                            address = '$address',
                            city = '$city',
                            postal_code = '$postal_code',
                            latitude = $lat_val,
                            longitude = $lng_val,
                            profile_image = '$profile_image'
                            WHERE id = $user_id";

            $update_provider = "UPDATE provider_details SET 
                                business_name = '$business_name',
                                description = '$description',
                                experience_years = $experience_years,
                                bank_name = '$bank_name',
                                bank_account = '$bank_account',
                                account_holder_name = '$account_holder_name'
                                WHERE user_id = $user_id";

            if(mysqli_query($conn, $update_user) && mysqli_query($conn, $update_provider)) {
                $success = "Profile updated successfully.";
                $provider_result = mysqli_query($conn, $provider_query);
                $provider = mysqli_fetch_assoc($provider_result);
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        }
    }

    if(isset($_POST['change_password'])) {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if(!password_verify($old_password, $provider['password'])) {
            $errors[] = "Old password is incorrect";
        } elseif($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } elseif(strlen($new_password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            if(mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE id = $user_id")) {
                $success = "Password changed successfully.";
            } else {
                $errors[] = "Failed to change password. Please try again.";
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
    <title>My Profile - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-home-lg-alt"></i> HandyHome
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                               <img src="<?php echo '../' . $profile_image_path; ?>" 
                                 alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo $provider['business_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="services.php"><i class="fas fa-briefcase me-2"></i>My Services</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>Orders</a></li>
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
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="services.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>My Services
                    </a>
                    <a href="add-service.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus-circle me-2"></i>Add Service
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>Orders
                    </a>
                    <a href="earnings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-dollar-sign me-2"></i>Earnings
                    </a>
                    <a href="reviews.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>Reviews
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-user me-2"></i>Profile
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

            <div class="col-lg-10 col-md-9 py-4">
                <h2 class="fw-bold mb-4">My Profile</h2>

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
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="save_profile" value="1">
                            <div class="row g-4">
                                <div class="col-lg-4">
                                    <div class="text-center">
                                        <img src="<?php echo '../' . $profile_image_path; ?>" 
                                             alt="Profile" class="rounded-circle mb-3" width="140" height="140">
                                        <div class="mb-3">
                                            <label class="form-label">Update Profile Photo</label>
                                            <input type="file" name="profile_image" class="form-control" accept="image/*">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <h5 class="fw-semibold mb-3">Personal Details</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" name="full_name" class="form-control" required value="<?php echo $provider['full_name']; ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="text" name="phone" class="form-control" required value="<?php echo $provider['phone']; ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control" rows="2"><?php echo $provider['address']; ?></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">City</label>
                                            <input type="text" name="city" class="form-control" value="<?php echo $provider['city']; ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Postal Code</label>
                                            <input type="text" name="postal_code" class="form-control" value="<?php echo $provider['postal_code']; ?>">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="latitude" class="form-label">Latitude</label>
                                            <input type="text" class="form-control bg-light" id="latitude" name="latitude" value="<?php echo isset($provider['latitude']) ? htmlspecialchars($provider['latitude']) : ''; ?>" readonly>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="longitude" class="form-label">Longitude</label>
                                            <input type="text" class="form-control bg-light" id="longitude" name="longitude" value="<?php echo isset($provider['longitude']) ? htmlspecialchars($provider['longitude']) : ''; ?>" readonly>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <button type="button" class="btn btn-outline-info btn-sm" onclick="getLocation()">
                                                <i class="fas fa-map-marker-alt me-1"></i> Get My Current Location
                                            </button>
                                            <span class="small ms-2" id="location-status"></span>
                                        </div>
                                    </div>

                                    <hr class="my-4">

                                    <h5 class="fw-semibold mb-3">Business Details</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Business Name</label>
                                        <input type="text" name="business_name" class="form-control" required value="<?php echo $provider['business_name']; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Business Description</label>
                                        <textarea name="description" class="form-control" rows="3"><?php echo $provider['description']; ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Years of Experience</label>
                                        <input type="number" name="experience_years" class="form-control" min="0" value="<?php echo $provider['experience_years']; ?>">
                                    </div>

                                    <hr class="my-4">

                                    <h5 class="fw-semibold mb-3">Payout Details</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Bank Name</label>
                                            <input type="text" name="bank_name" class="form-control" value="<?php echo $provider['bank_name']; ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Bank Account</label>
                                            <input type="text" name="bank_account" class="form-control" value="<?php echo $provider['bank_account']; ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Account Holder Name</label>
                                        <input type="text" name="account_holder_name" class="form-control" value="<?php echo $provider['account_holder_name']; ?>">
                                    </div>

                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-semibold mb-0">Change Password</h5>
                    </div>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
