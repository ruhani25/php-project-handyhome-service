<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Service - Provider</title>
    <style>
        #map { height: 400px; width: 100%; margin-bottom: 20px; }
    </style>
</head>
<body>
    <h2>Add a New Service</h2>
    <form action="save_service.php" method="POST">
        <label for="service_name">Service Name:</label>
        <input type="text" id="service_name" name="service_name" required><br><br>
        
        <label for="price">Price ($):</label>
        <input type="number" id="price" name="price" step="0.01" required><br><br>

        <label for="address">Address:</label>
        <input type="text" id="address" name="address" style="width: 300px;" required>
        <button type="button" onclick="geocodeAddress()">Find on Map</button>
        <button type="button" onclick="getProviderLocation()">Share My Current Location</button><br><br>

        <div id="map"></div>

        <input type="hidden" id="latitude" name="latitude" required>
        <input type="hidden" id="longitude" name="longitude" required>

        <button type="submit">Save Service</button>
    </form>

    <!-- Replace YOUR_GOOGLE_MAPS_API_KEY with your actual API key -->
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&callback=initMap" async defer></script>
    <script>
        let map, marker, geocoder;
        function initMap() {
            const defaultLocation = { lat: 40.7128, lng: -74.0060 }; // Default map center (e.g. New York)
            map = new google.maps.Map(document.getElementById("map"), { zoom: 12, center: defaultLocation });
            marker = new google.maps.Marker({ position: defaultLocation, map: map, draggable: true });
            geocoder = new google.maps.Geocoder();

            // Update lat/lng hidden inputs when the marker is dragged
            google.maps.event.addListener(marker, 'dragend', function(event) {
                document.getElementById("latitude").value = event.latLng.lat();
                document.getElementById("longitude").value = event.latLng.lng();
            });
        }

        function geocodeAddress() {
            const address = document.getElementById("address").value;
            geocoder.geocode({ 'address': address }, function(results, status) {
                if (status === 'OK') {
                    map.setCenter(results[0].geometry.location);
                    marker.setPosition(results[0].geometry.location);
                    document.getElementById("latitude").value = results[0].geometry.location.lat();
                    document.getElementById("longitude").value = results[0].geometry.location.lng();
                    
                    // Update address field to the full formatted address returned by Google
                    document.getElementById("address").value = results[0].formatted_address;
                } else {
                    alert('Geocode was not successful for the following reason: ' + status);
                }
            });
        }

        function getProviderLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const pos = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
                        
                        map.setCenter(pos);
                        marker.setPosition(pos);
                        document.getElementById("latitude").value = pos.lat;
                        document.getElementById("longitude").value = pos.lng;
                        
                        // Reverse geocode to get the text address from coordinates
                        geocoder.geocode({ 'location': pos }, function(results, status) {
                            if (status === 'OK' && results[0]) {
                                document.getElementById("address").value = results[0].formatted_address;
                            }
                        });
                    },
                    (error) => {
                        alert("Unable to retrieve your location. Please ensure location sharing is allowed in your browser.");
                    }
                );
            } else {
                alert("Geolocation is not supported by your browser.");
            }
        }
    </script>
</body>
</html>