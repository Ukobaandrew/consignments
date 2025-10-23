<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Common Functions File
 * Reusable functions for the consignment system
 */

// Prevent direct access
// if (!defined('ROOT_PATH')) {
//     die('Direct access not permitted');
// }

/**
 * Sanitize user input
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 */
function hasRole($required_role) {
    if (!isLoggedIn()) return false;
    return $_SESSION['role'] === $required_role;
}

/**
 * Redirect to specific page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = '₦') {
    return $currency . number_format($amount, 2);
}

/**
 * Calculate shipping price
 */
function calculateShippingPrice($weight, $origin, $destination, $service_type) {
    $base_price = 5000; // Base price in Naira
    $price_per_kg = 800;
    
    // Service multipliers
    $service_multipliers = [
        'standard' => 1.0,
        'express' => 1.5,
        'priority' => 2.0
    ];
    
    // Distance multipliers (simplified)
    $distance_multipliers = [
        'domestic' => 1.0,
        'international' => 1.3
    ];
    
    // Determine if domestic or international
    $is_international = ($origin !== $destination);
    $distance_type = $is_international ? 'international' : 'domestic';
    
    $service_multiplier = $service_multipliers[$service_type] ?? 1.0;
    $distance_multiplier = $distance_multipliers[$distance_type] ?? 1.0;
    
    $total_price = ($base_price + ($weight * $price_per_kg)) * $service_multiplier * $distance_multiplier;
    
    return round($total_price, 2);
}

/**
 * Get shipment status with badge color
 */
function getStatusBadge($status) {
    $status_classes = [
        'Pending' => 'badge-secondary',
        'Assigned' => 'badge-info',
        'Picked Up' => 'badge-primary',
        'In Transit' => 'badge-warning',
        'Customs' => 'badge-orange',
        'Arrived at Destination' => 'badge-success',
        'Out for Delivery' => 'badge-purple',
        'Delivered' => 'badge-success',
        'Cancelled' => 'badge-danger'
    ];
    
    $class = $status_classes[$status] ?? 'badge-secondary';
    return '<span class="badge ' . $class . '">' . $status . '</span>';
}

/**
 * Log activity
 */
function logActivity($user_id, $action, $details = '') {
    global $db;
    
    $query = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
              VALUES (:user_id, :action, :details, :ip_address, :user_agent)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':details', $details);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
    
    return $stmt->execute();
}

/**
 * Send email notification
 */
function sendEmail($to, $subject, $message, $headers = '') {
    if (empty($headers)) {
        $headers = "From: no-reply@swiftship.com\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    // In production, use PHPMailer or similar
    return mail($to, $subject, $message, $headers);
}

/**
 * Upload file with validation
 */
function uploadFile($file, $allowed_types = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'], $max_size = 5) {
    $max_size_bytes = $max_size * 1024 * 1024; // Convert MB to bytes
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error: ' . $file['error']];
    }
    
    if ($file['size'] > $max_size_bytes) {
        return ['success' => false, 'error' => 'File size exceeds maximum allowed (' . $max_size . 'MB)'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'error' => 'File type not allowed. Allowed types: ' . implode(', ', $allowed_types)];
    }
    
    // Generate unique filename
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $upload_path = UPLOAD_PATH . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_path];
    } else {
        return ['success' => false, 'error' => 'Failed to move uploaded file'];
    }
}

/**
 * Get user information by ID
 */
function getUserById($user_id) {
    global $db;
    
    $query = "SELECT u.*, b.branch_name 
              FROM users u 
              LEFT JOIN branches b ON u.branch_id = b.branch_id 
              WHERE u.user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    return $stmt->fetch();
}

/**
 * Get shipment tracking history
 */
function getTrackingHistory($consignment_id) {
    global $db;
    
    $query = "SELECT * FROM tracking_history 
              WHERE consignment_id = :consignment_id 
              ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':consignment_id', $consignment_id);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * Update shipment status
 */
