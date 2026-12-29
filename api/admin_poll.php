<?php
// api/admin_poll.php — Admin dashboard polls this every 5s
header('Content-Type: application/json');
header('Cache-Control: no-cache');
require_once '../db/config.php';
session_start();

if (empty($_SESSION['admin'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$since = trim((string)($_GET['since'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $since)) {
    $since = null;
}

try {
    $db = getDB();
    // Use the database clock for all timestamps so polling is timezone-safe
    $db_now = $db->query("SELECT NOW()")->fetchColumn();

    // Get orders updated since last poll (default: last 2 minutes, using DB time)
    $where = $since !== null ? "o.updated_at >= ?" : "o.updated_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)";
    $stmt = $db->prepare("
        SELECT o.id, o.order_code, o.table_no, o.cust_name, o.cust_phone,
               o.total, o.status, o.payment_method, o.payment_status,
               o.created_at, o.updated_at,
               GROUP_CONCAT(oi.item_name, ' ×', oi.qty SEPARATOR ', ') AS items_str
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE $where
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 100
    ");
    $stmt->execute($since !== null ? [$since] : []);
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
        'server_time'   => $db_now
    ]);
} catch (Exception $e) {
    error_log('admin_poll.php: ' . $e->getMessage());
    echo json_encode(['error' => 'Could not load orders.']);
}
?>
