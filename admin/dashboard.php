﻿<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Fetch admin details
$admin_query = "SELECT * FROM users WHERE id = $user_id";
$admin_result = mysqli_query($conn, $admin_query);
$admin = mysqli_fetch_assoc($admin_result);

// Fetch statistics
$stats = [];

// Total users
$users_query = "SELECT COUNT(*) as total, 
                SUM(CASE WHEN user_type = 'customer' THEN 1 ELSE 0 END) as customers,
                SUM(CASE WHEN user_type = 'provider' THEN 1 ELSE 0 END) as providers
                FROM users WHERE user_type != 'admin'";
$users_result = mysqli_query($conn, $users_query);
$stats['users'] = mysqli_fetch_assoc($users_result);

// Total orders
$orders_query = "SELECT COUNT(*) as total,
                 SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                 SUM(CASE WHEN status = 'completed' THEN final_amount ELSE 0 END) as total_earning,
                 SUM(CASE WHEN status = 'completed' THEN service_charge ELSE 0 END) as platform_earning
                 FROM orders";
$orders_result = mysqli_query($conn, $orders_query);
$stats['orders'] = mysqli_fetch_assoc($orders_result);

// Total premium earning
$premium_query = "SELECT SUM(amount_paid) as premium_earning FROM provider_subscriptions WHERE status = 'active'";
$premium_result = mysqli_query($conn, $premium_query);
$stats['premium'] = mysqli_fetch_assoc($premium_result);
$premium_earning = $stats['premium']['premium_earning'] ? $stats['premium']['premium_earning'] : 0;
$total_platform_earning = $stats['orders']['platform_earning'] + $premium_earning;

// Total services
$services_query = "SELECT COUNT(*) as total FROM services WHERE is_active = 1";
$services_result = mysqli_query($conn, $services_query);
$stats['services'] = mysqli_fetch_assoc($services_result);

// Pending provider approvals
$pending_providers_query = "SELECT COUNT(*) as total FROM provider_details WHERE is_approved = 0";
$pending_providers_result = mysqli_query($conn, $pending_providers_query);
$stats['pending_providers'] = mysqli_fetch_assoc($pending_providers_result);

// Recent orders
$recent_orders_query = "SELECT o.*, s.title as service_title, 
                        c.full_name as customer_name, p.full_name as provider_name
                        FROM orders o
                        JOIN services s ON o.service_id = s.id
                        JOIN users c ON o.customer_id = c.id
                        JOIN users p ON o.provider_id = p.id
                        ORDER BY o.created_at DESC LIMIT 10";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

// Recent users
$recent_users_query = "SELECT * FROM users WHERE user_type != 'admin' ORDER BY created_at DESC LIMIT 5";
$recent_users_result = mysqli_query($conn, $recent_users_query);

// Active Premium Users
$premium_users_query = "SELECT u.id, u.full_name, u.profile_image, pd.business_name, pd.premium_expires_at 
                        FROM users u 
                        JOIN provider_details pd ON u.id = pd.user_id 
                        WHERE pd.is_premium = 1 AND pd.premium_expires_at > NOW()
                        ORDER BY pd.premium_expires_at ASC LIMIT 5";
$premium_users_result = mysqli_query($conn, $premium_users_query);

// All providers
$providers_query = "SELECT u.*, pd.* FROM users u 
                    JOIN provider_details pd ON u.id = pd.user_id 
                    ORDER BY u.created_at DESC";
$providers_result = mysqli_query($conn, $providers_query);

