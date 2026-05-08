<?php
// customer/detail_produk.php
include '../config.php';
include '../classes/Auth.php';
require_once '../cart-functions.php';

$auth = new Auth($conn);

if (!$auth->isLogin()) {
    header("Location: ../login.php?redirect=customer/detail_produk.php");
    exit;
}

$auth->requireRole('customer');
$cart = new ShoppingCart();

// Get product ID
$id_produk = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_produk === 0) {
    header("Location: index.php");
    exit;
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_to_cart') {
        $product = [
            'id' => $_POST['product_id'],
            'nama' => $_POST['product_nama'],
            'harga' => $_POST['product_harga'],
            'gambar' => $_POST['product_gambar'] ?? '',
            'size' => $_POST['size'] ?? '',
            'color' => $_POST['color'] ?? ''
        ];
        $quantity = (int)$_POST['quantity'];
        
        $cart->addItem($product, $quantity);
        setFlashMessage('Produk berhasil ditambahkan ke keranjang!', 'success');
        header("Location: index.php");
        exit;
    } elseif ($_POST['action'] === 'buy_now') {
        $product = [
            'id' => $_POST['product_id'],
            'nama' => $_POST['product_nama'],
            'harga' => $_POST['product_harga'],
            'gambar' => $_POST['product_gambar'] ?? '',
            'size' => $_POST['size'] ?? '',
            'color' => $_POST['color'] ?? ''
        ];
        $quantity = (int)$_POST['quantity'];
        
        $cart->addItem($product, $quantity);
        header("Location: keranjang.php");
        exit;
    }
}

// Fetch product details
$stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ? AND status = 'aktif'");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit;
}

$produk = $result->fetch_assoc();

// Fetch related products (same category or random)
$stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk != ? AND status = 'aktif' LIMIT 4");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$related_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$cartItems = $cart->getItems();
$totalItems = $cart->getItemCount();

// Decode product options (sizes/colors) if available
$opsi = [];
if (!empty($produk['opsi'])) {
    $decoded = json_decode($produk['opsi'], true);
    if (is_array($decoded)) $opsi = $decoded;
}

