<?php
// customer/index.php - Modern Version

include '../config.php';
include '../classes/Auth.php';
require_once '../cart-functions.php';

$auth = new Auth($conn);

if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/index.php");
    exit;
}

$auth->requireRole('customer');
$id_user = $_SESSION['id_user'];

// Inisialisasi cart
$cart = new ShoppingCart();

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (isset($_POST['product_id'], $_POST['product_nama'], $_POST['product_harga'])) {
        $product = [
            'id' => $_POST['product_id'],
            'nama' => $_POST['product_nama'],
            'harga' => $_POST['product_harga'],
            'gambar' => $_POST['product_gambar'] ?? ''
        ];
        $cart->addItem($product);
        setFlashMessage($_POST['product_nama'] . ' berhasil ditambahkan ke keranjang!', 'success');
        header("Location: index.php");
        exit;
    }
}

// Ambil data produk
$stmt = $conn->prepare("SELECT * FROM produk WHERE status = 'aktif' ORDER BY tanggal_dibuat DESC");
$stmt->execute();
$produk = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil data pesanan user
$stmt = $conn->prepare("SELECT * FROM pesanan WHERE id_user = ? ORDER BY tanggal_pesanan DESC LIMIT 5");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Cart data
$cartItems = $cart->getItems();
$totalPrice = $cart->getTotal();
$totalItems = $cart->getItemCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Customer - Pantera</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <link rel="stylesheet" href="../css/landing.css">
    <style>
        /* Customer specific styles */
        .navbar-modern {
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
            padding: 1rem 2rem;
            box-shadow: 0 4px 15px rgba(26, 54, 93, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand-modern {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        
        .navbar-logo {
            width: 45px;
            height: 45px;
        }
        
        .navbar-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        
        .navbar-brand-modern h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
            margin: 0;
        }
        
        .navbar-menu-modern {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
            margin: 0;
            padding: 0;
        }
        
        .navbar-menu-modern a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            padding: 8px 16px;
            border-radius: 8px;
        }
        
        .navbar-menu-modern a:hover,
        .navbar-menu-modern a.active {
            color: white;
            background: rgba(255, 255, 255, 0.15);
        }
        
        .cart-link {
            position: relative;
        }
        
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            min-width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            padding: 0 5px;
        }
        
        .customer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Modal Styles - same as before */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            width: 90%;
            max-width: 500px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-height: 90vh;
            overflow: hidden;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 2px solid #ecf0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 1.3rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.8rem;
            cursor: pointer;
        }
        
        .modal-body {
            max-height: 400px;
            overflow-y: auto;
            padding: 20px;
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 2px solid #ecf0f1;
            background: #f8f9fa;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .cart-item:first-child {
            border-top: 1px solid #ecf0f1;
        }
        
        .cart-item-image {
            width: 60px;
            height: 60px;
            background: #f5f5f5;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .cart-item-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #306eadff, #2980b9);
            color: white;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navbar Modern -->
    <nav class="navbar-modern">
        <div class="navbar-container">
            <div class="navbar-brand-modern">
                <div class="navbar-logo">
                    <img src="../images/logo.jpg" alt="Pantera Logo">
                </div>
                <h1>PANTERA</h1>
            </div>
            
            <ul class="navbar-menu-modern">
                <li><a href="index.php" class="active">Produk</a></li>
                <li><a href="pesanan.php">Pesanan Saya</a></li>
                <li>
                    <a href="#" onclick="showCartModal(); return false;" class="cart-link">
                        Keranjang
                        <?php if ($totalItems > 0): ?>
                            <span class="cart-badge"><?= $totalItems ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="profile.php">Profil</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <div class="customer-container">
        <!-- Welcome Section -->
        <div class="welcome-section-modern">
            <h1>Selamat Datang, <?= htmlspecialchars($_SESSION['nama_user']) ?>!</h1>
            <p>Jelajahi produk-produk pilihan kami</p>
        </div>
        
        <!-- Flash Message -->
        <?php if ($flash = getFlashMessage()): ?>
            <div class="flash-alert-modern <?= $flash['type'] ?>">
                <span><?= htmlspecialchars($flash['message']) ?></span>
            </div>
            <script>
                setTimeout(() => {
                    document.querySelector('.flash-alert-modern').style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>
        
        <!-- Products Section -->
<h2 class="section-title-modern">Produk Tersedia</h2>
<div class="produk-grid-modern">
    <?php foreach ($produk as $p): ?>
        <div class="produk-card-modern">
            <!-- Klik gambar atau nama produk ke detail -->
            <a href="detail_produk.php?id=<?= $p['id_produk'] ?>" style="text-decoration: none; color: inherit;">
                <div class="produk-image-modern">
                    <?php if (!empty($p['gambar']) && file_exists('../images/produk/' . $p['gambar'])): ?>
                        <img src="../images/produk/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">📦</div>
                    <?php endif; ?>
                </div>
                <div class="produk-info-modern">
                    <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>
                    <p class="produk-deskripsi-modern"><?= htmlspecialchars(substr($p['deskripsi'], 0, 60)) ?>...</p>
                    <p class="produk-harga-modern">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>
                    <p class="produk-stok-modern" style="color: <?= $p['stok'] > 0 ? '#27AE60' : '#E74C3C' ?>;">
                        <?= $p['stok'] > 0 ? 'Stok: ' . $p['stok'] : 'Stok Habis' ?>
                    </p>
                </div>
            </a>
            
            <!-- Tombol lihat detail -->
            <?php if ($p['stok'] > 0): ?>
                <div style="padding: 0 15px 15px 15px;">
                    <a href="detail_produk.php?id=<?= $p['id_produk'] ?>" class="btn-add-cart" style="display: block; text-align: center; text-decoration: none;">
                        Lihat Detail
                    </a>
                </div>
            <?php else: ?>
                <div style="padding: 0 15px 15px 15px;">
                    <button class="btn-add-cart" disabled>Stok Habis</button>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
        
        <!-- Recent Orders -->
        <h2 class="section-title-modern" style="margin-top: 60px;">Pesanan Terakhir</h2>
        <?php if (empty($pesanan)): ?>
            <div class="empty-state-modern">
                <div class="icon">📦</div>
                <h3>Belum Ada Pesanan</h3>
                <p>Mulai belanja sekarang dan buat pesanan pertama Anda!</p>
            </div>
        <?php else: ?>
            <div class="table-container-modern">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>No Pesanan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pesanan as $p): ?>
                            <tr>
                                <td><strong>#<?= $p['id_pesanan'] ?></strong></td>
                                <td><?= date('d M Y', strtotime($p['tanggal_pesanan'])) ?></td>
                                <td><strong>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong></td>
                                <td>
                                    <span class="badge-modern <?= $p['status_pesanan'] ?>">
                                        <?= ucfirst($p['status_pesanan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="detail_pesanan.php?id=<?= $p['id_pesanan'] ?>" class="btn-modern btn-modern-primary btn-modern-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Keranjang -->
    <div id="cartModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>🛒 Keranjang Belanja</h3>
                <button class="modal-close" onclick="closeCartModal()">✕</button>
            </div>
            <div class="modal-body">
                <?php if (empty($cartItems)): ?>
                    <div style="text-align: center; color: #7f8c8d; padding: 40px 20px; font-size: 1.1rem;">
                        🛒 Keranjang masih kosong
                    </div>
                <?php else: ?>
                    <?php foreach ($cartItems as $item): ?>
                        <?php $subtotal = $item['harga'] * $item['qty']; ?>
                        <div class="cart-item">
                            <div class="cart-item-image">
                                <?php if (!empty($item['gambar']) && file_exists('../images/produk/' . $item['gambar'])): ?>
                                    <img src="../images/produk/<?= htmlspecialchars($item['gambar']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
                                <?php else: ?>
                                    <div class="cart-item-placeholder">📦</div>
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1;">
                                <h4 style="margin: 0 0 5px 0; font-size: 1rem; font-weight: 600; color: #2c3e50;">
                                    <?= htmlspecialchars($item['nama']) ?>
                                </h4>
                                <p style="margin: 0; color: #7f8c8d; font-size: 0.9rem;">
                                    <?= $item['qty'] ?> x Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <p style="margin: 0 0 8px 0; font-weight: 600; color: #3498db; font-size: 1rem;">
                                    Rp <?= number_format($subtotal, 0, ',', '.') ?>
                                </p>
                                <form method="POST" action="keranjang.php" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="submit" style="background: none; border: none; color: #e74c3c; cursor: pointer; font-size: 0.85rem;">
                                        🗑️ Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <?php if (empty($cartItems)): ?>
                    <button onclick="closeCartModal()" class="btn-modern btn-modern-primary" style="width: 100%;">Mulai Belanja</button>
                <?php else: ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 1.1rem;">
                        <strong>Total:</strong>
                        <strong style="color: #3498db; font-size: 1.3rem;">
                            Rp <?= number_format($totalPrice, 0, ',', '.') ?>
                        </strong>
                    </div>
                    <a href="keranjang.php" class="btn-modern btn-modern-primary" style="width: 100%; margin-bottom: 10px; text-align: center;">
                        Lihat Keranjang & Checkout
                    </a>
                    <button onclick="closeCartModal()" class="btn-modern btn-modern-secondary" style="width: 100%;">
                        Lanjut Belanja
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function showCartModal() {
            document.getElementById('cartModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeCartModal() {
            document.getElementById('cartModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        document.getElementById('cartModal').addEventListener('click', function(e) {
            if (e.target === this) closeCartModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeCartModal();
        });
    </script>
</body>
</html>