<?php
// ============================================
// Database Configuration
// ============================================
// Change these values to match your server setup

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your MySQL username
define('DB_PASS', '');           // Your MySQL password
define('DB_NAME', 'inventory_db');

// Establish database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#e74c3c;">⚠️ Database Connection Failed</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Please check your database settings in <code>includes/config.php</code></p>
    </div>');
}

// Set charset to UTF-8
mysqli_set_charset($conn, 'utf8mb4');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