function updateShipmentStatus($consignment_id, $status, $location = '', $remarks = '') {
    global $db;
    
    try {
        $db->beginTransaction();
        
        // Update consignment table
        $query1 = "UPDATE consignments SET status = :status, updated_at = NOW() 
                   WHERE consignment_id = :consignment_id";
        $stmt1 = $db->prepare($query1);
        $stmt1->bindParam(':status', $status);
        $stmt1->bindParam(':consignment_id', $consignment_id);
        $stmt1->execute();
        
        // Add to tracking history
        $query2 = "INSERT INTO tracking_history (consignment_id, status, location, remarks) 
                   VALUES (:consignment_id, :status, :location, :remarks)";
        $stmt2 = $db->prepare($query2);
        $stmt2->bindParam(':consignment_id', $consignment_id);
        $stmt2->bindParam(':status', $status);
        $stmt2->bindParam(':location', $location);
        $stmt2->bindParam(':remarks', $remarks);
        $stmt2->execute();
        
        $db->commit();
        return true;
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Status update error: " . $e->getMessage());
        return false;
    }
}

/**
 * Format date for display
 */
function formatDate($date_string, $format = 'M j, Y g:i A') {
    $date = new DateTime($date_string);
    return $date->format($format);
}

/**
 * Check if email exists
 */
function emailExists($email) {
    global $db;
    
    $query = "SELECT user_id FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    return $stmt->rowCount() > 0;
}

/**
 * Generate random password
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

/**
 * Validate tracking number format
 */
function isValidTrackingNumber($tracking_number) {
    return preg_match('/^[A-Z0-9]{8,15}$/', $tracking_number);
}

// =============================================================================
// 🚀 API-RELATED FUNCTIONS - ADDED FOR API INTEGRATION
// =============================================================================

/**
 * Generate tracking number for API shipments
 */
function generateTrackingNumber($prefix = 'US') {
    $random = strtoupper(substr(uniqid(), 7, 6));
    $number = $prefix . $random . date('d');
    return $number;
}

/**
 * Calculate shipping price for API (international format)
 */
function calculateAPIShippingPrice($weight, $origin, $destination, $service_type = 'standard', $insurance = 0, $signature_required = false) {
    // Base prices in USD for API
    $base_prices = [
        'standard' => ['base' => 25, 'rate' => 2.5],
        'express' => ['base' => 45, 'rate' => 4.5],
        'priority' => ['base' => 75, 'rate' => 7.5]
    ];
    
    if (!isset($base_prices[$service_type])) {
        return 0;
    }
    
    $service_info = $base_prices[$service_type];
    
    // Calculate distance multiplier
    $is_international = isInternationalRoute($origin, $destination);
    $distance_multiplier = $is_international ? 2.5 : 1;
    
    // Calculate costs
    $base_cost = $service_info['base'];
    $weight_cost = $weight * $service_info['rate'];
    $insurance_cost = $insurance * 0.02; // $2 per $100
    $signature_cost = $signature_required ? 5.00 : 0;
    
    $subtotal = ($base_cost + $weight_cost) * $distance_multiplier;
    $total = $subtotal + $insurance_cost + $signature_cost;
    
    return round($total, 2);
}

/**
 * Check if route is international for API
 */
function isInternationalRoute($origin, $destination) {
    $us_locations = ['new-york', 'los-angeles', 'chicago', 'houston', 'miami', 'lagos', 'abuja', 'port-harcourt'];
    $origin_is_us = in_array(strtolower($origin), $us_locations);
    $dest_is_us = in_array(strtolower($destination), $us_locations);
    
    return !($origin_is_us && $dest_is_us);
}

/**
 * Validate API tracking number format
 */
function isValidAPITrackingNumber($tracking_number) {
    return preg_match('/^US[A-Z]{2}\d{6,8}$/', $tracking_number);
}

/**
 * Log API requests for monitoring
 */
