<?php

// Set headers for CORS and JSON output
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Check for preflight requests and exit
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ⚠️ FIX: Include the file that defines the Database class
require_once 'config.php'; 
require_once 'database.php'; 

// Instantiate the database connection
// The Database class must be defined BEFORE this line.
$db = Database::getInstance()->getConnection();

// Simple Router
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove the '/api' prefix and clean up the resource name
$resource = str_replace('/api', '', $uri);
$resource = trim($resource, '/');

// Method handling
$method = $_SERVER['REQUEST_METHOD'];

// Helper function for JSON response
function json_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Function to safely execute a query and return results
function safe_query($db, $sql, $params = []) {
    try {
        // Use the connection object ($db is the PDO connection here)
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return false;
    }
}


// API Endpoints

switch ($resource) {
    case 'garages':
        if ($method === 'GET') {
            try {
                // Fetch all garages - ideally, this should be limited or paginated
                $sql = "SELECT id, owner_id, name, location, rating, contact_number, description, featured FROM garages";
                $garages = safe_query($db, $sql);

                if ($garages === false) {
                    json_response(["error" => "Could not retrieve garages."], 500);
                }

                json_response(["garages" => $garages]);
            } catch (Exception $e) {
                json_response(["error" => "An unexpected error occurred.", "details" => $e->getMessage()], 500);
            }
        }
        break;

    case 'user/login':
        if ($method === 'POST') {
            // Get data from the POST body
            $data = json_decode(file_get_contents("php://input"));
            $email = $data->email ?? null;
            $password = $data->password ?? null;

            if (empty($email) || empty($password)) {
                json_response(["error" => "Email and password are required."], 400);
            }
            
            // Basic email validation
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(["error" => "Invalid email format."], 400);
            }

            try {
                // 1. Fetch user data including the HASHED password
                $user = safe_query($db, "SELECT * FROM users WHERE email = ?", [$email]);

                if (empty($user)) {
                    // Fail fast and return a generic error message for security
                    json_response(["error" => "Invalid credentials."], 401);
                }

                $user_data = $user[0];
                
                // 2. Perform actual password verification
                if (!password_verify($password, $user_data['password'])) {
                    // Invalid password
                    json_response(["error" => "Invalid credentials."], 401);
                }
                
                // Password is correct!
                // 3. Fetch specific details based on role
                if ($user_data['role'] === 'garage_owner') {
                    $garage_info = safe_query($db, "SELECT g.id as garage_id, g.name as garage_name FROM garages g WHERE g.owner_id = ?", [$user_data['id']]);
                    if (!empty($garage_info)) {
                        $user_data['garage'] = $garage_info[0];
                    }
                }

                // Remove the sensitive password hash before sending the data to the client
                unset($user_data['password']);

                json_response(["message" => "Login successful.", "user" => $user_data]);

            } catch (Exception $e) {
                json_response(["error" => "Login failed.", "details" => $e->getMessage()], 500);
            }
        }
        break;
        
    case '': // Root API path
        json_response(["message" => "Welcome to the Clemotor Auto API. Available endpoints: /garages, /user/login"], 200);
        break;

    default:
        json_response(["error" => "Endpoint not found."], 404);
        break;
}
?>