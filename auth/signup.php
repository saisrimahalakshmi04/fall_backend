<?php

include("../config/config.php");

$raw = file_get_contents("php://input");

$data = $_POST;

if (empty($data)) {
    $data = json_decode($raw, true);
}

if (!is_array($data)) {
    $data = [];
}

$fullname = trim($data['fullname'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');
$password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);

if ($fullname === '' || $email === '' || $phone === '' || ($data['password'] ?? '') === '') {
    echo json_encode([
        "success" => false,
        "message" => "All fields are required"
    ]);
    exit;
}

// Check email
$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {

    echo json_encode([
        "success" => false,
        "message" => "Email already exists"
    ]);

} else {

    $stmt = $conn->prepare("INSERT INTO users(fullname,email,phone,password) VALUES(?,?,?,?)");
    $stmt->bind_param("ssss",$fullname,$email,$phone,$password);

    if($stmt->execute()){

        echo json_encode([
            "success"=>true,
            "message"=>"Registration Successful"
        ]);

    }else{

        echo json_encode([
            "success"=>false,
            "message"=>"Registration Failed"
        ]);

    }

    $stmt->close();
}

$check->close();
$conn->close();

?>