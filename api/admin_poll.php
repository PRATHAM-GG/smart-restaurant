<?php
// api/admin_poll.php — Admin dashboard polls this every 5s
header('Content-Type: application/json');
header('Cache-Control: no-cache');
require_once '../db/config.php';

$since = $_GET['since'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));

try {
    $db = getDB();
    // Get orders updated since last poll
    $stmt = $db->prepare("
        SELECT o.id, o.order_code, o.table_no, o.cust_name, o.cust_phone,
               o.total, o.status, o.payment_method, o.payment_status,
               o.created_at, o.updated_at,
               GROUP_CONCAT(oi.item_name, ' ×', oi.qty SEPARATOR ', ') AS items_str
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.updated_at >= ? OR o.created_at >= ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$since, $since]);
    $orders = $stmt->fetchAll();

    // Count by status
    $counts = $db->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetchAll();
    $status_counts = [];
    foreach ($counts as $c) $status_counts[$c['status']] = $c['cnt'];

    // Total revenue
    $revenue = $db->query("SELECT COALESCE(SUM(total),0) as rev FROM orders WHERE status='Completed'")->fetchColumn();

    echo json_encode([
        'success'       => true,
        'orders'        => $orders,
        'status_counts' => $status_counts,
        'revenue'       => $revenue,
        'server_time'   => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
