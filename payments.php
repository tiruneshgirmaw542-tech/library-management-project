<?php
$pageTitle = 'Payments';
include 'header.php';

require_once "connection.php";

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: userLogin.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['admin_id'];

// Get payments
$sql = "SELECT * FROM payments WHERE user_id = $user_id ORDER BY payment_date DESC";
$result = mysqli_query($conn, $sql);

// Handle paying selected outstanding items
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_selected'])) {
    $method = trim($_POST['payment_method'] ?? '');
    $method_esc = mysqli_real_escape_string($conn, $method);
    $paid_count = 0;

    // Bookings
    if (!empty($_POST['booking']) && is_array($_POST['booking'])) {
        foreach ($_POST['booking'] as $bid) {
            $bid = (int)$bid;
            // ensure booking belongs to user and is unpaid
            $check = mysqli_query($conn, "SELECT b.id FROM bookings b LEFT JOIN payments p ON p.related_to='booking' AND p.related_id=b.id WHERE b.id=$bid AND b.user_id=$user_id AND p.id IS NULL");
            if ($check && mysqli_num_rows($check) > 0) {
                $amt = 0.00; // booking amount isn't tracked here; keep 0 or calculate if needed
                $ins = sprintf("INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES (%d, %.2f, '%s', 'booking', %d, 'completed')", $user_id, $amt, $method_esc, $bid);
                if (mysqli_query($conn, $ins)) {
                    mysqli_query($conn, "UPDATE bookings SET status = 'confirmed' WHERE id = $bid");
                    $paid_count++;
                }
            }
        }
    }

    // Food orders
    if (!empty($_POST['food_order']) && is_array($_POST['food_order'])) {
        foreach ($_POST['food_order'] as $foid) {
            $foid = (int)$foid;
            $check = mysqli_query($conn, "SELECT f.id, f.total_price FROM food_orders f LEFT JOIN payments p ON p.related_to='food_order' AND p.related_id=f.id WHERE f.id=$foid AND f.user_id=$user_id AND p.id IS NULL");
            if ($check && mysqli_num_rows($check) > 0) {
                $row = mysqli_fetch_assoc($check);
                $amt = (float)$row['total_price'];
                $ins = sprintf("INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES (%d, %.2f, '%s', 'food_order', %d, 'completed')", $user_id, $amt, $method_esc, $foid);
                if (mysqli_query($conn, $ins)) {
                    mysqli_query($conn, "UPDATE food_orders SET status = 'completed' WHERE id = $foid");
                    $paid_count++;
                }
            }
        }
    }

    $notice = $paid_count > 0 ? "Recorded $paid_count payment(s)." : "No items were paid.";

    // reload payments list
    $result = mysqli_query($conn, $sql);
}
?>

<section class="payments">
    <div class="container">
        <h2>Your Payments</h2>
        <?php if (!empty($notice)): ?>
            <div style="background:#e6ffed;padding:10px;border-radius:6px;margin-bottom:12px;color:#164a1a;">
                <?php echo htmlspecialchars($notice); ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="payments-table">
                <thead>
                    <tr>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Related To</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>$<?php echo number_format($row['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($row['payment_date'])); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $row['related_to'])); ?> #<?php echo $row['related_id']; ?></td>
                            <td><span class="status-<?php echo strtolower($row['status']); ?>"><?php echo ucfirst($row['status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No payments found.</p>
        <?php endif; ?>
        
        <?php
        // Show unpaid bookings and food orders for the current user
        $unpaid_bookings = mysqli_query($conn, "SELECT b.id, b.check_in, b.check_out, b.room_type FROM bookings b LEFT JOIN payments p ON p.related_to='booking' AND p.related_id=b.id WHERE b.user_id = $user_id AND p.id IS NULL");
        $unpaid_food = mysqli_query($conn, "SELECT f.id, fm.name, f.quantity, f.total_price FROM food_orders f LEFT JOIN payments p ON p.related_to='food_order' AND p.related_id=f.id LEFT JOIN food_menu fm ON fm.id = f.food_id WHERE f.user_id = $user_id AND p.id IS NULL");

        if (($unpaid_bookings && mysqli_num_rows($unpaid_bookings) > 0) || ($unpaid_food && mysqli_num_rows($unpaid_food) > 0)):
        ?>
        <h3 style="margin-top:18px">Pay Outstanding</h3>
        <form method="post">
            <?php if ($unpaid_bookings && mysqli_num_rows($unpaid_bookings) > 0): ?>
                <h4>Bookings</h4>
                <ul>
                <?php while ($b = mysqli_fetch_assoc($unpaid_bookings)): ?>
                    <li>
                        <label><input type="checkbox" name="booking[]" value="<?php echo (int)$b['id']; ?>"> Booking #<?php echo (int)$b['id']; ?> — <?php echo htmlspecialchars($b['room_type']); ?> (<?php echo htmlspecialchars($b['check_in']); ?> → <?php echo htmlspecialchars($b['check_out']); ?>)</label>
                    </li>
                <?php endwhile; ?>
                </ul>
            <?php endif; ?>

            <?php if ($unpaid_food && mysqli_num_rows($unpaid_food) > 0): ?>
                <h4>Food Orders</h4>
                <ul>
                <?php while ($f = mysqli_fetch_assoc($unpaid_food)): ?>
                    <li>
                        <label><input type="checkbox" name="food_order[]" value="<?php echo (int)$f['id']; ?>"> Order #<?php echo (int)$f['id']; ?> — <?php echo htmlspecialchars($f['name']); ?> × <?php echo (int)$f['quantity']; ?> — ₦<?php echo number_format($f['total_price'],2); ?></label>
                    </li>
                <?php endwhile; ?>
                </ul>
            <?php endif; ?>

            <label>Payment method<br>
                <select name="payment_method" required>
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Others">Others</option>
                </select>
            </label>
            <br><br>
            <button type="submit" name="pay_selected">Pay Selected</button>
        </form>
        <?php endif; ?>
    </div>
</section>

<?php
mysqli_close($conn);
include 'footer.php';
?>