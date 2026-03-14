<?php
session_start();
require_once '../db/config.php';

$order_code = $_GET['code'] ?? $_SESSION['order_code'] ?? '';
if (!$order_code) { header('Location: welcome.php'); exit(); }

// Load order from DB
try {
  $db = getDB();
  $stmt = $db->prepare("
    SELECT o.*, GROUP_CONCAT(oi.item_name, ' x', oi.qty SEPARATOR '||') AS items_concat,
    GROUP_CONCAT(oi.subtotal SEPARATOR '||') AS prices_concat
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.order_code = ?
    GROUP BY o.id");
  $stmt->execute([$order_code]);
  $order = $stmt->fetch();
} catch (Exception $e) { $order = null; }

if (!$order) { echo "<p style='padding:40px;text-align:center;'>Order not found. <a href='welcome.php'>Start new order</a></p>"; exit(); }

$status = $order['status'];
$status_map = [
  'Pending'   => ['icon'=>'⏳','label'=>'Order Pending',  'class'=>'status-pending',  'msg'=>'Waiting for kitchen to accept...','step'=>1],
  'Accepted'  => ['icon'=>'✅','label'=>'Order Accepted', 'class'=>'status-accepted', 'msg'=>'Great! Your order has been accepted.','step'=>2],
  'Preparing' => ['icon'=>'👨‍🍳','label'=>'Being Prepared','class'=>'status-preparing','msg'=>'Our chefs are cooking your food!','step'=>3],
  'Ready'     => ['icon'=>'🔔','label'=>'Ready to Serve', 'class'=>'status-ready',    'msg'=>'Food is ready! Bringing to your table now.','step'=>4],
  'Completed' => ['icon'=>'🎉','label'=>'Completed',      'class'=>'status-completed','msg'=>'Enjoy your meal! Thank you.','step'=>5],
  'Cancelled' => ['icon'=>'❌','label'=>'Cancelled',      'class'=>'status-cancelled','msg'=>'This order has been cancelled.','step'=>0],
];
$s = $status_map[$status] ?? $status_map['Pending'];

$items = [];
if ($order['items_concat']) {
  $inames = explode('||', $order['items_concat']);
  foreach ($inames as $iname) $items[] = $iname;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Status — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <div class="navbar-brand">
    <div class="logo-icon">🍽</div>
    <h2>Smart Restaurant</h2>
  </div>
  <div class="navbar-right">
    <span class="table-badge">Table <?php echo $order['table_no']; ?></span>
    <span id="sync-dot" style="font-size:10px;color:#16a34a;font-weight:600;">● LIVE</span>
  </div>
</div>

<div class="main-container">

  <!-- Status Card -->
  <div class="card status-card" id="status-card">
    <div class="order-id-tag">Order <?php echo $order['order_code']; ?></div>
    <div class="status-icon" id="status-icon"><?php echo $s['icon']; ?></div>
    <h2 class="status-title" id="status-title"><?php echo $s['label']; ?></h2>
    <p style="font-size:13px;color:#8c6b50;margin:6px 0 16px;" id="status-msg"><?php echo $s['msg']; ?></p>
    <span class="status-badge <?php echo $s['class']; ?>" id="status-badge">
      <span class="dot"></span>
      <span id="status-text"><?php echo $status; ?></span>
    </span>

    <!-- Progress Steps -->
    <div class="order-steps" style="margin-top:24px;" id="steps-bar">
      <?php
      $steps = [1=>'Pending',2=>'Accepted',3=>'Preparing',4=>'Ready',5=>'Done'];
      $cur = $s['step'];
      foreach($steps as $n=>$lbl):
        $cls = $n < $cur ? 'done' : ($n === $cur ? 'active' : '');
      ?>
      <div class="step <?php echo $cls; ?>">
        <div class="step-dot"><?php echo $n < $cur ? '✓' : $n; ?></div>
        <div class="step-label"><?php echo $lbl; ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <p style="font-size:11px;color:#a0714f;margin-top:14px;">🔄 Auto-updating every 5 seconds</p>
  </div>

  <!-- Customer & Payment Info -->
  <div class="card" style="padding:14px 18px;">
    <div style="display:flex;gap:10px;align-items:center;">
      <span style="font-size:20px;">👤</span>
      <div style="flex:1;">
        <p style="font-weight:600;color:#2c1a0e;font-size:14px;"><?php echo htmlspecialchars($order['cust_name']); ?></p>
        <p style="font-size:12px;color:#8c6b50;">📞 <?php echo $order['cust_phone']; ?></p>
      </div>
      <?php if($order['payment_status']==='Paid'): ?>
      <span id="pay-status-badge" style="background:#dcfce7;color:#16a34a;font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;">✅ PAID</span>
      <?php else: ?>
      <span id="pay-status-badge" style="background:#fef3d8;color:#c8922a;font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;">
        <?php echo $order['payment_method']; ?> · <span id="pay-status-text">Pending</span>
      </span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Order Items -->
  <div class="card">
    <h3 style="font-family:'Playfair Display',serif;font-size:16px;color:#2c1a0e;margin-bottom:12px;">Your Order</h3>
    <?php foreach($items as $it): ?>
    <div class="bill-row">
      <span class="name"><?php echo htmlspecialchars($it); ?></span>
    </div>
    <?php endforeach; ?>
    <div class="total-row">
      <span>Total</span>
      <span>₹<?php echo number_format($order['total'],0); ?></span>
    </div>
  </div>

  <!-- Actions -->
  <?php if($status==='Pending'): ?>
  <a href="index.php" style="text-decoration:none;"><button class="btn-outline">+ Add More Items</button></a>
  <!-- Cancel button — only visible while Pending -->
  <div id="cancel-section">
    <button onclick="openCancelModal()"
      style="background:transparent;border:2px solid #dc2626;color:#dc2626;margin-top:10px;transition:all 0.3s ease;"
      onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='transparent'">
      ❌ Cancel Order
    </button>
  </div>
  <?php endif; ?>

  <?php if($status==='Completed'): ?>
  <a href="bill.php?code=<?php echo urlencode($order_code); ?>" style="text-decoration:none;">
    <button class="btn-gold">View Final Bill 🧾</button>
  </a>
  <a href="feedback.php?code=<?php echo urlencode($order_code); ?>&order_id=<?php echo $order['id']; ?>" style="text-decoration:none;">
    <button class="btn-green" style="margin-top:10px;">⭐ Leave Feedback</button>
  </a>
  <?php endif; ?>

  <a href="reset.php" style="text-decoration:none;">
    <button style="background:transparent;border:2px solid #e8d5be;color:#a0714f;margin-top:10px;">🔄 New Order</button>
  </a>

</div>

<script>
const orderCode  = '<?php echo $order_code; ?>';
const orderId    = <?php echo $order['id']; ?>;
const statusMap  = {
  'Pending':   {icon:'⏳', label:'Order Pending',   cls:'status-pending',   msg:'Waiting for kitchen to accept...'},
  'Accepted':  {icon:'✅', label:'Order Accepted',  cls:'status-accepted',  msg:'Great! Your order has been accepted.'},
  'Preparing': {icon:'👨‍🍳',label:'Being Prepared', cls:'status-preparing', msg:'Our chefs are cooking your food!'},
  'Ready':     {icon:'🔔', label:'Ready to Serve',  cls:'status-ready',     msg:'Food is ready! Bringing to your table now.'},
  'Completed': {icon:'🎉', label:'Completed',        cls:'status-completed', msg:'Enjoy your meal! Thank you.'},
  'Cancelled': {icon:'❌', label:'Order Cancelled',  cls:'status-cancelled', msg:'Your order has been cancelled.'},
};
let lastStatus    = '<?php echo $status; ?>';
let lastPayStatus = '<?php echo $order['payment_status']; ?>';

// ── Real-time status polling ──────────────────────────────────
function pollStatus() {
  fetch('../api/order_status.php?order_code=' + orderCode + '&t=' + Date.now())
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;

      // Order status changed
      if (data.status !== lastStatus) {
        lastStatus = data.status;
        updateStatusUI(data.status);

        // Hide cancel button the moment kitchen accepts
        if (data.status !== 'Pending') {
          const cs = document.getElementById('cancel-section');
          if (cs) cs.style.display = 'none';
        }

        if (data.status === 'Completed' || data.status === 'Cancelled') {
          setTimeout(() => window.location.reload(), 1200);
        }
      }

      // Payment status changed
      if (data.payment_status && data.payment_status !== lastPayStatus) {
        lastPayStatus = data.payment_status;
        if (data.payment_status === 'Paid') {
          const payBadge = document.getElementById('pay-status-badge');
          if (payBadge) {
            payBadge.style.transition = 'all 0.4s ease';
            payBadge.style.background = '#dcfce7';
            payBadge.style.color      = '#16a34a';
            payBadge.innerHTML        = '✅ PAID';
          }
          showPayToast();
        }
      }

      document.getElementById('sync-dot').style.color = '#16a34a';
    })
    .catch(() => { document.getElementById('sync-dot').style.color = '#dc2626'; });
}

