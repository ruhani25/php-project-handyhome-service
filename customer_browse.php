<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Browse Services</title>
</head>
<body>
    <h2>Find Nearby Services</h2>
    
    <button id="getLocationBtn" onclick="getUserLocation()">Get My Location & Search</button>
    <p id="locationStatus"></p>

    <div id="controls" style="display: none;">
        <label for="sortOrder">Sort by:</label>
        <select id="sortOrder" onchange="fetchServices()">
            <option value="distance">Distance (Closest first)</option>
            <option value="price_asc">Price (Low to High)</option>
            <option value="price_desc">Price (High to Low)</option>
        </select>
    </div>

    <div id="servicesList" style="margin-top: 20px;">
        <!-- Services will be populated here via AJAX -->
    </div>

    <script>
        let userLat = null;
        let userLng = null;

        function getUserLocation() {
            const status = document.getElementById('locationStatus');
            if (navigator.geolocation) {
                status.textContent = "Locating...";
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        userLat = position.coords.latitude;
                        userLng = position.coords.longitude;
                        status.textContent = "Location found! Loading closest services...";
                        document.getElementById('controls').style.display = 'block';
                        fetchServices();
                    },
                    (error) => {
                        status.textContent = "Unable to retrieve your location. Please allow location permissions.";
                    }
                );
            } else {
                status.textContent = "Geolocation is not supported by your browser.";
            }
        }

        function fetchServices() {
            if (!userLat || !userLng) return;
            
            const sortOrder = document.getElementById('sortOrder').value;
            const url = `fetch_services.php?lat=${userLat}&lng=${userLng}&sort=${sortOrder}`;

            fetch(url)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('servicesList').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error fetching services:', error);
                });
        }
    </script>
</body>
</html>