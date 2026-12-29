<?php
// api/cart.php — Handles cart add/remove via AJAX
session_start();
header('Content-Type: application/json');
require_once '../db/config.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];

$data   = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) { echo json_encode(['error' => 'Invalid request']); exit(); }
$action  = $data['action']  ?? '';
$item_id = intval($data['item_id'] ?? 0);

if (!in_array($action, ['add','remove','clear'], true)) {
    echo json_encode(['error' => 'Invalid request']); exit();
}
if (($action === 'add' || $action === 'remove') && $item_id <= 0) {
    echo json_encode(['error' => 'Invalid request']); exit();
}

try {
    $db = getDB();

    if ($action === 'add') {
        // Only allow items that exist and are currently available
        $stmt = $db->prepare("SELECT id FROM menu_items WHERE id=? AND is_available=1");
        $stmt->execute([$item_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['error' => 'Item is not available']); exit();
        }
        $current = intval($_SESSION['cart'][$item_id] ?? 0);
        if ($current >= 99) {
            echo json_encode(['error' => 'Maximum quantity reached']); exit();
        }
        $_SESSION['cart'][$item_id] = $current + 1;
    }

    if ($action === 'remove') {
        if (isset($_SESSION['cart'][$item_id]) && $_SESSION['cart'][$item_id] > 0) {
            $_SESSION['cart'][$item_id]--;
            if ($_SESSION['cart'][$item_id] === 0) unset($_SESSION['cart'][$item_id]);
        }
    }

    if ($action === 'clear') {
        // Remove one item when item_id is given; otherwise clear the whole cart
        if ($item_id > 0) unset($_SESSION['cart'][$item_id]);
        else $_SESSION['cart'] = [];
    }

    // Compute totals from DB prices using only available items
    $cart_count  = 0;
    $cart_amount = 0.0;
    $cart_ids = array_values(array_unique(array_map('intval', array_keys($_SESSION['cart']))));
    if (!empty($cart_ids)) {
        $placeholders = implode(',', array_fill(0, count($cart_ids), '?'));
        $stmt = $db->prepare("SELECT id, price FROM menu_items WHERE id IN ($placeholders) AND is_available=1");
        $stmt->execute($cart_ids);
        foreach ($stmt->fetchAll() as $row) {
            $q = intval($_SESSION['cart'][$row['id']] ?? 0);
            if ($q > 0) {
                $cart_count  += $q;
                $cart_amount += $q * floatval($row['price']);
            }
        }
    }

    $qty = intval($_SESSION['cart'][$item_id] ?? 0);

    echo json_encode([
        'success'     => true,
        'qty'         => $qty,
        'cart_total'  => $cart_count,
        'cart_amount' => round($cart_amount, 2),
    ]);
} catch (Exception $e) {
    error_log('cart.php: ' . $e->getMessage());
    echo json_encode(['error' => 'Could not update cart. Please try again.']);
}
?>
