<?php
/**
 * Database Connection Configuration
 * Ginba Hotel Management System
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'DB');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    // Log the error for debugging
    error_log("Database connection failed: " . mysqli_connect_error());

    // Show user-friendly error message
    die("
        <div style='text-align: center; padding: 50px; font-family: Arial, sans-serif;'>
            <h2 style='color: #dc3545;'>🔌 Database Connection Error</h2>
            <p style='color: #6c757d; font-size: 18px;'>Unable to connect to the database.</p>
            <p style='color: #6c757d;'>Please ensure XAMPP MySQL service is running.</p>
            <div style='margin: 20px 0;'>
                <a href='setup.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>Run Setup</a>
                <a href='javascript:history.back()' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>Go Back</a>
            </div>
        </div>
    ");
}

// Set charset to avoid encoding issues
if (!mysqli_set_charset($conn, "utf8mb4")) {
    error_log("Error setting charset: " . mysqli_error($conn));
}

// Optional: Set timezone (adjust according to your needs)
mysqli_query($conn, "SET time_zone = '+00:00'");

/**
 * Check if current user has admin privileges
 * @return bool True if user is admin, false otherwise
 */
function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') || 
           isset($_SESSION['admin_id']);
}

/**
 * Check if user is logged in (either as regular user or admin)
 * @return bool True if user is logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
}

// Connection successful - you can add additional setup here if needed
// For example, you could check if required tables exist and create them if they don't

?>
