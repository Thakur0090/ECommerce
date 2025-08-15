<?php
// update_cart.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_POST['pid'], $_POST['qty'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit;
}

$pid = (int) $_POST['pid'];
$qty = max(0, (int) $_POST['qty']);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($qty <= 0) {
    unset($_SESSION['cart'][$pid]);
} else {
    $_SESSION['cart'][$pid] = $qty;
}

echo json_encode([
    'status' => 'success',
    'cart_count' => array_sum($_SESSION['cart'])
]);
exit;
