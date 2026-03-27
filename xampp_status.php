<?php
/**
 * XAMPP Services Status Checker
 * Checks if Apache and MySQL services are running
 */

function checkXAMPPStatus() {
    $status = [
        'apache' => ['status' => 'unknown', 'port' => 80],
        'mysql' => ['status' => 'unknown', 'port' => 3306]
    ];

    // Check Apache (port 80)
    $connection = @fsockopen('localhost', 80, $errno, $errstr, 1);
    if ($connection) {
        $status['apache']['status'] = 'running';
        fclose($connection);
    } else {
        $status['apache']['status'] = 'stopped';
    }

    // Check MySQL (port 3306)
    $connection = @fsockopen('localhost', 3306, $errno, $errstr, 1);
    if ($connection) {
        $status['mysql']['status'] = 'running';
        fclose($connection);
    } else {
        $status['mysql']['status'] = 'stopped';
    }

    return $status;
}

function getXAMPPStatusHTML() {
    $status = checkXAMPPStatus();

    $html = "<div class='xampp-status'>";
    $html .= "<h3>XAMPP Services Status</h3>";

    foreach ($status as $service => $info) {
        $icon = $info['status'] === 'running' ? '🟢' : '🔴';
        $class = $info['status'] === 'running' ? 'service-running' : 'service-stopped';
        $service_name = ucfirst($service);

        $html .= "<div class='service-status $class'>";
        $html .= "<span class='service-icon'>$icon</span>";
        $html .= "<span class='service-name'>$service_name</span>";
        $html .= "<span class='service-port'>(Port: {$info['port']})</span>";
        $html .= "<span class='service-state'>{$info['status']}</span>";
        $html .= "</div>";
    }

    $html .= "</div>";

    return $html;
}

// CSS for XAMPP status
function getXAMPPStatusCSS() {
    return "
    <style>
    .xampp-status {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin: 20px 0;
    }
    .xampp-status h3 {
        margin-top: 0;
        color: #2c3e50;
        border-bottom: 2px solid #3498db;
        padding-bottom: 10px;
    }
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
    .service-icon {
        font-size: 18px;
    }
    .service-name {
        font-weight: 600;
        flex: 1;
    }
    .service-port {
        color: #6c757d;
        font-size: 14px;
    }
    .service-state {
        font-weight: 500;
        text-transform: capitalize;
    }
    </style>
    ";
}
?>