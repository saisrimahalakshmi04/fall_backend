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
$action = trim($data['action'] ?? 'add'); // add, edit, delete, set_dose_status, toggle_taken, save_prefs

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

if ($action === 'add') {
    $name = trim($data['name'] ?? '');
    $dosage = trim($data['dosage'] ?? '');
    $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
    $scheduledTime = trim($data['scheduled_time'] ?? '08:00 AM');
    $startDate = trim($data['start_date'] ?? date("Y-m-d"));
    $endDate = trim($data['end_date'] ?? '');
    $frequency = strtoupper(trim($data['frequency'] ?? 'DAILY'));
    $selectedDays = trim($data['selected_days'] ?? '1,2,3,4,5,6,7');
    $instructions = trim($data['instructions'] ?? '');
    $notes = trim($data['notes'] ?? '');
    $reminderEnabled = isset($data['reminder_enabled']) ? ((int)((bool)$data['reminder_enabled'])) : 1;

    if ($name === '') {
        echo json_encode(["success" => false, "message" => "Medication name is required."]);
        exit;
    }
    if ($dosage === '') {
        echo json_encode(["success" => false, "message" => "Dosage is required."]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO medications
         (user_email, name, dosage, tablet_count, scheduled_time, start_date, end_date, frequency, selected_days, instructions, notes, reminder_enabled, is_active, is_taken)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)"
    );
    $stmt->bind_param(
        "sssssssssssi",
        $email, $name, $dosage, $tabletCount, $scheduledTime, $startDate, $endDate,
        $frequency, $selectedDays, $instructions, $notes, $reminderEnabled
    );

    if ($stmt->execute()) {
        $newId = $stmt->insert_id;

        // Sync to medication_schedules table
        $sched = $conn->prepare(
            "INSERT INTO medication_schedules
             (medication_id, user_email, scheduled_time, frequency, selected_days, start_date, end_date, reminder_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               scheduled_time = VALUES(scheduled_time),
               frequency = VALUES(frequency),
               selected_days = VALUES(selected_days),
               start_date = VALUES(start_date),
               end_date = VALUES(end_date),
               reminder_enabled = VALUES(reminder_enabled)"
        );
        $sched->bind_param(
            "issssssi",
            $newId, $email, $scheduledTime, $frequency, $selectedDays, $startDate, $endDate, $reminderEnabled
        );
        $sched->execute();
        $sched->close();

        echo json_encode([
            "success" => true,
            "id" => $newId,
            "message" => "Medication added successfully."
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to add medication."]);
    }
    $stmt->close();

} elseif ($action === 'edit') {
    $id = (int)($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $dosage = trim($data['dosage'] ?? '');
    $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
    $scheduledTime = trim($data['scheduled_time'] ?? '');
    $startDate = trim($data['start_date'] ?? '');
    $endDate = trim($data['end_date'] ?? '');
    $frequency = strtoupper(trim($data['frequency'] ?? 'DAILY'));
    $selectedDays = trim($data['selected_days'] ?? '1,2,3,4,5,6,7');
    $instructions = trim($data['instructions'] ?? '');
    $notes = trim($data['notes'] ?? '');
    $reminderEnabled = isset($data['reminder_enabled']) ? ((int)((bool)$data['reminder_enabled'])) : 1;

    if ($id <= 0 || $name === '' || $dosage === '') {
        echo json_encode(["success" => false, "message" => "Valid medication ID, name, and dosage are required."]);
        exit;
    }

    // Update medication definition only; DO NOT overwrite medication_dose_history snapshots!
    $stmt = $conn->prepare(
        "UPDATE medications
         SET name=?, dosage=?, tablet_count=?, scheduled_time=?, start_date=?, end_date=?,
             frequency=?, selected_days=?, instructions=?, notes=?, reminder_enabled=?
         WHERE id=? AND user_email=? AND is_active=1"
    );
    $stmt->bind_param(
        "ssssssssssiis",
        $name, $dosage, $tabletCount, $scheduledTime, $startDate, $endDate,
        $frequency, $selectedDays, $instructions, $notes, $reminderEnabled, $id, $email
    );

    if ($stmt->execute()) {
        $sched = $conn->prepare(
            "INSERT INTO medication_schedules
             (medication_id, user_email, scheduled_time, frequency, selected_days, start_date, end_date, reminder_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               scheduled_time = VALUES(scheduled_time),
               frequency = VALUES(frequency),
               selected_days = VALUES(selected_days),
               start_date = VALUES(start_date),
               end_date = VALUES(end_date),
               reminder_enabled = VALUES(reminder_enabled)"
        );
        $sched->bind_param(
            "issssssi",
            $id, $email, $scheduledTime, $frequency, $selectedDays, $startDate, $endDate, $reminderEnabled
        );
        $sched->execute();
        $sched->close();

        echo json_encode(["success" => true, "message" => "Medication updated successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update medication."]);
    }
    $stmt->close();

} elseif ($action === 'delete') {
    $id = (int)($data['id'] ?? 0);
    // Soft-delete so historical records in medication_dose_history remain permanently intact!
    $stmt = $conn->prepare("UPDATE medications SET is_active = 0, reminder_enabled = 0 WHERE id = ? AND user_email = ?");
    $stmt->bind_param("is", $id, $email);
    if ($stmt->execute()) {
        $sched = $conn->prepare("UPDATE medication_schedules SET reminder_enabled = 0 WHERE medication_id = ? AND user_email = ?");
        $sched->bind_param("is", $id, $email);
        $sched->execute();
        $sched->close();

        echo json_encode(["success" => true, "message" => "Medication removed. Historical records preserved."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete medication."]);
    }
    $stmt->close();

} elseif ($action === 'set_dose_status' || $action === 'toggle_taken') {
    $medId = (int)($data['id'] ?? ($data['medication_id'] ?? 0));
    $doseDate = trim($data['dose_date'] ?? date("Y-m-d"));

    if ($action === 'toggle_taken') {
        $isTaken = isset($data['is_taken']) ? (bool)$data['is_taken'] : true;
        $status = $isTaken ? 'TAKEN' : 'PENDING';
    } else {
        $status = strtoupper(trim($data['status'] ?? 'TAKEN'));
    }

    if (!in_array($status, ['PENDING', 'TAKEN', 'SKIPPED', 'MISSED'], true)) {
        echo json_encode(["success" => false, "message" => "Invalid dose status."]);
        exit;
    }

    // Verify ownership or fetch snapshot details
    $medName = trim($data['medication_name'] ?? '');
    $dosage = trim($data['dosage'] ?? '');
    $tabletCount = trim($data['tablet_count'] ?? '1 tablet');
    $instructions = trim($data['instructions'] ?? '');
    $scheduledTime = trim($data['scheduled_time'] ?? '');

    if ($medId > 0) {
        $lookup = $conn->prepare(
            "SELECT name, dosage, tablet_count, instructions, scheduled_time
             FROM medications
             WHERE id = ? AND user_email = ?"
        );
        $lookup->bind_param("is", $medId, $email);
        $lookup->execute();
        $lRes = $lookup->get_result();
        if ($mRow = $lRes->fetch_assoc()) {
            if ($medName === '') $medName = $mRow['name'];
            if ($dosage === '') $dosage = $mRow['dosage'];
            if ($tabletCount === '') $tabletCount = $mRow['tablet_count'];
            if ($instructions === '') $instructions = $mRow['instructions'];
            if ($scheduledTime === '') $scheduledTime = $mRow['scheduled_time'];
        }
        $lookup->close();
    }

    if ($status === 'PENDING') {
        // Undo status update: delete the record for this user + medication + date
        $del = $conn->prepare(
            "DELETE FROM medication_dose_history WHERE user_email = ? AND medication_id = ? AND dose_date = ?"
        );
        $del->bind_param("sis", $email, $medId, $doseDate);
        $ok = $del->execute();
        $del->close();

        // Also update today flag on medications if date is today
        if ($doseDate === date("Y-m-d")) {
            $upd = $conn->prepare("UPDATE medications SET is_taken = 0, taken_at = NULL WHERE id = ? AND user_email = ?");
            $upd->bind_param("is", $medId, $email);
            $upd->execute();
            $upd->close();
        }

        echo json_encode([
            "success" => $ok,
            "status" => "PENDING",
            "actual_taken_time" => null,
            "message" => "Dose status reset."
        ]);
    } else {
        $actualTakenTime = null;
        if ($status === 'TAKEN') {
            $actualTakenTime = trim($data['actual_taken_time'] ?? '');
            if ($actualTakenTime === '') {
                $actualTakenTime = date("Y-m-d g:i A");
            }
        }

        // Upsert with UNIQUE KEY (user_email, medication_id, dose_date) to prevent duplicate dose records!
        $upsert = $conn->prepare(
            "INSERT INTO medication_dose_history
             (medication_id, user_email, medication_name_snapshot, dosage_snapshot, tablet_count_snapshot,
              instructions_snapshot, scheduled_time_snapshot, dose_date, status, actual_taken_time)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               status = VALUES(status),
               actual_taken_time = VALUES(actual_taken_time),
               recorded_at = CURRENT_TIMESTAMP"
        );
        $upsert->bind_param(
            "isssssssss",
            $medId, $email, $medName, $dosage, $tabletCount, $instructions, $scheduledTime,
            $doseDate, $status, $actualTakenTime
        );
        $ok = $upsert->execute();
        $upsert->close();

        if ($doseDate === date("Y-m-d")) {
            $isTakenInt = ($status === 'TAKEN') ? 1 : 0;
            $upd = $conn->prepare("UPDATE medications SET is_taken = ?, taken_at = ? WHERE id = ? AND user_email = ?");
            $upd->bind_param("isis", $isTakenInt, $actualTakenTime, $medId, $email);
            $upd->execute();
            $upd->close();
        }

        echo json_encode([
            "success" => $ok,
            "status" => $status,
            "actual_taken_time" => $actualTakenTime,
            "message" => "Dose status updated to $status."
        ]);
    }

} elseif ($action === 'save_prefs') {
    $remindersEnabled = isset($data['reminders_enabled']) ? ((int)((bool)$data['reminders_enabled'])) : 1;
    $soundEnabled = isset($data['sound_enabled']) ? ((int)((bool)$data['sound_enabled'])) : 1;

    $stmt = $conn->prepare(
        "INSERT INTO medication_reminder_prefs (user_email, reminders_enabled, sound_enabled)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
           reminders_enabled = VALUES(reminders_enabled),
           sound_enabled = VALUES(sound_enabled)"
    );
    $stmt->bind_param("sii", $email, $remindersEnabled, $soundEnabled);
    $ok = $stmt->execute();
    $stmt->close();

    echo json_encode([
        "success" => $ok,
        "reminders_enabled" => (bool)$remindersEnabled,
        "sound_enabled" => (bool)$soundEnabled,
        "message" => "Reminder preferences saved."
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Unknown action."]);
}

$conn->close();

?>