function updateStatusUI(newStatus) {
  const s = statusMap[newStatus] || statusMap['Pending'];
  document.getElementById('status-icon').textContent  = s.icon;
  document.getElementById('status-title').textContent = s.label;
  document.getElementById('status-msg').textContent   = s.msg;
  document.getElementById('status-text').textContent  = newStatus;
  const badge = document.getElementById('status-badge');
  badge.className = 'status-badge ' + s.cls;
  badge.innerHTML = '<span class="dot"></span><span>' + newStatus + '</span>';
}

// ── Cancel Order ──────────────────────────────────────────────
function openCancelModal() {
  document.getElementById('cancel-modal').classList.add('open');
}
function closeCancelModal() {
  document.getElementById('cancel-modal').classList.remove('open');
  // Reset button state
  const btn = document.getElementById('cancel-confirm-btn');
  btn.textContent = 'Yes, Cancel My Order';
  btn.disabled    = false;
}
document.getElementById('cancel-modal').addEventListener('click', function(e) {
  if (e.target === this) closeCancelModal();
});

function confirmCancel() {
  const btn = document.getElementById('cancel-confirm-btn');
  btn.textContent = '⏳ Cancelling...';
  btn.disabled    = true;

  fetch('../api/update_status.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/json' },
    body:    JSON.stringify({
      action:   'update_status',
      order_id: orderId,
      status:   'Cancelled'
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      closeCancelModal();

      // Update UI to cancelled immediately — no waiting for poll
      updateStatusUI('Cancelled');
      lastStatus = 'Cancelled';

      // Hide cancel button
      const cs = document.getElementById('cancel-section');
      if (cs) cs.style.display = 'none';

      // Show cancellation toast
      showCancelToast();

      // Reload after a moment to show final cancelled state + New Order button
      setTimeout(() => window.location.reload(), 3000);

    } else {
      // Could not cancel — kitchen already accepted
      closeCancelModal();
      showTooLateBanner();
      btn.textContent = 'Yes, Cancel My Order';
      btn.disabled    = false;
    }
  })
  .catch(() => {
    btn.textContent = 'Yes, Cancel My Order';
    btn.disabled    = false;
    closeCancelModal();
    showToast('❌ Network error. Please try again.');
  });
}

