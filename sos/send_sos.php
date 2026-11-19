<?php

include("../config/config.php");
include("../config/sos_providers.php");

header("Content-Type: application/json");

$raw = file_get_contents("php://input");
$data = $_POST;
if (empty($data)) {
    $data = json_decode($raw, true);
}
if (!is_array($data)) {
    $data = [];
}

$email        = trim($data['email'] ?? '');
$userName     = trim($data['user_name'] ?? '');
$customMsg    = trim($data['message'] ?? 'Emergency SOS triggered! Immediate assistance needed.');
$lat          = isset($data['latitude']) && $data['latitude'] !== '' && $data['latitude'] !== null ? (float)$data['latitude'] : null;
$lng          = isset($data['longitude']) && $data['longitude'] !== '' && $data['longitude'] !== null ? (float)$data['longitude'] : null;
$locationText = trim($data['location_text'] ?? '');

if ($email === '') {
    echo json_encode([
        "success" => false,
        "delivery_status" => "INVALID_REQUEST",
        "message" => "User email is required."
    ]);
    exit;
}

if ($userName === '') {
    $userName = $email;
}

// 1. Server-side cooldown check (30 seconds) to prevent accidental repeated SOS alerts
$cooldownSeconds = 30;
$cdStmt = $conn->prepare(
    "SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
     FROM sos_alerts
     WHERE user_email = ?
     ORDER BY id DESC
     LIMIT 1"
);
$cdStmt->bind_param("s", $email);
$cdStmt->execute();
$cdRes = $cdStmt->get_result();
if ($cdRow = $cdRes->fetch_assoc()) {
    $elapsed = (int)$cdRow['elapsed'];
    if ($elapsed >= 0 && $elapsed < $cooldownSeconds) {
        $remaining = $cooldownSeconds - $elapsed;
        $cdStmt->close();
        $conn->close();
        echo json_encode([
            "success" => false,
            "delivery_status" => "COOLDOWN",
            "cooldown_remaining" => $remaining,
            "message" => "Please wait $remaining seconds before sending another SOS alert."
        ]);
        exit;
    }
}
$cdStmt->close();

// 2. Fetch all emergency contacts for this logged-in user
$cStmt = $conn->prepare(
    "SELECT id, contact_name, country_code, phone_number, relationship, is_primary, fcm_token
     FROM emergency_contacts
     WHERE user_email = ?
     ORDER BY is_primary DESC, id ASC"
);
$cStmt->bind_param("s", $email);
$cStmt->execute();
$cRes = $cStmt->get_result();
$contacts = [];
while ($row = $cRes->fetch_assoc()) {
    $contacts[] = $row;
}
$cStmt->close();

if (count($contacts) === 0) {
    $conn->close();
    echo json_encode([
        "success" => false,
        "delivery_status" => "NO_CONTACTS",
        "delivered_count" => 0,
        "total_contacts" => 0,
        "message" => "No emergency contacts saved. Add at least one emergency contact before sending an SOS alert."
    ]);
    exit;
}

// 3. Build full emergency alert message with name, timestamp, and GPS location
$timestampStr = date("Y-m-d h:i:s A");
if ($lat !== null && $lng !== null) {
    $mapsLink = sprintf("https://maps.google.com/?q=%.6f,%.6f", $lat, $lng);
    if ($locationText === '') {
        $locationText = sprintf("GPS: %.5f, %.5f (%s)", $lat, $lng, $mapsLink);
    }
} else {
    if ($locationText === '') {
        $locationText = "Location unavailable (permission not granted)";
    }
}

$fullAlertText = "SOS EMERGENCY ALERT from $userName!\n"
    . "$customMsg\n"
    . "Time: $timestampStr\n"
    . "Location: $locationText";

// 4. Insert initial SOS alert record in database
$totalContacts = count($contacts);
$insAlert = $conn->prepare(
    "INSERT INTO sos_alerts
     (user_email, user_name, message, latitude, longitude, location_text, total_contacts, delivered_count, failed_count, delivery_status, provider_summary)
     VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 'PENDING', '')"
);
$insAlert->bind_param("sssddsi", $email, $userName, $fullAlertText, $lat, $lng, $locationText, $totalContacts);
if (!$insAlert->execute()) {
    $insAlert->close();
    $conn->close();
    echo json_encode([
        "success" => false,
        "delivery_status" => "DB_ERROR",
        "message" => "Failed to record SOS event in database."
    ]);
    exit;
}
$sosAlertId = $insAlert->insert_id;
$insAlert->close();

// 5. Attempt REAL provider delivery (FCM Push and/or SMS Gateway) for each contact
$cfg = get_sos_provider_config();
$smsConfigured = ($cfg['twilio_sid'] !== '' && $cfg['twilio_token'] !== '' && $cfg['twilio_from'] !== '')
    || ($cfg['fast2sms_key'] !== '');
$fcmConfigured = ($cfg['fcm_project_id'] !== '' && $cfg['fcm_access_token'] !== '')
    || ($cfg['fcm_server_key'] !== '');

