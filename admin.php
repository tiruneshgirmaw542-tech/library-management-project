<?php
session_start();
require_once "connection.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($password)) {
        $error_message = "Username and password are required.";
    } else {
        // Use a prepared statement to avoid SQL injection and handle missing-table errors
        $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM admins WHERE username = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) == 1) {
                $admin = mysqli_fetch_assoc($result);
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    mysqli_close($conn);
                    header("Location: adminDash.php"); // Redirect to admin dashboard
                    exit();
                } else {
                    $error_message = "Invalid password.";
                }
            } else {
                $error_message = "Admin not found.";
            }
            mysqli_stmt_close($stmt);
        } else {
            // Likely the `admins` table doesn't exist or another DB error occurred
            $error_message = "Database error. Please run <a href=\"setup.php\">setup.php</a> to initialize the database.";
        }
    }

    mysqli_close($conn);
}

$pageTitle = 'Admin Login';
include 'header.php';
?>
<style>
:root {
    --primary-color: #667eea;
    --secondary-color: #764ba2;
    --accent-color: #f093fb;
    --success-color: #48bb78;
    --warning-color: #ed8936;
    --danger-color: #f56565;
    --background-color: #f8fafc;
    --card-background: #ffffff;
    --text-color: #2d3748;
    --text-muted: #718096;
    --shadow: rgba(0,0,0,0.1);
    --border-color: #e2e8f0;
}

/* Admin Login Page Styles */
.admin-login-page {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #f5576c 75%, #4facfe 100%);
    background-size: 400% 400%;
    animation: gradientShift 15s ease infinite;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    position: relative;
    overflow: hidden;
}

@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.admin-login-page::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 40% 40%, rgba(120, 219, 226, 0.3) 0%, transparent 50%);
    animation: float 20s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    33% { transform: translateY(-10px) rotate(120deg); }
    66% { transform: translateY(10px) rotate(240deg); }
}

.admin-login-container {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    box-shadow: 0 25px 50px rgba(0,0,0,0.15), 0 0 0 1px rgba(255,255,255,0.2);
    padding: 3rem;
    max-width: 400px;
    width: 100%;
    border: 1px solid rgba(255, 255, 255, 0.3);
    position: relative;
    z-index: 1;
    animation: containerFadeIn 1s ease-out;
}

@keyframes containerFadeIn {
    from { opacity: 0; transform: scale(0.9) translateY(30px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

.admin-login-title {
    text-align: center;
    color: var(--text-color);
    font-size: 2.8rem;
    font-weight: 800;
    margin-bottom: 2rem;
    background: linear-gradient(45deg, #667eea, #764ba2, #f093fb);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 0 30px rgba(102, 126, 234, 0.3);
    animation: titleGlow 3s ease-in-out infinite alternate;
}

@keyframes titleGlow {
    from { filter: drop-shadow(0 0 10px rgba(102, 126, 234, 0.5)); }
    to { filter: drop-shadow(0 0 20px rgba(102, 126, 234, 0.8)); }
}

.admin-form-group {
    margin-bottom: 1.8rem;
}

.admin-form-group label {
    display: block;
    color: var(--text-color);
    font-weight: 600;
    margin-bottom: 0.5rem;
    font-size: 1rem;
    transition: color 0.3s ease;
}

.admin-form-group input {
    width: 100%;
    padding: 1.2rem;
    border: 2px solid rgba(102, 126, 234, 0.2);
    border-radius: 15px;
    font-size: 1rem;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.admin-form-group input::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.1), transparent);
    transition: left 0.5s ease;
}

.admin-form-group input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1), 0 10px 25px rgba(102, 126, 234, 0.2);
    transform: translateY(-2px);
    background: white;
}

.admin-form-group input:focus::before {
    left: 100%;
}

.admin-form-group input::placeholder {
    color: #adb5bd;
    transition: color 0.3s ease;
}

.admin-form-group input:focus::placeholder {
    color: #6c757d;
}

.admin-form-buttons {
    text-align: center;
    margin-top: 2.5rem;
}

.admin-btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 1.2rem 3rem;
    border-radius: 25px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    width: 100%;
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.admin-btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.8s ease;
}

.admin-btn-primary:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
}

.admin-btn-primary:hover::before {
    left: 100%;
}

.admin-btn-primary:active {
    transform: translateY(-1px) scale(1.01);
}

.admin-login-footer {
    text-align: center;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid rgba(102, 126, 234, 0.1);
}

.admin-login-footer p {
    color: rgba(255,255,255,0.8);
    margin-bottom: 1rem;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}

.admin-login-footer a {
    color: white;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
}

.admin-login-footer a::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, #ffffff, #f093fb);
    transition: width 0.3s ease;
}

.admin-login-footer a:hover {
    color: #f093fb;
    text-shadow: 0 0 10px rgba(240, 147, 251, 0.5);
}

.admin-login-footer a:hover::after {
    width: 100%;
}

/* Error message styling */
.admin-error-message {
    background: linear-gradient(135deg, rgba(245, 101, 101, 0.9), rgba(197, 48, 48, 0.9));
    color: white;
    padding: 1.2rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    border-left: 4px solid #f56565;
    font-weight: 500;
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 20px rgba(245, 101, 101, 0.3);
    animation: errorShake 0.5s ease-out;
}

@keyframes errorShake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

/* Success message styling */
.admin-success-message {
    background: linear-gradient(135deg, rgba(72, 187, 120, 0.9), rgba(56, 161, 105, 0.9));
    color: white;
    padding: 1.2rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    border-left: 4px solid #48bb78;
    font-weight: 500;
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 20px rgba(72, 187, 120, 0.3);
}

/* Responsive design for admin login */
@media (max-width: 480px) {
    .admin-login-container {
        padding: 2rem;
        margin: 1rem;
    }

    .admin-login-title {
        font-size: 2.2rem;
    }

    .admin-form-group input {
        padding: 1rem;
    }

    .admin-btn-primary {
        padding: 1rem 2rem;
        font-size: 1rem;
    }
}

/* Particle effect */
.particle {
    position: absolute;
    width: 3px;
    height: 3px;
    background: rgba(255,255,255,0.6);
    border-radius: 50%;
    pointer-events: none;
    animation: particleFloat 8s linear infinite;
    z-index: 0;
}

@keyframes particleFloat {
    0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
    10% { opacity: 1; }
    90% { opacity: 1; }
    100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
}
</style>

<div class="admin-login-page">
    <div class="admin-login-container">
        <h2 class="admin-login-title">Admin Login</h2>

        <?php if (isset($error_message)): ?>
            <div class="admin-error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="admin-form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>

            <div class="admin-form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <div class="admin-form-buttons">
                <button type="submit" class="admin-btn-primary">Login</button>
            </div>
        </form>

        <div class="admin-login-footer">
            <p><a href="home.php">← Back to Home</a></p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>