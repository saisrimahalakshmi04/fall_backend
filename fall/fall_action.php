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

$email = trim($data['email'] ?? '');
$action = trim($data['action'] ?? 'add'); // add, edit, update_by_incident, delete

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

if ($action === 'add') {
    $incident_id = trim($data['incident_id'] ?? ('INC-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(2)), 0, 4)));
    $person_name = trim($data['person_name'] ?? '');
    $event_time = trim($data['event_time'] ?? date('j M Y - g:i A'));
    $location = trim($data['location'] ?? 'Living room');
    $status = trim($data['status'] ?? 'Emergency');
    $details = trim($data['details'] ?? 'Fall event detected');
    $photo_url = trim($data['photo_url'] ?? '');
    $video_url = trim($data['video_url'] ?? '');
    $recording_start_time = trim($data['recording_start_time'] ?? '');
    $recording_end_time = trim($data['recording_end_time'] ?? '');
    $recording_status = trim($data['recording_status'] ?? 'UNAVAILABLE');
    $detection_result = trim($data['detection_result'] ?? '');
    $notification_status = trim($data['notification_status'] ?? '');
    $gps_location = trim($data['gps_location'] ?? '');
    $is_red_dot = isset($data['is_red_dot']) ? ((bool)$data['is_red_dot'] ? 1 : 0) : 1;

    $stmt = $conn->prepare(
        "INSERT INTO fall_records
         (incident_id, user_email, person_name, event_time, location, status, details,
          photo_url, video_url, recording_start_time, recording_end_time, recording_status,
          detection_result, notification_status, gps_location, is_red_dot)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "sssssssssssssssi",
        $incident_id, $email, $person_name, $event_time, $location, $status, $details,
        $photo_url, $video_url, $recording_start_time, $recording_end_time, $recording_status,
        $detection_result, $notification_status, $gps_location, $is_red_dot
    );
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "id" => $stmt->insert_id,
            "incident_id" => $incident_id,
            "message" => "Fall record saved."
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to save fall record."]);
    }
    $stmt->close();

} elseif ($action === 'update_by_incident') {
    $incident_id = trim($data['incident_id'] ?? '');
    if ($incident_id === '') {
        echo json_encode(["success" => false, "message" => "incident_id is required."]);
        exit;
    }

    $fields = [];
    $types = "";
    $params = [];

    $stringCols = [
        'status'               => 'status',
        'details'              => 'details',
        'photo_url'            => 'photo_url',
        'video_url'            => 'video_url',
        'recording_start_time' => 'recording_start_time',
        'recording_end_time'   => 'recording_end_time',
        'recording_status'     => 'recording_status',
        'notification_status'  => 'notification_status',
        'gps_location'         => 'gps_location',
    ];

    foreach ($stringCols as $jsonKey => $colName) {
        if (isset($data[$jsonKey]) && trim((string)$data[$jsonKey]) !== '') {
            $val = trim((string)$data[$jsonKey]);
            $fields[] = "$colName = ?";
            $types .= "s";
            $params[] = $val;
            if ($jsonKey === 'status') {
                $fields[] = "is_red_dot = ?";
                $types .= "i";
                $params[] = (strtolower($val) === 'emergency') ? 1 : 0;
            }
        }
    }

    if (empty($fields)) {
        echo json_encode(["success" => true, "message" => "No fields to update."]);
        exit;
    }

    // Strictly scoped to this single unique incident_id + user_email
    $sql = "UPDATE fall_records SET " . implode(", ", $fields) . " WHERE incident_id = ? AND user_email = ?";
    $types .= "ss";
    $params[] = $incident_id;
    $params[] = $email;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();
    $stmt->close();

    echo json_encode([
        "success" => $ok,
        "message" => $ok ? "Incident updated." : "Failed to update incident."
    ]);

} elseif ($action === 'edit') {
    $id = (int)($data['id'] ?? 0);
    $location = trim($data['location'] ?? '');
    $status = trim($data['status'] ?? 'Resolved');
    $details = trim($data['details'] ?? '');
    $is_red_dot = (strtolower($status) === 'emergency') ? 1 : 0;

    $stmt = $conn->prepare("UPDATE fall_records SET location=?, status=?, details=?, is_red_dot=? WHERE id=? AND user_email=?");
    $stmt->bind_param("sssiis", $location, $status, $details, $is_red_dot, $id, $email);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Fall record updated."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update fall record."]);
    }
    $stmt->close();

} elseif ($action === 'delete') {
    $id = (int)($data['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM fall_records WHERE id=? AND user_email=?");
    $stmt->bind_param("is", $id, $email);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Fall record deleted."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete fall record."]);
    }
    $stmt->close();
}

$conn->close();

?>
