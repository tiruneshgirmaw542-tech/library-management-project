<?php
require_once 'header.php';
require_once 'connection.php';

if (!function_exists('isAdmin') || !isAdmin()) {
    header('Location: admin.php');
    exit;
}

// CSRF token
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'], $_POST['csrf'])) {
    if (hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        $id = (int)$_POST['delete_admin'];
        // prevent deleting last admin
        $res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM admins");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        if ($row && (int)$row['c'] > 1) {
            $stmt = mysqli_prepare($conn, "DELETE FROM admins WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$res = mysqli_query($conn, "SELECT id, username FROM admins ORDER BY id DESC");
?>
<div class="container">
    <h1>Admins</h1>
    <p><a href="insertAdimn.php">Create new admin</a> · <a href="adminDash.php">Dashboard</a></p>
    <table class="table">
        <thead><tr><th>ID</th><th>Username</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($res && mysqli_num_rows($res) > 0): while ($row = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td><?php echo (int)$row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo htmlspecialchars($row['created_at'] ?? '—'); ?></td>
                <td>
                    <form method="post" style="display:inline" onsubmit="return confirm('Delete admin?');">
                        <input type="hidden" name="delete_admin" value="<?php echo (int)$row['id']; ?>">
                        <input type="hidden" name="csrf" value="<?php echo $_SESSION['csrf']; ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="4">No admins found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php';
