<?php
/**
 * Update CCTV Camera Details
 * Automatically recalculates and sanitizes RTSP URLs when IP, port, or credentials change.
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$id = intval($data['id'] ?? 0);
$email = trim($data['email'] ?? '');
$cameraName = trim($data['camera_name'] ?? '');
$roomName = trim($data['room_name'] ?? '');
$description = isset($data['description']) ? trim($data['description']) : null;
$rtspUrl = trim($data['rtsp_url'] ?? '');
$streamPath = trim($data['stream_path'] ?? '');
$streamType = trim($data['stream_type'] ?? 'RTSP');
$ipAddress = trim($data['ip_address'] ?? '');
$port = isset($data['port']) && is_numeric($data['port']) ? intval($data['port']) : 554;
$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');
$isActive = isset($data['is_active']) ? intval($data['is_active']) : 1;
$hlsUrl = isset($data['hls_stream_url']) ? trim($data['hls_stream_url']) : null;

if ($id <= 0) {
    json_response(false, "Valid camera ID is required.", [], 400);
}

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($cameraName)) {
    json_response(false, "camera_name is required.", [], 400);
}

// Fetch existing camera to retain unchanged password/credentials if omitted
$stmt = $conn->prepare("SELECT username, password, ip_address, port, rtsp_url FROM cctv_cameras WHERE id = ? AND user_email = ?");
$stmt->bind_param("is", $id, $email);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$existing) {
    json_response(false, "Camera not found.", [], 404);
}

$effectiveUser = !empty($username) ? $username : $existing['username'];
$effectivePass = !empty($password) ? $password : $existing['password'];
$effectiveIp = !empty($ipAddress) ? $ipAddress : $existing['ip_address'];
$effectivePort = $port > 0 ? $port : intval($existing['port'] ?: 554);

// Recompose RTSP URL if explicit URL not supplied or if IP/credentials updated
if (empty($rtspUrl) && !empty($effectiveIp)) {
    $auth = '';
    if (!empty($effectiveUser) && !empty($effectivePass)) {
        $auth = rawurlencode($effectiveUser) . ':' . rawurlencode($effectivePass) . '@';
    } elseif (!empty($effectiveUser)) {
        $auth = rawurlencode($effectiveUser) . '@';
    }
    $cleanPath = !empty($streamPath) ? ltrim($streamPath, '/') : 'stream1';
    $rtspUrl = "rtsp://{$auth}{$effectiveIp}:{$effectivePort}/{$cleanPath}";
} elseif (!empty($rtspUrl) && preg_match('#^rtsp://([^:]+):(.+)@([^@/]+(?::\d+)?(?:/.*)?)$#', $rtspUrl, $m)) {
    $rawUser = rawurldecode($m[1]);
    $rawPass = rawurldecode($m[2]);
    $hostPart = $m[3];
    $rtspUrl = "rtsp://" . rawurlencode($rawUser) . ":" . rawurlencode($rawPass) . "@{$hostPart}";
}

$fields = [
    "camera_name = ?",
    "room_name = ?",
    "stream_type = ?",
    "ip_address = ?",
    "port = ?",
    "username = ?",
    "is_active = ?"
];
$params = [$cameraName, $roomName, $streamType, $effectiveIp, $effectivePort, $effectiveUser, $isActive];
$types = "ssssisi";

if ($description !== null) {
    $fields[] = "description = ?";
    $params[] = $description;
    $types .= "s";
}

if (!empty($rtspUrl)) {
    $fields[] = "rtsp_url = ?";
    $params[] = $rtspUrl;
    $types .= "s";
}

if ($hlsUrl !== null) {
    $fields[] = "hls_stream_url = ?";
    $params[] = $hlsUrl;
    $types .= "s";
}

if (!empty($password)) {
    $fields[] = "password = ?";
    $params[] = $password;
    $types .= "s";
}

$sql = "UPDATE cctv_cameras SET " . implode(", ", $fields) . " WHERE id = ? AND user_email = ?";
$params[] = $id;
$params[] = $email;
$types .= "is";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    $stmt->close();
    json_response(true, "CCTV camera updated successfully.", [
        'camera_id' => (string)$id,
        'rtsp_url'  => $rtspUrl,
        'ip_address'=> $effectiveIp,
        'port'      => $effectivePort
    ]);
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to update CCTV camera: " . $err, [], 500);
}