function logAPIRequest($endpoint, $method, $auth_type, $status_code, $response_time = null) {
    global $db;
    
    try {
        $query = "INSERT INTO api_logs (endpoint, method, auth_type, ip_address, user_agent, status_code, response_time, created_at) 
                 VALUES (:endpoint, :method, :auth_type, :ip_address, :user_agent, :status_code, :response_time, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':endpoint', $endpoint);
        $stmt->bindParam(':method', $method);
        $stmt->bindParam(':auth_type', $auth_type);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
        $stmt->bindParam(':status_code', $status_code);
        $stmt->bindParam(':response_time', $response_time);
        
        return $stmt->execute();
    } catch (Exception $e) {
        // Silent fail for logging errors
        error_log("API Logging Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get API key information
 */
function getAPIKeyInfo($api_key) {
    global $db;
    
    $query = "SELECT * FROM api_keys WHERE api_key = :api_key AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':api_key', $api_key);
    $stmt->execute();
    
    return $stmt->fetch();
}

/**
 * Check API rate limit
 */
function checkAPIRateLimit($api_key, $rate_limit) {
    $key = 'api_rate_limit_' . md5($api_key);
    $now = time();
    $window = 3600; // 1 hour window
    
    // Simple file-based rate limiting (use Redis in production)
    $rate_file = __DIR__ . '/../api/storage/rate_limits/' . $key . '.json';
    
    // Ensure directory exists
    if (!is_dir(dirname($rate_file))) {
        mkdir(dirname($rate_file), 0755, true);
    }
    
    if (file_exists($rate_file)) {
        $data = json_decode(file_get_contents($rate_file), true);
        if ($data['timestamp'] > $now - $window) {
            if ($data['count'] >= $rate_limit) {
                return false; // Rate limit exceeded
            }
            $data['count']++;
        } else {
            $data = ['count' => 1, 'timestamp' => $now];
        }
    } else {
        $data = ['count' => 1, 'timestamp' => $now];
    }
    
    file_put_contents($rate_file, json_encode($data));
    return true;
}

/**
 * Send webhook notification
 */
function sendWebhookNotification($webhook_url, $payload, $secret) {
    $payload_json = json_encode($payload);
    $signature = hash_hmac('sha256', $payload_json, $secret);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $webhook_url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload_json,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Webhook-Signature: ' . $signature,
            'User-Agent: SwiftShip-Webhook/1.0'
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_RETURNTRANSFER => true
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['http_code' => $http_code, 'response' => $response];
}

/**
 * Get API usage statistics
 */
function getAPIUsageStats($days = 7) {
    global $db;
    
    $query = "
        SELECT 
            COUNT(*) as total_requests,
            AVG(response_time) as avg_response_time,
            COUNT(DISTINCT ip_address) as unique_ips,
            COUNT(DISTINCT endpoint) as unique_endpoints,
            SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as error_requests
        FROM api_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':days', $days, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch();
}

/**
 * Get popular API endpoints
 */
function getPopularAPIEndpoints($limit = 10) {
    global $db;
    
    $query = "
        SELECT 
            endpoint,
            method,
            COUNT(*) as request_count,
            AVG(response_time) as avg_response_time,
            SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as error_count
        FROM api_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY endpoint, method
        ORDER BY request_count DESC
        LIMIT :limit
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

/**
 * Clean old API logs
 */
function cleanOldAPILogs($days_to_keep = 30) {
    global $db;
    
    $query = "DELETE FROM api_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':days', $days_to_keep, PDO::PARAM_INT);
    
    return $stmt->execute();
}

/**
 * Convert currency for API (USD to Naira)
 */
function convertCurrency($amount_usd, $to_currency = 'NGN') {
    // Simple conversion - in production, use real exchange rates
    $exchange_rates = [
        'USD' => 1,
        'NGN' => 1500, // Example rate: 1 USD = 1500 NGN
        'EUR' => 0.85,
        'GBP' => 0.75
    ];
    
    $rate = $exchange_rates[$to_currency] ?? 1;
    return round($amount_usd * $rate, 2);
}

/**
 * Validate API request data
 */
function validateAPIRequest($data, $required_fields) {
    $errors = [];
    
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $errors[] = "Missing required field: $field";
        }
    }
    
    return $errors;
}

/**
 * Generate API response
 */
function generateAPIResponse($data, $status = 200, $message = '') {
    http_response_code($status);
    
    $response = [
        'success' => $status >= 200 && $status < 300,
        'message' => $message,
        'data' => $data,
        'timestamp' => time()
    ];
    
    return json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

// Initialize session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-load required classes (if using OOP approach)
spl_autoload_register(function ($class_name) {
    $file = 'includes/classes/' . $class_name . '.class.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
?>