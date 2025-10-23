 <?php
// Start session and include configuration
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Initialize variables
$tracking_number = '';
$shipment_details = null;
$tracking_history = [];
$error = '';
$success = '';
$api_mode = false; // Flag to track if we're using API

// Process tracking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['tracking'])) {
    $tracking_number = sanitizeInput($_POST['tracking_number'] ?? $_GET['tracking'] ?? '');
    
    if (!empty($tracking_number)) {
        // Validate tracking number format (support both formats)
        if (!preg_match('/^[A-Z0-9]{8,15}$/', $tracking_number)) {
            $error = "Invalid tracking number format. Please check the number and try again.";
        } else {
            // Determine if this is an API-style tracking number (US format)
            $is_api_tracking = preg_match('/^US[A-Z]{2}\d{6,8}$/', $tracking_number);
            
            if ($is_api_tracking) {
                // 🎯 NEW: Try API first for API-formatted tracking numbers
                $api_result = trackShipmentViaAPI($tracking_number);
                
                if ($api_result['success']) {
                    $api_mode = true;
                    $shipment_details = $api_result['data'];
                    $tracking_history = $shipment_details['tracking_history'] ?? [];
                    $success = "Shipment found via GlobalExpress Network!";
                    
                    // Log API tracking activity
                    if (isLoggedIn()) {
                        logActivity($_SESSION['user_id'], 'TRACK_SHIPMENT_API', "Tracked API shipment: $tracking_number");
                    } else {
                        logActivity(0, 'TRACK_SHIPMENT_API_PUBLIC', "Public API tracking: $tracking_number");
                    }
                } else {
                    // Fall back to database if API fails
                    $shipment_details = searchShipmentInDatabase($tracking_number);
                }
            } else {
                // Use traditional database lookup for non-API tracking numbers
                $shipment_details = searchShipmentInDatabase($tracking_number);
            }
            
            // Final check if we found the shipment
            if ($shipment_details) {
                if (!$api_mode) {
                    $success = "Shipment found!";
                    $tracking_history = getTrackingHistory($tracking_number);
                    
                    // Log traditional tracking activity
                    if (isLoggedIn()) {
                        logActivity($_SESSION['user_id'], 'TRACK_SHIPMENT', "Tracked shipment: $tracking_number");
                    } else {
                        logActivity(0, 'TRACK_SHIPMENT_PUBLIC', "Public tracking: $tracking_number");
                    }
                }
            } else {
                $error = "No shipment found with tracking number: <strong>$tracking_number</strong>. Please check the number and try again.";
            }
        }
    } else {
        $error = "Please enter a tracking number.";
    }
}

/**
 * Search shipment in traditional database
 */
function searchShipmentInDatabase($tracking_number) {
    global $db;
    
    try {
        $query = "SELECT c.*, u.first_name as customer_first, u.last_name as customer_last, 
                 u2.first_name as staff_first, u2.last_name as staff_last,
                 b.branch_name, b.location as branch_location
                 FROM consignments c
                 LEFT JOIN users u ON c.user_id = u.user_id
                 LEFT JOIN users u2 ON c.assigned_staff_id = u2.user_id
                 LEFT JOIN branches b ON c.branch_id = b.branch_id
                 WHERE c.consignment_id = :tracking_number";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':tracking_number', $tracking_number);
        $stmt->execute();
        
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Database tracking error: " . $e->getMessage());
        return null;
    }
}

/**
 * 🎯 NEW: Track shipment via API
 */
