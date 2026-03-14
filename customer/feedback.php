<?php
session_start();
require_once '../db/config.php';

$order_id   = intval($_GET['order_id'] ?? 0);
$order_code = $_GET['code'] ?? '';
$submitted  = false;
$error      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $rating  = intval($_POST['rating'] ?? 0);
  $comment = trim($_POST['comment'] ?? '');
  $oid     = intval($_POST['order_id'] ?? 0);
  if ($rating < 1 || $rating > 5) { $error = 'Please select a rating.'; }
  else {
    try {
      $db = getDB();
      // Check not already rated
      $exists = $db->prepare("SELECT id FROM feedback WHERE order_id=?");
      $exists->execute([$oid]);
      if ($exists->fetch()) {
        $submitted = true; // Already rated
      } else {
        $stmt = $db->prepare("INSERT INTO feedback (order_id, rating, comment) VALUES (?,?,?)");
        $stmt->execute([$oid, $rating, $comment]);
        $submitted = true;
      }
    } catch (Exception $e) { $error = 'Could not save feedback. Try again.'; }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback — Smart Restaurant</title>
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

  <?php if ($submitted): ?>
  <div class="card status-card">
    <div class="status-icon">🙏</div>
    <h2 class="status-title">Thank You!</h2>
    <p style="font-size:14px;color:#8c6b50;margin:8px 0 20px;">Your feedback helps us improve.</p>
    <a href="reset.php" style="text-decoration:none;"><button class="btn-gold" style="max-width:240px;margin:0 auto;">Start New Order 🍽</button></a>
  </div>

  <?php else: ?>

  <div class="section-header">
    <h3>How was your experience?</h3>
    <p>Your feedback means a lot to us</p>
    <div class="divider-line"></div>
  </div>

  <?php if($error): ?>
  <div style="background:#fee2e2;color:#dc2626;border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:14px;">⚠ <?php echo $error; ?></div>
  <?php endif; ?>

  <div class="card">
    <form method="POST">
      <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">

      <p style="text-align:center;font-size:14px;color:#8c6b50;margin-bottom:16px;">Tap a star to rate your meal</p>

      <div class="star-group" id="starGroup">
        <?php for($i=1;$i<=5;$i++): ?>
        <span class="star" data-val="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)">⭐</span>
        <?php endfor; ?>
      </div>
      <input type="hidden" name="rating" id="ratingInput" value="0">

      <p style="text-align:center;font-size:13px;color:#c8922a;font-weight:600;margin:8px 0;" id="ratingLabel">Tap a star</p>

      <div class="input-group" style="margin-top:16px;">
        <label>Comments (optional)</label>
        <textarea name="comment" placeholder="Tell us about your experience..."></textarea>
      </div>

      <button type="submit" class="btn-gold">Submit Feedback ⭐</button>
    </form>
  </div>

  <a href="order_status.php?code=<?php echo urlencode($order_code); ?>" style="text-decoration:none;">
    <button class="btn-outline">← Back to Order</button>
  </a>

  <?php endif; ?>

</div>

<script>
const labels = {1:'😞 Poor',2:'😐 Fair',3:'🙂 Good',4:'😊 Great',5:'🤩 Excellent!'};
function setRating(val) {
  document.getElementById('ratingInput').value = val;
  document.getElementById('ratingLabel').textContent = labels[val] || '';
  document.querySelectorAll('.star').forEach((s,i) => {
    s.classList.toggle('active', i < val);
    s.style.filter = i < val ? 'none' : 'grayscale(1) opacity(0.4)';
    s.style.transform = i < val ? 'scale(1.15)' : 'scale(1)';
  });
}
</script>
</body>
</html>
