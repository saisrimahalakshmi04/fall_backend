<?php
/**
 * Update CCTV Camera Connection Status & Heartbeat
 * Used by AI inference server and camera monitor service.
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$id = intval($data['id'] ?? $data['camera_id'] ?? 0);
$email = trim($data['email'] ?? '');
$status = strtoupper(trim($data['connection_status'] ?? 'CONNECTED'));
$lastError = trim($data['last_error'] ?? '');
$hlsUrl = trim($data['hls_stream_url'] ?? '');
$fps = isset($data['fps']) && is_numeric($data['fps']) ? intval($data['fps']) : null;
$resolution = trim($data['resolution'] ?? '');

$allowedStatuses = ['CONNECTED', 'DISCONNECTED', 'ERROR', 'CONNECTING'];
if (!in_array($status, $allowedStatuses)) {
    $status = 'CONNECTED';
}

if ($id <= 0) {
    json_response(false, "Valid camera ID is required.", [], 400);
}

$fields = ["connection_status = ?", "last_heartbeat = NOW()"];
$params = [$status];
$types = "s";

if ($lastError !== '') {
    $fields[] = "last_error = ?";
    $params[] = $lastError;
    $types .= "s";
} elseif ($status === 'CONNECTED') {
    $fields[] = "last_error = NULL";
}

if ($hlsUrl !== '') {
    $fields[] = "hls_stream_url = ?";
    $params[] = $hlsUrl;
    $types .= "s";
}

if ($fps !== null) {
    $fields[] = "fps = ?";
    $params[] = $fps;
    $types .= "i";
}

if ($resolution !== '') {
    $fields[] = "resolution = ?";
    $params[] = $resolution;
    $types .= "s";
}

if (!empty($email)) {
    $sql = "UPDATE cctv_cameras SET " . implode(", ", $fields) . " WHERE id = ? AND user_email = ?";
    $params[] = $id;
    $params[] = $email;
    $types .= "is";
} else {
    $sql = "UPDATE cctv_cameras SET " . implode(", ", $fields) . " WHERE id = ?";
    $params[] = $id;
    $types .= "i";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    $stmt->close();
    json_response(true, "Camera status updated successfully.", [
        'camera_id'         => $id,
        'connection_status' => $status,
        'last_error'        => $lastError,
        'heartbeat'         => date('Y-m-d H:i:s')
    ]);
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to update camera status: " . $err, [], 500);
}
