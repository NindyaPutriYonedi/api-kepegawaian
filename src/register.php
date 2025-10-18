<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

include '../index.php'; // pastikan path benar ke koneksi database

$response = [];

try {
    // Ambil data JSON dari body request
    $data = json_decode(file_get_contents("php://input"), true);

    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        throw new Exception("Semua field wajib diisi");
    }

    // Enkripsi password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Gunakan query PDO
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute([$username, $email, $hashedPassword]);

    $response = [
        "success" => true,
        "message" => "Registrasi berhasil"
    ];
} catch (Exception $e) {
    $response = [
        "success" => false,
        "message" => "Error: " . $e->getMessage()
    ];
}

echo json_encode($response);
?>
