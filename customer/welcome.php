<?php session_start(); $table_no = 1; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Smart Restaurant — A Tale of Food</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="welcome-top">
  <span class="eyebrow">A Tale of Food</span>
  <span class="table-badge">Table <?php echo (int)$table_no; ?></span>
</div>
<main class="welcome-screen">
  <div class="welcome-logo" aria-hidden="true">✦</div>
  <p class="eyebrow center">Modern Indian Dining</p>
  <h1>Smart <em>Restaurant</em></h1>
  <p class="subtitle">Fresh ingredients, bold flavors — order right from your table.</p>

  <div class="welcome-card">
    <p class="wc-label">Your Table</p>
    <div class="wc-row">
      <div class="wc-num"><?php echo (int)$table_no; ?></div>
      <div>
        <p class="wc-title">Table No. <?php echo (int)$table_no; ?></p>
        <p class="wc-sub">Tap below to start ordering</p>
      </div>
    </div>
  </div>

  <div class="welcome-actions">
    <a class="btn btn-gold" href="index.php">Start Ordering</a>
    <a class="btn btn-outline" href="order_history.php">View Past Orders</a>
  </div>

  <p class="welcome-footnote">Need help? Ask our staff anytime.</p>
</main>
</body>
</html>
