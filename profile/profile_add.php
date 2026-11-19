<?php

include("../config/config.php");

header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'];
$age = $data['age'];
$gender = $data['gender'];
$height = $data['height'];
$weight = $data['weight'];

// Check if user exists
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {

    $stmt = $conn->prepare("UPDATE users SET age=?, gender=?, height=?, weight=? WHERE email=?");
    $stmt->bind_param("isdss", $age, $gender, $height, $weight, $email);

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "message" => "Profile added successfully."
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Failed to save profile."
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