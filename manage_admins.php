<?php
require 'connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $action = $_POST['action'] ?? '';

    if (empty($email)) {
        $error = "Email is required";
    } else {
        // Check if user exists
        $sql = "SELECT id, full_name, role FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            if ($action === 'promote') {
                // Update user role to admin
                $update_sql = "UPDATE users SET role = 'admin' WHERE id = {$user['id']}";
                if (mysqli_query($conn, $update_sql)) {
                    $success = "User '{$user['full_name']}' has been promoted to admin!";
                } else {
                    $error = "Failed to promote user: " . mysqli_error($conn);
                }
            } elseif ($action === 'demote') {
                // Update user role to customer
                $update_sql = "UPDATE users SET role = 'customer' WHERE id = {$user['id']}";
                if (mysqli_query($conn, $update_sql)) {
                    $success = "User '{$user['full_name']}' has been demoted to customer!";
                } else {
                    $error = "Failed to demote user: " . mysqli_error($conn);
                }
            }
        } else {
            $error = "User not found with email: $email";
        }
    }
}

// Get all users for display
$sql = "SELECT id, full_name, email, role FROM users ORDER BY role DESC, full_name";
$result = mysqli_query($conn, $sql);
$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin User Management</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input, button { padding: 8px; margin: 5px 0; }
        .btn { background: #007bff; color: white; border: none; padding: 10px 15px; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .success { color: green; }
        .error { color: red; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; }
        .admin { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin User Management</h1>

        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="email">User Email:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <button type="submit" name="action" value="promote" class="btn">Promote to Admin</button>
            <button type="submit" name="action" value="demote" class="btn btn-danger">Demote to Customer</button>
        </form>

        <h2>All Users</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="<?php echo $user['role'] === 'admin' ? 'admin' : ''; ?>">
                            <?php echo htmlspecialchars($user['role']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>