<?php
require_once '../includes/config.php';
require_once '../includes/order_tracking.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch provider details
$provider_query = "SELECT u.*, pd.* FROM users u 
                   JOIN provider_details pd ON u.id = pd.user_id 
                   WHERE u.id = $user_id";
$provider_result = mysqli_query($conn, $provider_query);
$provider = mysqli_fetch_assoc($provider_result);

$profile_image_path = $provider['profile_image']
    ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image'])
    : 'images/default-avatar.jpg';

if(!$provider || (int)$provider['is_approved'] !== 1) {
    $status_message = (int)$provider['is_approved'] === -1
        ? "Your provider account was not approved. Please contact support if you want to reapply."
        : "Your provider account is pending approval. You can manage services after approval.";
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Provider Access Limited - HandyHome</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body class="bg-light">
        <div class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-lg">
                        <div class="card-body p-5 text-center">
                            <i class="fas fa-info-circle fa-4x text-warning mb-4"></i>
                            <h2 class="fw-bold mb-3">Provider Access Limited</h2>
                            <p class="text-muted mb-4"><?php echo $status_message; ?></p>
                            <div class="mt-4">
                                <a href="dashboard.php" class="btn btn-outline-primary me-2">Back to Dashboard</a>
                                <a href="../contact.php" class="btn btn-primary">Contact Support</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Handle service delete
if(isset($_POST['service_action']) && isset($_POST['service_id'])) {
    $service_id = (int)$_POST['service_id'];
    $service_action = clean_input($_POST['service_action']);

    if($service_action === 'delete') {
        $service_check = "SELECT id FROM services WHERE id = $service_id AND provider_id = $user_id";
        $service_result = mysqli_query($conn, $service_check);
        if(mysqli_num_rows($service_result) === 0) {
            $error = "Service not found or not authorized.";
        } else {
            if(mysqli_query($conn, "DELETE FROM services WHERE id = $service_id")) {
                $success = "Service deleted successfully.";
            } else {
                $error = "Failed to delete service. Please try again.";
            }
        }
    }
}

// Handle bid actions
if(isset($_POST['bid_action']) && isset($_POST['bid_id'])) {
    $bid_id = (int)clean_input($_POST['bid_id']);
    $bid_action = clean_input($_POST['bid_action']);

    $bid_check = "SELECT b.id, b.service_id FROM service_bids b 
                  JOIN services s ON b.service_id = s.id
                  WHERE b.id = $bid_id AND s.provider_id = $user_id";
    $bid_result = mysqli_query($conn, $bid_check);
    $bid_row = mysqli_fetch_assoc($bid_result);

    if(!$bid_row) {
        $error = "Bid not found or not authorized.";
    } else {
        $service_id = (int)$bid_row['service_id'];
        if($bid_action === 'accept') {
            $bid_details_query = "SELECT b.*, s.price, s.delivery_time, s.provider_id,
                                 c.full_name AS customer_name, c.phone AS customer_phone,
                                 c.address AS customer_address, c.city AS customer_city, c.postal_code AS customer_postal_code
                                 FROM service_bids b
                                 JOIN services s ON b.service_id = s.id
                                 JOIN users c ON b.customer_id = c.id
                                 WHERE b.id = $bid_id AND s.provider_id = $user_id LIMIT 1";
            $bid_details_result = mysqli_query($conn, $bid_details_query);
            $bid_details = $bid_details_result ? mysqli_fetch_assoc($bid_details_result) : null;

            if(!$bid_details) {
                $error = "Bid details could not be loaded.";
            } else {
                $existing_order_query = "SELECT id FROM orders WHERE customer_id = {$bid_details['customer_id']} AND provider_id = {$bid_details['provider_id']} AND service_id = $service_id AND status IN ('pending', 'confirmed', 'in_progress', 'completed') LIMIT 1";
                $existing_order_result = mysqli_query($conn, $existing_order_query);
                $existing_order = $existing_order_result ? mysqli_fetch_assoc($existing_order_result) : null;

                mysqli_begin_transaction($conn);

                $bid_update_ok = mysqli_query($conn, "UPDATE service_bids SET status = 'accepted' WHERE id = $bid_id AND status = 'pending'");
                $other_bids_ok = mysqli_query($conn, "UPDATE service_bids SET status = 'rejected' WHERE service_id = $service_id AND id <> $bid_id AND status = 'pending'");
                $order_ok = true;

                if(!$existing_order) {
                    $order_number = 'HH-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                    $customer_address = mysqli_real_escape_string($conn, trim((string)$bid_details['customer_address']));
                    if($customer_address === '') {
                        $customer_address = 'Address not provided';
                    }
                    $customer_city = mysqli_real_escape_string($conn, trim((string)$bid_details['customer_city']));
                    $customer_postal_code = mysqli_real_escape_string($conn, trim((string)$bid_details['customer_postal_code']));
                    $customer_phone = mysqli_real_escape_string($conn, trim((string)$bid_details['customer_phone']));
                    if($customer_phone === '') {
                        $customer_phone = '0000000000';
                    }

                    $order_amount = (float)$bid_details['bid_amount'];
                    $service_charge = $order_amount * 0.05; // 5% Platform Fee
                    $insert_order = "INSERT INTO orders (
                        order_number, customer_id, provider_id, service_id,
                        scheduled_date, scheduled_time, address, city, postal_code, phone,
                        additional_notes, status, payment_status, payment_method,
                        total_amount, service_charge, discount_amount, final_amount
                    ) VALUES (
                        '$order_number', {$bid_details['customer_id']}, {$bid_details['provider_id']}, $service_id,
                        NULL, NULL, '$customer_address', '$customer_city', '$customer_postal_code', '$customer_phone',
                        'Accepted from provider bids', 'confirmed', 'pending', NULL,
                        $order_amount, $service_charge, 0, $order_amount
                    )";
                    $order_ok = mysqli_query($conn, $insert_order);
                    $new_order_id = $order_ok ? mysqli_insert_id($conn) : 0;

                    if($order_ok && $new_order_id > 0) {
                        record_order_status_change($new_order_id, null, 'confirmed', $user_id, 'Bid accepted and converted to order');
                    }
                }

                if($bid_update_ok && $other_bids_ok && $order_ok) {
                    mysqli_commit($conn);
                    $success = $existing_order ? "Bid accepted. Existing order already exists." : "Bid accepted and order created.";
                } else {
                    mysqli_rollback($conn);
                    $error = "Failed to accept bid and create order.";
                }
            }
        } elseif($bid_action === 'reject') {
            mysqli_query($conn, "UPDATE service_bids SET status = 'rejected' WHERE id = $bid_id AND status = 'pending'");
            $success = "Bid rejected.";
        }
    }
}

