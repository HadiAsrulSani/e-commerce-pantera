<?php
// customer/api_ulasan.php

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('customer');

$id_user = $_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pesanan = $_POST['id_pesanan'] ?? 0;
    $id_produk = $_POST['id_produk'] ?? 0;
    $rating = $_POST['rating'] ?? 0;
    $komentar = $_POST['komentar'] ?? '';
    
    // Validasi
    if (!$id_pesanan || !$id_produk || !$rating) {
        header("Location: detail_pesanan.php?id=$id_pesanan&error=Data tidak lengkap");
        exit;
    }
    
    // Cek apakah pesanan milik user dan sudah selesai
    $stmt = $conn->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ? AND status_pesanan = 'selesai'");
    $stmt->bind_param("ii", $id_pesanan, $id_user);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        header("Location: detail_pesanan.php?id=$id_pesanan&error=Pesanan tidak valid");
        exit;
    }
    
    // Cek apakah sudah ada ulasan untuk produk ini
    $stmt = $conn->prepare("SELECT id_ulasan FROM ulasan WHERE id_pesanan = ? AND id_produk = ?");
    $stmt->bind_param("ii", $id_pesanan, $id_produk);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        header("Location: detail_pesanan.php?id=$id_pesanan&error=Anda sudah memberikan ulasan untuk produk ini");
        exit;
    }
    
    // Insert ulasan - DIPERBAIKI: format bind_param dari "iiis" menjadi "iiiis"
    $stmt = $conn->prepare("INSERT INTO ulasan (id_pesanan, id_user, id_produk, rating, komentar) 
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiis", $id_pesanan, $id_user, $id_produk, $rating, $komentar);
    
    if ($stmt->execute()) {
        header("Location: detail_pesanan.php?id=$id_pesanan&success=Ulasan berhasil dikirim");
    } else {
        header("Location: detail_pesanan.php?id=$id_pesanan&error=Gagal mengirim ulasan");
    }
} else {
    header("Location: pesanan.php");
}
?>