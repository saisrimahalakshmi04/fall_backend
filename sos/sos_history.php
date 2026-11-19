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
    "SELECT id, user_name, message, latitude, longitude, location_text,
            total_contacts, delivered_count, failed_count, delivery_status,
            provider_summary, created_at
     FROM sos_alerts
     WHERE user_email = ?
     ORDER BY id DESC
     LIMIT 50"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

$alerts = [];
while ($row = $res->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['total_contacts'] = (int)$row['total_contacts'];
    $row['delivered_count'] = (int)$row['delivered_count'];
    $row['failed_count'] = (int)$row['failed_count'];
    $row['latitude'] = $row['latitude'] !== null ? (float)$row['latitude'] : null;
    $row['longitude'] = $row['longitude'] !== null ? (float)$row['longitude'] : null;
    $alerts[] = $row;
}

echo json_encode([
    "success" => true,
    "sos_history" => $alerts
]);

$stmt->close();
$conn->close();

?>

