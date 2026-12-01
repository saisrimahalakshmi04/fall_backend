<?php
/**
 * Fetch SOS Alert History
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['sos_history' => []], 400);
}

$stmt = $conn->prepare(
    "SELECT id, user_name, message, location_text, total_contacts, delivered_count, failed_count, delivery_status, provider_summary, created_at
     FROM sos_alerts
     WHERE user_email = ?
     ORDER BY id DESC
     LIMIT 100"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

$history = [];
while ($row = $res->fetch_assoc()) {
    $history[] = [
        'id'               => (string)$row['id'],
        'user_name'        => $row['user_name'],
        'message'          => $row['message'],
        'location_text'    => $row['location_text'] ?: 'Location unavailable',
        'total_contacts'   => intval($row['total_contacts']),
        'delivered_count'  => intval($row['delivered_count']),
        'failed_count'     => intval($row['failed_count']),
        'delivery_status'  => $row['delivery_status'],
        'provider_summary' => $row['provider_summary'] ?: '',
        'created_at'       => $row['created_at']
    ];
}
$stmt->close();

json_response(true, "SOS alert history retrieved successfully.", ['sos_history' => $history]);
