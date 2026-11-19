<?php

include("../config/config.php");

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'];
$newPassword = password_hash($data['password'], PASSWORD_DEFAULT);

// Check whether email exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
    $update->bind_param("ss", $newPassword, $email);

    if ($update->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Password updated successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to update password."
        ]);
    }

    $update->close();

} else {

    echo json_encode([
        "success" => false,
        "message" => "Email not found."
    ]);
}

$stmt->close();
$conn->close();

?>