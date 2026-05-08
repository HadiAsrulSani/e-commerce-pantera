<?php
// admin/produk.php - Modern Version

include '../config.php';
include '../classes/Auth.php';

$auth = new Auth($conn);
$auth->requireRole('admin');

$error = '';
$success = '';

// Proses tambah/edit produk
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_produk = $_POST['id_produk'] ?? 0;
    $nama_produk = $_POST['nama_produk'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $harga = $_POST['harga'] ?? 0;
    $stok = $_POST['stok'] ?? 0;
    $kategori = $_POST['kategori'] ?? '';
    $status = $_POST['status'] ?? 'aktif';
    // Sizes and colors (comma-separated input from admin)
    $sizes_raw = $_POST['sizes'] ?? '';
    $colors_raw = $_POST['colors'] ?? '';
    $sizes_arr = array_filter(array_map('trim', explode(',', $sizes_raw)));
    $colors_arr = array_filter(array_map('trim', explode(',', $colors_raw)));
    $opsi = ['sizes' => array_values($sizes_arr), 'colors' => array_values($colors_arr)];
    $opsi_json = json_encode($opsi);
    
    // Handle upload gambar
    $gambar = '';
    $gambar_lama = $_POST['gambar_lama'] ?? '';
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $file_name = $_FILES['gambar']['name'];
        $file_size = $_FILES['gambar']['size'];
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext) && $file_size <= 2097152) {
            $new_filename = uniqid('produk_', true) . '.' . $file_ext;
            $upload_path = '../images/produk/' . $new_filename;
            
            if (!is_dir('../images/produk/')) {
                mkdir('../images/produk/', 0755, true);
            }
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $gambar = $new_filename;
                
                if (!empty($gambar_lama) && file_exists('../images/produk/' . $gambar_lama)) {
                    unlink('../images/produk/' . $gambar_lama);
                }
            } else {
                $error = "Gagal mengupload gambar!";
            }
        } else {
            $error = "Format gambar tidak valid atau ukuran terlalu besar! (Max 2MB)";
        }
    } else {
        $gambar = $gambar_lama;
    }
    
    if (!$error) {
        // Pastikan kolom `opsi` ada (jika belum, tambahkan)
        $colRes = $conn->query("SHOW COLUMNS FROM produk LIKE 'opsi'");
        if ($colRes && $colRes->num_rows == 0) {
            $conn->query("ALTER TABLE produk ADD opsi TEXT");
        }

        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO produk (nama_produk, deskripsi, harga, stok, kategori, status, gambar) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            // Tambahkan kolom opsi jika tersedia
            if ($stmt) {
                $stmt->close();
            }
            $stmt = $conn->prepare("INSERT INTO produk (nama_produk, deskripsi, harga, stok, kategori, status, gambar, opsi) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssidissss", $nama_produk, $deskripsi, $harga, $stok, $kategori, $status, $gambar, $opsi_json);
            
            if ($stmt->execute()) {
                header("Location: produk.php?success=1");
                exit;
            } else {
                $error = 'Gagal menambahkan produk';
            }
        } elseif ($_POST['action'] == 'edit' && $id_produk) {
            // Update termasuk opsi
            $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, deskripsi=?, harga=?, stok=?, kategori=?, status=?, gambar=?, opsi=? 
                                   WHERE id_produk=?");
            $stmt->bind_param("ssidisssi", $nama_produk, $deskripsi, $harga, $stok, $kategori, $status, $gambar, $opsi_json, $id_produk);
            
            if ($stmt->execute()) {
                header("Location: produk.php?success=2");
                exit;
            } else {
                $error = 'Gagal memperbarui produk';
            }
        }
    }
}

// Proses hapus
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $stmt = $conn->prepare("SELECT gambar FROM produk WHERE id_produk=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!empty($result['gambar']) && file_exists('../images/produk/' . $result['gambar'])) {
        unlink('../images/produk/' . $result['gambar']);
    }
    
    $stmt = $conn->prepare("DELETE FROM produk WHERE id_produk=?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: produk.php?success=3");
        exit;
    } else {
        $error = 'Gagal menghapus produk';
    }
}

// Ambil data produk
$filter_status = $_GET['status'] ?? '';
$query = "SELECT * FROM produk";

if ($filter_status) {
    $stmt = $conn->prepare("SELECT * FROM produk WHERE status = ? ORDER BY tanggal_dibuat DESC");
    $stmt->bind_param("s", $filter_status);
    $stmt->execute();
    $produk = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $produk = $conn->query($query . " ORDER BY tanggal_dibuat DESC")->fetch_all(MYSQLI_ASSOC);
}

$edit_produk = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_produk = $stmt->get_result()->fetch_assoc();
}

