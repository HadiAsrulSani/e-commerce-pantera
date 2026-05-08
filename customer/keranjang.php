<?php
// customer/keranjang.php - Updated
include '../config.php';
include '../classes/Auth.php';
require_once '../cart-functions.php';

$auth = new Auth($conn);

if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/keranjang.php");
    exit;
}

$auth->requireRole('customer');
$cart = new ShoppingCart();

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update':
                $cartKey = $_POST['cart_key'] ?? '';
                $quantity = (int)($_POST['quantity'] ?? 1);
                $cart->updateQuantity($cartKey, $quantity);
                setFlashMessage('Jumlah produk berhasil diupdate!', 'success');
                break;
                
            case 'remove':
                $cartKey = $_POST['cart_key'] ?? '';
                $cart->removeItem($cartKey);
                setFlashMessage('Produk berhasil dihapus dari keranjang!', 'success');
                break;
                
            case 'clear':
                $cart->clearCart();
                setFlashMessage('Keranjang berhasil dikosongkan!', 'success');
                break;
        }
        header("Location: keranjang.php");
        exit;
    }
}

$cartItems = $cart->getItems();
$totalPrice = $cart->getTotal();
$totalItems = $cart->getItemCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Pantera</title>
    <link rel="stylesheet" href="../css/dashboard-modern.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
        }

        /* Navbar */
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
            text-decoration: none;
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

        /* Cart Container */
        .cart-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
        }

        /* Cart Items */
        .cart-items-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .clear-cart-btn {
            background: none;
            border: none;
            color: #e74c3c;
            cursor: pointer;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .clear-cart-btn:hover {
            background: #fee;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 100px;
            height: 120px;
            background: #f8f9fa;
            border-radius: 8px;
            overflow: hidden;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            font-size: 2.5rem;
        }

        .item-details {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .item-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .item-variant {
            font-size: 0.9rem;
            color: #666;
        }

        .item-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #3498db;
        }

        .item-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 15px;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }

        .qty-btn {
            width: 35px;
            height: 35px;
            border: none;
            background: white;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
        }

        .qty-btn:hover {
            background: #f0f0f0;
        }

        .qty-input {
            width: 50px;
            height: 35px;
            border: none;
            text-align: center;
            font-weight: 600;
        }

        .remove-btn {
            background: none;
            border: none;
            color: #e74c3c;
            cursor: pointer;
            font-size: 0.9rem;
            padding: 5px;
        }

        .remove-btn:hover {
            text-decoration: underline;
        }

        /* Summary Section */
        .cart-summary {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .summary-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .summary-row.total {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            padding-top: 15px;
            border-top: 2px solid #e0e0e0;
            margin-top: 20px;
        }

        .summary-total-price {
            color: #27AE60;
            font-size: 1.5rem;
        }

        .checkout-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(130deg, #2c5282, #1a365d);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 82, 130, 0.4);
        }

        .continue-shopping {
            width: 100%;
            padding: 10px;
            background: white;
            color: #2c5282;
            border: 2px solid #2c5282;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            box-sizing: border-box;
         }
        

        .continue-shopping:hover {
            background: #f0f8ff;
        }

        .free-shipping {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 0.9rem;
            text-align: center;
            font-weight: 600;
        }

        /* Empty Cart */
        .empty-cart {
            background: white;
            border-radius: 10px;
            padding: 60px 30px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .empty-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .empty-text {
            color: #666;
            margin-bottom: 30px;
        }

        /* Flash Message */
        .flash-alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .flash-alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .flash-alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 968px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            .cart-summary {
                position: static;
            }

            .cart-item {
                grid-template-columns: 80px 1fr;
            }

            .item-actions {
                grid-column: 1 / -1;
                flex-direction: row;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar-modern">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand-modern">
                <div class="navbar-logo">
                    <img src="../images/logo.jpg" alt="Pantera Logo">
                </div>
                <h1>PANTERA</h1>
            </a>
            
            <ul class="navbar-menu-modern">
                <li><a href="index.php">Produk</a></li>
                <li><a href="pesanan.php">Pesanan Saya</a></li>
                <li><a href="keranjang.php" class="active">Keranjang (<?= $totalItems ?>)</a></li>
                <li><a href="profile.php">Profil</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="cart-container">
        <h1 class="page-title">Keranjang Belanja</h1>

        <!-- Flash Message -->
        <?php if ($flash = getFlashMessage()): ?>
            <div class="flash-alert <?= $flash['type'] ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <!-- Empty Cart -->
            <div class="empty-cart">
                <div class="empty-icon">🛒</div>
                <h2 class="empty-title">Keranjang Belanja Kosong</h2>
                <p class="empty-text">Anda belum menambahkan produk ke keranjang</p>
                <a href="index.php" class="checkout-btn" style="max-width: 300px; margin: 0 auto; display: block;">
                    Mulai Belanja
                </a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <!-- Cart Items -->
                <div class="cart-items-section">
                    <div class="section-header">
                        <h2 class="section-title">Item Keranjang (<?= count($cartItems) ?>)</h2>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="clear-cart-btn" onclick="return confirm('Yakin ingin mengosongkan keranjang?')">
                                🗑️ Kosongkan Keranjang
                            </button>
                        </form>
                    </div>

                    <?php foreach ($cartItems as $cartKey => $item): ?>
                        <?php $subtotal = $item['harga'] * $item['qty']; ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <?php if (!empty($item['gambar']) && file_exists('../images/produk/' . $item['gambar'])): ?>
                                    <img src="../images/produk/<?= htmlspecialchars($item['gambar']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
                                <?php else: ?>
                                    <div class="item-placeholder">📦</div>
                                <?php endif; ?>
                            </div>

                            <div class="item-details">
                                <h3 class="item-name"><?= htmlspecialchars($item['nama']) ?></h3>
                                <?php if (!empty($item['size']) || !empty($item['color'])): ?>
                                    <p class="item-variant">
                                        <?php if (!empty($item['size'])): ?>
                                            Size: <strong><?= htmlspecialchars($item['size']) ?></strong>
                                        <?php endif; ?>
                                        <?php if (!empty($item['color'])): ?>
                                            <?= !empty($item['size']) ? ' | ' : '' ?>
                                            Warna: <strong><?= htmlspecialchars($item['color']) ?></strong>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <p class="item-price">Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                            </div>

                            <div class="item-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_key" value="<?= $cartKey ?>">
                                    <div class="quantity-control">
                                        <button type="submit" name="quantity" value="<?= max(1, $item['qty'] - 1) ?>" class="qty-btn">−</button>
                                        <input type="number" class="qty-input" value="<?= $item['qty'] ?>" readonly>
                                        <button type="submit" name="quantity" value="<?= $item['qty'] + 1 ?>" class="qty-btn">+</button>
                                    </div>
                                </form>

                                <div>
                                    <strong style="color: #2c3e50;">Rp <?= number_format($subtotal, 0, ',', '.') ?></strong>
                                </div>

                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_key" value="<?= $cartKey ?>">
                                    <button type="submit" class="remove-btn" onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                        🗑️ Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3 class="summary-title">Ringkasan Belanja</h3>
                    
                    <div class="summary-row">
                        <span>Total Item:</span>
                        <strong><?= $totalItems ?> produk</strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <strong>Rp <?= number_format($totalPrice, 0, ',', '.') ?></strong>
                    </div>

                    <div class="summary-row total">
                        <span>Total Pembayaran:</span>
                        <span class="summary-total-price">Rp <?= number_format($totalPrice, 0, ',', '.') ?></span>
                    </div>

                    <a href="pembayaran.php" class="checkout-btn">
                        Lanjut ke Pembayaran
                    </a>

                    <a href="index.php" class="continue-shopping">
                        Lanjut Belanja
                    </a>

                    <div class="free-shipping">
                        ✓ Gratis Ongkir untuk semua pesanan
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>