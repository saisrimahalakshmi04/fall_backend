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

// 1. Fetch active medications strictly for this user (no hardcoded sample seeding)
$stmt = $conn->prepare(
    "SELECT id, name, dosage, tablet_count, scheduled_time, start_date, end_date,
            frequency, selected_days, instructions, notes, reminder_enabled, is_active, is_taken, taken_at
     FROM medications
     WHERE user_email = ? AND is_active = 1
     ORDER BY id ASC"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$medications = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['reminder_enabled'] = (bool)$row['reminder_enabled'];
    $row['is_active'] = (bool)$row['is_active'];
    $row['is_taken'] = (bool)$row['is_taken'];
    $row['tablet_count'] = $row['tablet_count'] ?: '1 tablet';
    $row['frequency'] = $row['frequency'] ?: 'DAILY';
    $row['selected_days'] = $row['selected_days'] ?: '1,2,3,4,5,6,7';
    $row['notes'] = $row['notes'] ?? '';
    $row['instructions'] = $row['instructions'] ?? '';
    $row['start_date'] = $row['start_date'] ?? '';
    $row['end_date'] = $row['end_date'] ?? '';
    $medications[] = $row;
}
$stmt->close();

// 2. Fetch dose history strictly for this user (preserves deleted/edited medication snapshots)
$logStmt = $conn->prepare(
    "SELECT id, medication_id, medication_name_snapshot, dosage_snapshot, tablet_count_snapshot,
            instructions_snapshot, scheduled_time_snapshot, dose_date, status, actual_taken_time
     FROM medication_dose_history
     WHERE user_email = ?
     ORDER BY dose_date DESC, id DESC"
);
$logStmt->bind_param("s", $email);
$logStmt->execute();
$logRes = $logStmt->get_result();

$doseLogs = [];
while ($log = $logRes->fetch_assoc()) {
    $log['id'] = (int)$log['id'];
    $log['medication_id'] = (int)$log['medication_id'];
    $doseLogs[] = $log;
}
$logStmt->close();

// 3. Fetch reminder preferences for this user
$prefStmt = $conn->prepare(
    "SELECT reminders_enabled, sound_enabled FROM medication_reminder_prefs WHERE user_email = ?"
);
$prefStmt->bind_param("s", $email);
$prefStmt->execute();
$prefRes = $prefStmt->get_result();
$prefs = [
    "reminders_enabled" => true,
    "sound_enabled" => true
];
if ($prefRow = $prefRes->fetch_assoc()) {
    $prefs["reminders_enabled"] = (bool)$prefRow['reminders_enabled'];
    $prefs["sound_enabled"] = (bool)$prefRow['sound_enabled'];
}
$prefStmt->close();

echo json_encode([
    "success" => true,
    "medications" => $medications,
    "dose_logs" => $doseLogs,
    "reminder_prefs" => $prefs
]);

$conn->close();

?>
