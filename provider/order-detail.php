<?php
require_once '../includes/config.php';
require_once '../includes/order_tracking.php';

if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$success = '';
$error = '';
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($order_id <= 0) {
    redirect('orders.php');
}

$provider_query = "SELECT u.*, pd.* FROM users u
                   JOIN provider_details pd ON u.id = pd.user_id
                   WHERE u.id = $user_id";
$provider_result = mysqli_query($conn, $provider_query);
$provider = mysqli_fetch_assoc($provider_result);

$profile_image_path = $provider['profile_image']
    ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image'])
    : 'images/default-avatar.jpg';

if(!$provider || (int)$provider['is_approved'] !== 1) {
    redirect('dashboard.php');
}

if(isset($_POST['order_action']) && isset($_POST['order_id'])) {
    $action_result = provider_update_order_status((int)$_POST['order_id'], $user_id, $_POST['order_action'], $_POST['cancel_reason'] ?? '');
    if($action_result['success']) {
        $success = $action_result['message'];
    } else {
        $error = $action_result['message'];
    }
}

$order_query = "SELECT o.*, s.title AS service_title, s.description AS service_description, s.service_image,
                u.full_name AS customer_name, u.phone AS customer_phone, u.profile_image AS customer_image
                FROM orders o
                JOIN services s ON o.service_id = s.id
                JOIN users u ON o.customer_id = u.id
                WHERE o.id = $order_id AND o.provider_id = $user_id LIMIT 1";
$order_result = mysqli_query($conn, $order_query);
$order = mysqli_fetch_assoc($order_result);

if(!$order) {
    redirect('orders.php');
}

$history_rows = array();
$history_result = fetch_order_status_history($order_id);
if($history_result) {
    while($history_row = mysqli_fetch_assoc($history_result)) {
        $history_rows[] = $history_row;
    }
}

if(empty($history_rows)) {
    $history_rows[] = array(
        'previous_status' => null,
        'new_status' => $order['status'],
        'changed_by_name' => 'System',
        'changed_by_role' => 'system',
        'change_note' => 'Tracking started after the order was created.',
        'created_at' => $order['created_at']
    );
}

