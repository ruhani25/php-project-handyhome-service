<?php
require_once '../includes/config.php';

// Check if user is logged in and is a customer
if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if(!$user) {
    redirect('../login.php');
}

$profile_image_path = $user['profile_image']
    ? '../' . $user['profile_image']
    : '../images/default-avatar.jpg';

// Fetch order statistics
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as ongoing_orders
                FROM orders WHERE customer_id = $user_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Fetch recent orders
$recent_orders_query = "SELECT o.*, s.title as service_title, s.service_image, 
                        u.full_name as provider_name, u.profile_image as provider_image
                        FROM orders o
                        JOIN services s ON o.service_id = s.id
                        JOIN users u ON o.provider_id = u.id
                        WHERE o.customer_id = $user_id
                        ORDER BY o.created_at DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

function customer_dashboard_order_badge_class($status) {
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
    <title>Customer Dashboard - HandyHome</title>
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
                            <img src="<?php echo $profile_image_path; ?>" 
                                 alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo htmlspecialchars($user['full_name']); ?>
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
                    <a href="dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                    </a>
                    <a href="favorites.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-heart me-2"></i>Favorites
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                    <a href="messages.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-envelope me-2"></i>Messages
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
                <!-- Welcome Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="fw-bold mb-1">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
                        <p class="text-muted">Here's what's happening with your orders today</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Orders</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['total_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-primary text-white">
                                        <i class="fas fa-shopping-bag"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Pending</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['pending_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning text-white">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">In Progress</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['ongoing_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-info text-white">
                                        <i class="fas fa-spinner"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Completed</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['completed_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success text-white">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-semibold mb-3">Quick Actions</h5>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="../services.php" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Browse Services
                                    </a>
                                    <a href="orders.php" class="btn btn-outline-primary">
                                        <i class="fas fa-list me-2"></i>View All Orders
                                    </a>
                                    <a href="favorites.php" class="btn btn-outline-danger">
                                        <i class="fas fa-heart me-2"></i>My Favorites
                                    </a>
                                    <a href="profile.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-user me-2"></i>Edit Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="fw-semibold mb-0">Recent Orders</h5>
                                    <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <?php if(mysqli_num_rows($recent_orders_result) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Service</th>
                                                <th>Provider</th>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../<?php echo $order['service_image'] ? $order['service_image'] : 'images/default-service.jpg'; ?>" 
                                                             alt="Service" class="rounded me-2" width="40" height="40" style="object-fit: cover;">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars(substr($order['service_title'], 0, 30)); ?>...</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../<?php echo $order['provider_image'] ? $order['provider_image'] : 'images/default-avatar.jpg'; ?>" 
                                                             alt="Provider" class="rounded-circle me-2" width="30" height="30">
                                                        <small><?php echo htmlspecialchars($order['provider_name']); ?></small>
                                                    </div>
                                                </td>
                                                <td><small><?php echo date('M d, Y', strtotime($order['order_date'])); ?></small></td>
                                                <td><strong>৳<?php echo number_format($order['final_amount'], 0); ?></strong></td>
                                                <td>
                                                    <span class="badge <?php echo customer_dashboard_order_badge_class($order['status']); ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        View Details
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No orders yet</h5>
                                    <p class="text-muted mb-3">Start by browsing our services</p>
                                    <a href="../services.php" class="btn btn-primary">Browse Services</a>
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
</body>
</html>

