<?php
// customer/detail_pesanan.php

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);

// Redirect ke login jika belum login
if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/detail_pesanan.php?id=" . ($_GET['id'] ?? 0));
    exit;
}

$auth->requireRole('customer');

$id_user = $_SESSION['id_user'];
$id_pesanan = $_GET['id'] ?? 0;

// Ambil data pesanan
$stmt = $conn->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ?");
$stmt->bind_param("ii", $id_pesanan, $id_user);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

// Ambil detail pesanan
$stmt = $conn->prepare("SELECT dp.*, p.nama_produk FROM detail_pesanan dp 
                        JOIN produk p ON dp.id_produk = p.id_produk 
                        WHERE dp.id_pesanan = ?");
$stmt->bind_param("i", $id_pesanan);
$stmt->execute();
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil data pembayaran
$stmt = $conn->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ?");
$stmt->bind_param("i", $id_pesanan);
$stmt->execute();
$pembayaran = $stmt->get_result()->fetch_assoc();

// Ambil data ulasan yang sudah ada - DENGAN ID PRODUK
$stmt = $conn->prepare("SELECT u.*, p.nama_produk FROM ulasan u 
                        JOIN produk p ON u.id_produk = p.id_produk 
                        WHERE u.id_pesanan = ?");
$stmt->bind_param("i", $id_pesanan);
$stmt->execute();
$ulasan_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil ID produk yang sudah diulas
$produk_sudah_diulas = array_column($ulasan_list, 'id_produk');

// Filter produk yang belum diulas
$detail_belum_diulas = array_filter($detail, function($d) use ($produk_sudah_diulas) {
    return !in_array($d['id_produk'], $produk_sudah_diulas);
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Pantera</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Pantera</div>
        <ul class="navbar-menu">
            <li><a href="index.php">Produk</a></li>
            <li><a href="pesanan.php" class="active">Pesanan Saya</a></li>
            <li><a href="keranjang.php">Keranjang</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <a href="pesanan.php" class="btn btn-secondary" style="margin-bottom: 20px;">← Kembali</a>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        
        <h1>Detail Pesanan #<?= $pesanan['id_pesanan'] ?></h1>
        
        <div class="detail-grid">
            <div class="detail-section">
                <h3>📋 Informasi Pesanan</h3>
                <p><strong>No. Pesanan:</strong> #<?= $pesanan['id_pesanan'] ?></p>
                <p><strong>Tanggal:</strong> <?= date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan'])) ?></p>
                <p><strong>Status:</strong> <span class="badge badge-<?= $pesanan['status_pesanan'] ?>"><?= ucfirst($pesanan['status_pesanan']) ?></span></p>
                <p><strong>No. Resi:</strong> <?= $pesanan['no_resi'] ? $pesanan['no_resi'] : 'Belum ada' ?></p>
            </div>
            
            <div class="detail-section">
                <h3>🏠 Alamat Pengiriman</h3>
                <p><?= nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])) ?></p>
            </div>
        </div>
        
        <h3 style="margin-top: 30px;">📦 Item Pesanan</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detail as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['nama_produk']) ?></td>
                        <td>Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                        <td><?= $d['jumlah'] ?></td>
                        <td>Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="detail-summary">
            <strong>Total Pesanan:</strong> Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?>
        </div>
        
        <?php if ($pembayaran): ?>
            <h3 style="margin-top: 30px;">💳 Informasi Pembayaran</h3>
            <div class="detail-section">
                <p><strong>Metode:</strong> <?= ucfirst(str_replace('_', ' ', $pembayaran['metode_pembayaran'])) ?></p>
                <p><strong>Jumlah Bayar:</strong> Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></p>
                <p><strong>Status:</strong> <span class="badge badge-<?= $pembayaran['status_pembayaran'] ?>"><?= ucfirst($pembayaran['status_pembayaran']) ?></span></p>
                <p><strong>Tanggal Pembayaran:</strong> <?= $pembayaran['status_pembayaran'] !== 'pending' ? date('d-m-Y H:i', strtotime($pembayaran['tanggal_pembayaran'])) : 'Belum dibayar' ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($ulasan_list)): ?>
            <h3 style="margin-top: 30px;">⭐ Ulasan Anda</h3>
            <?php foreach ($ulasan_list as $ulasan): ?>
                <div class="detail-section">
                    <p><strong>Produk:</strong> <?= htmlspecialchars($ulasan['nama_produk']) ?></p>
                    <p><strong>Rating:</strong> <?= str_repeat('⭐', $ulasan['rating']) ?> (<?= $ulasan['rating'] ?>/5)</p>
                    <p><strong>Komentar:</strong> <?= nl2br(htmlspecialchars($ulasan['komentar'])) ?></p>
                    <p><strong>Tanggal:</strong> <?= date('d-m-Y H:i', strtotime($ulasan['tanggal_ulasan'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if ($pesanan['status_pesanan'] === 'selesai' && !empty($detail_belum_diulas)): ?>
            <h3 style="margin-top: 30px;">⭐ Berikan Ulasan</h3>
            <form method="POST" action="api_ulasan.php" class="form">
                <input type="hidden" name="id_pesanan" value="<?= $pesanan['id_pesanan'] ?>">
                
                <div class="form-group">
                    <label>Pilih Produk untuk Diulas</label>
                    <select name="id_produk" required>
                        <option value="">-- Pilih Produk --</option>
                        <?php foreach ($detail_belum_diulas as $d): ?>
                            <option value="<?= $d['id_produk'] ?>"><?= htmlspecialchars($d['nama_produk']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating" required>
                        <option value="">-- Pilih Rating --</option>
                        <option value="5">⭐⭐⭐⭐⭐ Sangat Baik</option>
                        <option value="4">⭐⭐⭐⭐ Baik</option>
                        <option value="3">⭐⭐⭐ Cukup</option>
                        <option value="2">⭐⭐ Kurang</option>
                        <option value="1">⭐ Buruk</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Komentar</label>
                    <textarea name="komentar" rows="4" placeholder="Sesuai gambar" required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Kirim Ulasan</button>
            </form>
        <?php elseif ($pesanan['status_pesanan'] === 'selesai' && empty($detail_belum_diulas)): ?>
            <div class="alert alert-info" style="margin-top: 30px;">
                ✅ Anda sudah memberikan ulasan untuk semua produk dalam pesanan ini.
            </div>
        <?php endif; ?>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>