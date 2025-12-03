<?php
// auth.php - Authentication Class
class Auth {
    private $conn;
    
    public function __construct() {
        require_once 'config.php';
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function login($email, $password) {
        try {
            $query = "SELECT u.*, 
                             CASE 
                               WHEN u.role = 'garage_owner' THEN g.name 
                               ELSE NULL 
                             END as garage_name
                      FROM users u
                      LEFT JOIN garages g ON u.id = g.owner_id
                      WHERE u.email = :email";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Generate initials
                    $initials = '';
                    $nameParts = explode(' ', $user['name']);
                    foreach ($nameParts as $part) {
                        $initials .= strtoupper(substr($part, 0, 1));
                        if (strlen($initials) >= 2) break;
                    }
                    
                    // Update last login
                    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
                    $updateStmt = $this->conn->prepare($updateQuery);
                    $updateStmt->bindParam(':id', $user['id']);
                    $updateStmt->execute();
                    
                    // Return user data (without password)
                    unset($user['password']);
                    $user['initials'] = $initials;
                    
                    return [
                        'success' => true,
                        'message' => 'Login successful',
                        'user' => $user,
                        'token' => bin2hex(random_bytes(32)) // Simple token for demo
                    ];
                }
            }
            
            return [
                'success' => false,
                'error' => 'Invalid email or password'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'error' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    public function register($name, $email, $phone, $password, $role, $garageName = null, $garageLocation = null) {
        try {
            // Check if email exists
            $checkQuery = "SELECT id FROM users WHERE email = :email";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':email', $email);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                return [
                    'success' => false,
                    'error' => 'Email already registered'
                ];
            }
            
            // Insert user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, phone, password, role, created_at) 
                      VALUES (:name, :email, :phone, :password, :role, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':role', $role);
            
            if ($stmt->execute()) {
                $userId = $this->conn->lastInsertId();
                
                // If garage owner, create garage
                if ($role === 'garage_owner' && $garageName) {
                    $garageQuery = "INSERT INTO garages (name, location, owner_id, created_at) 
                                    VALUES (:name, :location, :owner_id, NOW())";
                    $garageStmt = $this->conn->prepare($garageQuery);
                    $garageStmt->bindParam(':name', $garageName);
                    $garageStmt->bindParam(':location', $garageLocation);
                    $garageStmt->bindParam(':owner_id', $userId);
                    $garageStmt->execute();
                }
                
                // Get user data
                $userQuery = "SELECT id, name, email, phone, role, created_at FROM users WHERE id = :id";
                $userStmt = $this->conn->prepare($userQuery);
                $userStmt->bindParam(':id', $userId);
                $userStmt->execute();
                $user = $userStmt->fetch(PDO::FETCH_ASSOC);
                
                // Generate initials
                $initials = '';
                $nameParts = explode(' ', $user['name']);
                foreach ($nameParts as $part) {
                    $initials .= strtoupper(substr($part, 0, 1));
                    if (strlen($initials) >= 2) break;
                }
                $user['initials'] = $initials;
                
                return [
                    'success' => true,
                    'message' => 'Registration successful',
                    'user' => $user,
                    'token' => bin2hex(random_bytes(32))
                ];
            }
            
            return [
                'success' => false,
                'error' => 'Registration failed'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'error' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
}
?>