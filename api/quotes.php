<?php
require_once 'config.php';

/**
 * Quotes API Endpoints
 * POST /api/quotes/calculate - Calculate shipping quote
 * GET /api/quotes/services - Get available services and pricing
 */

try {
    if ($endpoint === '/quotes/calculate' && $method === 'POST') {
        // Validate required fields
        $required_fields = ['origin', 'destination', 'weight'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                APIResponse::error("Missing required field: $field", 400);
            }
        }
        
        $origin = sanitizeInput($data['origin']);
        $destination = sanitizeInput($data['destination']);
        $weight = floatval($data['weight']);
        $service_type = sanitizeInput($data['service_type'] ?? 'standard');
        $insurance = floatval($data['insurance'] ?? 0);
        $signature_required = boolval($data['signature_required'] ?? false);
        
        // Validate weight
        if ($weight <= 0) {
            APIResponse::error('Weight must be greater than 0', 400);
        }
        
        // Calculate base price
        $base_prices = [
            'standard' => ['base' => 25, 'rate' => 2.5, 'days' => '5-7'],
            'express' => ['base' => 45, 'rate' => 4.5, 'days' => '2-3'],
            'priority' => ['base' => 75, 'rate' => 7.5, 'days' => '1']
        ];
        
        if (!isset($base_prices[$service_type])) {
            APIResponse::error('Invalid service type', 400);
        }
        
        $service_info = $base_prices[$service_type];
        
        // Calculate distance multiplier (simplified)
        $is_international = self::isInternationalRoute($origin, $destination);
        $distance_multiplier = $is_international ? 2.5 : 1;
        
        // Calculate costs
        $base_cost = $service_info['base'];
        $weight_cost = $weight * $service_info['rate'];
        $insurance_cost = $insurance * 0.02; // $2 per $100
        $signature_cost = $signature_required ? 5.00 : 0;
        
        $subtotal = ($base_cost + $weight_cost) * $distance_multiplier;
        $total = $subtotal + $insurance_cost + $signature_cost;
        
        // Prepare response
        $quote_data = [
            'quote_id' => 'Q' . uniqid(),
            'breakdown' => [
                'base_rate' => [
                    'amount' => round($base_cost * $distance_multiplier, 2),
                    'description' => 'Base shipping rate'
                ],
                'weight_charge' => [
                    'amount' => round($weight_cost * $distance_multiplier, 2),
                    'description' => "Weight charge ({$weight} lbs)"
                ],
                'insurance' => [
                    'amount' => round($insurance_cost, 2),
                    'description' => $insurance > 0 ? "Insurance ($$insurance coverage)" : 'No insurance'
                ],
                'signature_service' => [
                    'amount' => round($signature_cost, 2),
                    'description' => $signature_required ? 'Signature required' : 'No signature required'
                ]
            ],
            'total' => round($total, 2),
            'currency' => 'USD',
            'estimated_delivery' => $service_info['days'] . ' business days',
            'service_type' => $service_type,
            'valid_until' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'route_type' => $is_international ? 'international' : 'domestic'
        ];
        
        logAPIRequest($endpoint, $method, $auth['type'], 200);
        APIResponse::send($quote_data, 200, 'Quote calculated successfully');
    }
    
    if ($endpoint === '/quotes/services' && $method === 'GET') {
        $services = [
            'standard' => [
                'name' => 'Standard Shipping',
                'description' => 'Economical shipping for non-urgent deliveries',
                'delivery_time' => '5-7 business days',
                'base_price' => 25,
                'price_per_lb' => 2.5,
                'features' => ['Tracking', 'Email notifications', '$100 included insurance']
            ],
            'express' => [
                'name' => 'Express Shipping',
                'description' => 'Faster delivery for time-sensitive packages',
                'delivery_time' => '2-3 business days',
                'base_price' => 45,
                'price_per_lb' => 4.5,
                'features' => ['Priority handling', 'Real-time tracking', '$500 included insurance', 'SMS notifications']
            ],
            'priority' => [
                'name' => 'Priority Shipping',
                'description' => 'Fastest delivery for urgent shipments',
                'delivery_time' => '1 business day',
                'base_price' => 75,
                'price_per_lb' => 7.5,
                'features' => ['Highest priority', 'Guaranteed delivery', '$1000 included insurance', '24/7 support']
            ]
        ];
        
        $additional_services = [
            'insurance' => [
                'name' => 'Additional Insurance',
                'description' => 'Extra protection for valuable items',
                'cost' => '$2.00 per $100 coverage'
            ],
            'signature' => [
                'name' => 'Signature Required',
                'description' => 'Recipient must sign for delivery',
                'cost' => '$5.00 per shipment'
            ],
            'saturday' => [
                'name' => 'Saturday Delivery',
                'description' => 'Delivery on Saturday',
                'cost' => '$15.00 per shipment'
            ]
        ];
        
        $response_data = [
            'services' => $services,
            'additional_services' => $additional_services,
            'currency' => 'USD',
            'last_updated' => date('Y-m-d H:i:s')
        ];
        
        logAPIRequest($endpoint, $method, $auth['type'], 200);
        APIResponse::send($response_data, 200, 'Services retrieved successfully');
    }
    
    APIResponse::error('Endpoint not found', 404);
    
} catch (Exception $e) {
    error_log("Quotes API Error: " . $e->getMessage());
    APIResponse::error('Internal server error', 500);
}

// Helper function to determine if route is international
function isInternationalRoute($origin, $destination) {
    $us_locations = ['new-york', 'los-angeles', 'chicago', 'houston', 'miami'];
    $international_locations = ['london', 'tokyo', 'paris', 'dubai'];
    
    $origin_is_us = in_array($origin, $us_locations);
    $dest_is_us = in_array($destination, $us_locations);
    
    return !($origin_is_us && $dest_is_us);
}
?>