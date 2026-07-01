<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Provider details
$provider_query = mysqli_query($conn, "SELECT business_name, profile_image FROM provider_details pd JOIN users u ON pd.user_id = u.id WHERE u.id = $user_id");
$provider = mysqli_fetch_assoc($provider_query);
$profile_image_path = $provider['profile_image'] ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image']) : 'images/default-avatar.jpg';

// Earnings Data
$earnings_query = "SELECT SUM(final_amount) as total_earnings FROM orders WHERE provider_id = $user_id AND status = 'completed'";
$earnings_result = mysqli_query($conn, $earnings_query);
$total_earnings = mysqli_fetch_assoc($earnings_result)['total_earnings'] ?? 0;

$this_month_query = "SELECT SUM(final_amount) as month_earnings FROM orders WHERE provider_id = $user_id AND status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())";
$this_month_result = mysqli_query($conn, $this_month_query);
$month_earnings = mysqli_fetch_assoc($this_month_result)['month_earnings'] ?? 0;

// Completed Orders history
$orders_query = "SELECT o.*, s.title as service_title, u.full_name as customer_name 
                 FROM orders o 
                 JOIN services s ON o.service_id = s.id 
                 JOIN users u ON o.customer_id = u.id 
                 WHERE o.provider_id = $user_id AND o.status = 'completed' 
                 ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Earnings - HandyHome</title>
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
                            <?php echo htmlspecialchars($provider['business_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="services.php"><i class="fas fa-briefcase me-2"></i>My Services</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>Orders</a></li>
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
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="services.php" class="list-group-item list-group-item-action"><i class="fas fa-briefcase me-2"></i>My Services</a>
                    <a href="add-service.php" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle me-2"></i>Add Service</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-shopping-bag me-2"></i>Orders</a>
                    <a href="earnings.php" class="list-group-item list-group-item-action active"><i class="fas fa-dollar-sign me-2"></i>Earnings</a>
                    <a href="reviews.php" class="list-group-item list-group-item-action"><i class="fas fa-star me-2"></i>Reviews</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                    <a href="messages.php" class="list-group-item list-group-item-action"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action"><i class="fas fa-cog me-2"></i>Settings</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">My Earnings</h2>
                        <p class="text-muted mb-0">Track your completed jobs and revenue.</p>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm bg-success text-white">
                            <div class="card-body p-4">
                                <h5 class="mb-2"><i class="fas fa-wallet me-2"></i>Total Earnings</h5>
                                <h2 class="fw-bold mb-0">৳<?php echo number_format($total_earnings, 0); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm bg-primary text-white">
                            <div class="card-body p-4">
                                <h5 class="mb-2"><i class="fas fa-calendar-alt me-2"></i>This Month</h5>
                                <h2 class="fw-bold mb-0">৳<?php echo number_format($month_earnings, 0); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-semibold mb-0">Earning History (Completed Orders)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if(mysqli_num_rows($orders_result) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Service</th>
                                            <th>Customer</th>
                                            <th>Date Completed</th>
                                            <th>Amount Earned</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($order = mysqli_fetch_assoc($orders_result)): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($order['service_title']); ?></td>
                                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                                <td class="text-success fw-bold">+৳<?php echo number_format($order['final_amount'], 0); ?></td>
                                                <td>
                                                    <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">View Order</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-wallet fa-3x text-muted mb-3"></i>
                                <h5 class="fw-semibold text-muted">No earnings yet</h5>
                                <p class="text-muted mb-4">Complete your pending orders to start earning.</p>
                                <a href="orders.php" class="btn btn-primary">Check Pending Orders</a>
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