<?php 
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_location') {
    if (is_logged_in() && is_customer()) {
        $lat = (float)$_POST['latitude'];
        $lng = (float)$_POST['longitude'];
        $customer_id = $_SESSION['user_id'];
        mysqli_query($conn, "UPDATE users SET latitude = $lat, longitude = $lng WHERE id = $customer_id");
        echo json_encode(['success' => true]);
        exit;
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$category = isset($_GET['category']) ? clean_input($_GET['category']) : '';

$user_lat = null;
$user_lng = null;
if (is_logged_in() && is_customer()) {
    $user_id = $_SESSION['user_id'];
    $user_query = mysqli_query($conn, "SELECT latitude, longitude FROM users WHERE id = $user_id");
    $user_data = mysqli_fetch_assoc($user_query);
    if ($user_data && !empty($user_data['latitude']) && !empty($user_data['longitude'])) {
        $user_lat = $user_data['latitude'];
        $user_lng = $user_data['longitude'];
    }
}

$select_distance = "";
$order_by = " ORDER BY pd.is_premium DESC, s.created_at DESC";
if ($user_lat && $user_lng) {
    $select_distance = ", ( 6371 * acos( cos( radians($user_lat) ) * cos( radians( s.latitude ) ) * cos( radians( s.longitude ) - radians($user_lng) ) + sin( radians($user_lat) ) * sin( radians( s.latitude ) ) ) ) AS distance";
    $order_by = " ORDER BY pd.is_premium DESC, distance ASC, s.created_at DESC";
}

// Build query
$query = "SELECT s.*, u.full_name as provider_name, u.profile_image as provider_image, u.phone as provider_phone, 
          sc.category_name, pd.rating, pd.total_reviews, pd.is_premium" . $select_distance . "
          FROM services s 
          JOIN users u ON s.provider_id = u.id 
          JOIN service_categories sc ON s.category_id = sc.id
          LEFT JOIN provider_details pd ON u.id = pd.user_id
          WHERE s.is_active = 1 AND (pd.is_approved = 1 OR pd.is_approved IS NULL)";

if(!empty($search)) {
    $query .= " AND (s.title LIKE '%$search%' 
              OR s.short_description LIKE '%$search%'
              OR s.description LIKE '%$search%'
              OR sc.category_name LIKE '%$search%'
              OR sc.category_slug LIKE '%$search%'
              OR u.full_name LIKE '%$search%')";
}

if(!empty($category)) {
    $query .= " AND sc.category_slug = '$category'";
}

$query .= $order_by;
$services_result = mysqli_query($conn, $query);

