<?php
$pageTitle = 'Book Your Stay';
include 'header.php';
?>
<?php
require_once "connection.php";
require "sms_notifications.php";

if (!isLoggedIn()) {
    die("You must be logged in to make a booking.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'] ?? $_SESSION['admin_id'];
    $check_in = trim($_POST["check_in"]);
    $check_out = trim($_POST["check_out"]);
    $room_type = trim($_POST["room_type"]);
    $food_items = isset($_POST["food_items"]) ? $_POST["food_items"] : [];
    $quantities = isset($_POST["quantities"]) ? $_POST["quantities"] : [];
    $payment_method = isset($_POST["payment_method"]) ? trim($_POST["payment_method"]) : "Credit Card";

    // Basic validation
    if (empty($check_in) || empty($check_out) || empty($room_type)) {
        $error = "Room booking details are required.";
    } else {
        // Calculate room cost
        $room_prices = [
            'Standard Room' => 100.00,
            'Deluxe Room' => 150.00,
            'Executive Suite' => 250.00
        ];
        $room_cost = $room_prices[$room_type] ?? 100.00;

        // Calculate food cost
        $food_cost = 0;
        $food_order_ids = [];

        foreach ($food_items as $index => $food_id) {
            $quantity = (int)$quantities[$index];

            if ($quantity > 0) {
                // Get food price
                $sql = "SELECT price FROM food_menu WHERE id = $food_id";
                $result = mysqli_query($conn, $sql);
                $food = mysqli_fetch_assoc($result);
                $food_cost += $food['price'] * $quantity;

                // Create individual food order
                $total_price = $food['price'] * $quantity;
                $order_sql = "INSERT INTO food_orders (user_id, food_id, quantity, total_price, status) VALUES ($user_id, $food_id, $quantity, $total_price, 'pending')";
                mysqli_query($conn, $order_sql);
                $food_order_ids[] = mysqli_insert_id($conn);
            }
        }

        $total_amount = $room_cost + $food_cost;

        // Create room booking
        $booking_sql = "INSERT INTO bookings (user_id, check_in, check_out, room_type, status) VALUES ($user_id, '$check_in', '$check_out', '$room_type', 'pending')";
        if (mysqli_query($conn, $booking_sql)) {
            $booking_id = mysqli_insert_id($conn);

            // Create combined reservation if food was ordered
            if (!empty($food_order_ids)) {
                $food_order_ids_json = json_encode($food_order_ids);
                $combined_sql = "INSERT INTO combined_reservations (user_id, booking_id, food_order_ids, total_amount, check_in, check_out, room_type) VALUES ($user_id, $booking_id, '$food_order_ids_json', $total_amount, '$check_in', '$check_out', '$room_type')";

                if (mysqli_query($conn, $combined_sql)) {
                    $combined_id = mysqli_insert_id($conn);
                    $payment_related_to = 'combined_reservation';
                    $payment_related_id = $combined_id;
                } else {
                    $error = "Combined reservation creation failed: " . mysqli_error($conn);
                }
            } else {
                $payment_related_to = 'booking';
                $payment_related_id = $booking_id;
            }

            if (!isset($error)) {
                // Create payment record
                $payment_sql = "INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES ($user_id, $total_amount, '$payment_method', '$payment_related_to', $payment_related_id, 'completed')";

                if (mysqli_query($conn, $payment_sql)) {
                    // Update booking and food orders status
                    mysqli_query($conn, "UPDATE bookings SET status = 'confirmed' WHERE id = $booking_id");
                    if (!empty($food_order_ids)) {
                        foreach ($food_order_ids as $order_id) {
                            mysqli_query($conn, "UPDATE food_orders SET status = 'confirmed' WHERE id = $order_id");
                        }
                        mysqli_query($conn, "UPDATE combined_reservations SET status = 'confirmed' WHERE booking_id = $booking_id");
                    }

                    // Get user mobile number
                    $user_sql = "SELECT mobile FROM users WHERE id = $user_id";
                    $user_result = mysqli_query($conn, $user_sql);
                    $user = mysqli_fetch_assoc($user_result);

                    // Send SMS notification
                    if (!empty($food_order_ids)) {
                        $bookingDetails = [
                            'room_type' => $room_type,
                            'check_in' => $check_in,
                            'check_out' => $check_out,
                            'total_amount' => $total_amount
                        ];
                        sendCombinedBookingConfirmationSMS($user['mobile'], $bookingDetails);
                    } else {
                        $bookingDetails = [
                            'room_type' => $room_type,
                            'check_in' => $check_in,
                            'check_out' => $check_out,
                            'total_amount' => $total_amount
                        ];
                        sendBookingConfirmationSMS($user['mobile'], $bookingDetails);
                    }

                    $success = "✅ Booking completed successfully! Total: $" . number_format($total_amount, 2) . ". SMS notification sent.";
                } else {
                    $error = "❌ Payment processing failed: " . mysqli_error($conn);
                }
            }
        } else {
            $error = "❌ Room booking failed: " . mysqli_error($conn);
        }
    }
}
?>

<?php
// Get food menu grouped by category (fallback if no meal_time column exists)
$sql = "SELECT * FROM food_menu ORDER BY category, name";
$result = mysqli_query($conn, $sql);

// Group food items by category
$food_by_category = [];
while ($row = mysqli_fetch_assoc($result)) {
    $cat = !empty($row['category']) ? $row['category'] : 'Other';
    $food_by_category[$cat][] = $row;
}
?>

<style>
.booking-section {
    padding: 4rem 0;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    min-height: 100vh;
}

.booking-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.booking-header {
    text-align: center;
    margin-bottom: 3rem;
}

.booking-header h2 {
    color: var(--text-color);
    font-size: 2.5rem;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.booking-form-container {
    background: var(--card-background);
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.section-title {
    color: var(--primary-color);
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--primary-color);
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--text-color);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-group select:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
}

.food-selection {
    margin-top: 2rem;
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1rem;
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
    overflow: hidden;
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

.meal-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: var(--primary-color);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    z-index: 2;
}

.meal-title-card {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.meal-selector {
    background: var(--background-color);
    border-radius: 12px;
    padding: 1.5rem;
    border: 2px solid var(--border-color);
}

.meal-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.meal-btn {
    background: var(--background-color);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 1.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}

.meal-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.meal-btn.active {
    border-color: var(--primary-color);
    background: linear-gradient(135deg, rgba(0,123,255,0.1), rgba(0,123,255,0.05));
    box-shadow: 0 8px 25px rgba(0,123,255,0.2);
}

.meal-btn i {
    font-size: 2rem;
    color: var(--text-muted);
    transition: all 0.3s ease;
}

.meal-btn.active i {
    color: var(--primary-color);
    transform: scale(1.1);
}

.meal-btn span {
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--text-color);
}

.meal-btn small {
    font-size: 0.9rem;
    color: var(--text-muted);
}

.meal-btn.active span,
.meal-btn.active small {
    color: var(--primary-color);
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

.booking-summary {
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

.form-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 2rem;
}

.btn-primary, .btn-secondary {
    padding: 1rem 2rem;
    border: none;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    min-width: 150px;
}

.btn-primary {
    background: var(--success-color);
    color: white;
}

.btn-primary:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.btn-secondary {
    background: var(--primary-color);
    color: white;
}

.btn-secondary:hover {
    background: var(--secondary-color);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,123,255,0.3);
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

@media (max-width: 768px) {
    .booking-container {
        padding: 0 1rem;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .food-grid {
        grid-template-columns: 1fr;
    }

    .summary-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }

    .meal-buttons {
        grid-template-columns: 1fr;
    }

    .meal-btn {
        padding: 1rem;
    }

    .meal-btn span {
        font-size: 1rem;
    }
}
</style>

  <!-- booking the customer -->
     
    <section class="booking-section">
        <div class="container booking-container">
            <div class="booking-header">
                <h2>🏨 Book Your Stay</h2>
                <p>Choose your room and add delicious food for your perfect stay</p>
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

            <form method="post" id="bookingForm">
                <!-- Room Booking Section -->
                <div class="booking-form-container">
                    <h3 class="section-title"><i class="fas fa-bed"></i> Room Selection</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="check_in">Check-in Date</label>
                            <input type="date" id="check_in" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="check_out">Check-out Date</label>
                            <input type="date" id="check_out" name="check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        </div>
                        <div class="form-group">
                            <label for="room_type">Room Type</label>
                            <select id="room_type" name="room_type" required>
                                <option value="">Select Room Type</option>
                                <option value="Standard Room">Standard Room - $100/night</option>
                                <option value="Deluxe Room">Deluxe Room - $150/night</option>
                                <option value="Executive Suite">Executive Suite - $250/night</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Food Selection Section -->
                <div class="booking-form-container">
                    <h3 class="section-title"><i class="fas fa-utensils"></i> Add Food Orders (Optional)</h3>
                    
                    <!-- Category Selector -->
                    <div class="meal-selector" style="margin-bottom: 2rem;">
                        <h4 style="color: var(--text-color); margin-bottom: 1rem; font-size: 1.1rem;">Choose a Category:</h4>
                        <div class="meal-buttons">
                            <?php
                            $firstCat = '';
                            if (!empty($food_by_category)) {
                                $cats = array_keys($food_by_category);
                                $firstCat = $cats[0];
                                $isFirst = true;
                                foreach ($cats as $cat) {
                                    $slug = strtolower(str_replace(' ', '-', $cat));
                                    $btnClass = $isFirst ? 'meal-btn active' : 'meal-btn';
                                    $isFirst = false;
                                    // Choose an icon based on category
                                    $icon = 'fas fa-utensils';
                                    if (stripos($cat, 'Appetizer') !== false) $icon = 'fas fa-leaf';
                                    elseif (stripos($cat, 'Main') !== false) $icon = 'fas fa-drumstick-bite';
                                    elseif (stripos($cat, 'Dessert') !== false) $icon = 'fas fa-ice-cream';
                                    elseif (stripos($cat, 'Beverage') !== false) $icon = 'fas fa-coffee';
                                    echo "<button type=\"button\" class=\"$btnClass\" data-meal=\"" . htmlspecialchars($cat) . "\" onclick=\"selectMealTime('" . htmlspecialchars($cat) . "')\">";
                                    echo "<i class=\"$icon\"></i> <span>" . htmlspecialchars($cat) . "</span>";
                                    echo "</button>";
                                }
                            }
                            ?>
                        </div>
                    </div>

                    <div class="food-selection">
                        <?php foreach ($food_by_category as $category => $foods):
                            $slug = strtolower(str_replace(' ', '-', $category));
                            $visibleStyle = ($category === $firstCat) ? '' : 'display: none;';
                        ?>
                            <div class="meal-section" id="meal-<?php echo $slug; ?>" style="margin-bottom: 3rem; <?php echo $visibleStyle; ?>">
                                <div class="meal-header">
                                    <?php
                                    $meal_icon = 'fas fa-utensils';
                                    $meal_color = '#007bff';
                                    $meal_bg = 'linear-gradient(135deg, #e3f2fd, #bbdefb)';
                                    if (stripos($category, 'Appetizer') !== false) {
                                        $meal_icon = 'fas fa-leaf';
                                        $meal_color = '#4caf50';
                                        $meal_bg = 'linear-gradient(135deg, #e8f5e8, #c8e6c9)';
                                    } elseif (stripos($category, 'Dessert') !== false) {
                                        $meal_icon = 'fas fa-ice-cream';
                                        $meal_color = '#9c27b0';
                                        $meal_bg = 'linear-gradient(135deg, #f3e5f5, #e1bee7)';
                                    } elseif (stripos($category, 'Beverage') !== false) {
                                        $meal_icon = 'fas fa-coffee';
                                        $meal_color = '#ff9800';
                                        $meal_bg = 'linear-gradient(135deg, #fff3e0, #ffcc02)';
                                    } elseif (stripos($category, 'Main') !== false) {
                                        $meal_icon = 'fas fa-drumstick-bite';
                                        $meal_color = '#007bff';
                                        $meal_bg = 'linear-gradient(135deg, #e3f2fd, #bbdefb)';
                                    }
                                    ?>
                                    <div class="meal-title-card" style="background: <?php echo $meal_bg; ?>; border: 2px solid <?php echo $meal_color; ?>; border-radius: 15px; padding: 1.5rem; margin-bottom: 2rem; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.1);">
                                        <i class="<?php echo $meal_icon; ?>" style="font-size: 2rem; color: <?php echo $meal_color; ?>; margin-bottom: 0.5rem;"></i>
                                        <h3 style="color: <?php echo $meal_color; ?>; margin: 0; font-size: 1.8rem; font-weight: 700;"><?php echo htmlspecialchars($category); ?> Menu</h3>
                                        <p style="color: #666; margin: 0.5rem 0 0 0; font-size: 1rem;">Explore our <?php echo htmlspecialchars($category); ?> options</p>
                                    </div>
                                </div>

                                <div class="food-grid">
                                    <?php foreach ($foods as $food): ?>
                                        <div class="food-card" data-food-id="<?php echo $food['id']; ?>" onclick="toggleFoodSelection(this)">
                                            <input type="checkbox" name="food_items[]" value="<?php echo $food['id']; ?>" style="display: none;">
                                            <h4 class="food-name"><?php echo htmlspecialchars($food['name']); ?></h4>
                                            <p class="food-description"><?php echo htmlspecialchars($food['description']); ?></p>
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                                                <span class="food-price">$<?php echo number_format($food['price'], 2); ?></span>
                                                <span class="food-category" style="background: rgba(0,0,0,0.1); padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.8rem; color: #666;">
                                                    <?php echo htmlspecialchars($food['category']); ?>
                                                </span>
                                            </div>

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
                    </div>
                </div>

                <!-- Booking Summary -->
                <div class="booking-summary" id="bookingSummary" style="display: none;">
                    <div class="summary-header">
                        <h3 class="summary-title">🛒 Booking Summary</h3>
                        <span class="selected-count" id="selectedCount">0 items</span>
                    </div>

                    <div class="selected-items" id="selectedItems">
                        <div style="text-align: center; color: rgba(255,255,255,0.8); padding: 2rem;">No items selected yet</div>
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

                    <div class="form-buttons">
                        <button type="submit" class="btn-primary" id="bookingBtn" disabled>
                            <i class="fas fa-calendar-check"></i> Complete Booking & Pay
                        </button>
                        <a href="userDash.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </form>
        </div>
     </section>

<script>
let selectedFoods = new Map();

function selectMealTime(mealTime) {
    // Update button states
    document.querySelectorAll('.meal-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[data-meal="${mealTime}"]`).classList.add('active');

    // Hide all meal sections
    document.querySelectorAll('.meal-section').forEach(section => {
        section.style.display = 'none';
    });

    // Show selected category section (slugify the category to match IDs)
    const slug = mealTime.toLowerCase().replace(/\s+/g, '-');
    const el = document.getElementById(`meal-${slug}`);
    if (el) el.style.display = 'block';

    // Smooth scroll to food selection
    document.querySelector('.food-selection').scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
    });
}

function toggleFoodSelection(card) {
    const foodId = card.dataset.foodId;
    const checkbox = card.querySelector('input[type="checkbox"]');
    const quantityControls = card.querySelector('.quantity-controls');

    if (checkbox.checked) {
        // Deselect
        checkbox.checked = false;
        card.classList.remove('selected');
        quantityControls.classList.remove('show');
        selectedFoods.delete(foodId);
    } else {
        // Select
        checkbox.checked = true;
        card.classList.add('selected');
        quantityControls.classList.add('show');
        const quantity = parseInt(card.querySelector('.quantity-input').value);
        const price = parseFloat(card.querySelector('.food-price').textContent.replace('$', ''));
        selectedFoods.set(foodId, { quantity, price, name: card.querySelector('.food-name').textContent });
    }

    updateBookingSummary();
}

function changeQuantity(button, change) {
    const card = button.closest('.food-card');
    const input = card.querySelector('.quantity-input');
    const foodId = card.dataset.foodId;
    let quantity = parseInt(input.value) + change;

    if (quantity < 1) quantity = 1;
    if (quantity > 10) quantity = 10;

    input.value = quantity;

    if (selectedFoods.has(foodId)) {
        const food = selectedFoods.get(foodId);
        food.quantity = quantity;
        selectedFoods.set(foodId, food);
    }

    updateBookingSummary();
}

function updateBookingSummary() {
    const summary = document.getElementById('bookingSummary');
    const selectedItems = document.getElementById('selectedItems');
    const selectedCount = document.getElementById('selectedCount');
    const totalAmount = document.getElementById('totalAmount');
    const bookingBtn = document.getElementById('bookingBtn');

    if (selectedFoods.size === 0) {
        summary.style.display = 'none';
        return;
    }

    summary.style.display = 'block';
    selectedCount.textContent = `${selectedFoods.size} item${selectedFoods.size > 1 ? 's' : ''}`;

    let total = 0;
    let itemsHtml = '';

    selectedFoods.forEach((food, foodId) => {
        const itemTotal = food.price * food.quantity;
        total += itemTotal;

        itemsHtml += `
            <div class="selected-item">
                <div class="item-details">
                    <h4>${food.name}</h4>
                    <small>Quantity: ${food.quantity} × $${food.price.toFixed(2)}</small>
                </div>
                <div class="item-total">$${itemTotal.toFixed(2)}</div>
            </div>
        `;
    });

    selectedItems.innerHTML = itemsHtml;
    totalAmount.textContent = total.toFixed(2);

    // Enable/disable booking button based on room selection
    const roomType = document.getElementById('room_type').value;
    bookingBtn.disabled = !roomType;
}

// Update summary when room type changes
document.getElementById('room_type').addEventListener('change', updateBookingSummary);

// Set minimum dates for date inputs
document.addEventListener('DOMContentLoaded', function() {
    const checkIn = document.getElementById('check_in');
    const checkOut = document.getElementById('check_out');

    checkIn.addEventListener('change', function() {
        checkOut.min = this.value;
        if (checkOut.value && checkOut.value <= this.value) {
            checkOut.value = '';
        }
    });
});
</script>

     <!-- footer -->
<?php include 'footer.php'; ?> 