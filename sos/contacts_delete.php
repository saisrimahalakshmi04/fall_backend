<?php
/**
 * Delete Emergency Contact
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$id = intval($data['id'] ?? 0);
$email = trim($data['email'] ?? '');

if ($id <= 0) {
    json_response(false, "Invalid contact ID.", [], 400);
}

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

$stmt = $conn->prepare("DELETE FROM emergency_contacts WHERE id = ? AND user_email = ?");
$stmt->bind_param("is", $id, $email);

if ($stmt->execute()) {
    $affected = $stmt->affected_rows;
    $stmt->close();
    if ($affected > 0) {
        json_response(true, "Emergency contact deleted successfully.");
    } else {
        json_response(false, "Contact not found or does not belong to this user.", [], 404);
    }
} else {
    $error = $conn->error;
    $stmt->close();
    json_response(false, "Failed to delete emergency contact: " . $error, [], 500);
}
