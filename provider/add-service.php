<?php
require_once '../includes/config.php';

// Check if user is logged in and is a provider
if(!is_logged_in() || !is_provider()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Fetch provider details
$provider_query = "SELECT u.*, pd.* FROM users u 
                   JOIN provider_details pd ON u.id = pd.user_id 
                   WHERE u.id = $user_id";
$provider_result = mysqli_query($conn, $provider_query);
$provider = mysqli_fetch_assoc($provider_result);

$profile_image_path = $provider['profile_image']
    ? (strpos($provider['profile_image'], PROFILE_PATH) === 0 ? $provider['profile_image'] : PROFILE_PATH . $provider['profile_image'])
    : 'images/default-avatar.jpg';

if(!$provider || (int)$provider['is_approved'] !== 1) {
    $status_message = (int)$provider['is_approved'] === -1
        ? "Your provider account was not approved. Please contact support if you want to reapply."
        : "Your provider account is pending approval. You can add services after approval.";
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Provider Access Limited - HandyHome</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body class="bg-light">
        <div class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-lg">
                        <div class="card-body p-5 text-center">
                            <i class="fas fa-info-circle fa-4x text-warning mb-4"></i>
                            <h2 class="fw-bold mb-3">Provider Access Limited</h2>
                            <p class="text-muted mb-4"><?php echo $status_message; ?></p>
                            <div class="mt-4">
                                <a href="dashboard.php" class="btn btn-outline-primary me-2">Back to Dashboard</a>
                                <a href="../contact.php" class="btn btn-primary">Contact Support</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

function slugify($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text === '' ? 'service' : $text;
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean_input($_POST['title']);
    $category_id = (int)clean_input($_POST['category_id']);
    $description = clean_input($_POST['description']);
    $short_description = clean_input($_POST['short_description']);
    $price = clean_input($_POST['price']);
    $delivery_time = (int)clean_input($_POST['delivery_time']);
    $address = clean_input($_POST['address']);
    $latitude = (float)$_POST['latitude'];
    $longitude = (float)$_POST['longitude'];

    if(empty($title)) $errors[] = "Service title is required";
    if(empty($category_id)) $errors[] = "Service category is required";
    if(empty($description)) $errors[] = "Service description is required";
    if(empty($price) || !is_numeric($price) || $price <= 0) $errors[] = "Valid price is required";
    if($delivery_time <= 0) $errors[] = "Delivery time must be at least 1 day";
    if(empty($address)) $errors[] = "Service address is required";
    if(empty($latitude) || empty($longitude)) $errors[] = "Please select your location on the map";

    if(empty($short_description)) {
        $short_description = substr($description, 0, 200);
    }

    $service_image = '';
    if(isset($_FILES['service_image']) && $_FILES['service_image']['error'] == 0) {
        $uploaded = upload_file($_FILES['service_image'], SERVICE_PATH);
        if(!$uploaded) {
            $errors[] = "Service image upload failed: " . get_last_upload_error();
        } else {
            $service_image = SERVICE_PATH . $uploaded;
        }
    }

    if(empty($errors)) {
        $base_slug = slugify($title);
        $slug = $base_slug;
        $suffix = 1;

        while(true) {
            $slug_check = "SELECT id FROM services WHERE slug = '$slug' LIMIT 1";
            $slug_result = mysqli_query($conn, $slug_check);
            if(mysqli_num_rows($slug_result) === 0) {
                break;
            }
            $slug = $base_slug . '-' . $suffix;
            $suffix++;
        }

        $insert_query = "INSERT INTO services (provider_id, category_id, title, slug, description, short_description, price, service_image, delivery_time, address, latitude, longitude)
                        VALUES ($user_id, $category_id, '$title', '$slug', '$description', '$short_description', '$price', '$service_image', $delivery_time, '$address', $latitude, $longitude)";

        if(mysqli_query($conn, $insert_query)) {
            $success = "Service added successfully.";
        } else {
            $errors[] = "Failed to add service. Please try again.";
        }
    }
}

$categories_query = "SELECT * FROM service_categories WHERE is_active = 1 ORDER BY display_order";
$categories_result = mysqli_query($conn, $categories_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Service - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-home-lg-alt"></i> HandyHome
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                               <img src="<?php echo '../' . $profile_image_path; ?>" 
                                 alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php echo $provider['business_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="services.php"><i class="fas fa-briefcase me-2"></i>My Services</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-shopping-bag me-2"></i>Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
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
                    <a href="services.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>My Services
                    </a>
                    <a href="add-service.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-plus-circle me-2"></i>Add Service
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>Orders
                    </a>
                    <a href="earnings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-dollar-sign me-2"></i>Earnings
                    </a>
                    <a href="reviews.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>Reviews
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <h2 class="fw-bold mb-4">Add New Service</h2>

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

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Service Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required 
                                           value="<?php echo isset($_POST['title']) ? $_POST['title'] : ''; ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Category <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-select" required>
                                        <option value="">Select category</option>
                                        <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo $category['category_name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Short Description</label>
                                <textarea name="short_description" class="form-control" rows="2" 
                                          placeholder="Brief summary for listings..."><?php echo isset($_POST['short_description']) ? $_POST['short_description'] : ''; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Full Description <span class="text-danger">*</span></label>
                                <textarea name="description" class="form-control" rows="5" required
                                          placeholder="Describe your service in detail..."><?php echo isset($_POST['description']) ? $_POST['description'] : ''; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Service Address & Location <span class="text-danger">*</span></label>
                                <div class="input-group mb-2">
                                    <input type="text" id="address" name="address" class="form-control" required 
                                           placeholder="Enter address or find on map" 
                                           value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                                    <button class="btn btn-outline-primary" type="button" onclick="geocodeAddress()"><i class="fas fa-search"></i> Find</button>
                                    <button class="btn btn-outline-success" type="button" onclick="getProviderLocation()"><i class="fas fa-map-marker-alt"></i> My Location</button>
                                </div>
                                <div id="map" style="height: 300px; width: 100%; border-radius: 8px;" class="border mb-2"></div>
                                <input type="hidden" id="latitude" name="latitude" value="<?php echo isset($_POST['latitude']) ? $_POST['latitude'] : ''; ?>" required>
                                <input type="hidden" id="longitude" name="longitude" value="<?php echo isset($_POST['longitude']) ? $_POST['longitude'] : ''; ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Base Price (৳) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="price" class="form-control" required 
                                           value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Delivery Time (days) <span class="text-danger">*</span></label>
                                    <input type="number" name="delivery_time" min="1" class="form-control" required 
                                           value="<?php echo isset($_POST['delivery_time']) ? $_POST['delivery_time'] : ''; ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Service Image</label>
                                    <input type="file" name="service_image" class="form-control" accept="image/*">
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-plus-circle me-2"></i>Add Service
                                </button>
                                <a href="services.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map, marker;
        
        function initMap() {
            let startLat = document.getElementById("latitude").value || 23.8103;
            let startLng = document.getElementById("longitude").value || 90.4125;
            
            map = L.map('map').setView([startLat, startLng], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            marker = L.marker([startLat, startLng], {draggable: true}).addTo(map);
            
            marker.on('dragend', function(event) {
                const position = marker.getLatLng();
                document.getElementById("latitude").value = position.lat;
                document.getElementById("longitude").value = position.lng;
                reverseGeocode(position.lat, position.lng);
            });
        }

        function reverseGeocode(lat, lng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    if(data && data.display_name) {
                        document.getElementById("address").value = data.display_name;
                    }
                }).catch(err => console.error("Geocoding failed:", err));
        }

        function geocodeAddress() {
            const address = document.getElementById("address").value;
            if(!address) return;
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`)
                .then(response => response.json())
                .then(data => {
                    if(data && data.length > 0) {
                        const pos = new L.LatLng(data[0].lat, data[0].lon);
                        map.setView(pos, 15);
                        marker.setLatLng(pos);
                        document.getElementById("latitude").value = data[0].lat;
                        document.getElementById("longitude").value = data[0].lon;
                        document.getElementById("address").value = data[0].display_name;
                    } else {
                        alert('Address not found on the map.');
                    }
                }).catch(err => console.error("Search failed:", err));
        }

        function getProviderLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    const pos = new L.LatLng(position.coords.latitude, position.coords.longitude);
                    map.setView(pos, 15);
                    marker.setLatLng(pos);
                    document.getElementById("latitude").value = pos.lat;
                    document.getElementById("longitude").value = pos.lng;
                    reverseGeocode(pos.lat, pos.lng);
                }, (error) => { alert("Unable to retrieve your location. Please ensure location sharing is allowed in your browser."); });
            } else { alert("Geolocation is not supported by your browser."); }
        }
        
        document.addEventListener('DOMContentLoaded', initMap);
    </script>
</body>
</html>
