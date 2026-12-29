<?php
header('Content-Type: application/json');
require_once '../db/config.php';
session_start();

$data       = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}
$action     = $data['action']     ?? 'update_status'; // 'update_status' | 'mark_paid' | 'cancel_order' | 'delete_order'
$order_id   = intval($data['order_id'] ?? 0);
$status     = $data['status']     ?? '';
$pay_status = $data['pay_status'] ?? null;
$is_admin   = !empty($_SESSION['admin']);

if (!$order_id) { echo json_encode(['error' => 'Invalid order ID']); exit(); }

try {
    $db = getDB();

    // Verify the order exists before changing anything
    $check = $db->prepare("SELECT status FROM orders WHERE id=?");
    $check->execute([$order_id]);
    $order = $check->fetch();
    if (!$order) { echo json_encode(['error' => 'Order not found']); exit(); }

    // ── Customer self-cancel (only own order, only while Pending) ──
    if ($action === 'cancel_order') {
        $owns_order = isset($_SESSION['order_id_db']) && intval($_SESSION['order_id_db']) === $order_id;
        if (!$owns_order) { echo json_encode(['error' => 'Unauthorized']); exit(); }
        if ($order['status'] !== 'Pending') {
            echo json_encode(['error' => 'Order can no longer be cancelled.']); exit();
        }
        $upd = $db->prepare("UPDATE orders SET status='Cancelled' WHERE id=? AND status='Pending'");
        $upd->execute([$order_id]);
        if ($upd->rowCount() === 0) {
            echo json_encode(['error' => 'Order can no longer be cancelled.']); exit();
        }
        echo json_encode(['success' => true, 'status' => 'Cancelled']);
        exit();
    }

    // Everything below is admin-only
    if (!$is_admin) { echo json_encode(['error' => 'Unauthorized']); exit(); }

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

    // ── Delete Order (only Cancelled or Completed, admin-only) ──
    if ($action === 'delete_order') {
        if (!in_array($order['status'], ['Cancelled', 'Completed'], true)) {
            echo json_encode(['error' => 'Only cancelled or completed orders can be deleted.']); exit();
        }
        // Guard against a concurrent status change between the check and the delete
        $del = $db->prepare("DELETE FROM orders WHERE id=? AND status IN ('Cancelled','Completed')");
        $del->execute([$order_id]);
        if ($del->rowCount() === 0) {
            echo json_encode(['error' => 'Only cancelled or completed orders can be deleted.']); exit();
        }
        echo json_encode(['success' => true, 'deleted_id' => $order_id]);
        exit();
    }

    // ── Update Order Status ───────────────────────────────────
    if ($action !== 'update_status') {
        echo json_encode(['error' => 'Invalid action']); exit();
    }
    $allowed = ['Pending','Accepted','Preparing','Ready','Completed','Cancelled'];
    if (!in_array($status, $allowed, true)) {
        echo json_encode(['error' => 'Invalid status']); exit();
    }

    if ($pay_status !== null) {
        if (!in_array($pay_status, ['Pending','Paid'], true)) {
            echo json_encode(['error' => 'Invalid payment status']); exit();
        }
        $stmt = $db->prepare("UPDATE orders SET status=?, payment_status=? WHERE id=?");
        $stmt->execute([$status, $pay_status, $order_id]);
    } else {
        $stmt = $db->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->execute([$status, $order_id]);
    }

    echo json_encode(['success' => true, 'status' => $status]);

} catch (Exception $e) {
    error_log('update_status.php: ' . $e->getMessage());
    echo json_encode(['error' => 'Could not update order. Please try again.']);
}
?>
