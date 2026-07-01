<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

$provider_query = mysqli_query($conn, "SELECT business_name, profile_image, rating, total_reviews FROM provider_details pd JOIN users u ON pd.user_id = u.id WHERE u.id = $user_id");
$provider = mysqli_fetch_assoc($provider_query);
$profile_image_path = $provider['profile_image'] ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image']) : 'images/default-avatar.jpg';

// Reviews list
$reviews_query = "SELECT r.*, s.title as service_title, u.full_name as customer_name, u.profile_image as customer_image 
                  FROM reviews r 
                  JOIN services s ON r.service_id = s.id 
                  JOIN users u ON r.customer_id = u.id 
                  WHERE r.provider_id = $user_id 
                  ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Reviews - HandyHome</title>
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
                    <a href="earnings.php" class="list-group-item list-group-item-action"><i class="fas fa-dollar-sign me-2"></i>Earnings</a>
                    <a href="reviews.php" class="list-group-item list-group-item-action active"><i class="fas fa-star me-2"></i>Reviews</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                    <a href="messages.php" class="list-group-item list-group-item-action"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action"><i class="fas fa-cog me-2"></i>Settings</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Customer Reviews</h2>
                        <p class="text-muted mb-0">See what customers are saying about your services.</p>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4 text-center">
                        <h1 class="display-4 fw-bold text-dark mb-0"><?php echo number_format($provider['rating'], 1); ?></h1>
                        <div class="text-warning mb-2 fs-4">
                            <?php
                            $rating = round($provider['rating']);
                            for($i = 1; $i <= 5; $i++) echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star text-muted opacity-25"></i>';
                            ?>
                        </div>
                        <p class="text-muted mb-0">Based on <?php echo $provider['total_reviews']; ?> reviews</p>
                    </div>
                </div>

                <div class="row">
                    <?php if(mysqli_num_rows($reviews_result) > 0): ?>
                        <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                        <div class="col-12 mb-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <img src="<?php echo !empty($review['customer_image']) ? '../' . $review['customer_image'] : '../images/default-avatar.jpg'; ?>" alt="Customer" class="rounded-circle me-3" width="50" height="50" style="object-fit: cover;">
                                        <div>
                                            <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($review['customer_name']); ?></h6>
                                            <div class="text-warning small">
                                                <?php for($i = 1; $i <= 5; $i++) echo $i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                                            </div>
                                        </div>
                                        <span class="ms-auto text-muted small"><i class="far fa-clock me-1"></i><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                    </div>
                                    <h6 class="text-primary mb-2">Service: <?php echo htmlspecialchars($review['service_title']); ?></h6>
                                    <p class="mb-0 text-dark"><?php echo nl2br(htmlspecialchars($review['comment'] ?? $review['review'] ?? '')); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-star-half-alt fa-3x text-muted mb-3"></i>
                            <h5 class="fw-bold text-muted">No reviews yet</h5>
                            <p class="text-muted">Complete more orders with great service to get reviews from your customers.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>