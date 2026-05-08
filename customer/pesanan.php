<?php
// customer/pesanan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';
require_once '../cart-functions.php';

$auth = new Auth($conn);

// Redirect ke login jika belum login
if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/pesanan.php");
    exit;
}

$auth->requireRole('customer');

$id_user = $_SESSION['id_user'];

// Inisialisasi cart untuk badge
$cart = new ShoppingCart();
$totalItems = $cart->getItemCount();

// Ambil data pesanan user
$stmt = $conn->prepare("SELECT * FROM pesanan WHERE id_user = ? ORDER BY tanggal_pesanan DESC");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Hitung statistik
$total_pesanan = count($pesanan);
$pesanan_pending = 0;
$pesanan_selesai = 0;
$total_belanja = 0;

foreach ($pesanan as $p) {
    if ($p['status_pesanan'] == 'pending') $pesanan_pending++;
    if ($p['status_pesanan'] == 'selesai') {
        $pesanan_selesai++;
        $total_belanja += $p['total_harga'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Pantera</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <link rel="stylesheet" href="../css/landing.css">
    <style>
        /* Customer Navbar */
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
        
        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 10px 20px;
            background: white;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            color: #7f8c8d;
        }
        
        .filter-tab:hover {
            border-color: #3498db;
            color: #3498db;
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
            color: white;
            border-color: #1a365d;
        }
        
        /* Order Card untuk Mobile View */
        .order-card-mobile {
            display: none;
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        @media (max-width: 768px) {
            .table-container-modern {
                display: none;
            }
            
            .order-card-mobile {
                display: block;
            }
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
                <li><a href="index.php">Produk</a></li>
                <li><a href="pesanan.php" class="active">Pesanan Saya</a></li>
                <li>
                    <a href="keranjang.php" class="cart-link">
                        Keranjang
                        <?php if ($totalItems > 0): ?>
                            <span class="cart-badge"><?= $totalItems ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <div class="customer-container">
        <!-- Welcome Section -->
        <div class="welcome-section-modern">
            <h1>Pesanan Saya</h1>
            <p>Pantau status pesanan Anda secara real-time</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid-modern">
            <div class="stat-card-modern">
                <div class="stat-icon-modern">📋</div>
                <div class="stat-info-modern">
                    <h3><?= $total_pesanan ?></h3>
                    <p>Total Pesanan</p>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon-modern">⏳</div>
                <div class="stat-info-modern">
                    <h3><?= $pesanan_pending ?></h3>
                    <p>Menunggu Konfirmasi</p>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon-modern">✅</div>
                <div class="stat-info-modern">
                    <h3><?= $pesanan_selesai ?></h3>
                    <p>Pesanan Selesai</p>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon-modern">💰</div>
                <div class="stat-info-modern">
                    <h3>Rp <?= number_format($total_belanja, 0, ',', '.') ?></h3>
                    <p>Total Belanja</p>
                </div>
            </div>
        </div>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterOrders('all')">Semua</button>
            <button class="filter-tab" onclick="filterOrders('pending')">Pending</button>
            <button class="filter-tab" onclick="filterOrders('diproses')">Diproses</button>
            <button class="filter-tab" onclick="filterOrders('dikirim')">Dikirim</button>
            <button class="filter-tab" onclick="filterOrders('selesai')">Selesai</button>
            <button class="filter-tab" onclick="filterOrders('dibatalkan')">Dibatalkan</button>
        </div>
        
        <!-- Orders Table (Desktop) -->
        <h2 class="section-title-modern">Daftar Pesanan</h2>
        
        <?php if (empty($pesanan)): ?>
            <div class="empty-state-modern">
                <div class="icon">📦</div>
                <h3>Belum Ada Pesanan</h3>
                <p>Anda belum memiliki riwayat pesanan. Mulai belanja sekarang!</p>
                <a href="index.php" class="btn-modern btn-modern-primary" style="margin-top: 20px;">
                    Mulai Belanja
                </a>
            </div>
        <?php else: ?>
            <!-- Desktop View -->
            <div class="table-container-modern">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>No Pesanan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Metode Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="orderTableBody">
                        <?php foreach ($pesanan as $p): ?>
                            <tr data-status="<?= $p['status_pesanan'] ?>">
                                <td><strong>#<?= $p['id_pesanan'] ?></strong></td>
                                <td><?= date('d M Y, H:i', strtotime($p['tanggal_pesanan'])) ?></td>
                                <td><strong>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong></td>
                                <td>
                                    <span class="badge-modern <?= $p['status_pesanan'] ?>">
                                        <?= ucfirst($p['status_pesanan']) ?>
                                    </span>
                                </td>
                                <td><?= !empty($p['metode_pembayaran']) ? ucfirst($p['metode_pembayaran']) : '-' ?></td>
                                <td>
                                    <a href="detail_pesanan.php?id=<?= $p['id_pesanan'] ?>" class="btn-modern btn-modern-primary btn-modern-sm">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile View -->
            <div id="orderCardContainer">
                <?php foreach ($pesanan as $p): ?>
                    <div class="order-card-mobile" data-status="<?= $p['status_pesanan'] ?>">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                            <div>
                                <h3 style="margin: 0 0 5px 0; color: #1a365d; font-size: 1.1rem;">
                                    #<?= $p['id_pesanan'] ?>
                                </h3>
                                <p style="margin: 0; color: #7f8c8d; font-size: 0.9rem;">
                                    <?= date('d M Y, H:i', strtotime($p['tanggal_pesanan'])) ?>
                                </p>
                            </div>
                            <span class="badge-modern <?= $p['status_pesanan'] ?>">
                                <?= ucfirst($p['status_pesanan']) ?>
                            </span>
                        </div>
                        
                        <div style="border-top: 1px solid #ecf0f1; padding-top: 15px; margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #7f8c8d;">Total:</span>
                                <strong style="color: #1a365d; font-size: 1.2rem;">
                                    Rp <?= number_format($p['total_harga'], 0, ',', '.') ?>
                                </strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #7f8c8d;">Pembayaran:</span>
                                <span style="font-weight: 600;"><?= !empty($p['metode_pembayaran']) ? ucfirst($p['metode_pembayaran']) : '-' ?></span>
                            </div>
                        </div>
                        
                        <a href="detail_pesanan.php?id=<?= $p['id_pesanan'] ?>" class="btn-modern btn-modern-primary" style="width: 100%; text-align: center;">
                            Lihat Detail Pesanan
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function filterOrders(status) {
            // Update active tab
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter table rows (Desktop)
            const rows = document.querySelectorAll('#orderTableBody tr');
            rows.forEach(row => {
                if (status === 'all' || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Filter cards (Mobile)
            const cards = document.querySelectorAll('.order-card-mobile');
            cards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Check if any visible
            const visibleRows = document.querySelectorAll('#orderTableBody tr[style=""]');
            if (visibleRows.length === 0 && status !== 'all') {
                // Could add "no results" message here
            }
        }
    </script>
</body>
</html>