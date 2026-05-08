<?php
// classes/Auth.php

session_start();

class Auth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Registrasi user baru
    public function register($nama, $email, $password, $no_hp, $alamat, $role) {
        $email = $this->conn->real_escape_string($email);
        $nama = $this->conn->real_escape_string($nama);
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Cek email sudah terdaftar
        $check = $this->conn->prepare("SELECT id_user FROM user WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            return ['success' => false, 'message' => 'Email sudah terdaftar'];
        }
        
        // Insert user baru
        $stmt = $this->conn->prepare("INSERT INTO user (nama_user, email, password, no_hp, alamat, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $nama, $email, $password_hash, $no_hp, $alamat, $role);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Registrasi berhasil'];
        } else {
            return ['success' => false, 'message' => 'Registrasi gagal'];
        }
    }
    
    // Login user
    public function login($email, $password) {
        $email = $this->conn->real_escape_string($email);
        
        $stmt = $this->conn->prepare("SELECT id_user, nama_user, email, password, role FROM user WHERE email = ? AND status = 'aktif'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['nama_user'] = $user['nama_user'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                return ['success' => true, 'message' => 'Login berhasil'];
            } else {
                return ['success' => false, 'message' => 'Password salah'];
            }
        }
        
        return ['success' => false, 'message' => 'Email tidak ditemukan'];
    }
    
    // Logout
    public function logout() {
        session_destroy();
        return true;
    }
    
    // Cek user sudah login
    public function isLogin() {
        return isset($_SESSION['id_user']);
    }
    
    // Cek role
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    // Redirect jika belum login
    public function requireLogin() {
        if (!$this->isLogin()) {
            header("Location: login.php");
            exit;
        }
    }
    
    // Redirect jika bukan role yang diinginkan
    public function requireRole($role) {
        if (!$this->isLogin() || !$this->hasRole($role)) {
            header("Location: index.php");
            exit;
        }
    }
}

?>