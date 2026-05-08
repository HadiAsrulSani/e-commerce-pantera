<?php
// owner/laporan_transaksi.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('owner');

// Filter
$filter_tipe = $_GET['tipe'] ?? '';
$dari_tgl = $_GET['dari_tgl'] ?? date('Y-m-01');
$hingga_tgl = $_GET['hingga_tgl'] ?? date('Y-m-d');

// Query
$query = "SELECT t.*, pb.metode_pembayaran FROM transaksi t
          JOIN pembayaran pb ON t.id_pembayaran = pb.id_pembayaran
          WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ?";

$params = [$dari_tgl, $hingga_tgl];
$types = "ss";

if ($filter_tipe) {
    $query .= " AND t.tipe_transaksi = ?";
    $params[] = $filter_tipe;
    $types .= "s";
}

$query .= " ORDER BY t.tanggal_transaksi DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Statistik
$total_pemasukan = 0;
$total_pengeluaran = 0;
$jumlah_transaksi = count($transaksi);

foreach ($transaksi as $t) {
    if ($t['tipe_transaksi'] == 'pemasukan') {
        $total_pemasukan += $t['jumlah'];
    } else {
        $total_pengeluaran += $t['jumlah'];
    }
}

$profit = $total_pemasukan - $total_pengeluaran;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Pantera Owner</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
        .filter-form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 40px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .filter-form-container h3 {
            color: #1a365d;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 20px;
            align-items: end;
        }
        
        .form-group-modern {
            margin-bottom: 0;
        }
        
        .form-group-modern label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .form-group-modern input,
        .form-group-modern select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group-modern input:focus,
        .form-group-modern select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                    <a href="dashboard.php">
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
                    <a href="laporan_transaksi.php" class="active">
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
                    <h1>Laporan Transaksi</h1>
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
                    <h1>Laporan Transaksi</h1>
                    <p>Monitoring cash flow dan transaksi keuangan</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">📈</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></h3>
                            <p>Total Pemasukan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #E74C3C 0%, #C0392B 100%);">📉</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h3>
                            <p>Total Pengeluaran</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, <?= $profit >= 0 ? '#27AE60, #229954' : '#E74C3C, #C0392B' ?>);">💵</div>
                        <div class="stat-info-modern">
                            <h3 style="color: <?= $profit >= 0 ? '#27AE60' : '#E74C3C' ?>;">
                                Rp <?= number_format($profit, 0, ',', '.') ?>
                            </h3>
                            <p>Net Profit</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📊</div>
                        <div class="stat-info-modern">
                            <h3><?= $jumlah_transaksi ?></h3>
                            <p>Total Transaksi</p>
                        </div>
                    </div>
                </div>
                
                <!-- Profit Card -->
                <div style="background: linear-gradient(135deg, <?= $profit >= 0 ? '#27AE60, #229954' : '#E74C3C, #C0392B' ?>); padding: 30px; border-radius: 15px; color: white; margin-bottom: 40px; box-shadow: 0 5px 20px rgba(<?= $profit >= 0 ? '39, 174, 96' : '231, 76, 60' ?>, 0.3);">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="font-size: 3rem;"></div>
                        <div>
                            <p style="font-size: 1rem; opacity: 0.9; margin-bottom: 5px;">
                                <?= $profit >= 0 ? '✅ Profit' : '⚠️ Loss' ?>
                            </p>
                            <h2 style="font-size: 2.2rem; font-weight: 700; margin: 0;">
                                Rp <?= number_format(abs($profit), 0, ',', '.') ?>
                            </h2>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Form -->
                <div class="filter-form-container">
                    <h3>Filter Laporan</h3>
                    <form method="GET">
                        <div class="filter-grid">
                            <div class="form-group-modern">
                                <label>Dari Tanggal</label>
                                <input type="date" name="dari_tgl" value="<?= $dari_tgl ?>" required>
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Hingga Tanggal</label>
                                <input type="date" name="hingga_tgl" value="<?= $hingga_tgl ?>" required>
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Tipe Transaksi</label>
                                <select name="tipe">
                                    <option value="">Semua Tipe</option>
                                    <option value="pemasukan" <?= $filter_tipe == 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                                    <option value="pengeluaran" <?= $filter_tipe == 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn-modern btn-modern-primary">
                                Tampilkan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Transactions Table -->
                <h2 class="section-title-modern">Detail Transaksi</h2>
                
                <?php if (empty($transaksi)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">💳</div>
                        <h3>Tidak Ada Data Transaksi</h3>
                        <p>Belum ada data transaksi untuk periode yang dipilih</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID Transaksi</th>
                                    <th>Tipe</th>
                                    <th>Jumlah</th>
                                    <th>Metode Pembayaran</th>
                                    <th>Deskripsi</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transaksi as $t): ?>
                                    <tr>
                                        <td><strong>#<?= $t['id_transaksi'] ?></strong></td>
                                        <td>
                                            <span class="badge-modern <?= $t['tipe_transaksi'] ?>">
                                                <?= $t['tipe_transaksi'] == 'pemasukan' ? '' : '' ?>
                                                <?= ucfirst($t['tipe_transaksi']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong style="color: <?= $t['tipe_transaksi'] == 'pemasukan' ? '#27AE60' : '#E74C3C' ?>;">
                                                <?= $t['tipe_transaksi'] == 'pemasukan' ? '+' : '-' ?>
                                                Rp <?= number_format($t['jumlah'], 0, ',', '.') ?>
                                            </strong>
                                        </td>
                                        <td><?= ucfirst(str_replace('_', ' ', $t['metode_pembayaran'])) ?></td>
                                        <td><?= htmlspecialchars($t['deskripsi'] ?? '-') ?></td>
                                        <td><?= date('d M Y, H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background: #f8f9fa; font-weight: 700;">
                                    <td colspan="2" style="text-align: right;">NET PROFIT:</td>
                                    <td>
                                        <strong style="color: <?= $profit >= 0 ? '#27AE60' : '#E74C3C' ?>; font-size: 1.1rem;">
                                            <?= $profit >= 0 ? '+' : '' ?>Rp <?= number_format($profit, 0, ',', '.') ?>
                                        </strong>
                                    </td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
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