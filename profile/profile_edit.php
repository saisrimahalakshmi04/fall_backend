<?php
/**
 * Edit User Profile
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$fullname = trim($data['fullname'] ?? '');
$phone = trim($data['phone'] ?? '');
$dob = trim($data['dob'] ?? '');
$gender = trim($data['gender'] ?? '');
$address = trim($data['home_address'] ?? '');
$photo = trim($data['profile_photo'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", [], 400);
}

$stmt = $conn->prepare(
    "UPDATE users
     SET fullname = IF(? != '', ?, fullname),
         phone = IF(? != '', ?, phone),
         dob = IF(? != '', ?, dob),
         gender = IF(? != '', ?, gender),
         home_address = IF(? != '', ?, home_address),
         profile_photo = IF(? != '', ?, profile_photo),
         updated_at = NOW()
     WHERE email = ?"
);
$stmt->bind_param("sssssssssssss", $fullname, $fullname, $phone, $phone, $dob, $dob, $gender, $gender, $address, $address, $photo, $photo, $email);

if ($stmt->execute()) {
    $stmt->close();
    json_response(true, "Profile updated successfully.");
} else {
    $err = $conn->error;
    $stmt->close();
    json_response(false, "Failed to update profile: " . $err, [], 500);
}