$tracking_stages = get_order_tracking_stages();
$current_stage_index = order_status_stage_index($order['status']);
$progress_percent = order_status_progress_percent($order['status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Tracking - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <img src="<?php echo '../' . $profile_image_path; ?>" alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo htmlspecialchars($provider['business_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>Orders</a></li>
                            <li><a class="dropdown-item" href="messages.php"><i class="fas fa-comments me-2"></i>Messages</a></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <p class="text-muted mb-1">Order <?php echo htmlspecialchars($order['order_number']); ?></p>
                <h2 class="fw-bold mb-0"><?php echo htmlspecialchars($order['service_title']); ?></h2>
            </div>
            <div class="d-flex gap-2">
                <a href="orders.php" class="btn btn-outline-light text-dark border"><i class="fas fa-arrow-left me-2"></i>Back to Orders</a>
                <a href="messages.php?customer_id=<?php echo (int)$order['customer_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-success"><i class="fas fa-comments me-2"></i>Message Customer</a>
            </div>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                            <div>
                                <span class="badge <?php echo order_status_badge_class($order['status']); ?> mb-2"><?php echo order_status_label($order['status']); ?></span>
                                <h4 class="fw-bold mb-1">Tracking progress</h4>
                                <p class="text-muted mb-0">Update the order status as the job moves forward.</p>
                            </div>
                            <div class="text-end">
                                <div class="display-6 fw-bold text-success mb-0"><?php echo (int)$progress_percent; ?>%</div>
                                <small class="text-muted">Current progress</small>
                            </div>
                        </div>

                        <div class="progress mb-4" style="height: 10px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo (int)$progress_percent; ?>%;" aria-valuenow="<?php echo (int)$progress_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>

                        <div class="row g-3">
                            <?php foreach($tracking_stages as $stage_key => $stage): ?>
                                <?php $stage_index = order_status_stage_index($stage_key); $is_complete = $current_stage_index > $stage_index || $order['status'] === $stage_key; $is_active = $order['status'] === $stage_key; ?>
                                <div class="col-md-6">
                                    <div class="border rounded-4 p-3 h-100 <?php echo $is_active ? 'border-success bg-success bg-opacity-10' : ($is_complete ? 'border-primary bg-primary bg-opacity-10' : 'border-light'); ?>">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="me-3 text-<?php echo $is_complete ? 'success' : ($is_active ? 'success' : 'muted'); ?>">
                                                <i class="fas <?php echo $stage['icon']; ?> fa-lg"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($stage['label']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($stage['description']); ?></small>
                                            </div>
                                        </div>
                                        <small class="text-muted"><?php echo $is_complete ? 'Completed stage' : ($is_active ? 'Current stage' : 'Upcoming stage'); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-semibold mb-0">Status History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Updated By</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($history_rows as $history): ?>
                                        <tr>
                                            <td><small><?php echo date('M d, Y h:i A', strtotime($history['created_at'])); ?></small></td>
                                            <td><span class="badge <?php echo order_status_badge_class($history['new_status']); ?>"><?php echo order_status_label($history['new_status']); ?></span></td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($history['changed_by_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($history['changed_by_role']); ?></small>
                                            </td>
                                            <td><small class="text-muted"><?php echo htmlspecialchars($history['change_note'] ? $history['change_note'] : 'Status updated.'); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Update Status</h5>

                        <?php if($order['status'] === 'pending'): ?>
                            <form method="POST" class="d-grid gap-2">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                <input type="hidden" name="order_action" value="accept">
                                <button type="submit" class="btn btn-success">Accept Order</button>
                            </form>
                            <form method="POST" class="d-grid gap-2 mt-2 cancel-order-form">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                <input type="hidden" name="order_action" value="cancel">
                                <input type="hidden" name="cancel_reason" value="">
                                <button type="submit" class="btn btn-outline-danger cancel-order-btn">Reject Order</button>
                            </form>
                        <?php elseif($order['status'] === 'confirmed'): ?>
                            <form method="POST" class="d-grid gap-2">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                <input type="hidden" name="order_action" value="in_progress">
                                <button type="submit" class="btn btn-primary">Start Work</button>
                            </form>
                        <?php elseif($order['status'] === 'in_progress'): ?>
                            <form method="POST" class="d-grid gap-2">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                <input type="hidden" name="order_action" value="complete">
                                <button type="submit" class="btn btn-success">Mark Complete</button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-light mb-0">This order is no longer in an active workflow.</div>
                        <?php endif; ?>

                        <?php if($order['status'] !== 'completed' && $order['status'] !== 'cancelled' && $order['status'] !== 'refunded'): ?>
                            <form method="POST" class="cancel-order-form mt-3">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                <input type="hidden" name="order_action" value="cancel">
                                <input type="hidden" name="cancel_reason" value="">
                                <button type="submit" class="btn btn-outline-secondary w-100 cancel-order-btn">Cancel Order</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Customer</h5>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo $order['customer_image'] ? '../' . $order['customer_image'] : '../images/default-avatar.jpg'; ?>" class="rounded-circle me-3" width="54" height="54" alt="Customer">
                            <div>
                                <div class="fw-semibold"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($order['customer_phone']); ?></small>
                            </div>
                        </div>
                        <a href="messages.php?customer_id=<?php echo (int)$order['customer_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-outline-success w-100">Open Chat</a>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Order Summary</h5>
                        <div class="mb-3">
                            <div class="text-muted small">Amount</div>
                            <div class="fw-bold">৳<?php echo number_format((float)$order['final_amount'], 0); ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Scheduled for</div>
                            <div class="fw-semibold"><?php echo $order['scheduled_date'] ? date('M d, Y', strtotime($order['scheduled_date'])) : 'Not scheduled'; ?></div>
                            <small class="text-muted"><?php echo $order['scheduled_time'] ? date('h:i A', strtotime($order['scheduled_time'])) : ''; ?></small>
                        </div>
                        <div class="mb-0">
                            <div class="text-muted small">Address</div>
                            <div class="fw-semibold"><?php echo htmlspecialchars($order['address']); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars(trim(($order['city'] ? $order['city'] . ', ' : '') . $order['postal_code'])); ?></small>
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