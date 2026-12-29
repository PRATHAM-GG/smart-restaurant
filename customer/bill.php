<?php
session_start();
require_once '../db/config.php';
$order_code = $_GET['code'] ?? $_SESSION['order_code'] ?? '';
$order = null; $items = [];

if ($order_code) {
  try {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, oi.item_name, oi.qty, oi.unit_price, oi.subtotal as line FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.order_code=?");
    $stmt->execute([$order_code]);
    $rows = $stmt->fetchAll();
    if ($rows) { $order = $rows[0]; $items = $rows; }
  } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Bill — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="bill-page">
<header class="navbar no-print">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Smart Restaurant</h2>
      <span class="brand-sub">Final Bill</span>
    </div>
  </a>
  <div class="navbar-right">
    <button type="button" class="btn btn-gold btn-sm" onclick="window.print()">🖨 Print</button>
  </div>
</header>
<main class="main-container narrow">
  <?php if (!$order): ?>
  <div class="card"><div class="empty-state"><div class="empty-icon" aria-hidden="true">✦</div><h3>Bill not found</h3></div></div>
  <?php else: ?>
  <div class="bill-sheet">
    <div class="bill-head">
      <div class="bill-mark" aria-hidden="true">✦</div>
      <h3>Smart Restaurant</h3>
      <p>Order: <?php echo htmlspecialchars($order['order_code']); ?></p>
      <p><?php echo htmlspecialchars($order['cust_name']); ?> &nbsp;•&nbsp; Table <?php echo (int)$order['table_no']; ?></p>
      <p class="bill-date"><?php echo date('d M Y, g:i A', strtotime($order['created_at'])); ?></p>
    </div>
    <div class="bill-table">
      <?php foreach($items as $it): ?>
      <div class="bill-row">
        <span class="name"><?php echo htmlspecialchars($it['item_name']); ?> × <?php echo (int)$it['qty']; ?></span>
        <span class="amount">₹<?php echo number_format($it['line'],0); ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="bill-subtotals">
      <div class="bill-row"><span class="name">Subtotal</span><span class="amount">₹<?php echo number_format($order['subtotal'],0); ?></span></div>
      <div class="bill-row"><span class="name">GST (5%)</span><span class="amount">₹<?php echo number_format($order['tax'],0); ?></span></div>
    </div>
    <div class="total-row">
      <span>Total</span><span>₹<?php echo number_format($order['total'],0); ?></span>
    </div>
    <div class="bill-thanks">
      <p>🎉 Thank you for dining with us!</p>
      <p>Payment: <?php echo htmlspecialchars($order['payment_method']); ?> · <?php echo htmlspecialchars($order['payment_status']); ?></p>
    </div>
  </div>
  <div class="btn-row no-print">
    <a href="reset.php" class="btn btn-gold">Start New Order</a>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
