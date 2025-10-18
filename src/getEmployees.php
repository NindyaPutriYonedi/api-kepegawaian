<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'index.php';

try {
    $stmt = $conn->query("SELECT * FROM employees ORDER BY id DESC");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($data);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
