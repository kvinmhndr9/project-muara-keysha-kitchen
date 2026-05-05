<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set header as JSON
header('Content-Type: application/json');

// Get cart count from session
$count = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['quantity'])) {
            $count += $item['quantity'];
        }
    }
}

// Return JSON response
echo json_encode([
    'count' => $count,
    'status' => 'success'
]);
?>
