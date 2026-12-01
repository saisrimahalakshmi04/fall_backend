<?php
/**
 * Fetch Emergency Contacts
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['contacts' => []], 400);
}

$stmt = $conn->prepare(
    "SELECT id, contact_name, country_code, phone_number, relationship, is_primary, fcm_token, created_at, updated_at
     FROM emergency_contacts
     WHERE user_email = ?
     ORDER BY is_primary DESC, id ASC"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$contacts = [];
while ($row = $result->fetch_assoc()) {
    $cc = $row['country_code'] ?: '+91';
    $num = $row['phone_number'] ?: '';
    $contacts[] = [
        'id'           => (string)$row['id'],
        'contact_name' => $row['contact_name'],
        'country_code' => $cc,
        'phone_number' => $num,
        'full_phone'   => trim("$cc $num"),
        'relationship' => $row['relationship'] ?: 'Family',
        'is_primary'   => (bool)$row['is_primary'],
        'created_at'   => $row['created_at'],
        'updated_at'   => $row['updated_at']
    ];
}
$stmt->close();

json_response(true, "Emergency contacts loaded successfully.", ['contacts' => $contacts]);
