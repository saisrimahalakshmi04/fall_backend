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
        "message" => "Email is required."
    ]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM dashboard_vitals WHERE user_email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $vitals = $result->fetch_assoc();
    echo json_encode([
        "success" => true,
        "vitals" => $vitals
    ]);
} else {
    // Seed default record for user
    $insert = $conn->prepare("INSERT INTO dashboard_vitals (user_email, safety_status, safety_headline, safety_subtext, monitoring_active, connected_device, heart_rate, heart_rate_status, heart_rate_time, blood_oxygen, blood_oxygen_status) VALUES (?, 'Safe', 'All is well at home.', 'Monitoring is active. Your care circle is connected and ready.', 1, 'Smart Watch Series 9', '72', 'Within your usual range', 'Just now', '98', 'Updated 1 min ago')");
    $insert->bind_param("s", $email);
    $insert->execute();
    $insert->close();

    $stmt2 = $conn->prepare("SELECT * FROM dashboard_vitals WHERE user_email = ?");
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $vitals = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();

    echo json_encode([
        "success" => true,
        "vitals" => $vitals
    ]);
}

$stmt->close();
$conn->close();

?>
