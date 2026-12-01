<?php
/**
 * Fetch User Medications, Dose Logs, and Reminder Preferences
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [
        'medications'    => [],
        'dose_logs'      => [],
        'reminder_prefs' => ['reminders_enabled' => true]
    ], 400);
}

// 1. Fetch active medications
$mStmt = $conn->prepare(
    "SELECT id, user_email, name, dosage, tablet_count, scheduled_time, start_date,
            end_date, frequency, selected_days, instructions, notes, reminder_enabled, is_active, is_taken
     FROM medications
     WHERE user_email = ? AND is_active = 1
     ORDER BY scheduled_time ASC, id ASC"
);
$mStmt->bind_param("s", $email);
$mStmt->execute();
$mRes = $mStmt->get_result();

$medications = [];
while ($row = $mRes->fetch_assoc()) {
    $medications[] = [
        'id'               => (string)$row['id'],
        'name'             => $row['name'],
        'dosage'           => $row['dosage'],
        'tablet_count'     => $row['tablet_count'] ?: '1 tablet',
        'scheduled_time'   => $row['scheduled_time'],
        'time'             => $row['scheduled_time'],
        'start_date'       => $row['start_date'] ?: '',
        'end_date'         => $row['end_date'] ?: '',
        'frequency'        => $row['frequency'] ?: 'DAILY',
        'selected_days'    => $row['selected_days'] ?: '1,2,3,4,5,6,7',
        'instructions'     => $row['instructions'] ?: '',
        'notes'            => $row['notes'] ?: '',
        'reminder_enabled' => (bool)$row['reminder_enabled'],
        'is_active'        => (bool)$row['is_active'],
        'is_taken'         => (bool)$row['is_taken']
    ];
}
$mStmt->close();

// 2. Fetch recorded dose logs (last 60 days)
$lStmt = $conn->prepare(
    "SELECT id, medication_id, medication_name_snapshot, dosage_snapshot, tablet_count_snapshot,
            instructions_snapshot, scheduled_time_snapshot, dose_date, status, actual_taken_time
     FROM medication_dose_history
     WHERE user_email = ?
     ORDER BY dose_date DESC, scheduled_time_snapshot ASC
     LIMIT 300"
);
$lStmt->bind_param("s", $email);
$lStmt->execute();
$lRes = $lStmt->get_result();

$doseLogs = [];
while ($row = $lRes->fetch_assoc()) {
    $doseLogs[] = [
        'id'                       => (string)$row['id'],
        'medication_id'            => (string)$row['medication_id'],
        'medication_name_snapshot' => $row['medication_name_snapshot'],
        'dosage_snapshot'          => $row['dosage_snapshot'],
        'tablet_count_snapshot'    => $row['tablet_count_snapshot'] ?: '1 tablet',
        'instructions_snapshot'    => $row['instructions_snapshot'] ?: '',
        'scheduled_time_snapshot'  => $row['scheduled_time_snapshot'],
        'dose_date'                => $row['dose_date'],
        'status'                   => $row['status'],
        'actual_taken_time'        => $row['actual_taken_time']
    ];
}
$lStmt->close();

// 3. Fetch reminder preferences
$pStmt = $conn->prepare("SELECT reminders_enabled, sound_enabled FROM medication_reminder_prefs WHERE user_email = ?");
$pStmt->bind_param("s", $email);
$pStmt->execute();
$pRes = $pStmt->get_result();

$reminderPrefs = ['reminders_enabled' => true];
if ($pRow = $pRes->fetch_assoc()) {
    $reminderPrefs['reminders_enabled'] = (bool)$pRow['reminders_enabled'];
}
$pStmt->close();

json_response(true, "Medication schedule and logs loaded successfully.", [
    'medications'    => $medications,
    'dose_logs'      => $doseLogs,
    'reminder_prefs' => $reminderPrefs
]);
