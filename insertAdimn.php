<?php
require_once 'header.php';
require_once 'connection.php';

if (!function_exists('isAdmin') || !isAdmin()) {
    header('Location: admin.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['username']) && !empty($_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (strlen($username) < 3 || strlen($password) < 4) {
        $message = 'Username or password too short.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO admins (username, password) VALUES (?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $username, $hash);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($ok) {
                $message = 'Admin created.';
            } else {
                $message = 'Failed to create admin (maybe duplicate username): ' . mysqli_error($conn);
            }
        } else {
            $message = 'Database error: ' . mysqli_error($conn);
        }
    }
}
?>
<div class="container">
    <h1>Create Admin</h1>
    <p><a href="adminTable.php">Back to admins</a></p>
    <?php if ($message): ?><p><strong><?php echo htmlspecialchars($message); ?></strong></p><?php endif; ?>
    <form method="post">
        <label>Username<br><input name="username" required></label><br><br>
        <label>Password<br><input name="password" type="password" required></label><br><br>
        <button type="submit">Create</button>
    </form>
</div>

<?php require_once 'footer.php';
