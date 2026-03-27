<?php
require_once 'header.php';
require_once 'connection.php';

if (!function_exists('isAdmin') || !isAdmin()) {
    header('Location: admin.php');
    exit;
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $id = (int)$_POST['delete_user'];
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Assign 'customer' role to a user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_customer'])) {
    $uid = (int)$_POST['assign_customer'];
    $role_name = 'customer';

    // ensure role exists
    $rstmt = mysqli_prepare($conn, 'SELECT id FROM roles WHERE role_name = ? LIMIT 1');
    mysqli_stmt_bind_param($rstmt, 's', $role_name);
    mysqli_stmt_execute($rstmt);
    mysqli_stmt_bind_result($rstmt, $rid);
    $role_id = null;
    if (mysqli_stmt_fetch($rstmt)) $role_id = (int)$rid;
    mysqli_stmt_close($rstmt);

    if (empty($role_id)) {
        $ist = mysqli_prepare($conn, 'INSERT INTO roles (role_name) VALUES (?)');
        mysqli_stmt_bind_param($ist, 's', $role_name);
        mysqli_stmt_execute($ist);
        $role_id = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($ist);
    }

    if (!empty($role_id)) {
        // check existing mapping
        $chk = mysqli_prepare($conn, 'SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'ii', $uid, $role_id);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) === 0) {
            mysqli_stmt_close($chk);
            $ins = mysqli_prepare($conn, 'INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)');
            mysqli_stmt_bind_param($ins, 'ii', $uid, $role_id);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        } else {
            mysqli_stmt_close($chk);
        }
    }
}

// `users` table uses `full_name` and `roles` table stores `role_name`
$sql = "SELECT u.id, u.full_name AS username, u.email, u.created_at, GROUP_CONCAT(r.role_name SEPARATOR ', ') AS roles
        FROM users u
        LEFT JOIN user_roles ur ON ur.user_id = u.id
        LEFT JOIN roles r ON r.id = ur.role_id
        GROUP BY u.id
        ORDER BY u.created_at DESC";
$res = mysqli_query($conn, $sql);
?>
<div class="container">
    <h1>Users</h1>
    <p><a href="adminDash.php">Back to dashboard</a></p>
    <table class="table">
        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Roles</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($res && mysqli_num_rows($res) > 0): while ($u = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td><?php echo (int)$u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['roles'] ?? ''); ?></td>
                <td>
                    <form method="post" style="display:inline" onsubmit="return confirm('Delete user?');">
                        <input type="hidden" name="delete_user" value="<?php echo (int)$u['id']; ?>">
                        <button type="submit">Delete</button>
                    </form>
                    <?php
                        $has_customer = false;
                        if (!empty($u['roles'])) {
                            $has_customer = (stripos($u['roles'], 'customer') !== false);
                        }
                    ?>
                    <?php if (!$has_customer): ?>
                        <form method="post" style="display:inline;margin-left:8px;">
                            <input type="hidden" name="assign_customer" value="<?php echo (int)$u['id']; ?>">
                            <button type="submit">Assign Customer</button>
                        </form>
                    <?php else: ?>
                        <span style="margin-left:8px;color:#2a7">Customer</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5">No users found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php';
