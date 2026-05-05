<?php
// Cart Helper Functions
// Make sure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Initialize cart session if not exists
 */
function init_cart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

/**
 * Get all items in cart
 */
function get_cart() {
    init_cart();
    return $_SESSION['cart'] ?? [];
}

/**
 * Get cart item count
 */
function get_cart_count() {
    $cart = get_cart();
    $count = 0;
    foreach ($cart as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

/**
 * Get cart total price
 */
function get_cart_total() {
    $cart = get_cart();
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * Add item to cart
 */
function add_to_cart($product_id, $quantity = 1) {
    global $conn;
    
    init_cart();
    
    // Get product details from database
    $sql = "SELECT ID_Produk AS id, Nama_Produk AS name, Harga AS price, Stok AS stock, Gambar AS image 
            FROM t_produk WHERE ID_Produk = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if (!$product) {
        return ['success' => false, 'message' => 'Produk tidak ditemukan'];
    }
    
    // Check if product already in cart
    $existing_key = null;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] == $product_id) {
            $existing_key = $key;
            break;
        }
    }
    
    // Calculate new quantity
    $new_quantity = $quantity;
    if ($existing_key !== null) {
        $new_quantity = $_SESSION['cart'][$existing_key]['quantity'] + $quantity;
    }
    
    // Check stock
    if ($new_quantity > $product['stock']) {
        return ['success' => false, 'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $product['stock']];
    }
    
    // Add or update cart item
    $cart_item = [
        'id' => $product['id'],
        'name' => $product['name'],
        'price' => $product['price'],
        'quantity' => $new_quantity,
        'image' => $product['image'],
        'stock' => $product['stock']
    ];
    
    if ($existing_key !== null) {
        $_SESSION['cart'][$existing_key] = $cart_item;
    } else {
        $_SESSION['cart'][] = $cart_item;
    }
    
    return ['success' => true, 'message' => 'Produk ditambahkan ke keranjang', 'cart_count' => get_cart_count()];
}

/**
 * Update cart item quantity
 */
function update_cart_item($index, $quantity) {
    init_cart();
    
    if (!isset($_SESSION['cart'][$index])) {
        return ['success' => false, 'message' => 'Item tidak ditemukan di keranjang'];
    }
    
    if ($quantity <= 0) {
        return remove_cart_item($index);
    }
    
    $item = $_SESSION['cart'][$index];
    
    // Check stock
    if ($quantity > $item['stock']) {
        return ['success' => false, 'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $item['stock']];
    }
    
    $_SESSION['cart'][$index]['quantity'] = $quantity;
    
    return ['success' => true, 'message' => 'Keranjang diperbarui', 'cart_count' => get_cart_count()];
}

/**
 * Remove item from cart
 */
function remove_cart_item($index) {
    init_cart();
    
    if (!isset($_SESSION['cart'][$index])) {
        return ['success' => false, 'message' => 'Item tidak ditemukan di keranjang'];
    }
    
    unset($_SESSION['cart'][$index]);
    $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array
    
    return ['success' => true, 'message' => 'Item dihapus dari keranjang', 'cart_count' => get_cart_count()];
}

/**
 * Clear entire cart
 */
function clear_cart() {
    $_SESSION['cart'] = [];
    return ['success' => true, 'message' => 'Keranjang dikosongkan'];
}

/**
 * Get cart items with fresh product data from database
 */
function get_cart_items_with_details() {
    global $conn;
    
    $cart = get_cart();
    if (empty($cart)) {
        return [];
    }
    
    $items_with_details = [];
    foreach ($cart as $item) {
        // Get fresh product data
        $sql = "SELECT ID_Produk AS id, Nama_Produk AS name, Harga AS price, Stok AS stock, Gambar AS image 
                FROM t_produk WHERE ID_Produk = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item['id']);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        
        if ($product) {
            // Keep original quantity and include stock info for validation
            $items_with_details[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $item['quantity'], // Keep original quantity
                'image' => $product['image'],
                'stock' => $product['stock'],
                'subtotal' => $product['price'] * $item['quantity'] // Use original quantity
            ];
        }
    }
    
    return $items_with_details;
}
?>
