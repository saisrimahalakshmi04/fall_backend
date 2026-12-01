<?php
/**
 * Fall Incident Actions (Add, Update, Edit, Delete, Acknowledge, Resolve, Dismiss)
 * Includes duplicate incident ID prevention.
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
        $incidentId = trim($data['incident_id'] ?? '');
        $personName = trim($data['person_name'] ?? '');
        $eventTime = trim($data['event_time'] ?? date('Y-m-d H:i:s'));
        $location = trim($data['location'] ?? 'Living room');
        $status = trim($data['status'] ?? 'Emergency');
        $details = trim($data['details'] ?? 'Possible fall detected');
        $photoUrl = trim($data['photo_url'] ?? '');
        $videoUrl = trim($data['video_url'] ?? '');
        $recStart = trim($data['recording_start_time'] ?? '');
        $recEnd = trim($data['recording_end_time'] ?? '');
        $recStatus = trim($data['recording_status'] ?? 'UNAVAILABLE');
        $detResult = trim($data['detection_result'] ?? '');
        $notifStatus = trim($data['notification_status'] ?? '');
        $gpsLoc = trim($data['gps_location'] ?? '');
        $isRedDot = isset($data['is_red_dot']) ? intval($data['is_red_dot']) : 1;
        $sourceType = trim($data['source_type'] ?? 'PHONE_CAMERA');
        $cameraId = isset($data['camera_id']) && is_numeric($data['camera_id']) ? intval($data['camera_id']) : null;

        if (empty($incidentId)) {
            $incidentId = 'INC-' . date('Ymd-His') . '-' . substr(md5(uniqid()), 0, 4);
        }

        // PREVENT DUPLICATE INCIDENT IDS:
        // Check if an incident with this incident_id already exists for this user
        $checkStmt = $conn->prepare("SELECT id FROM fall_records WHERE incident_id = ? AND user_email = ?");
        $checkStmt->bind_param("ss", $incidentId, $email);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();

        if ($checkRes->num_rows > 0) {
            // Already exists -> Update the existing incident record cleanly
            $existing = $checkRes->fetch_assoc();
            $existingId = $existing['id'];
            $checkStmt->close();

            $upFields = [
                "person_name = ?",
                "location = ?",
                "status = ?",
                "details = ?",
                "is_red_dot = ?",
                "source_type = ?"
            ];
            $upParams = [$personName, $location, $status, $details, $isRedDot, $sourceType];
            $upTypes = "ssssis";

            if ($photoUrl !== '') { $upFields[] = "photo_url = ?"; $upParams[] = $photoUrl; $upTypes .= "s"; }
            if ($videoUrl !== '') { $upFields[] = "video_url = ?"; $upParams[] = $videoUrl; $upTypes .= "s"; }
            if ($recStart !== '') { $upFields[] = "recording_start_time = ?"; $upParams[] = $recStart; $upTypes .= "s"; }
            if ($recEnd !== '') { $upFields[] = "recording_end_time = ?"; $upParams[] = $recEnd; $upTypes .= "s"; }
            if ($recStatus !== '' && $recStatus !== 'UNAVAILABLE') { $upFields[] = "recording_status = ?"; $upParams[] = $recStatus; $upTypes .= "s"; }
            if ($detResult !== '') { $upFields[] = "detection_result = ?"; $upParams[] = $detResult; $upTypes .= "s"; }
            if ($notifStatus !== '') { $upFields[] = "notification_status = ?"; $upParams[] = $notifStatus; $upTypes .= "s"; }
            if ($gpsLoc !== '') { $upFields[] = "gps_location = ?"; $upParams[] = $gpsLoc; $upTypes .= "s"; }
            if ($cameraId !== null) { $upFields[] = "camera_id = ?"; $upParams[] = $cameraId; $upTypes .= "i"; }

            $sql = "UPDATE fall_records SET " . implode(", ", $upFields) . " WHERE id = ?";
            $upParams[] = $existingId;
            $upTypes .= "i";

            $upStmt = $conn->prepare($sql);
            $upStmt->bind_param($upTypes, ...$upParams);
            $upStmt->execute();
            $upStmt->close();

            json_response(true, "Incident updated successfully (duplicate incident ID updated).", [
                'id' => (string)$existingId,
                'incident_id' => $incidentId,
                'is_duplicate_prevented' => true
            ]);
        } else {
            $checkStmt->close();

            // Insert new fall record
            $insStmt = $conn->prepare(
                "INSERT INTO fall_records (
                    incident_id, user_email, person_name, event_time, location, status,
                    details, photo_url, video_url, recording_start_time, recording_end_time,
                    recording_status, detection_result, notification_status, gps_location,
                    is_red_dot, source_type, camera_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $insStmt->bind_param(
                "sssssssssssssssisi",
                $incidentId, $email, $personName, $eventTime, $location, $status,
                $details, $photoUrl, $videoUrl, $recStart, $recEnd,
                $recStatus, $detResult, $notifStatus, $gpsLoc,
                $isRedDot, $sourceType, $cameraId
            );

            if ($insStmt->execute()) {
                $recordId = $insStmt->insert_id;
                $insStmt->close();

                // Add to notifications
                $notifTitle = "Possible fall · $location";
                $notifTime = date('h:i A');
                $nStmt = $conn->prepare(
                    "INSERT INTO notifications (user_email, title, description, time_text, tag_text, tag_type, is_read)
                     VALUES (?, ?, ?, ?, 'Emergency', 'EMERGENCY', 0)"
                );
                $nStmt->bind_param("ssss", $email, $notifTitle, $details, $notifTime);
                $nStmt->execute();
                $nStmt->close();

                // Update dashboard vitals
                $dHeadline = !empty($personName) ? "$personName: Possible fall in $location!" : "Possible fall detected in $location";
                $dStmt = $conn->prepare(
                    "INSERT INTO dashboard_vitals (user_email, safety_status, safety_headline, safety_subtext, updated_at)
                     VALUES (?, 'Emergency', ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE 
                        safety_status = 'Emergency',
                        safety_headline = VALUES(safety_headline),
                        safety_subtext = VALUES(safety_subtext),
                        updated_at = NOW()"
                );
                $dStmt->bind_param("sss", $email, $dHeadline, $details);
                $dStmt->execute();
                $dStmt->close();

                json_response(true, "Fall incident recorded successfully.", [
                    'id' => (string)$recordId,
                    'incident_id' => $incidentId
                ]);
            } else {
                $err = $conn->error;
                $insStmt->close();
                json_response(false, "Failed to record fall incident: " . $err, [], 500);
            }
        }
        break;

    case 'update_by_incident':
        $incidentId = trim($data['incident_id'] ?? '');
        if (empty($incidentId)) {
            json_response(false, "incident_id is required.", [], 400);
        }

        $fields = [];
        $params = [];
        $types = "";

        if (isset($data['status'])) {
            $fields[] = "status = ?";
            $params[] = $data['status'];
            $types .= "s";
            if (strtolower($data['status']) === 'emergency') {
                $fields[] = "is_red_dot = 1";
            } elseif (in_array(strtolower($data['status']), ['resolved', 'dismissed'])) {
                $fields[] = "is_red_dot = 0";
            }
        }
        if (isset($data['details'])) {
            $fields[] = "details = ?";
            $params[] = $data['details'];
            $types .= "s";
        }
        if (isset($data['photo_url'])) {
            $fields[] = "photo_url = ?";
            $params[] = $data['photo_url'];
            $types .= "s";
        }
        if (isset($data['video_url'])) {
            $fields[] = "video_url = ?";
            $params[] = $data['video_url'];
            $types .= "s";
        }
        if (isset($data['recording_start_time'])) {
            $fields[] = "recording_start_time = ?";
            $params[] = $data['recording_start_time'];
            $types .= "s";
        }
        if (isset($data['recording_end_time'])) {
            $fields[] = "recording_end_time = ?";
            $params[] = $data['recording_end_time'];
            $types .= "s";
        }
        if (isset($data['recording_status'])) {
            $fields[] = "recording_status = ?";
            $params[] = $data['recording_status'];
            $types .= "s";
        }
        if (isset($data['notification_status'])) {
            $fields[] = "notification_status = ?";
            $params[] = $data['notification_status'];
            $types .= "s";
        }
        if (isset($data['gps_location'])) {
            $fields[] = "gps_location = ?";
            $params[] = $data['gps_location'];
            $types .= "s";
        }

        if (empty($fields)) {
            json_response(true, "No fields to update.");
        }

        $sql = "UPDATE fall_records SET " . implode(", ", $fields) . " WHERE incident_id = ? AND user_email = ?";
        $params[] = $incidentId;
        $params[] = $email;
        $types .= "ss";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();

        json_response(true, "Incident updated successfully.");
        break;

    case 'edit':
        $id = intval($data['id'] ?? 0);
        $status = trim($data['status'] ?? 'Resolved');
        $details = trim($data['details'] ?? '');
        $location = trim($data['location'] ?? 'Living room');
        $isRed = strtolower($status) === 'emergency' ? 1 : 0;

        $stmt = $conn->prepare(
            "UPDATE fall_records
             SET status = ?, details = ?, location = ?, is_red_dot = ?
             WHERE id = ? AND user_email = ?"
        );
        $stmt->bind_param("sssiss", $status, $details, $location, $isRed, $id, $email);
        $stmt->execute();
        $stmt->close();

        json_response(true, "Event edited successfully.");
        break;

    case 'acknowledge':
        $incidentId = trim($data['incident_id'] ?? '');
        $id = intval($data['id'] ?? 0);
        $ackBy = trim($data['acknowledged_by'] ?? 'Caregiver');

        if (!empty($incidentId)) {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Acknowledged', acknowledged_by = ?, acknowledged_at = NOW()
                 WHERE incident_id = ? AND user_email = ?"
            );
            $stmt->bind_param("sss", $ackBy, $incidentId, $email);
        } else {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Acknowledged', acknowledged_by = ?, acknowledged_at = NOW()
                 WHERE id = ? AND user_email = ?"
            );
            $stmt->bind_param("sis", $ackBy, $id, $email);
        }
        $stmt->execute();
        $stmt->close();

        json_response(true, "Incident acknowledged.");
        break;

    case 'resolve':
        $incidentId = trim($data['incident_id'] ?? '');
        $id = intval($data['id'] ?? 0);
        $resBy = trim($data['resolved_by'] ?? 'Caregiver');
        $resNotes = trim($data['resolution_notes'] ?? 'Incident confirmed resolved.');

        if (!empty($incidentId)) {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Resolved', resolved_by = ?, resolved_at = NOW(), resolution_notes = ?, is_red_dot = 0
                 WHERE incident_id = ? AND user_email = ?"
            );
            $stmt->bind_param("ssss", $resBy, $resNotes, $incidentId, $email);
        } else {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Resolved', resolved_by = ?, resolved_at = NOW(), resolution_notes = ?, is_red_dot = 0
                 WHERE id = ? AND user_email = ?"
            );
            $stmt->bind_param("ssis", $resBy, $resNotes, $id, $email);
        }
        $stmt->execute();
        $stmt->close();

        // Update dashboard status back to Safe
        $dStmt = $conn->prepare(
            "UPDATE dashboard_vitals
             SET safety_status = 'Safe', safety_headline = 'All is well at home.', safety_subtext = 'Monitoring is active. Incident resolved.', updated_at = NOW()
             WHERE user_email = ?"
        );
        $dStmt->bind_param("s", $email);
        $dStmt->execute();
        $dStmt->close();

        json_response(true, "Incident resolved successfully.");
        break;

    case 'dismiss':
        $incidentId = trim($data['incident_id'] ?? '');
        $id = intval($data['id'] ?? 0);
        $notes = trim($data['resolution_notes'] ?? 'Dismissed by user/caregiver');

        if (!empty($incidentId)) {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Dismissed', resolution_notes = ?, is_red_dot = 0, resolved_at = NOW()
                 WHERE incident_id = ? AND user_email = ?"
            );
            $stmt->bind_param("sss", $notes, $incidentId, $email);
        } else {
            $stmt = $conn->prepare(
                "UPDATE fall_records
                 SET status = 'Dismissed', resolution_notes = ?, is_red_dot = 0, resolved_at = NOW()
                 WHERE id = ? AND user_email = ?"
            );
            $stmt->bind_param("sis", $notes, $id, $email);
        }
        $stmt->execute();
        $stmt->close();

        json_response(true, "Incident dismissed.");
        break;

    case 'delete':
        $id = intval($data['id'] ?? 0);
        $incidentId = trim($data['incident_id'] ?? '');

        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM fall_records WHERE id = ? AND user_email = ?");
            $stmt->bind_param("is", $id, $email);
        } elseif (!empty($incidentId)) {
            $stmt = $conn->prepare("DELETE FROM fall_records WHERE incident_id = ? AND user_email = ?");
            $stmt->bind_param("ss", $incidentId, $email);
        } else {
            json_response(false, "id or incident_id is required for deletion.", [], 400);
        }
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        json_response(true, "Incident deleted.", ['affected_rows' => $affected]);
        break;

    default:
        json_response(false, "Unsupported action: $action", [], 400);
}
