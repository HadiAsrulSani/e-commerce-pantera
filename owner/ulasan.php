<?php
// owner/ulasan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('owner');

// Ambil data ulasan produk
$query = "SELECT u.*, p.nama_produk, usr.nama_user FROM ulasan u 
          JOIN produk p ON u.id_produk = p.id_produk
          JOIN user usr ON u.id_user = usr.id_user
          ORDER BY u.tanggal_ulasan DESC";

$stmt = $conn->query($query);
$ulasan = $stmt->fetch_all(MYSQLI_ASSOC);

// Produk dengan rating terbaik
$stmt_best = $conn->query("SELECT p.id_produk, p.nama_produk, AVG(u.rating) as avg_rating, COUNT(u.id_ulasan) as total_review
                          FROM produk p
                          LEFT JOIN ulasan u ON p.id_produk = u.id_produk
                          GROUP BY p.id_produk
                          HAVING avg_rating IS NOT NULL
                          ORDER BY avg_rating DESC, total_review DESC
                          LIMIT 5");
$best_products = $stmt_best->fetch_all(MYSQLI_ASSOC);

// Statistik
$total_ulasan = count($ulasan);
$rating_5 = 0;
$rating_4 = 0;
$total_rating = 0;

foreach ($ulasan as $u) {
    $total_rating += $u['rating'];
    if ($u['rating'] == 5) $rating_5++;
    if ($u['rating'] == 4) $rating_4++;
}

$avg_rating = $total_ulasan > 0 ? $total_rating / $total_ulasan : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Produk - Pantera Owner</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
        .top-products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .product-rating-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid #F39C12;
        }
        
        .product-rating-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .product-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 15px;
        }
        
        .rating-display {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .rating-number {
            font-size: 2rem;
            font-weight: 700;
            color: #F39C12;
        }
        
        .rating-stars {
            font-size: 1.2rem;
            letter-spacing: 2px;
        }
        
        .rating-stars .star-filled {
            color: #F39C12;
        }
        
        .rating-stars .star-empty {
            color: #ecf0f1;
        }
        
        .review-count {
            color: #7f8c8d;
            font-size: 0.9rem;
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
                    <a href="laporan_transaksi.php">
                        <span>Laporan Transaksi</span>
                    </a>
                </li>
                <li>
                    <a href="ulasan.php" class="active">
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
                    <h1>Ulasan & Rating Produk</h1>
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
                    <h1>Ulasan & Rating Produk</h1>
                    <p>Monitor feedback dan kepuasan pelanggan</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%);">⭐</div>
                        <div class="stat-info-modern">
                            <h3><?= number_format($avg_rating, 1) ?></h3>
                            <p>Rating Rata-rata</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📝</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_ulasan ?></h3>
                            <p>Total Ulasan</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">🌟</div>
                        <div class="stat-info-modern">
                            <h3><?= $rating_5 ?></h3>
                            <p>Rating 5 Bintang</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">👍</div>
                        <div class="stat-info-modern">
                            <h3><?= $rating_4 ?></h3>
                            <p>Rating 4 Bintang</p>
                        </div>
                    </div>
                </div>
                
                <!-- Top Products -->
                <h2 class="section-title-modern">Top Produk Berdasarkan Rating</h2>
                
                <?php if (empty($best_products)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">⭐</div>
                        <h3>Belum Ada Rating</h3>
                        <p>Belum ada produk yang mendapat ulasan</p>
                    </div>
                <?php else: ?>
                    <div class="top-products-grid">
                        <?php foreach ($best_products as $index => $bp): ?>
                            <div class="product-rating-card">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                    <div style="background: linear-gradient(135deg, #F39C12, #E67E22); color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem;">
                                        #<?= $index + 1 ?>
                                    </div>
                                    <div class="product-name"><?= htmlspecialchars($bp['nama_produk']) ?></div>
                                </div>
                                
                                <div class="rating-display">
                                    <div class="rating-number"><?= number_format($bp['avg_rating'], 1) ?></div>
                                    <div>
                                        <div class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="<?= $i <= round($bp['avg_rating']) ? 'star-filled' : 'star-empty' ?>">
                                                    <?= $i <= round($bp['avg_rating']) ? '⭐' : '☆' ?>
                                                </span>
                                            <?php endfor; ?>
                                        </div>
                                        <div class="review-count">
                                            <?= $bp['total_review'] ?> ulasan
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- All Reviews Table -->
                <h2 class="section-title-modern" style="margin-top: 40px;">Semua Ulasan</h2>
                
                <?php if (empty($ulasan)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">⭐</div>
                        <h3>Belum Ada Ulasan</h3>
                        <p>Belum ada ulasan dari customer</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Customer</th>
                                    <th>Rating</th>
                                    <th>Komentar</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ulasan as $u): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($u['nama_produk']) ?></strong></td>
                                        <td><?= htmlspecialchars($u['nama_user']) ?></td>
                                        <td>
                                            <div class="rating-stars" style="font-size: 1rem;">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <span class="<?= $i <= $u['rating'] ? 'star-filled' : 'star-empty' ?>">
                                                        <?= $i <= $u['rating'] ? '⭐' : '☆' ?>
                                                    </span>
                                                <?php endfor; ?>
                                            </div>
                                            <small style="color: #7f8c8d;">(<?= $u['rating'] ?>/5)</small>
                                        </td>
                                        <td style="max-width: 300px;">
                                            <?= nl2br(htmlspecialchars($u['komentar'])) ?>
                                        </td>
                                        <td><?= date('d M Y', strtotime($u['tanggal_ulasan'])) ?></td>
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