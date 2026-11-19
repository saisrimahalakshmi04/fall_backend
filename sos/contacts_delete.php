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

$id    = (int)($data['id'] ?? 0);
$email = trim($data['email'] ?? '');

if ($id <= 0 || $email === '') {
    echo json_encode(["success" => false, "message" => "Contact ID and user email are required."]);
    exit;
}

// Strictly scoped to user_email
$stmt = $conn->prepare("DELETE FROM emergency_contacts WHERE id = ? AND user_email = ?");
$stmt->bind_param("is", $id, $email);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Emergency contact deleted."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to delete emergency contact."
    ]);
}

$stmt->close();
$conn->close();

?>

