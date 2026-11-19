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

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

$safety_status = $data['safety_status'] ?? 'Safe';
$safety_headline = $data['safety_headline'] ?? 'All is well at home.';
$safety_subtext = $data['safety_subtext'] ?? 'Monitoring is active. Your care circle is connected and ready.';
$monitoring_active = isset($data['monitoring_active']) ? (int)$data['monitoring_active'] : 1;
$connected_device = $data['connected_device'] ?? 'Smart Watch Series 9';
$heart_rate = $data['heart_rate'] ?? '72';
$heart_rate_status = $data['heart_rate_status'] ?? 'Within your usual range';
$heart_rate_time = $data['heart_rate_time'] ?? 'Just now';
$blood_oxygen = $data['blood_oxygen'] ?? '98';
$blood_oxygen_status = $data['blood_oxygen_status'] ?? 'Updated 1 min ago';

$stmt = $conn->prepare("INSERT INTO dashboard_vitals 
    (user_email, safety_status, safety_headline, safety_subtext, monitoring_active, connected_device, heart_rate, heart_rate_status, heart_rate_time, blood_oxygen, blood_oxygen_status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
    safety_status=VALUES(safety_status),
    safety_headline=VALUES(safety_headline),
    safety_subtext=VALUES(safety_subtext),
    monitoring_active=VALUES(monitoring_active),
    connected_device=VALUES(connected_device),
    heart_rate=VALUES(heart_rate),
    heart_rate_status=VALUES(heart_rate_status),
    heart_rate_time=VALUES(heart_rate_time),
    blood_oxygen=VALUES(blood_oxygen),
    blood_oxygen_status=VALUES(blood_oxygen_status)");

$stmt->bind_param("ssssissssss", 
    $email, 
    $safety_status, 
    $safety_headline, 
    $safety_subtext, 
    $monitoring_active, 
    $connected_device, 
    $heart_rate, 
    $heart_rate_status, 
    $heart_rate_time, 
    $blood_oxygen, 
    $blood_oxygen_status
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Dashboard vitals updated successfully."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update dashboard: " . $conn->error
    ]);
}

$stmt->close();
$conn->close();

?>
