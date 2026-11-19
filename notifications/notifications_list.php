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

$stmt = $conn->prepare("SELECT id, title, description, time_text, tag_text, tag_type, is_read FROM notifications WHERE user_email = ? ORDER BY id DESC");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
$unreadCount = 0;
while ($row = $result->fetch_assoc()) {
    $row['is_read'] = (bool)$row['is_read'];
    if (!$row['is_read']) {
        $unreadCount++;
    }
    $notifications[] = $row;
}

if (count($notifications) === 0) {
    // Seed initial notifications for user
    $seed = [
        ['Possible fall detected', 'Living room · Event FD-1021. Please check in with care team.', '10:24 AM', 'Emergency', 'EMERGENCY', 0],
        ['SOS shared with care circle', 'Alert delivered to emergency contacts.', '10:24 AM', 'Delivered', 'DELIVERED', 0],
        ['Your weekly report is ready', 'Weekly summary of vitals and safety overview.', '9:00 AM', 'New', 'NEW_REPORT', 0],
        ['Morning medication complete', 'Medications marked as taken.', '9:00 AM', 'Safe', 'SAFE', 1],
    ];
    $ins = $conn->prepare("INSERT INTO notifications (user_email, title, description, time_text, tag_text, tag_type, is_read) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($seed as $s) {
        $ins->bind_param("ssssssi", $email, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]);
        $ins->execute();
    }
    $ins->close();

    $stmt2 = $conn->prepare("SELECT id, title, description, time_text, tag_text, tag_type, is_read FROM notifications WHERE user_email = ? ORDER BY id DESC");
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    $notifications = [];
    $unreadCount = 0;
    while ($r = $res2->fetch_assoc()) {
        $r['is_read'] = (bool)$r['is_read'];
        if (!$r['is_read']) {
            $unreadCount++;
        }
        $notifications[] = $r;
    }
    $stmt2->close();
}

echo json_encode([
    "success" => true,
    "unread_count" => $unreadCount,
    "notifications" => $notifications
]);

$stmt->close();
$conn->close();

?>
