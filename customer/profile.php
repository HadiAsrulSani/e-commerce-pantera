<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Pantera</title>
    <link rel="stylesheet" href="../css/profile.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <div class="navbar-logo">
                    <img src="../images/logo.jpg" alt="Pantera Logo">
                </div>
                <h1>PANTERA</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="index.php">Produk</a></li>
                <li><a href="pesanan.php">Pesanan Saya</a></li>
                <li><a href="keranjang.php">Keranjang</a></li>
                <li><a href="profile.php" class="active">Profil</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Profile Container -->
    <div class="profile-container">
        <!-- Sidebar -->
        <aside class="profile-sidebar">
            <div class="profile-user">
                <div class="profile-avatar">J</div>
                <div class="profile-user-info">
                    <h3>John LBF</h3>
                    <p>Customer</p>
                </div>
            </div>

            <ul class="profile-menu">
                <li class="profile-menu-item">
                    <a href="#akun" class="profile-menu-link active" onclick="showTab('akun'); return false;">
                        <span>Akun Saya</span>
                    </a>
                </li>
                <li class="profile-menu-item">
                    <a href="pesanan.php" class="profile-menu-link">
                        <span>Pesanan Saya</span>
                    </a>
                </li>
                <li class="profile-menu-item">
                    <a href="#alamat" class="profile-menu-link" onclick="showTab('alamat'); return false;">
                        <span>Alamat Saya</span>
                    </a>
                </li>
                <li class="profile-menu-item">
                    <a href="#keamanan" class="profile-menu-link" onclick="showTab('keamanan'); return false;">
                        <span>Keamanan</span>
                    </a>
                </li>
                <li class="profile-menu-item">
                    <a href="#notifikasi" class="profile-menu-link" onclick="showTab('notifikasi'); return false;">
                        <span>Notifikasi</span>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="profile-content">
            <!-- Tab: Akun Saya -->
            <div id="tab-akun" class="tab-content" style="display: block;">
                <div class="profile-header">
                    <h2>Profil Saya</h2>
                    <p>Kelola informasi profil Anda untuk mengontrol, melindungi dan mengamankan akun</p>
                </div>

                <!-- Photo Upload -->
                <div class="profile-photo-section">
                    <div class="profile-photo-preview" id="photoPreview">
                        J
                    </div>
                    <div class="profile-photo-info">
                        <h3>Foto Profil</h3>
                        <p>Format: JPG, PNG. Ukuran maksimal 2MB</p>
                        <input type="file" id="photoInput" accept="image/*" style="display: none;">
                        <button type="button" class="btn-upload" onclick="document.getElementById('photoInput').click()">
                            Pilih Foto
                        </button>
                    </div>
                </div>

                <!-- Profile Form -->
                <form id="profileForm" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" value="John LBF" required>
                        </div>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="johnlbf" disabled>
                            <small>Username tidak dapat diubah</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="john@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="telepon">Nomor Telepon</label>
                            <input type="tel" id="telepon" name="telepon" value="08123456789">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="1990-01-01">
                        </div>
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin">
                                <option value="">Pilih</option>
                                <option value="L">Laki-laki</option>
                                <option value="P" selected>Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" placeholder="Masukkan alamat lengkap Anda">Jl. Contoh No. 123, Jakarta</textarea>
                    </div>

                    <div>
                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                        <button type="button" class="btn-secondary" onclick="location.reload()">Batal</button>
                    </div>
                </form>
            </div>

            <!-- Tab: Alamat -->
            <div id="tab-alamat" class="tab-content">
                <div class="profile-header">
                    <h2>Alamat Saya</h2>
                    <p>Kelola alamat pengiriman Anda</p>
                </div>
                <div class="alert alert-info">
                    <span>Fitur manajemen alamat akan segera tersedia</span>
                </div>
            </div>

            <!-- Tab: Keamanan -->
            <div id="tab-keamanan" class="tab-content">
                <div class="profile-header">
                    <h2>Keamanan Akun</h2>
                    <p>Kelola kata sandi dan keamanan akun Anda</p>
                </div>

                <div class="alert alert-info">
                    <span>Pastikan kata sandi Anda kuat dan unik untuk melindungi akun Anda</span>
                </div>

                <div class="security-card">
                    <h3>Ubah Kata Sandi</h3>
                    <p>Terakhir diubah 30 hari yang lalu</p>
                    <form id="passwordForm" method="POST">
                        <div class="form-group">
                            <label for="password_lama">Kata Sandi Lama</label>
                            <input type="password" id="password_lama" name="password_lama" required>
                        </div>
                        <div class="form-group">
                            <label for="password_baru">Kata Sandi Baru</label>
                            <input type="password" id="password_baru" name="password_baru" required>
                            <small>Minimal 8 karakter, kombinasi huruf dan angka</small>
                        </div>
                        <div class="form-group">
                            <label for="password_konfirmasi">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" id="password_konfirmasi" name="password_konfirmasi" required>
                        </div>
                        <button type="submit" class="btn-primary">Ubah Kata Sandi</button>
                    </form>
                </div>
            </div>

            <!-- Tab: Notifikasi -->
            <div id="tab-notifikasi" class="tab-content">
                <div class="profile-header">
                    <h2>Notifikasi</h2>
                    <p>Kelola pengaturan notifikasi Anda</p>
                </div>
                <div class="alert alert-info">
                    <span>Fitur notifikasi akan segera tersedia</span>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Tab Navigation
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.style.display = 'none';
            });

            // Remove active class from all menu items
            document.querySelectorAll('.profile-menu-link').forEach(link => {
                link.classList.remove('active');
            });

            // Show selected tab
            document.getElementById('tab-' + tabName).style.display = 'block';

            // Add active class to clicked menu item
            event.target.closest('.profile-menu-link').classList.add('active');
        }

        // Photo Preview
        document.getElementById('photoInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validasi ukuran file (max 2MB)
                if (file.size > 2097152) {
                    alert('Ukuran file maksimal 2MB!');
                    return;
                }
                
                // Validasi tipe file
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file harus JPG, PNG, atau GIF!');
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('photoPreview').innerHTML = 
                        '<img src="' + e.target.result + '" alt="Preview">';
                }
                reader.readAsDataURL(file);
            }
        });

        // Profile Form Submit
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validasi form
            const nama = document.getElementById('nama').value.trim();
            const email = document.getElementById('email').value.trim();
            
            if (!nama || !email) {
                alert('Nama dan email harus diisi!');
                return;
            }
            
            // Di sini nanti akan dikirim ke server menggunakan AJAX atau submit biasa
            alert('Profil berhasil diperbarui!');
            
            // Uncomment baris di bawah untuk submit ke server
            // this.submit();
        });

        // Password Form Submit
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const passwordLama = document.getElementById('password_lama').value;
            const passwordBaru = document.getElementById('password_baru').value;
            const passwordKonfirmasi = document.getElementById('password_konfirmasi').value;
            
            // Validasi password baru minimal 8 karakter
            if (passwordBaru.length < 8) {
                alert('Password baru minimal 8 karakter!');
                return;
            }
            
            // Validasi konfirmasi password
            if (passwordBaru !== passwordKonfirmasi) {
                alert('Kata sandi baru dan konfirmasi tidak cocok!');
                return;
            }
            
            // Di sini nanti akan dikirim ke server
            alert('Kata sandi berhasil diubah!');
            this.reset();
            
            // Uncomment baris di bawah untuk submit ke server
            // this.submit();
        });
    </script>
</body>
</html>