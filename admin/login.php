<?php
session_start();
if (isset($_SESSION['admin'])) { header("Location: dashboard.php"); exit(); }
require_once '../db/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';
  try {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password FROM admin_users WHERE username = ? LIMIT 1");
    $stmt->execute([$user]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($pass, $admin['password'])) {
      session_regenerate_id(true);
      $_SESSION['admin'] = true;
      $_SESSION['admin_id'] = (int)$admin['id'];
      $_SESSION['admin_username'] = $admin['username'];
      header("Location: dashboard.php"); exit();
    } else { $error = 'Invalid username or password.'; }
  } catch (Exception $e) {
    $error = 'Login is temporarily unavailable. Please try again.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Admin Login — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-header">
      <div class="login-icon" aria-hidden="true">✦</div>
      <p class="login-eyebrow">Kitchen Access</p>
      <h1>Admin Panel</h1>
      <p>Smart Restaurant Management System</p>
    </div>
    <?php if($error): ?><div class="error-msg" role="alert">⚠ <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="POST">
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="admin" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button type="submit" class="login-btn">Login to Dashboard →</button>
    </form>
    <p class="login-hint">Default: admin / admin123</p>
  </div>
</div>
</body>
</html>
