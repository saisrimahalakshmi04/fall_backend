<?php

include("../config/config.php");

header("Content-Type: application/json");

$email = trim($_POST['email'] ?? '');
$incidentId = preg_replace('/[^A-Za-z0-9_-]/', '', trim($_POST['incident_id'] ?? ''));
$mediaType = strtolower(trim($_POST['media_type'] ?? 'photo')); // photo or video

if ($email === '' || $incidentId === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email and incident_id are required."
    ]);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "success" => false,
        "message" => "No valid evidence file uploaded."
    ]);
    exit;
}

$allowedExt = ($mediaType === 'video') ? ['mp4', 'mkv', '3gp'] : ['jpg', 'jpeg', 'png'];
$origName = $_FILES['file']['name'] ?? '';
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExt, true)) {
    $ext = ($mediaType === 'video') ? 'mp4' : 'jpg';
}

$uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'incidents';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$safeUserHash = substr(hash('sha256', strtolower($email)), 0, 10);
$prefix = ($mediaType === 'video') ? 'fall' : 'photo';
// Unique per-incident filename so previous incident recordings are NEVER overwritten
$fileName = "{$prefix}_{$incidentId}_{$safeUserHash}.{$ext}";
$targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

if (!move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to store uploaded evidence file."
    ]);
    exit;
}

$relativeUrl = "/uploads/incidents/" . $fileName;

if ($mediaType === 'video') {
    $stmt = $conn->prepare(
        "UPDATE fall_records SET video_url = ?, recording_status = 'COMPLETED' WHERE incident_id = ? AND user_email = ?"
    );
} else {
    $stmt = $conn->prepare(
        "UPDATE fall_records SET photo_url = ? WHERE incident_id = ? AND user_email = ?"
    );
}
$stmt->bind_param("sss", $relativeUrl, $incidentId, $email);
$stmt->execute();
$stmt->close();

echo json_encode([
    "success" => true,
    "media_type" => $mediaType,
    "incident_id" => $incidentId,
    "relative_url" => $relativeUrl,
    "message" => ucfirst($mediaType) . " evidence uploaded successfully."
]);

$conn->close();

?>
