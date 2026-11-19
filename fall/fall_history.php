<?php

include("../config/config.php");

header("Content-Type: application/json");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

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
        "message" => "Email is required."
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, incident_id, person_name, event_time, location, status, details,
            photo_url, video_url, recording_start_time, recording_end_time, recording_status,
            detection_result, notification_status, gps_location, is_red_dot
     FROM fall_records
     WHERE user_email = ?
     ORDER BY id DESC"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$records = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['is_red_dot'] = (bool)$row['is_red_dot'];
    $records[] = $row;
}

echo json_encode([
    "success" => true,
    "records" => $records
]);

$stmt->close();
$conn->close();

?>
