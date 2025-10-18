<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

include 'index.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = $data['name'] ?? '';
$position = $data['position'] ?? '';
$phone = $data['phone'] ?? '';
$email = $data['email'] ?? '';
$address = $data['address'] ?? '';

if (empty($name) || empty($position) || empty($phone) || empty($email) || empty($address)) {
    echo json_encode(["success" => false, "message" => "Lengkapi semua data pegawai"]);
    exit;
}

try {
    $stmt = $conn->prepare("INSERT INTO employees (name, position, phone, email, address, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
    $stmt->execute([$name, $position, $phone, $email, $address]);
    echo json_encode(["success" => true, "message" => "Data pegawai berhasil ditambahkan"]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}
?>