$available_sizes = $opsi['sizes'] ?? [];
$available_colors = $opsi['colors'] ?? [];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produk['nama_produk']) ?> - Pantera</title>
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
        
        .navbar-menu-modern a:hover {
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
        }

        .detail-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .breadcrumb {
            display: flex;
            gap: 8px;
            margin-bottom: 30px;
            font-size: 0.9rem;
            color: #666;
        }

        .breadcrumb a {
            color: #3498db;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .product-detail-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .image-gallery {
            display: flex;
            gap: 20px;
        }

        .thumbnail-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .thumbnail-item {
            width: 80px;
            height: 100px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s;
        }

        .thumbnail-item:hover,
        .thumbnail-item.active {
            border-color: #3498db;
        }

        .thumbnail-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .main-image {
            flex: 1;
            background: #f8f9fa;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
            min-height: 500px;
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .product-info {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .product-title {
            font-size: 2rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .product-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: #3498db;
        }

        .product-stock {
            display: inline-block;
            padding: 8px 16px;
            background: #d4edda;
            color: #155724;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .product-stock.out {
            background: #f8d7da;
            color: #721c24;
        }

        .selector-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .selector-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }

        .size-options,
        .color-options {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .size-option,
        .color-option {
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
            font-weight: 500;
            min-width: 60px;
            text-align: center;
        }

        .size-option:hover,
        .color-option:hover {
            border-color: #3498db;
            background: #f0f8ff;
        }

        .size-option.selected,
        .color-option.selected {
            border-color: #3498db;
            background: #3498db;
            color: white;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }

        .quantity-btn {
            width: 45px;
            height: 45px;
            border: none;
            background: white;
            font-size: 1.3rem;
            cursor: pointer;
            transition: all 0.3s;
            color: #2c3e50;
        }

        .quantity-btn:hover {
            background: #f0f0f0;
        }

        .quantity-input {
            width: 60px;
            height: 45px;
            border: none;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }

        .btn-action {
            flex: 1;
            padding: 16px 24px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-add-cart {
            background: white;
            color: #2c5282;
            border: 2px solid #2c5282;
        }

        .btn-add-cart:hover {
            background: #f0f8ff;
        }

        .btn-buy-now {
            background: linear-gradient(135deg, #2c5282, #1a365d);
            color: white;
        }

        .btn-buy-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(44, 82, 130, 0.4);
        }

        .btn-action:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .description-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #e0e0e0;
        }

        .description-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .description-content {
            color: #555;
            line-height: 1.8;
        }

        .related-section {
            margin-top: 60px;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .related-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
        }

        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .related-image {
            width: 100%;
            height: 200px;
            background: #f8f9fa;
            overflow: hidden;
        }

        .related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .related-info {
            padding: 15px;
        }

        .related-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .related-price {
            color: #3498db;
            font-weight: 700;
            font-size: 1.1rem;
        }

        @media (max-width: 968px) {
            .product-detail-wrapper {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .image-gallery {
                flex-direction: column-reverse;
            }

            .thumbnail-list {
                flex-direction: row;
            }

            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .action-buttons {
                flex-direction: column;
            }

            .related-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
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
                <li>
                    <a href="keranjang.php" class="cart-link">
                        Keranjang
                        <?php if ($totalItems > 0): ?>
                            <span class="cart-badge"><?= $totalItems ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="profile.php">Profil</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="detail-container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span>›</span>
            <a href="index.php">Produk</a>
            <span>›</span>
            <span><?= htmlspecialchars($produk['nama_produk']) ?></span>
        </div>

        <div class="product-detail-wrapper">
            <div class="image-gallery">
                <div class="thumbnail-list">
                    <?php
                    $mainImage = !empty($produk['gambar']) && file_exists('../images/produk/' . $produk['gambar']) 
                        ? '../images/produk/' . htmlspecialchars($produk['gambar']) 
                        : '';
                    
                    for ($i = 0; $i < 4; $i++):
                    ?>
                        <div class="thumbnail-item <?= $i === 0 ? 'active' : '' ?>" onclick="changeMainImage(this)">
                            <?php if ($mainImage): ?>
                                <img src="<?= $mainImage ?>" alt="Thumbnail <?= $i + 1 ?>">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #3498db, #2980b9); color: white; font-size: 2rem;">
                                    📦
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>

                <div class="main-image" id="mainImage">
                    <?php if ($mainImage): ?>
                        <img src="<?= $mainImage ?>" alt="<?= htmlspecialchars($produk['nama_produk']) ?>">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #3498db, #2980b9); color: white; font-size: 6rem;">
                            📦
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="product-info">
                <h1 class="product-title"><?= htmlspecialchars($produk['nama_produk']) ?></h1>
                
                <div class="product-price">
                    Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                </div>

                <div>
                    <span class="product-stock <?= $produk['stok'] <= 0 ? 'out' : '' ?>">
                        <?= $produk['stok'] > 0 ? 'Stok Tersedia: ' . $produk['stok'] : 'Stok Habis' ?>
                    </span>
                </div>

                <form id="productForm" method="POST">
                    <input type="hidden" name="product_id" value="<?= $produk['id_produk'] ?>">
                    <input type="hidden" name="product_nama" value="<?= htmlspecialchars($produk['nama_produk']) ?>">
                    <input type="hidden" name="product_harga" value="<?= $produk['harga'] ?>">
                    <input type="hidden" name="product_gambar" value="<?= htmlspecialchars($produk['gambar'] ?? '') ?>">
                    <input type="hidden" name="action" id="formAction" value="">
                    
                    <?php if (!empty($available_sizes)): ?>
                    <div class="selector-group">
                        <label class="selector-label">Size:</label>
                        <div class="size-options">
                            <input type="hidden" name="size" id="selectedSize" value="">
                            <?php foreach ($available_sizes as $s): ?>
                                <div class="size-option" onclick="selectSize(this, '<?= htmlspecialchars($s) ?>')"><?= htmlspecialchars($s) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="size" id="selectedSize" value="">
                    <?php endif; ?>

                    <?php if (!empty($available_colors)): ?>
                    <div class="selector-group">
                        <label class="selector-label">Warna:</label>
                        <div class="color-options">
                            <input type="hidden" name="color" id="selectedColor" value="">
                            <?php foreach ($available_colors as $c): ?>
                                <div class="color-option" onclick="selectColor(this, '<?= htmlspecialchars($c) ?>')"><?= htmlspecialchars($c) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="color" id="selectedColor" value="">
                    <?php endif; ?>

                    <div class="selector-group">
                        <label class="selector-label">Jumlah:</label>
                        <div class="quantity-selector">
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn" onclick="changeQuantity(-1)">−</button>
                                <input type="number" name="quantity" id="quantity" class="quantity-input" value="1" min="1" max="<?= $produk['stok'] ?>" readonly>
                                <button type="button" class="quantity-btn" onclick="changeQuantity(1)">+</button>
                            </div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <button type="button" class="btn-action btn-add-cart" onclick="submitForm('add_to_cart')" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                            Tambah ke Keranjang
                        </button>
                        <button type="button" class="btn-action btn-buy-now" onclick="submitForm('buy_now')" <?= $produk['stok'] <= 0 ? 'disabled' : '' ?>>
                            Beli Sekarang
                        </button>
                    </div>
                </form>

                <div class="description-section">
                    <div class="description-title">
                        DESKRIPSI
                        <span>▼</span>
                    </div>
                    <div class="description-content">
                        <?= nl2br(htmlspecialchars($produk['deskripsi'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($related_products)): ?>
            <div class="related-section">
                <h2 class="section-title">Produk Terkait</h2>
                <div class="related-grid">
                    <?php foreach ($related_products as $rp): ?>
                        <a href="detail_produk.php?id=<?= $rp['id_produk'] ?>" class="related-card">
                            <div class="related-image">
                                <?php if (!empty($rp['gambar']) && file_exists('../images/produk/' . $rp['gambar'])): ?>
                                    <img src="../images/produk/<?= htmlspecialchars($rp['gambar']) ?>" alt="<?= htmlspecialchars($rp['nama_produk']) ?>">
                                <?php else: ?>
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #3498db, #2980b9); color: white; font-size: 3rem;">
                                        📦
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="related-info">
                                <div class="related-name"><?= htmlspecialchars($rp['nama_produk']) ?></div>
                                <div class="related-price">Rp <?= number_format($rp['harga'], 0, ',', '.') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let maxStock = <?= $produk['stok'] ?>;

        function changeMainImage(thumbnail) {
            document.querySelectorAll('.thumbnail-item').forEach(t => t.classList.remove('active'));
            thumbnail.classList.add('active');
            const mainImage = document.getElementById('mainImage');
            mainImage.innerHTML = thumbnail.innerHTML;
        }

        function selectSize(element, size) {
            document.querySelectorAll('.size-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selectedSize').value = size;
        }

        function selectColor(element, color) {
            document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selectedColor').value = color;
        }

        function changeQuantity(delta) {
            const input = document.getElementById('quantity');
            let newValue = parseInt(input.value) + delta;
            if (newValue < 1) newValue = 1;
            if (newValue > maxStock) newValue = maxStock;
            input.value = newValue;
        }

        function submitForm(action) {
            const size = document.getElementById('selectedSize').value;
            const color = document.getElementById('selectedColor').value;
            
            // Cek apakah ada opsi size yang harus dipilih
            const hasSizeOptions = document.querySelectorAll('.size-option').length > 0;
            if (hasSizeOptions && !size) {
                alert('Silakan pilih size terlebih dahulu!');
                return;
            }
            
            // Cek apakah ada opsi color yang harus dipilih
            const hasColorOptions = document.querySelectorAll('.color-option').length > 0;
            if (hasColorOptions && !color) {
                alert('Silakan pilih warna terlebih dahulu!');
                return;
            }
            
            // Set action and submit
            document.getElementById('formAction').value = action;
            document.getElementById('productForm').submit();
        }

        // Toggle description
        document.querySelector('.description-title').addEventListener('click', function() {
            const content = document.querySelector('.description-content');
            const arrow = this.querySelector('span');
            
            if (content.style.display === 'none') {
                content.style.display = 'block';
                arrow.textContent = '▼';
            } else {
                content.style.display = 'none';
                arrow.textContent = '▶';
            }
        });
    </script>
</body>
</html>