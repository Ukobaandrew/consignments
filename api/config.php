<?php
/**
 * GlobalExpress Logistics API Configuration
 * RESTful API for consignment system
 */

// Enable CORS for all domains (restrict in production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
header('Content-Type: application/json; charset=UTF-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include required files
require_once '../includes/config.php';
require_once '../includes/functions.php';

// API Response Helper Class
class APIResponse {
    public static function send($data, $status = 200, $message = '') {
        http_response_code($status);
        
        $response = [
            'success' => $status >= 200 && $status < 300,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit();
    }
    
    public static function error($message, $status = 400, $details = null) {
        self::send($details, $status, $message);
    }
}

// API Authentication Class
class APIAuth {
    private static $valid_keys = [
        'GLEX_PUBLIC_2024' => ['type' => 'public', 'rate_limit' => 100],
        'GLEX_INTERNAL_2024' => ['type' => 'internal', 'rate_limit' => 1000],
        'GLEX_PARTNER_2024' => ['type' => 'partner', 'rate_limit' => 500]
    ];
    
    public static function authenticate() {
        $api_key = self::getAPIKey();
        
        if (!$api_key || !isset(self::$valid_keys[$api_key])) {
            APIResponse::error('Invalid or missing API key', 401);
        }
        
        // Check rate limiting (simplified - implement Redis in production)
        self::checkRateLimit($api_key);
        
        return self::$valid_keys[$api_key];
    }
    
    private static function getAPIKey() {
        $headers = getallheaders();
        
        // Check Authorization header
        if (isset($headers['Authorization'])) {
            $auth_header = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
                return $matches[1];
            }
        }
        
        // Check X-API-Key header
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        }
        
        // Check query parameter
        if (isset($_GET['api_key'])) {
            return $_GET['api_key'];
        }
        
        return null;
    }
    
    private static function checkRateLimit($api_key) {
        $limit = self::$valid_keys[$api_key]['rate_limit'];
        $key = 'api_rate_limit_' . md5($api_key);
        
        // Simple file-based rate limiting (use Redis in production)
        $rate_file = '../storage/rate_limits/' . $key . '.json';
        $now = time();
        $window = 3600; // 1 hour window
        
        if (file_exists($rate_file)) {
            $data = json_decode(file_get_contents($rate_file), true);
            if ($data['timestamp'] > $now - $window) {
                if ($data['count'] >= $limit) {
                    APIResponse::error('Rate limit exceeded', 429);
                }
                $data['count']++;
            } else {
                $data = ['count' => 1, 'timestamp' => $now];
            }
        } else {
            $data = ['count' => 1, 'timestamp' => $now];
        }
        
        // Ensure directory exists
        if (!is_dir('../storage/rate_limits')) {
            mkdir('../storage/rate_limits', 0755, true);
        }
        
        file_put_contents($rate_file, json_encode($data));
    }
}

// Request Helper Functions
function getRequestMethod() {
    return $_SERVER['REQUEST_METHOD'];
}

function getRequestData() {
    $method = getRequestMethod();
    $data = [];
    
    if ($method === 'GET') {
        $data = $_GET;
    } else {
        $input = file_get_contents('php://input');
        if (!empty($input)) {
            $data = json_decode($input, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Fallback to form data
                $data = $_POST;
            }
        } else {
            $data = $_POST;
        }
    }
    
    return $data;
}

function getEndpoint() {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $base_path = '/api';
    return str_replace($base_path, '', $path);
}

// Log API requests
function logAPIRequest($endpoint, $method, $auth_type, $status_code) {
    try {
        global $db;
        
        $query = "INSERT INTO api_logs (endpoint, method, auth_type, ip_address, user_agent, status_code, created_at) 
                 VALUES (:endpoint, :method, :auth_type, :ip_address, :user_agent, :status_code, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':endpoint', $endpoint);
        $stmt->bindParam(':method', $method);
        $stmt->bindParam(':auth_type', $auth_type);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
        $stmt->bindParam(':status_code', $status_code);
        
        $stmt->execute();
    } catch (Exception $e) {
        // Silent fail for logging errors
        error_log("API Logging Error: " . $e->getMessage());
    }
}

// Initialize API
try {
    $auth = APIAuth::authenticate();
    $method = getRequestMethod();
    $endpoint = getEndpoint();
    $data = getRequestData();
    
} catch (Exception $e) {
    APIResponse::error('API initialization failed: ' . $e->getMessage(), 500);
}
?>