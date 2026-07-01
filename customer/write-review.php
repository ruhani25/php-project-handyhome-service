<?php
require_once '../includes/config.php';

// Check if user is logged in as customer
if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id = $_SESSION['user_id'];

// Fetch the completed order
$order_query = "SELECT o.*, s.title as service_title, u.full_name as provider_name 
                FROM orders o 
                JOIN services s ON o.service_id = s.id 
                JOIN users u ON o.provider_id = u.id 
                WHERE o.id = $order_id AND o.customer_id = $user_id AND o.status = 'completed'";
$order_result = mysqli_query($conn, $order_query);
$order = mysqli_fetch_assoc($order_result);

if(!$order) {
    die("Invalid order or order is not completed yet.");
}

// Check if a review already exists for this order
$review_check = mysqli_query($conn, "SELECT id FROM reviews WHERE order_id = $order_id");
if($review_check && mysqli_num_rows($review_check) > 0) {
    die("You have already reviewed this order.");
}

$errors = [];
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)$_POST['rating'];
    $comment = clean_input($_POST['comment']);

    if($rating < 1 || $rating > 5) {
        $errors[] = "Please select a valid rating between 1 and 5.";
    }

    if(empty($errors)) {
        // Save to reviews table
        $insert_review = "INSERT INTO reviews (order_id, service_id, provider_id, customer_id, rating, comment, created_at) 
                          VALUES ($order_id, {$order['service_id']}, {$order['provider_id']}, $user_id, $rating, '$comment', NOW())";
        
        if(mysqli_query($conn, $insert_review)) {
            // Automatically update provider's overall rating
            $provider_id = $order['provider_id'];
            $update_rating = "UPDATE provider_details 
                              SET total_reviews = total_reviews + 1, 
                                  rating = (SELECT AVG(rating) FROM reviews WHERE provider_id = $provider_id) 
                              WHERE user_id = $provider_id";
            mysqli_query($conn, $update_rating);
            
            $success = "Thank you! Your review has been submitted.";
        } else {
            $errors[] = "Failed to submit review. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write a Review - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-3">Rate your experience</h4>
                        <p class="text-muted">Service: <strong><?php echo htmlspecialchars($order['service_title']); ?></strong><br>Provider: <strong><?php echo htmlspecialchars($order['provider_name']); ?></strong></p>
                        
                        <?php if(!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0"><?php foreach($errors as $error) echo "<li>$error</li>"; ?></ul>
                            </div>
                        <?php endif; ?>

                        <?php if($success): ?>
                            <div class="alert alert-success text-center py-4">
                                <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                <h5><?php echo $success; ?></h5>
                                <a href="orders.php" class="btn btn-primary mt-3">Back to Orders</a>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Rating (1 to 5 Stars)</label>
                                    <select name="rating" class="form-select" required>
                                        <option value="5">⭐⭐⭐⭐⭐ (5/5) - Excellent</option>
                                        <option value="4">⭐⭐⭐⭐ (4/5) - Good</option>
                                        <option value="3">⭐⭐⭐ (3/5) - Average</option>
                                        <option value="2">⭐⭐ (2/5) - Poor</option>
                                        <option value="1">⭐ (1/5) - Terrible</option>
                                    </select>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Write your review</label>
                                    <textarea name="comment" class="form-control" rows="4" placeholder="Tell others about your experience with this provider..." required></textarea>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">Submit Review</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>