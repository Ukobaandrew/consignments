<?php
/**
 * Database Configuration File
 * Secure MySQL connection setup for Consignment System
 */

// Prevent direct access
// if (!defined('ROOT_PATH')) {
//     die('Direct access not permitted');
// }

class DatabaseConfig {
    // Database credentials
    private $host = 'localhost';
    private $db_name = 'u740329344_consign';
    private $username = 'u740329344_consign'; // Change in production
    private $password = 'Consignment@1'; // Change in production
    public $conn;
    
    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $exception) {
            // Log error instead of displaying in production
            error_log("Connection error: " . $exception->getMessage());
            die("Database connection failed. Please try again later.");
        }
        
        return $this->conn;
    }
    
    // Generate unique tracking number
    public function generateTrackingNumber($prefix = 'NGJP') {
        return $prefix . strtoupper(uniqid());
    }
}

// Create database instance
$database = new DatabaseConfig();
$db = $database->getConnection();

// Define constants
define('SITE_NAME', 'Global Express');
define('SITE_URL', 'https://dighostassettech.com.ng/consignment/'); // Change for production
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/consignment/uploads/');
?>