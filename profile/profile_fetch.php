<?php
/**
 * Fetch User Profile
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['profile' => null], 400);
}

$stmt = $conn->prepare("SELECT id, fullname, email, phone, dob, gender, home_address, profile_photo FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($user = $res->fetch_assoc()) {
    $stmt->close();
    json_response(true, "Profile loaded successfully.", [
        'profile' => [
            'id'            => (string)$user['id'],
            'fullname'      => $user['fullname'] ?: '',
            'email'         => $user['email'],
            'phone'         => $user['phone'] ?: '',
            'dob'           => $user['dob'] ?: '',
            'gender'        => $user['gender'] ?: '',
            'home_address'  => $user['home_address'] ?: '',
            'profile_photo' => $user['profile_photo'] ?: ''
        ]
    ]);
} else {
    $stmt->close();
    json_response(false, "User not found.", ['profile' => null], 404);
}
