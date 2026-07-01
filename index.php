<?php 
require_once 'includes/config.php';

// Fetch active service categories
$categories_query = "SELECT * FROM service_categories WHERE is_active = 1 ORDER BY display_order";
$categories_result = mysqli_query($conn, $categories_query);

// Fetch featured services
$featured_query = "SELECT s.*, u.full_name as provider_name, u.profile_image as provider_image,
                   sc.category_name, pd.rating, pd.total_reviews, pd.is_premium
                   FROM services s 
                   JOIN users u ON s.provider_id = u.id 
                   JOIN service_categories sc ON s.category_id = sc.id
                   LEFT JOIN provider_details pd ON u.id = pd.user_id
                   WHERE s.is_featured = 1 AND s.is_active = 1 AND pd.is_approved = 1
                   ORDER BY s.created_at DESC LIMIT 6";
$featured_result = mysqli_query($conn, $featured_query);

// Fetch active hiring posts
$hiring_query = "SELECT h.*, u.full_name as provider_name, u.profile_image as provider_image, pd.business_name 
                 FROM hiring_posts h 
                 JOIN users u ON h.provider_id = u.id 
                 LEFT JOIN provider_details pd ON u.id = pd.user_id 
                 WHERE h.is_active = 1 
                 ORDER BY h.created_at DESC LIMIT 3";
