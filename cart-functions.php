<?php
// cart-functions.php - Updated with size and color support

class ShoppingCart {
    private $cartKey = 'shopping_cart';
    
    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[$this->cartKey])) {
            $_SESSION[$this->cartKey] = [];
        }
    }
    
    /**
     * Add item to cart
     * @param array $product Product data (id, nama, harga, gambar, size, color)
     * @param int $quantity Quantity to add
     */
    public function addItem($product, $quantity = 1) {
        $id = $product['id'];
        $size = $product['size'] ?? '';
        $color = $product['color'] ?? '';
        
        // Create unique key based on id, size, and color
        $cartKey = $id . '_' . $size . '_' . $color;
        
        if (isset($_SESSION[$this->cartKey][$cartKey])) {
            // Item exists, update quantity
            $_SESSION[$this->cartKey][$cartKey]['qty'] += $quantity;
        } else {
            // New item
            $_SESSION[$this->cartKey][$cartKey] = [
                'id' => $id,
                'nama' => $product['nama'],
                'harga' => $product['harga'],
                'gambar' => $product['gambar'] ?? '',
                'size' => $size,
                'color' => $color,
                'qty' => $quantity
            ];
        }
        
        return true;
    }
    
    /**
     * Update item quantity
     * @param string $cartKey Cart key (id_size_color)
     * @param int $quantity New quantity
     */
    public function updateQuantity($cartKey, $quantity) {
        if (isset($_SESSION[$this->cartKey][$cartKey])) {
            if ($quantity <= 0) {
                unset($_SESSION[$this->cartKey][$cartKey]);
            } else {
                $_SESSION[$this->cartKey][$cartKey]['qty'] = $quantity;
            }
            return true;
        }
        return false;
    }
    
    /**
     * Remove item from cart
     * @param string $cartKey Cart key (id_size_color)
     */
    public function removeItem($cartKey) {
        if (isset($_SESSION[$this->cartKey][$cartKey])) {
            unset($_SESSION[$this->cartKey][$cartKey]);
            return true;
        }
        return false;
    }
    
    /**
     * Get all cart items
     * @return array
     */
    public function getItems() {
        return $_SESSION[$this->cartKey] ?? [];
    }
    
    /**
     * Get total price
     * @return float
     */
    public function getTotal() {
        $total = 0;
        foreach ($_SESSION[$this->cartKey] as $item) {
            $total += $item['harga'] * $item['qty'];
        }
        return $total;
    }
    
    /**
     * Get total item count
     * @return int
     */
    public function getItemCount() {
        $count = 0;
        foreach ($_SESSION[$this->cartKey] as $item) {
            $count += $item['qty'];
        }
        return $count;
    }
    
    /**
     * Clear all cart items
     */
    public function clearCart() {
        $_SESSION[$this->cartKey] = [];
    }
    
    /**
     * Check if cart is empty
     * @return bool
     */
    public function isEmpty() {
        return empty($_SESSION[$this->cartKey]);
    }
}

/**
 * Flash message functions
 */
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

function hasFlashMessage() {
    return isset($_SESSION['flash_message']);
}
?>