// ── Toasts & banners ──────────────────────────────────────────
function showCancelToast() {
  const div = document.createElement('div');
  div.style.cssText = `
    position:fixed; top:80px; left:50%; transform:translateX(-50%);
    background:linear-gradient(135deg,#dc2626,#ef4444);
    color:white; padding:16px 28px; border-radius:16px;
    font-size:15px; font-weight:600; text-align:center;
    box-shadow:0 8px 32px rgba(220,38,38,0.4);
    z-index:999; animation:fadeUp 0.4s ease; white-space:nowrap;
  `;
  div.innerHTML = '❌ Order Cancelled<br><span style="font-size:12px;opacity:0.85;font-weight:400;">Your order has been cancelled successfully.</span>';
  document.body.appendChild(div);
  setTimeout(() => div.remove(), 3500);
}

function showTooLateBanner() {
  const div = document.createElement('div');
  div.style.cssText = `
    position:fixed; top:80px; left:50%; transform:translateX(-50%);
    background:linear-gradient(135deg,#b45309,#f59e0b);
    color:white; padding:16px 28px; border-radius:16px;
    font-size:14px; font-weight:600; text-align:center;
    box-shadow:0 8px 32px rgba(180,83,9,0.4);
    z-index:999; animation:fadeUp 0.4s ease; max-width:320px;
  `;
  div.innerHTML = '⚠️ Too Late to Cancel<br><span style="font-size:12px;opacity:0.9;font-weight:400;">The kitchen has already accepted your order.</span>';
  document.body.appendChild(div);
  setTimeout(() => div.remove(), 4000);
}

