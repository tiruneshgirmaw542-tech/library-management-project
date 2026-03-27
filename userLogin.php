<?php
session_start();
require_once "connection.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    if (empty($email) || empty($password)) {
        die("Email and password are required.");
    }

    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            // If user is admin, also set admin session for full access
            if ($user['role'] == 'admin') {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['full_name'];
            }
            
            // Redirect based on role
            if ($user['role'] == 'admin') {
                mysqli_close($conn);
                header("Location: adminDash.php");
                exit();
            } else {
                mysqli_close($conn);
                header("Location: userDash.php");
                exit();
            }
        } else {
            echo "Invalid password.";
        }
    } else {
        echo "User not found.";
    }

    mysqli_close($conn);
}

$pageTitle = 'User Login';
include 'header.php';
?>
<style>
:root {
    --primary-color: #007bff;
    --secondary-color: #6c757d;
    --background-color: #f8f9fa;
    --card-background: #fff;
    --text-color: #333;
    --text-muted: #6c757d;
    --shadow: rgba(0,0,0,0.1);
    --border-color: #e9ecef;
}

/* Form Section */
.register {
    padding: 5rem 5%;
    background: powderblue;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.form-container {
    max-width: 600px;
    margin: 0 auto;
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    width: 100%;
}

.form-title {
    text-align: center;
    margin-bottom: 2rem;
    color: #333;
    font-size: 2rem;
    font-weight: 700;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--text-color);
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
}

.form-buttons {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 2rem;
}

.form-buttons button {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-primary {
    background: #d4af37;
    color: white;
}

.btn-primary:hover {
    background: #b8941f;
}

.btn-secondary {
    background: #333;
    color: white;
}

.btn-secondary:hover {
    background: #555;
}

.btn-reset {
    background-color: aquamarine;
}

.btn-sign:hover {
    background-color: darkcyan;
}
</style>
     <!-- Login Form -->
    <section class="register">
        <div class="form-container">
            <h2 class="form-title">User Login</h2>
            <form action="" method="post">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-buttons">
                    <button type="submit" class="btn-primary">Login</button>
                </div>
            </form>
        </div>
    </section>
<?php include 'footer.php'; ?>