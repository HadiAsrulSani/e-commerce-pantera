<?php
// admin/pesanan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

$error = '';
$success = '';

// Proses update status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_pesanan = $_POST['id_pesanan'] ?? 0;
    $status = $_POST['status'] ?? '';
    $no_resi = $_POST['no_resi'] ?? '';
    
    $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan=?, no_resi=? WHERE id_pesanan=?");
    $stmt->bind_param("ssi", $status, $no_resi, $id_pesanan);
    
    if ($stmt->execute()) {
        header("Location: pesanan.php?success=1");
        exit;
    } else {
        $error = 'Gagal memperbarui status';
    }
}

// Ambil data pesanan dengan filter
$filter_status = $_GET['status'] ?? '';
$query = "SELECT p.*, u.nama_user, u.email FROM pesanan p JOIN user u ON p.id_user = u.id_user";

if ($filter_status) {
    $stmt = $conn->prepare("SELECT p.*, u.nama_user, u.email FROM pesanan p 
                           JOIN user u ON p.id_user = u.id_user 
                           WHERE p.status_pesanan = ? 
                           ORDER BY p.tanggal_pesanan DESC");
    $stmt->bind_param("s", $filter_status);
    $stmt->execute();
    $pesanan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $query .= " ORDER BY p.tanggal_pesanan DESC";
    $pesanan = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

// Hitung statistik
$total_pesanan = count($pesanan);
$pesanan_pending = 0;
$pesanan_diproses = 0;
$pesanan_dikirim = 0;
$pesanan_selesai = 0;
$total_pendapatan = 0;

foreach ($pesanan as $p) {
    if ($p['status_pesanan'] == 'pending') $pesanan_pending++;
    if ($p['status_pesanan'] == 'diproses') $pesanan_diproses++;
    if ($p['status_pesanan'] == 'dikirim') $pesanan_dikirim++;
    if ($p['status_pesanan'] == 'selesai') {
        $pesanan_selesai++;
        $total_pendapatan += $p['total_harga'];
    }
}

$edit_pesanan = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT p.*, u.nama_user, u.email, u.alamat, u.no_hp 
                           FROM pesanan p 
                           JOIN user u ON p.id_user = u.id_user 
                           WHERE p.id_pesanan=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_pesanan = $stmt->get_result()->fetch_assoc();
    
    // Ambil detail item pesanan
    if ($edit_pesanan) {
        $stmt = $conn->prepare("SELECT dp.*, pr.nama_produk, pr.gambar, 
                               COALESCE(dp.harga_satuan, pr.harga) as harga 
                               FROM detail_pesanan dp 
                               JOIN produk pr ON dp.id_produk = pr.id_produk 
                               WHERE dp.id_pesanan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $detail_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Handle success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = '✅ Status pesanan berhasil diperbarui';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Pantera Admin</title>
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
        
        /* Form Container */
        .form-container-modern {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 40px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .form-container-modern h3 {
            color: #1a365d;
            margin-bottom: 25px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Order Details */
        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .order-detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .order-detail-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .order-detail-value {
            font-size: 1rem;
            color: #2c3e50;
            font-weight: 600;
        }
        
        /* Order Items */
        .order-items {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .order-items h4 {
            margin-bottom: 15px;
            color: #1a365d;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px;
            background: white;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .order-item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #ecf0f1;
        }
        
        .order-item-placeholder {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1a365d, #2c5282);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .order-item-info {
            flex: 1;
        }
        
        .order-item-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .order-item-details {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        
        .order-item-total {
            font-weight: 700;
            color: #1a365d;
            font-size: 1.1rem;
        }
        
        /* Form Elements */
        .form-group-modern {
            margin-bottom: 20px;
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
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        @media (max-width: 768px) {
            .order-details-grid {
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
                    <a href="pesanan.php" class="active">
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
                    <h1>Kelola Pesanan</h1>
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
                    <h1>Manajemen Pesanan</h1>
                    <p>Kelola dan lacak semua pesanan pelanggan</p>
                </div>
                
                <!-- Flash Messages -->
                <?php if ($error): ?>
                    <div class="flash-alert-modern error">
                        <span> <?= htmlspecialchars($error) ?></span>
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
                        <div class="stat-icon-modern">🛒</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_pesanan ?></h3>
                            <p>Total Pesanan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%);">⏳</div>
                        <div class="stat-info-modern">
                            <h3><?= $pesanan_pending ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📦</div>
                        <div class="stat-info-modern">
                            <h3><?= $pesanan_diproses + $pesanan_dikirim ?></h3>
                            <p>Dalam Proses</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">✅</div>
                        <div class="stat-info-modern">
                            <h3><?= $pesanan_selesai ?></h3>
                            <p>Selesai</p>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Form -->
                <?php if ($edit_pesanan): ?>
                    <div class="form-container-modern">
                        <h3>Edit Pesanan #<?= $edit_pesanan['id_pesanan'] ?></h3>
                        
                        <!-- Order Details -->
                        <div class="order-details-grid">
                            <div class="order-detail-item">
                                <span class="order-detail-label">Customer</span>
                                <span class="order-detail-value"><?= htmlspecialchars($edit_pesanan['nama_user']) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Email</span>
                                <span class="order-detail-value"><?= htmlspecialchars($edit_pesanan['email']) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">No. HP</span>
                                <span class="order-detail-value"><?= htmlspecialchars($edit_pesanan['no_hp'] ?? '-') ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Tanggal Pesanan</span>
                                <span class="order-detail-value"><?= date('d M Y, H:i', strtotime($edit_pesanan['tanggal_pesanan'])) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Total Pembayaran</span>
                                <span class="order-detail-value" style="color: #27AE60; font-size: 1.2rem;">
                                    Rp <?= number_format($edit_pesanan['total_harga'], 0, ',', '.') ?>
                                </span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Metode Pembayaran</span>
                                <span class="order-detail-value"><?= ucfirst($edit_pesanan['metode_pembayaran'] ?? 'Transfer') ?></span>
                            </div>
                        </div>
                        
                        <!-- Address -->
                        <?php if (!empty($edit_pesanan['alamat'])): ?>
                            <div style="padding: 15px; background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                                <span class="order-detail-label">Alamat Pengiriman</span>
                                <p style="margin-top: 8px; color: #2c3e50; line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($edit_pesanan['alamat'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Order Items -->
                        <?php if (isset($detail_items) && !empty($detail_items)): ?>
                            <div class="order-items">
                                <h4>Item Pesanan</h4>
                                <?php foreach ($detail_items as $item): ?>
                                    <div class="order-item">
                                        <?php if (!empty($item['gambar']) && file_exists('../images/produk/' . $item['gambar'])): ?>
                                            <img src="../images/produk/<?= htmlspecialchars($item['gambar']) ?>" 
                                                 alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                                 class="order-item-image">
                                        <?php else: ?>
                                            <div class="order-item-placeholder">📦</div>
                                        <?php endif; ?>
                                        
                                        <div class="order-item-info">
                                            <div class="order-item-name"><?= htmlspecialchars($item['nama_produk']) ?></div>
                                            <div class="order-item-details">
                                                <?= $item['jumlah'] ?> x Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                                            </div>
                                        </div>
                                        
                                        <div class="order-item-total">
                                            Rp <?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.') ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Update Form -->
                        <form method="POST">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id_pesanan" value="<?= $edit_pesanan['id_pesanan'] ?>">
                            
                            <div class="form-group-modern">
                                <label>Status Pesanan</label>
                                <select name="status" required>
                                    <option value="pending" <?= $edit_pesanan['status_pesanan'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="diproses" <?= $edit_pesanan['status_pesanan'] == 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                    <option value="dikirim" <?= $edit_pesanan['status_pesanan'] == 'dikirim' ? 'selected' : '' ?>>Dikirim</option>
                                    <option value="selesai" <?= $edit_pesanan['status_pesanan'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                    <option value="dibatalkan" <?= $edit_pesanan['status_pesanan'] == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                </select>
                            </div>
                            
                            <div class="form-group-modern">
                                <label>No. Resi Pengiriman</label>
                                <input type="text" name="no_resi" value="<?= htmlspecialchars($edit_pesanan['no_resi'] ?? '') ?>" placeholder="Masukkan nomor resi (opsional)">
                                <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                                    Isi nomor resi saat status diubah menjadi "Dikirim"
                                </small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-modern btn-modern-primary">
                                    Update Status
                                </button>
                                <a href="pesanan.php" class="btn-modern btn-modern-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
                
                <!-- Filter Buttons -->
                <div class="filter-buttons">
                    <a href="pesanan.php" class="filter-btn <?= !$filter_status ? 'active' : '' ?>">
                        Semua Pesanan
                    </a>
                    <a href="?status=pending" class="filter-btn <?= $filter_status == 'pending' ? 'active' : '' ?>">
                        Pending
                    </a>
                    <a href="?status=diproses" class="filter-btn <?= $filter_status == 'diproses' ? 'active' : '' ?>">
                        Diproses
                    </a>
                    <a href="?status=dikirim" class="filter-btn <?= $filter_status == 'dikirim' ? 'active' : '' ?>">
                        Dikirim
                    </a>
                    <a href="?status=selesai" class="filter-btn <?= $filter_status == 'selesai' ? 'active' : '' ?>">
                        Selesai
                    </a>
                    <a href="?status=dibatalkan" class="filter-btn <?= $filter_status == 'dibatalkan' ? 'active' : '' ?>">
                        Dibatalkan
                    </a>
                </div>
                
                <!-- Orders Table -->
                <h2 class="section-title-modern">Daftar Pesanan</h2>
                
                <?php if (empty($pesanan)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">🛒</div>
                        <h3>Belum Ada Pesanan</h3>
                        <p>Belum ada pesanan dari customer</p>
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
                                    <th>Resi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pesanan as $p): ?>
                                    <tr>
                                        <td><strong>#<?= $p['id_pesanan'] ?></strong></td>
                                        <td><?= htmlspecialchars($p['nama_user']) ?></td>
                                        <td><strong>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong></td>
                                        <td>
                                            <span class="badge-modern <?= $p['status_pesanan'] ?>">
                                                <?php
                                                $icons = [
                                                    'pending' => '',
                                                    'diproses' => '',
                                                    'dikirim' => '',
                                                    'selesai' => '',
                                                    'dibatalkan' => ''
                                                ];
                                                echo $icons[$p['status_pesanan']] ?? '';
                                                ?>
                                                <?= ucfirst($p['status_pesanan']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y', strtotime($p['tanggal_pesanan'])) ?></td>
                                        <td>
                                            <?php if (!empty($p['no_resi'])): ?>
                                                <span style="color: #27AE60; font-weight: 600;">
                                                    <?= htmlspecialchars($p['no_resi']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #95a5a6;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="?edit=<?= $p['id_pesanan'] ?>" class="btn-modern btn-modern-primary btn-modern-sm">
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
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