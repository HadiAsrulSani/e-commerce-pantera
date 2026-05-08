<?php
// customer/pembayaran.php

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);

// Redirect ke login jika belum login
if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/pembayaran.php");
    exit;
}

$auth->requireRole('customer');

$id_user = $_SESSION['id_user'];
$error = '';
$success = '';

// Proses pemesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $alamat_pengiriman = $_POST['alamat_pengiriman'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';
    $cart_data = json_decode($_POST['cart_data'] ?? '[]', true);
    
    if (empty($alamat_pengiriman) || empty($metode_pembayaran) || empty($cart_data)) {
        $error = 'Data tidak lengkap';
    } else {
        // Hitung total
        $total_harga = 0;
        foreach ($cart_data as $item) {
            $total_harga += $item['harga'] * $item['qty'];
        }
        
        // Insert pesanan
        $stmt = $conn->prepare("INSERT INTO pesanan (id_user, total_harga, alamat_pengiriman, status_pesanan) 
                               VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param("ids", $id_user, $total_harga, $alamat_pengiriman);
        
        if ($stmt->execute()) {
            $id_pesanan = $stmt->insert_id;
            
            // Insert detail pesanan
            $success_detail = true;
            foreach ($cart_data as $item) {
                $subtotal = $item['harga'] * $item['qty'];
                $stmt_detail = $conn->prepare("INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan, subtotal) 
                                              VALUES (?, ?, ?, ?, ?)");
                $stmt_detail->bind_param("iiidi", $id_pesanan, $item['id'], $item['qty'], $item['harga'], $subtotal);
                
                if (!$stmt_detail->execute()) {
                    $success_detail = false;
                }
                $stmt_detail->close();
            }
            
            if ($success_detail) {
                // Insert pembayaran
                $stmt_bayar = $conn->prepare("INSERT INTO pembayaran (id_pesanan, jumlah_bayar, metode_pembayaran, status_pembayaran) 
                                             VALUES (?, ?, ?, 'pending')");
                $stmt_bayar->bind_param("ids", $id_pesanan, $total_harga, $metode_pembayaran);
                $stmt_bayar->execute();
                $stmt_bayar->close();
                
                // Clear cart
                $_SESSION['cart_cleared'] = true;
                
                $success = "Pesanan berhasil dibuat! No. Pesanan: #$id_pesanan";
            }
        } else {
            $error = 'Gagal membuat pesanan';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Pantera</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Pantera</div>
        <ul class="navbar-menu">
            <li><a href="index.php">Produk</a></li>
            <li><a href="pesanan.php">Pesanan Saya</a></li>
            <li><a href="keranjang.php">Keranjang</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <h1>Checkout Pembayaran</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <a href="pesanan.php" class="btn btn-primary">Lihat Pesanan Saya</a>
        <?php else: ?>
            <form method="POST" class="form payment-form">
                <h3>Ringkasan Pesanan</h3>
                <div id="order-summary">
                    <!-- Diisi oleh JavaScript -->
                </div>
                
                <h3 style="margin-top: 30px;">Alamat Pengiriman</h3>
                <div class="form-group">
                    <label for="alamat">Alamat Lengkap</label>
                    <textarea id="alamat" name="alamat_pengiriman" rows="4" required></textarea>
                </div>
                
                <h3 style="margin-top: 30px;">Metode Pembayaran</h3>
                <div class="form-group">
                    <label for="metode">Pilih Metode Pembayaran</label>
                    <select id="metode" name="metode_pembayaran" required>
                        <option value="">-- Pilih Metode --</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="kartu_kredit">Kartu Kredit</option>
                        <option value="e_wallet">E-Wallet</option>
                        <option value="cod">Bayar di Tempat (COD)</option>
                    </select>
                </div>
                
                <input type="hidden" name="cart_data" id="cart_data">
                
                <button type="submit" class="btn btn-primary full-width" style="margin-top: 20px;">Proses Pesanan</button>
                <a href="keranjang.php" class="btn btn-secondary full-width" style="margin-top: 10px;">Kembali ke Keranjang</a>
            </form>
        <?php endif; ?>
    </div>
    
    <script src="../js/script.js"></script>
    <script src="../js/cart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const orderSummary = document.getElementById('order-summary');
            const cartData = document.getElementById('cart_data');
            
            let total = 0;
            let html = '<table class="table"><thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>';
            
            if (cart.items.length === 0) {
                window.location.href = 'keranjang.php';
            } else {
                cart.items.forEach(item => {
                    const subtotal = item.harga * item.qty;
                    total += subtotal;
                    
                    html += `<tr>
                        <td>${item.nama}</td>
                        <td>${item.qty}</td>
                        <td>Rp ${item.harga.toLocaleString('id-ID')}</td>
                        <td>Rp ${subtotal.toLocaleString('id-ID')}</td>
                    </tr>`;
                });
                
                html += `</tbody></table>`;
                html += `<div class="detail-summary"><strong>Total: Rp ${total.toLocaleString('id-ID')}</strong></div>`;
                
                orderSummary.innerHTML = html;
                cartData.value = JSON.stringify(cart.items);
            }
        });
    </script>
</body>
</html>