<?php
$pageTitle = 'Combined Booking - Rooms & Food';
include 'header.php';

require_once "connection.php";
require "sms_notifications.php";

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: userLogin.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['admin_id'];
$user_mobile = $_SESSION['user_mobile'] ?? '';

// Get user mobile number if not in session
if (empty($user_mobile)) {
    $sql = "SELECT mobile FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $user_mobile = $user['mobile'];
        $_SESSION['user_mobile'] = $user_mobile;
    }
}

// Handle combined booking submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['combined_booking'])) {
    $check_in = trim($_POST["check_in"]);
    $check_out = trim($_POST["check_out"]);
    $room_type = trim($_POST["room_type"]);
    $food_items = isset($_POST["food_items"]) ? $_POST["food_items"] : [];
    $quantities = isset($_POST["quantities"]) ? $_POST["quantities"] : [];
    $payment_method = trim($_POST["payment_method"]);

    // Basic validation
    if (empty($check_in) || empty($check_out) || empty($room_type)) {
        $error = "Room booking details are required.";
    } elseif (empty($food_items)) {
        $error = "Please select at least one food item.";
    } else {
        // Calculate room cost (simplified pricing)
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
            $quantity = $quantities[$index] ?? 1;

            // Get food price
            $sql = "SELECT price FROM food_menu WHERE id = $food_id";
            $result = mysqli_query($conn, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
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

            // Create combined reservation
            $food_order_ids_json = json_encode($food_order_ids);
            $combined_sql = "INSERT INTO combined_reservations (user_id, booking_id, food_order_ids, total_amount, check_in, check_out, room_type) VALUES ($user_id, $booking_id, '$food_order_ids_json', $total_amount, '$check_in', '$check_out', '$room_type')";

            if (mysqli_query($conn, $combined_sql)) {
                $combined_id = mysqli_insert_id($conn);

                // Create payment record
                $payment_sql = "INSERT INTO payments (user_id, amount, payment_method, related_to, related_id, status) VALUES ($user_id, $total_amount, '$payment_method', 'combined_reservation', $combined_id, 'completed')";

                if (mysqli_query($conn, $payment_sql)) {
                    // Send SMS notification
                    $bookingDetails = [
                        'room_type' => $room_type,
                        'check_in' => $check_in,
                        'check_out' => $check_out,
                        'total_amount' => $total_amount
                    ];
                    sendCombinedBookingConfirmationSMS($user_mobile, $bookingDetails);

                    // Update combined reservation status
                    mysqli_query($conn, "UPDATE combined_reservations SET status = 'confirmed', phone_notifications_sent = TRUE WHERE id = $combined_id");

                    $success = "Combined booking completed successfully! SMS notification sent to your phone.";
                } else {
                    $error = "Payment processing failed: " . mysqli_error($conn);
                }
            } else {
                $error = "Combined reservation creation failed: " . mysqli_error($conn);
            }
        } else {
            $error = "Room booking failed: " . mysqli_error($conn);
        }
    }
}

// Get food menu for selection
$sql = "SELECT * FROM food_menu ORDER BY category, name";
$food_result = mysqli_query($conn, $sql);
?>

<style>
.combined-booking {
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

.booking-header p {
    color: var(--text-muted);
    font-size: 1.1rem;
    max-width: 600px;
    margin: 0 auto;
}

.booking-form-section {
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
    margin-top: 1rem;
}

.food-item {
    background: var(--background-color);
    border: 2px solid var(--border-color);
    border-radius: 10px;
    padding: 1rem;
    transition: all 0.3s ease;
    cursor: pointer;
}

.food-item:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.food-item.selected {
    border-color: var(--success-color);
    background: rgba(40, 167, 69, 0.05);
}

.food-item h4 {
    margin: 0 0 0.5rem 0;
    color: var(--text-color);
}

.food-item .price {
    color: var(--primary-color);
    font-weight: 600;
    font-size: 1.1rem;
}

.food-item .description {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin: 0.5rem 0;
}

.quantity-input {
    display: none;
    margin-top: 0.5rem;
}

.quantity-input input {
    width: 60px;
    padding: 0.25rem;
    border: 1px solid var(--border-color);
    border-radius: 4px;
}

.booking-summary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    border-radius: 15px;
    padding: 2rem;
    margin-top: 2rem;
}

.summary-title {
    font-size: 1.5rem;
    margin-bottom: 1rem;
    text-align: center;
}

.summary-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.total-amount {
    font-size: 1.8rem;
    font-weight: 700;
    text-align: center;
    margin: 1rem 0;
    padding: 1rem;
    background: rgba(255,255,255,0.2);
    border-radius: 10px;
}

.btn-submit {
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

.btn-submit:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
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
}
</style>

