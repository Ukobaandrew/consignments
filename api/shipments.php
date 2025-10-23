<?php
require_once 'config.php';

/**
 * Shipments API Endpoints
 * GET /api/shipments - List user's shipments (requires user auth)
 * POST /api/shipments - Create new shipment
 * GET /api/shipments/{tracking_number} - Get shipment details
 * PUT /api/shipments/{tracking_number} - Update shipment (limited fields)
 * DELETE /api/shipments/{tracking_number} - Cancel shipment
 */

try {
    $endpoint_parts = explode('/', trim($endpoint, '/'));
    
    // Route: /api/shipments
    if (count($endpoint_parts) === 1 && $endpoint_parts[0] === 'shipments') {
        
        if ($method === 'GET') {
            // Get user's shipments with pagination and filtering
            $page = max(1, intval($data['page'] ?? 1));
            $limit = min(50, max(1, intval($data['limit'] ?? 10)));
            $offset = ($page - 1) * $limit;
            $status = sanitizeInput($data['status'] ?? 'all');
            $search = sanitizeInput($data['search'] ?? '');
            
            // Build query
            $where_conditions = ["1=1"];
            $params = [];
            
            if ($status !== 'all') {
                $where_conditions[] = "c.status = :status";
                $params[':status'] = $status;
            }
            
            if (!empty($search)) {
                $where_conditions[] = "(c.consignment_id LIKE :search OR c.receiver_name LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            
            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM consignments c WHERE $where_clause";
            $count_stmt = $db->prepare($count_query);
            foreach ($params as $key => $value) {
                $count_stmt->bindValue($key, $value);
            }
            $count_stmt->execute();
            $total = $count_stmt->fetch()['total'];
            $total_pages = ceil($total / $limit);
            
            // Get shipments
            $query = "SELECT c.*, COUNT(th.history_id) as update_count 
                     FROM consignments c 
                     LEFT JOIN tracking_history th ON c.consignment_id = th.consignment_id 
                     WHERE $where_clause 
                     GROUP BY c.consignment_id 
                     ORDER BY c.created_at DESC 
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $shipments = $stmt->fetchAll();
            
            // Prepare response
            $response_data = [
                'shipments' => array_map(function($shipment) {
                    return [
                        'tracking_number' => $shipment['consignment_id'],
                        'status' => $shipment['status'],
                        'receiver' => [
                            'name' => $shipment['receiver_name'],
                            'phone' => $shipment['receiver_phone']
                        ],
                        'route' => [
                            'from' => $shipment['pickup_address'],
                            'to' => $shipment['delivery_address']
                        ],
                        'package' => [
                            'description' => $shipment['description'],
                            'weight' => floatval($shipment['weight']),
                            'service_type' => $shipment['service_type']
                        ],
                        'price' => floatval($shipment['price']),
                        'created_at' => $shipment['created_at'],
                        'updated_at' => $shipment['updated_at'],
                        'update_count' => intval($shipment['update_count'])
                    ];
                }, $shipments),
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $total_pages,
                    'total_items' => $total,
                    'items_per_page' => $limit
                ],
                'filters' => [
                    'status' => $status,
                    'search' => $search
                ]
            ];
            
            logAPIRequest($endpoint, $method, $auth['type'], 200);
            APIResponse::send($response_data, 200, 'Shipments retrieved successfully');
        }
        
        elseif ($method === 'POST') {
            // Create new shipment
            $required_fields = [
                'sender_name', 'sender_phone', 'sender_address',
                'receiver_name', 'receiver_phone', 'receiver_address',
                'description', 'weight'
            ];
            
            foreach ($required_fields as $field) {
                if (empty($data[$field])) {
                    APIResponse::error("Missing required field: $field", 400);
                }
            }
            
            // Validate data
            $weight = floatval($data['weight']);
            if ($weight <= 0) {
                APIResponse::error('Weight must be greater than 0', 400);
            }
            
            // Generate tracking number
            $tracking_number = generateTrackingNumber('US');
            
            // Calculate price
            $price = calculateShippingPrice(
                $weight,
                $data['sender_address'],
                $data['receiver_address'],
                $data['service_type'] ?? 'standard'
            );
            
            // Add additional costs
            if (!empty($data['insurance'])) {
                $insurance_cost = floatval($data['insurance']) * 0.02;
                $price += $insurance_cost;
            }
            
            if (!empty($data['signature_required'])) {
                $price += 5.00;
            }
            
            // Insert shipment
            $query = "INSERT INTO consignments (
                consignment_id, user_id, pickup_address, delivery_address, 
                receiver_name, receiver_phone, description, weight, price, 
                service_type, special_instructions, insurance_amount, signature_required
            ) VALUES (
                :consignment_id, :user_id, :pickup_address, :delivery_address,
                :receiver_name, :receiver_phone, :description, :weight, :price,
                :service_type, :special_instructions, :insurance_amount, :signature_required
            )";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':consignment_id', $tracking_number);
            $stmt->bindValue(':user_id', null); // No user association for API
            $stmt->bindParam(':pickup_address', $data['sender_address']);
            $stmt->bindParam(':delivery_address', $data['receiver_address']);
            $stmt->bindParam(':receiver_name', $data['receiver_name']);
            $stmt->bindParam(':receiver_phone', $data['receiver_phone']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':weight', $weight);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':service_type', $data['service_type'] ?? 'standard');
            $stmt->bindParam(':special_instructions', $data['special_instructions'] ?? '');
            $stmt->bindParam(':insurance_amount', $data['insurance'] ?? 0);
            $stmt->bindParam(':signature_required', $data['signature_required'] ?? 0);
            
            if ($stmt->execute()) {
                // Add to tracking history
                updateShipmentStatus($tracking_number, 'Pending', 'Booking Received', 'Shipment booked via API');
                
                $response_data = [
                    'tracking_number' => $tracking_number,
                    'status' => 'Pending',
                    'price' => floatval($price),
                    'estimated_delivery' => 'Calculating...',
                    'next_steps' => [
                        'Wait for pickup confirmation',
                        'Use tracking number to monitor progress',
                        'Contact support if needed'
                    ]
                ];
                
                logAPIRequest($endpoint, $method, $auth['type'], 201);
                APIResponse::send($response_data, 201, 'Shipment created successfully');
            } else {
                APIResponse::error('Failed to create shipment', 500);
            }
        }
    }
    
    // Route: /api/shipments/{tracking_number}
    elseif (count($endpoint_parts) === 2 && $endpoint_parts[0] === 'shipments') {
        $tracking_number = $endpoint_parts[1];
        
        if ($method === 'GET') {
            // Get shipment details
            $query = "SELECT c.*, b.branch_name 
                     FROM consignments c 
                     LEFT JOIN branches b ON c.branch_id = b.branch_id 
                     WHERE c.consignment_id = :tracking_number";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':tracking_number', $tracking_number);
            $stmt->execute();
            
            $shipment = $stmt->fetch();
            
            if (!$shipment) {
                APIResponse::error('Shipment not found', 404);
            }
            
            // Get tracking history
            $history_query = "SELECT * FROM tracking_history 
                             WHERE consignment_id = :tracking_number 
                             ORDER BY created_at DESC";
            $history_stmt = $db->prepare($history_query);
            $history_stmt->bindParam(':tracking_number', $tracking_number);
            $history_stmt->execute();
            $tracking_history = $history_stmt->fetchAll();
            
            $response_data = [
                'tracking_number' => $shipment['consignment_id'],
                'status' => $shipment['status'],
                'sender' => [
                    'address' => $shipment['pickup_address']
                ],
                'receiver' => [
                    'name' => $shipment['receiver_name'],
                    'phone' => $shipment['receiver_phone'],
                    'address' => $shipment['delivery_address']
                ],
                'package' => [
                    'description' => $shipment['description'],
                    'weight' => floatval($shipment['weight']),
                    'service_type' => $shipment['service_type'],
                    'special_instructions' => $shipment['special_instructions']
                ],
                'financial' => [
                    'price' => floatval($shipment['price']),
                    'insurance_amount' => floatval($shipment['insurance_amount']),
                    'signature_required' => boolval($shipment['signature_required'])
                ],
                'timeline' => [
                    'created_at' => $shipment['created_at'],
                    'updated_at' => $shipment['updated_at'],
                    'tracking_history' => array_map(function($history) {
                        return [
                            'status' => $history['status'],
                            'location' => $history['location'],
                            'remarks' => $history['remarks'],
                            'timestamp' => $history['created_at']
                        ];
                    }, $tracking_history)
                ]
            ];
            
            logAPIRequest($endpoint, $method, $auth['type'], 200);
            APIResponse::send($response_data, 200, 'Shipment details retrieved successfully');
        }
        
        elseif ($method === 'PUT') {
            // Update shipment (limited fields)
            $allowed_updates = ['special_instructions', 'receiver_phone'];
            $updates = array_intersect_key($data, array_flip($allowed_updates));
            
            if (empty($updates)) {
                APIResponse::error('No valid fields to update', 400);
            }
            
            $set_clause = [];
            $params = [':tracking_number' => $tracking_number];
            
            foreach ($updates as $field => $value) {
                $set_clause[] = "$field = :$field";
                $params[":$field"] = $value;
            }
            
            $query = "UPDATE consignments SET " . implode(', ', $set_clause) . ", updated_at = NOW() 
                     WHERE consignment_id = :tracking_number AND status = 'Pending'";
            
            $stmt = $db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                $response_data = [
                    'tracking_number' => $tracking_number,
                    'updated_fields' => array_keys($updates),
                    'message' => 'Shipment updated successfully'
                ];
                
                logAPIRequest($endpoint, $method, $auth['type'], 200);
                APIResponse::send($response_data, 200, 'Shipment updated successfully');
            } else {
                APIResponse::error('Shipment not found or cannot be updated', 404);
            }
        }
        
        elseif ($method === 'DELETE') {
            // Cancel shipment
            $query = "UPDATE consignments SET status = 'Cancelled', updated_at = NOW() 
                     WHERE consignment_id = :tracking_number AND status = 'Pending'";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':tracking_number', $tracking_number);
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                // Add to tracking history
                updateShipmentStatus($tracking_number, 'Cancelled', 'System', 'Shipment cancelled via API');
                
                $response_data = [
                    'tracking_number' => $tracking_number,
                    'status' => 'Cancelled',
                    'cancelled_at' => date('Y-m-d H:i:s')
                ];
                
                logAPIRequest($endpoint, $method, $auth['type'], 200);
                APIResponse::send($response_data, 200, 'Shipment cancelled successfully');
            } else {
                APIResponse::error('Shipment not found or cannot be cancelled', 404);
            }
        }
    }
    
    APIResponse::error('Endpoint not found', 404);
    
} catch (PDOException $e) {
    error_log("Shipments API Error: " . $e->getMessage());
    APIResponse::error('Database error occurred', 500);
} catch (Exception $e) {
    error_log("Shipments API Error: " . $e->getMessage());
    APIResponse::error('Internal server error', 500);
}
?>