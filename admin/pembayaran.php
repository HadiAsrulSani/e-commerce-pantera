<?php

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

$error = '';
$success = '';

// Proses konfirmasi pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_pembayaran = $_POST['id_pembayaran'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    $stmt = $conn->prepare("UPDATE pembayaran SET status_pembayaran=? WHERE id_pembayaran=?");
    $stmt->bind_param("si", $status, $id_pembayaran);
    
    if ($stmt->execute()) {
        // Jika pembayaran berhasil, buat transaksi
        if ($status == 'berhasil') {
            $stmt_pb = $conn->prepare("SELECT jumlah_bayar FROM pembayaran WHERE id_pembayaran=?");
            $stmt_pb->bind_param("i", $id_pembayaran);
            $stmt_pb->execute();
            $pb = $stmt_pb->get_result()->fetch_assoc();
            
            $tipe = 'pemasukan';
            $deskripsi = 'Pembayaran dari customer #' . $id_pembayaran;
            
            $stmt_tr = $conn->prepare("INSERT INTO transaksi (id_pembayaran, tipe_transaksi, jumlah, deskripsi) 
                                      VALUES (?, ?, ?, ?)");
            $stmt_tr->bind_param("isds", $id_pembayaran, $tipe, $pb['jumlah_bayar'], $deskripsi);
            $stmt_tr->execute();
            $stmt_tr->close();
        }
        
        header("Location: pembayaran.php?success=" . ($status == 'berhasil' ? '1' : '2'));
        exit;
    } else {
        $error = 'Gagal memperbarui status';
    }
}

// Ambil data pembayaran dengan filter
$filter_status = $_GET['status'] ?? '';
$query = "SELECT pb.*, p.id_pesanan, u.nama_user, u.email FROM pembayaran pb 
          JOIN pesanan p ON pb.id_pesanan = p.id_pesanan
          JOIN user u ON p.id_user = u.id_user";

