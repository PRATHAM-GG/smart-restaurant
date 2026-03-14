<?php
session_start();
// if(!isset($_SESSION['admin'])){ header("Location: login.php"); exit(); }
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
  <title>Feedback — Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon">🍽</div><div><h2>Smart Rest.</h2><span>Admin Panel</span></div></div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="menu_manager.php" class="nav-item"><span class="nav-icon">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item active"><span class="nav-icon">⭐</span> Feedback</a>
  </div>
  <div class="sidebar-footer"><a href="logout.php">🚪 Logout</a></div>
</aside>

<div class="main">
  <div class="topbar"><h1>Customer Feedback</h1></div>
  <div class="content">

    <!-- Summary -->
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Avg Rating</span><div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b;">⭐</div></div>
        <div class="stat-value" style="color:#f59e0b;"><?php echo $avg ?: '—'; ?></div>
        <div class="stat-sub">out of 5.0</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Total Reviews</span><div class="stat-icon" style="background:var(--blue-dim);color:var(--blue);">💬</div></div>
        <div class="stat-value"><?php echo $total; ?></div>
        <div class="stat-sub">from customers</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">5-Star Reviews</span><div class="stat-icon" style="background:var(--green-dim);color:var(--green);">🏆</div></div>
        <div class="stat-value" style="color:var(--green);"><?php echo $dist[5]??0; ?></div>
        <div class="stat-sub">excellent ratings</div>
      </div>
    </div>

    <!-- Feedback Table -->
    <div class="section-title"><div><h2>All Reviews</h2><p><?php echo $total; ?> total</p></div></div>

    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Table</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
        <tbody>
          <?php if(empty($feedbacks)): ?>
          <tr class="empty-row"><td colspan="6"><span class="empty-icon">💬</span>No feedback yet.</td></tr>
          <?php else: foreach($feedbacks as $f): ?>
          <tr>
            <td><span class="order-id"><?php echo $f['order_code']; ?></span></td>
            <td><div class="customer-name"><?php echo htmlspecialchars($f['cust_name']); ?></div></td>
            <td><span class="table-num"><?php echo $f['table_no']; ?></span></td>
            <td>
              <div class="stars-display"><?php echo str_repeat('⭐',$f['rating']); echo str_repeat('☆',5-$f['rating']); ?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?php echo $f['rating']; ?>/5</div>
            </td>
            <td style="max-width:200px;font-size:13px;color:var(--text-muted);"><?php echo $f['comment']?htmlspecialchars($f['comment']):'<em>No comment</em>'; ?></td>
            <td style="font-size:12px;color:var(--text-muted);"><?php echo date('d M Y',strtotime($f['created_at'])); ?></td>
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
