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

$email = trim($data['email'] ?? ($_GET['email'] ?? ''));

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "User email is required."
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, contact_name, country_code, phone_number, relationship, is_primary, fcm_token, created_at
     FROM emergency_contacts
     WHERE user_email = ?
     ORDER BY is_primary DESC, id ASC"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$contacts = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['is_primary'] = (bool)$row['is_primary'];
    $row['full_phone'] = trim($row['country_code']) . ' ' . trim($row['phone_number']);
    $contacts[] = $row;
}

echo json_encode([
    "success" => true,
    "contacts" => $contacts
]);

$stmt->close();
$conn->close();

?>

