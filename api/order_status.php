<?php
// api/order_status.php — Called by JS every 5 seconds for real-time sync
header('Content-Type: application/json');
header('Cache-Control: no-cache');
require_once '../db/config.php';

$order_code = $_GET['order_code'] ?? '';
if (!$order_code) {
    echo json_encode(['error' => 'No order code']);
    exit();
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.status, o.payment_status, o.payment_method, o.updated_at,
        GROUP_CONCAT(oi.item_name, ' ×', oi.qty SEPARATOR ', ') AS items_summary
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.order_code = ?
        GROUP BY o.id");
    $stmt->execute([$order_code]);
    $order = $stmt->fetch();
    if (!$order) { echo json_encode(['error' => 'Order not found']); exit(); }
    echo json_encode([
        'success'        => true,
        'status'         => $order['status'],
        'payment_status' => $order['payment_status'],
        'payment_method' => $order['payment_method'],
        'updated_at'     => $order['updated_at'],
        'items_summary'  => $order['items_summary'],
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
