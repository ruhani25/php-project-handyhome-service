<?php 
require_once 'includes/config.php';

$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($job_id <= 0) {
    redirect('jobs.php');
}

$job_query = "SELECT h.*, u.full_name as provider_name, u.profile_image as provider_image, pd.business_name, pd.description as provider_desc 
              FROM hiring_posts h 
              JOIN users u ON h.provider_id = u.id 
              LEFT JOIN provider_details pd ON u.id = pd.user_id 
              WHERE h.id = $job_id AND h.is_active = 1";
$job_result = mysqli_query($conn, $job_query);
$job = mysqli_fetch_assoc($job_result);

if(!$job) {
    redirect('jobs.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($job['title']); ?> - HandyHome</title>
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
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link active" href="jobs.php">Jobs</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if(is_logged_in()): ?>
                        <a href="<?php echo is_admin() ? 'admin/dashboard.php' : (is_provider() ? 'provider/dashboard.php' : 'customer/dashboard.php'); ?>" class="btn btn-outline-primary">Dashboard</a>
                        <a href="logout.php" class="btn btn-primary">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-primary">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="fw-bold mb-3"><?php echo htmlspecialchars($job['title']); ?></h2>
                            <div class="d-flex flex-wrap gap-3 mb-4 text-muted">
                                <?php if(!empty($job['location'])): ?>
                                <div><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($job['location']); ?></div>
                                <?php endif; ?>
                                <?php if(!empty($job['salary'])): ?>
                                <div><i class="fas fa-money-bill-wave text-success me-1"></i> <?php echo htmlspecialchars($job['salary']); ?></div>
                                <?php endif; ?>
                                <div><i class="far fa-clock text-primary me-1"></i> Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></div>
                            </div>
                            
                            <h5 class="fw-bold mb-3">Job Description</h5>
                            <p class="text-muted mb-4" style="white-space: pre-line;"><?php echo htmlspecialchars($job['description']); ?></p>
                            
                            <?php if(!empty($job['requirements'])): ?>
                            <h5 class="fw-bold mb-3">Requirements</h5>
                            <p class="text-muted mb-4" style="white-space: pre-line;"><?php echo htmlspecialchars($job['requirements']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4 text-center">
                            <img src="<?php echo $job['provider_image'] ? $job['provider_image'] : 'images/default-avatar.jpg'; ?>" 
                                 alt="Provider" class="rounded-circle mb-3 border" width="100" height="100" style="object-fit: cover;">
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($job['business_name'] ? $job['business_name'] : $job['provider_name']); ?></h5>
                            <p class="text-muted small mb-4">Hiring Company / Provider</p>
                            
                            <div class="bg-light p-3 rounded text-start border border-success border-2">
                                <h6 class="fw-bold mb-2 text-success"><i class="fas fa-address-book me-2"></i> How to Contact:</h6>
                                <p class="text-dark mb-0 fw-medium">
                                    <?php echo !empty($job['contact_info']) ? htmlspecialchars($job['contact_info']) : 'Contact details not provided.'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>
</html>