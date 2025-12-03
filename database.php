<?php

require_once 'config.php';

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $host = DB_HOST;
        $db_name = DB_NAME;
        $username = DB_USER;
        $password = DB_PASS;

        try {
            // Use PDO for database connection
            $this->conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8", $username, $password);
            // Set error mode to throw exceptions on errors
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            // Log the error and terminate script execution
            error_log("Connection error: " . $exception->getMessage());
            die("Database connection error. Please check configuration.");
        }
    }

    /**
     * Gets the single instance of the Database class.
     * * @return Database The single instance of the class.
     */
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Gets the active PDO connection object.
     * * @return PDO The PDO connection object.
     */
    public function getConnection() {
        return $this->conn;
    }
    
    // Optional: Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {}
}
?>