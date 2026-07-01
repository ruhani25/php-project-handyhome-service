<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$user_result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_result);

if(!$user) {
    redirect('../login.php');
}

if(isset($_GET['remove'])) {
    $service_id = (int)$_GET['remove'];
    mysqli_query($conn, "DELETE FROM favorites WHERE customer_id = $user_id AND service_id = $service_id");
    redirect('favorites.php?removed=1');
}

$favorites_query = "SELECT f.*, s.title, s.slug, s.price, s.service_image, s.short_description,
                   u.id AS provider_id, u.full_name AS provider_name, u.profile_image AS provider_image,
                   sc.category_name
                   FROM favorites f
                   JOIN services s ON f.service_id = s.id
                   JOIN users u ON s.provider_id = u.id
                   JOIN service_categories sc ON s.category_id = sc.id
                   WHERE f.customer_id = $user_id
                   ORDER BY f.created_at DESC";
$favorites_result = mysqli_query($conn, $favorites_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorites - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome</a>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
                <a href="../contact.php" class="btn btn-light btn-sm">Contact Admin</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-shopping-bag me-2"></i>My Orders</a>
                    <a href="favorites.php" class="list-group-item list-group-item-action active"><i class="fas fa-heart me-2"></i>Favorites</a>
                    <a href="messages.php" class="list-group-item list-group-item-action"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">My Favorites</h2>
                        <p class="text-muted mb-0">Save services you want to revisit later.</p>
                    </div>
                    <a href="../services.php" class="btn btn-primary"><i class="fas fa-search me-2"></i>Browse Services</a>
                </div>

                <?php if(isset($_GET['removed'])): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Service removed from favorites.</div>
                <?php endif; ?>

                <div class="row g-4">
                    <?php if(mysqli_num_rows($favorites_result) > 0): ?>
                        <?php while($favorite = mysqli_fetch_assoc($favorites_result)): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="card border-0 shadow-sm h-100 hover-lift">
                                    <img src="<?php echo $favorite['service_image'] ? '../' . $favorite['service_image'] : '../images/default-service.jpg'; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($favorite['title']); ?>" style="height: 200px; object-fit: cover;">
                                    <div class="card-body d-flex flex-column">
                                        <span class="badge bg-primary align-self-start mb-2"><?php echo htmlspecialchars($favorite['category_name']); ?></span>
                                        <h5 class="fw-semibold mb-2"><?php echo htmlspecialchars($favorite['title']); ?></h5>
                                        <p class="text-muted small mb-3 flex-grow-1"><?php echo htmlspecialchars(substr($favorite['short_description'] ?: '', 0, 120)); ?></p>
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="<?php echo $favorite['provider_image'] ? '../' . $favorite['provider_image'] : '../images/default-avatar.jpg'; ?>" alt="Provider" class="rounded-circle me-2" width="30" height="30">
                                            <div>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($favorite['provider_name']); ?></small>
                                                <small class="text-muted">৳<?php echo number_format((float)$favorite['price'], 0); ?></small>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="../service-detail.php?id=<?php echo (int)$favorite['service_id']; ?>" class="btn btn-primary flex-fill">View</a>
                                            <a href="messages.php?provider_id=<?php echo (int)$favorite['provider_id']; ?>" class="btn btn-outline-primary">Message</a>
                                            <a href="favorites.php?remove=<?php echo (int)$favorite['service_id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Remove from favorites?');"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5 bg-white rounded shadow-sm">
                                <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                                <h5 class="fw-semibold">No favorites yet</h5>
                                <p class="text-muted mb-4">Use the heart button on a service detail page to save it here.</p>
                                <a href="../services.php" class="btn btn-primary">Find Services</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>