<?php
require_once 'header.php';
require_once 'connection.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!function_exists('to_price')) {
    function to_price($v) { return number_format((float)$v, 2, '.', ''); }
}

$message = '';
$errors = [];

// Determine current user (nullable)
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null);

// Handle single-item order POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single_order'])) {
    $food_name = trim((string)($_POST['food_name'] ?? ''));
    $price = (float)($_POST['price'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    $payment_method = trim((string)($_POST['payment_method'] ?? 'Cash'));

    if ($food_name === '') $errors[] = 'Food name is required.';
    if ($price <= 0) $errors[] = 'Price must be greater than 0.';

    if (empty($errors)) {
        // Try to find existing food by name
        $food_id = null;
        $sel = mysqli_prepare($conn, 'SELECT id FROM food_menu WHERE name = ? LIMIT 1');
        mysqli_stmt_bind_param($sel, 's', $food_name);
        mysqli_stmt_execute($sel);
        mysqli_stmt_bind_result($sel, $found_id);
        if (mysqli_stmt_fetch($sel)) $food_id = (int)$found_id;
        mysqli_stmt_close($sel);

        // If not found, insert into food_menu
        if (empty($food_id)) {
            $desc = '';
            $cat = 'Uncategorized';
            $ins = mysqli_prepare($conn, 'INSERT INTO food_menu (name, price, description, category) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($ins, 'sdss', $food_name, $price, $desc, $cat);
            if (!mysqli_stmt_execute($ins)) {
                $errors[] = 'Failed to insert menu item: ' . mysqli_error($conn);
            } else {
                $food_id = (int)mysqli_insert_id($conn);
            }
            mysqli_stmt_close($ins);
        }
    }

    if (empty($errors)) {
        $total = round($price * $quantity, 2);

        // Insert order (use prepared statement)
        $ord = mysqli_prepare($conn, 'INSERT INTO food_orders (user_id, food_id, quantity, total_price, status) VALUES (?, ?, ?, ?, ?)');
        $status = 'pending';
        $uid = $user_id === null ? null : $user_id;
        // mysqli doesn't accept null directly in bind_param for integers, so handle separately
        if ($uid === null) {
            // bind a dummy 0 and then set to null in SQL using NULLIF trick
            // Simpler: build query with NULL for user_id when needed
            $sql = sprintf("INSERT INTO food_orders (user_id, food_id, quantity, total_price, status) VALUES (NULL, %d, %d, %.2f, '%s')", $food_id, $quantity, $total, $status);
            if (!mysqli_query($conn, $sql)) {
                $errors[] = 'Failed to create order: ' . mysqli_error($conn);
            } else {
                $order_id = (int)mysqli_insert_id($conn);
            }
        } else {
            mysqli_stmt_bind_param($ord, 'iiids', $uid, $food_id, $quantity, $total, $status);
            if (!mysqli_stmt_execute($ord)) {
                $errors[] = 'Failed to create order: ' . mysqli_error($conn);
            } else {
                $order_id = (int)mysqli_insert_id($conn);
            }
            mysqli_stmt_close($ord);
        }

        // If order created, insert payment record
        if (empty($errors) && isset($order_id)) {
            if ($user_id === null) $uid_for_p = null; else $uid_for_p = $user_id;
            if ($uid_for_p === null) {
                $p_sql = sprintf("INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES (NULL, %.2f, '%s', 'food_order', %d, 'pending')", $total, mysqli_real_escape_string($conn, $payment_method), $order_id);
                if (!mysqli_query($conn, $p_sql)) $errors[] = 'Payment record failed: ' . mysqli_error($conn);
            } else {
                $p = mysqli_prepare($conn, 'INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES (?, ?, ?, ?, ?, ?)');
                $rel = 'food_order';
                $p_status = 'pending';
                mysqli_stmt_bind_param($p, 'idsssi', $uid_for_p, $total, $payment_method, $rel, $order_id, $p_status);
                // Note: binding int for related_id requires order of types 'idssii' but to keep simple use direct query when this branch is used
                mysqli_stmt_close($p);
                // fallback direct insert
                $p_sql = sprintf("INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES (%d, %.2f, '%s', 'food_order', %d, 'pending')", $uid_for_p, $total, mysqli_real_escape_string($conn, $payment_method), $order_id);
                if (!mysqli_query($conn, $p_sql)) $errors[] = 'Payment record failed: ' . mysqli_error($conn);
            }
        }

        if (empty($errors) && isset($order_id)) {
            $message = 'Order placed successfully.';
            if ($payment_method === 'Bank Transfer') {
                $message .= ' Please complete the bank transfer using the account details shown in your dashboard or contact admin.';
            }

            // Send SMS if helper exists and user has mobile
            if (function_exists('sendFoodOrderConfirmationSMS') && $user_id !== null) {
                $u_sql = mysqli_prepare($conn, 'SELECT mobile FROM users WHERE id = ? LIMIT 1');
                mysqli_stmt_bind_param($u_sql, 'i', $user_id);
                mysqli_stmt_execute($u_sql);
                mysqli_stmt_bind_result($u_sql, $mobile);
                if (mysqli_stmt_fetch($u_sql) && !empty($mobile)) {
                    $orderDetails = ['order_id' => $order_id, 'total_amount' => $total];
                    sendFoodOrderConfirmationSMS($mobile, $orderDetails);
                }
                mysqli_stmt_close($u_sql);
            }
        }
    }
}

// Load menu items grouped by category
$menu = [];
$mres = mysqli_query($conn, 'SELECT id, name, price, category FROM food_menu ORDER BY category, name');
if ($mres) while ($r = mysqli_fetch_assoc($mres)) $menu[] = $r;

// Group by category for display
$grouped = [];
foreach ($menu as $it) {
    $cat = $it['category'] ?: 'Uncategorized';
    $grouped[$cat][] = $it;
}
?>

<div class="container">
    <h1>Order Food</h1>

    <?php if (!empty($errors)): ?>
        <div style="background:#ffe6e6;padding:12px;border-radius:6px;margin-bottom:12px;color:#661a1a;">
            <?php foreach ($errors as $e) echo '<div>' . htmlspecialchars($e) . '</div>'; ?>
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div style="background:#e6ffed;padding:12px;border-radius:6px;margin-bottom:12px;color:#164a1a;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="single_order" value="1">

        <label>Choose from menu<br>
            <select id="menu_select" name="food_name">
                <option value="">-- Select --</option>
                <?php foreach ($grouped as $cat => $items): ?>
                    <optgroup label="<?php echo htmlspecialchars($cat); ?>">
                        <?php foreach ($items as $item): ?>
                            <option value="<?php echo htmlspecialchars($item['name']); ?>" data-price="<?php echo to_price($item['price']); ?>"><?php echo htmlspecialchars($item['name'] . ' (₦' . to_price($item['price']) . ')'); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>
        <br><br>

        <label>Or enter food name<br><input id="food_name" name="food_name" value=""></label><br><br>

        <label>Price<br><input id="price" name="price" value="0.00" required></label><br><br>

        <label>Quantity<br><input name="quantity" type="number" value="1" min="1"></label><br><br>

        <label>Payment method<br>
            <select name="payment_method">
                <option>Cash</option>
                <option>Card</option>
                <option>Bank Transfer</option>
            </select>
        </label><br><br>

        <button type="submit">Place Order</button>
    </form>
</div>

<script>
document.getElementById('menu_select').addEventListener('change', function(e){
    var opt = this.options[this.selectedIndex];
    if (!opt) return;
    var name = opt.value || '';
    var price = opt.dataset.price || '';
    if (name) document.getElementById('food_name').value = name;
    if (price) document.getElementById('price').value = price;
});
</script>

<?php require_once 'footer.php'; ?>
    margin: 0 auto;
    padding: 0 2rem;
}

.order-header {
    text-align: center;
    margin-bottom: 3rem;
}

.order-header h2 {
    color: var(--text-color);
    font-size: 2.5rem;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.order-header p {
    color: var(--text-muted);
    font-size: 1.1rem;
}

.category-section {
    margin-bottom: 3rem;
    background: var(--card-background);
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.category-title {
    color: var(--primary-color);
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--primary-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.category-title i {
    font-size: 1.2rem;
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.food-card {
    background: var(--background-color);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    cursor: pointer;
}

.food-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,123,255,0.15);
}

.food-card.selected {
    border-color: var(--success-color);
    background: rgba(40, 167, 69, 0.05);
    box-shadow: 0 8px 25px rgba(40, 167, 69, 0.2);
}

.food-name {
    font-size: 1.3rem;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 0.5rem;
}

.food-description {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin-bottom: 1rem;
    line-height: 1.4;
}

.food-price {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--primary-color);
    margin-bottom: 1rem;
    display: block;
}

.quantity-controls {
    display: none;
    align-items: center;
    gap: 0.5rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border-color);
}

.quantity-controls.show {
    display: flex;
}

.quantity-btn {
    background: var(--primary-color);
    color: white;
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    transition: all 0.2s ease;
}

.quantity-btn:hover {
    background: var(--secondary-color);
    transform: scale(1.1);
}

.quantity-input {
    width: 60px;
    text-align: center;
    padding: 0.5rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
}

.quantity-input:focus {
    border-color: var(--primary-color);
    outline: none;
}

.order-summary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    border-radius: 15px;
    padding: 2rem;
    margin-top: 2rem;
    box-shadow: 0 10px 30px rgba(0,123,255,0.3);
}

