<?php
session_start();
if(!isset($_SESSION['admin'])){ header("Location: login.php"); exit(); }
require_once '../db/config.php';

try {
  $db = getDB();
  $feedbacks = $db->query("
    SELECT f.*, o.order_code, o.cust_name, o.table_no, o.created_at as order_date
    FROM feedback f JOIN orders o ON o.id = f.order_id
    ORDER BY f.created_at DESC LIMIT 100")->fetchAll();
  $avg = $db->query("SELECT ROUND(AVG(rating),1) FROM feedback")->fetchColumn();
  $total = $db->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
  $dist  = $db->query("SELECT rating, COUNT(*) as cnt FROM feedback GROUP BY rating ORDER BY rating DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch(Exception $e) { $feedbacks=[]; $avg=0; $total=0; $dist=[]; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Feedback — Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon" aria-hidden="true">✦</div><div><h2>Smart Rest.</h2><span>Admin Panel</span></div></div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon" aria-hidden="true">📊</span> Dashboard</a>
    <a href="menu_manager.php" class="nav-item"><span class="nav-icon" aria-hidden="true">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item active"><span class="nav-icon" aria-hidden="true">⭐</span> Feedback</a>
  </div>
  <div class="sidebar-footer"><a href="logout.php">🚪 Logout</a></div>
</aside>

<div class="main">
  <div class="topbar"><h1>Customer Feedback</h1></div>
  <div class="content">

    <!-- Summary -->
    <div class="stats-grid feedback-summary">
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Avg Rating</span><div class="stat-icon tone-gold" aria-hidden="true">⭐</div></div>
        <div class="stat-value"><?php echo $avg ?: '—'; ?></div>
        <div class="stat-sub">out of 5.0</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Total Reviews</span><div class="stat-icon tone-blue" aria-hidden="true">💬</div></div>
        <div class="stat-value"><?php echo $total; ?></div>
        <div class="stat-sub">from customers</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">5-Star Reviews</span><div class="stat-icon tone-green" aria-hidden="true">🏆</div></div>
        <div class="stat-value tone-green"><?php echo $dist[5]??0; ?></div>
        <div class="stat-sub">excellent ratings</div>
      </div>
    </div>

    <!-- Feedback Table -->
    <div class="section-title"><div><h2>All Reviews</h2><p><?php echo $total; ?> total</p></div></div>

    <div class="table-wrap">
      <table class="order-table feedback-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Table</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
        <tbody>
          <?php if(empty($feedbacks)): ?>
          <tr class="empty-row"><td colspan="6"><span class="empty-icon" aria-hidden="true">✦</span>No feedback yet.</td></tr>
          <?php else: foreach($feedbacks as $f): ?>
          <tr>
            <td><span class="order-id"><?php echo htmlspecialchars($f['order_code']); ?></span></td>
            <td><div class="customer-name"><?php echo htmlspecialchars($f['cust_name']); ?></div></td>
            <td><span class="table-num"><?php echo (int)$f['table_no']; ?></span></td>
            <td>
              <div class="stars-display" aria-label="<?php echo (int)$f['rating']; ?> out of 5 stars"><?php echo str_repeat('⭐',(int)$f['rating']); echo str_repeat('☆',5-(int)$f['rating']); ?></div>
              <div class="feedback-rating-num"><?php echo (int)$f['rating']; ?>/5</div>
            </td>
            <td class="feedback-comment"><?php echo $f['comment']?htmlspecialchars($f['comment']):'<em>No comment</em>'; ?></td>
            <td class="feedback-date"><?php echo date('d M Y',strtotime($f['created_at'])); ?></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</div>
</body>
</html>
