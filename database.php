<?php
/**
 * Database Configuration & Connection Provider
 * Smart Healthcare Appointment and Patient Record System
 */

// Enable error reporting during development, but log errors instead of leaking them
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Set CORS & Content-Type Headers
$allowedOrigins = ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://localhost:3000', 'http://localhost'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header("Access-Control-Allow-Credentials: true");
} else {
    header("Access-Control-Allow-Origin: *");
}

header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight OPTIONS request
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($requestMethod === 'OPTIONS') {
    http_response_code(200);
    exit;
}

class Database {
    private string $host = "localhost";
    private string $port = "3307";
    private string $db_name = "smart_healthcare";
    private string $username = "root";
    private string $password = "";
    private ?PDO $conn = null;

    public function __construct() {
        $envFile = __DIR__ . '/.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) continue;
                $parts = explode('=', $line, 2);
                if (count($parts) === 2) {
                    $k = trim($parts[0]);
                    $v = trim($parts[1]);
                    putenv("{$k}={$v}");
                }
            }
        }

        $this->host = getenv('DB_HOST') ?: "localhost";
        $this->port = getenv('DB_PORT') ?: "3307";
        $this->db_name = getenv('DB_NAME') ?: "smart_healthcare";
        $this->username = getenv('DB_USER') ?: "root";
        $envPass = getenv('DB_PASS');
        $this->password = ($envPass !== false) ? $envPass : "";
    }

    public function getConnection(): ?PDO {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            sendResponse(false, "Database connection failed. Please ensure MySQL is running in XAMPP.", null, 500);
        }
        return $this->conn;
    }
}

/**
 * Global helper to obtain the PDO instance
 */
function getDb(): PDO {
    $db = new Database();
    return $db->getConnection();
}

/**
 * Standardized JSON response helper
 */
function sendResponse(bool $success, string $message, $data = null, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Helper to parse JSON or form-data payloads
 */
function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_merge($_POST, $decoded);
    }
    return $_POST;
}