function trackShipmentViaAPI($tracking_number) {
    $api_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/api/tracking/" . $tracking_number;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer GLEX_PUBLIC_2024',
            'Content-Type: application/json',
            'User-Agent: GlobalExpress-Web/1.0'
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FAILONERROR => true
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code === 200 && $response) {
        $result = json_decode($response, true);
        return $result;
    } else {
        error_log("API tracking error - HTTP: $http_code, Error: $curl_error");
        return ['success' => false, 'message' => 'API temporarily unavailable'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Shipment - GlobalExpress Logistics</title>
    <style>
        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8f9fa;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* ===== HEADER STYLES ===== */
     

        /* ===== TRACKING PAGE SPECIFIC STYLES ===== */
        .tracking-container {
            max-width: 1000px;
            margin: 100px auto 40px;
            padding: 20px;
        }

        .tracking-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .tracking-header h1 {
            color: #1a237e;
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #1a237e, #29559b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .tracking-header p {
            color: #666;
            font-size: 1.1rem;
        }

        .tracking-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(41, 85, 155, 0.1);
            margin-bottom: 30px;
            border: 1px solid #e3e8f0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1a237e;
        }

        .tracking-input-group {
            display: flex;
            gap: 10px;
        }

        .tracking-input {
            flex: 1;
            padding: 15px;
            border: 2px solid #e3e8f0;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: all 0.3s;
            background: #fafbfc;
        }

        .tracking-input:focus {
            outline: none;
            border-color: #29559b;
            box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1);
            background: white;
        }

        .btn-track {
            padding: 15px 30px;
            background: linear-gradient(135deg, #29559b, #1a237e);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .btn-track:hover {
            background: linear-gradient(135deg, #1a237e, #29559b);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(41, 85, 155, 0.3);
        }

        /* ===== SHIPMENT DETAILS STYLES ===== */
        .shipment-details {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(41, 85, 155, 0.1);
            margin-bottom: 30px;
            border: 1px solid #e3e8f0;
            display: <?php echo $shipment_details ? 'block' : 'none'; ?>;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .detail-item {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #29559b;
            transition: transform 0.2s;
        }

        .detail-item:hover {
            transform: translateY(-2px);
        }

        .detail-label {
            font-weight: 600;
            color: #5c6bc0;
            font-size: 0.9rem;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 1.1rem;
            color: #2c3e50;
            font-weight: 500;
            line-height: 1.4;
        }

        .status-banner {
            background: linear-gradient(135deg, #29559b, #5c6bc0);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(41, 85, 155, 0.2);
        }

        .current-status {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .status-progress {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 40px 0;
            padding: 0 20px;
        }

        .status-progress::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 50px;
            right: 50px;
            height: 4px;
            background: #e3e8f0;
            z-index: 1;
        }

        .progress-step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .step-icon {
            width: 40px;
            height: 40px;
            background: #e3e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            font-size: 0.9rem;
            transition: all 0.3s;
            border: 3px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .step-active .step-icon {
            background: #29559b;
            color: white;
            transform: scale(1.1);
        }

        .step-completed .step-icon {
            background: #28a745;
            color: white;
        }

        .step-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            font-weight: 500;
        }

        .step-active .step-label {
            color: #29559b;
            font-weight: 600;
        }

        .step-completed .step-label {
            color: #28a745;
        }

        /* ===== TRACKING HISTORY STYLES ===== */
        .tracking-history {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(41, 85, 155, 0.1);
            margin-bottom: 30px;
            border: 1px solid #e3e8f0;
        }

        .history-timeline {
            position: relative;
            padding-left: 30px;
        }

        .history-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, #29559b, #5c6bc0);
            border-radius: 3px;
        }

        .history-item {
            position: relative;
            margin-bottom: 25px;
            padding: 20px;
            background: #fafbfc;
            border-radius: 10px;
            border-left: 4px solid #5c6bc0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }

        .history-item:hover {
            transform: translateX(5px);
        }

        .history-item::before {
            content: '';
            position: absolute;
            left: -28px;
            top: 24px;
            width: 16px;
            height: 16px;
            background: #29559b;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .history-status {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 1.1rem;
        }

        .history-meta {
            display: flex;
            justify-content: space-between;
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        .history-location {
            font-style: italic;
            color: #5c6bc0;
        }

        /* ===== HELP SECTION STYLES ===== */
        .help-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .help-card {
            padding: 25px;
            border-radius: 10px;
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            border: 1px solid #e3e8f0;
            transition: transform 0.2s;
        }

        .help-card:hover {
            transform: translateY(-3px);
        }

        .help-card h4 {
            color: #29559b;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        /* ===== ALERT STYLES ===== */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-color: #dc3545;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #28a745;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .tracking-container {
                margin: 120px auto 20px;
                padding: 10px;
            }

            .tracking-header h1 {
                font-size: 2rem;
            }

            .tracking-input-group {
                flex-direction: column;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .status-progress {
                flex-direction: column;
                gap: 25px;
                padding: 0;
            }

            .status-progress::before {
                display: none;
            }

            .progress-step {
                text-align: left;
                display: flex;
                align-items: center;
                gap: 15px;
            }

            .step-icon {
                margin: 0;
                flex-shrink: 0;
            }

            .history-meta {
                flex-direction: column;
                gap: 5px;
            }

            .nav-links {
                display: none;
            }

            .auth-buttons {
                display: none;
            }
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease;
        }

        /* ===== PRINT STYLES ===== */
        @media print {
            header, .tracking-form, .btn-track {
                display: none;
            }
            
            .shipment-details, .tracking-history {
                box-shadow: none;
                border: 2px solid #333;
            }
            
            .status-banner {
                background: #333 !important;
                color: white !important;
            }
        }

        /* ===== AMERICAN THEME ENHANCEMENTS ===== */
        .usa-flag {
            display: inline-block;
            width: 20px;
            height: 12px;
            background: linear-gradient(90deg, 
                #b22234 0%, #b22234 40%, 
                #ffffff 40%, #ffffff 44%, 
                #3c3b6e 44%, #3c3b6e 48%, 
                #ffffff 48%, #ffffff 100%);
            margin-right: 8px;
            vertical-align: middle;
            border: 1px solid #ddd;
        }
        
        
        



        /* ===== NEW API-SPECIFIC STYLES ===== */
        .api-badge {
            display: inline-block;
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            margin-left: 8px;
            vertical-align: middle;
        }

        .network-indicator {
            background: linear-gradient(135deg, #17a2b8, #6f42c1);
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            font-weight: 500;
        }

        .api-feature {
            border-left: 4px solid #28a745;
            background: #f8fff9;
        }

        .real-time-indicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #e8f5e8;
            color: #2d5016;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            margin-left: 10px;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include ("header.php");?>

    <div class="tracking-container">
        <!-- Page Header -->
        <div class="tracking-header">
            <h1><span class="usa-flag"></span>Track Your Shipment</h1>
            <p>Enter your tracking number to get real-time updates on your consignment</p>
            <?php if ($api_mode): ?>
                <div class="network-indicator">
                    🌐 Connected to GlobalExpress Network - Real-time Tracking Active
                </div>
            <?php endif; ?>
        </div>

        <!-- Tracking Form -->
        <div class="tracking-form fade-in">
            <form method="POST" id="trackingForm">
                <div class="form-group">
                    <label for="tracking_number">Tracking Number</label>
                    <div class="tracking-input-group">
                        <input type="text" 
                               id="tracking_number" 
                               name="tracking_number" 
                               class="tracking-input" 
                               placeholder="Enter tracking number (e.g., USNY123456 or LOCAL123)" 
                               value="<?php echo htmlspecialchars($tracking_number); ?>"
                               maxlength="15"
                               required>
                        <button type="submit" class="btn-track">
                            <span style="display: inline-flex; align-items: center; gap: 5px;">
                                🔍 Track Shipment
                            </span>
                        </button>
                    </div>
                    <small style="color: #7f8c8d; margin-top: 5px; display: block;">
                        💡 <strong>Tip:</strong> Your tracking number was provided in your confirmation email and receipt
                        <?php if (preg_match('/^US[A-Z]{2}\d{6,8}$/', $tracking_number)): ?>
                            <span class="real-time-indicator">
                                <span class="pulse">●</span> Real-time API Tracking
                            </span>
                        <?php endif; ?>
                    </small>
                </div>
            </form>
        </div>

        <!-- Error/Success Messages -->
        <?php if ($error): ?>
            <div class="alert alert-error fade-in">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success fade-in">
                ✅ <?php echo $success; ?>
                <?php if ($api_mode): ?>
                    <span class="api-badge">API</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Shipment Details -->
        <?php if ($shipment_details): ?>
        <div class="shipment-details fade-in" id="shipmentDetails">
            <!-- Status Banner -->
            <div class="status-banner <?php echo $api_mode ? 'api-feature' : ''; ?>">
                <div class="current-status">
                    Current Status: 
                    <?php 
                    if ($api_mode) {
                        // API response has different structure
                        echo getStatusBadge($shipment_details['status']);
                    } else {
                        // Traditional database response
                        echo getStatusBadge($shipment_details['status']);
                    }
                    ?>
                    <?php if ($api_mode): ?>
                        <span class="api-badge">LIVE</span>
                    <?php endif; ?>
                </div>
                <p>Tracking Number: <strong><?php echo $tracking_number; ?></strong></p>
                <?php if (($api_mode ? $shipment_details['status'] : $shipment_details['status']) === 'In Transit'): ?>
                    <p style="margin-top: 10px; opacity: 0.9;">
                        🕒 Last updated: 
                        <?php 
                        if ($api_mode && !empty($tracking_history)) {
                            echo formatDate($tracking_history[0]['timestamp']);
                        } elseif (!$api_mode && !empty($tracking_history)) {
                            echo formatDate($tracking_history[0]['created_at']);
                        } else {
                            echo 'Recently';
                        }
                        ?>
                        <?php if ($api_mode): ?>
                            <span style="margin-left: 10px;" class="real-time-indicator">
                                <span class="pulse">●</span> Live Updates
                            </span>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Progress Tracker -->
            <div class="status-progress">
                <?php
                $statuses = ['Pending', 'Assigned', 'Picked Up', 'In Transit', 'Customs', 'Arrived at Destination', 'Out for Delivery', 'Delivered'];
                $current_status = $api_mode ? $shipment_details['status'] : $shipment_details['status'];
                $current_index = array_search($current_status, $statuses);
                $current_index = $current_index !== false ? $current_index : 0;
                
                foreach ($statuses as $index => $status) {
                    $step_class = '';
                    if ($index < $current_index) {
                        $step_class = 'step-completed';
                    } elseif ($index == $current_index) {
                        $step_class = 'step-active';
                    }
                    
                    echo '<div class="progress-step ' . $step_class . '">';
                    echo '<div class="step-icon">' . ($index + 1) . '</div>';
                    echo '<div class="step-label">' . $status . '</div>';
                    echo '</div>';
                }
                ?>
            </div>

            <!-- Shipment Information Grid -->
            <div class="details-grid">
                <!-- Sender Information -->
                <div class="detail-item <?php echo $api_mode ? 'api-feature' : ''; ?>">
                    <div class="detail-label">Sender Information</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            // API data structure
                            echo '🔒 ' . htmlspecialchars($shipment_details['receiver']['name'] ?? 'Protected');
                        } else {
                            // Traditional data structure
                            if (isLoggedIn() && ($_SESSION['user_id'] == $shipment_details['user_id'] || hasRole('admin') || hasRole('staff'))) {
                                echo htmlspecialchars($shipment_details['customer_first'] . ' ' . $shipment_details['customer_last']);
                            } else {
                                echo '🔒 Protected';
                            }
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Receiver Information -->
                <div class="detail-item">
                    <div class="detail-label">Receiver Information</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            echo htmlspecialchars($shipment_details['receiver']['name'] ?? 'N/A');
                            if (isset($shipment_details['receiver']['phone'])) {
                                echo '<div style="font-size: 0.9rem; color: #7f8c8d;">📞 ' . htmlspecialchars($shipment_details['receiver']['phone']) . '</div>';
                            }
                        } else {
                            echo htmlspecialchars($shipment_details['receiver_name']);
                            echo '<div style="font-size: 0.9rem; color: #7f8c8d;">📞 ' . htmlspecialchars($shipment_details['receiver_phone']) . '</div>';
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Route Information -->
                <div class="detail-item">
                    <div class="detail-label">Route</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            echo '📍 ' . htmlspecialchars($shipment_details['route']['from'] ?? 'N/A');
                            echo '<br>→<br>';
                            echo '📍 ' . htmlspecialchars($shipment_details['route']['to'] ?? 'N/A');
                        } else {
                            echo '📍 ' . htmlspecialchars($shipment_details['pickup_address']);
                            echo '<br>→<br>';
                            echo '📍 ' . htmlspecialchars($shipment_details['delivery_address']);
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Package Details -->
                <div class="detail-item">
                    <div class="detail-label">Shipment Details</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            echo '📦 ' . htmlspecialchars($shipment_details['package_details']['description'] ?? 'N/A');
                            echo '<br>⚖️ Weight: ' . ($shipment_details['package_details']['weight'] ?? 'N/A') . ' lbs';
                            echo '<br>🚚 Service: ' . ($shipment_details['package_details']['service_type'] ?? 'Standard');
                            if (isset($shipment_details['price'])) {
                                echo '<br>💰 Price: $' . number_format($shipment_details['price'], 2);
                            }
                        } else {
                            echo '📦 ' . htmlspecialchars($shipment_details['description']);
                            echo '<br>⚖️ Weight: ' . $shipment_details['weight'] . ' lbs';
                            if (isLoggedIn() && ($_SESSION['user_id'] == $shipment_details['user_id'] || hasRole('admin') || hasRole('staff'))) {
                                echo '<br>💰 Price: $' . number_format($shipment_details['price'], 2);
                            }
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Current Location -->
                <div class="detail-item <?php echo $api_mode ? 'api-feature' : ''; ?>">
                    <div class="detail-label">Current Location</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            echo '📍 ' . htmlspecialchars($shipment_details['current_location'] ?? 'In transit');
                            if (isset($shipment_details['estimated_delivery'])) {
                                echo '<br>📅 Est. Delivery: ' . htmlspecialchars($shipment_details['estimated_delivery']);
                            }
                        } else {
                            if (!empty($tracking_history)) {
                                echo '📍 ' . htmlspecialchars($tracking_history[0]['location'] ?? 'In transit');
                            } else {
                                echo '📍 Processing at facility';
                            }
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Service Information -->
                <div class="detail-item">
                    <div class="detail-label">Service Information</div>
                    <div class="detail-value">
                        <?php 
                        if ($api_mode) {
                            echo '🏢 GlobalExpress Network';
                            echo '<br>📅 Last Updated: ' . formatDate($shipment_details['last_updated'] ?? date('Y-m-d H:i:s'));
                        } else {
                            echo '🏢 ' . htmlspecialchars($shipment_details['branch_name'] ?? 'GlobalExpress');
                            echo '<br>📅 Created: ' . formatDate($shipment_details['created_at']);
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <button onclick="window.print()" class="btn-track" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    🖨️ Print Details
                </button>
                <button onclick="shareTracking()" class="btn-track" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                    📤 Share Tracking
                </button>
                <?php if (!$api_mode && isLoggedIn() && $_SESSION['user_id'] == $shipment_details['user_id']): ?>
                    <a href="customer/shipment-details.php?tracking=<?php echo $tracking_number; ?>" 
                       class="btn-track" style="background: linear-gradient(135deg, #fd7e14, #e83e8c); text-decoration: none;">
                       📋 View Full Details
                    </a>
                <?php endif; ?>
                <button onclick="contactSupport()" class="btn-track" style="background: linear-gradient(135deg, #dc3545, #fd7e14);">
                    📞 Contact Support
                </button>
            </div>
        </div>

        <!-- Tracking History -->
        <div class="tracking-history fade-in">
            <h3 style="color: #2c3e50; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <span>📋</span> Tracking History
                <?php if ($api_mode): ?>
                    <span class="api-badge">LIVE</span>
                <?php endif; ?>
            </h3>
            
            <?php if (!empty($tracking_history)): ?>
                <div class="history-timeline">
                    <?php foreach ($tracking_history as $history): ?>
                        <div class="history-item <?php echo $api_mode ? 'api-feature' : ''; ?>">
                            <div class="history-status">
                                <?php 
                                if ($api_mode) {
                                    echo getStatusBadge($history['status']);
                                } else {
                                    echo getStatusBadge($history['status']);
                                }
                                ?>
                            </div>
                            <?php if (!empty($history['remarks'])): ?>
                                <div style="margin: 8px 0; color: #2c3e50; font-style: italic;">"<?php echo htmlspecialchars($history['remarks']); ?>"</div>
                            <?php endif; ?>
                            <div class="history-meta">
                                <span class="history-location">
                                    <?php if (!empty($history['location'])): ?>
                                        📍 <?php echo htmlspecialchars($history['location']); ?>
                                    <?php endif; ?>
                                </span>
                                <span class="history-date">
                                    🕒 
                                    <?php 
                                    if ($api_mode) {
                                        echo formatDate($history['timestamp']);
                                    } else {
                                        echo formatDate($history['created_at']);
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                    <p>No tracking history available yet. Updates will appear here as your shipment moves through our network.</p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Help Section -->
        <?php if (!$shipment_details): ?>
        <div class="tracking-form" style="margin-top: 40px;">
            <h3 style="color: #2c3e50; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <span>💡</span> Need Help Tracking Your Shipment?
            </h3>
            <div class="help-grid">
                <div class="help-card">
                    <h4>📧 Can't Find Your Tracking Number?</h4>
                    <p>Check your email inbox for the booking confirmation message from GlobalExpress Logistics. The tracking number typically starts with "US" followed by letters and numbers.</p>
                </div>
                <div class="help-card">
                    <h4>🌐 API vs Traditional Tracking</h4>
                    <p><strong>API Tracking (USNY123456):</strong> Real-time updates from our global network<br>
                    <strong>Traditional Tracking:</strong> Standard domestic shipment tracking</p>
                </div>
                <div class="help-card">
                    <h4>📞 Need Immediate Assistance?</h4>
                    <p>Contact our US-based support team:<br>
                    <strong>1-800-GLOBAL-X (1-800-456-2259)</strong><br>
                    <strong>support@globalexpress.com</strong><br>
                    Available 24/7</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php include ("footer.php");?>

    <script>
        // Auto-focus on tracking input
        document.getElementById('tracking_number').focus();

        // Real-time tracking number validation (supports both formats)
        document.getElementById('tracking_number').addEventListener('input', function(e) {
            const value = e.target.value.toUpperCase();
            // Allow both formats: US format (USNY123456) and traditional format
            e.target.value = value.replace(/[^A-Z0-9]/g, '');
        });

        // Enter key support
        document.getElementById('tracking_number').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('trackingForm').submit();
            }
        });

        // Share tracking functionality
        function shareTracking() {
            const trackingNumber = '<?php echo $tracking_number; ?>';
            const shareUrl = window.location.href.split('?')[0] + '?tracking=' + trackingNumber;
            const shareText = `Track my GlobalExpress Logistics shipment: ${trackingNumber}`;

            if (navigator.share) {
                navigator.share({
                    title: 'GlobalExpress Tracking',
                    text: shareText,
                    url: shareUrl
                });
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(shareUrl).then(function() {
                    alert('Tracking link copied to clipboard!');
                });
            } else {
                // Fallback
                prompt('Copy this tracking link:', shareUrl);
            }
        }

        // Contact support function
        function contactSupport() {
            const phone = '1-800-456-2259';
            const email = 'support@globalexpress.com';
            
            if (confirm(`Contact GlobalExpress Support?\nPhone: ${phone}\nEmail: ${email}\n\nClick OK to call, or Cancel to email.`)) {
                window.location.href = 'tel:' + phone.replace(/-/g, '');
            } else {
                window.location.href = 'mailto:' + email;
            }
        }

        // Auto-refresh tracking every 30 seconds if shipment is in transit (for API mode)
        <?php if ($shipment_details && $api_mode && in_array($shipment_details['status'], ['Pending', 'Assigned', 'Picked Up', 'In Transit', 'Customs', 'Out for Delivery'])): ?>
        setInterval(function() {
            // Auto-refresh for API shipments
            fetch('<?php echo $_SERVER['PHP_SELF']; ?>?tracking=<?php echo $tracking_number; ?>')
                .then(response => response.text())
                .then(html => {
                    console.log('API Tracking auto-refreshed at: ' + new Date().toLocaleTimeString());
                    // You could implement partial page updates here
                })
                .catch(error => console.error('Auto-refresh error:', error));
        }, 30000); // 30 seconds
        
        // Show auto-refresh indicator for API
        const refreshIndicator = document.createElement('div');
        refreshIndicator.innerHTML = '<div style="text-align: center; color: #28a745; font-size: 0.9rem; margin: 10px 0;">🔄 Auto-refreshing every 30 seconds (Live API)</div>';
        document.querySelector('.status-banner').appendChild(refreshIndicator);
        <?php endif; ?>

        // Smooth scrolling to results
        <?php if ($shipment_details): ?>
        setTimeout(() => {
            document.getElementById('shipmentDetails').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }, 100);
        <?php endif; ?>

        // Add loading state to track button
        document.getElementById('trackingForm').addEventListener('submit', function() {
            const button = this.querySelector('.btn-track');
            const originalText = button.innerHTML;
            
            // Check if this looks like an API tracking number
            const trackingInput = document.getElementById('tracking_number').value;
            const isApiFormat = /^US[A-Z]{2}\d{6,8}$/.test(trackingInput);
            
            if (isApiFormat) {
                button.innerHTML = '<span style="display: inline-flex; align-items: center; gap: 5px;">🌐 Connecting to API...</span>';
            } else {
                button.innerHTML = '<span style="display: inline-flex; align-items: center; gap: 5px;">⏳ Searching...</span>';
            }
            
            button.disabled = true;
            
            // Re-enable button after 5 seconds (in case of error)
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 5000);
        });

        // Real-time format indicator
        document.getElementById('tracking_number').addEventListener('input', function(e) {
            const value = e.target.value;
            const formatIndicator = document.querySelector('.real-time-indicator');
            
            if (/^US[A-Z]{2}\d{6,8}$/.test(value)) {
                if (!formatIndicator) {
                    const small = document.querySelector('small');
                    const indicator = document.createElement('span');
                    indicator.className = 'real-time-indicator';
                    indicator.innerHTML = '<span class="pulse">●</span> Real-time API Tracking';
                    small.appendChild(indicator);
                }
            } else {
                if (formatIndicator) {
                    formatIndicator.remove();
                }
            }
        });

    </script>
</body>
</html>