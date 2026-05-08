<?php
// owner/dashboard.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('owner');

// Statistik
$stmt = $conn->query("SELECT COUNT(*) as total FROM pesanan WHERE status_pesanan='selesai'");
$total_pesanan = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT SUM(total_harga) as total FROM pesanan WHERE status_pesanan='selesai'");
$result = $stmt->fetch_assoc();
$total_revenue = $result['total'] ?? 0;

$stmt = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE tipe_transaksi='pemasukan'");
$result = $stmt->fetch_assoc();
$total_income = $result['total'] ?? 0;

$stmt = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE tipe_transaksi='pengeluaran'");
$result = $stmt->fetch_assoc();
$total_expense = $result['total'] ?? 0;

$net_profit = $total_income - $total_expense;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner - Pantera</title>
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
                    <p>Owner Panel</p>
                </div>
            </div>
            <ul class="sidebar-menu-modern">
                <li>
                    <a href="dashboard.php" class="active">
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="laporan_penjualan.php">
                        <span>Laporan Penjualan</span>
                    </a>
                </li>
                <li>
                    <a href="laporan_pesanan.php">
                        <span>Laporan Pesanan</span>
                    </a>
                </li>
                <li>
                    <a href="laporan_transaksi.php">
                        <span>Laporan Transaksi</span>
                    </a>
                </li>
                <li>
                    <a href="ulasan.php">
                        <span>Ulasan Produk</span>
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
                    <h1>Dashboard Owner</h1>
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
                    <p>Pantau performa bisnis Anda secara real-time</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">📊</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_pesanan ?></h3>
                            <p>Total Pesanan Selesai</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">💰</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_revenue, 0, ',', '.') ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">📈</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_income, 0, ',', '.') ?></h3>
                            <p>Total Pemasukan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">📉</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_expense, 0, ',', '.') ?></h3>
                            <p>Total Pengeluaran</p>
                        </div>
                    </div>
                </div>
                
                <!-- Net Profit Card -->
                <div style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%); padding: 30px; border-radius: 15px; color: white; margin-bottom: 40px; box-shadow: 0 5px 20px rgba(39, 174, 96, 0.3);">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="font-size: 3rem;">💵</div>
                        <div>
                            <p style="font-size: 1rem; opacity: 0.9; margin-bottom: 5px;">Net Profit</p>
                            <h2 style="font-size: 2.2rem; font-weight: 700; margin: 0;">
                                Rp <?= number_format($net_profit, 0, ',', '.') ?>
                            </h2>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Transactions Table -->
                <h2 class="section-title-modern">Transaksi Terbaru</h2>
                <div class="table-container-modern">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->query("SELECT * FROM transaksi ORDER BY tanggal_transaksi DESC LIMIT 15");
                            $has_data = false;
                            while ($row = $stmt->fetch_assoc()):
                                $has_data = true;
                            ?>
                                <tr>
                                    <td><strong>#<?= $row['id_transaksi'] ?></strong></td>
                                    <td><?= date('d M Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                                    <td>
                                        <span class="badge-modern <?= strtolower($row['tipe_transaksi']) ?>">
                                            <?= ucfirst($row['tipe_transaksi']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color: <?= $row['tipe_transaksi'] == 'pemasukan' ? '#27AE60' : '#E74C3C' ?>;">
                                            <?= $row['tipe_transaksi'] == 'pemasukan' ? '+' : '-' ?>
                                            Rp <?= number_format($row['jumlah'], 0, ',', '.') ?>
                                        </strong>
                                    </td>
                                    <td><?= htmlspecialchars($row['deskripsi']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                            
                            <?php if (!$has_data): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 40px; color: #7f8c8d;">
                                        Belum ada transaksi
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