<?php
/**
 * Remove/Deactivate CCTV Camera
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$id = intval($data['id'] ?? 0);
$email = trim($data['email'] ?? '');

if ($id <= 0) {
    json_response(false, "Valid camera ID is required.", [], 400);
}

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

// Soft delete by setting is_active = 0
$stmt = $conn->prepare("UPDATE cctv_cameras SET is_active = 0 WHERE id = ? AND user_email = ?");
$stmt->bind_param("is", $id, $email);

if ($stmt->execute()) {
    $affected = $stmt->affected_rows;
    $stmt->close();
    json_response(true, "CCTV camera removed successfully.", ['affected_rows' => $affected]);
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to remove CCTV camera: " . $err, [], 500);
}
