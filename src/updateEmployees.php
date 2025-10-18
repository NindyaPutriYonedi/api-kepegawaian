<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json");

include 'index.php'; // pastikan path ini benar (index.php ada di folder yg sama). Ubah '../index.php' jika perlu.

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$raw = file_get_contents('php://input');

// debug: simpan apa yang diterima
$debug = [
    'time' => date('c'),
    'method' => $method,
    'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
    'get' => $_GET,
    'post' => $_POST,
    'raw' => $raw
];
@file_put_contents(__DIR__ . '/debug_update.txt', json_encode($debug, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) . PHP_EOL, FILE_APPEND);

// parse JSON body (jika ada)
$input = json_decode($raw, true);
if (!is_array($input)) $input = [];

// Ambil id dari beberapa sumber: query string, path terakhir, atau JSON body, atau POST form
$id = $_GET['id'] ?? null;
if (!$id) {
    // coba ambil dari path akhir, contoh: /api/updateEmployees.php/6 atau /api/employees/6
    $parts = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
    $last = end($parts);
    if (is_numeric($last)) $id = $last;
}
$id = $id ?: ($input['id'] ?? ($_POST['id'] ?? null));

// ambil field-field lainnya (bisa null jika tidak dikirim)
$name     = $input['name']     ?? $_POST['name']     ?? null;
$position = $input['position'] ?? $_POST['position'] ?? null;
$phone    = $input['phone']    ?? $_POST['phone']    ?? null;
$email    = $input['email']    ?? $_POST['email']    ?? null;
$address  = $input['address']  ?? $_POST['address']  ?? null;

if (empty($id)) {
    echo json_encode(["success" => false, "message" => "ID pegawai wajib disertakan. Cek debug_update.txt untuk data diterima."]);
    exit;
}

// minimal 1 field untuk update
if ($name === null && $position === null && $phone === null && $email === null && $address === null) {
    echo json_encode(["success" => false, "message" => "Tidak ada data untuk diupdate (kirim minimal satu field selain id)."]);
    exit;
}

try {
    // cek apakah pegawai ada
    $check = $conn->prepare("SELECT id FROM employees WHERE id = ?");
    $check->execute([$id]);
    $found = $check->fetch(PDO::FETCH_ASSOC);
    if (!$found) {
        echo json_encode(["success" => false, "message" => "ID tidak ditemukan di database."]);
        exit;
    }

    // bangun query dinamis
    $fields = [];
    $values = [];
    if ($name !== null)     { $fields[] = "name = ?";     $values[] = $name; }
    if ($position !== null) { $fields[] = "position = ?"; $values[] = $position; }
    if ($phone !== null)    { $fields[] = "phone = ?";    $values[] = $phone; }
    if ($email !== null)    { $fields[] = "email = ?";    $values[] = $email; }
    if ($address !== null)  { $fields[] = "address = ?";  $values[] = $address; }

    $values[] = $id; // parameter untuk WHERE

    $sql = "UPDATE employees SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute($values);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => true, "message" => "Data pegawai berhasil diperbarui"]);
    } else {
        echo json_encode(["success" => false, "message" => "Tidak ada perubahan (mungkin nilai sama dengan sebelumnya)"]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Error DB: " . $e->getMessage()]);
}
