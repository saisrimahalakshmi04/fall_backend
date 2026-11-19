
<?php

require_once __DIR__ . '/../config/config.php';

$raw = file_get_contents("php://input");
$data = $_POST;

if (empty($data)) {
    $data = json_decode($raw, true);
}

if (!is_array($data)) {
    $data = [];
}

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email and password are required"
    ]);
    exit;
}

$stmt = $conn->prepare("SELECT id, fullname, password FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {

        echo json_encode([
            "success" => true,
            "message" => "Login Successful",
            "user" => [
                "id" => $user['id'],
                "fullname" => $user['fullname'],
                "email" => $email
            ]
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Invalid Password"
        ]);

    }

} else {

    echo json_encode([
        "success" => false,
        "message" => "User Not Found"
    ]);

}

$stmt->close();
$conn->close();

?>
