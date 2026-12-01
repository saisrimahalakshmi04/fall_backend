<?php
/**
 * User Password Reset Endpoint
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$passwordRaw = $data['password'] ?? '';

if (empty($email) || empty($passwordRaw)) {
    json_response(false, "Email and new password are required.", [], 400);
}

$newPassword = password_hash($passwordRaw, PASSWORD_DEFAULT);

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $update->bind_param("ss", $newPassword, $email);
    if ($update->execute()) {
        $update->close();
        json_response(true, "Password updated successfully.");
    } else {
        $update->close();
        json_response(false, "Failed to update password.");
    }
} else {
    $stmt->close();
    json_response(false, "Email not found.");
}
