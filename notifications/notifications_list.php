<?php
/**
 * List Notifications
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['notifications' => []], 400);
}

$stmt = $conn->prepare(
    "SELECT id, user_email, title, description, time_text, tag_text, tag_type, is_read, created_at
     FROM notifications
     WHERE user_email = ?
     ORDER BY id DESC
     LIMIT 100"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

$notifications = [];
while ($row = $res->fetch_assoc()) {
    $notifications[] = [
        'id'          => (string)$row['id'],
        'title'       => $row['title'],
        'description' => $row['description'] ?: '',
        'time_text'   => $row['time_text'],
        'tag_text'    => $row['tag_text'] ?: 'Emergency',
        'tag_type'    => $row['tag_type'] ?: 'EMERGENCY',
        'is_read'     => (bool)$row['is_read'],
        'created_at'  => $row['created_at']
    ];
}
$stmt->close();

json_response(true, "Notifications retrieved successfully.", ['notifications' => $notifications]);
