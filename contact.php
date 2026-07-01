﻿﻿﻿<?php 
require_once 'includes/config.php';

$success = '';
$errors = [];
$logged_in_user = null;

if(is_logged_in()) {
    $current_user_id = (int)$_SESSION['user_id'];
    $current_user_result = mysqli_query($conn, "SELECT * FROM users WHERE id = $current_user_id");
    $logged_in_user = mysqli_fetch_assoc($current_user_result);
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $subject = clean_input($_POST['subject']);
    $message = clean_input($_POST['message']);
    $user_id = isset($_POST['user_id']) && $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : 'NULL';
    $user_type = isset($_POST['user_type']) && $_POST['user_type'] !== '' ? "'" . clean_input($_POST['user_type']) . "'" : 'NULL';
    
    if(empty($name)) $errors[] = "Name is required";
    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if(empty($subject)) $errors[] = "Subject is required";
    if(empty($message)) $errors[] = "Message is required";
    
    if(empty($errors)) {
        $is_support_user = $logged_in_user && in_array($logged_in_user['user_type'], ['customer', 'provider'], true);

        if($is_support_user) {
            $admin_id = get_admin_user_id();
            if($admin_id <= 0) {
                $errors[] = "Support is temporarily unavailable. Please try again later.";
            } else {
                $support_message = "Subject: $subject\n\n$message\n\nFrom: $name\nEmail: $email\nPhone: " . ($phone ?: 'N/A');
                $support_query = "INSERT INTO messages (sender_id, receiver_id, order_id, message) VALUES ($current_user_id, $admin_id, NULL, '$support_message')";

                if(mysqli_query($conn, $support_query)) {
                    $_POST = array();
                    redirect(($logged_in_user['user_type'] === 'provider' ? 'provider/messages.php' : 'customer/messages.php') . '?support=1&sent=1');
                } else {
                    $errors[] = "Failed to send message. Please try again.";
                }
            }
        } else {
            $insert_query = "INSERT INTO contact_messages (user_id, user_type, name, email, phone, subject, message) 
                            VALUES ($user_id, $user_type, '$name', '$email', '$phone', '$subject', '$message')";

            if(mysqli_query($conn, $insert_query)) {
                $success = "Thank you! Your message has been sent successfully. We'll get back to you soon.";
                $_POST = array();
            } else {
                $errors[] = "Failed to send message. Please try again.";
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
    <title>Contact Us - HandyHome</title>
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
                        <a class="nav-link" href="jobs.php">Jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">Contact</a>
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
            <div class="text-center">
                <h1 class="fw-bold mb-3">Get In Touch</h1>
                <p class="lead text-muted">Have questions? We'd love to hear from you!</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="py-5">
        <div class="container">
            <div class="row g-5">
                <!-- Contact Info -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-phone fa-3x text-primary"></i>
                            </div>
                            <h5 class="fw-semibold">Phone</h5>
                            <p class="text-muted mb-0">+880 1737-450245</p>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-envelope fa-3x text-primary"></i>
                            </div>
                            <h5 class="fw-semibold">Email</h5>
                            <p class="text-muted mb-0">support.handyhome@gmail.com</p>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <i class="fas fa-map-marker-alt fa-3x text-primary"></i>
                            </div>
                            <h5 class="fw-semibold">Address</h5>
                            <p class="text-muted mb-0">Sylhet, Bangladesh</p>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5">
                            <h3 class="fw-bold mb-4">Send Us a Message</h3>

                            <?php if(!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach($errors as $error): ?>
                                            <li><?php echo $error; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if($success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <?php if($logged_in_user): ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int)$logged_in_user['id']; ?>">
                                    <input type="hidden" name="user_type" value="<?php echo htmlspecialchars($logged_in_user['user_type']); ?>">
                                <?php endif; ?>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Your Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" required
                                               value="<?php echo isset($_POST['name']) ? $_POST['name'] : ($logged_in_user ? htmlspecialchars($logged_in_user['full_name']) : ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Your Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control" required
                                               value="<?php echo isset($_POST['email']) ? $_POST['email'] : ($logged_in_user ? htmlspecialchars($logged_in_user['email']) : ''); ?>">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control"
                                               value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ($logged_in_user ? htmlspecialchars($logged_in_user['phone']) : ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                                        <input type="text" name="subject" class="form-control" required
                                               value="<?php echo isset($_POST['subject']) ? $_POST['subject'] : ''; ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="6" required><?php echo isset($_POST['message']) ? $_POST['message'] : ''; ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <iframe src="https://maps.google.com/maps?q=Ambarkhana,%20Sylhet&t=&z=15&ie=UTF8&iwloc=&output=embed" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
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
                    <p class="text-light mb-1"><i class="fas fa-phone me-2"></i> +880 1737450245</p>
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
</body>
</html>
