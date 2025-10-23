<?php
require_once 'config.php';

/**
 * Main API Router
 * Routes requests to appropriate endpoint handlers
 */

try {
    $endpoint = getEndpoint();
    
    // Route based on endpoint
    switch (true) {
        case strpos($endpoint, '/tracking') === 0:
            require_once 'tracking.php';
            break;
            
        case strpos($endpoint, '/quotes') === 0:
            require_once 'quotes.php';
            break;
            
        case strpos($endpoint, '/shipments') === 0:
            require_once 'shipments.php';
            break;
            
        case strpos($endpoint, '/webhooks') === 0:
            require_once 'webhooks.php';
            break;
            
        case $endpoint === '/health':
            // Health check endpoint
            $health_data = [
                'status' => 'healthy',
                'timestamp' => date('Y-m-d H:i:s'),
                'version' => '1.0.0',
                'services' => [
                    'database' => 'connected',
                    'authentication' => 'working',
                    'rate_limiting' => 'active'
                ]
            ];
            APIResponse::send($health_data, 200, 'API is healthy');
            break;
            
        case $endpoint === '/':
            // API documentation endpoint
            $docs = [
                'api' => [
                    'name' => 'GlobalExpress Logistics API',
                    'version' => '1.0.0',
                    'base_url' => 'https://api.globalexpress.com/v1',
                    'authentication' => 'API Key (Bearer token or X-API-Key header)'
                ],
                'endpoints' => [
                    'GET /tracking/{id}' => 'Get shipment tracking information',
                    'GET /tracking/{id}/history' => 'Get full tracking history',
                    'POST /quotes/calculate' => 'Calculate shipping quote',
                    'GET /quotes/services' => 'Get available services',
                    'GET /shipments' => 'List shipments (with pagination)',
                    'POST /shipments' => 'Create new shipment',
                    'GET /shipments/{id}' => 'Get shipment details',
                    'PUT /shipments/{id}' => 'Update shipment',
                    'DELETE /shipments/{id}' => 'Cancel shipment',
                    'POST /webhooks/tracking' => 'Receive tracking updates',
                    'GET /webhooks' => 'List webhooks',
                    'POST /webhooks' => 'Register webhook',
                    'DELETE /webhooks/{id}' => 'Delete webhook',
                    'GET /health' => 'API health check'
                ],
                'rate_limits' => [
                    'public' => '100 requests per hour',
                    'partner' => '500 requests per hour',
                    'internal' => '1000 requests per hour'
                ],
                'support' => [
                    'email' => 'api-support@globalexpress.com',
                    'documentation' => 'https://docs.globalexpress.com',
                    'status' => 'https://status.globalexpress.com'
                ]
            ];
            APIResponse::send($docs, 200, 'GlobalExpress API Documentation');
            break;
            
        default:
            APIResponse::error('Endpoint not found. Check / for documentation.', 404);
    }
    
} catch (Exception $e) {
    error_log("API Router Error: " . $e->getMessage());
    APIResponse::error('Internal server error', 500);
}
?>