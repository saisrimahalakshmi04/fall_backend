<?php
/**
 * User Registration Endpoint
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$fullname = trim($data['fullname'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');
$passwordRaw = $data['password'] ?? '';
$role = strtoupper(trim($data['role'] ?? 'PATIENT'));
if (!in_array($role, ['PATIENT', 'CAREGIVER'])) {
    $role = 'PATIENT';
}

if (empty($fullname) || empty($email) || empty($passwordRaw)) {
    json_response(false, "Full name, email, and password are required.", [], 400);
}

if (!is_valid_email($email)) {
    json_response(false, "Please provide a valid email address.", [], 400);
}

$password = password_hash($passwordRaw, PASSWORD_DEFAULT);

// Check if email already registered
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    json_response(false, "Email already exists");
} else {
    $check->close();
    $stmt = $conn->prepare("INSERT INTO users (fullname, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $fullname, $email, $phone, $password, $role);

    if ($stmt->execute()) {
        $stmt->close();
        json_response(true, "Registration Successful");
    } else {
        $stmt->close();
        json_response(false, "Registration Failed");
    }
}
