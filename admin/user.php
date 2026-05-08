<?php
// admin/user.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

$error = '';
$success = '';

// Proses update status user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_user = $_POST['id_user'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    $stmt = $conn->prepare("UPDATE user SET status=? WHERE id_user=?");
    $stmt->bind_param("si", $status, $id_user);
    
    if ($stmt->execute()) {
        $success = 'Status user berhasil diperbarui';
    } else {
        $error = 'Gagal memperbarui status';
    }
}

// Proses hapus user
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM user WHERE id_user=? AND role='customer'");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = 'User berhasil dihapus';
        header("Location: user.php");
        exit;
    } else {
        $error = 'Gagal menghapus user';
    }
}

// Ambil data user dengan filter
$filter_role = $_GET['role'] ?? '';
$query = "SELECT * FROM user";

if ($filter_role) {
    $stmt = $conn->prepare("SELECT * FROM user WHERE role = ? ORDER BY tanggal_daftar DESC");
    $stmt->bind_param("s", $filter_role);
    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $query .= " ORDER BY tanggal_daftar DESC";
    $users = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

// Hitung statistik
$total_users = count($users);
$total_customer = 0;
$total_admin = 0;
$total_aktif = 0;

foreach ($users as $u) {
    if ($u['role'] == 'customer') $total_customer++;
    if ($u['role'] == 'admin') $total_admin++;
    if ($u['status'] == 'aktif') $total_aktif++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Pantera Admin</title>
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
        
        /* Status Select */
        .status-select {
            padding: 6px 12px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .status-select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .status-select option[value="aktif"] {
            color: #27AE60;
        }
        
        .status-select option[value="nonaktif"] {
            color: #E74C3C;
        }
        
        /* Role Badge Colors */
        .badge-modern.customer {
            background: #E3F2FD;
            color: #1976D2;
        }
        
        .badge-modern.admin {
            background: #F3E5F5;
            color: #7B1FA2;
        }
        
        .badge-modern.owner {
            background: #FFF3E0;
            color: #F57C00;
        }
        
        .badge-modern.aktif {
            background: #E8F5E9;
            color: #2E7D32;
        }
        
        .badge-modern.nonaktif {
            background: #FFEBEE;
            color: #C62828;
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
                    <a href="user.php" class="active">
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
                    <h1>Kelola User</h1>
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
                    <h1>Manajemen User</h1>
                    <p>Kelola pengguna sistem dengan mudah dan efisien</p>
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
                        <span>✅ <?= htmlspecialchars($success) ?></span>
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
                        <div class="stat-icon-modern">👥</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_users ?></h3>
                            <p>Total User</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">🛍️</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_customer ?></h3>
                            <p>Total Customer</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">👨‍💼</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_admin ?></h3>
                            <p>Total Admin</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern">✅</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_aktif ?></h3>
                            <p>User Aktif</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Buttons -->
                <div class="filter-buttons">
                    <a href="user.php" class="filter-btn <?= !$filter_role ? 'active' : '' ?>">
                        Semua User
                    </a>
                    <a href="?role=customer" class="filter-btn <?= $filter_role == 'customer' ? 'active' : '' ?>">
                        Customer
                    </a>
                    <a href="?role=admin" class="filter-btn <?= $filter_role == 'admin' ? 'active' : '' ?>">
                        Admin
                    </a>
                    <a href="?role=owner" class="filter-btn <?= $filter_role == 'owner' ? 'active' : '' ?>">
                        Owner
                    </a>
                </div>
                
                <!-- Users Table -->
                <h2 class="section-title-modern">
                    Daftar User
                    <?php if ($filter_role): ?>
                        - <?= ucfirst($filter_role) ?>
                    <?php endif; ?>
                </h2>
                
                <?php if (empty($users)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">👥</div>
                        <h3>Tidak Ada User</h3>
                        <p>Belum ada user yang terdaftar dalam kategori ini</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>No HP</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Terdaftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><strong>#<?= $u['id_user'] ?></strong></td>
                                        <td><?= htmlspecialchars($u['nama_user']) ?></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td><?= htmlspecialchars($u['no_hp'] ?? '-') ?></td>
                                        <td>
                                            <span class="badge-modern <?= $u['role'] ?>">
                                                <?= ucfirst($u['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                                <select name="status" class="status-select" onchange="if(confirm('Ubah status user ini?')) this.form.submit();">
                                                    <option value="aktif" <?= $u['status'] == 'aktif' ? 'selected' : '' ?>>✅ Aktif</option>
                                                    <option value="nonaktif" <?= $u['status'] == 'nonaktif' ? 'selected' : '' ?>>❌ Non-Aktif</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td><?= date('d M Y', strtotime($u['tanggal_daftar'])) ?></td>
                                        <td>
                                            <?php if ($u['role'] == 'customer'): ?>
                                                <a href="?delete=<?= $u['id_user'] ?>" 
                                                   class="btn-modern btn-modern-secondary btn-modern-sm" 
                                                   onclick="return confirm('Yakin ingin menghapus user ini?')"
                                                   style="background: #E74C3C; color: white;">
                                                    Hapus
                                                </a>
                                            <?php else: ?>
                                                <span style="color: #95a5a6; font-size: 0.9rem;">-</span>
                                            <?php endif; ?>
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