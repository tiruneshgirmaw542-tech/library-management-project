<?php
require_once 'header.php';
require_once 'connection.php';

if (!function_exists('isAdmin') || !isAdmin()) {
    header('Location: admin.php');
    exit;
}

// Handle admin action: mark a payment method as 'Others'
$payment_action_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_payment_other'])) {
    $pid = (int)$_POST['mark_payment_other'];
    $stmt = mysqli_prepare($conn, 'UPDATE payments SET payment_method = ? WHERE id = ?');
    $method = 'Others';
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $method, $pid);
        if (mysqli_stmt_execute($stmt)) {
            $payment_action_msg = 'Payment updated to Others.';
        } else {
            $payment_action_msg = 'Failed to update payment: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        $payment_action_msg = 'DB error: ' . mysqli_error($conn);
    }
}

$counts = [];
$queries = [
    'users' => "SELECT COUNT(*) AS c FROM users",
    'bookings' => "SELECT COUNT(*) AS c FROM bookings",
    'food_orders' => "SELECT COUNT(*) AS c FROM food_orders",
    'payments' => "SELECT COUNT(*) AS c FROM payments",
    'admins' => "SELECT COUNT(*) AS c FROM admins",
];

foreach ($queries as $k => $sql) {
    $res = mysqli_query($conn, $sql);
    $counts[$k] = 0;
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        if ($row && isset($row['c'])) $counts[$k] = (int)$row['c'];
        mysqli_free_result($res);
    }
}
?>
<div class="container">
    <h1>Admin Dashboard</h1>
    <div class="admin-cards">
        <div class="card">Users<br><strong><?php echo $counts['users']; ?></strong><br><a href="userTable.php">Manage</a></div>
        <div class="card">Bookings<br><strong><?php echo $counts['bookings']; ?></strong><br><a href="bookingTable.php">Manage</a></div>
        <div class="card">Food Orders<br><strong><?php echo $counts['food_orders']; ?></strong><br><a href="foodOrder.php">View</a></div>
        <div class="card">Payments<br><strong><?php echo $counts['payments']; ?></strong><br><a href="bookingTable.php">View</a></div>
        <div class="card">Admins<br><strong><?php echo $counts['admins']; ?></strong><br><a href="adminTable.php">Manage</a></div>
    </div>
    <p>
        <?php if (isset($counts['admins']) && $counts['admins'] === 0): ?>
            <a href="insertAdimn.php">Create admin</a>
        <?php else: ?>
            <span style="color:#666">Create admin (already exists)</span>
        <?php endif; ?>
        · <a href="manage_tables.php">Manage DB tables</a> · <a href="logout.php">Logout</a>
    </p>

    <?php
    // Small users table for quick role assignments (posts to userTable.php which already handles assignment)
    $u_sql = "SELECT u.id, u.full_name AS username, u.email, GROUP_CONCAT(r.role_name SEPARATOR ', ') AS roles FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id GROUP BY u.id ORDER BY u.id DESC";
    $u_res = mysqli_query($conn, $u_sql);
    if ($u_res && mysqli_num_rows($u_res) > 0):
    ?>
    <h2 style="margin-top:18px">Users (quick assign)</h2>
    <table class="table" style="width:100%;border-collapse:collapse">
        <thead><tr><th style="text-align:left">ID</th><th style="text-align:left">Name</th><th style="text-align:left">Email</th><th style="text-align:left">Roles</th><th style="text-align:left">Action</th></tr></thead>
        <tbody>
        <?php while ($u = mysqli_fetch_assoc($u_res)): ?>
            <tr>
                <td><?php echo (int)$u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['roles'] ?? ''); ?></td>
                <td>
                    <?php $has_customer = !empty($u['roles']) && stripos($u['roles'], 'customer') !== false; ?>
                    <?php if (!$has_customer): ?>
                        <form method="post" action="userTable.php" style="display:inline" onsubmit="return confirm(<?php echo json_encode('Assign customer role to ' . $u['username'] . '?'); ?>);">
                            <input type="hidden" name="assign_customer" value="<?php echo (int)$u['id']; ?>">
                            <button type="submit">Assign Customer</button>
                        </form>
                    <?php else: ?>
                        <span style="color:#2a7">Customer</span>
                    <?php endif; ?>
                    &nbsp;<a href="userTable.php">Manage</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php
    // Recent payments and quick action to mark as Others
    $p_sql = "SELECT p.id, p.amount, p.payment_method, p.payment_date, p.status, COALESCE(u.full_name, '') AS user_name FROM payments p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.payment_date DESC LIMIT 15";
    $p_res = mysqli_query($conn, $p_sql);
    if ($p_res && mysqli_num_rows($p_res) > 0):
    ?>
    <h2 style="margin-top:18px">Recent Payments</h2>
    <?php if (!empty($payment_action_msg)): ?><div style="background:#e6ffed;padding:8px;border-radius:4px;margin-bottom:8px;color:#164a1a;"><?php echo htmlspecialchars($payment_action_msg); ?></div><?php endif; ?>
    <table class="table" style="width:100%;border-collapse:collapse">
        <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php while ($r = mysqli_fetch_assoc($p_res)): ?>
            <tr>
                <td><?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['user_name']); ?></td>
                <td><?php echo number_format((float)$r['amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($r['payment_method']); ?></td>
                <td><?php echo htmlspecialchars($r['payment_date']); ?></td>
                <td><?php echo htmlspecialchars($r['status']); ?></td>
                <td>
                    <?php if (strtolower($r['payment_method']) !== 'others'): ?>
                        <form method="post" style="display:inline" onsubmit="return confirm(<?php echo json_encode('Mark payment #' . $r['id'] . ' as Others?'); ?>);">
                            <input type="hidden" name="mark_payment_other" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit">Mark as Others</button>
                        </form>
                    <?php else: ?>
                        <span style="color:#2a7">Others</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<style>
.admin-cards{display:flex;gap:12px;flex-wrap:wrap}
.card{padding:12px;border:1px solid #ddd;border-radius:6px;min-width:140px;text-align:center}
</style>

<?php require_once 'footer.php'; ?>