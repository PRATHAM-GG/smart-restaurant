<?php
session_start();
require_once '../db/config.php';
require_once '../includes/menu_images.php';
$table_no = 1;

// Load cart items from DB
$cart = $_SESSION['cart'] ?? [];
$items_data = [];
$unavailable_items = [];
$order_cart = [];
$subtotal = 0;

if (!empty($cart)) {
  try {
    $db = getDB();
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $rows = $db->query("SELECT * FROM menu_items WHERE id IN ($ids)")->fetchAll();
    $found_ids = [];
    foreach ($rows as $r) {
      $qty = intval($cart[$r['id']] ?? 0);
      if ($qty <= 0) continue;
      $found_ids[] = intval($r['id']);
      if (!$r['is_available']) {
        $unavailable_items[] = array_merge($r, ['qty'=>$qty]);
        continue;
      }
      $line = $qty * $r['price'];
      $subtotal += $line;
      $items_data[] = array_merge($r, ['qty'=>$qty, 'line'=>$line]);
      $order_cart[intval($r['id'])] = $qty;
    }
    // Drop cart entries for items that no longer exist in the menu
    foreach (array_keys($cart) as $cid) {
      if (!in_array(intval($cid), $found_ids, true)) unset($_SESSION['cart'][$cid]);
    }
  } catch (Exception $e) {}
}

$tax   = round($subtotal * 0.05, 2);
$total = $subtotal + $tax;
$cart_count = array_sum($order_cart);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Your Cart — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="navbar">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Your Cart</h2>
      <span class="brand-sub">Smart Restaurant</span>
    </div>
  </a>
  <div class="navbar-right">
    <a href="index.php" class="nav-link hide-mobile">Back to Menu</a>
    <span class="table-badge">Table <?php echo (int)$table_no; ?></span>
  </div>
</header>

