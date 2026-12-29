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

// Remember which order this session is viewing (used to authorize self-cancel)
$_SESSION['order_code']  = $order['order_code'];
$_SESSION['order_id_db'] = (int)$order['id'];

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
  <meta name="theme-color" content="#0A1230">
  <title>Order Status — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="navbar">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Smart Restaurant</h2>
      <span class="brand-sub">Order Status</span>
    </div>
  </a>
  <div class="navbar-right">
    <span class="table-badge">Table <?php echo htmlspecialchars($order['table_no']); ?></span>
    <span id="sync-dot" class="sync-live">Live</span>
  </div>
</header>

<main class="main-container">

  <!-- Status Card -->
  <section class="card status-card" id="status-card">
    <div class="order-id-tag">Order <?php echo htmlspecialchars($order['order_code']); ?></div>
    <div class="status-icon" id="status-icon" aria-hidden="true"><?php echo $s['icon']; ?></div>
    <h1 class="status-title" id="status-title"><?php echo $s['label']; ?></h1>
    <p class="status-msg" id="status-msg"><?php echo $s['msg']; ?></p>
    <span class="status-badge <?php echo $s['class']; ?>" id="status-badge">
      <span class="dot"></span>
      <span id="status-text"><?php echo htmlspecialchars($status); ?></span>
    </span>

    <!-- Progress Steps -->
    <div class="order-steps" id="steps-bar">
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

    <p class="status-note">Auto-updating every 5 seconds</p>
  </section>

  <!-- Customer & Payment Info -->
  <section class="card">
    <div class="status-meta">
      <span class="meta-icon" aria-hidden="true">👤</span>
      <div class="meta-body">
        <p class="meta-name"><?php echo htmlspecialchars($order['cust_name']); ?></p>
        <p class="meta-phone">📞 <?php echo htmlspecialchars($order['cust_phone']); ?></p>
      </div>
      <?php if($order['payment_status']==='Paid'): ?>
      <span id="pay-status-badge" class="pay-chip paid">✅ PAID</span>
      <?php else: ?>
      <span id="pay-status-badge" class="pay-chip">
        <?php echo htmlspecialchars($order['payment_method']); ?> · <span id="pay-status-text">Pending</span>
      </span>
      <?php endif; ?>
    </div>
  </section>

  <!-- Order Items -->
  <section class="card">
    <p class="eyebrow">Your Order</p>
    <h2 class="cart-card-title">Items &amp; Total</h2>
    <?php foreach($items as $it): ?>
    <div class="bill-row">
      <span class="name"><?php echo htmlspecialchars($it); ?></span>
    </div>
    <?php endforeach; ?>
    <div class="total-row">
      <span>Total</span>
      <span>₹<?php echo number_format($order['total'],0); ?></span>
    </div>
  </section>

  <!-- Actions -->
  <?php if($status==='Pending'): ?>
  <div class="btn-row">
    <a href="index.php" class="btn btn-outline">← Back to Menu</a>
    <!-- Cancel button — only visible while Pending -->
    <div id="cancel-section">
      <button class="btn btn-danger" onclick="openCancelModal()">Cancel Order</button>
    </div>
  </div>
  <?php endif; ?>

  <?php if($status==='Completed'): ?>
  <div class="btn-row">
    <a href="bill.php?code=<?php echo urlencode($order_code); ?>" class="btn btn-gold">View Final Bill</a>
    <a href="feedback.php?code=<?php echo urlencode($order_code); ?>&order_id=<?php echo (int)$order['id']; ?>" class="btn btn-outline">Leave Feedback</a>
  </div>
  <?php endif; ?>

  <div class="btn-row">
    <a href="reset.php" class="btn btn-ghost">New Order</a>
  </div>

</main>

<!-- Cancel Confirmation Modal -->
<div class="modal-overlay" id="cancel-modal" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
  <div class="modal-card">

    <!-- Icon -->
    <div class="modal-icon" aria-hidden="true">🗑️</div>

    <h3 id="cancel-title">Cancel Your Order?</h3>
    <p>
      This will cancel your order <strong><?php echo htmlspecialchars($order['order_code']); ?></strong>.<br>
      You can only cancel while the order is still <strong>Pending</strong>.
    </p>

    <!-- Order summary reminder -->
    <div class="modal-summary">
      <p class="ms-label">Your Order</p>
      <?php foreach($items as $it): ?>
      <p>• <?php echo htmlspecialchars($it); ?></p>
      <?php endforeach; ?>
      <p class="ms-total">Total: ₹<?php echo number_format($order['total'],0); ?></p>
    </div>

    <!-- Buttons -->
    <button id="cancel-confirm-btn" class="btn btn-danger" onclick="confirmCancel()">Yes, Cancel My Order</button>
    <button class="btn btn-ghost" onclick="closeCancelModal()">No, Keep My Order</button>
  </div>
