<?php
require_once 'includes/config.php';
require_once 'includes/order_tracking.php';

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

$service_id = isset($_GET['id']) ? (int)clean_input($_GET['id']) : 0;
if($service_id <= 0) {
    redirect('services.php');
}

$user_lat = null;
$user_lng = null;
if(is_logged_in() && is_customer()) {
    $customer_id = $_SESSION['user_id'];
    $user_query = mysqli_query($conn, "SELECT latitude, longitude FROM users WHERE id = $customer_id");
    $user_data = mysqli_fetch_assoc($user_query);
    if ($user_data && !empty($user_data['latitude']) && !empty($user_data['longitude'])) {
        $user_lat = $user_data['latitude'];
        $user_lng = $user_data['longitude'];
    }
}

$select_distance = "";
if ($user_lat && $user_lng) {
    $select_distance = ", ( 6371 * acos( cos( radians($user_lat) ) * cos( radians( s.latitude ) ) * cos( radians( s.longitude ) - radians($user_lng) ) + sin( radians($user_lat) ) * sin( radians( s.latitude ) ) ) ) AS distance_in_km";
}

$service_query = "SELECT s.*, u.full_name as provider_name, u.profile_image as provider_image, u.phone as provider_phone, u.address as provider_address, u.city as provider_city,
                  sc.category_name, pd.rating, pd.total_reviews, pd.is_approved" . $select_distance . "
                  FROM services s
                  JOIN users u ON s.provider_id = u.id
                  JOIN service_categories sc ON s.category_id = sc.id
                  LEFT JOIN provider_details pd ON u.id = pd.user_id
                  WHERE s.id = $service_id AND s.is_active = 1 AND pd.is_approved = 1";
$service_result = mysqli_query($conn, $service_query);
$service = mysqli_fetch_assoc($service_result);

if(!$service) {
    redirect('services.php');
}

$bid_error = '';
$bid_success = '';
$existing_bid = null;
$favorite_success = '';
$favorite_error = '';
$is_favorite = false;

