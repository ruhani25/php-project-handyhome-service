<?php
require_once '../includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Fetch user and provider details
$user_query = "SELECT u.*, pd.* FROM users u 
               JOIN provider_details pd ON u.id = pd.user_id 
               WHERE u.id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$provider = mysqli_fetch_assoc($user_result);

$profile_image_path = $provider['profile_image']
    ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image'])
    : 'images/default-avatar.jpg';

// Check if provider is approved
if($provider['is_approved'] == 0) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pending Approval - HandyHome</title>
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
                            <i class="fas fa-clock fa-5x text-warning mb-4"></i>
                            <h2 class="fw-bold mb-3">Account Pending Approval</h2>
                            <p class="text-muted mb-4">
                                Thank you for registering as a service provider! Your account is currently under review by our admin team.
                                You will receive an email notification once your account is approved (usually within 24-48 hours).
                            </p>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                We're verifying your documents and business information to ensure quality service for our customers.
                            </div>
                            <div class="mt-4">
                                <a href="../logout.php" class="btn btn-outline-secondary me-2">Logout</a>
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

// Fetch statistics
$stats_query = "SELECT 
                COUNT(DISTINCT s.id) as total_services,
                COUNT(DISTINCT o.id) as total_orders,
                SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending_orders
                FROM services s
                LEFT JOIN orders o ON s.id = o.service_id AND o.provider_id = $user_id
                WHERE s.provider_id = $user_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Fetch Earnings
$earnings_query = "SELECT SUM(final_amount) as total_earnings FROM orders WHERE provider_id = $user_id AND status = 'completed'";
$earnings_result = mysqli_query($conn, $earnings_query);
$total_earnings = mysqli_fetch_assoc($earnings_result)['total_earnings'] ?? 0;

// Fetch Total Platform Fee Due
$due_query = "SELECT SUM(service_charge) as total_due FROM orders WHERE provider_id = $user_id AND status = 'completed' AND platform_fee_status = 'pending'";
$due_result = mysqli_query($conn, $due_query);
$total_due = mysqli_fetch_assoc($due_result)['total_due'] ?? 0;

