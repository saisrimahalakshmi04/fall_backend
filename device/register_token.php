<?php
/**
 * Register Device & FCM Token
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$deviceId = trim($data['device_id'] ?? '');
$deviceName = trim($data['device_name'] ?? 'Android Device');
$deviceType = trim($data['device_type'] ?? 'Android');
$fcmToken = trim($data['fcm_token'] ?? $data['token'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($deviceId)) {
    // Generate a surrogate device id if omitted
    $deviceId = 'dev_' . md5($email . ($_SERVER['HTTP_USER_AGENT'] ?? 'client'));
}

// 1. Upsert device into user_devices
$stmt = $conn->prepare(
    "INSERT INTO user_devices (user_email, device_id, device_name, device_type, fcm_token, is_active, last_active)
     VALUES (?, ?, ?, ?, ?, 1, NOW())
     ON DUPLICATE KEY UPDATE 
        device_name = VALUES(device_name),
        device_type = VALUES(device_type),
        fcm_token = VALUES(fcm_token),
        is_active = 1,
        last_active = NOW()"
);
$stmt->bind_param("sssss", $email, $deviceId, $deviceName, $deviceType, $fcmToken);
$res = $stmt->execute();
$stmt->close();

// 2. Also keep users.fcm_token in sync if token is non-empty
if (!empty($fcmToken)) {
    $uStmt = $conn->prepare("UPDATE users SET fcm_token = ? WHERE email = ?");
    $uStmt->bind_param("ss", $fcmToken, $email);
    $uStmt->execute();
    $uStmt->close();
}

json_response(true, "Device registered successfully.", [
    'device_id' => $deviceId,
    'fcm_token' => $fcmToken
]);