</div>

<script>
const orderCode  = <?php echo json_encode($order_code, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
const orderId    = <?php echo (int)$order['id']; ?>;
const statusMap  = {
  'Pending':   {icon:'⏳', label:'Order Pending',   cls:'status-pending',   msg:'Waiting for kitchen to accept...', step:1},
  'Accepted':  {icon:'✅', label:'Order Accepted',  cls:'status-accepted',  msg:'Great! Your order has been accepted.', step:2},
  'Preparing': {icon:'👨‍🍳',label:'Being Prepared', cls:'status-preparing', msg:'Our chefs are cooking your food!', step:3},
  'Ready':     {icon:'🔔', label:'Ready to Serve',  cls:'status-ready',     msg:'Food is ready! Bringing to your table now.', step:4},
  'Completed': {icon:'🎉', label:'Completed',        cls:'status-completed', msg:'Enjoy your meal! Thank you.', step:5},
  'Cancelled': {icon:'❌', label:'Order Cancelled',  cls:'status-cancelled', msg:'Your order has been cancelled.', step:0},
};
let lastStatus    = <?php echo json_encode($status, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
let lastPayStatus = <?php echo json_encode($order['payment_status'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

// ── Real-time status polling ──────────────────────────────────
function pollStatus() {
  fetch('../api/order_status.php?order_code=' + encodeURIComponent(orderCode) + '&t=' + Date.now())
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
            payBadge.classList.add('paid');
            payBadge.textContent = 'Paid';
          }
          showPayToast();
        }
      }

      document.getElementById('sync-dot').classList.remove('offline');
    })
    .catch(() => { document.getElementById('sync-dot').classList.add('offline'); });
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
  updateSteps(s.step);
}

function updateSteps(step) {
  const stepsBar = document.getElementById('steps-bar');
  if (!stepsBar) return;
  stepsBar.querySelectorAll('.step').forEach((el, i) => {
    const n = i + 1;
    el.classList.remove('done', 'active');
    if (n < step) el.classList.add('done');
    else if (n === step) el.classList.add('active');
    const dot = el.querySelector('.step-dot');
    if (dot) dot.textContent = n < step ? '✓' : n;
  });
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
  btn.textContent = 'Cancelling...';
  btn.disabled    = true;

  fetch('../api/update_status.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/json' },
    body:    JSON.stringify({
      action:   'cancel_order',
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
      closeCancelModal();
      if (data.error && data.error.indexOf('no longer') !== -1) {
        // Could not cancel — kitchen already accepted
        showTooLateBanner();
      } else {
        showToast('❌ ' + (data.error || 'Could not cancel order.'));
      }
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
function showBanner(html, variant, duration, id) {
  if (id && document.getElementById(id)) return;
  const div = document.createElement('div');
  div.className = 'toast-banner' + (variant ? ' ' + variant : '');
  if (id) div.id = id;
  div.setAttribute('role', 'status');
  div.innerHTML = html;
  document.body.appendChild(div);
  setTimeout(() => div.remove(), duration);
}

function showCancelToast() {
  showBanner('Order Cancelled<small>Your order has been cancelled successfully.</small>', 'danger', 3500);
}

function showTooLateBanner() {
  showBanner('Too Late to Cancel<small>The kitchen has already accepted your order.</small>', 'warn', 4000);
}

function showToast(msg) {
  const t = document.createElement('div');
  t.className = 'toast-banner';
  t.setAttribute('role', 'status');
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 2500);
}

function showPayToast() {
  if (document.getElementById('pay-toast')) return;
  showBanner('Payment Confirmed!<small>Your payment has been received. Thank you!</small>', 'success', 5000, 'pay-toast');
}

setInterval(pollStatus, 5000);
</script>

</body>
</html>
