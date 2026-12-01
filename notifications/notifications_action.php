<?php
/**
 * Notification Actions (Mark Read, Mark All Read, Add, Delete)
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$action = strtolower(trim($data['action'] ?? ''));
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

switch ($action) {
    case 'mark_read':
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(false, "Valid notification ID required.", [], 400);
        }
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_email = ?");
        $stmt->bind_param("is", $id, $email);
        $stmt->execute();
        $stmt->close();
        json_response(true, "Notification marked as read.");
        break;

    case 'mark_all_read':
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->close();
        json_response(true, "All notifications marked as read.");
        break;

    case 'add':
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $timeText = trim($data['time_text'] ?? date('h:i A'));
        $tagText = trim($data['tag_text'] ?? 'Emergency');
        $tagType = trim($data['tag_type'] ?? 'EMERGENCY');

        if (empty($title)) {
            json_response(false, "Title is required.", [], 400);
        }

        $stmt = $conn->prepare(
            "INSERT INTO notifications (user_email, title, description, time_text, tag_text, tag_type, is_read)
             VALUES (?, ?, ?, ?, ?, ?, 0)"
        );
        $stmt->bind_param("ssssss", $email, $title, $description, $timeText, $tagText, $tagType);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        json_response(true, "Notification added successfully.", ['id' => (string)$newId]);
        break;

    case 'delete':
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            json_response(false, "Valid notification ID required.", [], 400);
        }
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_email = ?");
        $stmt->bind_param("is", $id, $email);
        $stmt->execute();
        $stmt->close();
        json_response(true, "Notification deleted.");
        break;

    default:
        json_response(false, "Unsupported action: $action", [], 400);
}
