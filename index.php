<?php
// index.php - Main Application File
require_once "config.php"; // Connect to the database and start sessions

// --- ACTION HANDLING (Login, Logout, Register) ---
$action = $_REQUEST['action'] ?? 'home';
$error_message = '';
$success_message = '';

// Handle Registration
if ($action == 'register' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error_message = "All fields are required.";
    } else {
        // Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed_password, $role);
            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Registration successful! Please log in.";
                $action = 'showLogin'; // Show login page after successful registration
            } else {
                $error_message = "Something went wrong. This email might already be registered.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle Login
if ($action == 'login' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error_message = "Please enter email and password.";
    } else {
        $sql = "SELECT id, name, email, password, role FROM users WHERE email = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $id, $name, $email, $hashed_password, $role);
                    if (mysqli_stmt_fetch($stmt)) {
                        if (password_verify($password, $hashed_password)) {
                            // Password is correct, so start a new session
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["name"] = $name;
                            $_SESSION["role"] = $role;
                            $_SESSION["email"] = $email; // Store email for "remember me"
                            
                            // Redirect to the main page (home)
                            header("location: index.php");
                            exit;
                        } else {
                            $error_message = "Invalid email or password.";
                        }
                    }
                } else {
                    $error_message = "Invalid email or password.";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle Logout
if ($action == 'logout') {
    $_SESSION = array(); // Clear all session variables
    session_destroy();
    header("location: index.php"); // Redirect to login page
    exit;
}

// --- DATA FETCHING FOR LOGGED-IN USERS ---
// This section securely loads data from the database *before* the page loads.
// This SOLVES the "Could not load campus data" error.
$campus_data_json = "null";
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    
    // Fetch all locations from the database
    $locations = [];
    $sql_loc = "SELECT name, lat, lng FROM locations";
    $result_loc = mysqli_query($link, $sql_loc);
    while ($row = mysqli_fetch_assoc($result_loc)) {
        $locations[$row['name']] = [
            'lat' => (float)$row['lat'],
            'lng' => (float)$row['lng']
        ];
    }

    // Fetch all schedules from the database
    $schedules = ['student' => [], 'faculty' => []];
    $sql_sch = "SELECT role, day, start_time, end_time, class_name, location_name FROM schedules";
    $result_sch = mysqli_query($link, $sql_sch);
    while ($row = mysqli_fetch_assoc($result_sch)) {
        $row['day'] = (int)$row['day']; // Ensure day is an integer for JS
        $schedules[$row['role']][] = $row;
    }

    // Combine all data and encode as JSON to pass to JavaScript
    $campus_data = [
        'locations' => $locations,
        'schedules' => $schedules
    ];
    $campus_data_json = json_encode($campus_data);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Woxsen University Campus Navigator</title>
    
    <!-- Tailwind CSS for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Leaflet.js for mapping -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Leaflet Routing Machine for live turn-by-turn navigation -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    
    <style>
        /* Custom styles for the app */
        body, html { font-family: 'Inter', sans-serif; height: 100%; margin: 0; }
        .page-container { display: flex; flex-direction: column; height: 100vh; width: 100vw; }
        #map { flex-grow: 1; z-index: 10; cursor: default; }
        
        /* Custom icon for map markers */
        .custom-div-icon { 
            background-color: #ffffff; 
            border: 2px solid #ef4444; 
            border-radius: 50%; 
            color: #ef4444; 
            font-weight: bold; 
            text-align: center; 
            line-height: 26px; 
        }
        
        /* Style for the live user location dot */
        .user-location-marker { 
            background-color: #3b82f6; /* blue-500 */
            border-radius: 50%; 
            border: 3px solid #ffffff; 
            box-shadow: 0 0 0 3px #3b82f6; 
            width: 18px; 
            height: 18px; 
        }

        /* Improve the look of the routing instructions panel */
        .leaflet-routing-container {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            padding: 10px;
        }
    </style>
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-100">

    <?php if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true): ?>
        
        <!-- --- LOGIN & REGISTRATION PAGES (Logged-out users) --- -->

        <!-- Login Page -->
        <div id="loginPage" class="page-container justify-center items-center bg-gray-200" style="<?php echo ($action === 'showRegister') ? 'display:none;' : ''; ?>">
            <div class="w-full max-w-md p-8 space-y-6 bg-white rounded-xl shadow-lg">
                <img src="https://woxsen.edu.in/uploads/logonew-1678872591.png" alt="Woxsen Logo" class="w-40 mx-auto">
                <h2 class="text-2xl font-bold text-center text-gray-800">Welcome Back</h2>
                
                <!-- Error & Success Messages -->
                <?php if(!empty($error_message)): ?>
                    <div class="p-3 bg-red-100 text-red-700 rounded-lg"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <?php if(!empty($success_message)): ?>
                    <div class="p-3 bg-green-100 text-green-700 rounded-lg"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <form action="index.php?action=login" method="post" class="space-y-6">
                    <!-- Email input with datalist for remembered emails -->
                    <input name="email" id="loginEmail" list="rememberedEmails" type="email" required class="w-full px-4 py-2 mt-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="your.email@woxsen.edu.in">
                    <datalist id="rememberedEmails"></datalist> <!-- Dropdown for remembered emails -->

                    <input name="password" type="password" required class="w-full px-4 py-2 mt-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="••••••••">
                    <button type="submit" class="w-full py-3 font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">Login</button>
                </form>
                <p class="text-sm text-center text-gray-600">Don't have an account? <a href="index.php?action=showRegister" class="font-medium text-red-600 hover:underline">Register here</a></p>
            </div>
        </div>

        <!-- Registration Page -->
        <div id="registerPage" class="page-container justify-center items-center bg-gray-200" style="<?php echo ($action !== 'showRegister') ? 'display:none;' : ''; ?>">
            <div class="w-full max-w-md p-8 space-y-6 bg-white rounded-xl shadow-lg">
                <img src="https://woxsen.edu.in/uploads/logonew-1678872591.png" alt="Woxsen Logo" class="w-40 mx-auto">
                <h2 class="text-2xl font-bold text-center text-gray-800">Create Your Account</h2>
                 <?php if(!empty($error_message) && $action === 'register'): ?>
                    <div class="p-3 bg-red-100 text-red-700 rounded-lg"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <form action="index.php?action=register" method="post" class="space-y-4">
                    <input name="name" type="text" required placeholder="Full Name" class="w-full px-4 py-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                    <input name="email" type="email" required placeholder="Email Address" class="w-full px-4 py-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                    <input name="password" type="password" required placeholder="Password" class="w-full px-4 py-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                    <select name="role" required class="w-full px-4 py-2 text-base text-gray-700 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="" disabled selected>Select your role...</option><option value="student">Student</option><option value="faculty">Faculty</option>
                    </select>
                    <button type="submit" class="w-full py-3 font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">Register</button>
                </form>
                <p class="text-sm text-center text-gray-600">Already have an account? <a href="index.php?action=showLogin" class="font-medium text-red-600 hover:underline">Login here</a></p>
            </div>
        </div>

    <?php else: ?>
    
        <!-- --- APPLICATION PAGES (Logged-in users) --- -->
    
        <!-- Home Page (Dashboard) -->
        <div id="homePage" class="page-container bg-gray-100" style="<?php echo ($action !== 'navigator') ? '' : 'display:none;'; ?>">
            <header class="bg-white shadow-md p-4 flex justify-between items-center z-20">
                <div class="flex items-center space-x-3"><img src="https://woxsen.edu.in/uploads/logonew-1678872591.png" alt="Woxsen Logo" class="h-10"><h1 class="text-xl font-bold">Dashboard</h1></div>
                <a href="index.php?action=logout" class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700">Logout</a>
            </header>
            <main class="flex-grow p-6 overflow-y-auto">
                <h2 class="text-3xl font-bold">Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?>!</h2>
                <p class="mt-2 text-gray-600">Here's a look at your day. Your next class is highlighted below.</p>
                <div class="mt-8 max-w-2xl mx-auto">
                    <h3 class="text-xl font-semibold">Your Next Class</h3>
                    <div id="homeNextClass" class="mt-4 bg-white p-6 rounded-lg shadow-lg border-l-4 border-red-500"><p>Loading schedule...</p></div>
                    <a href="index.php?action=navigator" id="goToNavigatorBtn" class="mt-6 w-full block text-center bg-red-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-red-700">
                        <span>Open Campus Navigator</span>
                    </a>
                </div>
            </main>
        </div>

        <!-- Navigator Page -->
        <div id="navigatorPage" class="page-container" style="<?php echo ($action === 'navigator') ? '' : 'display:none;'; ?>">
            <header class="bg-white shadow-md p-4 flex justify-between items-center z-20">
                 <div class="flex items-center space-x-3"><a href="index.php?action=home" class="px-4 py-2 text-sm">&larr; Back to Dashboard</a><h1 class="text-xl font-bold">Campus Navigator</h1></div>
                 <div class="flex items-center space-x-4"><span id="currentTime" class="text-sm"></span><a href="index.php?action=logout" class="px-4 py-2 text-sm text-white bg-red-600 rounded-lg">Logout</a></div>
            </header>
            <div class="flex-grow flex flex-col md:flex-row relative">
                <!-- Control Panel -->
                <div class="bg-gray-50 p-4 md:w-80 lg:w-96 z-20 order-last md:order-last overflow-y-auto">
                    <h2 class="text-lg font-bold">Upcoming Class</h2>
                    <div id="navNextClassInfo" class="bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded-md shadow"></div>
                    
                    <!-- Live Location Status -->
                    <div id="locationStatus" class="mt-4 p-3 rounded-lg bg-yellow-100 text-yellow-800">Trying to find your location...</div>
                    
                    <button id="findNextClassBtn" class="mt-4 w-full bg-red-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-red-700">Route to Next Class</button>
                    
                    <!-- Message box for errors or info -->
                    <div id="messageBox" class="mt-4 p-3 bg-blue-50 rounded-lg hidden"></div>
                </div>
                <!-- The Map -->
                <div id="map" class="flex-grow"></div>
            </div>
        </div>

    <?php endif; ?>

    <!-- --- JAVASCRIPT --- -->
    <script>
        // --- DATA INJECTION FROM PHP ---
        // This line embeds all campus data from PHP directly into the JavaScript
        // This makes the app fast and fixes the "Could not load" error.
        const campusData = <?php echo $campus_data_json; ?>;
        
        <?php if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
        
        // --- LOGGED-IN JAVASCRIPT ---
        // This block only runs if the user is successfully logged in.
        
        // --- Store email on successful login for "remember me" dropdown ---
        (function() {
            const emailToStore = '<?php echo $_SESSION["email"] ?? ''; ?>';
            if (emailToStore) {
                let emails = JSON.parse(localStorage.getItem('rememberedEmails') || '[]');
                if (!emails.includes(emailToStore)) {
                    emails.push(emailToStore);
                    localStorage.setItem('rememberedEmails', JSON.stringify(emails));
                }
            }
        })();

        // Run script only if we have campus data
        if (campusData && (document.getElementById('navigatorPage') || document.getElementById('homePage'))) {
            
            // --- Global variables for the app ---
            let currentUser = {
                role: '<?php echo $_SESSION["role"]; ?>'
            };
            let map; 
            let routingControl = null; // Stores the Leaflet routing object
            let userLocationMarker = null; // Stores the user's blue dot
            let currentUserPosition = null; // Stores {lat, lng}
            let locations = campusData.locations;
            let schedules = campusData.schedules;
            const woxsenCenter = [17.5525, 78.2015]; // Map center fallback

            // --- Core App Logic ---

            // Updates the clock in the header
            const updateTime = () => { 
                if(document.getElementById('currentTime')) { 
                    document.getElementById('currentTime').textContent = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); 
                }
            };
            
            // Finds the user's next class from the schedule
            const getNextClass = (role) => {
                const now = new Date();
                const currentDay = now.getDay(); // 0 = Sunday, 1 = Monday, etc.
                const currentTimeStr = now.toTimeString().slice(0, 5); // "HH:mm"
                
                if (!schedules[role]) return null; // No schedule for this role
                
                const todaySchedule = schedules[role]
                    .filter(c => c.day == currentDay) // Find classes for today
                    .sort((a, b) => a.start_time.localeCompare(b.start_time)); // Sort by time
                    
                // Find the first class that starts *after* the current time
                return todaySchedule.find(c => c.start_time.slice(0, 5) > currentTimeStr);
            };

            // Updates the "Next Class" info box on the Home and Navigator pages
            const updateNextClassInfo = (role, elementId) => {
                const nextClass = getNextClass(role);
                const infoBox = document.getElementById(elementId);
                if (infoBox) {
                    if (nextClass) {
                        infoBox.innerHTML = `<p class="font-bold text-lg">${nextClass.class_name}</p><p>Time: <span class="font-semibold">${nextClass.start_time.slice(0,5)} - ${nextClass.end_time.slice(0,5)}</span></p><p>Location: <span class="font-semibold">${nextClass.location_name}</span></p>`;
                    } else {
                        infoBox.innerHTML = '<p class="font-semibold text-lg">No more classes scheduled for today!</p>';
                    }
                }
            };
            
            // --- "Google Maps-like" Routing Function ---
            // This function uses the OpenStreetMap routing engine
            const routeToNextClass = () => {
                const nextClass = getNextClass(currentUser.role);
                const messageBox = document.getElementById('messageBox');
                messageBox.innerHTML = '';
                messageBox.classList.add('hidden');

                // Clear any existing route from the map
                if (routingControl) {
                    map.removeControl(routingControl);
                    routingControl = null;
                }

                // We need the user's location to start routing
                if (!currentUserPosition) {
                    messageBox.innerHTML = 'Please wait, acquiring your location...';
                    messageBox.classList.remove('hidden');
                    return;
                }
                
                if (nextClass) {
                    const destinationName = nextClass.location_name;
                    if (!locations[destinationName]) {
                        messageBox.innerHTML = `Error: Destination "${destinationName}" not found in database.`;
                        messageBox.classList.remove('hidden');
                        return;
                    }
                    
                    const startPoint = L.latLng(currentUserPosition.lat, currentUserPosition.lng);
                    const endPoint = L.latLng(locations[destinationName].lat, locations[destinationName].lng);

                    // Create the routing control
                    routingControl = L.Routing.control({
                        waypoints: [
                            L.Routing.waypoint(startPoint, 'Your Location'),
                            L.Routing.waypoint(endPoint, destinationName)
                        ],
                        routeWhileDragging: true, // Allow dragging route
                        show: true, // Show the turn-by-turn instructions
                        createMarker: function(i, waypoint, n) {
                            if (i === 0) {
                                // Don't create a marker for the start, we have our own blue dot
                                return null;
                            }
                            // Use default marker for the destination
                            return L.marker(waypoint.latLng).bindPopup(`<b>${destinationName}</b>`);
                        }
                    }).addTo(map);

                } else {
                    messageBox.innerHTML = 'No upcoming class to route to.';
                    messageBox.classList.remove('hidden');
                }
            };

            // --- Map & Geolocation Initialization ---
            const initializeMap = () => {
                if (map) return; // Don't initialize twice
                
                map = L.map('map').setView(woxsenCenter, 17);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);

                // Add static markers for all locations from the database
                Object.keys(locations).forEach(key => {
                    const loc = locations[key];
                    const icon = L.divIcon({ 
                        className: 'custom-div-icon', 
                        html: `<b>${key.split(' - ')[0].substring(0,2)}</b>`, // e.g., "A" from "A - 101"
                        iconSize: [30, 30] 
                    });
                    L.marker([loc.lat, loc.lng], { icon: icon }).addTo(map).bindPopup(`<b>${key}</b>`);
                });

                // Start live location tracking
                startGeolocation();
            };

            const startGeolocation = () => {
                if (!navigator.geolocation) {
                    document.getElementById('locationStatus').textContent = 'Geolocation is not supported by your browser.';
                    return;
                }

                const onLocationFound = (e) => {
                    currentUserPosition = e.latlng;
                    const radius = e.accuracy;
                    const statusEl = document.getElementById('locationStatus');
                    statusEl.textContent = 'Your location is live.';
                    statusEl.className = 'mt-4 p-3 rounded-lg bg-green-100 text-green-800';

                    if (!userLocationMarker) {
                        // Create the user's blue dot marker first time
                        const userIcon = L.divIcon({ className: 'user-location-marker' });
                        userLocationMarker = L.marker(currentUserPosition, { icon: userIcon, zIndexOffset: 1000 })
                            .addTo(map)
                            .bindPopup(`You are here (accuracy: ${radius.toFixed(0)}m)`);
                        map.setView(currentUserPosition, 18); // Center on user first time
                    } else {
                        // Just update position on subsequent finds
                        userLocationMarker.setLatLng(currentUserPosition);
                    }

                    // --- Live Navigation Update ---
                    if (routingControl) {
                        // Update the starting waypoint of the route in real-time
                        routingControl.spliceWaypoints(0, 1, L.latLng(currentUserPosition.lat, currentUserPosition.lng));
                    }
                };

                const onLocationError = (e) => {
                    const statusEl = document.getElementById('locationStatus');
                    statusEl.textContent = `Location Error: ${e.message}. Using Main Gate as default.`;
                    statusEl.className = 'mt-4 p-3 rounded-lg bg-red-100 text-red-800';
                    // Use Main Gate as a fallback if location fails
                    if (!currentUserPosition) {
                        currentUserPosition = { lat: locations['Main Gate'].lat, lng: locations['Main Gate'].lng };
                    }
                };

                // Start watching the user's position
                // This will ask for location permissions
                map.locate({ setView: false, maxZoom: 18, watch: true, enableHighAccuracy: true });
                map.on('locationfound', onLocationFound);
                map.on('locationerror', onLocationError);
            };

            // --- INITIALIZATION & EVENT LISTENERS ---
            document.addEventListener('DOMContentLoaded', () => {
                
                // Check which page we are on and initialize accordingly
                if (document.getElementById('homePage').style.display !== 'none') {
                    // We are on the dashboard page
                    updateNextClassInfo(currentUser.role, 'homeNextClass');
                }
                
                if (document.getElementById('navigatorPage').style.display !== 'none') {
                    // This is the navigator page, initialize the map
                    initializeMap();
                    updateNextClassInfo(currentUser.role, 'navNextClassInfo');
                }

                // Attach event listener for the routing button
                if(document.getElementById('findNextClassBtn')){
                    document.getElementById('findNextClassBtn').addEventListener('click', routeToNextClass);
                }
                
                updateTime(); 
                setInterval(updateTime, 30000); // Update clock every 30 seconds
            });
        }

        <?php else: ?>

        // --- LOGGED-OUT JAVASCRIPT ---
        // This block runs only on the login/register page
        (function() {
            // Populate "remember me" email dropdown from localStorage
            const datalist = document.getElementById('rememberedEmails');
            if (datalist) {
                let emails = JSON.parse(localStorage.getItem('rememberedEmails') || '[]');
                emails.forEach(email => {
                    const option = document.createElement('option');
                    option.value = email;
                    datalist.appendChild(option);
                });
            }
        })();

        <?php endif; ?>
    </script>
</body>
</html>

