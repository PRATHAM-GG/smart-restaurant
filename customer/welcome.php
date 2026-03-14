<?php session_start(); $table_no = 1; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="welcome-screen">
  <div class="welcome-logo">🍽</div>
  <h1>Smart Restaurant</h1>
  <p class="subtitle">Fresh ingredients, bold flavors — order right from your table.</p>

  <div style="background:white;border-radius:16px;padding:18px 20px;border:1px solid #e8d5be;width:100%;max-width:300px;margin-bottom:24px;text-align:left;">
    <p style="font-size:11px;font-weight:600;color:#8c6b50;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:10px;">🪑 Your Table</p>
    <div style="display:flex;align-items:center;gap:10px;">
      <div style="background:linear-gradient(135deg,#c8922a,#e8b84b);color:white;width:50px;height:50px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;font-family:'Playfair Display',serif;flex-shrink:0;"><?php echo $table_no; ?></div>
      <div>
        <p style="font-weight:600;color:#2c1a0e;font-size:16px;">Table No. <?php echo $table_no; ?></p>
        <p style="font-size:12px;color:#8c6b50;">Tap below to start ordering</p>
      </div>
    </div>
  </div>

  <button onclick="window.location.href='index.php'" style="max-width:300px;background:linear-gradient(135deg,#c8922a,#e8b84b);box-shadow:0 8px 28px rgba(200,146,42,0.45);">🚀 Start Ordering</button>

  <a href="order_history.php" style="text-decoration:none;margin-top:14px;">
    <button style="max-width:300px;background:transparent;border:2px solid #e8d5be;color:#8c6b50;box-shadow:none;">📋 View Past Orders</button>
  </a>

  <p style="font-size:12px;color:#a0714f;margin-top:16px;">Need help? Ask our staff anytime.</p>
</div>
</body>
</html>
