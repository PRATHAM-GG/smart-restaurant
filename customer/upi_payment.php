<?php
session_start();
$order_code = $_GET['code'] ?? $_SESSION['order_code'] ?? '';
$total      = floatval($_GET['total'] ?? 0);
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
  <title>UPI Payment — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .qr-card {
      background: var(--warm-white);
      border-radius: 20px;
      border: 1px solid var(--border);
      padding: 28px 24px;
      text-align: center;
    }

    /* App icons row */
    .upi-apps {
      display: flex;
      justify-content: center;
      gap: 18px;
      margin-bottom: 20px;
    }
    .upi-app {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
      font-size: 11px;
      color: var(--text-muted);
      font-weight: 500;
    }
    .upi-app-icon {
      width: 40px; height: 40px;
      border-radius: 12px;
      background: var(--gold-pale);
      border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
    }

    /* QR wrapper — white box with shadow, perfectly square */
    .qr-wrapper {
      display: inline-block;
      background: white;
      border-radius: 16px;
      padding: 12px;
      box-shadow: 0 4px 24px rgba(44,26,14,0.12), 0 0 0 1px var(--border);
      margin: 4px 0 18px;
    }
    .qr-wrapper img {
      display: block;
      width: 220px;
      height: 220px;
      border-radius: 8px;
    }

    /* Amount pill */
    .amount-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: linear-gradient(135deg, #fef3d8, #fde8b0);
      border: 1.5px solid #e8b84b;
      border-radius: 50px;
      padding: 10px 24px;
      margin-bottom: 14px;
    }
    .amount-pill .rupee {
      font-size: 24px;
      font-weight: 700;
      color: var(--gold);
      font-family: 'Playfair Display', serif;
    }
    .amount-pill .label {
      font-size: 11px;
      color: var(--brown-light);
      font-weight: 500;
    }

    /* UPI ID row */
    .upi-id-row {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: var(--cream);
      border: 1px solid var(--border);
      border-radius: 30px;
      padding: 7px 16px;
      margin-bottom: 6px;
      cursor: pointer;
    }
    .upi-id-row span { font-size: 13px; font-weight: 600; color: var(--brown-dark); }
    .upi-id-row .copy-icon { font-size: 14px; color: var(--text-muted); }
    .copied-tip {
      font-size: 11px; color: var(--green);
      font-weight: 600; opacity: 0;
      transition: opacity 0.3s;
      margin-bottom: 4px;
      display: block;
    }

    /* Steps */
    .steps-list {
      text-align: left;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 12px;
      padding: 14px 16px;
      margin-top: 18px;
    }
    .steps-list p { font-size: 13px; color: #1d4ed8; font-weight: 500; margin-bottom: 4px; }
    .steps-list ol { padding-left: 18px; margin-top: 8px; }
    .steps-list li { font-size: 12px; color: #1e40af; margin-bottom: 4px; line-height: 1.5; }

    /* Confirm button */
    .confirm-btn {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, #16a34a, #22c55e);
      color: white;
      border: none;
      border-radius: 30px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 16px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 16px rgba(22,163,74,0.35);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .confirm-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(22,163,74,0.45); }
    .confirm-btn:disabled { opacity: 0.6; transform: none; cursor: not-allowed; }

    .verifying {
      display: none;
      text-align: center;
      padding: 14px;
      color: #16a34a;
      font-weight: 600;
      font-size: 14px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner {
      display: inline-block;
      width: 16px; height: 16px;
      border: 2px solid rgba(22,163,74,0.3);
      border-top-color: #16a34a;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      vertical-align: middle;
      margin-right: 6px;
    }
  </style>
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
    <h3>UPI Payment</h3>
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
             onerror="this.style.display='none';document.getElementById('qr-err').style.display='block'">
        <div id="qr-err" style="display:none;width:220px;height:220px;display:none;align-items:center;justify-content:center;color:#8c6b50;font-size:13px;text-align:center;padding:20px;">
          QR not available.<br>Use UPI ID below.
        </div>
      </div>
    </div>

    <!-- UPI ID (tap to copy) -->
    <div>
      <div class="upi-id-row" onclick="copyUpiId()">
        <span><?php echo $upi_id; ?></span>
        <span class="copy-icon">📋</span>
      </div>
    </div>
    <span class="copied-tip" id="copied-tip">✓ Copied!</span>
    <p style="font-size:11px;color:var(--text-muted);">Tap to copy UPI ID</p>

    <!-- Steps -->
    <div class="steps-list">
      <p>📲 How to pay:</p>
      <ol>
        <li>Open GPay, PhonePe, Paytm or any UPI app</li>
        <li>Tap <strong>Scan QR</strong> and scan the code above</li>
        <li>Amount is pre-filled — just confirm and pay</li>
        <li>Come back here and tap <strong>Confirm Payment</strong></li>
      </ol>
    </div>

    <!-- Confirm button -->
    <button class="confirm-btn" id="confirm-btn" onclick="simulatePay()">
      ✅ I Have Paid — Confirm
    </button>

    <div class="verifying" id="verifying">
      <span class="spinner"></span> Verifying payment...
    </div>

  </div>

  <a href="cart.php" style="text-decoration:none;">
    <button class="btn-outline">← Change Payment Method</button>
  </a>

</div>

<script>
function copyUpiId() {
  navigator.clipboard.writeText('<?php echo $upi_id; ?>').then(() => {
    const tip = document.getElementById('copied-tip');
    tip.style.opacity = '1';
    setTimeout(() => tip.style.opacity = '0', 2000);
  });
}

function simulatePay() {
  const btn = document.getElementById('confirm-btn');
  btn.disabled = true;
  btn.style.display = 'none';
  document.getElementById('verifying').style.display = 'block';

  setTimeout(() => {
    fetch('../api/update_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action:   'update_status',
        order_id: <?php echo intval($_SESSION['order_id_db'] ?? 0); ?>,
        status:   'Pending',
        pay_status: 'Pending'   // Admin must confirm UPI manually
      })
    }).finally(() => {
      window.location.href = 'order_status.php?code=<?php echo urlencode($order_code); ?>';
    });
  }, 1800);
}
</script>
</body>
</html>
