<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Login";

// Database configuration
require_once 'includes/config.php';

// Functions
function sanitizeInput($data) {
    return htmlspecialchars(trim($data));
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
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

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    try {
        global $db;
        $query = "SELECT * FROM users WHERE email = :email AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            // Login successful
            loginUser($user);
            logActivity($user['user_id'], 'LOGIN', 'User logged in successfully');
            
            // Redirect to intended page or dashboard
            $redirect_url = $_SESSION['redirect_url'] ?? 'customer/dashboard.php';
            unset($_SESSION['redirect_url']);
            header('Location: ' . $redirect_url);
            exit();
        } else {
            $error = "Invalid email or password. Please try again.";
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        $error = "System error occurred. Please try again later.";
    }
}
?>
<?php include("header.php");?>

<style>
/* Your original CSS here */
.login-hero {
    background: linear-gradient(135deg, #1a237e, #29559b);
    color: white;
    padding: 120px 0 80px;
    text-align: center;
}
.login-container { max-width: 400px; margin: 2rem auto; padding: 0 20px; }
.login-form {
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
.login-options { display: flex; justify-content: space-between; align-items: center; margin: 1.5rem 0; }
.remember-me { display: flex; align-items: center; gap: 0.5rem; }
.forgot-password { color: #29559b; text-decoration: none; }
.auth-links { text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e3e8f0; }
</style>

<section class="login-hero">
    <div class="container">
        <h1>Welcome Back</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Sign in to your GlobalExpress account</p>
    </div>
</section>

<div class="login-container">
    <div class="login-form">
        <h2 style="color: #1a237e; text-align: center; margin-bottom: 2rem;">Sign In</h2>
        
        <?php if (isset($error)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="login-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem;">Sign In</button>
        </form>

        <div class="auth-links">
            <p>Don't have an account? <a href="register.php" style="color: #29559b; font-weight: 600;">Sign up here</a></p>
        </div>

        <div style="background: #e8f4fc; padding: 1rem; border-radius: 8px; margin-top: 2rem; font-size: 0.9rem;">
            <strong>Demo Accounts:</strong><br>
            Admin: admin@globalexpress.com / password123<br>
            Customer: customer@email.com / password123
        </div>
    </div>
</div>

<?php include("footer.php");?>
