<?php
require_once '../includes/config.php';
require_once '../includes/order_tracking.php';

if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($order_id <= 0) {
    redirect('orders.php');
}

$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

$order_query = "SELECT o.*, s.title AS service_title, s.description AS service_description, s.service_image,
                u.full_name AS provider_name, u.phone AS provider_phone, u.profile_image AS provider_image,
                pd.business_name, pd.rating, pd.total_reviews
                FROM orders o
                JOIN services s ON o.service_id = s.id
                JOIN users u ON o.provider_id = u.id
                LEFT JOIN provider_details pd ON u.id = pd.user_id
                WHERE o.id = $order_id AND o.customer_id = $user_id LIMIT 1";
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
    <title>Track Order - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <img src="<?php echo $user['profile_image'] ? '../' . $user['profile_image'] : '../images/default-avatar.jpg'; ?>" alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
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
                <a href="orders.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i>Back to Orders</a>
                <a href="messages.php?provider_id=<?php echo (int)$order['provider_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-primary"><i class="fas fa-comments me-2"></i>Message Provider</a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                            <div>
                                <span class="badge <?php echo order_status_badge_class($order['status']); ?> mb-2"><?php echo order_status_label($order['status']); ?></span>
                                <h4 class="fw-bold mb-1">Tracking progress</h4>
                                <p class="text-muted mb-0">See each milestone as your provider moves through the order.</p>
                            </div>
                            <div class="text-end">
                                <div class="display-6 fw-bold text-primary mb-0"><?php echo (int)$progress_percent; ?>%</div>
                                <small class="text-muted">Current progress</small>
                            </div>
                        </div>

                        <div class="progress mb-4" style="height: 10px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo (int)$progress_percent; ?>%;" aria-valuenow="<?php echo (int)$progress_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>

                        <div class="row g-3">
                            <?php foreach($tracking_stages as $stage_key => $stage): ?>
                                <?php $stage_index = order_status_stage_index($stage_key); $is_complete = $current_stage_index > $stage_index || $order['status'] === $stage_key; $is_active = $order['status'] === $stage_key; ?>
                                <div class="col-md-6">
                                    <div class="border rounded-4 p-3 h-100 <?php echo $is_active ? 'border-primary bg-primary bg-opacity-10' : ($is_complete ? 'border-success bg-success bg-opacity-10' : 'border-light'); ?>">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="me-3 text-<?php echo $is_complete ? 'success' : ($is_active ? 'primary' : 'muted'); ?>">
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
                        <h5 class="fw-semibold mb-3">Order Summary</h5>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo $order['service_image'] ? '../' . $order['service_image'] : '../images/default-service.jpg'; ?>" class="rounded me-3" width="72" height="60" style="object-fit: cover;" alt="Service">
                            <div>
                                <div class="fw-semibold"><?php echo htmlspecialchars($order['service_title']); ?></div>
                                <small class="text-muted">Placed <?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Amount</div>
                            <div class="fw-bold">৳<?php echo number_format((float)$order['final_amount'], 0); ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Scheduled for</div>
                            <div class="fw-semibold"><?php echo $order['scheduled_date'] ? date('M d, Y', strtotime($order['scheduled_date'])) : 'Not scheduled'; ?></div>
                            <small class="text-muted"><?php echo $order['scheduled_time'] ? date('h:i A', strtotime($order['scheduled_time'])) : ''; ?></small>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Address</div>
                            <div class="fw-semibold"><?php echo htmlspecialchars($order['address']); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars(trim(($order['city'] ? $order['city'] . ', ' : '') . $order['postal_code'])); ?></small>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Provider</h5>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo $order['provider_image'] ? '../' . $order['provider_image'] : '../images/default-avatar.jpg'; ?>" class="rounded-circle me-3" width="54" height="54" alt="Provider">
                            <div>
                                <div class="fw-semibold"><?php echo htmlspecialchars($order['business_name'] ?: $order['provider_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($order['provider_name']); ?></small>
                            </div>
                        </div>
                        <div class="text-muted small mb-1">Contact</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars($order['provider_phone']); ?></div>
                        <a href="messages.php?provider_id=<?php echo (int)$order['provider_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-outline-primary w-100 mt-3">Open Chat</a>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Need help?</h5>
                        <p class="text-muted mb-3">Use chat if you need to confirm timing or share extra instructions with your provider.</p>
                        <a href="messages.php?provider_id=<?php echo (int)$order['provider_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-primary w-100">Message Provider</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>