// Fetch recent orders
$recent_orders_query = "SELECT o.*, s.title as service_title, 
                        u.full_name as customer_name, u.phone as customer_phone
                        FROM orders o
                        JOIN services s ON o.service_id = s.id
                        JOIN users u ON o.customer_id = u.id
                        WHERE o.provider_id = $user_id
                        ORDER BY o.created_at DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Dashboard - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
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
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="services.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>My Services
                    </a>
                    <a href="add-service.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus-circle me-2"></i>Add Service
                    </a>
                    <a href="../provider-add-job.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user-plus me-2"></i>Post a Hiring Job
                    </a>
                    <a href="jobs.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>Manage Hiring Jobs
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
                <!-- Welcome Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="fw-bold mb-1">Welcome back, <?php echo $provider['business_name']; ?>! 🎉</h2>
                        <p class="text-muted">Here's your business overview</p>
                    </div>
                </div>

                <!-- Success Message for Payments -->
                <?php if(isset($_SESSION['success_message'])): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-success d-flex align-items-center justify-content-between shadow-sm border-0 alert-dismissible fade show" role="alert">
                            <div><i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['success_message']; ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                </div>
                <?php unset($_SESSION['success_message']); endif; ?>

                <!-- Platform Fee Alert -->
                <?php if($total_due > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-danger d-flex align-items-center justify-content-between shadow-sm border-0 alert-permanent" role="alert">
                            <div>
                                <h5 class="alert-heading fw-bold mb-1"><i class="fas fa-exclamation-circle me-2"></i> Outstanding Platform Fee</h5>
                                <p class="mb-0">You have a pending platform fee of <strong>৳<?php echo number_format($total_due, 2); ?></strong> from your completed orders. Please clear your dues to keep your account in good standing.</p>
                            </div>
                            <a href="pay-fee.php" class="btn btn-danger fw-semibold px-4">
                                Pay Now <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Premium Package Alert/Banner -->
                <?php if($provider['is_premium'] == 0 || strtotime($provider['premium_expires_at']) < time()): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm bg-warning bg-opacity-10 border-warning border-start border-5">
                            <div class="card-body d-flex align-items-center justify-content-between p-4">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1"><i class="fas fa-crown text-warning me-2"></i> Boost Your Business with Premium!</h5>
                                    <p class="text-muted mb-0">Get featured on top of search results and attract more customers. Only <strong>৳1000 / month</strong>.</p>
                                </div>
                                <a href="buy-premium.php" class="btn btn-warning text-dark fw-bold px-4 shadow-sm">Upgrade Now</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm bg-success bg-opacity-10 border-success border-start border-5">
                            <div class="card-body p-4">
                                <h5 class="fw-bold text-dark mb-1"><i class="fas fa-crown text-warning me-2"></i> Premium Boost Active</h5>
                                <p class="text-muted mb-0">Your business is currently featured on top of search results. Your subscription expires on <strong><?php echo date('M d, Y h:i A', strtotime($provider['premium_expires_at'])); ?></strong>.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Earnings</p>
                                        <h3 class="fw-bold mb-0">৳<?php echo number_format($total_earnings, 0); ?></h3>
                                    </div>
                                    <div class="stat-icon bg-success text-white">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Completed Orders</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['completed_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-info text-white">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Pending Orders</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['pending_orders']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-warning text-dark">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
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

                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Total Services</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['total_services']; ?></h3>
                                    </div>
                                    <div class="stat-icon bg-secondary text-white">
                                        <i class="fas fa-briefcase"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1">Rating</p>
                                        <h3 class="fw-bold mb-0"><?php echo number_format($provider['rating'], 1); ?> <i class="fas fa-star text-warning"></i></h3>
                                        <small class="text-muted"><?php echo $provider['total_reviews']; ?> reviews</small>
                                    </div>
                                    <div class="stat-icon bg-dark text-white">
                                        <i class="fas fa-star"></i>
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
                                    <a href="add-service.php" class="btn btn-success">
                                        <i class="fas fa-plus me-2"></i>Add New Service
                                    </a>
                                    <a href="../provider-add-job.php" class="btn btn-outline-success">
                                        <i class="fas fa-user-plus me-2"></i>Post Hiring Job
                                    </a>
                                    <a href="jobs.php" class="btn btn-outline-info">
                                        <i class="fas fa-tasks me-2"></i>Manage Jobs
                                    </a>
                                    <a href="orders.php" class="btn btn-outline-primary">
                                        <i class="fas fa-list me-2"></i>View All Orders
                                    </a>
                                    <a href="services.php" class="btn btn-outline-primary">
                                        <i class="fas fa-briefcase me-2"></i>Manage Services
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
                                                <th>Customer</th>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                            <tr>
                                                <td><strong><?php echo $order['order_number']; ?></strong></td>
                                                <td><?php echo substr($order['service_title'], 0, 30); ?>...</td>
                                                <td>
                                                    <div><?php echo $order['customer_name']; ?></div>
                                                    <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                                </td>
                                                <td><small><?php echo date('M d, Y', strtotime($order['order_date'])); ?></small></td>
                                                <td><strong>৳<?php echo number_format($order['final_amount'], 0); ?></strong></td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch($order['status']) {
                                                        case 'pending': $status_class = 'status-pending'; break;
                                                        case 'confirmed': $status_class = 'status-confirmed'; break;
                                                        case 'in_progress': $status_class = 'status-confirmed'; break;
                                                        case 'completed': $status_class = 'status-completed'; break;
                                                        case 'cancelled': $status_class = 'status-cancelled'; break;
                                                    }
                                                    ?>
                                                    <span class="status-badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        Manage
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
                                    <p class="text-muted mb-3">Start by adding your services</p>
                                    <a href="add-service.php" class="btn btn-success">Add Service</a>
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