if ($filter_status) {
    $stmt = $conn->prepare($query . " WHERE pb.status_pembayaran = ? ORDER BY pb.tanggal_pembayaran DESC");
    $stmt->bind_param("s", $filter_status);
    $stmt->execute();
    $pembayaran = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $query .= " ORDER BY pb.tanggal_pembayaran DESC";
    $pembayaran = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

// Hitung statistik
$total_pembayaran = count($pembayaran);
$pending = 0;
$berhasil = 0;
$gagal = 0;
$total_nilai = 0;

foreach ($pembayaran as $pb) {
    if ($pb['status_pembayaran'] == 'pending') $pending++;
    if ($pb['status_pembayaran'] == 'berhasil') {
        $berhasil++;
        $total_nilai += $pb['jumlah_bayar'];
    }
    if ($pb['status_pembayaran'] == 'gagal') $gagal++;
}

// Handle success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = '✅ Pembayaran berhasil dikonfirmasi';
    elseif ($_GET['success'] == 2) $success = '❌ Pembayaran berhasil ditolak';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pembayaran - Pantera Admin</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            background: white;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            color: #7f8c8d;
            text-decoration: none;
            display: inline-block;
        }
        
        .filter-btn:hover {
            border-color: #3498db;
            color: #3498db;
        }
        
        .filter-btn.active {
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
            color: white;
            border-color: #1a365d;
        }
        
        /* Payment Status Select */
        .payment-select {
            padding: 8px 12px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .payment-select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        /* Badge Colors */
        .badge-modern.pending {
            background: #FFF3E0;
            color: #F57C00;
        }
        
        .badge-modern.berhasil {
            background: #E8F5E9;
            color: #2E7D32;
        }
        
        .badge-modern.gagal {
            background: #FFEBEE;
            color: #C62828;
        }
        
        /* Payment Details Card */
        .payment-card-mobile {
            display: none;
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .payment-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .payment-id {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a365d;
        }
        
        .payment-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: #27AE60;
        }
        
        .payment-info {
            margin-bottom: 15px;
        }
        
        .payment-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .payment-info-label {
            color: #7f8c8d;
        }
        
        .payment-info-value {
            font-weight: 600;
            color: #2c3e50;
        }
        
        @media (max-width: 768px) {
            .table-container-modern {
                display: none;
            }
            
            .payment-card-mobile {
                display: block;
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
                    <p>Admin Panel</p>
                </div>
            </div>
            <ul class="sidebar-menu-modern">
                <li>
                    <a href="dashboard.php">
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
                    <a href="pembayaran.php" class="active">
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
                    <h1>Kelola Pembayaran</h1>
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
                    <h1>Manajemen Pembayaran</h1>
                    <p>Kelola dan verifikasi pembayaran customer</p>
                </div>
                
                <!-- Flash Messages -->
                <?php if ($error): ?>
                    <div class="flash-alert-modern error">
                        <span>❌ <?= htmlspecialchars($error) ?></span>
                    </div>
                    <script>
                        setTimeout(() => {
                            document.querySelector('.flash-alert-modern').style.display = 'none';
                        }, 3000);
                    </script>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="flash-alert-modern success">
                        <span><?= htmlspecialchars($success) ?></span>
                    </div>
                    <script>
                        setTimeout(() => {
                            document.querySelector('.flash-alert-modern').style.display = 'none';
                        }, 3000);
                    </script>
                <?php endif; ?>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">💳</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_pembayaran ?></h3>
                            <p>Total Pembayaran</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%);">⏳</div>
                        <div class="stat-info-modern">
                            <h3><?= $pending ?></h3>
                            <p>Menunggu Konfirmasi</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">✅</div>
                        <div class="stat-info-modern">
                            <h3><?= $berhasil ?></h3>
                            <p>Berhasil</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">💰</div>
                        <div class="stat-info-modern">
                            <h3>Rp <?= number_format($total_nilai, 0, ',', '.') ?></h3>
                            <p>Total Nilai</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Buttons -->
                <div class="filter-buttons">
                    <a href="pembayaran.php" class="filter-btn <?= !$filter_status ? 'active' : '' ?>">
                        Semua Pembayaran
                    </a>
                    <a href="?status=pending" class="filter-btn <?= $filter_status == 'pending' ? 'active' : '' ?>">
                        Pending
                    </a>
                    <a href="?status=berhasil" class="filter-btn <?= $filter_status == 'berhasil' ? 'active' : '' ?>">
                        Berhasil
                    </a>
                    <a href="?status=gagal" class="filter-btn <?= $filter_status == 'gagal' ? 'active' : '' ?>">
                        Gagal
                    </a>
                </div>
                
                <!-- Payment Table -->
                <h2 class="section-title-modern">Daftar Pembayaran</h2>
                
                <?php if (empty($pembayaran)): ?>
                    <div class="empty-state-modern">
                        <div class="icon"></div>
                        <h3>Belum Ada Pembayaran</h3>
                        <p>Belum ada transaksi pembayaran dari customer</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop View -->
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>No Pesanan</th>
                                    <th>Customer</th>
                                    <th>Jumlah</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pembayaran as $pb): ?>
                                    <tr>
                                        <td><strong>#<?= $pb['id_pembayaran'] ?></strong></td>
                                        <td><strong>#<?= $pb['id_pesanan'] ?></strong></td>
                                        <td><?= htmlspecialchars($pb['nama_user']) ?></td>
                                        <td><strong style="color: #27AE60;">Rp <?= number_format($pb['jumlah_bayar'], 0, ',', '.') ?></strong></td>
                                        <td><?= ucfirst(str_replace('_', ' ', $pb['metode_pembayaran'])) ?></td>
                                        <td>
                                            <span class="badge-modern <?= $pb['status_pembayaran'] ?>">
                                                <?php
                                                $icons = [
                                                    'pending' => '',
                                                    'berhasil' => '',
                                                    'gagal' => ''
                                                ];
                                                echo $icons[$pb['status_pembayaran']] ?? '';
                                                ?>
                                                <?= ucfirst($pb['status_pembayaran']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($pb['tanggal_pembayaran'])) ?></td>
                                        <td>
                                            <?php if ($pb['status_pembayaran'] == 'pending'): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id_pembayaran" value="<?= $pb['id_pembayaran'] ?>">
                                                    <select name="status" class="payment-select" onchange="if(confirm('Yakin ingin mengubah status pembayaran?')) this.form.submit();">
                                                        <option value="">-- Pilih Aksi --</option>
                                                        <option value="berhasil">Konfirmasi</option>
                                                        <option value="gagal">Tolak</option>
                                                    </select>
                                                </form>
                                            <?php else: ?>
                                                <span style="color: #95a5a6;">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Mobile View -->
                    <div id="paymentCardContainer">
                        <?php foreach ($pembayaran as $pb): ?>
                            <div class="payment-card-mobile">
                                <div class="payment-header">
                                    <div>
                                        <div class="payment-id">#<?= $pb['id_pembayaran'] ?></div>
                                        <div style="font-size: 0.85rem; color: #7f8c8d; margin-top: 3px;">
                                            Pesanan #<?= $pb['id_pesanan'] ?>
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div class="payment-amount">
                                            Rp <?= number_format($pb['jumlah_bayar'], 0, ',', '.') ?>
                                        </div>
                                        <span class="badge-modern <?= $pb['status_pembayaran'] ?>" style="margin-top: 5px;">
                                            <?php
                                            $icons = ['pending' => '', 'berhasil' => '', 'gagal' => ''];
                                            echo $icons[$pb['status_pembayaran']] ?? '';
                                            ?>
                                            <?= ucfirst($pb['status_pembayaran']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="payment-info">
                                    <div class="payment-info-row">
                                        <span class="payment-info-label">Customer:</span>
                                        <span class="payment-info-value"><?= htmlspecialchars($pb['nama_user']) ?></span>
                                    </div>
                                    <div class="payment-info-row">
                                        <span class="payment-info-label">Metode:</span>
                                        <span class="payment-info-value"><?= ucfirst(str_replace('_', ' ', $pb['metode_pembayaran'])) ?></span>
                                    </div>
                                    <div class="payment-info-row">
                                        <span class="payment-info-label">Tanggal:</span>
                                        <span class="payment-info-value"><?= date('d M Y, H:i', strtotime($pb['tanggal_pembayaran'])) ?></span>
                                    </div>
                                </div>
                                
                                <?php if ($pb['status_pembayaran'] == 'pending'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id_pembayaran" value="<?= $pb['id_pembayaran'] ?>">
                                        <select name="status" class="payment-select" style="width: 100%; margin-bottom: 10px;" onchange="if(confirm('Yakin ingin mengubah status pembayaran?')) this.form.submit();">
                                            <option value="">-- Pilih Aksi --</option>
                                            <option value="berhasil">Konfirmasi Pembayaran</option>
                                            <option value="gagal">Tolak Pembayaran</option>
                                        </select>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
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