if(is_logged_in() && is_customer()) {
    $customer_id = $_SESSION['user_id'];
    $existing_query = "SELECT * FROM service_bids WHERE service_id = $service_id AND customer_id = $customer_id";
    $existing_result = mysqli_query($conn, $existing_query);
    $existing_bid = mysqli_fetch_assoc($existing_result);

    $favorite_query = "SELECT id FROM favorites WHERE customer_id = $customer_id AND service_id = $service_id LIMIT 1";
    $favorite_result = mysqli_query($conn, $favorite_query);
    $is_favorite = mysqli_fetch_assoc($favorite_result) ? true : false;
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['favorite_action'])) {
    if(!is_logged_in() || !is_customer()) {
        $favorite_error = 'Please login as a customer to save favorites.';
    } else {
        $customer_id = (int)$_SESSION['user_id'];
        if($_POST['favorite_action'] === 'add') {
            $insert_favorite = "INSERT IGNORE INTO favorites (customer_id, service_id) VALUES ($customer_id, $service_id)";
            if(mysqli_query($conn, $insert_favorite)) {
                $favorite_success = 'Service added to favorites.';
                $is_favorite = true;
            } else {
                $favorite_error = 'Unable to add this service to favorites.';
            }
        } elseif($_POST['favorite_action'] === 'remove') {
            $delete_favorite = "DELETE FROM favorites WHERE customer_id = $customer_id AND service_id = $service_id";
            if(mysqli_query($conn, $delete_favorite)) {
                $favorite_success = 'Service removed from favorites.';
                $is_favorite = false;
            } else {
                $favorite_error = 'Unable to remove this service from favorites.';
            }
        }
    }
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bid_amount'])) {
    if(!is_logged_in() || !is_customer()) {
        $bid_error = "Please login as a customer to place a bid.";
    } else {
        $customer_id = $_SESSION['user_id'];
        $bid_amount = clean_input($_POST['bid_amount']);

        if(empty($bid_amount) || !is_numeric($bid_amount) || $bid_amount <= 0) {
            $bid_error = "Please enter a valid bid amount.";
        } elseif($existing_bid && $existing_bid['status'] === 'accepted') {
            $bid_error = "Your bid has already been accepted.";
        } else {
            if($existing_bid) {
                $update_bid = "UPDATE service_bids SET bid_amount = '$bid_amount', status = 'pending'
                               WHERE id = {$existing_bid['id']}";
                if(mysqli_query($conn, $update_bid)) {
                    $bid_success = "Your bid was updated successfully.";
                } else {
                    $bid_error = "Failed to update bid. Please try again.";
                }
            } else {
                $insert_bid = "INSERT INTO service_bids (service_id, provider_id, customer_id, bid_amount, message)
                               VALUES ($service_id, {$service['provider_id']}, $customer_id, '$bid_amount', '')";
                if(mysqli_query($conn, $insert_bid)) {
                    $bid_success = "Your bid was submitted successfully.";
                } else {
                    $bid_error = "Failed to submit bid. Please try again.";
                }
            }

            if($bid_success) {
                $existing_query = "SELECT * FROM service_bids WHERE service_id = $service_id AND customer_id = $customer_id";
                $existing_result = mysqli_query($conn, $existing_query);
                $existing_bid = mysqli_fetch_assoc($existing_result);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $service['title']; ?> - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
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

    <section class="py-5 bg-light">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm">
                        <img src="<?php echo $service['service_image'] ? $service['service_image'] : 'images/default-service.jpg'; ?>" 
                             class="card-img-top" alt="<?php echo $service['title']; ?>" style="height: 320px; object-fit: cover;">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-primary"><?php echo $service['category_name']; ?></span>
                                <div class="text-warning">
                                    <?php
                                    $rating = $service['rating'] ? $service['rating'] : 0;
                                    for($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                    <small class="text-muted">(<?php echo $service['total_reviews']; ?>)</small>
                                </div>
                            </div>
                            <h2 class="fw-bold mb-3"><?php echo $service['title']; ?></h2>
                            <p class="text-muted mb-4"><?php echo nl2br($service['description']); ?></p>
                            <div class="d-flex align-items-center mb-4">
                                <img src="<?php echo $service['provider_image'] ? $service['provider_image'] : 'images/default-avatar.jpg'; ?>" 
                                     alt="Provider" class="rounded-circle me-3" width="50" height="50">
                                <div>
                                    <div class="fw-semibold"><?php echo $service['provider_name']; ?></div>
                                    <small class="text-muted d-block">Phone: <?php echo $service['provider_phone']; ?></small>
                                </div>
                            </div>

                            <div class="provider-location-info p-3 bg-light rounded border">
                                <h6 class="fw-bold mb-2">Provider Location</h6>
                                <p class="mb-1 text-muted">
                                    <i class="fas fa-map-marker-alt text-danger me-2"></i> 
                                    <?php 
                                    if (!empty($service['address'])) {
                                        echo htmlspecialchars($service['address']);
                                    } else {
                                        $address_parts = array_filter([$service['provider_address'], $service['provider_city']]);
                                        echo htmlspecialchars(implode(', ', $address_parts)); 
                                    }
                                    ?>
                                </p>

                                <?php if (isset($service['distance_in_km']) && !is_null($service['distance_in_km'])): ?>
                                    <p class="mb-0 text-muted">
                                        <i class="fas fa-route text-primary me-2"></i> 
                                        Distance: <strong><?php echo number_format($service['distance_in_km'], 1); ?> km</strong> away
                                    </p>
                                <?php elseif(is_logged_in() && is_customer()): ?>
                                    <p class="mb-0 text-muted small mt-2">
                                        <i class="fas fa-info-circle text-primary me-1"></i> <button onclick="getRealTimeLocation()" class="btn btn-link btn-sm p-0 text-decoration-none">Use real-time location</button> to see the distance.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mt-4">
                        <div class="card-body p-4">
                            <h4 class="fw-bold mb-4">Customer Reviews</h4>
                            <?php 
                            $reviews_query = mysqli_query($conn, "SELECT r.*, u.full_name as customer_name, u.profile_image as customer_image FROM reviews r JOIN users u ON r.customer_id = u.id WHERE r.service_id = $service_id ORDER BY r.created_at DESC LIMIT 10");
                            if($reviews_query && mysqli_num_rows($reviews_query) > 0): 
                                while($review = mysqli_fetch_assoc($reviews_query)):
                                    $review_rating = isset($review['rating']) ? (int)$review['rating'] : 5;
                                    $review_comment = isset($review['comment']) ? $review['comment'] : (isset($review['review']) ? $review['review'] : '');
                                    $review_date = isset($review['created_at']) ? date('M d, Y', strtotime($review['created_at'])) : '';
                            ?>
                                <div class="mb-4 pb-4 border-bottom">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="<?php echo !empty($review['customer_image']) ? $review['customer_image'] : 'images/default-avatar.jpg'; ?>" alt="Customer" class="rounded-circle me-3" width="40" height="40" style="object-fit: cover;">
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($review['customer_name']); ?></h6>
                                            <div class="text-warning small">
                                                <?php
                                                for($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $review_rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                                }
                                                ?>
                                                <span class="text-muted ms-2"><?php echo $review_date; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($review_comment)); ?></p>
                                </div>
                            <?php 
                                endwhile;
                            else: 
                            ?>
                                <p class="text-muted">No reviews yet for this service.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4">
                            <h4 class="fw-bold mb-2">Base Price</h4>
                            <div class="display-6 text-primary fw-bold mb-3">৳<?php echo number_format($service['price'], 0); ?></div>
                            <p class="text-muted">Delivery time: <?php echo (int)$service['delivery_time']; ?> day(s)</p>

                            <?php if($existing_bid): ?>
                                <div class="alert alert-info">
                                    <div class="fw-semibold">Your current bid</div>
                                    <div>Amount: ৳<?php echo number_format($existing_bid['bid_amount'], 0); ?></div>
                                    <div>Status: <?php echo ucfirst($existing_bid['status']); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if($bid_error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $bid_error; ?>
                                </div>
                            <?php endif; ?>

                            <?php if($favorite_error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $favorite_error; ?>
                                </div>
                            <?php endif; ?>

                            <?php if($favorite_success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $favorite_success; ?>
                                </div>
                            <?php endif; ?>

                            <?php if($bid_success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $bid_success; ?>
                                </div>
                            <?php endif; ?>

                            <h5 class="fw-semibold mb-3">Service Options</h5>

                            <?php if(is_logged_in() && is_customer()): ?>
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="favorite_action" value="<?php echo $is_favorite ? 'remove' : 'add'; ?>">
                                    <button type="submit" class="btn <?php echo $is_favorite ? 'btn-outline-danger' : 'btn-outline-primary'; ?> w-100">
                                        <i class="fas <?php echo $is_favorite ? 'fa-heart-crack' : 'fa-heart'; ?> me-2"></i>
                                        <?php echo $is_favorite ? 'Remove from Favorites' : 'Save to Favorites'; ?>
                                    </button>
                                </form>
                                
                                <a href="book-service.php?id=<?php echo $service_id; ?>" class="btn btn-success w-100 mb-3">
                                    <i class="fas fa-shopping-cart me-2"></i>Purchase Service (৳<?php echo number_format($service['price'], 0); ?>)
                                </a>
                                
                                <a href="customer/messages.php?provider_id=<?php echo $service['provider_id']; ?>" class="btn btn-info w-100 mb-4 text-white">
                                    <i class="fas fa-envelope me-2"></i>Message Provider
                                </a>

                                <hr>
                                <h6 class="fw-semibold mb-3">Or Place a Bid (Optional)</h6>

                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Bid Amount (৳)</label>
                                        <input type="number" step="0.01" name="bid_amount" class="form-control" required
                                               value="<?php echo $existing_bid ? $existing_bid['bid_amount'] : ''; ?>">
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-gavel me-2"></i>Submit Bid
                                    </button>
                                </form>
                            <?php elseif(is_logged_in() && is_provider()): ?>
                                <div class="alert alert-warning mb-0">
                                    Providers cannot purchase or bid on services.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    Please login as a customer to purchase or bid.
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="login.php" class="btn btn-success">Login to Purchase</a>
                                    <a href="login.php" class="btn btn-outline-primary">Login to Bid</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h5 class="fw-semibold mb-3">What happens next?</h5>
                            <ul class="text-muted mb-0">
                                <li class="mb-2">If you purchase directly, the provider will be notified to start your order.</li>
                                <li class="mb-2">If you place a bid, the provider will review it.</li>
                                <li>If your bid is accepted, it will be converted into an order.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
                alert("Please allow location access to calculate distance.");
            });
        } else {
            alert("Geolocation is not supported by your browser.");
        }
    }
    </script>
</body>
</html>
