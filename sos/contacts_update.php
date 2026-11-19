<?php

include("../config/config.php");

header("Content-Type: application/json");

$raw = file_get_contents("php://input");
$data = $_POST;
if (empty($data)) {
    $data = json_decode($raw, true);
}
if (!is_array($data)) {
    $data = [];
}

$id           = (int)($data['id'] ?? 0);
$email        = trim($data['email'] ?? '');
$contactName  = trim($data['contact_name'] ?? '');
$countryCode  = trim($data['country_code'] ?? '+91');
$phoneNumber  = trim($data['phone_number'] ?? '');
$relationship = trim($data['relationship'] ?? 'Family');
$isPrimary    = isset($data['is_primary']) ? ((bool)$data['is_primary'] ? 1 : 0) : 0;

if ($id <= 0 || $email === '') {
    echo json_encode(["success" => false, "message" => "Contact ID and user email are required."]);
    exit;
}
if ($contactName === '') {
    echo json_encode(["success" => false, "message" => "Contact name is required."]);
    exit;
}
if (!preg_match('/^\+[0-9]{1,4}$/', $countryCode)) {
    echo json_encode(["success" => false, "message" => "Valid country code is required (e.g. +91 or +1)."]);
    exit;
}
$digitsOnly = preg_replace('/\D+/', '', $phoneNumber);
if (strlen($digitsOnly) < 7 || strlen($digitsOnly) > 15) {
    echo json_encode(["success" => false, "message" => "Enter a valid mobile number (7 to 15 digits)."]);
    exit;
}

if ($isPrimary === 1) {
    $reset = $conn->prepare("UPDATE emergency_contacts SET is_primary = 0 WHERE user_email = ?");
    $reset->bind_param("s", $email);
    $reset->execute();
    $reset->close();
}

// Strictly scoped to user_email so one user cannot edit another user's contact
$stmt = $conn->prepare(
    "UPDATE emergency_contacts
     SET contact_name = ?, country_code = ?, phone_number = ?, relationship = ?, is_primary = ?
     WHERE id = ? AND user_email = ?"
);
$stmt->bind_param("ssssiis", $contactName, $countryCode, $digitsOnly, $relationship, $isPrimary, $id, $email);

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    echo json_encode([
        "success" => true,
        "message" => "Emergency contact updated."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update emergency contact."
    ]);
}

$stmt->close();
$conn->close();

?>

