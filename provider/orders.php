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
        : "Your provider account is pending approval. You can manage orders after approval.";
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

// Handle order actions
if(isset($_POST['order_action']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $order_action = clean_input($_POST['order_action']);
    $cancel_reason = isset($_POST['cancel_reason']) ? clean_input($_POST['cancel_reason']) : '';

    $action_result = provider_update_order_status($order_id, $user_id, $order_action, $cancel_reason);
    if($action_result['success']) {
        $success = $action_result['message'];
    } else {
        $error = $action_result['message'];
    }
}

$orders_query = "SELECT o.*, s.title as service_title, s.service_image, 
                u.full_name as customer_name, u.phone as customer_phone
                FROM orders o
                JOIN services s ON o.service_id = s.id
                JOIN users u ON o.customer_id = u.id
                WHERE o.provider_id = $user_id
                ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - HandyHome</title>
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
                    <a href="orders.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-shopping-bag me-2"></i>Orders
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
                <h2 class="fw-bold mb-4">Orders</h2>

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

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Service</th>
                                        <th>Customer</th>
                                        <th>Schedule</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($orders_result) > 0): ?>
                                        <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                                            <?php
                                            $status_class = '';
                                            switch($order['status']) {
                                                case 'pending': $status_class = 'status-pending'; break;
                                                case 'confirmed': $status_class = 'status-confirmed'; break;
                                                case 'in_progress': $status_class = 'status-confirmed'; break;
                                                case 'completed': $status_class = 'status-completed'; break;
                                                case 'cancelled': $status_class = 'status-cancelled'; break;
                                                default: $status_class = 'status-pending'; break;
                                            }
                                            ?>
                                            <tr>
                                                <td><strong><?php echo $order['order_number']; ?></strong></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $order['service_image'] ? '../' . $order['service_image'] : '../images/default-service.jpg'; ?>" 
                                                             class="rounded me-2" width="50" height="40" alt="Service">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo $order['service_title']; ?></div>
                                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold"><?php echo $order['customer_name']; ?></div>
                                                    <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php echo $order['scheduled_date'] ? date('M d, Y', strtotime($order['scheduled_date'])) : 'Not set'; ?><br>
                                                        <?php echo $order['scheduled_time'] ? date('h:i A', strtotime($order['scheduled_time'])) : ''; ?>
                                                    </small>
                                                </td>
                                                <td><strong>৳<?php echo number_format($order['final_amount'], 0); ?></strong></td>
                                                <td>
                                                    <span class="status-badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if($order['status'] === 'pending'): ?>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            <form method="POST">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                <input type="hidden" name="order_action" value="accept">
                                                                <button type="submit" class="btn btn-sm btn-success">Accept</button>
                                                            </form>
                                                            <form method="POST">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                <input type="hidden" name="order_action" value="reject">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                                            </form>
                                                            <form method="POST" class="cancel-order-form">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                <input type="hidden" name="order_action" value="cancel">
                                                                <input type="hidden" name="cancel_reason" value="">
                                                                <button type="submit" class="btn btn-sm btn-outline-secondary cancel-order-btn">Cancel</button>
                                                            </form>
                                                        </div>
                                                    <?php elseif($order['status'] === 'confirmed'): ?>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            <form method="POST">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                <input type="hidden" name="order_action" value="in_progress">
                                                                <button type="submit" class="btn btn-sm btn-primary">Start</button>
                                                            </form>
                                                            <form method="POST" class="cancel-order-form">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                <input type="hidden" name="order_action" value="cancel">
                                                                <input type="hidden" name="cancel_reason" value="">
                                                                <button type="submit" class="btn btn-sm btn-outline-secondary cancel-order-btn">Cancel</button>
                                                            </form>
                                                        </div>
                                                    <?php elseif($order['status'] === 'in_progress'): ?>
                                                        <form method="POST">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <input type="hidden" name="order_action" value="complete">
                                                            <button type="submit" class="btn btn-sm btn-success">Complete</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-muted">No action</span>
                                                    <?php endif; ?>
                                                    <div class="mt-2">
                                                        <a href="order-detail.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-outline-primary">Track</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No orders yet.</td>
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
    <script>
        document.querySelectorAll('.cancel-order-btn').forEach(function(button) {
            button.addEventListener('click', function(event) {
                event.preventDefault();
                var reason = prompt('Please enter a cancellation reason:');
                if(!reason) {
                    return;
                }
                var form = button.closest('form');
                form.querySelector('input[name="cancel_reason"]').value = reason;
                form.submit();
            });
        });
    </script>
</body>
</html>
