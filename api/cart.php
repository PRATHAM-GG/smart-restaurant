<?php
// api/cart.php — Handles cart add/remove via AJAX
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$data   = json_decode(file_get_contents('php://input'), true);
$action  = $data['action']  ?? '';
$item_id = intval($data['item_id'] ?? 0);

if (!$item_id || !in_array($action, ['add','remove','clear'])) {
    echo json_encode(['error' => 'Invalid request']); exit();
}

if ($action === 'add') {
    $_SESSION['cart'][$item_id] = ($_SESSION['cart'][$item_id] ?? 0) + 1;
}

if ($action === 'remove') {
    if (isset($_SESSION['cart'][$item_id]) && $_SESSION['cart'][$item_id] > 0) {
        $_SESSION['cart'][$item_id]--;
        if ($_SESSION['cart'][$item_id] === 0) unset($_SESSION['cart'][$item_id]);
    }
}

if ($action === 'clear') {
    unset($_SESSION['cart'][$item_id]);
}

$qty       = $_SESSION['cart'][$item_id] ?? 0;
$cart_total = array_sum($_SESSION['cart']);

echo json_encode([
    'success'    => true,
    'qty'        => $qty,
    'cart_total' => $cart_total,
]);
?>
