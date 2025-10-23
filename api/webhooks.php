<?php
require_once 'config.php';

/**
 * Webhooks API Endpoints
 * POST /api/webhooks/tracking - Receive tracking updates from carriers
 * GET /api/webhooks - List registered webhooks
 * POST /api/webhooks - Register new webhook
 * DELETE /api/webhooks/{id} - Delete webhook
 */

try {
    if ($endpoint === '/webhooks/tracking' && $method === 'POST') {
        // Verify webhook signature (simplified - implement proper verification)
        $signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
        $expected_signature = hash_hmac('sha256', file_get_contents('php://input'), 'WEBHOOK_SECRET_KEY');
        
        if (!hash_equals($expected_signature, $signature)) {
            APIResponse::error('Invalid webhook signature', 401);
        }
        
        $webhook_data = $data;
        
        // Validate webhook data
        $required_fields = ['tracking_number', 'status', 'timestamp'];
        foreach ($required_fields as $field) {
            if (empty($webhook_data[$field])) {
                APIResponse::error("Missing required field: $field", 400);
            }
        }
        
        $tracking_number = sanitizeInput($webhook_data['tracking_number']);
        $status = sanitizeInput($webhook_data['status']);
        $location = sanitizeInput($webhook_data['location'] ?? '');
        $remarks = sanitizeInput($webhook_data['remarks'] ?? '');
        $timestamp = sanitizeInput($webhook_data['timestamp']);
        
        // Update shipment status
        $update_query = "UPDATE consignments SET status = :status, updated_at = NOW() 
                        WHERE consignment_id = :tracking_number";
        
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':tracking_number', $tracking_number);
        $stmt->execute();
        
        // Add to tracking history
        $history_query = "INSERT INTO tracking_history (consignment_id, status, location, remarks, created_at) 
                         VALUES (:consignment_id, :status, :location, :remarks, :created_at)";
        
        $history_stmt = $db->prepare($history_query);
        $history_stmt->bindParam(':consignment_id', $tracking_number);
        $history_stmt->bindParam(':status', $status);
        $history_stmt->bindParam(':location', $location);
        $history_stmt->bindParam(':remarks', $remarks);
        $history_stmt->bindParam(':created_at', $timestamp);
        $history_stmt->execute();
        
        // Notify registered webhooks about the update
        self::notifyWebhookSubscribers($tracking_number, $status, $location, $remarks);
        
        $response_data = [
            'tracking_number' => $tracking_number,
            'status' => $status,
            'updated' => true,
            'webhook_id' => uniqid()
        ];
        
        logAPIRequest($endpoint, $method, 'webhook', 200);
        APIResponse::send($response_data, 200, 'Tracking update processed successfully');
    }
    
    elseif ($endpoint === '/webhooks' && $method === 'GET') {
        // List registered webhooks
        $query = "SELECT * FROM webhooks WHERE status = 'active' ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $webhooks = $stmt->fetchAll();
        
        $response_data = array_map(function($webhook) {
            return [
                'id' => $webhook['id'],
                'url' => $webhook['webhook_url'],
                'events' => json_decode($webhook['events'], true),
                'status' => $webhook['status'],
                'created_at' => $webhook['created_at'],
                'last_triggered' => $webhook['last_triggered']
            ];
        }, $webhooks);
        
        logAPIRequest($endpoint, $method, $auth['type'], 200);
        APIResponse::send($response_data, 200, 'Webhooks retrieved successfully');
    }
    
    elseif ($endpoint === '/webhooks' && $method === 'POST') {
        // Register new webhook
        $required_fields = ['url', 'events'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                APIResponse::error("Missing required field: $field", 400);
            }
        }
        
        $url = filter_var($data['url'], FILTER_VALIDATE_URL);
        if (!$url) {
            APIResponse::error('Invalid webhook URL', 400);
        }
        
        $events = is_array($data['events']) ? $data['events'] : [$data['events']];
        $allowed_events = ['shipment_created', 'status_updated', 'out_for_delivery', 'delivered'];
        
        foreach ($events as $event) {
            if (!in_array($event, $allowed_events)) {
                APIResponse::error("Invalid event type: $event", 400);
            }
        }
        
        $secret = bin2hex(random_bytes(32));
        
        $query = "INSERT INTO webhooks (webhook_url, events, secret, status, created_at) 
                 VALUES (:url, :events, :secret, 'active', NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':url', $url);
        $stmt->bindParam(':events', json_encode($events));
        $stmt->bindParam(':secret', $secret);
        $stmt->execute();
        
        $webhook_id = $db->lastInsertId();
        
        $response_data = [
            'id' => $webhook_id,
            'url' => $url,
            'events' => $events,
            'secret' => $secret, // Only returned once
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        logAPIRequest($endpoint, $method, $auth['type'], 201);
        APIResponse::send($response_data, 201, 'Webhook registered successfully');
    }
    
    // Route: /api/webhooks/{id}
    elseif (count($endpoint_parts) === 2 && $endpoint_parts[0] === 'webhooks') {
        $webhook_id = intval($endpoint_parts[1]);
        
        if ($method === 'DELETE') {
            $query = "UPDATE webhooks SET status = 'inactive' WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $webhook_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $response_data = [
                    'id' => $webhook_id,
                    'status' => 'inactive',
                    'deleted_at' => date('Y-m-d H:i:s')
                ];
                
                logAPIRequest($endpoint, $method, $auth['type'], 200);
                APIResponse::send($response_data, 200, 'Webhook deleted successfully');
            } else {
                APIResponse::error('Webhook not found', 404);
            }
        }
    }
    
    APIResponse::error('Endpoint not found', 404);
    
} catch (Exception $e) {
    error_log("Webhooks API Error: " . $e->getMessage());
    APIResponse::error('Internal server error', 500);
}

// Helper function to notify webhook subscribers
function notifyWebhookSubscribers($tracking_number, $status, $location, $remarks) {
    global $db;
    
    $query = "SELECT * FROM webhooks WHERE status = 'active' AND JSON_CONTAINS(events, '\"status_updated\"')";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $webhooks = $stmt->fetchAll();
    
    $payload = [
        'event' => 'status_updated',
        'tracking_number' => $tracking_number,
        'status' => $status,
        'location' => $location,
        'remarks' => $remarks,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    foreach ($webhooks as $webhook) {
        self::sendWebhook($webhook, $payload);
    }
}

function sendWebhook($webhook, $payload) {
    $payload_json = json_encode($payload);
    $signature = hash_hmac('sha256', $payload_json, $webhook['secret']);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $webhook['webhook_url'],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload_json,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Webhook-Signature: ' . $signature,
            'User-Agent: GlobalExpress-Webhook/1.0'
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_RETURNTRANSFER => true
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Log webhook delivery attempt
    self::logWebhookDelivery($webhook['id'], $http_code, $response);
}

function logWebhookDelivery($webhook_id, $status_code, $response) {
    global $db;
    
    $query = "INSERT INTO webhook_deliveries (webhook_id, status_code, response, created_at) 
             VALUES (:webhook_id, :status_code, :response, NOW())";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':webhook_id', $webhook_id);
    $stmt->bindParam(':status_code', $status_code);
    $stmt->bindParam(':response', substr($response, 0, 1000)); // Limit response length
    $stmt->execute();
}
?>