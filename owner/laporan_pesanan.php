<?php
// owner/laporan_pesanan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('owner');

// Filter
$filter_status = $_GET['status'] ?? '';
$dari_tgl = $_GET['dari_tgl'] ?? date('Y-m-01');
$hingga_tgl = $_GET['hingga_tgl'] ?? date('Y-m-d');

// Query dasar
$query = "SELECT p.*, u.nama_user FROM pesanan p
          JOIN user u ON p.id_user = u.id_user
          WHERE DATE(p.tanggal_pesanan) BETWEEN ? AND ?";

$params = [$dari_tgl, $hingga_tgl];
$types = "ss";

if ($filter_status) {
    $query .= " AND p.status_pesanan = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$query .= " ORDER BY p.tanggal_pesanan DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Statistik
$total_pesanan = count($pesanan);
$total_nilai = 0;
$pending = 0;
$selesai = 0;

foreach ($pesanan as $p) {
    $total_nilai += $p['total_harga'];
    if ($p['status_pesanan'] == 'pending') $pending++;
    if ($p['status_pesanan'] == 'selesai') $selesai++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pesanan - Pantera Owner</title>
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
                    <a href="laporan_pesanan.php" class="active">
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
                    <h1>Laporan Pesanan</h1>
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
                    <h1>Laporan Pesanan</h1>
                    <p>Monitor dan analisis pesanan customer</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📦</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_pesanan ?></h3>
                            <p>Total Pesanan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">💰</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_nilai, 0, ',', '.') ?></h3>
                            <p>Nilai Total</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">⏳</div>
                        <div class="stat-info-modern">
                            <h3><?= $pending ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">✅</div>
                        <div class="stat-info-modern">
                            <h3><?= $selesai ?></h3>
                            <p>Selesai</p>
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
                                <label>Status</label>
                                <select name="status">
                                    <option value="">Semua Status</option>
                                    <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                    <option value="diproses" <?= $filter_status == 'diproses' ? 'selected' : '' ?>>⚙️ Diproses</option>
                                    <option value="dikirim" <?= $filter_status == 'dikirim' ? 'selected' : '' ?>>🚚 Dikirim</option>
                                    <option value="selesai" <?= $filter_status == 'selesai' ? 'selected' : '' ?>>✅ Selesai</option>
                                    <option value="dibatalkan" <?= $filter_status == 'dibatalkan' ? 'selected' : '' ?>>❌ Dibatalkan</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn-modern btn-modern-primary">
                                Tampilkan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Orders Table -->
                <h2 class="section-title-modern">Detail Pesanan</h2>
                
                <?php if (empty($pesanan)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">🛒</div>
                        <h3>Tidak Ada Data Pesanan</h3>
                        <p>Belum ada data pesanan untuk periode yang dipilih</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>No Pesanan</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pesanan as $p): ?>
                                    <tr>
                                        <td><strong>#<?= $p['id_pesanan'] ?></strong></td>
                                        <td><?= htmlspecialchars($p['nama_user']) ?></td>
                                        <td><strong style="color: #27AE60;">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong></td>
                                        <td>
                                            <span class="badge-modern <?= $p['status_pesanan'] ?>">
                                                <?php
                                                $icons = [
                                                    'pending' => '⏳',
                                                    'diproses' => '⚙️',
                                                    'dikirim' => '🚚',
                                                    'selesai' => '✅',
                                                    'dibatalkan' => '❌'
                                                ];
                                                echo $icons[$p['status_pesanan']] ?? '';
                                                ?>
                                                <?= ucfirst($p['status_pesanan']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y', strtotime($p['tanggal_pesanan'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background: #f8f9fa; font-weight: 700;">
                                    <td colspan="2" style="text-align: right;">TOTAL NILAI:</td>
                                    <td><strong style="color: #27AE60; font-size: 1.1rem;">Rp <?= number_format($total_nilai, 0, ',', '.') ?></strong></td>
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