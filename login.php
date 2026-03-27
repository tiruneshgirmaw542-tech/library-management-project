<?php
$pageTitle = 'Register';
include 'header.php';
?>
<?php
require_once "connection.php";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form data and trim spaces
    $name     = mysqli_real_escape_string($conn, trim($_POST["name"]));
    $mobile   = mysqli_real_escape_string($conn, trim($_POST["mobile"]));
    $email    = mysqli_real_escape_string($conn, trim($_POST["email"]));
    $password = trim($_POST["password"]); // Don't escape password before hashing

    // Check if all required fields are provided
    if (empty($name) || empty($mobile) || empty($email) || empty($password)) {
        echo "❌ All fields are required.";
        mysqli_close($conn);
        exit();
    }

    // Regular Expressions
    $nameRegex     = "/^[A-Za-z\s]+$/";
    $mobileRegex   = "/^[0-9]+$/";
    $passwordRegex = "/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d\W]{7,}$/";

    // Name Validation
    if (!preg_match($nameRegex, $name)) {
        echo "❌ Invalid Name: Only letters and spaces allowed.";
        mysqli_close($conn);
        exit();
    }

    // Mobile Validation
    if (!preg_match($mobileRegex, $mobile)) {
        echo "❌ Invalid Mobile Number: Only numbers allowed.";
        mysqli_close($conn);
        exit();
    }

    // Email Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "❌ Invalid Email Address.";
        mysqli_close($conn);
        exit();
    }

    // Password Validation
    if (!preg_match($passwordRegex, $password)) {
        echo "❌ Password must be at least 7 characters and contain at least one letter and one number.";
        mysqli_close($conn);
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists
    $check_email_sql = "SELECT id FROM users WHERE email = '$email'";
    $email_result = mysqli_query($conn, $check_email_sql);

    if (mysqli_num_rows($email_result) > 0) {
        echo "❌ Email address already exists. Please use a different email or try logging in.";
        mysqli_close($conn);
        exit();
    }

    // Insert into database
    $sql = "INSERT INTO users (full_name, mobile, email, password) VALUES ('$name', '$mobile', '$email', '$hashedPassword')";
    if (mysqli_query($conn, $sql)) {
        $user_id = mysqli_insert_id($conn);
        // Assign Customer role: look up role id for 'Customer' (create if missing)
        $role_name = 'Customer';
        $role_q = mysqli_query($conn, "SELECT id FROM roles WHERE role_name = '" . mysqli_real_escape_string($conn, $role_name) . "' LIMIT 1");
        if ($role_q && mysqli_num_rows($role_q) > 0) {
            $role_row = mysqli_fetch_assoc($role_q);
            $role_id = (int)$role_row['id'];
        } else {
            mysqli_query($conn, "INSERT INTO roles (role_name, description) VALUES ('" . mysqli_real_escape_string($conn, $role_name) . "', 'Customer role')");
            $role_id = mysqli_insert_id($conn);
        }
        $role_sql = "INSERT INTO user_roles (user_id, role_id) VALUES ($user_id, $role_id)";
        mysqli_query($conn, $role_sql);

        // Start session and set user data
        session_start();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = 'customer';

        // Redirect to home page where customer can choose rooms or menu
        header("Location: home.php?welcome=1");
        exit();
    } else {
        $error_code = mysqli_errno($conn);
        if ($error_code == 1062) { // Duplicate entry
            echo "❌ Email address already exists. Please use a different email or try logging in.";
        } elseif ($error_code == 1452) { // Foreign key constraint fails
            echo "❌ Registration failed due to data integrity issue. Please try again.";
        } else {
            echo "❌ Registration failed: " . mysqli_error($conn) . " (Error Code: $error_code)";
        }
    }

    mysqli_close($conn);
}
?>
     <!-- Registration Form -->
    <section class="register">
        <div class="form-container">
            <h2 class="form-title">Register With Us</h2>
            <form action="" method="post">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="mobile">Mobile Number</label>
                    <input type="tel" id="mobile" name="mobile" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-buttons">
                    <button type="submit" class="btn-primary">Register</button>
                    <button type="button" class="btn-secondary">Logout</button>
                            
            </form>
        </div>
    </section>
<?php include 'footer.php'; ?>