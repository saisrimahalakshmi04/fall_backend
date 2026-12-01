<?php
/**
 * Update Emergency Contact
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$id = intval($data['id'] ?? 0);
$email = trim($data['email'] ?? '');
$name = trim($data['contact_name'] ?? '');
$countryCode = trim($data['country_code'] ?? '+91');
$phone = trim($data['phone_number'] ?? '');
$relationship = trim($data['relationship'] ?? 'Family');
$isPrimary = !empty($data['is_primary']) ? 1 : 0;

if ($id <= 0) {
    json_response(false, "Invalid contact ID.", [], 400);
}

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($name)) {
    json_response(false, "Contact name is required.", [], 400);
}

if (empty($phone)) {
    json_response(false, "Phone number is required.", [], 400);
}

// If this is updated to primary, reset other contacts for this user
if ($isPrimary === 1) {
    $resetStmt = $conn->prepare("UPDATE emergency_contacts SET is_primary = 0 WHERE user_email = ? AND id != ?");
    $resetStmt->bind_param("si", $email, $id);
    $resetStmt->execute();
    $resetStmt->close();
}

$stmt = $conn->prepare(
    "UPDATE emergency_contacts
     SET contact_name = ?, country_code = ?, phone_number = ?, relationship = ?, is_primary = ?
     WHERE id = ? AND user_email = ?"
);
$stmt->bind_param("ssssiis", $name, $countryCode, $phone, $relationship, $isPrimary, $id, $email);

if ($stmt->execute()) {
    $stmt->close();
    json_response(true, "Emergency contact updated successfully.");
} else {
    $error = $conn->error;
    $stmt->close();
    json_response(false, "Failed to update emergency contact: " . $error, [], 500);
}
