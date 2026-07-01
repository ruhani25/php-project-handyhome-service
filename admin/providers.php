<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

// Handle approval/rejection
if(isset($_POST['action']) && isset($_POST['provider_id'])) {
    $provider_id = (int)$_POST['provider_id'];
    $action = clean_input($_POST['action']);
    
    if($action == 'approve') {
        $update_query = "UPDATE provider_details SET is_approved = 1, approved_at = NOW() WHERE user_id = $provider_id";
        if(mysqli_query($conn, $update_query)) {
            // Send approval email
            $user_query = "SELECT * FROM users WHERE id = $provider_id";
            $user_result = mysqli_query($conn, $user_query);
            $user = mysqli_fetch_assoc($user_result);
            
            $subject = "Provider Account Approved - " . SITE_NAME;
            $message = "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                        <h2 style='color: #10B981;'>Congratulations!</h2>
                        <p>Hi {$user['full_name']},</p>
                        <p>Your provider account has been approved! You can now start adding services and receiving orders.</p>
                        <p style='text-align: center; margin: 30px 0;'>
                            <a href='" . SITE_URL . "login.php' style='background: #10B981; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                Login to Dashboard
                            </a>
                        </p>
                        <p>Thank you for joining " . SITE_NAME . "!</p>
                    </div>
                </body>
                </html>
            ";
            if($user) {
                $email_sent = send_email($user['email'], $subject, $message);
                if(!$email_sent) {
                    $_SESSION['error'] = "Provider approved, but the email could not be sent.";
                }
            }

            if(!isset($_SESSION['error'])) {
                $_SESSION['success'] = "Provider approved successfully!";
            }
        } else {
            $_SESSION['error'] = "Approval failed. Database error: " . mysqli_error($conn);
        }
    } elseif($action == 'reject') {
        $update_query = "UPDATE provider_details SET is_approved = -1 WHERE user_id = $provider_id";
        if(mysqli_query($conn, $update_query)) {
            $user_query = "SELECT * FROM users WHERE id = $provider_id";
            $user_result = mysqli_query($conn, $user_query);
            $user = mysqli_fetch_assoc($user_result);

            if($user) {
                $subject = "Provider Account Update - " . SITE_NAME;
                $message = "
                    <html>
                    <body style='font-family: Arial, sans-serif;'>
                        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;'>
                            <h2 style='color: #EF4444;'>Application Update</h2>
                            <p>Hi {$user['full_name']},</p>
                            <p>Thank you for applying to become a provider on " . SITE_NAME . ".</p>
                            <p>After reviewing your details, we are unable to approve your provider account at this time.</p>
                            <p>If you believe this was a mistake or want to reapply, please contact our support team.</p>
                            <p style='text-align: center; margin: 30px 0;'>
                                <a href='" . SITE_URL . "contact.php' style='background: #EF4444; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    Contact Support
                                </a>
                            </p>
                            <p>Thank you for your interest in " . SITE_NAME . ".</p>
                        </div>
                    </body>
                    </html>
                ";
                $email_sent = send_email($user['email'], $subject, $message);
                if(!$email_sent) {
                    $_SESSION['error'] = "Provider rejected, but the email could not be sent.";
                }
            }

            if(!isset($_SESSION['error'])) {
                $_SESSION['success'] = "Provider rejected.";
            }
        } else {
            $_SESSION['error'] = "Rejection failed. Database error: " . mysqli_error($conn);
        }
    }
    
    redirect('providers.php');
}

// Fetch providers
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : 'pending';
$query = "SELECT u.id as user_id, u.full_name, u.email, u.phone, u.profile_image, u.created_at as user_created_at,
          pd.* FROM users u 
          JOIN provider_details pd ON u.id = pd.user_id 
          WHERE u.user_type = 'provider'";

if($status_filter == 'pending') {
    $query .= " AND pd.is_approved = 0";
} elseif($status_filter == 'approved') {
    $query .= " AND pd.is_approved = 1";
} elseif($status_filter == 'rejected') {
    $query .= " AND pd.is_approved = -1";
}

$query .= " ORDER BY u.created_at DESC";
$providers_result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Providers - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-home-lg-alt"></i> HandyHome - Admin
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i><?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="users.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users me-2"></i>Users
                    </a>
                    <a href="providers.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-user-tie me-2"></i>Providers
                    </a>
                    <a href="categories.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-th-large me-2"></i>Categories
                    </a>
                    <a href="services.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>Services
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>Orders
                    </a>
                    <a href="reviews.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>Reviews
                    </a>
                    <a href="settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog me-2"></i>Settings
                    </a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <h2 class="fw-bold mb-4">Manage Providers</h2>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <ul class="nav nav-pills">
                            <li class="nav-item">
                                <a class="nav-link <?php echo $status_filter == 'pending' ? 'active' : ''; ?>" href="providers.php?status=pending">
                                    Pending Approval
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $status_filter == 'approved' ? 'active' : ''; ?>" href="providers.php?status=approved">
                                    Approved
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $status_filter == 'rejected' ? 'active' : ''; ?>" href="providers.php?status=rejected">
                                    Rejected
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Provider</th>
                                        <th>Business Name</th>
                                        <th>Contact</th>
                                        <th>Experience</th>
                                        <th>Documents</th>
                                        <th>Registered</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($providers_result) > 0): ?>
                                        <?php while($provider = mysqli_fetch_assoc($providers_result)): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="../<?php echo $provider['profile_image'] ? $provider['profile_image'] : 'images/default-avatar.jpg'; ?>" 
                                                         class="rounded-circle me-2" width="40" height="40">
                                                    <div>
                                                        <div class="fw-semibold"><?php echo $provider['full_name']; ?></div>
                                                        <small class="text-muted"><?php echo $provider['email']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo $provider['business_name']; ?></td>
                                            <td><?php echo $provider['phone']; ?></td>
                                            <td><?php echo $provider['experience_years']; ?> years</td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <?php if($provider['nid_image']): ?>
                                                        <a href="../<?php echo DOCUMENT_PATH . $provider['nid_image']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-file me-1"></i>NID
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if($provider['trade_license']): ?>
                                                        <a href="../<?php echo DOCUMENT_PATH . $provider['trade_license']; ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                            <i class="fas fa-file me-1"></i>License
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><small><?php echo date('M d, Y', strtotime($provider['user_created_at'])); ?></small></td>
                                            <td>
                                                <?php if($provider['is_approved'] == 0): ?>
                                                    <div class="d-flex gap-2">
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="provider_id" value="<?php echo $provider['user_id']; ?>">
                                                            <input type="hidden" name="action" value="approve">
                                                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Approve this provider?')">
                                                                <i class="fas fa-check me-1"></i>Approve
                                                            </button>
                                                        </form>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="provider_id" value="<?php echo $provider['user_id']; ?>">
                                                            <input type="hidden" name="action" value="reject">
                                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Reject this provider?')">
                                                                <i class="fas fa-times me-1"></i>Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php elseif($provider['is_approved'] == 1): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No providers found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

