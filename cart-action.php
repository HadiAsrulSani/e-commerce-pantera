<?php
// cart_actions.php
// Handler untuk semua action keranjang belanja

require_once 'cart_functions.php';

$cart = new ShoppingCart();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $product = [
                'id' => (int)$_POST['product_id'],
                'nama' => $_POST['product_nama'],
                'harga' => (float)$_POST['product_harga'],
                'gambar' => $_POST['product_gambar'] ?? ''
            ];
            
            $cart->addItem($product);
            setFlashMessage("{$product['nama']} ditambahkan ke keranjang!", 'success');
            
            // Redirect kembali ke halaman sebelumnya
            $redirect = $_POST['redirect'] ?? 'index.php';
            header("Location: $redirect");
            exit;
        }
        break;
        
    case 'remove':
        if (isset($_GET['id'])) {
            $cart->removeItem($_GET['id']);
            setFlashMessage('Produk dihapus dari keranjang', 'info');
        }
        header("Location: keranjang.php");
        exit;
        break;
        
    case 'update':
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productId = $_POST['product_id'];
            $qty = $_POST['qty'];
            
            $cart->updateQty($productId, $qty);
            setFlashMessage('Jumlah produk diperbarui', 'success');
        }
        header("Location: keranjang.php");
        exit;
        break;
        
    case 'clear':
        $cart->clear();
        setFlashMessage('Keranjang belanja dikosongkan', 'info');
        header("Location: keranjang.php");
        exit;
        break;
        
    default:
        header("Location: index.php");
        exit;
}
?>