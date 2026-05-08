<?php
// owner/laporan_penjualan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('owner');

// Filter tanggal
$dari_tgl = $_GET['dari_tgl'] ?? date('Y-m-01');
$hingga_tgl = $_GET['hingga_tgl'] ?? date('Y-m-d');

// Ambil data penjualan
$query = "SELECT p.*, pj.total_penjualan, pj.status_penjualan, u.nama_user FROM penjualan pj
          JOIN pesanan p ON pj.id_pesanan = p.id_pesanan
          JOIN user u ON p.id_user = u.id_user
          WHERE DATE(pj.tanggal_penjualan) BETWEEN ? AND ?
          ORDER BY pj.tanggal_penjualan DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $dari_tgl, $hingga_tgl);
$stmt->execute();
$penjualan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Statistik
$total_penjualan = 0;
$total_transaksi = count($penjualan);
$rata_rata = 0;

foreach ($penjualan as $pj) {
    $total_penjualan += $pj['total_penjualan'];
}

if ($total_transaksi > 0) {
    $rata_rata = $total_penjualan / $total_transaksi;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Pantera Owner</title>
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
            grid-template-columns: 1fr 1fr auto;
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
        
        .form-group-modern input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group-modern input:focus {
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
                    <a href="laporan_penjualan.php" class="active">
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
                    <h1>Laporan Penjualan</h1>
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
                    <h1>Laporan Penjualan</h1>
                    <p>Analisis dan monitoring penjualan bisnis Anda</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">💰</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></h3>
                            <p>Total Penjualan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📊</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_transaksi ?></h3>
                            <p>Total Transaksi</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);">📉</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($rata_rata, 0, ',', '.') ?></h3>
                            <p>Rata-rata Penjualan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">📅</div>
                        <div class="stat-info-modern">
                            <h3><?= date('d', strtotime($hingga_tgl)) - date('d', strtotime($dari_tgl)) + 1 ?></h3>
                            <p>Hari</p>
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
                            
                            <button type="submit" class="btn-modern btn-modern-primary">
                                Tampilkan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Sales Table -->
                <h2 class="section-title-modern">Detail Penjualan</h2>
                
                <?php if (empty($penjualan)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">📈</div>
                        <h3>Tidak Ada Data Penjualan</h3>
                        <p>Belum ada data penjualan untuk periode yang dipilih</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>No Pesanan</th>
                                    <th>Customer</th>
                                    <th>Total Penjualan</th>
                                    <th>Status</th>
                                    <th>Tanggal Penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($penjualan as $pj): ?>
                                    <tr>
                                        <td><strong>#<?= $pj['id_pesanan'] ?></strong></td>
                                        <td><?= htmlspecialchars($pj['nama_user']) ?></td>
                                        <td><strong style="color: #27AE60;">Rp <?= number_format($pj['total_penjualan'], 0, ',', '.') ?></strong></td>
                                        <td>
                                            <span class="badge-modern selesai">
                                                ✅ <?= ucfirst($pj['status_penjualan']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($pj['tanggal_penjualan'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background: #f8f9fa; font-weight: 700;">
                                    <td colspan="2" style="text-align: right;">TOTAL:</td>
                                    <td><strong style="color: #27AE60; font-size: 1.1rem;">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></strong></td>
                                    <td colspan="2"></td>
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