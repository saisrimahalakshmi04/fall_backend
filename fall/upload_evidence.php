<?php
/**
 * Upload Fall Incident Evidence (Photo/Video)
 */

require_once __DIR__ . '/../config/db_helper.php';

$email = trim($_POST['email'] ?? '');
$incidentId = trim($_POST['incident_id'] ?? '');
$mediaType = strtolower(trim($_POST['media_type'] ?? 'photo'));

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

if (empty($incidentId)) {
    json_response(false, "incident_id is required.", [], 400);
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['file']['error'] ?? 'NO_FILE';
    json_response(false, "No valid file uploaded or upload error code: $errCode", [], 400);
}

$file = $_FILES['file'];
$origName = basename($file['name']);
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

$allowedPhotoExts = ['jpg', 'jpeg', 'png'];
$allowedVideoExts = ['mp4', 'mov', 'webm'];
$allowedExts = array_merge($allowedPhotoExts, $allowedVideoExts);

if (!in_array($ext, $allowedExts)) {
    json_response(false, "Invalid file format. Allowed: " . implode(', ', $allowedExts), [], 400);
}

// Sanitize incident ID for file naming
$safeIncId = preg_replace('/[^A-Za-z0-9_-]/', '', $incidentId);
$targetDir = __DIR__ . '/../uploads/fall_evidence/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

$newFileName = ($mediaType === 'video' ? 'fall_' : 'IMG_') . "{$safeIncId}_" . time() . ".{$ext}";
$targetPath = $targetDir . $newFileName;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    json_response(false, "Failed to save uploaded file to disk.", [], 500);
}

$relativeUrl = "/uploads/fall_evidence/" . $newFileName;

// Update fall_records if incident exists
if ($mediaType === 'video') {
    $stmt = $conn->prepare("UPDATE fall_records SET video_url = ?, recording_status = 'COMPLETED' WHERE incident_id = ? AND user_email = ?");
    $stmt->bind_param("sss", $relativeUrl, $incidentId, $email);
    $stmt->execute();
    $stmt->close();
} else {
    $stmt = $conn->prepare("UPDATE fall_records SET photo_url = ? WHERE incident_id = ? AND user_email = ?");
    $stmt->bind_param("sss", $relativeUrl, $incidentId, $email);
    $stmt->execute();
    $stmt->close();
}

json_response(true, "Evidence uploaded successfully.", [
    'relative_url' => $relativeUrl,
    'filename'     => $newFileName,
    'media_type'   => $mediaType,
    'size'         => filesize($targetPath)
]);
