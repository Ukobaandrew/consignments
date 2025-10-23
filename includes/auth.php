<?php
/**
 * Authentication Helper File
 * Handles user authentication and authorization
 */

// Prevent direct access
if (!defined('ROOT_PATH')) {
    die('Direct access not permitted');
}

/**
 * Check if user is authenticated and redirect if not
 */
function requireAuth($redirect_url = 'login.php') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect($redirect_url);
    }
}

/**
 * Check if user has required role and redirect if not
 */
function requireRole($required_role, $redirect_url = 'access-denied.php') {
    requireAuth();
    
    if (!hasRole($required_role)) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        redirect($redirect_url);
    }
}

/**
 * Login user and set session variables
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['branch_id'] = $user['branch_id'] ?? null;
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
}

/**
 * Logout user and clear session
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Check if user session is still valid
 */
function validateSession() {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        return false;
    }
    
    // Check session timeout (8 hours)
    $session_timeout = 8 * 60 * 60; // 8 hours in seconds
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $session_timeout) {
        logoutUser();
        return false;
    }
    
    // Update login time to prevent timeout during activity
    $_SESSION['login_time'] = time();
    
    return true;
}

/**
 * Get current user's full name
 */
function getCurrentUserName() {
    if (isLoggedIn()) {
        return $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
    }
    return 'Guest';
}

/**
 * Get current user's role
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? 'guest';
}
?>