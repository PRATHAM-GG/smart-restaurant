<?php
session_start();
require_once '../db/config.php';
$order_code = $_GET['code'] ?? $_SESSION['order_code'] ?? '';
if (!$order_code) { header('Location: welcome.php'); exit(); }

// Always load the amount from the DB — never trust the URL for the payable total
$order = null;
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, total, status, payment_method FROM orders WHERE order_code=?");
    $stmt->execute([$order_code]);
    $order = $stmt->fetch();
} catch (Exception $e) { $order = null; }
if (!$order) {
    echo "<p style='padding:40px;text-align:center;'>Order not found. <a href='welcome.php'>Start new order</a></p>"; exit();
}
if ($order['payment_method'] !== 'UPI' || in_array($order['status'], ['Cancelled','Completed'], true)) {
    header('Location: order_status.php?code=' . urlencode($order_code)); exit();
}
$order_id = (int)$order['id'];
$total    = floatval($order['total']);
$upi_id     = 'smartrestaurant@okaxis';
$upi_name   = 'Smart Restaurant';

// Properly URL-encode the UPI deep link so QR generates correctly
$upi_data = 'upi://pay?' . http_build_query([
    'pa' => $upi_id,
    'pn' => $upi_name,
    'am' => number_format($total, 2, '.', ''),
    'cu' => 'INR',
    'tn' => 'Order ' . $order_code,
]);

// Use a larger size + quiet zone for a clean, even QR code
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?'
    . http_build_query([
        'size'    => '280x280',
        'margin'  => '16',        // quiet zone padding — fixes uneven appearance
        'ecc'     => 'M',         // medium error correction — more scannable
        'bgcolor' => 'ffffff',
        'color'   => '1a1209',
        'data'    => $upi_data,
    ]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>UPI Payment — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="navbar">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Smart Restaurant</h2>
      <span class="brand-sub">UPI Payment</span>
    </div>
  </a>
  <div class="navbar-right">
    <a href="order_status.php?code=<?php echo urlencode($order_code); ?>" class="nav-link">Order Status</a>
    <span class="table-badge">Table 1</span>
  </div>
</header>

<main class="main-container narrow">

  <div class="section-header center">
    <p class="eyebrow center">Secure Checkout</p>
    <h1 style="font-size:clamp(2rem,5vw,2.8rem);margin-bottom:8px;">Complete your <em>payment.</em></h1>
    <p>Scan the QR code with any UPI app to pay</p>
    <div class="divider-line"></div>
  </div>

  <div class="qr-card">

    <!-- App icons -->
    <div class="upi-apps">
      <div class="upi-app"><div class="upi-app-icon">G</div>GPay</div>
      <div class="upi-app"><div class="upi-app-icon">📲</div>PhonePe</div>
      <div class="upi-app"><div class="upi-app-icon">P</div>Paytm</div>
      <div class="upi-app"><div class="upi-app-icon">🏦</div>Any UPI</div>
    </div>

    <!-- Amount -->
    <div class="amount-pill">
      <div>
        <div class="label">Amount to Pay</div>
        <div class="rupee">₹<?php echo number_format($total, 2); ?></div>
      </div>
    </div>

    <!-- QR Code — clean white box, properly padded -->
    <div>
      <div class="qr-wrapper">
        <img src="<?php echo htmlspecialchars($qr_url); ?>"
             alt="UPI QR Code"
             id="qr-img"
             onerror="this.style.display='none';document.getElementById('qr-err').style.display='flex'">
        <div id="qr-err" class="qr-error">
          QR not available.<br>Use UPI ID below.
        </div>
      </div>
    </div>

    <!-- UPI ID (tap to copy) -->
    <div>
      <div class="upi-id-row" onclick="copyUpiId()">
        <span><?php echo $upi_id; ?></span>
        <span class="copy-icon" aria-hidden="true">📋</span>
      </div>
    </div>
    <span class="copied-tip" id="copied-tip">✓ Copied!</span>
    <p class="upi-copy-hint">Tap to copy UPI ID</p>

    <!-- Steps -->
    <div class="steps-list">
      <p>How to pay</p>
      <ol>
        <li>Open GPay, PhonePe, Paytm or any UPI app</li>
        <li>Tap <strong>Scan QR</strong> and scan the code above</li>
        <li>Amount is pre-filled — just confirm and pay</li>
        <li>Come back here and tap <strong>Confirm Payment</strong></li>
      </ol>
    </div>

    <!-- Confirm button -->
    <button class="confirm-btn" id="confirm-btn" onclick="simulatePay()">
      I Have Paid — Confirm
    </button>

    <div class="verifying" id="verifying">
      <span class="spinner"></span> Verifying payment...
    </div>

  </div>

  <div class="btn-row">
    <a href="order_status.php?code=<?php echo urlencode($order_code); ?>" class="btn btn-outline">← Back to Order Status</a>
  </div>

</main>

<script>
function copyUpiId() {
  navigator.clipboard.writeText('<?php echo $upi_id; ?>').then(() => {
    const tip = document.getElementById('copied-tip');
    tip.style.opacity = '1';
    setTimeout(() => tip.style.opacity = '0', 2000);
  });
}

const orderCode = <?php echo json_encode($order_code, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

function simulatePay() {
  const btn = document.getElementById('confirm-btn');
  btn.disabled = true;
  btn.style.display = 'none';
  document.getElementById('verifying').style.display = 'block';

  // Payment is verified and confirmed by the admin from the dashboard.
  setTimeout(() => {
    window.location.href = 'order_status.php?code=' + encodeURIComponent(orderCode);
  }, 1200);
}
</script>
</body>
</html>