// Decode opsi untuk prefill form pada mode edit
$edit_opsi_sizes = '';
$edit_opsi_colors = '';
if ($edit_produk && !empty($edit_produk['opsi'])) {
    $dec = json_decode($edit_produk['opsi'], true);
    if (is_array($dec)) {
        $edit_opsi_sizes = isset($dec['sizes']) ? implode(',', $dec['sizes']) : '';
        $edit_opsi_colors = isset($dec['colors']) ? implode(',', $dec['colors']) : '';
    }
}

// Hitung statistik
$total_produk = count($produk);
$produk_aktif = 0;
$stok_rendah = 0;
$total_stok = 0;

foreach ($produk as $p) {
    if ($p['status'] == 'aktif') $produk_aktif++;
    if ($p['stok'] <= 5 && $p['stok'] > 0) $stok_rendah++;
    $total_stok += $p['stok'];
}

// Handle success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = '✅ Produk berhasil ditambahkan';
    elseif ($_GET['success'] == 2) $success = '✅ Produk berhasil diperbarui';
    elseif ($_GET['success'] == 3) $success = '✅ Produk berhasil dihapus';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Pantera Admin</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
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
        
        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-grid-full {
            grid-column: 1 / -1;
        }
        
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
        .form-group-modern textarea,
        .form-group-modern select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group-modern input:focus,
        .form-group-modern textarea:focus,
        .form-group-modern select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .form-group-modern textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        /* Image Preview */
        .image-preview-container {
            margin-top: 15px;
        }
        
        .current-image,
        .new-image-preview {
            margin-bottom: 15px;
        }
        
        .current-image img,
        .new-image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            border: 3px solid #ecf0f1;
            object-fit: cover;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .new-image-preview img {
            border-color: #27ae60;
        }
        
        .image-label {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 8px;
            display: block;
        }
        
        .image-label.success {
            color: #27ae60;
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
        
        /* Product Image in Table */
        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid #ecf0f1;
        }
        
        .product-placeholder {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1a365d, #2c5282);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        /* Stock Warning */
        .stock-warning {
            color: #E74C3C;
            font-weight: 700;
        }
        
        .stock-ok {
            color: #27AE60;
            font-weight: 600;
        }
        
        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        @media (max-width: 768px) {
            .form-grid {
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
                    <a href="produk.php" class="active">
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
                    <h1>Kelola Produk</h1>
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
                    <h1>Manajemen Produk</h1>
                    <p>Kelola katalog produk toko Anda dengan mudah</p>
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
                        <div class="stat-icon-modern">📦</div>
                        <div class="stat-info-modern">
                            <h3><?= $total_produk ?></h3>
                            <p>Total Produk</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #27AE60 0%, #229954 100%);">✅</div>
                        <div class="stat-info-modern">
                            <h3><?= $produk_aktif ?></h3>
                            <p>Produk Aktif</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #E74C3C 0%, #C0392B 100%);">⚠️</div>
                        <div class="stat-info-modern">
                            <h3><?= $stok_rendah ?></h3>
                            <p>Stok Rendah</p>
                        </div>
                    </div>
                    
                    <div class="stat-card-modern">
                        <div class="stat-icon-modern" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">📊</div>
                        <div class="stat-info-modern">
                            <h3><?= number_format($total_stok) ?></h3>
                            <p>Total Stok</p>
                        </div>
                    </div>
                </div>
                
                <!-- Form Tambah/Edit Produk -->
                <div class="form-container-modern">
                    <h3>
                        <?= $edit_produk ? 'Edit Produk' : 'Tambah Produk Baru' ?>
                    </h3>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $edit_produk ? 'edit' : 'add' ?>">
                        <?php if ($edit_produk): ?>
                            <input type="hidden" name="id_produk" value="<?= $edit_produk['id_produk'] ?>">
                            <input type="hidden" name="gambar_lama" value="<?= $edit_produk['gambar'] ?? '' ?>">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group-modern form-grid-full">
                                <label>Nama Produk *</label>
                                <input type="text" name="nama_produk" value="<?= htmlspecialchars($edit_produk['nama_produk'] ?? '') ?>" required placeholder="Masukkan nama produk">
                            </div>
                            
                            <div class="form-group-modern form-grid-full">
                                <label>Deskripsi</label>
                                <textarea name="deskripsi" placeholder="Deskripsikan produk Anda..."><?= htmlspecialchars($edit_produk['deskripsi'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="form-group-modern form-grid-full">
                                <label>Gambar Produk</label>
                                
                                <?php if ($edit_produk && !empty($edit_produk['gambar']) && file_exists('../images/produk/' . $edit_produk['gambar'])): ?>
                                    <div class="current-image">
                                        <span class="image-label">Gambar saat ini:</span>
                                        <img src="../images/produk/<?= htmlspecialchars($edit_produk['gambar']) ?>" alt="Current Product">
                                    </div>
                                <?php endif; ?>
                                
                                <input type="file" name="gambar" accept="image/*" onchange="previewImage(event)">
                                <small style="color: #7f8c8d; display: block; margin-top: 8px;">
                                    Format: JPG, PNG, GIF (Max 2MB) 
                                    <?= $edit_produk ? '- Kosongkan jika tidak ingin mengubah' : '' ?>
                                </small>
                                
                                <div id="imagePreview" class="new-image-preview" style="display: none;">
                                    <span class="image-label success">✓ Preview gambar baru:</span>
                                    <img id="preview" src="" alt="Preview">
                                </div>
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Harga (Rp) *</label>
                                <input type="number" step="1" name="harga" value="<?= $edit_produk['harga'] ?? '' ?>" required placeholder="0">
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Stok *</label>
                                <input type="number" name="stok" value="<?= $edit_produk['stok'] ?? '' ?>" required placeholder="0">
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Kategori</label>
                                <input type="text" name="kategori" value="<?= htmlspecialchars($edit_produk['kategori'] ?? '') ?>" placeholder="Contoh: Elektronik, Fashion">
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Ukuran (pisahkan dengan koma)</label>
                                <input type="text" name="sizes" value="<?= htmlspecialchars($edit_opsi_sizes) ?>" placeholder="Contoh: 28,30,32">
                            </div>

                            <div class="form-group-modern">
                                <label>Warna (pisahkan dengan koma)</label>
                                <input type="text" name="colors" value="<?= htmlspecialchars($edit_opsi_colors) ?>" placeholder="Contoh: Hitam,Abu-abu,Navy">
                            </div>
                            
                            <div class="form-group-modern">
                                <label>Status</label>
                                <select name="status">
                                    <option value="aktif" <?= ($edit_produk['status'] ?? 'aktif') == 'aktif' ? 'selected' : '' ?>>✅ Aktif</option>
                                    <option value="nonaktif" <?= ($edit_produk['status'] ?? '') == 'nonaktif' ? 'selected' : '' ?>>❌ Non-Aktif</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-modern btn-modern-primary">
                                <?= $edit_produk ? 'Update Produk' : 'Tambah Produk' ?>
                            </button>
                            <?php if ($edit_produk): ?>
                                <a href="produk.php" class="btn-modern btn-modern-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Filter Buttons -->
                <div class="filter-buttons">
                    <a href="produk.php" class="filter-btn <?= !$filter_status ? 'active' : '' ?>">
                        Semua Produk
                    </a>
                    <a href="?status=aktif" class="filter-btn <?= $filter_status == 'aktif' ? 'active' : '' ?>">
                        Aktif
                    </a>
                    <a href="?status=nonaktif" class="filter-btn <?= $filter_status == 'nonaktif' ? 'active' : '' ?>">
                        Non-Aktif
                    </a>
                </div>
                
                <!-- Products Table -->
                <h2 class="section-title-modern">Daftar Produk</h2>
                
                <?php if (empty($produk)): ?>
                    <div class="empty-state-modern">
                        <div class="icon">📦</div>
                        <h3>Belum Ada Produk</h3>
                        <p>Tambahkan produk pertama Anda untuk mulai berjualan</p>
                    </div>
                <?php else: ?>
                    <div class="table-container-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Gambar</th>
                                    <th>Nama Produk</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produk as $p): ?>
                                    <tr>
                                        <td><strong>#<?= $p['id_produk'] ?></strong></td>
                                        <td>
                                            <?php if (!empty($p['gambar']) && file_exists('../images/produk/' . $p['gambar'])): ?>
                                                <img src="../images/produk/<?= htmlspecialchars($p['gambar']) ?>" 
                                                     alt="<?= htmlspecialchars($p['nama_produk']) ?>" 
                                                     class="product-image">
                                            <?php else: ?>
                                                <div class="product-placeholder">📦</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($p['nama_produk']) ?></strong></td>
                                        <td><strong>Rp <?= number_format($p['harga'], 0, ',', '.') ?></strong></td>
                                        <td>
                                            <span class="<?= $p['stok'] <= 5 ? 'stock-warning' : 'stock-ok' ?>">
                                                <?= $p['stok'] ?>
                                                <?= $p['stok'] <= 5 && $p['stok'] > 0 ? ' ⚠️' : '' ?>
                                                <?= $p['stok'] == 0 ? ' ❌' : '' ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($p['kategori']) ?></td>
                                        <td>
                                            <span class="badge-modern <?= $p['status'] ?>">
                                                <?= $p['status'] =='aktif' ? '' : '' ?> <?= ucfirst($p['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="?edit=<?= $p['id_produk'] ?>" class="btn-modern btn-modern-primary btn-modern-sm">
                                                Edit
                                            </a>
                                            <a href="?delete=<?= $p['id_produk'] ?>" 
                                               class="btn-modern btn-modern-secondary btn-modern-sm" 
                                               style="background: #E74C3C; color: white;"
                                               onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                                Hapus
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
        
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('preview');
            const previewContainer = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                previewContainer.style.display = 'none';
            }
        }
    </script>
</body>
</html>