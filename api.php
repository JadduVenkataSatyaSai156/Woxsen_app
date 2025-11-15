<?php
// api.php - The single API endpoint for the mobile app
require_once "config.php";

$action = $_REQUEST['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

// Use file_get_contents to read raw POST data for JSON
$input = json_decode(file_get_contents('php://input'), true);

switch ($action) {
    case 'login':
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $response['message'] = 'Email and password are required.';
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
                                // Login success
                                $_SESSION["loggedin"] = true;
                                $_SESSION["id"] = $id;
                                $_SESSION["name"] = $name;
                                $_SESSION["role"] = $role;

                                $response = [
                                    'status' => 'success',
                                    'message' => 'Login successful',
                                    'user' => [
                                        'id' => $id,
                                        'name' => $name,
                                        'email' => $email,
                                        'role' => $role
                                    ]
                                ];
                            } else {
                                $response['message'] = 'Invalid email or password.';
                            }
                        }
                    } else {
                        $response['message'] = 'Invalid email or password.';
                    }
                } else {
                    $response['message'] = 'Invalid email or password.';
                }
                mysqli_stmt_close($stmt);
            }
        }
        break;

    case 'register':
        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? '';

        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $response['message'] = 'All fields are required.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
            
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed_password, $role);
                if (mysqli_stmt_execute($stmt)) {
                    $response = ['status' => 'success', 'message' => 'Registration successful!'];
                } else {
                    $response['message'] = 'This email might already be registered.';
                }
                mysqli_stmt_close($stmt);
            }
        }
        break;

    case 'getCampusData':
        // Check if user is logged in
        if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
            $response['message'] = 'Unauthorized access.';
            break;
        }

        // Fetch all locations
        $locations = [];
        $sql_loc = "SELECT name, lat, lng FROM locations";
        $result_loc = mysqli_query($link, $sql_loc);
        while ($row = mysqli_fetch_assoc($result_loc)) {
            $locations[$row['name']] = ['lat' => (float)$row['lat'], 'lng' => (float)$row['lng']];
        }

        // Fetch all schedules
        $schedules = ['student' => [], 'faculty' => []];
        $sql_sch = "SELECT role, day, start_time, end_time, class_name, location_name FROM schedules";
        $result_sch = mysqli_query($link, $sql_sch);
        while ($row = mysqli_fetch_assoc($result_sch)) {
            $row['day'] = (int)$row['day'];
            $schedules[$row['role']][] = $row;
        }
        
        $response = [
            'status' => 'success',
            'locations' => $locations,
            'schedules' => $schedules
        ];
        break;
}

// Send the response back to the mobile app
echo json_encode($response);
mysqli_close($link);
?>