<section class="combined-booking">
    <div class="container booking-container">
        <div class="booking-header">
            <h2>Complete Your Experience</h2>
            <p>Book your room and order food together for a seamless hotel stay</p>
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

        <form method="post" id="combinedBookingForm">
            <input type="hidden" name="combined_booking" value="1">

            <!-- Room Booking Section -->
            <div class="booking-form-section">
                <h3 class="section-title"><i class="fas fa-bed"></i> Room Booking</h3>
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
            <div class="booking-form-section">
                <h3 class="section-title"><i class="fas fa-utensils"></i> Food Selection</h3>
                <div class="food-selection">
                    <div class="food-grid" id="foodGrid">
                        <?php while ($food = mysqli_fetch_assoc($food_result)): ?>
                            <div class="food-item" data-food-id="<?php echo $food['id']; ?>" onclick="toggleFoodSelection(this)">
                                <input type="checkbox" name="food_items[]" value="<?php echo $food['id']; ?>" style="display: none;">
                                <h4><?php echo htmlspecialchars($food['name']); ?></h4>
                                <div class="price">$<?php echo number_format($food['price'], 2); ?></div>
                                <div class="description"><?php echo htmlspecialchars($food['description']); ?></div>
                                <div class="quantity-input">
                                    <label>Quantity: </label>
                                    <input type="number" name="quantities[]" value="1" min="1" max="10">
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="booking-form-section">
                <h3 class="section-title"><i class="fas fa-credit-card"></i> Payment Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Select Payment Method</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="PayPal">PayPal</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mobile">Mobile Number (for SMS notifications)</label>
                        <input type="tel" id="mobile" name="mobile" value="<?php echo htmlspecialchars($user_mobile); ?>" required>
                    </div>
                </div>
            </div>

            <!-- Booking Summary -->
            <div class="booking-summary" id="bookingSummary" style="display: none;">
                <h3 class="summary-title">Booking Summary</h3>
                <div class="summary-details">
                    <div id="summaryRoom">Room: Not selected</div>
                    <div id="summaryDates">Dates: Not selected</div>
                </div>
                <div id="summaryFood">Food Items: None selected</div>
                <div class="total-amount">
                    Total: $<span id="totalAmount">0.00</span>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn" disabled>
                <i class="fas fa-shopping-cart"></i> Complete Combined Booking & Pay
            </button>
        </form>
    </div>
</section>

<script>
function toggleFoodSelection(element) {
    const checkbox = element.querySelector('input[type="checkbox"]');
    const quantityInput = element.querySelector('.quantity-input');

    if (checkbox.checked) {
        checkbox.checked = false;
        element.classList.remove('selected');
        quantityInput.style.display = 'none';
    } else {
        checkbox.checked = true;
        element.classList.add('selected');
        quantityInput.style.display = 'block';
    }

    updateSummary();
}

function updateSummary() {
    const selectedFoods = document.querySelectorAll('.food-item.selected');
    const roomSelect = document.getElementById('room_type');
    const checkIn = document.getElementById('check_in');
    const checkOut = document.getElementById('check_out');
    const summary = document.getElementById('bookingSummary');
    const submitBtn = document.getElementById('submitBtn');

    let totalAmount = 0;
    let foodCount = 0;

    // Calculate room cost
    if (roomSelect.value) {
        const roomPrices = {
            'Standard Room': 100,
            'Deluxe Room': 150,
            'Executive Suite': 250
        };
        totalAmount += roomPrices[roomSelect.value] || 0;
    }

    // Calculate food cost
    selectedFoods.forEach(food => {
        const foodId = food.dataset.foodId;
        const quantity = parseInt(food.querySelector('input[name="quantities[]"]').value) || 1;
        const priceText = food.querySelector('.price').textContent;
        const price = parseFloat(priceText.replace('$', ''));
        totalAmount += price * quantity;
        foodCount++;
    });

    // Update summary display
    document.getElementById('summaryRoom').textContent = roomSelect.value ? `Room: ${roomSelect.value}` : 'Room: Not selected';
    document.getElementById('summaryDates').textContent = (checkIn.value && checkOut.value) ? `Dates: ${checkIn.value} to ${checkOut.value}` : 'Dates: Not selected';
    document.getElementById('summaryFood').textContent = `Food Items: ${foodCount} selected`;
    document.getElementById('totalAmount').textContent = totalAmount.toFixed(2);

    // Show/hide summary and enable/disable submit
    if (roomSelect.value && checkIn.value && checkOut.value && foodCount > 0) {
        summary.style.display = 'block';
        submitBtn.disabled = false;
    } else {
        summary.style.display = 'none';
        submitBtn.disabled = true;
    }
}

// Add event listeners
document.getElementById('room_type').addEventListener('change', updateSummary);
document.getElementById('check_in').addEventListener('change', updateSummary);
document.getElementById('check_out').addEventListener('change', updateSummary);

// Update summary when quantities change
document.addEventListener('input', function(e) {
    if (e.target.name === 'quantities[]') {
        updateSummary();
    }
});
</script>

<?php include 'footer.php'; ?>