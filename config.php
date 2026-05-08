<?php
// config.php - Konfigurasi koneksi database

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pantera');

// Membuat koneksi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Fungsi untuk menjalankan query
function executeQuery($query, $params = array(), $types = "") {
    global $conn;
    $stmt = $conn->prepare($query);
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    return $stmt;
}

// Fungsi untuk mendapatkan hasil query
function fetchResult($stmt) {
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Fungsi untuk mendapatkan satu row
function fetchSingle($stmt) {
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Fungsi untuk mendapatkan jumlah row yang terpengaruh
function getAffectedRows() {
    global $conn;
    return $conn->affected_rows;
}

// Fungsi untuk escape string
function escape($string) {
    global $conn;
    return $conn->real_escape_string($string);
}

?>