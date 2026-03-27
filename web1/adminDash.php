<?php
session_start();
require_once "connection.php";

// Check if user is admin (either admin login or admin role)
if (!isAdmin()) {
    header("Location: admin.php");
    exit();
}

// Handle POST requests for updates
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_booking'])) {
        $booking_id = $_POST['booking_id'];
        $status = $_POST['status'];
        $sql = "UPDATE bookings SET status = '$status' WHERE id = $booking_id";
        mysqli_query($conn, $sql);
    } elseif (isset($_POST['update_food_order'])) {
        $order_id = $_POST['order_id'];
        $status = $_POST['status'];
        $sql = "UPDATE food_orders SET status = '$status' WHERE id = $order_id";
        mysqli_query($conn, $sql);
    } elseif (isset($_POST['update_payment'])) {
        $payment_id = $_POST['payment_id'];
        $status = $_POST['status'];
        $sql = "UPDATE payments SET status = '$status' WHERE id = $payment_id";
        mysqli_query($conn, $sql);
    } elseif (isset($_POST['assign_role'])) {
        $user_id = $_POST['user_id'];
        $role_id = $_POST['role_id'];
        $sql = "INSERT INTO user_roles (user_id, role_id) VALUES ($user_id, $role_id) ON DUPLICATE KEY UPDATE role_id = $role_id";
        mysqli_query($conn, $sql);
    }
}

$pageTitle = 'Admin Dashboard';
include 'header.php';
?>
<style>
:root {
    --primary-color: #007bff;
    --secondary-color: #6c757d;
    --accent-color: #28a745;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --danger-color: #dc3545;
    --background-color: #f8f9fa;
    --card-background: #ffffff;
    --text-color: #333333;
    --text-muted: #6c757d;
    --shadow: rgba(0,0,0,0.1);
    --border-color: #e9ecef;
}

/* Admin Dashboard Styles */
.admin-dashboard {
    padding: 4rem 5%;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 50%, #dee2e6 100%);
    position: relative;
    overflow: hidden;
    min-height: 100vh;
}

.admin-dashboard::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 25% 75%, rgba(0, 123, 255, 0.05) 0%, transparent 50%),
        radial-gradient(circle at 75% 25%, rgba(108, 117, 125, 0.05) 0%, transparent 50%);
    pointer-events: none;
}

.admin-dashboard h2 {
    text-align: center;
    margin-bottom: 1rem;
    color: var(--text-color);
    font-size: 3.2rem;
    font-weight: 700;
    position: relative;
    z-index: 1;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.admin-subtitle {
    text-align: center;
    margin-bottom: 3rem;
    color: var(--text-muted);
    font-size: 1.1rem;
    font-weight: 400;
    position: relative;
    z-index: 1;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
}

.admin-dashboard h3 {
    margin-top: 4rem;
    margin-bottom: 2rem;
    color: var(--text-color);
    font-size: 1.8rem;
    font-weight: 600;
    position: relative;
    z-index: 1;
    padding-bottom: 0.5rem;
    border-bottom: 3px solid var(--primary-color);
    display: inline-block;
}

.admin-dashboard h3::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
    border-radius: 2px;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
    background: var(--card-background);
    box-shadow: 0 10px 30px var(--shadow), 0 0 0 1px rgba(0,123,255,0.1);
    border-radius: 15px;
    overflow: hidden;
    margin-bottom: 3rem;
    position: relative;
    border: 1px solid var(--border-color);
}

.admin-table::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color), var(--accent-color));
}

.admin-table th, .admin-table td {
    padding: 1.2rem 1.5rem;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
    transition: all 0.3s ease;
    position: relative;
}

.admin-table th {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.85rem;
}

.admin-table th::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, rgba(255,255,255,0.3), transparent);
}

.admin-table tr {
    transition: all 0.3s ease;
}

.admin-table tr:hover {
    background: linear-gradient(135deg, rgba(0,123,255,0.05) 0%, rgba(108,117,125,0.05) 100%);
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0,123,255,0.1);
}

.admin-table tr:hover td {
    color: var(--text-color);
    font-weight: 500;
}

.admin-table select, .admin-table button {
    padding: 0.6rem 1rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 0.85rem;
    transition: all 0.3s ease;
    background: var(--card-background);
    cursor: pointer;
    font-weight: 500;
}

.admin-table select:focus, .admin-table button:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
    transform: translateY(-1px);
    background: var(--background-color);
}

.admin-table select {
    background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="%236c757d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6,9 12,15 18,9"></polyline></svg>');
    background-repeat: no-repeat;
    background-position: right 0.5rem center;
    background-size: 14px;
    padding-right: 2rem;
    appearance: none;
}

.btn-small {
    background: linear-gradient(135deg, var(--success-color) 0%, var(--primary-color) 100%);
    color: white;
    border: none;
    padding: 0.7rem 1.5rem;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.2);
}

.btn-small:hover {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--success-color) 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(40, 167, 69, 0.3);
}

