<?php
// admin/dashboard.php

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

// Statistik
$stmt = $conn->query("SELECT COUNT(*) as total FROM user WHERE role='customer'");
$total_customer = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM produk");
$total_produk = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM pesanan WHERE status_pesanan='pending'");
$pesanan_pending = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT SUM(total_harga) as total FROM pesanan WHERE status_pesanan='selesai'");
$result = $stmt->fetch_assoc();
$total_penjualan = $result['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Pantera</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Modern -->
        <aside class="sidebar-modern" id="sidebar">
            <div class="sidebar-header-modern">
                <div class="sidebar-logo">
                    <img src="../images/logo.jpg" alt="Pantera Logo">
                </div>
                <div>
                    <h2>PANTERA</h2>
                    <p>Admin Panel</p>
                </div>
            </div>
            <ul class="sidebar-menu-modern">
                <li>
                    <a href="dashboard.php" class="active">
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="user.php">
                        <span>Kelola User</span>
                    </a>
                </li>
                <li>
                    <a href="produk.php">
                        <span>Kelola Produk</span>
                    </a>
                </li>
                <li>
                    <a href="pesanan.php">
                        <span>Kelola Pesanan</span>
                    </a>
                </li>
                <li>
                    <a href="pembayaran.php">
                        <span>Pembayaran</span>
                    </a>
                </li>
                <li>
                    <a href="ulasan.php">
                        <span>Ulasan</span>
                    </a>
                </li>
                <li>
                    <a href="../logout.php" class="logout">
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content-modern">
            <!-- Topbar -->
            <header class="topbar-modern">
                <div>
                    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
                    <h1>Dashboard Admin</h1>
                </div>
                <div class="topbar-user">
                    <div class="topbar-user-icon">
                        <?= strtoupper(substr($_SESSION['nama_user'], 0, 1)) ?>
                    </div>
                    <span><?= htmlspecialchars($_SESSION['nama_user']) ?></span>
                </div>
            </header>
            
            <!-- Content -->
            <div class="dashboard-content">
                <!-- Welcome Section -->
                <div class="welcome-section-modern">
                    <h1>Selamat Datang, <?= htmlspecialchars($_SESSION['nama_user']) ?>!</h1>
                    <p>Kelola toko online Anda dengan mudah dari dashboard admin</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">👥</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_customer ?></h3>
                            <p>Total Customer</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">📦</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_produk ?></h3>
                            <p>Total Produk</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">⏳</div>
                        <div class="stat-info-modern">
                            <h3><?= $pesanan_pending ?></h3>
                            <p>Pesanan Pending</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">💰</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></h3>
                            <p>Total Penjualan</p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders Table -->
                <h2 class="section-title-modern">Pesanan Terbaru</h2>
                <div class="table-container-modern">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>No Pesanan</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->query("SELECT p.*, u.nama_user FROM pesanan p JOIN user u ON p.id_user = u.id_user ORDER BY p.tanggal_pesanan DESC LIMIT 10");
                            $has_data = false;
                            while ($row = $stmt->fetch_assoc()):
                                $has_data = true;
                            ?>
                                <tr>
                                    <td><strong>#<?= $row['id_pesanan'] ?></strong></td>
                                    <td><?= htmlspecialchars($row['nama_user']) ?></td>
                                    <td><strong>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <span class="badge-modern <?= $row['status_pesanan'] ?>">
                                            <?= ucfirst($row['status_pesanan']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($row['tanggal_pesanan'])) ?></td>
                                    <td>
                                        <a href="pesanan.php?id=<?= $row['id_pesanan'] ?>" class="btn-modern btn-modern-primary btn-modern-sm">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            
                            <?php if (!$has_data): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #7f8c8d;">
                                        Belum ada pesanan
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>