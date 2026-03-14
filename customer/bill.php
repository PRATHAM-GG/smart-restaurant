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
  <title>Bill — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
  @media print {
    .navbar, .no-print { display:none !important; }
    body { background:white; }
    .main-container { margin:0; width:100%; max-width:100%; }
  }
  </style>
</head>
<body>
<div class="navbar">
  <div class="navbar-brand"><div class="logo-icon">🍽</div><h2>Smart Restaurant</h2></div>
  <div class="navbar-right">
    <button onclick="window.print()" style="width:auto;padding:8px 16px;font-size:13px;border-radius:20px;background:#c8922a;margin:0;">🖨 Print</button>
  </div>
</div>
<div class="main-container">
  <?php if (!$order): ?>
  <div class="card"><div class="empty-state"><div class="empty-icon">🧾</div><h3>Bill not found</h3></div></div>
  <?php else: ?>
  <div class="card">
    <div style="text-align:center;padding-bottom:16px;border-bottom:2px dashed #e8d5be;margin-bottom:16px;">
      <div style="font-size:28px;margin-bottom:6px;">🍽</div>
      <h3 style="font-family:'Playfair Display',serif;font-size:20px;color:#2c1a0e;">Smart Restaurant</h3>
      <p style="font-size:12px;color:#8c6b50;margin-top:4px;">Order: <?php echo $order['order_code']; ?></p>
      <p style="font-size:12px;color:#8c6b50;"><?php echo htmlspecialchars($order['cust_name']); ?> &nbsp;•&nbsp; Table <?php echo $order['table_no']; ?></p>
      <p style="font-size:11px;color:#a0714f;"><?php echo date('d M Y, g:i A', strtotime($order['created_at'])); ?></p>
    </div>
    <div class="bill-table">
      <?php foreach($items as $it): ?>
      <div class="bill-row">
        <span class="name"><?php echo htmlspecialchars($it['item_name']); ?> × <?php echo $it['qty']; ?></span>
        <span class="amount">₹<?php echo number_format($it['line'],0); ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="border-top:1px solid #e8d5be;margin-top:10px;padding-top:10px;">
      <div class="bill-row"><span class="name" style="font-weight:400;font-size:13px;">Subtotal</span><span class="amount">₹<?php echo number_format($order['subtotal'],0); ?></span></div>
      <div class="bill-row"><span class="name" style="font-weight:400;font-size:13px;">GST (5%)</span><span class="amount">₹<?php echo number_format($order['tax'],0); ?></span></div>
    </div>
    <div class="total-row" style="border-top:2px solid #e8d5be;margin-top:4px;">
      <span>Total Paid</span><span>₹<?php echo number_format($order['total'],0); ?></span>
    </div>
    <div style="text-align:center;margin-top:16px;padding:12px;background:#f0fdf4;border-radius:10px;">
      <p style="color:#15803d;font-weight:600;font-size:13px;">🎉 Thank you for dining with us!</p>
      <p style="color:#16a34a;font-size:12px;margin-top:3px;">Payment: <?php echo $order['payment_method']; ?> · <?php echo $order['payment_status']; ?></p>
    </div>
  </div>
  <div class="no-print">
    <a href="reset.php" style="text-decoration:none;"><button class="btn-gold">Start New Order 🍽</button></a>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
