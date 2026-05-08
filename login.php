<?php
// login.php

include 'config.php';
include 'classes/Auth.php';

$auth = new Auth($conn);
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validasi server-side
    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (strlen($password) < 6 || strlen($password) > 12) {
        $error = 'Password harus 6-12 karakter';
    } else {
        $result = $auth->login($email, $password);
        
        if ($result['success']) {
            $_SESSION['role'] = trim($_SESSION['role']);
            $role = $_SESSION['role'];
            
            if ($role === 'admin') {
                header("Location: admin/dashboard.php");
                exit();
            } elseif ($role === 'owner') {
                header("Location: owner/dashboard.php");
                exit();
            } else {
                $redirect = $_GET['redirect'] ?? '';
                if (!empty($redirect)) {
                    header("Location: $redirect");
                } else {
                    header("Location: customer/index.php");
                }
                exit();
            }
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
    <title>Login - Pantera</title>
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
        <div class="modern-login-wrapper">
            <!-- Left Panel - Visual -->
            <div class="login-visual-panel">
                <div class="brand-logo">
                    <img src="images/logo.jpg" alt="Pantera Logo">
                </div>
                <div class="brand-name">PANTERA</div>
                <div class="brand-tagline">
                    <h3>Selamat Datang Kembali!</h3>
                    <p>Masuk ke akun Anda untuk mengakses semua fitur dan layanan terbaik kami</p>
                </div>
            </div>

            <!-- Right Panel - Form -->
            <div class="login-form-panel">
                <div class="form-header-modern">
                    <h2>Masuk</h2>
                    <p>Silakan masukkan kredensial Anda untuk melanjutkan</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert-modern alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" class="form">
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
                        <label for="password">Password</label>
                        <div class="input-wrapper-modern">
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Masukkan password Anda" 
                                    minlength="6"
                                    maxlength="12"
                                    required
                                >
                                <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                                    <!-- Eye Icon (Hidden) -->
                                    <svg id="eye-icon" style="display: none;" viewBox="0 0 24 24">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <!-- Eye Off Icon (Visible by default) -->
                                    <svg id="eye-off-icon" viewBox="0 0 24 24">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="password-hint">Min. 6 karakter</div>
                    </div>
                    
                    <button type="submit" class="btn-login-modern">Masuk Sekarang</button>
                </form>
                
                <div class="auth-links-modern">
                    <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
                    <a href="index.php" class="back-link">← Kembali ke Beranda</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            const eyeOffIcon = document.getElementById('eye-off-icon');
            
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