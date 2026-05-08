<?php
// admin/ulasan.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

// Ambil data ulasan
$stmt = $conn->query("SELECT u.*, p.nama_produk, usr.nama_user FROM ulasan u 
                     JOIN produk p ON u.id_produk = p.id_produk
                     JOIN user usr ON u.id_user = usr.id_user
                     ORDER BY u.tanggal_ulasan DESC");
$ulasan = $stmt->fetch_all(MYSQLI_ASSOC);

// Hitung statistik
$total_ulasan = count($ulasan);

$stmt_avg = $conn->query("SELECT AVG(rating) as avg_rating FROM ulasan");
$avg_rating = $stmt_avg->fetch_assoc()['avg_rating'] ?? 0;

// Hitung distribusi rating
$rating_5 = 0;
$rating_4 = 0;
$rating_3 = 0;
$rating_low = 0;

foreach ($ulasan as $u) {
    if ($u['rating'] == 5) $rating_5++;
    elseif ($u['rating'] == 4) $rating_4++;
    elseif ($u['rating'] == 3) $rating_3++;
    else $rating_low++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Produk - Pantera Admin</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
        /* Rating Stars */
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
        
        /* Review Card for Mobile */
        .review-card-mobile {
            display: none;
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .review-product {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 5px;
        }
        
        .review-user {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        
        .review-comment {
            color: #2c3e50;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .review-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: #95a5a6;
        }
        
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
        }
        
        .filter-btn:hover {
            border-color: #F39C12;
            color: #F39C12;
        }
        
        .filter-btn.active {
            background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%);
            color: white;
            border-color: #F39C12;
        }
        
        @media (max-width: 768px) {
            .table-container-modern {
                display: none;
            }
            
            .review-card-mobile {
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
                    <a href="pembayaran.php">
                        <span>Pembayaran</span>
                    </a>
                </li>
                <li>
                    <a href="ulasan.php" class="active">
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
                    <h1>Ulasan Produk</h1>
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
                    <p>Pantau feedback dan kepuasan pelanggan terhadap produk Anda</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid-modern">
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%);">⭐</div>
                        <div class="stat-info-modern">
                            <h3><?= number_format($avg_rating, 1) ?></h3>
                            <p>Rata-rata Rating</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">📝</div>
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
                
                <!-- Filter Buttons -->
                <div class="filter-buttons">
                    <button class="filter-btn active" onclick="filterReviews('all')">
                        Semua Ulasan
                    </button>
                    <button class="filter-btn" onclick="filterReviews('5')">
                        5 Bintang
                    </button>
                    <button class="filter-btn" onclick="filterReviews('4')">
                        4 Bintang
                    </button>
                    <button class="filter-btn" onclick="filterReviews('3')">
                        3 Bintang
                    </button>
                    <button class="filter-btn" onclick="filterReviews('low')">
                        Rendah
                    </button>
                </div>
                
                <!-- Reviews Section -->
                <h2 class="section-title-modern">Daftar Ulasan</h2>
                
                <?php if (empty($ulasan)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">⭐</div>
                        <h3>Belum Ada Ulasan</h3>
                        <p>Belum ada ulasan dari customer untuk produk Anda</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop View -->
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
                            <tbody id="reviewTableBody">
                                <?php foreach ($ulasan as $u): ?>
                                    <tr data-rating="<?= $u['rating'] ?>">
                                        <td><strong><?= htmlspecialchars($u['nama_produk']) ?></strong></td>
                                        <td><?= htmlspecialchars($u['nama_user']) ?></td>
                                        <td>
                                            <div class="rating-stars">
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
                    
                    <!-- Mobile View -->
                    <div id="reviewCardContainer">
                        <?php foreach ($ulasan as $u): ?>
                            <div class="review-card-mobile" data-rating="<?= $u['rating'] ?>">
                                <div class="review-header">
                                    <div>
                                        <div class="review-product">
                                            <?= htmlspecialchars($u['nama_produk']) ?>
                                        </div>
                                        <div class="review-user">
                                            👤 <?= htmlspecialchars($u['nama_user']) ?>
                                        </div>
                                    </div>
                                    <div class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="<?= $i <= $u['rating'] ? 'star-filled' : 'star-empty' ?>">
                                                <?= $i <= $u['rating'] ? '⭐' : '☆' ?>
                                            </span>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="review-comment">
                                    <?= nl2br(htmlspecialchars($u['komentar'])) ?>
                                </div>
                                
                                <div class="review-footer">
                                    <span>📅 <?= date('d M Y', strtotime($u['tanggal_ulasan'])) ?></span>
                                    <span style="color: #F39C12; font-weight: 600;">
                                        <?= $u['rating'] ?>/5 ⭐
                                    </span>
                                </div>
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
        
        function filterReviews(rating) {
            // Update active button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter table rows (Desktop)
            const rows = document.querySelectorAll('#reviewTableBody tr');
            rows.forEach(row => {
                const rowRating = parseInt(row.dataset.rating);
                
                if (rating === 'all') {
                    row.style.display = '';
                } else if (rating === 'low') {
                    row.style.display = rowRating <= 2 ? '' : 'none';
                } else {
                    row.style.display = rowRating == rating ? '' : 'none';
                }
            });
            
            // Filter cards (Mobile)
            const cards = document.querySelectorAll('.review-card-mobile');
            cards.forEach(card => {
                const cardRating = parseInt(card.dataset.rating);
                
                if (rating === 'all') {
                    card.style.display = 'block';
                } else if (rating === 'low') {
                    card.style.display = cardRating <= 2 ? 'block' : 'none';
                } else {
                    card.style.display = cardRating == rating ? 'block' : 'none';
                }
            });
        }
    </script>
</body>
</html>