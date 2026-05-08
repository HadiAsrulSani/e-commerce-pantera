<?php
// about-us.php - Updated tanpa inline CSS & JS

include 'config.php';
include 'classes/Auth.php';

$auth = new Auth($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Pantera Store</title>
    <!-- CSS Files -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="css/about.css">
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
                <li><a href="index.php">Beranda</a></li>
                <li><a href="index.php#produk">Produk</a></li>
                <li><a href="about-us.php" class="active">Tentang Kami</a></li>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php" class="btn-nav-primary">Daftar</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-about">
        <div class="hero-about-content">
            <h1>Tentang Pantera Store</h1>
            <p>Destinasi belanja online terpercaya Anda</p>
        </div>
    </section>

    <!-- About Content -->
    <section class="about-section">
        <div class="container-modern">
            
            <!-- Sejarah -->
            <div class="content-card">
                <h2>Sejarah Pantera</h2>
                <p>
                    PANTERA STORE adalah representasi kekuatan yang tenang.
                    Sebuah brand fashion pria yang memadukan karakter maskulin, presisi desain, dan estetika modern. Terinspirasi dari sosok pantera kuat, fokus, dan tidak perlu banyak suara untuk menunjukkan dominasinya.
                </p>
                <p>
                    Kami percaya bahwa gaya sejati tidak dibentuk dari logo besar atau tren sesaat. Gaya adalah tentang kepercayaan diri, konsistensi, dan karakter. Karena itu, setiap produk Pantera Store dirancang dengan pendekatan fungsional dan estetis minimal, tegas, dan relevan untuk kehidupan pria masa kini.
                    
                </p>
                <p>
                    Pantera Store tidak mengejar produksi massal. Kami lebih memilih merilis karya secara terbatas, dengan fokus pada nilai, bukan kuantitas. Karena kami yakin, pria tidak membutuhkan lemari penuh ia hanya membutuhkan pakaian yang mencerminkan jati dirinya.

                </p>
            </div>

            <!-- Visi Misi -->
            <div class="visi-misi-grid">
                <div class="visi-misi-card">
                    <h3>Visi Kami</h3>
                    <p>
                        Menjadi platform e-commerce yang relevan di Indonesia serta menghadirkan pengalaman belanja online yang mudah, aman, dan menyenangkan bagi semua kalangan.
                    </p>
                </div>
                
                <div class="visi-misi-card">
                    <h3>Misi Kami</h3>
                    <ul>
                        <li>Menyediakan produk berkualitas dengan harga kompetitif</li>
                        <li>Memberikan pelayanan pelanggan yang excellent</li>
                        <li>Membangun kepercayaan melalui transparansi</li>
                        <li>Berinovasi dalam teknologi e-commerce</li>
                    </ul>
                </div>
            </div>

            <!-- Nilai-nilai -->
            <div class="content-card">
                <h2 style="text-align: center; margin-bottom: 40px;">Nilai-Nilai Kami</h2>
                
                <div class="nilai-grid">
                    <div class="nilai-item">
                        <h4>Integritas</h4>
                        <p>Jujur dan transparan dalam setiap transaksi</p>
                    </div>
                    
                    <div class="nilai-item">
                        <h4>Kecepatan</h4>
                        <p>Respon cepat dan pengiriman tepat waktu</p>
                    </div>
                    
                    <div class="nilai-item">
                        <h4>Inovasi</h4>
                        <p>Selalu berinovasi untuk pengalaman terbaik</p>
                    </div>
                    
                    <div class="nilai-item">
                        <h4>Kepedulian</h4>
                        <p>Peduli pada kepuasan setiap pelanggan</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Modern -->
    <footer class="footer-modern">
        <div class="footer-content">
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