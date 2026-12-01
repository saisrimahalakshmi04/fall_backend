<?php
/**
 * Fetch Fall Incident History
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['records' => []], 400);
}

$stmt = $conn->prepare(
    "SELECT id, incident_id, user_email, person_name, event_time, location, status, details,
            photo_url, video_url, recording_start_time, recording_end_time, recording_status,
            detection_result, notification_status, gps_location, is_red_dot, created_at,
            source_type, camera_id, acknowledged_by, acknowledged_at, resolved_by, resolved_at, resolution_notes
     FROM fall_records
     WHERE user_email = ?
     ORDER BY id DESC
     LIMIT 200"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

$records = [];
while ($row = $res->fetch_assoc()) {
    $records[] = [
        'id'                   => (string)$row['id'],
        'incident_id'          => $row['incident_id'],
        'user_email'           => $row['user_email'],
        'person_name'          => $row['person_name'] ?: '',
        'event_time'           => $row['event_time'],
        'location'             => $row['location'],
        'status'               => $row['status'] ?: 'Emergency',
        'details'              => $row['details'] ?: '',
        'photo_url'            => $row['photo_url'] ?: '',
        'video_url'            => $row['video_url'] ?: '',
        'recording_start_time' => $row['recording_start_time'] ?: '',
        'recording_end_time'   => $row['recording_end_time'] ?: '',
        'recording_status'     => $row['recording_status'] ?: 'UNAVAILABLE',
        'detection_result'     => $row['detection_result'] ?: '',
        'notification_status'  => $row['notification_status'] ?: '',
        'gps_location'         => $row['gps_location'] ?: '',
        'is_red_dot'           => (bool)$row['is_red_dot'],
        'source_type'          => $row['source_type'] ?: 'PHONE_CAMERA',
        'camera_id'            => $row['camera_id'],
        'acknowledged_by'      => $row['acknowledged_by'],
        'acknowledged_at'      => $row['acknowledged_at'],
        'resolved_by'          => $row['resolved_by'],
        'resolved_at'          => $row['resolved_at'],
        'resolution_notes'     => $row['resolution_notes'],
        'created_at'           => $row['created_at']
    ];
}
$stmt->close();

json_response(true, "Fall incidents retrieved successfully.", ['records' => $records]);
