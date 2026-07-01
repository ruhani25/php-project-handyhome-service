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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "INSERT INTO services (provider_id, service_name, address, latitude, longitude, price) 
            VALUES (:provider_id, :service_name, :address, :latitude, :longitude, :price)";
            
    $stmt = $pdo->prepare($sql);
    
    // Note: provider_id should ideally come from an active login session
    $stmt->execute([
        ':provider_id' => 1, 
        ':service_name' => $_POST['service_name'],
        ':address' => $_POST['address'],
        ':latitude' => $_POST['latitude'],
        ':longitude' => $_POST['longitude'],
        ':price' => $_POST['price']
    ]);
    
    echo "Service saved successfully! <a href='provider_add_service.php'>Add another</a>";
}
?>