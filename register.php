<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'clemotor_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit();
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit();
}

// Validate required fields
$required = ['name', 'email', 'phone', 'password', 'role'];
foreach ($required as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
        exit();
    }
}

// Validate role
$validRoles = ['customer', 'garage_owner'];
if (!in_array($input['role'], $validRoles)) {
    echo json_encode(['success' => false, 'error' => 'Invalid role specified']);
    exit();
}

// Additional validation for garage owners
if ($input['role'] === 'garage_owner') {
    if (empty(trim($input['garage_name'] ?? ''))) {
        echo json_encode(['success' => false, 'error' => 'Garage name is required for garage owners']);
        exit();
    }
    if (empty(trim($input['garage_location'] ?? ''))) {
        echo json_encode(['success' => false, 'error' => 'Garage location is required for garage owners']);
        exit();
    }
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([trim($input['email'])]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Email already registered']);
        exit();
    }
    
    // Check if phone already exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
    $stmt->execute([trim($input['phone'])]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Phone number already registered']);
        exit();
    }
    
    // Hash the password
    $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);
    
    // Insert new user (using the correct column names from your SQL schema)
    $sql = 'INSERT INTO users (name, email, phone, password, role, garage_name, garage_location) 
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    
    $stmt = $pdo->prepare($sql);
    
    $success = $stmt->execute([
        trim($input['name']), 
        trim($input['email']),
        trim($input['phone']),
        $hashedPassword,  // hashed password
        $input['role'],
        $input['role'] === 'garage_owner' ? trim($input['garage_name']) : null,
        $input['role'] === 'garage_owner' ? trim($input['garage_location']) : null
    ]);
    
    if ($success) {
        $userId = $pdo->lastInsertId();
        
        // Get the created user
        $stmt = $pdo->prepare('SELECT id, name, email, phone, role, garage_name, garage_location, created_at FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Remove password from response
        unset($user['password']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful',
            'user' => $user
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'error' => 'Registration failed',
            'error_info' => $stmt->errorInfo()
        ]);
    }
    
} catch(PDOException $e) {
    error_log('Registration error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Registration failed',
        'debug' => $e->getMessage()
    ]);
}
?>