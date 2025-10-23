<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Register";

// Database configuration
require_once 'includes/config.php';

// Include functions (same structure as login page)
function sanitizeInput($data) {
    return htmlspecialchars(trim($data));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function emailExists($email) {
    global $db;
    $stmt = $db->prepare("SELECT user_id FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    return $stmt->fetch() !== false;
}

function loginUser($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['email'] = $user['email'];
}

function logActivity($user_id, $action, $description) {
    global $db;
    try {
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, description, log_time) VALUES (:user_id, :action, :description, NOW())");
        $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':description' => $description
        ]);
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: customer/dashboard.php');
    exit();
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name  = sanitizeInput($_POST['last_name']);
    $email      = sanitizeInput($_POST['email']);
    $phone      = sanitizeInput($_POST['phone']);
    $address    = sanitizeInput($_POST['address']);
    $password   = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $errors[] = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    } elseif (emailExists($email)) {
        $errors[] = "Email address is already registered.";
    }

    if (empty($errors)) {
        try {
            global $db;
            $query = "INSERT INTO users (first_name, last_name, email, phone, password_hash, address, role, status)
                      VALUES (:first_name, :last_name, :email, :phone, :password_hash, :address, 'customer', 'active')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            
            $password_hash = hashPassword($password);
            $stmt->bindParam(':password_hash', $password_hash);
            $stmt->bindParam(':address', $address);

            if ($stmt->execute()) {
                $user_id = $db->lastInsertId();
                logActivity($user_id, 'REGISTER', 'New user registration');

                // Auto login user
                $user = [
                    'user_id' => $user_id,
                    'role' => 'customer',
                    'email' => $email
                ];
                loginUser($user);

                $_SESSION['success'] = "Account created successfully! Welcome to GlobalExpress.";
                header('Location: customer/dashboard.php');
                exit();
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = "A system error occurred. Please try again later.";
        }
    }
}
?>
<?php include("header.php"); ?>

<style>
.register-hero {
    background: linear-gradient(135deg, #1a237e, #29559b);
    color: white;
    padding: 120px 0 80px;
    text-align: center;
}
.register-container { max-width: 500px; margin: 2rem auto; padding: 0 20px; }
.register-form {
    background: white;
    padding: 2.5rem;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
}
.form-group { margin-bottom: 1.5rem; }
.form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #1a237e; }
.form-group input {
    width: 100%;
    padding: 12px;
    border: 2px solid #e3e8f0;
    border-radius: 6px;
    font-size: 1rem;
    transition: all 0.3s;
}
.form-group input:focus { outline: none; border-color: #29559b; box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1); }
.auth-links { text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e3e8f0; }
</style>

<section class="register-hero">
    <div class="container">
        <h1>Create Your Account</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Join thousands of satisfied customers</p>
    </div>
</section>

<div class="register-container">
    <div class="register-form">
        <h2 style="color: #1a237e; text-align: center; margin-bottom: 2rem;">Sign Up</h2>

        <?php if (!empty($errors)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                ❌ <?php echo implode('<br>', $errors); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="first_name">First Name *</label>
                <input type="text" id="first_name" name="first_name" required value="<?php echo $_POST['first_name'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="last_name">Last Name *</label>
                <input type="text" id="last_name" name="last_name" required value="<?php echo $_POST['last_name'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="text" id="phone" name="phone" required value="<?php echo $_POST['phone'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" id="address" name="address" value="<?php echo $_POST['address'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;padding:15px;font-size:1.1rem;">Create Account</button>
        </form>

        <div class="auth-links">
            <p>Already have an account? <a href="login.php" style="color:#29559b;font-weight:600;">Sign in here</a></p>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>