$hiring_result = @mysqli_query($conn, $hiring_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HandyHome - Professional Home Services at Your Doorstep</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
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
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="providers.php">Find Providers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">How It Works</a>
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
                        <a href="provider-register.php" class="btn btn-success">Become a Provider</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section" style="background-image: url('images/Gemini_Generated_Image_wnbsunwnbsunwnbs.png') !important; background-size: cover !important; background-position: center !important; background-attachment: fixed !important;">
        <div class="container">
            <div class="row align-items-center min-vh-75">
                <div class="col-lg-8">
                    <h1 class="display-3 fw-bold mb-4 hero-title">
                        Professional Home Services 
                        <span class="text-primary">at Your Doorstep</span>
                    </h1>
                    <p class="lead mb-4 text-muted">
                        Book trusted professionals for cleaning, repairs, maintenance, and more. Quality service guaranteed.
                    </p>
                    <div class="search-box mb-4">
                        <form action="services.php" method="GET" class="d-flex gap-2">
                            <div class="input-group input-group-lg flex-grow-1">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0" 
                                       placeholder="Search for services (e.g., plumber, cleaner)">
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg px-5">Search</button>
                        </form>
                    </div>
                    <div class="d-flex gap-4 text-muted">
                        <div>
                            <i class="fas fa-check-circle text-success"></i> Verified Providers
                        </div>
                        <div>
                            <i class="fas fa-shield-alt text-primary"></i> Secure Booking
                        </div>
                        <div>
                            <i class="fas fa-star text-warning"></i> Quality Service
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Service Categories -->
    <section id="how-it-works" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold mb-3">Popular Service Categories</h2>
                <p class="text-muted">Choose from our wide range of professional services</p>
            </div>
            <div class="row g-4">
                <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="services.php?category=<?php echo htmlspecialchars($category['category_slug']); ?>" class="text-decoration-none">
                        <div class="category-card text-center p-4 bg-white rounded-3 shadow-sm h-100">
                            <div class="category-icon mb-3">
                                <i class="fas <?php echo htmlspecialchars($category['icon']); ?> fa-3x text-primary"></i>
                            </div>
                            <h5 class="fw-semibold text-dark"><?php echo htmlspecialchars($category['category_name']); ?></h5>
                            <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($category['description'], 0, 50)); ?>...</p>
                        </div>
                    </a>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="services.php" class="btn btn-outline-primary btn-lg">View All Categories</a>
            </div>
        </div>
    </section>

    <!-- Featured Services -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold mb-3">Featured Services</h2>
                <p class="text-muted">Top-rated services from our verified providers</p>
            </div>
            <div class="row g-4">
                <?php while($service = mysqli_fetch_assoc($featured_result)): ?>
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
                                <?php if(!empty($service['is_premium'])): ?>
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
                                    <small class="text-muted"><?php echo htmlspecialchars($service['provider_name']); ?></small>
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
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top-0 pt-0 pb-3">
                            <a href="service-detail.php?id=<?php echo $service['id']; ?>" class="btn btn-primary w-100">
                                Book Now <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Hiring Posts Section -->
    <section class="py-5 bg-white border-top">
        <div class="container">
            <div class="text-center mb-5">
                <span class="badge bg-success mb-2 px-3 py-2 rounded-pill">We're Hiring</span>
                <h2 class="fw-bold mb-3">Career Opportunities</h2>
                <p class="text-muted">Join the top-rated service providers on our platform</p>
            </div>

            <?php if($hiring_result && mysqli_num_rows($hiring_result) > 0): ?>
            <div class="row g-4">
                <?php while($job = mysqli_fetch_assoc($hiring_result)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <img src="<?php echo $job['provider_image'] ? $job['provider_image'] : 'images/default-avatar.jpg'; ?>" 
                                     alt="Provider" class="rounded-circle me-3 border" width="50" height="50" style="object-fit: cover;">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($job['business_name'] ? $job['business_name'] : $job['provider_name']); ?></h6>
                                    <small class="text-muted"><i class="fas fa-building me-1"></i> Hiring Now</small>
                                </div>
                            </div>
                            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($job['title']); ?></h5>
                            <p class="text-muted small mb-3"><?php echo htmlspecialchars(substr($job['description'], 0, 100)); ?>...</p>
                            
                            <?php if(!empty($job['location'])): ?>
                            <div class="mb-2 text-muted small">
                                <i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo htmlspecialchars($job['location']); ?>
                            </div>
                            <?php endif; ?>
                            <?php if(!empty($job['salary'])): ?>
                            <div class="mb-0">
                                <span class="badge bg-light text-dark border"><i class="fas fa-money-bill-wave text-success me-1"></i> <?php echo htmlspecialchars($job['salary']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-transparent border-top-0 pt-0 pb-4 px-4">
                            <a href="job-detail.php?id=<?php echo $job['id']; ?>" class="btn btn-outline-primary w-100">View Details</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="jobs.php" class="btn btn-outline-success btn-lg">View All Jobs</a>
            </div>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-briefcase fa-3x text-muted mb-3 opacity-50"></i>
                <h5 class="text-muted fw-normal">No career opportunities available at the moment.</h5>
                <p class="text-muted small">Check back later for new openings!</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold mb-3">How It Works</h2>
                <p class="text-muted">Book a service in 3 simple steps</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="step-number mb-3">
                            <span class="badge bg-primary rounded-circle p-3 fs-3">1</span>
                        </div>
                        <div class="step-icon mb-3">
                            <i class="fas fa-search fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-semibold mb-3">Choose a Service</h4>
                        <p class="text-muted">Browse through our categories and select the service you need</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="step-number mb-3">
                            <span class="badge bg-primary rounded-circle p-3 fs-3">2</span>
                        </div>
                        <div class="step-icon mb-3">
                            <i class="fas fa-calendar-check fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-semibold mb-3">Schedule Booking</h4>
                        <p class="text-muted">Pick your preferred date and time for the service</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-4">
                        <div class="step-number mb-3">
                            <span class="badge bg-primary rounded-circle p-3 fs-3">3</span>
                        </div>
                        <div class="step-icon mb-3">
                            <i class="fas fa-check-circle fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-semibold mb-3">Get It Done</h4>
                        <p class="text-muted">Our verified professional will complete the job to your satisfaction</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h2 class="fw-bold mb-3">Are You a Service Provider?</h2>
                    <p class="lead mb-0">Join our platform and grow your business with thousands of customers</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <a href="provider-register.php" class="btn btn-light btn-lg">Register as Provider</a>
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
                    <p class="text-muted">Your trusted platform for professional home services. Quality, reliability, and satisfaction guaranteed.</p>
                    <div class="social-links mt-3">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h6 class="fw-semibold mb-3 text-white">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="about.php" class="text-light text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="services.php" class="text-light text-decoration-none">Services</a></li>
                        <li class="mb-2"><a href="providers.php" class="text-light text-decoration-none">Providers</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-light text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h6 class="fw-semibold mb-3 text-white">For Providers</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="provider-register.php" class="text-light text-decoration-none">Register</a></li>
                        <li class="mb-2"><a href="login.php" class="text-light text-decoration-none">Login</a></li>
                        <li class="mb-2"><a href="how-it-works.php" class="text-light text-decoration-none">How It Works</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4">
                    <h6 class="fw-semibold mb-3 text-white">Contact Info</h6>
                    <ul class="list-unstyled text-light">
                        <li class="mb-2"><i class="fas fa-phone me-2"></i> +880 1737-450245</li>
                        <li class="mb-2"><i class="fas fa-envelope me-2"></i> support.handyhome@gmail.com</li>
                        <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> Sylhet, Bangladesh</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-light">&copy; 2026 HandyHome. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="privacy.php" class="text-light text-decoration-none me-3">Privacy Policy</a>
                    <a href="terms.php" class="text-light text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/main.js"></script>
</body>
</html>