<main class="main-container wide">

  <?php if(empty($items_data) && empty($unavailable_items)): ?>
  <div class="card">
    <div class="empty-state">
      <div class="empty-icon" aria-hidden="true">✦</div>
      <h3>Your cart is empty</h3>
      <p>Go back to the menu and add some delicious items!</p>
      <a href="index.php" class="btn btn-gold">Browse Menu</a>
    </div>
  </div>

  <?php else: ?>

  <div class="cart-layout">
    <div class="cart-main">

      <?php if (!empty($unavailable_items)): ?>
      <section class="card cart-unavailable">
        <h3>Out of stock</h3>
        <p>These items are no longer available and are not included in your total.</p>
        <?php foreach($unavailable_items as $uit): $img = menu_item_image((int)$uit['id']); ?>
        <div class="cart-item">
          <div class="cart-item-main">
            <?php if ($img): ?>
            <img class="cart-thumb" src="<?php echo htmlspecialchars($img); ?>" alt="" loading="lazy" decoding="async" width="44" height="44">
            <?php endif; ?>
            <div>
              <div class="cart-item-name"><?php echo htmlspecialchars($uit['name']); ?></div>
              <div class="cart-item-qty"><?php if (!$img): ?><?php echo htmlspecialchars($uit['emoji']); ?> <?php endif; ?>Qty: <?php echo (int)$uit['qty']; ?> · Out of Stock</div>
            </div>
          </div>
          <button type="button" class="btn btn-ghost btn-sm" onclick="removeUnavailable(<?php echo (int)$uit['id']; ?>)">Remove</button>
        </div>
        <?php endforeach; ?>
      </section>
      <?php endif; ?>

      <?php if (!empty($items_data)): ?>

      <!-- Cart Items -->
      <section class="card">
        <p class="eyebrow">Your Selection</p>
        <h2 class="cart-card-title">Order Summary</h2>
        <div class="bill-table">
          <?php foreach($items_data as $it): $img = menu_item_image((int)$it['id']); ?>
          <div class="cart-item">
            <div class="cart-item-main">
              <?php if ($img): ?>
              <img class="cart-thumb" src="<?php echo htmlspecialchars($img); ?>" alt="" loading="lazy" decoding="async" width="44" height="44">
              <?php endif; ?>
              <div>
                <div class="cart-item-name"><?php echo htmlspecialchars($it['name']); ?></div>
                <div class="cart-item-qty"><?php if (!$img): ?><?php echo htmlspecialchars($it['emoji']); ?> <?php endif; ?>Qty: <?php echo (int)$it['qty']; ?> × ₹<?php echo number_format($it['price'],0); ?></div>
              </div>
            </div>
            <div class="cart-item-price">₹<?php echo number_format($it['line'],0); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="bill-subtotals">
          <div class="bill-row"><span class="name">Subtotal</span><span class="amount">₹<?php echo number_format($subtotal,0); ?></span></div>
          <div class="bill-row"><span class="name">GST (5%)</span><span class="amount">₹<?php echo number_format($tax,0); ?></span></div>
        </div>
        <div class="total-row">
          <span>Total</span>
          <span>₹<?php echo number_format($total,0); ?></span>
        </div>
      </section>

      <?php endif; ?>

      <a href="index.php" class="btn btn-outline no-print-link" style="margin-top:4px;">← Add More Items</a>
    </div>

    <?php if (!empty($items_data)): ?>
    <!-- Customer Details -->
    <aside class="cart-summary">
      <section class="card">
        <p class="eyebrow">Checkout</p>
        <h2 class="cart-card-title">Your Details</h2>

        <!-- Order Steps -->
        <div class="order-steps">
          <div class="step done"><div class="step-dot">✓</div><div class="step-label">Menu</div></div>
          <div class="step done"><div class="step-dot">✓</div><div class="step-label">Cart</div></div>
          <div class="step active"><div class="step-dot">3</div><div class="step-label">Details</div></div>
          <div class="step"><div class="step-dot">4</div><div class="step-label">Payment</div></div>
        </div>

        <form id="orderForm">
          <input type="hidden" name="table_no" value="<?php echo (int)$table_no; ?>">

          <div class="input-group">
            <label for="cust_name">Your Name</label>
            <input type="text" id="cust_name" placeholder="e.g. Name" required maxlength="100" value="<?php echo htmlspecialchars($_SESSION['cust_name']??''); ?>">
          </div>
          <div class="input-group">
            <label for="cust_phone">Phone Number</label>
            <input type="tel" id="cust_phone" placeholder="10-digit number" required maxlength="10" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($_SESSION['cust_phone']??''); ?>">
          </div>

          <h3 class="payment-title">Payment Method</h3>

          <div class="payment-option" id="pay-COD" role="radio" aria-checked="true" tabindex="0" onclick="selectPay('COD')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPay('COD');}">
            <span class="payment-icon" aria-hidden="true">💵</span>
            <div><div class="payment-label">Cash on Delivery</div><div class="payment-sublabel">Pay when food arrives at your table</div></div>
            <div class="payment-check" id="check-COD"></div>
          </div>

          <div class="payment-option" id="pay-UPI" role="radio" aria-checked="false" tabindex="0" onclick="selectPay('UPI')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectPay('UPI');}">
            <span class="payment-icon" aria-hidden="true">📲</span>
            <div><div class="payment-label">UPI / GPay / QR</div><div class="payment-sublabel">Scan &amp; pay via any UPI app</div></div>
            <div class="payment-check" id="check-UPI"></div>
          </div>

          <button type="button" class="btn btn-gold" id="place-order-btn" style="margin-top:18px;" onclick="placeOrder()">Place Order →</button>
        </form>
      </section>
    </aside>
    <?php endif; ?>
  </div>

  <?php endif; ?>
</main>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
const orderCart = <?php echo json_encode((object)$order_cart); ?>;
let selectedPay = 'COD';
if (document.getElementById('pay-COD')) selectPay('COD');

function removeUnavailable(itemId) {
  fetch('../api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'clear', item_id: itemId })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) location.reload();
    else showToast('❌ ' + (data.error || 'Could not remove item'));
  })
  .catch(() => showToast('❌ Network error. Try again.'));
}

function selectPay(method) {
  selectedPay = method;
  ['COD','UPI'].forEach(m => {
    const opt = document.getElementById('pay-'+m);
    if (!opt) return;
    opt.classList.toggle('selected', m===method);
    opt.setAttribute('aria-checked', m===method ? 'true' : 'false');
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

  const btn = document.getElementById('place-order-btn');
  const originalLabel = btn.textContent;
  btn.textContent = 'Placing order...';
  btn.disabled = true;

  const cart = orderCart;

  fetch('../api/place_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ table_no:<?php echo (int)$table_no;?>, cust_name:name, cust_phone:phone, cart:cart, payment:selectedPay })
  })
  .then(r=>r.json())
  .then(data => {
    if (data.success) {
      if (selectedPay === 'UPI') {
        window.location.href = 'upi_payment.php?code=' + encodeURIComponent(data.order_code);
      } else {
        window.location.href = 'order_status.php?code=' + encodeURIComponent(data.order_code);
      }
    } else {
      showToast('❌ Error: ' + (data.error || 'Try again'));
      btn.textContent = originalLabel;
      btn.disabled = false;
    }
  })
  .catch(()=>{ showToast('❌ Network error. Try again.'); btn.textContent = originalLabel; btn.disabled = false; });
}
</script>
</body>
</html>
