<?php
/**
 * Update User FCM Token
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$fcmToken = trim($data['fcm_token'] ?? $data['token'] ?? '');
$deviceId = trim($data['device_id'] ?? '');
$deviceName = trim($data['device_name'] ?? 'Android Phone');
$deviceType = trim($data['device_type'] ?? 'Android');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($fcmToken)) {
    json_response(false, "FCM token is required.", [], 400);
}

// 1. Update user's primary FCM token
$stmt = $conn->prepare("UPDATE users SET fcm_token = ? WHERE email = ?");
$stmt->bind_param("ss", $fcmToken, $email);
$stmt->execute();
$stmt->close();

// 2. If device_id is provided, upsert into user_devices table
if (!empty($deviceId)) {
    $devStmt = $conn->prepare(
        "INSERT INTO user_devices (user_email, device_id, device_name, device_type, fcm_token, is_active, last_active)
         VALUES (?, ?, ?, ?, ?, 1, NOW())
         ON DUPLICATE KEY UPDATE device_name = VALUES(device_name), fcm_token = VALUES(fcm_token), is_active = 1, last_active = NOW()"
    );
    $devStmt->bind_param("sssss", $email, $deviceId, $deviceName, $deviceType, $fcmToken);
    $devStmt->execute();
    $devStmt->close();
}

json_response(true, "FCM token updated successfully.");
