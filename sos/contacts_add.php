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

$email        = trim($data['email'] ?? '');
$contactName  = trim($data['contact_name'] ?? '');
$countryCode  = trim($data['country_code'] ?? '+91');
$phoneNumber  = trim($data['phone_number'] ?? '');
$relationship = trim($data['relationship'] ?? 'Family');
$isPrimary    = isset($data['is_primary']) ? ((bool)$data['is_primary'] ? 1 : 0) : 0;
$fcmToken     = trim($data['fcm_token'] ?? '');
if ($fcmToken === '') $fcmToken = null;

if ($email === '') {
    echo json_encode(["success" => false, "message" => "User email is required."]);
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
if ($relationship === '') {
    $relationship = 'Family';
}

// If this is the user's first contact, automatically mark as primary
$cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM emergency_contacts WHERE user_email = ?");
$cntStmt->bind_param("s", $email);
$cntStmt->execute();
$cnt = (int)($cntStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$cntStmt->close();
if ($cnt === 0) {
    $isPrimary = 1;
}

if ($isPrimary === 1) {
    $reset = $conn->prepare("UPDATE emergency_contacts SET is_primary = 0 WHERE user_email = ?");
    $reset->bind_param("s", $email);
    $reset->execute();
    $reset->close();
}

$stmt = $conn->prepare(
    "INSERT INTO emergency_contacts (user_email, contact_name, country_code, phone_number, relationship, is_primary, fcm_token)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssssis", $email, $contactName, $countryCode, $digitsOnly, $relationship, $isPrimary, $fcmToken);

if ($stmt->execute()) {
    $newId = $stmt->insert_id;
    echo json_encode([
        "success" => true,
        "id" => $newId,
        "message" => "Emergency contact saved."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to save emergency contact."
    ]);
}

$stmt->close();
$conn->close();

?>

