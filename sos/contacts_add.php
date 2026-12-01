<?php
/**
 * Add Emergency Contact
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$name = trim($data['contact_name'] ?? '');
$countryCode = trim($data['country_code'] ?? '+91');
$phone = trim($data['phone_number'] ?? '');
$relationship = trim($data['relationship'] ?? 'Family');
$isPrimary = !empty($data['is_primary']) ? 1 : 0;

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($name)) {
    json_response(false, "Contact name is required.", [], 400);
}

if (empty($phone)) {
    json_response(false, "Phone number is required.", [], 400);
}

// If this is set as primary, reset other contacts for this user
if ($isPrimary === 1) {
    $resetStmt = $conn->prepare("UPDATE emergency_contacts SET is_primary = 0 WHERE user_email = ?");
    $resetStmt->bind_param("s", $email);
    $resetStmt->execute();
    $resetStmt->close();
}

$stmt = $conn->prepare(
    "INSERT INTO emergency_contacts (user_email, contact_name, country_code, phone_number, relationship, is_primary)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssssi", $email, $name, $countryCode, $phone, $relationship, $isPrimary);

if ($stmt->execute()) {
    $newId = $stmt->insert_id;
    $stmt->close();
    json_response(true, "Emergency contact added successfully.", ['id' => (string)$newId]);
} else {
    $error = $conn->error;
    $stmt->close();
    json_response(false, "Failed to add emergency contact: " . $error, [], 500);
}
