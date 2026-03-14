<?php
header('Content-Type: application/json');
require_once '../db/config.php';
session_start();

$data = json_decode(file_get_contents('php://input'), true);

$table_no  = intval($data['table_no']  ?? 1);
$cust_name = trim($data['cust_name']   ?? '');
$cust_phone= trim($data['cust_phone']  ?? '');
$cart      = $data['cart']             ?? [];
$payment   = $data['payment']          ?? 'COD';

if (!$cust_name || !$cust_phone || empty($cart)) {
    echo json_encode(['error' => 'Missing required fields']); exit();
}

try {
    $db = getDB();

    // Calculate totals using DB prices
    $subtotal = 0;
    $items_to_insert = [];

    foreach ($cart as $item_id => $qty) {
        $qty = intval($qty);
        if ($qty <= 0) continue;
        $stmt = $db->prepare("SELECT id, name, price FROM menu_items WHERE id=? AND is_available=1");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        if (!$item) continue;
        $line = $qty * $item['price'];
        $subtotal += $line;
        $items_to_insert[] = [
            'menu_item_id' => $item['id'],
            'item_name'    => $item['name'],
            'qty'          => $qty,
            'unit_price'   => $item['price'],
            'subtotal'     => $line,
        ];
    }

    if (empty($items_to_insert)) { echo json_encode(['error' => 'No valid items']); exit(); }

    $tax   = round($subtotal * 0.05, 2);
    $total = $subtotal + $tax;
    $order_code = 'ORD' . strtoupper(substr(md5(uniqid()), 0, 6));

    $db->beginTransaction();

    $stmt = $db->prepare("INSERT INTO orders (order_code, table_no, cust_name, cust_phone, subtotal, tax, total, payment_method)
        VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$order_code, $table_no, $cust_name, $cust_phone, $subtotal, $tax, $total, $payment]);
    $order_id = $db->lastInsertId();

    $stmt2 = $db->prepare("INSERT INTO order_items (order_id, menu_item_id, item_name, qty, unit_price, subtotal)
        VALUES (?,?,?,?,?,?)");
    foreach ($items_to_insert as $it) {
        $stmt2->execute([$order_id, $it['menu_item_id'], $it['item_name'], $it['qty'], $it['unit_price'], $it['subtotal']]);
    }

    $db->commit();

    // Save to session for customer tracking
    $_SESSION['order_code']  = $order_code;
    $_SESSION['order_id_db'] = $order_id;
    $_SESSION['cust_name']   = $cust_name;
    $_SESSION['cust_phone']  = $cust_phone;
    $_SESSION['table_no']    = $table_no;
    $_SESSION['cart']        = [];

    echo json_encode([
        'success'    => true,
        'order_code' => $order_code,
        'order_id'   => $order_id,
        'total'      => $total,
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['error' => $e->getMessage()]);
}
?>
