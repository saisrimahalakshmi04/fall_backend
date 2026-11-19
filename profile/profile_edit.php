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
$fullname = trim($data['fullname'] ?? $data['fullName'] ?? '');
$phone = trim($data['phone'] ?? $data['phoneNumber'] ?? '');
$dob = trim($data['dob'] ?? $data['dateOfBirth'] ?? $data['date_of_birth'] ?? '');
$gender = trim($data['gender'] ?? '');
$home_address = trim($data['home_address'] ?? $data['homeAddress'] ?? $data['address'] ?? '');
$profile_photo = trim($data['profile_photo'] ?? $data['profilePhoto'] ?? $data['profilePhotoUri'] ?? '');
$age = isset($data['age']) && is_numeric($data['age']) ? (int)$data['age'] : null;
$height = isset($data['height']) && is_numeric($data['height']) ? (float)$data['height'] : null;
$weight = isset($data['weight']) && is_numeric($data['weight']) ? (float)$data['weight'] : null;

if ($email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email is required."
    ]);
    exit;
}

// Check whether the user exists
$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $stmt = $conn->prepare("UPDATE users SET fullname=?, phone=?, dob=?, gender=?, home_address=?, profile_photo=?, age=?, height=?, weight=? WHERE email=?");
    $stmt->bind_param("ssssssidss", $fullname, $phone, $dob, $gender, $home_address, $profile_photo, $age, $height, $weight, $email);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Profile updated successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to update profile: " . $conn->error
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        "success" => false,
        "message" => "User not found."
    ]);
}

$check->close();
$conn->close();

?>
