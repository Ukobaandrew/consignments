<?php
require_once 'config.php';

try {
    $endpoint_parts = explode('/', trim($endpoint, '/'));
    
    if (count($endpoint_parts) >= 2 && $endpoint_parts[0] === 'tracking') {
        $tracking_number = $endpoint_parts[1];
        
        if ($method === 'GET') {
            // Support multiple tracking number formats
            $is_api_format = preg_match('/^US[A-Z]{2}\d{6,8}$/', $tracking_number);
            $is_local_format = preg_match('/^LOCAL\d{7}$/', $tracking_number);
            $is_legacy_format = preg_match('/^US-[A-F0-9]{10,12}$/', $tracking_number);
            
            if (!$is_api_format && !$is_local_format && !$is_legacy_format) {
                APIResponse::error('Invalid tracking number format', 400);
            }
            
            // Search in both fields
            $query = "SELECT c.*, u.first_name as customer_first, u.last_name as customer_last,
                             b.branch_name, b.location as branch_location,
                             CASE 
                                 WHEN c.tracking_no LIKE 'USNY%' THEN 'international'
                                 WHEN c.tracking_no LIKE 'LOCAL%' THEN 'domestic'
                                 ELSE 'legacy'
                             END as route_type
                      FROM consignments c
                      LEFT JOIN users u ON c.user_id = u.user_id
                      LEFT JOIN branches b ON c.branch_id = b.branch_id
                      WHERE c.consignment_id = :tracking_number 
                         OR c.tracking_no = :tracking_number";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':tracking_number', $tracking_number);
            $stmt->execute();
            
            $shipment = $stmt->fetch();
            
            if (!$shipment) {
                APIResponse::error('Tracking number not found', 404);
            }
            
            // 🎯 ENHANCED: Handle "Pending" status specifically
            $current_status = $shipment['status'];
            $history_tracking_number = $shipment['consignment_id'];
            
            // Get tracking history
            $history_query = "SELECT * FROM tracking_history 
                             WHERE consignment_id = :tracking_number 
                             ORDER BY created_at DESC";
            $history_stmt = $db->prepare($history_query);
            $history_stmt->bindParam(':tracking_number', $history_tracking_number);
            $history_stmt->execute();
            $tracking_history = $history_stmt->fetchAll();
            
            // 🎯 FIX: If no tracking history exists for "Pending" status, create a default entry
            if (empty($tracking_history) && $current_status === 'Pending') {
                $tracking_history = [[
                    'status' => 'Pending',
                    'location' => 'Booking Received',
                    'remarks' => 'Shipment booked and awaiting processing',
                    'created_at' => $shipment['created_at']
                ]];
            }
            
            // Calculate estimated delivery
            $estimated_delivery = calculateEstimatedDelivery(
                $shipment['created_at'], 
                $shipment['service_type'],
                $shipment['route_type'] ?? 'domestic'
            );
            
            // 🎯 ENHANCED: Provide better messages for "Pending" status
            $status_details = getStatusDetails($current_status, $shipment['payment_status']);
            
            // Prepare response data
            $response_data = [
                'tracking_number' => $shipment['tracking_no'],
                'consignment_id' => $shipment['consignment_id'],
                'status' => $current_status,
                'status_details' => $status_details,
                'current_location' => $tracking_history[0]['location'] ?? 'Processing Facility',
                'estimated_delivery' => $estimated_delivery,
                'route' => [
                    'from' => $shipment['pickup_address'],
                    'to' => $shipment['delivery_address'],
                    'type' => $shipment['route_type'] ?? 'domestic'
                ],
                'receiver' => [
                    'name' => $shipment['receiver_name'],
                    'phone' => $shipment['receiver_phone']
                ],
                'package_details' => [
                    'description' => $shipment['description'],
                    'weight' => floatval($shipment['weight']),
                    'service_type' => $shipment['service_type'],
                    'price' => floatval($shipment['price']),
                    'insurance_amount' => floatval($shipment['insurance_amount']),
                    'signature_required' => (bool)$shipment['signature_required']
                ],
                'tracking_history' => array_map(function($history) {
                    return [
                        'status' => $history['status'],
                        'location' => $history['location'],
                        'remarks' => $history['remarks'],
                        'timestamp' => $history['created_at'],
                        'latitude' => $history['latitude'] ?? null,
                        'longitude' => $history['longitude'] ?? null
                    ];
                }, $tracking_history),
                'last_updated' => $shipment['updated_at'],
                'is_api_shipment' => (bool)$shipment['is_api_shipment'],
                'payment_status' => $shipment['payment_status'],
                'next_expected_update' => getNextExpectedUpdate($current_status)
            ];
            
            logAPIRequest($endpoint, $method, $auth['type'], 200);
            APIResponse::send($response_data, 200, 'Tracking information retrieved successfully');
        }
    }
    
    // ... rest of the code for history endpoint
    
} catch (PDOException $e) {
    error_log("Tracking API Error: " . $e->getMessage());
    APIResponse::error('Database error occurred', 500);
} catch (Exception $e) {
    error_log("Tracking API Error: " . $e->getMessage());
    APIResponse::error('Internal server error', 500);
}

