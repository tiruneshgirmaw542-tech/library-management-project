<?php
/**
 * Database Status Utility
 * Provides functions to check database connection and status
 */

function checkDatabaseConnection() {
    static $status = null;

    if ($status !== null) {
        return $status;
    }

    try {
        // Test basic MySQL connection
        $conn = mysqli_connect("localhost", "root", "");
        if (!$conn) {
            $status = ['status' => 'error', 'message' => 'MySQL connection failed'];
            return $status;
        }

        // Check if database exists
        $result = mysqli_query($conn, "SHOW DATABASES LIKE 'DB'");
        if (mysqli_num_rows($result) == 0) {
            mysqli_close($conn);
            $status = ['status' => 'warning', 'message' => 'Database DB does not exist'];
            return $status;
        }

        // Test connection to specific database
        mysqli_close($conn);
        $conn = mysqli_connect("localhost", "root", "", "DB");
        if (!$conn) {
            $status = ['status' => 'error', 'message' => 'Cannot connect to database DB'];
            return $status;
        }

        // Check if tables exist
        $result = mysqli_query($conn, "SHOW TABLES");
        $table_count = mysqli_num_rows($result);

        mysqli_close($conn);

        if ($table_count == 0) {
            $status = ['status' => 'warning', 'message' => 'Database exists but no tables found'];
        } else {
            $status = ['status' => 'success', 'message' => 'Database connected successfully', 'tables' => $table_count];
        }

        return $status;

    } catch (Exception $e) {
        $status = ['status' => 'error', 'message' => 'Database check failed: ' . $e->getMessage()];
        return $status;
    }
}

function getDatabaseStatusHTML() {
    $status = checkDatabaseConnection();

    $status_classes = [
        'success' => 'status-success',
        'warning' => 'status-warning',
        'error' => 'status-error'
    ];

    $icons = [
        'success' => '✅',
        'warning' => '⚠️',
        'error' => '❌'
    ];

    $class = $status_classes[$status['status']] ?? 'status-info';
    $icon = $icons[$status['status']] ?? 'ℹ️';

    $html = "<div class='db-status $class'>";
    $html .= "<span class='db-icon'>$icon</span>";
    $html .= "<span class='db-message'>{$status['message']}</span>";

    if (isset($status['tables'])) {
        $html .= "<span class='db-details'>{$status['tables']} tables</span>";
    }

    $html .= "</div>";

    return $html;
}

function requireDatabaseConnection() {
    $status = checkDatabaseConnection();

    if ($status['status'] === 'error') {
        header("Location: db_setup.php?error=" . urlencode($status['message']));
        exit();
    }

    if ($status['status'] === 'warning') {
        // Could show a warning but continue
        error_log("Database warning: " . $status['message']);
    }
}

// CSS for status display
function getDatabaseStatusCSS() {
    return "
    <style>
    .db-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        margin: 5px 0;
    }
    .status-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .status-warning {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    .status-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .status-info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    .db-icon {
        font-size: 16px;
    }
    .db-details {
        font-size: 12px;
        opacity: 0.8;
        margin-left: 8px;
    }
    </style>
    ";
}
?>