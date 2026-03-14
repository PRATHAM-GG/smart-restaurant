<?php
session_start();
require_once '../db/config.php';
$orders = [];
$searched = false;
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $phone = trim($_POST['phone'] ?? '');
  $searched = true;
  if (preg_match('/^[0-9]{10}$/', $phone)) {
    try {
      $db = getDB();
      $stmt = $db->prepare("
        SELECT o.order_code, o.table_no, o.cust_name, o.total, o.status,
               o.payment_method, o.created_at,
               GROUP_CONCAT(oi.item_name, ' x', oi.qty SEPARATOR ', ') AS items_str
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.cust_phone = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 10");
      $stmt->execute([$phone]);
      $orders = $stmt->fetchAll();
    } catch (Exception $e) { $orders = []; }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order History — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <div class="navbar-brand">
    <div class="logo-icon">🍽</div>
    <h2>Smart Restaurant</h2>
  </div>
</div>

<div class="main-container">

  <div class="section-header">
    <h3>Order History</h3>
    <p>Enter your phone number to see past orders</p>
    <div class="divider-line"></div>
  </div>

  <div class="card">
    <form method="POST">
      <div class="input-group">
        <label>Your Phone Number</label>
        <input type="tel" name="phone" placeholder="10-digit number" maxlength="10" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($phone); ?>" required>
      </div>
      <button type="submit" class="btn-gold">🔍 Find My Orders</button>
    </form>
  </div>

  <?php if ($searched): ?>
    <?php if (empty($orders)): ?>
    <div class="card">
      <div class="empty-state">
        <div class="empty-icon">📋</div>
        <h3>No orders found</h3>
        <p>No orders linked to this number yet.</p>
      </div>
    </div>
    <?php else: ?>
    <div class="section-header" style="margin-top:6px;">
      <h3><?php echo count($orders); ?> Past Order<?php echo count($orders)!==1?'s':''; ?></h3>
    </div>
    <?php foreach($orders as $o):
      $smap = ['Pending'=>'status-pending','Accepted'=>'status-accepted','Preparing'=>'status-preparing','Ready'=>'status-ready','Completed'=>'status-completed','Cancelled'=>'status-cancelled'];
      $cls = $smap[$o['status']] ?? 'status-pending';
    ?>
    <div class="card">
      <div class="history-top">
        <span class="history-id"><?php echo $o['order_code']; ?></span>
        <span class="status-badge <?php echo $cls; ?>" style="font-size:11px;padding:4px 10px;">
          <span class="dot"></span><?php echo $o['status']; ?>
        </span>
      </div>
      <p class="history-items" style="margin-top:6px;"><?php echo htmlspecialchars($o['items_str'] ?? ''); ?></p>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
        <span style="font-size:12px;color:#a0714f;"><?php echo date('d M Y, g:i A', strtotime($o['created_at'])); ?> · Table <?php echo $o['table_no']; ?></span>
        <span class="history-total">₹<?php echo number_format($o['total'],0); ?></span>
      </div>
      <?php if(in_array($o['status'],['Pending','Accepted','Preparing','Ready'])): ?>
      <a href="order_status.php?code=<?php echo urlencode($o['order_code']); ?>" style="text-decoration:none;">
        <button class="btn-sm btn-outline" style="margin-top:10px;width:auto;padding:7px 16px;font-size:12px;">Track Order →</button>
      </a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>

  <a href="welcome.php" style="text-decoration:none;"><button class="btn-outline">← Back to Home</button></a>

</div>
</body>
</html>
