<?php
/**
 * Register a New CCTV Camera
 * Supports direct RTSP URL or modular IP/Port/User/Pass/Path composition.
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$cameraName = trim($data['camera_name'] ?? '');
$roomName = trim($data['room_name'] ?? 'Living room');
$description = trim($data['description'] ?? '');
$ipAddress = trim($data['ip_address'] ?? '');
$port = isset($data['port']) && is_numeric($data['port']) ? intval($data['port']) : 554;
$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');
$streamPath = trim($data['stream_path'] ?? '');
$streamType = trim($data['stream_type'] ?? 'RTSP');
$rtspUrl = trim($data['rtsp_url'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($cameraName)) {
    json_response(false, "camera_name is required.", [], 400);
}

// Auto-compose RTSP URL if omitted but IP is provided
if (empty($rtspUrl) && !empty($ipAddress)) {
    $auth = '';
    if (!empty($username) && !empty($password)) {
        $auth = rawurlencode($username) . ':' . rawurlencode($password) . '@';
    } elseif (!empty($username)) {
        $auth = rawurlencode($username) . '@';
    }
    $cleanPath = !empty($streamPath) ? ltrim($streamPath, '/') : 'stream1';
    $rtspUrl = "rtsp://{$auth}{$ipAddress}:{$port}/{$cleanPath}";
}

// Sanitize unencoded @ inside password if user entered a raw RTSP URL
if (!empty($rtspUrl) && preg_match('#^rtsp://([^:]+):(.+)@([^@/]+(?::\d+)?(?:/.*)?)$#', $rtspUrl, $m)) {
    $rawUser = $m[1];
    $rawPass = $m[2];
    $hostPart = $m[3];
    if (strpos($rawPass, '@') !== false && strpos($rawPass, '%40') === false) {
        $rtspUrl = "rtsp://{$rawUser}:" . rawurlencode($rawPass) . "@{$hostPart}";
    }
}

if (empty($rtspUrl)) {
    json_response(false, "RTSP stream URL or camera IP address is required.", [], 400);
}

$stmt = $conn->prepare(
    "INSERT INTO cctv_cameras (
        user_email, camera_name, room_name, description, rtsp_url, stream_type,
        connection_status, ip_address, port, username, password, is_active
    ) VALUES (?, ?, ?, ?, ?, ?, 'DISCONNECTED', ?, ?, ?, ?, 1)"
);
$stmt->bind_param("sssssssiss", $email, $cameraName, $roomName, $description, $rtspUrl, $streamType, $ipAddress, $port, $username, $password);

if ($stmt->execute()) {
    $newId = $stmt->insert_id;
    $stmt->close();
    json_response(true, "CCTV camera registered successfully.", [
        'camera_id'   => (string)$newId,
        'camera_name' => $cameraName,
        'room_name'   => $roomName,
        'description' => $description,
        'connection_status' => 'DISCONNECTED'
    ]);
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to register CCTV camera: " . $err, [], 500);
}
