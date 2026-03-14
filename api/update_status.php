<?php
header('Content-Type: application/json');
require_once '../db/config.php';
session_start();

$data       = json_decode(file_get_contents('php://input'), true);
$action     = $data['action']     ?? 'update_status'; // 'update_status' | 'mark_paid'
$order_id   = intval($data['order_id'] ?? 0);
$status     = $data['status']     ?? '';
$pay_status = $data['pay_status'] ?? null;

if (!$order_id) { echo json_encode(['error' => 'Invalid order ID']); exit(); }

try {
    $db = getDB();

    // ── Mark as Paid (COD or UPI confirmed by admin) ──────────
    if ($action === 'mark_paid') {
        $stmt = $db->prepare("UPDATE orders SET payment_status='Paid' WHERE id=?");
        $stmt->execute([$order_id]);

        // Fetch updated order for response
        $order = $db->prepare("SELECT payment_status, status FROM orders WHERE id=?");
        $order->execute([$order_id]);
        $row = $order->fetch();

        echo json_encode([
            'success'        => true,
            'payment_status' => $row['payment_status'],
            'order_status'   => $row['status'],
        ]);
        exit();
    }

    // ── Update Order Status ───────────────────────────────────
    $allowed = ['Pending','Accepted','Preparing','Ready','Completed','Cancelled'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['error' => 'Invalid status']); exit();
    }

    if ($pay_status) {
        $stmt = $db->prepare("UPDATE orders SET status=?, payment_status=? WHERE id=?");
        $stmt->execute([$status, $pay_status, $order_id]);
    } else {
        $stmt = $db->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->execute([$status, $order_id]);
    }

    echo json_encode(['success' => true, 'status' => $status]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
