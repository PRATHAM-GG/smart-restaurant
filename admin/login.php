<?php
session_start();
if (isset($_SESSION['admin'])) { header("Location: dashboard.php"); exit(); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = $_POST['username'] ?? '';
  $pass = $_POST['password'] ?? '';
  // Simple check — password is 'admin123' (hashed in DB, here we check plain for demo)
  if ($user === 'admin' && $pass === 'admin123') {
    $_SESSION['admin'] = true;
    header("Location: dashboard.php"); exit();
  } else { $error = 'Invalid username or password.'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-header">
      <div class="login-icon">🔐</div>
      <h1>Admin Panel</h1>
      <p>Smart Restaurant Management System</p>
    </div>
    <?php if($error): ?><div class="error-msg">⚠ <?php echo $error; ?></div><?php endif; ?>
    <form method="POST">
      <div class="field"><label>Username</label><input type="text" name="username" placeholder="admin" required autofocus></div>
      <div class="field"><label>Password</label><input type="password" name="password" placeholder="••••••••" required></div>
      <button type="submit" class="login-btn">Login to Dashboard →</button>
    </form>
    <p style="text-align:center;font-size:11px;color:#3f4a65;margin-top:18px;">Default: admin / admin123</p>
  </div>
</div>
</body>
</html>
