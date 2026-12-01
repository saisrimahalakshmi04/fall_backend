<?php
/**
 * Medication Save Handler (Add, Edit, Delete, Record Dose / Set Dose Status, Set Reminder Preferences)
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$action = strtolower(trim($data['action'] ?? 'add'));
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

switch ($action) {
    case 'add':
        $name = trim($data['name'] ?? '');
        $dosage = trim($data['dosage'] ?? '');
        $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
        $scheduledTime = trim($data['scheduled_time'] ?? '08:00 AM');
        $startDate = trim($data['start_date'] ?? date('Y-m-d'));
        $endDate = trim($data['end_date'] ?? '');
        $frequency = trim($data['frequency'] ?? 'DAILY');
        $selectedDays = trim($data['selected_days'] ?? '1,2,3,4,5,6,7');
        $instructions = trim($data['instructions'] ?? '');
        $notes = trim($data['notes'] ?? '');
        $reminderEnabled = !empty($data['reminder_enabled']) ? 1 : 0;

        if (empty($name)) {
            json_response(false, "Medication name is required.", [], 400);
        }

        $stmt = $conn->prepare(
            "INSERT INTO medications (
                user_email, name, dosage, tablet_count, scheduled_time, start_date,
                end_date, frequency, selected_days, instructions, notes, reminder_enabled, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
        );
        $stmt->bind_param(
            "sssssssssssi",
            $email, $name, $dosage, $tabletCount, $scheduledTime, $startDate,
            $endDate, $frequency, $selectedDays, $instructions, $notes, $reminderEnabled
        );

        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            json_response(true, "Medication added successfully.", ['id' => (string)$newId]);
        } else {
            $err = $conn->error;
            $stmt->close();
            json_response(false, "Failed to save medication: " . $err, [], 500);
        }
        break;

    case 'edit':
        $id = intval($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $dosage = trim($data['dosage'] ?? '');
        $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
        $scheduledTime = trim($data['scheduled_time'] ?? '08:00 AM');
        $startDate = trim($data['start_date'] ?? date('Y-m-d'));
        $endDate = trim($data['end_date'] ?? '');
        $frequency = trim($data['frequency'] ?? 'DAILY');
        $selectedDays = trim($data['selected_days'] ?? '1,2,3,4,5,6,7');
        $instructions = trim($data['instructions'] ?? '');
        $notes = trim($data['notes'] ?? '');
        $reminderEnabled = !empty($data['reminder_enabled']) ? 1 : 0;

        if ($id <= 0) {
            json_response(false, "Valid medication ID required.", [], 400);
        }

        $stmt = $conn->prepare(
            "UPDATE medications
             SET name = ?, dosage = ?, tablet_count = ?, scheduled_time = ?,
                 start_date = ?, end_date = ?, frequency = ?, selected_days = ?,
                 instructions = ?, notes = ?, reminder_enabled = ?
             WHERE id = ? AND user_email = ?"
        );
        $stmt->bind_param(
            "ssssssssssiis",
            $name, $dosage, $tabletCount, $scheduledTime,
            $startDate, $endDate, $frequency, $selectedDays,
            $instructions, $notes, $reminderEnabled, $id, $email
        );
        $stmt->execute();
        $stmt->close();

        json_response(true, "Medication updated successfully.");
        break;

    case 'delete':
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(false, "Valid medication ID required.", [], 400);
        }

        // Soft-delete to preserve dose history integrity
        $stmt = $conn->prepare("UPDATE medications SET is_active = 0 WHERE id = ? AND user_email = ?");
        $stmt->bind_param("is", $id, $email);
        $stmt->execute();
        $stmt->close();

        json_response(true, "Medication deleted.");
        break;

    case 'record_dose':
    case 'set_dose_status':
    case 'toggle_taken':
        $medicationId = intval($data['medication_id'] ?? $data['id'] ?? 0);
        $doseDate = trim($data['date'] ?? $data['dose_date'] ?? date('Y-m-d'));
        $status = strtoupper(trim($data['status'] ?? 'TAKEN'));
        $actualTaken = trim($data['actual_taken_time'] ?? '');
        $medName = trim($data['name'] ?? $data['medication_name'] ?? '');
        $dosage = trim($data['dosage'] ?? '');
        $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
        $instructions = trim($data['instructions'] ?? '');
        $scheduledTime = trim($data['scheduled_time'] ?? '08:00 AM');

        if ($medicationId <= 0) {
            json_response(false, "Valid medication ID required.", [], 400);
        }

        // Fetch medication name and dosage snapshot if missing
        if (empty($medName) || empty($dosage)) {
            $lookup = $conn->prepare("SELECT name, dosage, tablet_count, instructions, scheduled_time FROM medications WHERE id = ?");
            $lookup->bind_param("i", $medicationId);
            $lookup->execute();
            $lRes = $lookup->get_result();
            if ($mRow = $lRes->fetch_assoc()) {
                if (empty($medName)) $medName = $mRow['name'];
                if (empty($dosage)) $dosage = $mRow['dosage'];
                if (empty($tabletCount)) $tabletCount = $mRow['tablet_count'];
                if (empty($instructions)) $instructions = $mRow['instructions'];
                if (empty($scheduledTime)) $scheduledTime = $mRow['scheduled_time'];
            }
            $lookup->close();
        }

        if (empty($actualTaken) && $status === 'TAKEN') {
            $actualTaken = date('Y-m-d h:i A');
        }

        $stmt = $conn->prepare(
            "INSERT INTO medication_dose_history (
                medication_id, user_email, medication_name_snapshot, dosage_snapshot,
                tablet_count_snapshot, instructions_snapshot, scheduled_time_snapshot,
                dose_date, status, actual_taken_time
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                status = VALUES(status),
                actual_taken_time = VALUES(actual_taken_time),
                recorded_at = CURRENT_TIMESTAMP"
        );
        $stmt->bind_param(
            "isssssssss",
            $medicationId, $email, $medName, $dosage,
            $tabletCount, $instructions, $scheduledTime,
            $doseDate, $status, $actualTaken
        );
        $stmt->execute();
        $stmt->close();

        json_response(true, "Dose logged successfully.", [
            'status' => $status,
            'actual_taken_time' => $actualTaken
        ]);
        break;

    case 'set_reminders':
    case 'save_prefs':
        $enabled = !empty($data['reminders_enabled']) ? 1 : 0;
        $stmt = $conn->prepare(
            "INSERT INTO medication_reminder_prefs (user_email, reminders_enabled)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE reminders_enabled = VALUES(reminders_enabled)"
        );
        $stmt->bind_param("si", $email, $enabled);
        $stmt->execute();
        $stmt->close();

        json_response(true, "Reminder preferences updated.", [
            'reminders_enabled' => (bool)$enabled
        ]);
        break;

    default:
        json_response(false, "Unsupported action: $action", [], 400);
}
