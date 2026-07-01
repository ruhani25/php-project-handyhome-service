<?php
// Database connection
$host = 'localhost';
$dbname = 'your_database_name'; // Replace with your DB name
$user = 'root'; // Replace with your DB user
$pass = ''; // Replace with your DB password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}

$userLat = isset($_GET['lat']) ? (float) $_GET['lat'] : 0;
$userLng = isset($_GET['lng']) ? (float) $_GET['lng'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'distance';

// Validate sorting input and map to SQL Order By clause
$orderBy = "distance ASC"; // Default
if ($sort === 'price_asc') {
    $orderBy = "price ASC, distance ASC";
} elseif ($sort === 'price_desc') {
    $orderBy = "price DESC, distance ASC";
}

// Haversine formula to calculate distance in Kilometers
$sql = "
    SELECT id, title AS service_name, address, price, latitude, longitude,
    ( 6371 * acos( 
        cos( radians(:userLat) ) * cos( radians( latitude ) ) 
        * cos( radians( longitude ) - radians(:userLng) ) 
        + sin( radians(:userLat) ) * sin( radians( latitude ) ) 
    ) ) AS distance 
    FROM services 
    ORDER BY $orderBy
";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':userLat', $userLat);
$stmt->bindParam(':userLng', $userLng);
$stmt->execute();

$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($services) > 0) {
    echo "<ul style='list-style-type: none; padding: 0;'>";
    foreach ($services as $service) {
        echo "<li style='margin-bottom: 15px; border: 1px solid #ccc; padding: 15px; border-radius: 5px;'>";
        echo "<h3 style='margin: 0 0 10px 0;'>" . htmlspecialchars($service['service_name']) . "</h3>";
        echo "<strong>Address:</strong> " . htmlspecialchars($service['address']) . "<br>";
        echo "<strong>Price:</strong> $" . htmlspecialchars($service['price']) . "<br>";
        echo "<strong>Distance:</strong> " . number_format($service['distance'], 2) . " km away<br>";
        echo "<a href='https://www.openstreetmap.org/?mlat=" . $service['latitude'] . "&mlon=" . $service['longitude'] . "#map=15/" . $service['latitude'] . "/" . $service['longitude'] . "' target='_blank' style='display: inline-block; margin-top: 10px; padding: 6px 12px; background: #10B981; color: white; text-decoration: none; border-radius: 5px;'>View on Map</a><br>";
        echo "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No services found nearby.</p>";
}
?>