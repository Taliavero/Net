<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'clemotor_auto';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed',
        'data' => []
    ]);
    exit();
}

// Get garage ID from query parameter
$garageId = isset($_GET['garage_id']) ? intval($_GET['garage_id']) : null;

try {
    if ($garageId) {
        // Get services for specific garage
        $stmt = $pdo->prepare('
            SELECT * FROM services 
            WHERE garage_id = ? AND is_available = TRUE
            ORDER BY is_popular DESC, name ASC
        ');
        $stmt->execute([$garageId]);
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Get all services
        $stmt = $pdo->query('
            SELECT s.*, g.name as garage_name
            FROM services s
            JOIN garages g ON s.garage_id = g.id
            WHERE s.is_available = TRUE
            ORDER BY s.is_popular DESC, s.name ASC
            LIMIT 20
        ');
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // If no services in database, return demo data
    if (empty($services)) {
        $services = [
            [
                'id' => 1,
                'name' => 'Oil Change Service',
                'description' => 'Complete engine oil change with filter replacement using premium oils',
                'price' => 3500,
                'discounted_price' => 3000,
                'duration' => '30-45 minutes',
                'category' => 'maintenance',
                'is_popular' => true
            ],
            [
                'id' => 2,
                'name' => 'Brake Pad Replacement',
                'description' => 'Replace front and rear brake pads with premium quality parts',
                'price' => 8500,
                'discounted_price' => 7500,
                'duration' => '1-2 hours',
                'category' => 'repair',
                'is_popular' => true
            ],
            [
                'id' => 3,
                'name' => 'Engine Diagnostic',
                'description' => 'Complete computer diagnostic to identify engine issues',
                'price' => 2500,
                'discounted_price' => null,
                'duration' => '30 minutes',
                'category' => 'repair',
                'is_popular' => false
            ],
            [
                'id' => 4,
                'name' => 'Tire Rotation & Balancing',
                'description' => 'Professional tire rotation and wheel balancing',
                'price' => 2000,
                'discounted_price' => 1800,
                'duration' => '45 minutes',
                'category' => 'maintenance',
                'is_popular' => false
            ],
            [
                'id' => 5,
                'name' => 'AC Repair & Recharge',
                'description' => 'Air conditioning system repair and gas recharge',
                'price' => 6000,
                'discounted_price' => 5500,
                'duration' => '2-3 hours',
                'category' => 'electrical',
                'is_popular' => false
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $services
    ]);
    
} catch(PDOException $e) {
    error_log('Services fetch error: ' . $e->getMessage());
    
    // Return demo data on error
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load services',
        'data' => [
            [
                'id' => 1,
                'name' => 'Oil Change',
                'description' => 'Complete oil change with filter replacement',
                'price' => 3500,
                'duration' => '1 hour',
                'category' => 'Maintenance'
            ],
            [
                'id' => 2,
                'name' => 'Brake Pad Replacement',
                'description' => 'Replace front and rear brake pads',
                'price' => 8500,
                'duration' => '2 hours',
                'category' => 'Brakes'
            ],
            [
                'id' => 3,
                'name' => 'Tire Rotation',
                'description' => 'Rotate all four tires for even wear',
                'price' => 2000,
                'duration' => '45 minutes',
                'category' => 'Tires'
            ]
        ]
    ]);
}
?>