<?php
require_once 'includes/config.php';
require_once 'includes/order_tracking.php';

// Check if user is logged in
if(!is_logged_in() || !is_customer()) {
    $_SESSION['redirect'] = $_SERVER['REQUEST_URI'];
    redirect('login.php');
}

$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_bid = isset($_GET['bid']) ? (int)$_GET['bid'] : 0;
$user_id = $_SESSION['user_id'];

// Fetch service details
$service_query = "SELECT s.*, u.full_name as provider_name 
                  FROM services s 
                  JOIN users u ON s.provider_id = u.id 
                  WHERE s.id = $service_id";
$service_result = mysqli_query($conn, $service_query);
$service = mysqli_fetch_assoc($service_result);

if(!$service) {
    redirect('services.php');
}

// Fetch user details for auto-filling form
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

$errors = [];
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $city = clean_input($_POST['city']);
    $postal_code = clean_input($_POST['postal_code']);
    $message = clean_input($_POST['message']);

    if(empty($phone)) $errors[] = "Phone number is required.";
    if(empty($address)) $errors[] = "Address is required.";

    if(empty($errors)) {
        // Update user profile so provider can see the latest info
        $update_user = "UPDATE users SET phone = '$phone', address = '$address', city = '$city', postal_code = '$postal_code' WHERE id = $user_id";
        mysqli_query($conn, $update_user);

        if($is_bid) {
            $bid_amount = (float)$_POST['bid_amount'];
            if($bid_amount <= 0) {
                $errors[] = "Please enter a valid bid amount.";
            } else {
                $check_bid = mysqli_query($conn, "SELECT id FROM service_bids WHERE service_id = $service_id AND customer_id = $user_id AND status = 'pending'");
                if(mysqli_num_rows($check_bid) > 0) {
                    $errors[] = "You already have a pending bid for this service.";
                } else {
                    $insert_bid = "INSERT INTO service_bids (service_id, provider_id, customer_id, bid_amount, message) 
                                   VALUES ($service_id, {$service['provider_id']}, $user_id, $bid_amount, '$message')";
                    if(mysqli_query($conn, $insert_bid)) {
                        $success = "Your bid has been submitted! The provider will review it shortly.";
                    } else {
                        $errors[] = "Failed to submit bid.";
                    }
                }
            }
        } else {
            // Direct Booking / Take Service
            $order_number = 'HH-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $total_amount = $service['price'];
            $service_charge = $total_amount * 0.05; // 5% Platform Fee

            $insert_order = "INSERT INTO orders (order_number, customer_id, provider_id, service_id, address, city, postal_code, phone, additional_notes, status, total_amount, service_charge, final_amount) 
                             VALUES ('$order_number', $user_id, {$service['provider_id']}, $service_id, '$address', '$city', '$postal_code', '$phone', '$message', 'pending', $total_amount, $service_charge, $total_amount)";
            if(mysqli_query($conn, $insert_order)) {
                $new_order_id = mysqli_insert_id($conn);
                if (function_exists('record_order_status_change')) {
                    record_order_status_change($new_order_id, null, 'pending', $user_id, 'Service booked');
                }
                $success = "Service booked successfully! Waiting for provider confirmation.";
            } else {
                $errors[] = "Failed to book service.";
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
    <title><?php echo $is_bid ? 'Bid on Service' : 'Book Service'; ?> - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.php">
                <i class="fas fa-home-lg-alt text-primary"></i> HandyHome
            </a>
            <div class="d-flex gap-2">
                <a href="customer/dashboard.php" class="btn btn-outline-primary">Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h4 class="fw-bold mb-0"><?php echo $is_bid ? 'Submit Your Bid' : 'Confirm Your Booking'; ?></h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if(!empty($errors)): ?>
                            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error) echo "<li>$error</li>"; ?></ul></div>
                        <?php endif; ?>

                        <?php if($success): ?>
                            <div class="alert alert-success text-center py-5">
                                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                                <h4><?php echo $success; ?></h4>
                                <a href="customer/dashboard.php" class="btn btn-primary mt-3">Go to Dashboard</a>
                            </div>
                        <?php else: ?>
                            <div class="d-flex align-items-center mb-4 p-3 bg-light rounded">
                                <img src="<?php echo $service['service_image'] ? $service['service_image'] : 'images/default-service.jpg'; ?>" alt="Service" class="rounded me-3" width="80" height="80" style="object-fit: cover;">
                                <div>
                                    <h5 class="fw-bold mb-1"><?php echo $service['title']; ?></h5>
                                    <p class="text-muted mb-0">Provider: <?php echo $service['provider_name']; ?></p>
                                    <span class="badge bg-primary mt-1">Listed Price: ৳<?php echo number_format($service['price'], 0); ?></span>
                                </div>
                            </div>

                            <form method="POST">
                                <?php if($is_bid): ?>
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-primary">Your Proposed Price (৳) *</label>
                                    <input type="number" name="bid_amount" class="form-control form-control-lg border-primary" min="1" required placeholder="Enter amount">
                                </div>
                                <?php endif; ?>

                                <h5 class="fw-semibold mb-3">Contact & Location Details</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Phone Number *</label><input type="text" name="phone" class="form-control" required value="<?php echo $user['phone']; ?>"></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">City *</label><input type="text" name="city" class="form-control" required value="<?php echo $user['city']; ?>"></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-8 mb-3"><label class="form-label">Full Address *</label><input type="text" name="address" class="form-control" required value="<?php echo $user['address']; ?>"></div>
                                    <div class="col-md-4 mb-3"><label class="form-label">Postal Code</label><input type="text" name="postal_code" class="form-control" value="<?php echo $user['postal_code']; ?>"></div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Message / Additional Notes</label>
                                    <textarea name="message" class="form-control" rows="3" placeholder="Tell the provider any specific details about the job..."></textarea>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg"><?php echo $is_bid ? 'Submit Bid' : 'Confirm Booking (৳' . number_format($service['price'], 0) . ')'; ?></button>
                                    <a href="service-detail.php?id=<?php echo $service_id; ?>" class="btn btn-outline-secondary">Cancel</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>