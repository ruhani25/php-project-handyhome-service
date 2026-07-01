<?php 
require_once 'includes/config.php';

// Fetch active hiring posts
$hiring_query = "SELECT h.*, u.full_name as provider_name, u.profile_image as provider_image, pd.business_name 
                 FROM hiring_posts h 
                 JOIN users u ON h.provider_id = u.id 
                 LEFT JOIN provider_details pd ON u.id = pd.user_id 
                 WHERE h.is_active = 1 
                 ORDER BY h.created_at DESC";
$hiring_result = mysqli_query($conn, $hiring_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Opportunities - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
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
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="providers.php">Find Providers</a></li>
                    <li class="nav-item"><a class="nav-link active" href="jobs.php">Jobs</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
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
    <section class="py-5 bg-white shadow-sm">
        <div class="container text-center">
            <h1 class="fw-bold mb-3">Career Opportunities</h1>
            <p class="lead text-muted">Find job openings posted by our verified service providers</p>
        </div>
    </section>

    <!-- Jobs List -->
    <section class="py-5">
        <div class="container">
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
                            <p class="text-muted small mb-3"><?php echo htmlspecialchars(substr($job['description'], 0, 150)); ?>...</p>
                            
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
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-briefcase fa-4x text-muted mb-3 opacity-50"></i>
                <h4 class="text-muted">No career opportunities available at the moment.</h4>
                <p class="text-muted">Check back later for new openings!</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container text-center">
            <p class="mb-0 text-light">&copy; <?php echo date('Y'); ?> HandyHome. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>