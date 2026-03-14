<?php
session_start();
require_once '../db/config.php';
$table_no = 1;

// Load cart items from DB
$cart = $_SESSION['cart'] ?? [];
$items_data = [];
$subtotal = 0;

if (!empty($cart)) {
  try {
    $db = getDB();
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $rows = $db->query("SELECT * FROM menu_items WHERE id IN ($ids)")->fetchAll();
    foreach ($rows as $r) {
      $qty = $cart[$r['id']] ?? 0;
      if ($qty > 0) {
        $line = $qty * $r['price'];
        $subtotal += $line;
        $items_data[] = array_merge($r, ['qty'=>$qty, 'line'=>$line]);
      }
    }
  } catch (Exception $e) {}
}

$tax   = round($subtotal * 0.05, 2);
$total = $subtotal + $tax;
$cart_count = array_sum($cart);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cart — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar">
  <div class="navbar-brand">
    <div class="logo-icon">🍽</div>
    <h2>Your Cart</h2>
  </div>
  <div class="navbar-right">
    <span class="table-badge">Table <?php echo $table_no; ?></span>
    <a href="index.php" style="font-size:13px;color:#c8922a;font-weight:600;text-decoration:none;">+ Add More</a>
  </div>
</div>

<div class="main-container">

  <?php if(empty($items_data)): ?>
  <div class="card">
    <div class="empty-state">
      <div class="empty-icon">🛒</div>
      <h3>Your cart is empty</h3>
      <p>Go back to the menu and add some delicious items!</p>
      <a href="index.php"><button class="btn-gold" style="max-width:220px;margin:16px auto 0;">Browse Menu</button></a>
    </div>
  </div>

  <?php else: ?>

  <!-- Cart Items -->
  <div class="card">
    <div class="bill-table">
      <?php foreach($items_data as $it): ?>
      <div class="cart-item">
        <div>
          <div class="cart-item-name"><?php echo htmlspecialchars($it['name']); ?></div>
          <div class="cart-item-qty"><?php echo $it['emoji']; ?> Qty: <?php echo $it['qty']; ?> × ₹<?php echo number_format($it['price'],0); ?></div>
        </div>
        <div class="cart-item-price">₹<?php echo number_format($it['line'],0); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="padding:10px 0 4px;margin-top:8px;border-top:1px solid #e8d5be;">
      <div class="bill-row"><span class="name" style="font-weight:400;font-size:13px;">Subtotal</span><span class="amount">₹<?php echo number_format($subtotal,0); ?></span></div>
      <div class="bill-row"><span class="name" style="font-weight:400;font-size:13px;">GST (5%)</span><span class="amount">₹<?php echo number_format($tax,0); ?></span></div>
    </div>
    <div class="total-row">
      <span>Total</span>
      <span>₹<?php echo number_format($total,0); ?></span>
    </div>
  </div>

  <!-- Customer Details -->
  <div class="card">
    <h3 style="font-family:'Playfair Display',serif;font-size:17px;color:#2c1a0e;margin-bottom:16px;">Your Details</h3>

    <!-- Order Steps -->
    <div class="order-steps" style="margin:0 0 20px;">
      <div class="step done"><div class="step-dot">✓</div><div class="step-label">Menu</div></div>
      <div class="step done"><div class="step-dot">✓</div><div class="step-label">Cart</div></div>
      <div class="step active"><div class="step-dot">3</div><div class="step-label">Details</div></div>
      <div class="step"><div class="step-dot">4</div><div class="step-label">Payment</div></div>
    </div>

    <form id="orderForm">
      <input type="hidden" name="table_no" value="<?php echo $table_no; ?>">

      <div class="input-group">
        <label>Your Name</label>
        <input type="text" id="cust_name" placeholder="e.g. Name" required value="<?php echo htmlspecialchars($_SESSION['cust_name']??''); ?>">
      </div>
      <div class="input-group">
        <label>Phone Number</label>
        <input type="tel" id="cust_phone" placeholder="e.g. 0000000000" required maxlength="10" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($_SESSION['cust_phone']??''); ?>">
      </div>

      <h3 style="font-family:'Playfair Display',serif;font-size:16px;color:#2c1a0e;margin:18px 0 12px;">Payment Method</h3>

      <div class="payment-option" id="pay-COD" onclick="selectPay('COD')">
        <span class="payment-icon">💵</span>
        <div><div class="payment-label">Cash on Delivery</div><div class="payment-sublabel">Pay when food arrives at your table</div></div>
        <div class="payment-check" id="check-COD"></div>
      </div>

      <div class="payment-option" id="pay-UPI" onclick="selectPay('UPI')">
        <span class="payment-icon">📲</span>
        <div><div class="payment-label">UPI / GPay / QR</div><div class="payment-sublabel">Scan & pay via any UPI app</div></div>
        <div class="payment-check" id="check-UPI"></div>
      </div>

      <button type="button" class="btn-gold" style="margin-top:18px;" onclick="placeOrder()">Place Order →</button>
    </form>
  </div>

  <a href="index.php" style="text-decoration:none;"><button class="btn-outline">← Add More Items</button></a>

  <?php endif; ?>
</div>

<div class="toast" id="toast"></div>

<script>
let selectedPay = 'COD';
selectPay('COD');

function selectPay(method) {
  selectedPay = method;
  ['COD','UPI'].forEach(m => {
    document.getElementById('pay-'+m).classList.toggle('selected', m===method);
    const ch = document.getElementById('check-'+m);
    ch.innerHTML = m===method ? '✓' : '';
    ch.style.background = m===method ? 'var(--gold)' : 'transparent';
    ch.style.borderColor = m===method ? 'var(--gold)' : 'var(--border)';
  });
}

function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'), 2500);
}

function placeOrder() {
  const name  = document.getElementById('cust_name').value.trim();
  const phone = document.getElementById('cust_phone').value.trim();
  if (!name)  { showToast('⚠ Please enter your name'); return; }
  if (!/^[0-9]{10}$/.test(phone)) { showToast('⚠ Enter a valid 10-digit phone number'); return; }

  const btn = document.querySelector('.btn-gold');
  btn.textContent = 'Placing order...';
  btn.disabled = true;

  const cart = <?php echo json_encode(array_map('intval', $cart)); ?>;

  fetch('../api/place_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ table_no:<?php echo $table_no;?>, cust_name:name, cust_phone:phone, cart:cart, payment:selectedPay })
  })
  .then(r=>r.json())
  .then(data => {
    if (data.success) {
      if (selectedPay === 'UPI') {
        window.location.href = 'upi_payment.php?code=' + data.order_code + '&total=' + data.total;
      } else {
        window.location.href = 'order_status.php?code=' + data.order_code;
      }
    } else {
      showToast('❌ Error: ' + (data.error || 'Try again'));
      btn.textContent = 'Place Order →';
      btn.disabled = false;
    }
  })
  .catch(()=>{ showToast('❌ Network error. Try again.'); btn.textContent='Place Order →'; btn.disabled=false; });
}
</script>
</body>
</html>
