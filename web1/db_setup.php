<?php
/**
 * Database Setup and Verification Script
 * Ginba Hotel Management System
 */

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Setup - Ginba Hotel</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        .status {
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            font-weight: bold;
        }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th { background: #f8f9fa; font-weight: 600; }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        .service-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
        }
        .service-running {
            background: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .service-stopped {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Database Setup & Verification - Ginba Hotel</h1>
        <p>This script checks and sets up your database connection and tables.</p>
";

try {
    // Include XAMPP status checker
    require_once 'xampp_status.php';

    // Step 0: Check XAMPP Services
    echo "<h2>Step 0: XAMPP Services Status</h2>";
    $xampp_status = checkXAMPPStatus();

    foreach ($xampp_status as $service => $info) {
        $icon = $info['status'] === 'running' ? '🟢' : '🔴';
        $class = $info['status'] === 'running' ? 'service-running' : 'service-stopped';
        $service_name = ucfirst($service);

        echo "<div class='service-status $class'>";
        echo "<span>$icon</span>";
        echo "<strong>$service_name</strong> (Port: {$info['port']}) - <strong>{$info['status']}</strong>";
        echo "</div>";
    }

    $services_running = array_reduce($xampp_status, function($carry, $service) {
        return $carry && ($service['status'] === 'running');
    }, true);

    if (!$services_running) {
        echo "<div class='status error'>❌ XAMPP services are not running properly. Please start Apache and MySQL in XAMPP Control Panel.</div>";
        echo "<div style='margin: 20px 0;'><a href='javascript:window.location.reload()' class='btn'>🔄 Refresh Status</a></div>";
        echo "</div></body></html>";
        exit();
    }

    // Step 1: Test MySQL Connection
    echo "<h2>Step 1: MySQL Connection Test</h2>";
    $conn = mysqli_connect("localhost", "root", "");
    if (!$conn) {
        throw new Exception("❌ MySQL connection failed: " . mysqli_connect_error());
    }
    echo "<div class='status success'>✅ MySQL connection successful</div>";

    // Step 2: Check/Create Database
    echo "<h2>Step 2: Database Check</h2>";
    $result = mysqli_query($conn, "SHOW DATABASES LIKE 'DB'");
    if (mysqli_num_rows($result) == 0) {
        echo "<div class='status warning'>⚠️ Database 'DB' does not exist. Creating...</div>";
        if (!mysqli_query($conn, "CREATE DATABASE DB")) {
            throw new Exception("❌ Failed to create database: " . mysqli_error($conn));
        }
        echo "<div class='status success'>✅ Database 'DB' created successfully</div>";
    } else {
        echo "<div class='status success'>✅ Database 'DB' exists</div>";
    }

    // Select database
    mysqli_select_db($conn, "DB");

    // Step 3: Check Tables
    echo "<h2>Step 3: Tables Check</h2>";
    $result = mysqli_query($conn, "SHOW TABLES");
    $existing_tables = [];
    while ($row = mysqli_fetch_array($result)) {
        $existing_tables[] = $row[0];
    }

    $required_tables = [
        'users', 'admins', 'roles', 'user_roles', 'bookings',
        'food_menu', 'food_orders', 'payments', 'combined_reservations'
    ];

    echo "<table>
        <tr><th>Table Name</th><th>Status</th><th>Records</th></tr>";

    foreach ($required_tables as $table) {
        $status = in_array($table, $existing_tables) ? '✅ Exists' : '❌ Missing';
        $record_count = 0;

        if (in_array($table, $existing_tables)) {
            $count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM `$table`");
            if ($count_result) {
                $count_row = mysqli_fetch_assoc($count_result);
                $record_count = $count_row['count'];
            }
        }

        $status_class = in_array($table, $existing_tables) ? 'success' : 'error';
        echo "<tr>
            <td><strong>$table</strong></td>
            <td><span class='$status_class'>$status</span></td>
            <td>$record_count records</td>
        </tr>";
    }
    echo "</table>";

    // Step 4: Test Application Connection
    echo "<h2>Step 4: Application Connection Test</h2>";
    mysqli_close($conn);

    // Test the actual connection.php
    require_once 'connection.php';
    if ($conn) {
        echo "<div class='status success'>✅ Application database connection successful</div>";

        // Test a sample query
        $test_query = mysqli_query($conn, "SELECT 1 as test");
        if ($test_query) {
            echo "<div class='status success'>✅ Sample query executed successfully</div>";
        } else {
            echo "<div class='status error'>❌ Sample query failed: " . mysqli_error($conn) . "</div>";
        }
    } else {
        echo "<div class='status error'>❌ Application database connection failed</div>";
    }

    // Step 5: Recommendations
    echo "<h2>Step 5: Recommendations & Actions</h2>";

    $missing_tables = array_diff($required_tables, $existing_tables);
    if (!empty($missing_tables)) {
        echo "<div class='status warning'>⚠️ Missing tables detected. Run setup.php to create them.</div>";
        echo "<a href='setup.php' class='btn btn-success'>Run Database Setup</a>";
    } else {
        echo "<div class='status success'>✅ All required tables exist</div>";
    }

    // Check if we have sample data
    $user_count = 0;
    $food_count = 0;
    if ($conn) {
        $user_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
        if ($user_result) {
            $user_row = mysqli_fetch_assoc($user_result);
            $user_count = $user_row['count'];
        }

        $food_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM food_menu");
        if ($food_result) {
            $food_row = mysqli_fetch_assoc($food_result);
            $food_count = $food_row['count'];
        }
    }

    if ($user_count == 0 || $food_count == 0) {
        echo "<div class='status info'>ℹ️ Sample data may be missing. Consider running setup.php to add sample data.</div>";
    }

    echo "<h2>Quick Actions</h2>";
    echo "<a href='index.php' class='btn'>🏠 Go to Home</a>";
    echo "<a href='login.php' class='btn'>🔐 Login</a>";
    echo "<a href='admin.php' class='btn btn-warning'>👨‍💼 Admin Login</a>";
    echo "<a href='setup.php' class='btn btn-success'>🔧 Run Setup</a>";

} catch (Exception $e) {
    echo "<div class='status error'>❌ Error: " . $e->getMessage() . "</div>";
    echo "<h2>Troubleshooting</h2>";
    echo "<ul>
        <li>Make sure XAMPP is running (both Apache and MySQL)</li>
        <li>Check if MySQL service is started in XAMPP Control Panel</li>
        <li>Verify that port 3306 is not blocked by firewall</li>
        <li>Try restarting XAMPP services</li>
        <li>Check XAMPP error logs for more details</li>
    </ul>";
}

echo "
    </div>
</body>
</html>";
?>