/**
 * Get detailed status information
 */
function getStatusDetails($status, $payment_status) {
    $details = [
        'message' => '',
        'icon' => '📦',
        'color' => 'blue'
    ];
    
    switch ($status) {
        case 'Pending':
            $details['message'] = 'Your shipment has been booked and is awaiting processing';
            $details['icon'] = '⏳';
            $details['color'] = 'orange';
            if ($payment_status !== 'Paid') {
                $details['message'] .= '. Payment status: ' . $payment_status;
            }
            break;
            
        case 'Assigned':
            $details['message'] = 'Your shipment has been assigned to a delivery agent';
            $details['icon'] = '👤';
            $details['color'] = 'blue';
            break;
            
        case 'Picked Up':
            $details['message'] = 'Package has been collected from the sender';
            $details['icon'] = '🚚';
            $details['color'] = 'green';
            break;
            
        case 'In Transit':
            $details['message'] = 'Your package is on the way to its destination';
            $details['icon'] = '✈️';
            $details['color'] = 'purple';
            break;
            
        case 'Delivered':
            $details['message'] = 'Package has been successfully delivered';
            $details['icon'] = '✅';
            $details['color'] = 'green';
            break;
            
        default:
            $details['message'] = 'Your shipment is being processed';
            $details['icon'] = '📦';
            $details['color'] = 'blue';
    }
    
    return $details;
}

/**
 * Get next expected update time based on current status
 */
function getNextExpectedUpdate($current_status) {
    $updates = [
        'Pending' => 'Within 24 hours',
        'Assigned' => 'Within 12 hours', 
        'Picked Up' => 'Within 6 hours',
        'In Transit' => 'Within 4 hours',
        'Out for Delivery' => 'Within 2 hours',
        'Customs' => 'Within 48 hours',
        'default' => 'Within 24 hours'
    ];
    
    return $updates[$current_status] ?? $updates['default'];
}

// ... keep the existing calculateEstimatedDelivery function

/**
 * Calculate estimated delivery date based on service type and creation date
 */
function calculateEstimatedDelivery($created_at, $service_type, $route_type = 'domestic') {
    $base_date = new DateTime($created_at);
    
    // Add business days based on service type and route
    switch ($service_type) {
        case 'express':
            $days_to_add = ($route_type === 'international') ? 3 : 2;
            break;
        case 'priority':
            $days_to_add = ($route_type === 'international') ? 2 : 1;
            break;
        case 'standard':
        default:
            $days_to_add = ($route_type === 'international') ? 7 : 5;
            break;
    }
    
    // Add business days (skip weekends)
    $added_days = 0;
    while ($added_days < $days_to_add) {
        $base_date->modify('+1 day');
        // Check if it's a weekend (Saturday = 6, Sunday = 0)
        $day_of_week = $base_date->format('w');
        if ($day_of_week != 0 && $day_of_week != 6) {
            $added_days++;
        }
    }
    
    return $base_date->format('Y-m-d');
}
?>