$deliveredCount = 0;
$failedCount = 0;
$notConfiguredCount = 0;
$deliveryResults = [];

$insDel = $conn->prepare(
    "INSERT INTO sos_alert_deliveries
     (sos_alert_id, contact_id, contact_name, contact_phone, channel, status, provider_response)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

foreach ($contacts as $contact) {
    $contactId    = (int)$contact['id'];
    $contactName  = $contact['contact_name'];
    $e164Phone    = trim($contact['country_code']) . preg_replace('/\D+/', '', $contact['phone_number']);
    $fcmToken     = trim((string)($contact['fcm_token'] ?? ''));

    $contactDelivered = false;
    $channelUsed = 'NONE';
    $finalStatus = 'NOT_CONFIGURED';
    $providerResponse = '';

    // Try FCM push first if contact has a registered device token
    if ($fcmToken !== '') {
        $fcmRes = send_fcm_push_real(
            $cfg,
            $fcmToken,
            "SOS Emergency: $userName",
            $fullAlertText,
            [
                'type' => 'SOS_EMERGENCY',
                'sos_alert_id' => (string)$sosAlertId,
                'user_name' => $userName,
                'timestamp' => $timestampStr,
                'location' => $locationText,
            ]
        );
        if ($fcmRes['delivered']) {
            $contactDelivered = true;
            $channelUsed = 'FCM';
            $finalStatus = 'DELIVERED';
            $providerResponse = $fcmRes['response'];
        } else {
            $channelUsed = 'FCM';
            $finalStatus = $fcmRes['status'];
            $providerResponse = $fcmRes['response'];
        }
    }

    // Try SMS Gateway (Twilio / Fast2SMS) if not yet delivered via FCM
    if (!$contactDelivered) {
        $smsRes = send_sms_real($cfg, $e164Phone, $fullAlertText);
        if ($smsRes['delivered']) {
            $contactDelivered = true;
            $channelUsed = 'SMS';
            $finalStatus = 'DELIVERED';
            $providerResponse = $smsRes['response'];
        } else {
            $channelUsed = $smsConfigured ? 'SMS' : ($fcmToken !== '' ? 'FCM' : 'NONE');
            $finalStatus = $smsRes['status'];
            $providerResponse = $smsRes['response'];
        }
    }

    if ($contactDelivered) {
        $deliveredCount++;
    } elseif ($finalStatus === 'NOT_CONFIGURED') {
        $notConfiguredCount++;
        $failedCount++;
    } else {
        $failedCount++;
    }

    $insDel->bind_param("iisssss", $sosAlertId, $contactId, $contactName, $e164Phone, $channelUsed, $finalStatus, $providerResponse);
    $insDel->execute();

    $deliveryResults[] = [
        "contact_id" => $contactId,
        "contact_name" => $contactName,
        "contact_phone" => $e164Phone,
        "channel" => $channelUsed,
        "status" => $finalStatus,
        "provider_response" => $providerResponse,
    ];
}
$insDel->close();

// 6. Determine honest overall status — NEVER claim delivered unless provider confirmed!
if ($deliveredCount === $totalContacts && $totalContacts > 0) {
    $overallStatus = 'DELIVERED';
    $userMessage = "Emergency SOS alert delivered to all $deliveredCount emergency contact(s).";
    $apiSuccess = true;
} elseif ($deliveredCount > 0) {
    $overallStatus = 'PARTIAL';
    $userMessage = "Emergency SOS alert delivered to $deliveredCount of $totalContacts contacts ($failedCount failed).";
    $apiSuccess = true;
} elseif ($notConfiguredCount === $totalContacts && !$smsConfigured && !$fcmConfigured) {
    $overallStatus = 'NOT_CONFIGURED';
    $userMessage = "Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.";
    $apiSuccess = false;
} else {
    $overallStatus = 'FAILED';
    $firstErr = $deliveryResults[0]['provider_response'] ?? 'Notification provider rejected the request.';
    $userMessage = "Alert could not be sent to your emergency contacts: $firstErr";
    $apiSuccess = false;
}

$updAlert = $conn->prepare(
    "UPDATE sos_alerts
     SET delivered_count = ?, failed_count = ?, delivery_status = ?, provider_summary = ?
     WHERE id = ? AND user_email = ?"
);
$updAlert->bind_param("iissis", $deliveredCount, $failedCount, $overallStatus, $userMessage, $sosAlertId, $email);
$updAlert->execute();
$updAlert->close();

echo json_encode([
    "success" => $apiSuccess,
    "sos_alert_id" => $sosAlertId,
    "delivery_status" => $overallStatus,
    "delivered_count" => $deliveredCount,
    "failed_count" => $failedCount,
    "total_contacts" => $totalContacts,
    "timestamp" => $timestampStr,
    "location_text" => $locationText,
    "message" => $userMessage,
    "deliveries" => $deliveryResults
]);

$conn->close();

?>

