<?php
// config.php - Database configuration settings

// Start the session at the beginning of every script
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default XAMPP username
define('DB_PASSWORD', ''); // Default XAMPP password
define('DB_NAME', 'woxsen_navigator'); // The database we will create

// Attempt to connect to MySQL database
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if($link === false){
    die("ERROR: Could not connect. " . mysqli_connect_error());
}
?>

