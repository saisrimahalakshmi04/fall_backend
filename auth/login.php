<?php
/**
 * User Login Endpoint
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    json_response(false, "Email and password are required.", [], 400);
}

$stmt = $conn->prepare("SELECT id, fullname, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        json_response(true, "Login Successful", [
            "user" => [
                "id"       => (string)$user['id'],
                "fullname" => $user['fullname'],
                "email"    => $email,
                "role"     => $user['role'] ?? 'PATIENT'
            ]
        ]);
    } else {
        json_response(false, "Invalid Password");
    }
} else {
    json_response(false, "User Not Found");
}

$stmt->close();
