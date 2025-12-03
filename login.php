<?php
// login.php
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
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed',
        'debug' => $e->getMessage()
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
if (!isset($input['email']) || empty(trim($input['email']))) {
    echo json_encode(['success' => false, 'error' => 'Email is required']);
    exit();
}

if (!isset($input['password']) || empty(trim($input['password']))) {
    echo json_encode(['success' => false, 'error' => 'Password is required']);
    exit();
}

$email = trim($input['email']);
$password = $input['password'];

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit();
}

try {
    // Check if user exists
    // Note: Using full_name instead of name to match your register.php
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode([
            'success' => false, 
            'error' => 'Invalid email or password',
            'debug' => 'User not found with email: ' . $email
        ]);
        exit();
    }
    
    // Debug: Check what's in the database
    error_log('User found: ' . json_encode([
        'id' => $user['id'],
        'email' => $user['email'],
        'has_password' => !empty($user['password']),
        'password_length' => strlen($user['password']),
        'password_prefix' => substr($user['password'], 0, 10)
    ]));
    
    // Check if user is active
    if (isset($user['account_status']) && $user['account_status'] !== 'active') {
        echo json_encode([
            'success' => false, 
            'error' => 'Account is not active. Please contact support.'
        ]);
        exit();
    }
    
    // Verify password
    // First, check if password is hashed or plain text
    $passwordValid = false;
    
    // Method 1: Try password_verify (for hashed passwords)
    if (password_verify($password, $user['password'])) {
        $passwordValid = true;
        error_log('Password verified using password_verify()');
    }
    // Method 2: Try direct comparison (if password was stored plain text)
    else if ($password === $user['password']) {
        $passwordValid = true;
        error_log('Password verified using direct comparison');
        
        // If it's plain text, hash it for security
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $updateStmt->execute([$hashedPassword, $user['id']]);
        error_log('Updated plain text password to hashed format');
    }
    // Method 3: Try MD5 (if old system used MD5)
    else if (md5($password) === $user['password']) {
        $passwordValid = true;
        error_log('Password verified using MD5');
        
        // Update to modern hash
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $updateStmt->execute([$hashedPassword, $user['id']]);
        error_log('Updated MD5 password to hashed format');
    }
    
    if (!$passwordValid) {
        error_log('Password verification failed for user: ' . $email);
        error_log('Entered password: ' . $password);
        error_log('Stored password: ' . $user['password']);
        
        echo json_encode([
            'success' => false, 
            'error' => 'Invalid email or password',
            'debug' => 'Password verification failed'
        ]);
        exit();
    }
    
    // Create session/token
    session_start();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Create a simple token
    $token = bin2hex(random_bytes(32));
    
    // Prepare user data for response
    $userData = [
        'id' => $user['id'],
        'name' => $user['full_name'] ?? $user['name'] ?? '',
        'email' => $user['email'],
        'phone' => $user['phone'] ?? '',
        'role' => $user['role'],
        'garage_name' => $user['garage_name'] ?? null,
        'garage_location' => $user['garage_location'] ?? null
    ];
    
    // Log successful login
    error_log('Login successful for user: ' . $email . ' (ID: ' . $user['id'] . ')');
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => $userData,
        'token' => $token,
        'session_id' => session_id()
    ]);
    
} catch(PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    error_log('Login error trace: ' . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'error' => 'Login failed',
        'debug' => $e->getMessage()
    ]);
} catch(Exception $e) {
    error_log('General login error: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'Login failed',
        'debug' => $e->getMessage()
    ]);
}
?>