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

try {
    // Get all active garages
    $stmt = $pdo->query('
        SELECT g.*, u.full_name as owner_name
        FROM garages g
        JOIN users u ON g.owner_id = u.id
        WHERE g.status = "active"
        ORDER BY g.is_featured DESC, g.average_rating DESC
        LIMIT 10
    ');
    
    $garages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no garages in database, return demo data
    if (empty($garages)) {
        $garages = [
            [
                'id' => 1,
                'name' => 'Nairobi Auto Experts',
                'location' => 'Westlands, Nairobi',
                'address' => 'Westlands Road, Opposite ABC Mall, Nairobi',
                'phone' => '+254712345678',
                'rating' => 4.5,
                'reviews' => 128,
                'description' => 'Professional automotive services with over 10 years of experience.',
                'owner_name' => 'James Kamau',
                'is_featured' => true,
                'is_verified' => true,
                'image_url' => 'https://images.unsplash.com/photo-1621461133947-f63381c2f7f8?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'
            ],
            [
                'id' => 2,
                'name' => 'Mombasa Road Mechanics',
                'location' => 'Mombasa Road, Nairobi',
                'address' => 'Mombasa Road, Near CBD',
                'phone' => '+254723456789',
                'rating' => 4.0,
                'reviews' => 95,
                'description' => 'Full-service garage offering comprehensive automotive repairs.',
                'owner_name' => 'David Ochieng',
                'is_featured' => true,
                'is_verified' => true,
                'image_url' => 'https://images.unsplash.com/photo-1603712610496-5369a7540c22?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'
            ],
            [
                'id' => 3,
                'name' => 'Karen Auto Services',
                'location' => 'Karen, Nairobi',
                'address' => 'Karen Road, Karen',
                'phone' => '+254734567890',
                'rating' => 4.8,
                'reviews' => 203,
                'description' => 'Premium automotive services for luxury and classic vehicles.',
                'owner_name' => 'Susan Akinyi',
                'is_featured' => true,
                'is_verified' => true,
                'image_url' => 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $garages
    ]);
    
} catch(PDOException $e) {
    error_log('Garages fetch error: ' . $e->getMessage());
    
    // Return demo data on error
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load garages',
        'data' => [
            [
                'id' => 1,
                'name' => 'Nairobi Auto Experts',
                'location' => 'Westlands, Nairobi',
                'rating' => 4.5,
                'reviews' => 128,
                'description' => 'Professional automotive services with over 10 years of experience.',
                'phone' => '+254712345678',
                'is_featured' => true
            ],
            [
                'id' => 2,
                'name' => 'Mombasa Road Mechanics',
                'location' => 'Mombasa Road, Nairobi',
                'rating' => 4.0,
                'reviews' => 95,
                'description' => 'Full-service garage offering comprehensive automotive repairs.',
                'phone' => '+254723456789',
                'is_featured' => true
            ],
            [
                'id' => 3,
                'name' => 'Karen Auto Services',
                'location' => 'Karen, Nairobi',
                'rating' => 4.8,
                'reviews' => 203,
                'description' => 'Premium automotive services for luxury and classic vehicles.',
                'phone' => '+254734567890',
                'is_featured' => true
            ]
        ]
    ]);
}
?>