.btn-small:active {
    transform: translateY(0);
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
}

/* Subtle animation for content loading */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.admin-dashboard > * {
    animation: fadeInUp 0.6s ease-out;
}

/* Professional card-like sections */
.admin-dashboard > section {
    background: var(--card-background);
    border-radius: 15px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 5px 15px var(--shadow);
    border: 1px solid var(--border-color);
}

/* Responsive design */
@media (max-width: 768px) {
    .admin-dashboard h2 {
        font-size: 2.5rem;
    }
    
    .admin-table th, .admin-table td {
        padding: 0.8rem 1rem;
        font-size: 0.8rem;
    }
    
    .admin-table tr:hover {
        transform: none;
    }
    
    .btn-small {
        padding: 0.6rem 1.2rem;
        font-size: 0.8rem;
    }
}
</style>

<section class="admin-dashboard">
    <div class="container">
        <h2>Admin Dashboard - Full Control</h2>
        <p class="admin-subtitle">Manage users, bookings, orders, and payments with comprehensive administrative tools</p>

        <!-- Manage Users -->
        <h3>Manage Users & Roles</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Current Roles</th>
                    <th>Assign Role</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT u.id, u.full_name, u.email, GROUP_CONCAT(r.role_name SEPARATOR ', ') as roles FROM users u LEFT JOIN user_roles ur ON u.id = ur.user_id LEFT JOIN roles r ON ur.role_id = r.id GROUP BY u.id";
                $result = mysqli_query($conn, $sql);
                while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['full_name']; ?></td>
                        <td><?php echo $row['email']; ?></td>
                        <td><?php echo $row['roles'] ?: 'None'; ?></td>
                        <td>
                            <form action="" method="post" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                <select name="role_id">
                                    <?php
                                    $role_sql = "SELECT * FROM roles";
                                    $role_result = mysqli_query($conn, $role_sql);
                                    while ($role = mysqli_fetch_assoc($role_result)) {
                                        echo "<option value='{$role['id']}'>{$role['role_name']}</option>";
                                    }
                                    ?>
                                </select>
                                <button type="submit" name="assign_role" class="btn-small">Assign</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Manage Bookings -->
        <h3>Manage Bookings (Assign Rooms)</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Room Type</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT b.*, u.full_name FROM bookings b JOIN users u ON b.user_id = u.id";
                $result = mysqli_query($conn, $sql);
                while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['full_name']; ?></td>
                        <td><?php echo $row['check_in']; ?></td>
                        <td><?php echo $row['check_out']; ?></td>
                        <td><?php echo $row['room_type']; ?></td>
                        <td><?php echo isset($row['status']) ? $row['status'] : 'Pending'; ?></td>
                        <td>
                            <form action="" method="post" style="display: inline;">
                                <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                <select name="status">
                                    <option value="confirmed">Confirm</option>
                                    <option value="checked_in">Check In</option>
                                    <option value="checked_out">Check Out</option>
                                    <option value="cancelled">Cancel</option>
                                </select>
                                <button type="submit" name="update_booking" class="btn-small">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Manage Food Orders -->
        <h3>Manage Food Orders (Prepare & Deliver)</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Food Item</th>
                    <th>Quantity</th>
                    <th>Total Price</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT fo.*, u.full_name, fm.name as food_name FROM food_orders fo JOIN users u ON fo.user_id = u.id JOIN food_menu fm ON fo.food_id = fm.id";
                $result = mysqli_query($conn, $sql);
                while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['full_name']; ?></td>
                        <td><?php echo $row['food_name']; ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                        <td>$<?php echo $row['total_price']; ?></td>
                        <td><?php echo $row['status']; ?></td>
                        <td>
                            <form action="" method="post" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                                <select name="status">
                                    <option value="confirmed">Confirm</option>
                                    <option value="preparing">Preparing</option>
                                    <option value="ready">Ready</option>
                                    <option value="delivered">Deliver</option>
                                </select>
                                <button type="submit" name="update_food_order" class="btn-small">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Manage Payments -->
        <h3>Manage Payments</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Related To</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT p.*, u.full_name FROM payments p JOIN users u ON p.user_id = u.id";
                $result = mysqli_query($conn, $sql);
                while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['full_name']; ?></td>
                        <td>$<?php echo $row['amount']; ?></td>
                        <td><?php echo $row['payment_method']; ?></td>
                        <td><?php echo ucfirst($row['related_to']); ?> #<?php echo $row['related_id']; ?></td>
                        <td><?php echo $row['status']; ?></td>
                        <td>
                            <form action="" method="post" style="display: inline;">
                                <input type="hidden" name="payment_id" value="<?php echo $row['id']; ?>">
                                <select name="status">
                                    <option value="pending">Pending</option>
                                    <option value="completed">Complete</option>
                                    <option value="failed">Failed</option>
                                </select>
                                <button type="submit" name="update_payment" class="btn-small">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
mysqli_close($conn);
include 'footer.php';
?>