$services_query = "SELECT s.*, sc.category_name,
                   (SELECT COUNT(*) FROM service_bids b WHERE b.service_id = s.id) as bid_count
                   FROM services s
                   JOIN service_categories sc ON s.category_id = sc.id
                   WHERE s.provider_id = $user_id
                   ORDER BY s.created_at DESC";
$services_result = mysqli_query($conn, $services_query);

$bids_query = "SELECT b.*, s.title as service_title, u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone, u.address as customer_address, u.city as customer_city
               FROM service_bids b
               JOIN services s ON b.service_id = s.id
               JOIN users u ON b.customer_id = u.id
               WHERE b.provider_id = $user_id
               ORDER BY b.created_at DESC";
$bids_result = mysqli_query($conn, $bids_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Services - HandyHome</title>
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
                            <li><hr class="dropdown-divider"></li>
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
                    <a href="services.php" class="list-group-item list-group-item-action active">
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
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold mb-0">My Services</h2>
                    <a href="add-service.php" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Add Service
                    </a>
                </div>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-semibold mb-0">Your Services</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Bids</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($services_result) > 0): ?>
                                        <?php while($service = mysqli_fetch_assoc($services_result)): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $service['service_image'] ? '../' . $service['service_image'] : '../images/default-service.jpg'; ?>" 
                                                             class="rounded me-2" width="50" height="40" alt="Service">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo $service['title']; ?></div>
                                                            <small class="text-muted"><?php echo substr($service['short_description'], 0, 40); ?>...</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo $service['category_name']; ?></td>
                                                <td>৳<?php echo number_format($service['price'], 0); ?></td>
                                                <td><?php echo (int)$service['bid_count']; ?></td>
                                                <td>
                                                    <?php if((int)$service['is_active'] === 1): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small><?php echo date('M d, Y', strtotime($service['created_at'])); ?></small></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                        <input type="hidden" name="service_action" value="delete">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this service? This will remove all related bids and orders.');">
                                                            Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No services added yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-semibold mb-0">Customer Bids</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Customer</th>
                                        <th>Bid Amount</th>
                                        <th>Message</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($bids_result) > 0): ?>
                                        <?php while($bid = mysqli_fetch_assoc($bids_result)): ?>
                                            <tr>
                                                <td><?php echo $bid['service_title']; ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?php echo $bid['customer_name']; ?></div>
                                                    <small class="text-muted d-block"><i class="fas fa-phone me-1"></i><?php echo $bid['customer_phone']; ?></small>
                                                    <small class="text-muted d-block"><i class="fas fa-map-marker-alt me-1"></i><?php echo $bid['customer_address']; ?><?php echo $bid['customer_city'] ? ', '.$bid['customer_city'] : ''; ?></small>
                                                </td>
                                                <td>৳<?php echo number_format($bid['bid_amount'], 0); ?></td>
                                                <td><small><?php echo $bid['message'] ? htmlspecialchars($bid['message']) : '<span class="text-muted">No message</span>'; ?></small></td>
                                                <td>
                                                    <?php if($bid['status'] === 'accepted'): ?>
                                                        <span class="badge bg-success">Accepted</span>
                                                    <?php elseif($bid['status'] === 'rejected'): ?>
                                                        <span class="badge bg-danger">Rejected</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if($bid['status'] === 'pending'): ?>
                                                        <div class="d-flex gap-2">
                                                            <form method="POST">
                                                                <input type="hidden" name="bid_id" value="<?php echo $bid['id']; ?>">
                                                                <input type="hidden" name="bid_action" value="accept">
                                                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Accept this bid?')">
                                                                    Accept
                                                                </button>
                                                            </form>
                                                            <form method="POST">
                                                                <input type="hidden" name="bid_id" value="<?php echo $bid['id']; ?>">
                                                                <input type="hidden" name="bid_action" value="reject">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this bid?')">
                                                                    Reject
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted">No action</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No bids yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
