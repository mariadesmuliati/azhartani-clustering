<?php
// config/db.php — Koneksi database

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'azhar_tani_db');
define('APP_NAME', 'Azhar Tani Mandiri');
define('APP_VERSION', '1.0.0');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Koneksi database gagal: ' . $conn->connect_error
    ]));
}

// Helper: jalankan query dan return result
function dbQuery($conn, $sql, $params = [], $types = '') {
    if (empty($params)) {
        $result = $conn->query($sql);
        return $result;
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

// Helper: fetch semua baris
function dbFetchAll($conn, $sql, $params = [], $types = '') {
    $result = dbQuery($conn, $sql, $params, $types);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// Helper: fetch satu baris
function dbFetchOne($conn, $sql, $params = [], $types = '') {
    $result = dbQuery($conn, $sql, $params, $types);
    return $result ? $result->fetch_assoc() : null;
}

// Helper: insert dan return insert_id
function dbInsert($conn, $sql, $params = [], $types = '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $conn->insert_id;
}
