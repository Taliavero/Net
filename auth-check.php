<?php
// auth-check.php - Include this at top of dashboard pages
session_start();

require_once 'config.php';

function checkAuth($required_role = null) {
    // Check if user is logged in via session
    if (!isset($_SESSION['user_id'])) {
        // Check for token in header
        $headers = getallheaders();
        $token = isset($headers['Authorization']) ? 
            str_replace('Bearer ', '', $headers['Authorization']) : null;
        
        if (!$token) {
            // No session or token - redirect to login
            if (php_sapi_name() !== 'cli') {
                header('Location: index.html');
                exit();
            }
            return false;
        }
        
        // Validate token (simplified - in production use JWT)
        $db = getDB();
        $stmt = $db->prepare("SELECT u.* FROM users u WHERE MD5(CONCAT(u.id, u.email)) = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            header('Location: index.html');
            exit();
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
    }
    
    // Check role if specified
    if ($required_role && $_SESSION['user_role'] !== $required_role) {
        // Redirect to appropriate dashboard
        if ($_SESSION['user_role'] === 'garage_owner') {
            header('Location: garage-dashboard.php');
        } else {
            header('Location: customer-dashboard.php');
        }
        exit();
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'role' => $_SESSION['user_role'],
        'name' => $_SESSION['user_name']
    ];
}

// Function to get current user data
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, name, email, phone, role, garage_name, garage_location FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}
?>