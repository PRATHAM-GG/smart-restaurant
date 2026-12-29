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
  <meta name="theme-color" content="#0A1230">
  <title>Order History — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="navbar">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Smart Restaurant</h2>
      <span class="brand-sub">A Tale of Food</span>
    </div>
  </a>
  <div class="navbar-right">
    <a href="index.php" class="nav-link hide-mobile">Menu</a>
    <span class="table-badge">Table 1</span>
  </div>
</header>

<main class="main-container narrow">

  <div class="section-header center">
    <p class="eyebrow center">Your Visits</p>
    <h1 style="font-size:clamp(2rem,5vw,2.8rem);margin-bottom:8px;">Order <em>history.</em></h1>
    <p>Enter your phone number to see past orders</p>
    <div class="divider-line"></div>
  </div>

  <div class="card">
    <form method="POST">
      <div class="input-group">
        <label for="hist-phone">Your Phone Number</label>
        <input type="tel" id="hist-phone" name="phone" placeholder="10-digit number" maxlength="10" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($phone); ?>" required>
      </div>
      <button type="submit" class="btn btn-gold">Find My Orders</button>
    </form>
  </div>

  <?php if ($searched): ?>
    <?php if (empty($orders)): ?>
    <div class="card">
      <div class="empty-state">
        <div class="empty-icon" aria-hidden="true">✦</div>
        <h3>No orders found</h3>
        <p>No orders linked to this number yet.</p>
      </div>
    </div>
    <?php else: ?>
    <div class="section-header" style="margin-top:6px;">
      <h2 style="font-size:1.9rem;"><?php echo count($orders); ?> Past Order<?php echo count($orders)!==1?'s':''; ?></h2>
    </div>
    <?php foreach($orders as $o):
      $smap = ['Pending'=>'status-pending','Accepted'=>'status-accepted','Preparing'=>'status-preparing','Ready'=>'status-ready','Completed'=>'status-completed','Cancelled'=>'status-cancelled'];
      $cls = $smap[$o['status']] ?? 'status-pending';
    ?>
    <article class="card">
      <div class="history-top">
        <span class="history-id"><?php echo htmlspecialchars($o['order_code']); ?></span>
        <span class="status-badge <?php echo $cls; ?> status-badge-sm">
          <span class="dot"></span><?php echo htmlspecialchars($o['status']); ?>
        </span>
      </div>
      <p class="history-items"><?php echo htmlspecialchars($o['items_str'] ?? ''); ?></p>
      <div class="history-meta">
        <span class="history-date"><?php echo date('d M Y, g:i A', strtotime($o['created_at'])); ?> · Table <?php echo (int)$o['table_no']; ?></span>
        <span class="history-total">₹<?php echo number_format($o['total'],0); ?></span>
      </div>
      <?php if(in_array($o['status'],['Pending','Accepted','Preparing','Ready'])): ?>
      <div class="history-actions">
        <a href="order_status.php?code=<?php echo urlencode($o['order_code']); ?>" class="btn btn-outline btn-sm">Track Order →</a>
      </div>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>

  <div class="btn-row">
    <a href="welcome.php" class="btn btn-outline">← Back to Home</a>
  </div>

</main>
</body>
</html>
