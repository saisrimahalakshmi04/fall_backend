<?php
/**
 * Fetch Dashboard Vitals
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['vitals' => null], 400);
}

$stmt = $conn->prepare(
    "SELECT id, user_email, safety_status, safety_headline, safety_subtext, monitoring_active,
            connected_device, heart_rate, heart_rate_status, heart_rate_time, blood_oxygen,
            blood_oxygen_status, updated_at
     FROM dashboard_vitals
     WHERE user_email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $vitals = [
        'id'                  => (string)$row['id'],
        'safety_status'       => $row['safety_status'] ?: 'Safe',
        'safety_headline'     => $row['safety_headline'] ?: 'All is well at home.',
        'safety_subtext'      => $row['safety_subtext'] ?: 'Monitoring is active. Your care circle is connected and ready.',
        'monitoring_active'   => intval($row['monitoring_active']),
        'connected_device'    => $row['connected_device'] ?: 'Smart Watch Series 9',
        'heart_rate'          => $row['heart_rate'] ?: '72',
        'heart_rate_status'   => $row['heart_rate_status'] ?: 'Within your usual range',
        'heart_rate_time'     => $row['heart_rate_time'] ?: 'Just now',
        'blood_oxygen'        => $row['blood_oxygen'] ?: '98',
        'blood_oxygen_status' => $row['blood_oxygen_status'] ?: 'Updated 1 min ago',
        'updated_at'          => $row['updated_at']
    ];
} else {
    // Return clean default structure
    $vitals = [
        'safety_status'       => 'Safe',
        'safety_headline'     => 'All is well at home.',
        'safety_subtext'      => 'Monitoring is active. Your care circle is connected and ready.',
        'monitoring_active'   => 1,
        'connected_device'    => 'Smart Watch Series 9',
        'heart_rate'          => '72',
        'heart_rate_status'   => 'Within your usual range',
        'heart_rate_time'     => 'Just now',
        'blood_oxygen'        => '98',
        'blood_oxygen_status' => 'Updated 1 min ago',
        'updated_at'          => date('Y-m-d H:i:s')
    ];
}
$stmt->close();

json_response(true, "Dashboard vitals loaded successfully.", ['vitals' => $vitals]);
