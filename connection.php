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
$conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// If connection failed because the database does not exist, try to create it then reconnect
if (!$conn) {
    $errno = mysqli_connect_errno();
    $errstr = mysqli_connect_error();
    if ($errno === 1049) { // Unknown database
        // Connect without specifying a database
        $tmpConn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
        if ($tmpConn) {
            $created = mysqli_query($tmpConn, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
            if ($created) {
                mysqli_close($tmpConn);
                // Reconnect to the newly created database
                $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            } else {
                error_log("Failed to create database " . DB_NAME . ": " . mysqli_error($tmpConn));
                mysqli_close($tmpConn);
            }
        } else {
            error_log("Temporary connection failed while attempting DB create: " . mysqli_connect_error());
        }
    }

    // If still not connected, show a friendly error
    if (!$conn) {
        error_log("Database connection failed: " . $errstr);
        die("\
            <div style='text-align: center; padding: 50px; font-family: Arial, sans-serif;'>\
                <h2 style='color: #dc3545;'>🔌 Database Connection Error</h2>\
                <p style='color: #6c757d; font-size: 18px;'>Unable to connect to the database.</p>\
                <p style='color: #6c757d;'>Please ensure XAMPP MySQL service is running.</p>\
                <div style='margin: 20px 0;'>\
                    <a href='setup.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>Run Setup</a>\
                    <a href='javascript:history.back()' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>Go Back</a>\
                </div>\
            </div>\
        ");
    }
}

// Set charset to avoid encoding issues
if (!mysqli_set_charset($conn, "utf8mb4")) {
    error_log("Error setting charset: " . mysqli_error($conn));
}

// Optional: Set timezone (adjust according to your needs)
mysqli_query($conn, "SET time_zone = '+00:00'");

// Ensure the `admins` table exists so pages that query it don't fatal.
$admins_table_sql = "CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255)
);";
if (!mysqli_query($conn, $admins_table_sql)) {
    error_log("Error ensuring admins table exists: " . mysqli_error($conn));
} else {
    // Insert a default admin if none exists (username: admin, password: admin123)
    $default_admin = 'admin';
    $check_sql = "SELECT id FROM admins WHERE username = '" . mysqli_real_escape_string($conn, $default_admin) . "' LIMIT 1";
    $check = mysqli_query($conn, $check_sql);
    if ($check && mysqli_num_rows($check) === 0) {
        $default_pass_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $escaped = mysqli_real_escape_string($conn, $default_pass_hash);
        $insert_sql = "INSERT INTO admins (username, password) VALUES ('" . mysqli_real_escape_string($conn, $default_admin) . "', '$escaped')";
        mysqli_query($conn, $insert_sql);
    }
}

// Ensure the `users` table exists to avoid fatal errors when admin pages query users.
$users_table_sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100),
    mobile VARCHAR(20),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
if (!mysqli_query($conn, $users_table_sql)) {
    error_log("Error ensuring users table exists: " . mysqli_error($conn));
}

// Ensure other tables used by the admin dashboard exist.
$roles_table_sql = "CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) UNIQUE,
    description TEXT
);";
if (!mysqli_query($conn, $roles_table_sql)) {
    error_log("Error ensuring roles table exists: " . mysqli_error($conn));
} else {
    // Insert basic roles if missing
    $roles = ['Customer','Admin','Manager','Chef','Housekeeper','Receptionist'];
    foreach ($roles as $r) {
        $r_esc = mysqli_real_escape_string($conn, $r);
        mysqli_query($conn, "INSERT IGNORE INTO roles (role_name, description) VALUES ('$r_esc', '')");
    }
}

$user_roles_sql = "CREATE TABLE IF NOT EXISTS user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    role_id INT,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);";
if (!mysqli_query($conn, $user_roles_sql)) {
    error_log("Error ensuring user_roles table exists: " . mysqli_error($conn));
}

$bookings_table_sql = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    check_in DATE,
    check_out DATE,
    room_type VARCHAR(50),
    status ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);";
if (!mysqli_query($conn, $bookings_table_sql)) {
    error_log("Error ensuring bookings table exists: " . mysqli_error($conn));
}

$food_menu_sql = "CREATE TABLE IF NOT EXISTS food_menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    price DECIMAL(10,2),
    description TEXT,
    category VARCHAR(50)
);";
if (!mysqli_query($conn, $food_menu_sql)) {
    error_log("Error ensuring food_menu table exists: " . mysqli_error($conn));
}

$food_orders_sql = "CREATE TABLE IF NOT EXISTS food_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    food_id INT,
    quantity INT,
    total_price DECIMAL(10,2),
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (food_id) REFERENCES food_menu(id) ON DELETE SET NULL
);";
if (!mysqli_query($conn, $food_orders_sql)) {
    error_log("Error ensuring food_orders table exists: " . mysqli_error($conn));
}

$payments_sql = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    amount DECIMAL(10,2),
    payment_method VARCHAR(50),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    related_to ENUM('booking', 'food_order', 'combined_reservation') DEFAULT 'booking',
    related_id INT,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);";
if (!mysqli_query($conn, $payments_sql)) {
    error_log("Error ensuring payments table exists: " . mysqli_error($conn));
}

$combined_sql = "CREATE TABLE IF NOT EXISTS combined_reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    booking_id INT,
    food_order_ids TEXT,
    total_amount DECIMAL(10,2),
    check_in DATE,
    check_out DATE,
    room_type VARCHAR(50),
    status ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    phone_notifications_sent BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
);";
if (!mysqli_query($conn, $combined_sql)) {
    error_log("Error ensuring combined_reservations table exists: " . mysqli_error($conn));
}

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
