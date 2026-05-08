<?php
// index.php - Updated tanpa fitur keranjang

include 'config.php';
include 'classes/Auth.php';

$auth = new Auth($conn);

// Jika sudah login, redirect sesuai role
if ($auth->isLogin()) {
    if ($auth->hasRole('admin')) {
        header("Location: admin/dashboard.php");
    } elseif ($auth->hasRole('owner')) {
        header("Location: owner/dashboard.php");
    } else {
        header("Location: customer/index.php");
    }
    exit;
}

// Ambil data produk untuk ditampilkan di landing page
$stmt = $conn->query("SELECT * FROM produk WHERE status = 'aktif' ORDER BY tanggal_dibuat DESC LIMIT 8");
$produk = $stmt->fetch_all(MYSQLI_ASSOC);

// Ambil flash message jika ada
$flash = null;
if (isset($_SESSION['flash_message'])) {
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pantera - Belanja Online</title>
    <!-- CSS Files -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/landing.css">
</head>
<body>
    <!-- Navbar Modern -->
    <nav class="navbar-modern">
        <div class="navbar-container">
            <div class="navbar-brand-modern">
                <div class="navbar-logo">
                    <img src="images/logo.jpg" alt="Pantera Logo">
                </div>
                <h1>PANTERA</h1>
            </div>
            
            <!-- Mobile menu toggle dengan checkbox (tanpa JS) -->
            <input type="checkbox" id="menu-checkbox" style="display: none;">
            <label for="menu-checkbox" class="menu-toggle">☰</label>
            
            <ul class="navbar-menu-modern">
                <li><a href="index.php" class="active">Beranda</a></li>
                <li><a href="#produk">Produk</a></li>
                <li><a href="about-us.php">Tentang Kami</a></li>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php" class="btn-nav-primary">Daftar</a></li>
            </ul>
        </div>
    </nav>

    <!-- Flash Message -->
    <?php if ($flash): ?>
        <div class="flash-alert <?= $flash['type'] ?>">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
        <script>
            setTimeout(() => {
                document.querySelector('.flash-alert').style.display = 'none';
            }, 3000);
        </script>
    <?php endif; ?>

    <!-- Hero Section Modern -->
    <section class="hero-modern">
        <div class="hero-content">
            <h1>Selamat Datang di Pantera</h1>
            <p>Temukan produk berkualitas dengan harga terbaik. Belanja mudah, cepat, dan aman!</p>
            <div class="hero-buttons">
                <a href="#produk" class="btn-hero btn-hero-primary">Lihat Produk</a>
                <a href="register.php" class="btn-hero btn-hero-secondary">Daftar Sekarang</a>
            </div>
        </div>
    </section>

    <!-- Produk Section Modern -->
    <section class="produk-section" id="produk">
        <div class="container-modern">
            <div class="section-header">
                <h2>Produk Unggulan</h2>
                <p>Pilihan produk terbaik untuk Anda</p>
            </div>
        
            <div class="produk-grid-modern">
                <?php foreach ($produk as $p): ?>
                    <div class="produk-card-modern">
                        <div class="produk-image-modern">
                            <?php if (!empty($p['gambar']) && file_exists('images/produk/' . $p['gambar'])): ?>
                                <img src="images/produk/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                    📦
                                </div>
                            <?php endif; ?>
                        </div>
                    
                        <div class="produk-info-modern">
                            <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>
                            <p class="produk-deskripsi-modern"><?= htmlspecialchars(substr($p['deskripsi'], 0, 60)) ?>...</p>
                            <p class="produk-harga-modern">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>
                            <p class="produk-stok-modern" style="color: <?= $p['stok'] > 0 ? '#27AE60' : '#E74C3C' ?>;">
                                <?= $p['stok'] > 0 ? 'Stok: ' . $p['stok'] : 'Stok Habis' ?>
                            </p>
                            
                            <!-- Tombol Login untuk Belanja -->
                            <a href="login.php" class="btn-add-cart">
                                Login untuk Belanja
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section Modern -->
    <section class="cta-section">
        <div class="cta-content">
            <h2>Siap Berbelanja?</h2>
            <p>Daftar sekarang dan dapatkan pengalaman belanja terbaik</p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero btn-hero-primary">Daftar Gratis</a>
                <a href="login.php" class="btn-hero btn-hero-secondary">Sudah Punya Akun? Login</a>
            </div>
        </div>
    </section>

    <!-- Footer Modern -->
    <footer class="footer-modern">
        <div class="footer-content">
            <div class="footer-logo">
                <img src="images/logo.jpg" alt="Pantera Logo">
            </div>
            <h3>Pantera Store</h3>
        
            <div class="footer-links">
                <p style="margin-bottom: 15px;">
                    <a href="https://maps.app.goo.gl/2rUY8srTmwrGGWpR9" target="_blank">
                        📍 Kosan Dua Putri, Kamar 1B Samping, Jalan Raya Cipaku No 2, RT 8/RW 2, KEC.CIBOGO, SUBANG
                    </a>
                </p>
            </div>
        
            <div class="footer-social">
                <p>
                    Instagram: <a href="https://www.instagram.com/panterawallet" target="_blank">@panterawallet</a> | 
                    WhatsApp: <a href="https://wa.me/62895419505643" target="_blank">+62 895-4195-05643</a>
                </p>
            </div>
        
            <div class="footer-bottom">
                <p>© 2025 Pantera Store. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>