<?php
/**
 * Dispatch SOS Emergency Alert
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$userName = trim($data['user_name'] ?? '');
$message = trim($data['message'] ?? 'Emergency SOS triggered! I need immediate assistance.');
$latitude = isset($data['latitude']) && is_numeric($data['latitude']) ? floatval($data['latitude']) : null;
$longitude = isset($data['longitude']) && is_numeric($data['longitude']) ? floatval($data['longitude']) : null;
$locationText = trim($data['location_text'] ?? 'Location unavailable');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [
        'delivery_status' => 'INVALID_REQUEST'
    ], 400);
}

// 1. Fetch user name if not provided
if (empty($userName)) {
    $uStmt = $conn->prepare("SELECT fullname FROM users WHERE email = ?");
    $uStmt->bind_param("s", $email);
    $uStmt->execute();
    $uRes = $uStmt->get_result();
    if ($uRow = $uRes->fetch_assoc()) {
        $userName = $uRow['fullname'];
    }
    $uStmt->close();
    if (empty($userName)) {
        $userName = $email;
    }
}

// 2. Fetch emergency contacts for this user
$cStmt = $conn->prepare("SELECT id, contact_name, country_code, phone_number FROM emergency_contacts WHERE user_email = ?");
$cStmt->bind_param("s", $email);
$cStmt->execute();
$cRes = $cStmt->get_result();

$contacts = [];
while ($row = $cRes->fetch_assoc()) {
    $contacts[] = $row;
}
$cStmt->close();

$totalContacts = count($contacts);

if ($totalContacts === 0) {
    json_response(false, "No emergency contacts configured. Please add contacts to your care circle.", [
        'delivery_status' => 'NO_CONTACTS',
        'delivered_count' => 0,
        'total_contacts'  => 0,
        'cooldown_remaining' => 0
    ]);
}

// In Phase 1: AI & SMS/FCM outbound dispatch will be enabled in Phase 2.
// We record the alert and set status to NOT_CONFIGURED.
$deliveryStatus = 'NOT_CONFIGURED';
$providerSummary = 'Phase 1: Database logging active. SMS/FCM external gateways scheduled for Phase 2.';

$insStmt = $conn->prepare(
    "INSERT INTO sos_alerts (user_email, user_name, message, latitude, longitude, location_text, total_contacts, delivered_count, failed_count, delivery_status, provider_summary)
     VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)"
);
$insStmt->bind_param("sssddsiss", $email, $userName, $message, $latitude, $longitude, $locationText, $totalContacts, $deliveryStatus, $providerSummary);
$insStmt->execute();
$alertId = $insStmt->insert_id;
$insStmt->close();

// Record deliveries
$deliveries = [];
$delStmt = $conn->prepare(
    "INSERT INTO sos_alert_deliveries (sos_alert_id, contact_id, contact_name, contact_phone, channel, status, provider_response)
     VALUES (?, ?, ?, ?, 'SMS', 'NOT_CONFIGURED', 'Scheduled for Phase 2 integration')"
);

foreach ($contacts as $c) {
    $cId = intval($c['id']);
    $cName = $c['contact_name'];
    $fullPhone = trim(($c['country_code'] ?: '+91') . ' ' . $c['phone_number']);
    
    $delStmt->bind_param("iiss", $alertId, $cId, $cName, $fullPhone);
    $delStmt->execute();

    $deliveries[] = [
        'contact_id'        => (string)$cId,
        'contact_name'      => $cName,
        'contact_phone'     => $fullPhone,
        'channel'           => 'SMS',
        'status'            => 'NOT_CONFIGURED',
        'provider_response' => 'Scheduled for Phase 2 integration'
    ];
}
$delStmt->close();

// Insert notification record for timeline
$nStmt = $conn->prepare(
    "INSERT INTO notifications (user_email, title, description, time_text, tag_text, tag_type, is_read)
     VALUES (?, 'SOS shared with care circle', ?, ?, 'Emergency', 'EMERGENCY', 0)"
);
$timeText = date('h:i A');
$notifDesc = "SOS triggered at $locationText. Alert queued for {$totalContacts} contact(s).";
$nStmt->bind_param("sss", $email, $notifDesc, $timeText);
$nStmt->execute();
$nStmt->close();

// Update dashboard vitals safety status
$dashStmt = $conn->prepare(
    "INSERT INTO dashboard_vitals (user_email, safety_status, safety_headline, safety_subtext, updated_at)
     VALUES (?, 'Emergency', 'SOS Emergency Alert Triggered', ?, NOW())
     ON DUPLICATE KEY UPDATE 
        safety_status = 'Emergency',
        safety_headline = 'SOS Emergency Alert Triggered',
        safety_subtext = VALUES(safety_subtext),
        updated_at = NOW()"
);
$dashDesc = "SOS triggered at $locationText on " . date('Y-m-d H:i:s');
$dashStmt->bind_param("ss", $email, $dashDesc);
$dashStmt->execute();
$dashStmt->close();

json_response(true, "SOS alert logged successfully. SMS/FCM outbound gateway is scheduled for Phase 2.", [
    'delivery_status'    => $deliveryStatus,
    'delivered_count'    => 0,
    'total_contacts'     => $totalContacts,
    'sos_alert_id'       => (string)$alertId,
    'cooldown_remaining' => 0,
    'timestamp'          => date('Y-m-d H:i:s'),
    'location_text'      => $locationText,
    'deliveries'         => $deliveries
]);