// Fetch categories for filter
$categories_query = "SELECT * FROM service_categories WHERE is_active = 1 ORDER BY display_order";
$categories_result = mysqli_query($conn, $categories_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Services - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.php">
                <i class="fas fa-home-lg-alt text-primary"></i> HandyHome
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php">Jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if(is_logged_in()): ?>
                    <a href="<?php echo is_admin() ? 'admin/dashboard.php' : (is_provider() ? 'provider/dashboard.php' : 'customer/dashboard.php'); ?>" class="btn btn-outline-primary">Dashboard</a>
                        <a href="logout.php" class="btn btn-primary">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-primary">Login</a>
                        <a href="register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="fw-bold mb-3">Browse Our Services</h1>
                    <p class="lead text-muted mb-4">Find the perfect service provider for your needs</p>
                    
                    <!-- Search Box -->
                    <form action="services.php" method="GET" class="d-flex gap-2 mb-4">
                        <div class="input-group input-group-lg flex-grow-1">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" 
                                   placeholder="Search services..." value="<?php echo $search; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-5">Search</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar Filters -->
                <div class="col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="fw-semibold mb-3">Categories</h5>
                            <div class="list-group list-group-flush">
                                <a href="services.php" class="list-group-item list-group-item-action <?php echo empty($category) ? 'active' : ''; ?>">
                                    All Services
                                </a>
                                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <a href="services.php?category=<?php echo $cat['category_slug']; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $category == $cat['category_slug'] ? 'active' : ''; ?>">
                                    <i class="fas <?php echo $cat['icon']; ?> me-2"></i><?php echo $cat['category_name']; ?>
                                </a>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Services Grid -->
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <?php 
                            $total_services = mysqli_num_rows($services_result);
                            echo $total_services . ' Service' . ($total_services != 1 ? 's' : '') . ' Found'; 
                            ?>
                        </h5>
                    </div>

                    <?php if(is_logged_in() && is_customer() && (!$user_lat || !$user_lng)): ?>
                        <div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
                            <div><i class="fas fa-map-marker-alt me-2"></i> Find out how far providers are from you!</div>
                            <button class="btn btn-sm btn-primary" onclick="getRealTimeLocation()">Use Current Location</button>
                        </div>
                    <?php endif; ?>

                    <div class="row g-4">
                        <?php if(mysqli_num_rows($services_result) > 0): ?>
                            <?php while($service = mysqli_fetch_assoc($services_result)): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card service-card border-0 shadow-sm h-100 overflow-hidden">
                                    <div class="position-relative">
                                        <img src="<?php echo $service['service_image'] ? $service['service_image'] : 'images/default-service.jpg'; ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($service['title']); ?>" style="height: 200px; object-fit: cover;">
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2" style="min-height: 2rem;">
                                            <span class="badge bg-primary">
                                                <?php echo htmlspecialchars($service['category_name']); ?>
                                            </span>
                                            <?php if($service['is_premium']): ?>
                                            <span class="badge bg-warning text-dark shadow-sm">
                                                <i class="fas fa-crown me-1"></i> Featured
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title fw-semibold mb-2 service-title">
                                                <a href="service-detail.php?id=<?php echo $service['id']; ?>" class="text-dark text-decoration-none">
                                                    <?php echo htmlspecialchars($service['title']); ?>
                                                </a>
                                            </h5>
                                            <p class="card-text text-muted small mb-3 service-desc">
                                                <?php echo htmlspecialchars(substr($service['short_description'], 0, 80)); ?>...
                                            </p>
                                        </div>
                                        <div class="mt-auto">
                                            <div class="d-flex align-items-center mb-3">
                                                <img src="<?php echo $service['provider_image'] ? $service['provider_image'] : 'images/default-avatar.jpg'; ?>" 
                                                     alt="Provider" class="rounded-circle me-2" width="30" height="30" style="object-fit: cover;">
                                                <div>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($service['provider_name']); ?></small>
                                                    <small class="text-muted phone-number">📞 <?php echo htmlspecialchars($service['provider_phone']); ?></small>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="text-warning">
                                                        <?php 
                                                        $rating = $service['rating'] ? $service['rating'] : 0;
                                                        for($i = 1; $i <= 5; $i++) {
                                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                                        }
                                                        ?>
                                                    </span>
                                                    <small class="text-muted">(<?php echo $service['total_reviews']; ?>)</small>
                                                </div>
                                                <div>
                                                    <span class="h5 mb-0 text-primary fw-bold">৳<?php echo number_format($service['price'], 0); ?></span>
                                                </div>
                                            </div>
                                            <?php if (isset($service['distance']) && !is_null($service['distance'])): ?>
                                            <div class="mt-2 text-muted small">
                                                <i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo number_format($service['distance'], 1); ?> km away
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent border-top-0 pt-0 pb-3">
                                        <a href="service-detail.php?id=<?php echo $service['id']; ?>" class="btn btn-primary w-100">
                                            View Details <i class="fas fa-arrow-right ms-2"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                                    <h4 class="text-muted">No services found</h4>
                                    <p class="text-muted">Try adjusting your search or filters</p>
                                    <a href="services.php" class="btn btn-primary">View All Services</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-3">HandyHome</h5>
                    <p class="text-light">Your trusted platform for professional home services.</p>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-semibold mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-light text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="services.php" class="text-light text-decoration-none">Services</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-light text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-semibold mb-3">Contact Info</h6>
                    <p class="text-light mb-1"><i class="fas fa-phone me-2"></i> +880 1737-450245</p>
                    <p class="text-light"><i class="fas fa-envelope me-2"></i> support.handyhome@gmail.com</p>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="text-center">
                <p class="mb-0 text-light">&copy; 2026 HandyHome. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
    function getRealTimeLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=update_location&latitude=' + lat + '&longitude=' + lng
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        window.location.reload();
                    }
                });
            }, function(error) {
                alert("Please allow location access to sort by distance.");
            });
        } else {
            alert("Geolocation is not supported by your browser.");
        }
    }
    </script>
</body>
</html>