.summary-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.summary-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0;
}

.selected-count {
    background: rgba(255,255,255,0.2);
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.9rem;
}

.selected-items {
    margin-bottom: 1.5rem;
}

.selected-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.selected-item:last-child {
    border-bottom: none;
}

.item-details h4 {
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
}

.item-details small {
    color: rgba(255,255,255,0.8);
    font-size: 0.8rem;
}

.item-total {
    font-weight: 600;
    font-size: 1.1rem;
}

.total-amount {
    font-size: 2rem;
    font-weight: 700;
    text-align: center;
    margin: 1.5rem 0;
    padding: 1rem;
    background: rgba(255,255,255,0.2);
    border-radius: 10px;
}

.payment-section {
    margin-top: 1.5rem;
}

.payment-section label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.payment-section select {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid rgba(255,255,255,0.3);
    border-radius: 8px;
    background: rgba(255,255,255,0.9);
    color: var(--text-color);
    font-size: 1rem;
}

.btn-order {
    background: var(--success-color);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
    margin-top: 1rem;
}

.btn-order:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.btn-order:disabled {
    background: var(--text-muted);
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.alert-success {
    background: rgba(40, 167, 69, 0.1);
    border: 1px solid var(--success-color);
    color: var(--success-color);
}

.alert-error {
    background: rgba(220, 53, 69, 0.1);
    border: 1px solid var(--danger-color);
    color: var(--danger-color);
}

.empty-cart {
    text-align: center;
    color: var(--text-muted);
    font-style: italic;
    padding: 2rem;
}

@media (max-width: 768px) {
    .order-container {
        padding: 0 1rem;
    }

    .food-grid {
        grid-template-columns: 1fr;
    }

    .order-header h2 {
        font-size: 2rem;
    }

    .summary-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
}
</style>

<section class="food-order">
    <div class="container order-container">
        <div class="order-header">
            <h2>🍽️ Order Delicious Food</h2>
            <p>Select your favorite items, choose quantities, and place your order</p>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="post" id="foodOrderForm">
            <input type="hidden" name="order_multiple" value="1">

            <?php foreach ($food_by_category as $category => $foods): ?>
                <div class="category-section">
                    <h3 class="category-title">
                        <?php
                        $icon = 'fas fa-utensils';
                        if ($category == 'Appetizer') $icon = 'fas fa-leaf';
                        elseif ($category == 'Main Course') $icon = 'fas fa-drumstick-bite';
                        elseif ($category == 'Dessert') $icon = 'fas fa-ice-cream';
                        elseif ($category == 'Beverage') $icon = 'fas fa-coffee';
                        ?>
                        <i class="<?php echo $icon; ?>"></i>
                        <?php echo htmlspecialchars($category); ?>
                    </h3>

                    <div class="food-grid">
                        <?php foreach ($foods as $food): ?>
                            <div class="food-card" data-food-id="<?php echo $food['id']; ?>" onclick="toggleFoodSelection(this)">
                                <input type="checkbox" name="food_items[]" value="<?php echo $food['id']; ?>" style="display: none;">
                                <h4 class="food-name"><?php echo htmlspecialchars($food['name']); ?></h4>
                                <p class="food-description"><?php echo htmlspecialchars($food['description']); ?></p>
                                <span class="food-price">$<?php echo number_format($food['price'], 2); ?></span>

                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(this, -1); event.stopPropagation();">-</button>
                                    <input type="number" name="quantities[]" value="1" min="1" max="10" class="quantity-input" readonly>
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(this, 1); event.stopPropagation();">+</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Order Summary -->
            <div class="order-summary" id="orderSummary" style="display: none;">
                <div class="summary-header">
                    <h3 class="summary-title">🛒 Order Summary</h3>
                    <span class="selected-count" id="selectedCount">0 items</span>
                </div>

                <div class="selected-items" id="selectedItems">
                    <div class="empty-cart">No items selected yet</div>
                </div>

                <div class="total-amount">
                    Total: $<span id="totalAmount">0.00</span>
                </div>

                <div class="payment-section">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="">Select Payment Method</option>
                        <option value="Credit Card">💳 Credit Card</option>
                        <option value="Debit Card">💳 Debit Card</option>
                        <option value="PayPal">🅿️ PayPal</option>
                        <option value="Bank Transfer">🏦 Bank Transfer</option>
                        <option value="Cash on Delivery">💵 Cash on Delivery</option>
                    </select>
                </div>

                <button type="submit" class="btn-order" id="orderBtn" disabled>
                    <i class="fas fa-shopping-cart"></i> Place Order & Pay
                </button>
            </div>
        </form>
    </div>
</section>

<script>
let selectedItems = {};

function toggleFoodSelection(card) {
    const foodId = card.dataset.foodId;
    const checkbox = card.querySelector('input[type="checkbox"]');
    const quantityControls = card.querySelector('.quantity-controls');

    if (checkbox.checked) {
        // Deselect
        checkbox.checked = false;
        card.classList.remove('selected');
        quantityControls.classList.remove('show');
        delete selectedItems[foodId];
    } else {
        // Select
        checkbox.checked = true;
        card.classList.add('selected');
        quantityControls.classList.add('show');
        selectedItems[foodId] = {
            id: foodId,
            name: card.querySelector('.food-name').textContent,
            price: parseFloat(card.querySelector('.food-price').textContent.replace('$', '')),
            quantity: 1
        };
    }

    updateOrderSummary();
}

function changeQuantity(btn, change) {
    const card = btn.closest('.food-card');
    const quantityInput = card.querySelector('.quantity-input');
    const foodId = card.dataset.foodId;

    let newQuantity = parseInt(quantityInput.value) + change;
    if (newQuantity >= 1 && newQuantity <= 10) {
        quantityInput.value = newQuantity;
        if (selectedItems[foodId]) {
            selectedItems[foodId].quantity = newQuantity;
        }
        updateOrderSummary();
    }
}

function updateOrderSummary() {
    const summary = document.getElementById('orderSummary');
    const selectedItemsDiv = document.getElementById('selectedItems');
    const selectedCount = document.getElementById('selectedCount');
    const totalAmount = document.getElementById('totalAmount');
    const orderBtn = document.getElementById('orderBtn');

    const items = Object.values(selectedItems);
    const itemCount = items.length;
    let total = 0;

    selectedCount.textContent = itemCount + ' item' + (itemCount !== 1 ? 's' : '');

    if (itemCount > 0) {
        summary.style.display = 'block';

        let html = '';
        items.forEach(item => {
            const itemTotal = item.price * item.quantity;
            total += itemTotal;
            html += `
                <div class="selected-item">
                    <div class="item-details">
                        <h4>${item.name}</h4>
                        <small>$${item.price.toFixed(2)} × ${item.quantity}</small>
                    </div>
                    <div class="item-total">$${itemTotal.toFixed(2)}</div>
                </div>
            `;
        });
        selectedItemsDiv.innerHTML = html;
    } else {
        summary.style.display = 'none';
    }

    totalAmount.textContent = total.toFixed(2);
    orderBtn.disabled = itemCount === 0;
}

// Initialize quantity inputs for selected items
document.addEventListener('DOMContentLoaded', function() {
    // Sync checkboxes with selectedItems on page load
    document.querySelectorAll('.food-card.selected').forEach(card => {
        const foodId = card.dataset.foodId;
        const quantity = parseInt(card.querySelector('.quantity-input').value) || 1;
        selectedItems[foodId] = {
            id: foodId,
            name: card.querySelector('.food-name').textContent,
            price: parseFloat(card.querySelector('.food-price').textContent.replace('$', '')),
            quantity: quantity
        };
    });
    updateOrderSummary();
});
</script>
<?php
mysqli_close($conn);
include 'footer.php';
?>
