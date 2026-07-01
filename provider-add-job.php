<?php
require_once 'includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('login.php');
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $provider_id = $_SESSION['user_id'];
    $title = isset($_POST['title']) ? clean_input($_POST['title']) : '';
    $description = isset($_POST['description']) ? clean_input($_POST['description']) : '';
    $requirements = isset($_POST['requirements']) ? clean_input($_POST['requirements']) : '';
    $salary = isset($_POST['salary']) ? clean_input($_POST['salary']) : '';
    $location = isset($_POST['location']) ? clean_input($_POST['location']) : '';
    $contact_info = isset($_POST['contact_info']) ? clean_input($_POST['contact_info']) : '';
    
    if(empty($title) || empty($description) || empty($location) || empty($contact_info)) {
        $error = "Job Title, Description, Location, and Contact Info are required!";
    } else {
        $query = "INSERT INTO hiring_posts (provider_id, title, description, requirements, salary, location, contact_info, is_active) 
                  VALUES ('$provider_id', '$title', '$description', '$requirements', '$salary', '$location', '$contact_info', 1)";
        
        if(mysqli_query($conn, $query)) {
            $success = "Hiring post created successfully! It is now visible on the Jobs page. You can manage it from <a href='provider/jobs.php' class='alert-link'>Manage Jobs</a>.";
        } else {
            $error = "Failed to create the post. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Post a Hiring Job - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h4 class="mb-0"><i class="fas fa-briefcase me-2"></i> Post a Hiring Job</h4>
                </div>
                <div class="card-body p-4">
                    <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                    <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3"><label class="form-label fw-bold">Job Title *</label><input type="text" name="title" class="form-control" required placeholder="e.g. Expert Plumber Needed"></div>
                        <div class="mb-3"><label class="form-label fw-bold">Job Description *</label><textarea name="description" class="form-control" rows="4" required placeholder="Describe the daily tasks..."></textarea></div>
                        <div class="mb-3"><label class="form-label fw-bold">Requirements</label><textarea name="requirements" class="form-control" rows="3" placeholder="e.g. 5+ years experience, local to Sylhet..."></textarea></div>
                        <div class="mb-3"><label class="form-label fw-bold">Salary / Compensation</label><input type="text" name="salary" class="form-control" placeholder="e.g. ৳15,000 - ৳25,000 / month"></div>
                        <div class="mb-3"><label class="form-label fw-bold">Location *</label><input type="text" name="location" class="form-control" required placeholder="e.g. Sylhet City"></div>
                        <div class="mb-4"><label class="form-label fw-bold">Contact Info *</label><input type="text" name="contact_info" class="form-control" required placeholder="e.g. Call 017... or email admin@..."></div>
                        
                        <button type="submit" class="btn btn-primary px-4"><i class="fas fa-paper-plane me-2"></i> Publish Job Post</button>
                        <a href="provider/jobs.php" class="btn btn-outline-secondary ms-2">Manage Jobs</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>