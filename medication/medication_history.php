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
$startDate = trim($data['start_date'] ?? ($_GET['start_date'] ?? ''));
$endDate = trim($data['end_date'] ?? ($_GET['end_date'] ?? ''));
$status = strtoupper(trim($data['status'] ?? ($_GET['status'] ?? 'ALL')));

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

$sql = "SELECT id, medication_id, medication_name_snapshot, dosage_snapshot, tablet_count_snapshot,
               instructions_snapshot, scheduled_time_snapshot, dose_date, status, actual_taken_time
        FROM medication_dose_history
        WHERE user_email = ?";
$types = "s";
$params = [$email];

if ($startDate !== '') {
    $sql .= " AND dose_date >= ?";
    $types .= "s";
    $params[] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND dose_date <= ?";
    $types .= "s";
    $params[] = $endDate;
}
if ($status !== '' && $status !== 'ALL' && in_array($status, ['TAKEN', 'SKIPPED', 'MISSED'], true)) {
    $sql .= " AND status = ?";
    $types .= "s";
    $params[] = $status;
}

$sql .= " ORDER BY dose_date DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['medication_id'] = (int)$row['medication_id'];
    $history[] = $row;
}

echo json_encode([
    "success" => true,
    "history" => $history
]);

$stmt->close();
$conn->close();

?>

