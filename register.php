<?php
// register.php - Updated dengan fitur show/hide password

include 'config.php';
include 'classes/Auth.php';

$auth = new Auth($conn);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    
    // Validasi server-side
    if (empty($nama) || empty($email) || empty($password) || empty($no_hp) || empty($alamat)) {
        $error = 'Semua field harus diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (strlen($password) < 6 || strlen($password) > 12) {
        $error = 'Password harus 6-12 karakter';
    } elseif ($password !== $password_confirm) {
        $error = 'Password tidak cocok';
    } else {
        $result = $auth->register($nama, $email, $password, $no_hp, $alamat, $role);
        
        if ($result['success']) {
            $success = 'Registrasi berhasil! Silakan <a href="login.php" style="color: inherit; text-decoration: underline;">login</a>';
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pantera</title>
    <!-- CSS Files -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <style>
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        
        .password-wrapper input {
            padding-right: 45px !important;
            width: 100%;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.6;
            transition: opacity 0.3s ease;
            z-index: 10;
            color: #334155;
        }
        
        .toggle-password:hover {
            opacity: 1;
        }
        
        .toggle-password:focus {
            outline: none;
        }
        
        .toggle-password svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        
        .password-hint {
            font-size: 0.85rem;
            color: #64748b;
            font-style: italic;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <div class="auth-container-modern">
        <div class="modern-register-wrapper">
            <!-- Left Panel - Visual -->
            <div class="register-visual-panel">
                <div class="brand-logo">
                    <img src="images/logo.jpg" alt="Pantera Logo">
                </div>
                <div class="brand-name">PANTERA</div>
                <div class="brand-tagline">
                    <h3>Bergabung Bersama Kami!</h3>
                    <p>Daftar sekarang dan nikmati berbagai keuntungan eksklusif</p>
                </div>
            </div>

            <!-- Right Panel - Form -->
            <div class="register-form-panel">
                <div class="form-header-modern">
                    <h2>Buat Akun Baru</h2>
                    <p>Isi form di bawah ini untuk mendaftar</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert-modern alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert-modern alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <form method="POST" class="form" id="registerForm">
                    <div class="form-group-modern">
                        <label for="nama">Nama Lengkap</label>
                        <div class="input-wrapper-modern">
                            <input 
                                type="text" 
                                id="nama" 
                                name="nama" 
                                placeholder="Masukkan nama lengkap Anda" 
                                value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group-modern">
                            <label for="email">Email</label>
                            <div class="input-wrapper-modern">
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    placeholder="nama@email.com" 
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                    required
                                >
                            </div>
                        </div>
                        
                        <div class="form-group-modern">
                            <label for="no_hp">No. HP</label>
                            <div class="input-wrapper-modern">
                                <input 
                                    type="tel" 
                                    id="no_hp" 
                                    name="no_hp" 
                                    placeholder="08xxxxxxxxxx" 
                                    value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group-modern">
                            <label for="password">Password</label>
                            <div class="input-wrapper-modern">
                                <div class="password-wrapper">
                                    <input 
                                        type="password" 
                                        id="password" 
                                        name="password" 
                                        placeholder="Buat password" 
                                        minlength="6"
                                        maxlength="12"
                                        required
                                    >
                                    <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Toggle password visibility">
                                        <!-- Eye Icon (Hidden) -->
                                        <svg id="eye-icon-password" style="display: none;" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <!-- Eye Off Icon (Visible by default) -->
                                        <svg id="eye-off-icon-password" viewBox="0 0 24 24">
                                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                            <line x1="1" y1="1" x2="23" y2="23"></line>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group-modern">
                            <label for="password_confirm">Konfirmasi Password</label>
                            <div class="input-wrapper-modern">
                                <div class="password-wrapper">
                                    <input 
                                        type="password" 
                                        id="password_confirm" 
                                        name="password_confirm" 
                                        placeholder="Ulangi password" 
                                        minlength="6"
                                        maxlength="12"
                                        required
                                    >
                                    <button type="button" class="toggle-password" onclick="togglePassword('password_confirm')" aria-label="Toggle password confirmation visibility">
                                        <!-- Eye Icon (Hidden) -->
                                        <svg id="eye-icon-password_confirm" style="display: none;" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <!-- Eye Off Icon (Visible by default) -->
                                        <svg id="eye-off-icon-password_confirm" viewBox="0 0 24 24">
                                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                            <line x1="1" y1="1" x2="23" y2="23"></line>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group-modern">
                        <label for="alamat">Alamat Lengkap</label>
                        <textarea 
                            id="alamat" 
                            name="alamat" 
                            placeholder="Masukkan alamat lengkap Anda" 
                            required
                        ><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group-modern">
                        <label for="role">Daftar Sebagai</label>
                        <select id="role" name="role" required>
                            <option value="customer" <?= ($_POST['role'] ?? '') === 'customer' ? 'selected' : '' ?>>Customer</option>
                            <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="owner" <?= ($_POST['role'] ?? '') === 'owner' ? 'selected' : '' ?>>Owner</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-register-modern">Daftar Sekarang</button>
                </form>
                
                <div class="auth-links-modern">
                    <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const eyeIcon = document.getElementById('eye-icon-' + fieldId);
            const eyeOffIcon = document.getElementById('eye-off-icon-' + fieldId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.style.display = 'block';
                eyeOffIcon.style.display = 'none';
            } else {
                passwordInput.type = 'password';
                eyeIcon.style.display = 'none';
                eyeOffIcon.style.display = 'block';
            }
        }
    </script>
</body>
</html>