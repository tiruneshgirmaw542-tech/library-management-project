<?php
require_once 'header.php';
require_once 'connection.php';

if (!function_exists('isAdmin') || !isAdmin()) {
    header('Location: admin.php');
    exit;
}

// update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'], $_POST['booking_id'])) {
    $status = mysqli_real_escape_string($conn, $_POST['update_status']);
    $id = (int)$_POST['booking_id'];
    $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $status, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

$sql = "SELECT b.id, b.check_in, b.check_out, b.room_type, b.status, u.full_name AS user
    FROM bookings b
    LEFT JOIN users u ON u.id = b.user_id
    ORDER BY b.check_in DESC";
$res = mysqli_query($conn, $sql);
?>
<div class="container">
    <h1>Bookings</h1>
    <p><a href="adminDash.php">Back to dashboard</a></p>
    <table class="table">
        <thead><tr><th>ID</th><th>Customer</th><th>Dates</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($res && mysqli_num_rows($res) > 0): while ($r = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td><?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['user'] ?? 'Guest'); ?></td>
                <td><?php echo htmlspecialchars(($r['check_in'] ?? '') . ' → ' . ($r['check_out'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars($r['status']); ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="booking_id" value="<?php echo (int)$r['id']; ?>">
                        <select name="update_status">
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <button type="submit">Update</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5">No bookings found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php';