function showToast(msg) {
  const t = document.createElement('div');
  t.style.cssText = `position:fixed;bottom:22px;left:50%;transform:translateX(-50%);background:#2c1a0e;color:white;padding:11px 22px;border-radius:28px;font-size:13px;font-weight:500;z-index:999;`;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 2500);
}

function showPayToast() {
  if (document.getElementById('pay-toast')) return;
  const div = document.createElement('div');
  div.id = 'pay-toast';
  div.style.cssText = `
    position:fixed; top:80px; left:50%; transform:translateX(-50%);
    background:linear-gradient(135deg,#16a34a,#22c55e);
    color:white; padding:16px 28px; border-radius:16px;
    font-size:15px; font-weight:600; text-align:center;
    box-shadow:0 8px 32px rgba(22,163,74,0.45);
    z-index:999; animation:fadeUp 0.4s ease; white-space:nowrap;
  `;
  div.innerHTML = '✅ Payment Confirmed!<br><span style="font-size:12px;opacity:0.85;font-weight:400;">Your payment has been received. Thank you!</span>';
  document.body.appendChild(div);
  setTimeout(() => { if(div) div.remove(); }, 5000);
}

setInterval(pollStatus, 5000);
</script>

<!-- Cancel Confirmation Modal -->
<div class="modal-overlay" id="cancel-modal" style="z-index:300;">
  <div style="background:#fffaf4;border-radius:20px;padding:28px;width:100%;max-width:360px;box-shadow:0 24px 80px rgba(44,26,14,0.25);animation:fadeUp 0.25s ease;text-align:center;">

    <!-- Icon -->
    <div style="font-size:48px;margin-bottom:12px;">🗑️</div>

    <h3 style="font-family:'Playfair Display',serif;font-size:20px;color:#2c1a0e;margin-bottom:8px;">
      Cancel Your Order?
    </h3>
    <p style="font-size:13px;color:#8c6b50;margin-bottom:20px;line-height:1.5;">
      This will cancel your order <strong style="color:#c8922a;"><?php echo $order['order_code']; ?></strong>.<br>
      You can only cancel while the order is still <strong>Pending</strong>.
    </p>

    <!-- Order summary reminder -->
    <div style="background:#fef3d8;border-radius:10px;padding:12px 16px;margin-bottom:20px;text-align:left;">
      <p style="font-size:11px;font-weight:600;color:#8c6b50;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:6px;">Your Order</p>
      <?php foreach($items as $it): ?>
      <p style="font-size:13px;color:#2c1a0e;">• <?php echo htmlspecialchars($it); ?></p>
      <?php endforeach; ?>
      <p style="font-size:14px;font-weight:700;color:#c8922a;margin-top:8px;text-align:right;">
        Total: ₹<?php echo number_format($order['total'],0); ?>
      </p>
    </div>

    <!-- Buttons -->
    <button id="cancel-confirm-btn" onclick="confirmCancel()"
      style="width:100%;padding:13px;background:linear-gradient(135deg,#dc2626,#ef4444);color:white;border:none;border-radius:30px;font-size:15px;font-weight:600;cursor:pointer;margin-bottom:10px;transition:all 0.3s ease;">
      Yes, Cancel My Order
    </button>

    <button onclick="closeCancelModal()"
      style="width:100%;padding:12px;background:transparent;border:2px solid #e8d5be;color:#8c6b50;border-radius:30px;font-size:14px;font-weight:600;cursor:pointer;transition:all 0.3s ease;">
      No, Keep My Order
    </button>
  </div>
</div>

</body>
</html>
