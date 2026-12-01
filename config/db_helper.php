<?php
/**
 * Shared Database and API Helper
 * Real-Time CCTV-Based Fall Detection Backend
 */

require_once __DIR__ . '/config.php';

// Enable UTF-8 encoding
if (isset($conn) && $conn instanceof mysqli) {
    $conn->set_charset("utf8mb4");
}

// Global CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, ngrok-skip-browser-warning, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle pre-flight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Read request input safely supporting JSON payload, form-data, and query parameters.
 *
 * @return array
 */
function get_request_data() {
    $rawInput = file_get_contents("php://input");
    $jsonData = [];
    if (!empty($rawInput)) {
        $decoded = json_decode($rawInput, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $jsonData = $decoded;
        }
    }
    // Merge JSON payload with $_POST and $_GET (JSON takes precedence)
    return array_merge($_GET, $_POST, $jsonData);
}

/**
 * Standardized JSON response helper.
 *
 * @param bool $success
 * @param string $message
 * @param array $extra
 * @param int $httpStatus
 */
function json_response($success, $message, $extra = [], $httpStatus = 200) {
    http_response_code($httpStatus);
    $response = array_merge([
        'success' => (bool)$success,
        'message' => (string)$message
    ], $extra);
    echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Validate email format.
 *
 * @param string $email
 * @return bool
 */
function is_valid_email($email) {
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
}