// Handle provider deletion
if(isset($_GET['delete_provider']) && $_GET['delete_provider']) {
    $provider_id = (int)$_GET['delete_provider'];
    
    // Delete related data first
    mysqli_query($conn, "DELETE FROM services WHERE provider_id = $provider_id");
    mysqli_query($conn, "DELETE FROM provider_details WHERE user_id = $provider_id");
    mysqli_query($conn, "DELETE FROM users WHERE id = $provider_id");
    
    $_SESSION['success'] = "Provider and all related data deleted!";
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-home-lg-alt"></i> HandyHome - Admin
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i><?php echo $admin['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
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
                    <a href="users.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users me-2"></i>Users
                    </a>
                    <a href="providers.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user-tie me-2"></i>Providers
                        <?php if($stats['pending_providers']['total'] > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $stats['pending_providers']['total']; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="categories.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-th-large me-2"></i>Categories
                    </a>
                    <a href="services.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>Services
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>Orders
                    </a>
                    <a href="support.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-headset me-2"></i>Support Inbox
                    </a>
                    <a href="reviews.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>Reviews
                    </a>
                    <a href="settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog me-2"></i>Settings
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 py-4">
                <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Welcome Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="fw-bold mb-1">Welcome back, Admin! 👋</h2>
                        <p class="text-muted">Here's what's happening with your platform today</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Total Users</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['users']['total']; ?></h3>
                                        <small class="opacity-75"><?php echo $stats['users']['customers']; ?> Customers, <?php echo $stats['users']['providers']; ?> Providers</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Total Orders</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['orders']['total']; ?></h3>
                                        <small class="opacity-75"><?php echo $stats['orders']['pending']; ?> Pending</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-shopping-bag fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Active Services</p>
                                        <h3 class="fw-bold mb-0"><?php echo $stats['services']['total']; ?></h3>
                                        <small class="opacity-75">Listed Services</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-briefcase fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Total Earning</p>
                                        <h3 class="fw-bold mb-0">৳<?php echo number_format($stats['orders']['total_earning'] ? $stats['orders']['total_earning'] : 0, 0); ?></h3>
                                        <small class="opacity-75"><?php echo $stats['orders']['completed']; ?> Completed</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-wallet fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Platform Earning</p>
                                        <h3 class="fw-bold mb-0">৳<?php echo number_format($total_platform_earning, 0); ?></h3>
                                        <small class="opacity-75">Fees + Premium</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-chart-line fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #f6d365 0%, #fda085 100%);">
                            <div class="card-body text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mb-1 opacity-75">Premium Earning</p>
                                        <h3 class="fw-bold mb-0">৳<?php echo number_format($premium_earning, 0); ?></h3>
                                        <small class="opacity-75">Active Subscriptions</small>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-crown fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Approvals Alert -->
                <?php if($stats['pending_providers']['total'] > 0): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Action Required!</strong> You have <?php echo $stats['pending_providers']['total']; ?> provider(s) waiting for approval.
                    <a href="providers.php" class="alert-link">Review now</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Recent Orders -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="fw-semibold mb-0">Recent Orders</h5>
                                    <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Customer</th>
                                                <th>Provider</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(mysqli_num_rows($recent_orders_result) > 0): ?>
                                                <?php while($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                                <tr>
                                                    <td><strong><?php echo $order['order_number']; ?></strong></td>
                                                    <td><?php echo $order['customer_name']; ?></td>
                                                    <td><?php echo $order['provider_name']; ?></td>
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
                                                    <td><small><?php echo date('M d, Y', strtotime($order['order_date'])); ?></small></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-muted">No orders yet</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Users -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="fw-semibold mb-0">Recent Users</h5>
                                    <a href="users.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if(mysqli_num_rows($recent_users_result) > 0): ?>
                                    <?php while($user = mysqli_fetch_assoc($recent_users_result)): ?>
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                        <img src="../<?php echo $user['profile_image'] ? $user['profile_image'] : 'images/default-avatar.jpg'; ?>" 
                                             alt="User" class="rounded-circle me-3" width="50" height="50" style="object-fit: cover;">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0"><?php echo $user['full_name']; ?></h6>
                                            <small class="text-muted"><?php echo ucfirst($user['user_type']); ?></small>
                                        </div>
                                        <?php if($user['is_verified']): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php else: ?>
                                            <i class="fas fa-clock text-warning"></i>
                                        <?php endif; ?>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-center text-muted mb-0">No users yet</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Premium Users List -->
                        <div class="card border-0 shadow-sm mt-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="fw-semibold mb-0"><i class="fas fa-crown text-warning me-2"></i> Premium Providers</h5>
                            </div>
                            <div class="card-body">
                                <?php if(mysqli_num_rows($premium_users_result) > 0): ?>
                                    <?php while($user = mysqli_fetch_assoc($premium_users_result)): ?>
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                        <img src="../<?php echo $user['profile_image'] ? $user['profile_image'] : 'images/default-avatar.jpg'; ?>" 
                                             alt="User" class="rounded-circle me-3" width="50" height="50" style="object-fit: cover;">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0"><?php echo $user['full_name']; ?></h6>
                                            <small class="text-muted"><?php echo $user['business_name']; ?></small><br>
                                            <small class="text-success" style="font-size: 0.75rem;">Expires: <?php echo date('M d, Y', strtotime($user['premium_expires_at'])); ?></small>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-center text-muted mb-0">No active premium providers.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Providers List -->
                <div class="row g-4 mt-2">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="fw-semibold mb-0">All Providers</h5>
                                    <a href="providers.php" class="btn btn-sm btn-outline-primary">Manage Providers</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr class="bg-light">
                                                <th>Name</th>
                                                <th>Business</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>Experience</th>
                                                <th>Rating</th>
                                                <th>Status</th>
                                                <th>Joined</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(mysqli_num_rows($providers_result) > 0): ?>
                                                <?php while($provider = mysqli_fetch_assoc($providers_result)): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="../<?php echo $provider['profile_image'] ? $provider['profile_image'] : 'images/default-avatar.jpg'; ?>" 
                                                                 alt="Provider" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover;">
                                                            <strong><?php echo $provider['full_name']; ?></strong>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $provider['business_name'] ? $provider['business_name'] : 'N/A'; ?></td>
                                                    <td><?php echo $provider['email']; ?></td>
                                                    <td><?php echo $provider['phone']; ?></td>
                                                    <td><?php echo $provider['experience_years'] ? $provider['experience_years'] . ' yrs' : 'N/A'; ?></td>
                                                    <td>
                                                        <span class="text-warning">
                                                            <?php 
                                                            $rating = $provider['rating'] ? $provider['rating'] : 0;
                                                            for($i = 1; $i <= 5; $i++) {
                                                                echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                                            }
                                                            ?>
                                                            (<?php echo number_format($provider['rating'], 1); ?>)
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if($provider['is_approved'] == 1): ?>
                                                            <span class="badge bg-success">Approved</span>
                                                        <?php elseif($provider['is_approved'] == 0): ?>
                                                            <span class="badge bg-warning">Pending</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Rejected</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><small><?php echo date('M d, Y', strtotime($provider['created_at'])); ?></small></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="providers.php" class="btn btn-outline-info" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="?delete_provider=<?php echo $provider['user_id']; ?>" class="btn btn-outline-danger" 
                                                               onclick="return confirm('Are you sure you want to delete this provider? All their services will also be deleted.');" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="9" class="text-center py-4 text-muted">No providers found</td>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/main.js"></script>
</body>
</html>
