<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if(!$user) {
    redirect('../login.php');
}

$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$allowed_statuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'refunded'];
$status_where = '';

if($status_filter && in_array($status_filter, $allowed_statuses, true)) {
    $status_where = " AND o.status = '$status_filter'";
}

$orders_query = "SELECT o.*, s.title AS service_title, s.service_image,
                 u.full_name AS provider_name, u.profile_image AS provider_image,
                 pd.business_name
                 FROM orders o
                 JOIN services s ON o.service_id = s.id
                 JOIN users u ON o.provider_id = u.id
                 LEFT JOIN provider_details pd ON u.id = pd.user_id
                 WHERE o.customer_id = $user_id" . $status_where . "
                 ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);

function customer_order_badge_class($status) {
    switch($status) {
        case 'confirmed':
            return 'bg-info';
        case 'in_progress':
            return 'bg-primary';
        case 'completed':
            return 'bg-success';
        case 'cancelled':
        case 'refunded':
            return 'bg-danger';
        default:
            return 'bg-warning text-dark';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - HandyHome</title>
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
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="favorites.php"><i class="fas fa-heart me-2"></i>Favorites</a></li>
                            <li><a class="dropdown-item" href="messages.php"><i class="fas fa-comments me-2"></i>Messages</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../contact.php"><i class="fas fa-headset me-2"></i>Contact Admin</a></li>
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
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="orders.php" class="list-group-item list-group-item-action active"><i class="fas fa-shopping-bag me-2"></i>My Orders</a>
                    <a href="favorites.php" class="list-group-item list-group-item-action"><i class="fas fa-heart me-2"></i>Favorites</a>
                    <a href="messages.php" class="list-group-item list-group-item-action"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">My Orders</h2>
                        <p class="text-muted mb-0">Track your bookings and keep conversations tied to each service.</p>
                    </div>
                    <a href="../services.php" class="btn btn-primary"><i class="fas fa-search me-2"></i>Book Another Service</a>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="orders.php" class="btn btn-sm <?php echo empty($status_filter) ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                            <?php foreach($allowed_statuses as $status): ?>
                                <a href="orders.php?status=<?php echo $status; ?>" class="btn btn-sm <?php echo $status_filter === $status ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <?php if(mysqli_num_rows($orders_result) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Service</th>
                                            <th>Provider</th>
                                            <th>Schedule</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $order['service_image'] ? '../' . $order['service_image'] : '../images/default-service.jpg'; ?>" alt="Service" class="rounded me-2" width="48" height="40" style="object-fit: cover;">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars($order['service_title']); ?></div>
                                                            <small class="text-muted">Placed <?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $order['provider_image'] ? '../' . $order['provider_image'] : '../images/default-avatar.jpg'; ?>" alt="Provider" class="rounded-circle me-2" width="34" height="34">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars($order['business_name'] ?: $order['provider_name']); ?></div>
                                                            <small class="text-muted"><?php echo htmlspecialchars($order['provider_name']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php echo $order['scheduled_date'] ? date('M d, Y', strtotime($order['scheduled_date'])) : 'Not scheduled'; ?><br>
                                                        <?php echo $order['scheduled_time'] ? date('h:i A', strtotime($order['scheduled_time'])) : ''; ?>
                                                    </small>
                                                </td>
                                                <td><strong>৳<?php echo number_format((float)$order['final_amount'], 0); ?></strong></td>
                                                <td><span class="badge <?php echo customer_order_badge_class($order['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $order['status'])); ?></span></td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a href="order-detail.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-primary">Track</a>
                                                        <a href="../service-detail.php?id=<?php echo (int)$order['service_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                                        <a href="messages.php?provider_id=<?php echo (int)$order['provider_id']; ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-primary">Message</a>
                                                    <?php if($order['status'] === 'completed'): ?>
                                                        <a href="write-review.php?order_id=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-warning text-dark">
                                                            <i class="fas fa-star"></i> Review
                                                        </a>
                                                    <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                                <h5 class="fw-semibold">No orders found</h5>
                                <p class="text-muted mb-4">Your bookings will appear here once you place an order.</p>
                                <a href="../services.php" class="btn btn-primary">Browse Services</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>