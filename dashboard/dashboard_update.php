<?php
/**
 * Update Dashboard Vitals
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

$safetyStatus = trim($data['safety_status'] ?? 'Safe');
$safetyHeadline = trim($data['safety_headline'] ?? 'All is well at home.');
$safetySubtext = trim($data['safety_subtext'] ?? 'Monitoring is active.');
$monitoringActive = isset($data['monitoring_active']) ? intval($data['monitoring_active']) : 1;
$connectedDevice = trim($data['connected_device'] ?? 'Smart Watch Series 9');
$heartRate = trim($data['heart_rate'] ?? '72');
$heartRateStatus = trim($data['heart_rate_status'] ?? 'Within your usual range');
$heartRateTime = trim($data['heart_rate_time'] ?? 'Just now');
$bloodOxygen = trim($data['blood_oxygen'] ?? '98');
$bloodOxygenStatus = trim($data['blood_oxygen_status'] ?? 'Updated 1 min ago');

$stmt = $conn->prepare(
    "INSERT INTO dashboard_vitals (
        user_email, safety_status, safety_headline, safety_subtext,
        monitoring_active, connected_device, heart_rate, heart_rate_status,
        heart_rate_time, blood_oxygen, blood_oxygen_status, updated_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE 
        safety_status = VALUES(safety_status),
        safety_headline = VALUES(safety_headline),
        safety_subtext = VALUES(safety_subtext),
        monitoring_active = VALUES(monitoring_active),
        connected_device = VALUES(connected_device),
        heart_rate = VALUES(heart_rate),
        heart_rate_status = VALUES(heart_rate_status),
        heart_rate_time = VALUES(heart_rate_time),
        blood_oxygen = VALUES(blood_oxygen),
        blood_oxygen_status = VALUES(blood_oxygen_status),
        updated_at = NOW()"
);

$stmt->bind_param(
    "ssssissssss",
    $email, $safetyStatus, $safetyHeadline, $safetySubtext,
    $monitoringActive, $connectedDevice, $heartRate, $heartRateStatus,
    $heartRateTime, $bloodOxygen, $bloodOxygenStatus
);

if ($stmt->execute()) {
    $stmt->close();
    json_response(true, "Dashboard vitals updated successfully.");
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to update dashboard vitals: " . $err, [], 500);
}
