<?php 
require_once 'includes/config.php';

$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

$query = "SELECT u.id, u.full_name, u.phone, u.profile_image, u.city, u.address,
          pd.business_name, pd.description, pd.rating, pd.total_reviews, pd.experience_years,
          COUNT(s.id) as total_services
          FROM users u
          JOIN provider_details pd ON u.id = pd.user_id AND pd.is_approved = 1
          LEFT JOIN services s ON s.provider_id = u.id AND s.is_active = 1
          WHERE u.user_type = 'provider' AND u.is_active = 1";

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE '%$search%'
              OR pd.business_name LIKE '%$search%'
              OR pd.description LIKE '%$search%'
              OR u.city LIKE '%$search%')";
}

$query .= " GROUP BY u.id
            ORDER BY pd.rating DESC, pd.total_reviews DESC, u.full_name ASC";

$providers_result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Providers - HandyHome</title>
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
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="providers.php">Find Providers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#how-it-works">How It Works</a>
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
                    <h1 class="fw-bold mb-3">Find Providers</h1>
                    <p class="lead text-muted mb-4">Browse verified professionals and view their details</p>

                    <form action="providers.php" method="GET" class="d-flex gap-2 mb-4">
                        <div class="input-group input-group-lg flex-grow-1">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" 
                                   placeholder="Search providers by name, business, or city" value="<?php echo $search; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-5">Search</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Providers Section -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">
                    <?php 
                    $total_providers = mysqli_num_rows($providers_result);
                    echo $total_providers . ' Provider' . ($total_providers != 1 ? 's' : '') . ' Found'; 
                    ?>
                </h5>
            </div>

            <div class="row g-4">
                <?php if($total_providers > 0): ?>
                    <?php while($provider = mysqli_fetch_assoc($providers_result)): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?php echo $provider['profile_image'] ? $provider['profile_image'] : 'images/default-avatar.jpg'; ?>" 
                                         alt="Provider" class="rounded-circle me-3" width="60" height="60">
                                    <div>
                                        <h5 class="mb-1 fw-semibold"><?php echo $provider['full_name']; ?></h5>
                                        <p class="text-muted small mb-1"><?php echo $provider['business_name'] ? $provider['business_name'] : 'Independent Provider'; ?></p>
                                        <p class="text-muted small mb-0">📞 <?php echo $provider['phone']; ?></p>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="text-warning">
                                        <?php 
                                        $rating = $provider['rating'] ? $provider['rating'] : 0;
                                        for($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                    </span>
                                    <small class="text-muted">(<?php echo $provider['total_reviews']; ?>)</small>
                                </div>

                                <p class="text-muted small mb-3">
                                    <?php 
                                    $desc = $provider['description'] ? $provider['description'] : 'Professional service provider with verified credentials.';
                                    echo substr($desc, 0, 120) . '...';
                                    ?>
                                </p>

                                <ul class="list-unstyled text-muted small mb-3">
                                    <li class="mb-1"><i class="fas fa-briefcase me-2"></i><?php echo $provider['experience_years'] ? $provider['experience_years'] . ' years experience' : 'Experience not listed'; ?></li>
                                    <li class="mb-1"><i class="fas fa-map-marker-alt me-2"></i><?php echo $provider['city'] ? $provider['city'] : 'Location not listed'; ?></li>
                                    <li class="mb-1"><i class="fas fa-list-check me-2"></i><?php echo $provider['total_services']; ?> active services</li>
                                </ul>
                            </div>
                            <div class="card-footer bg-transparent border-top-0 pt-0 pb-3">
                                <a href="services.php" class="btn btn-outline-primary w-100">View Services</a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-user-check fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No providers found</h4>
                            <p class="text-muted">Try adjusting your search criteria</p>
                            <a href="providers.php" class="btn btn-primary">View All Providers</a>
                        </div>
                    </div>
                <?php endif; ?>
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
                        <li class="mb-2"><a href="providers.php" class="text-light text-decoration-none">Find Providers</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-light text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-semibold mb-3">Contact Info</h6>
                    <p class="text-light mb-1"><i class="fas fa-phone me-2"></i> +880 1700-000000</p>
                    <p class="text-light"><i class="fas fa-envelope me-2"></i> info@handyhome.com</p>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="text-center">
                <p class="mb-0 text-light">&copy; 2024 HandyHome. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
