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
$action = trim($data['action'] ?? 'mark_read'); // mark_read, mark_all_read, add

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

if ($action === 'mark_read') {
    $id = (int)($data['id'] ?? 0);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_email = ?");
    $stmt->bind_param("is", $id, $email);
    $stmt->execute();
    $stmt->close();
    echo json_encode(["success" => true, "message" => "Notification marked as read."]);
} elseif ($action === 'mark_all_read') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();
    echo json_encode(["success" => true, "message" => "All notifications marked as read."]);
} elseif ($action === 'add') {
    $title = trim($data['title'] ?? 'Alert');
    $description = trim($data['description'] ?? '');
    $time_text = trim($data['time_text'] ?? date("g:i A"));
    $tag_text = trim($data['tag_text'] ?? 'Emergency');
    $tag_type = trim($data['tag_type'] ?? 'EMERGENCY');

    $stmt = $conn->prepare("INSERT INTO notifications (user_email, title, description, time_text, tag_text, tag_type, is_read) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("ssssss", $email, $title, $description, $time_text, $tag_text, $tag_type);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "id" => $stmt->insert_id, "message" => "Notification added."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to add notification."]);
    }
    $stmt->close();
}

$conn->close();

?>
