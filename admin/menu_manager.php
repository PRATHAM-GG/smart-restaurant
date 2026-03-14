<?php
session_start();
// if(!isset($_SESSION['admin'])){ header("Location: login.php"); exit(); }
require_once '../db/config.php';

$msg = ''; $error = '';

try { $db = getDB(); } catch(Exception $e){ die("DB Error: ".$e->getMessage()); }

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // Toggle availability
  if ($action === 'toggle') {
    $id = intval($_POST['id']);
    $db->prepare("UPDATE menu_items SET is_available = NOT is_available WHERE id=?")->execute([$id]);
    header("Location: menu_manager.php"); exit();
  }

  // Delete item
  if ($action === 'delete') {
    $id = intval($_POST['id']);
    try { $db->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]); $msg = 'Item deleted.'; }
    catch(Exception $e){ $error = 'Cannot delete — item has existing orders.'; }
    header("Location: menu_manager.php?msg=".urlencode($msg)."&err=".urlencode($error)); exit();
  }

  // Add new item
  if ($action === 'add') {
    $name  = trim($_POST['name']??'');
    $desc  = trim($_POST['desc']??'');
    $price = floatval($_POST['price']??0);
    $cat   = $_POST['category']??'Main Course';
    $emoji = trim($_POST['emoji']??'🍽');
    if (!$name || $price <= 0) { $error = 'Name and price are required.'; }
    else {
      $db->prepare("INSERT INTO menu_items (name,description,price,category,emoji) VALUES (?,?,?,?,?)")->execute([$name,$desc,$price,$cat,$emoji]);
      header("Location: menu_manager.php?msg=Item+added!"); exit();
    }
  }

  // Edit item
  if ($action === 'edit') {
    $id    = intval($_POST['id']);
    $name  = trim($_POST['name']??'');
    $desc  = trim($_POST['desc']??'');
    $price = floatval($_POST['price']??0);
    $cat   = $_POST['category']??'Main Course';
    $emoji = trim($_POST['emoji']??'🍽');
    if (!$name || $price <= 0) { $error = 'Name and price are required.'; }
    else {
      $db->prepare("UPDATE menu_items SET name=?,description=?,price=?,category=?,emoji=? WHERE id=?")->execute([$name,$desc,$price,$cat,$emoji,$id]);
      header("Location: menu_manager.php?msg=Item+updated!"); exit();
    }
  }
}

$msg   = $_GET['msg'] ?? $msg;
$error = $_GET['err'] ?? $error;

$active_cat = $_GET['cat'] ?? 'All';
$categories = ['All','Starters','Main Course','Drinks','Desserts'];

$sql = "SELECT * FROM menu_items";
$params = [];
if ($active_cat !== 'All') { $sql .= " WHERE category=?"; $params[] = $active_cat; }
$sql .= " ORDER BY FIELD(category,'Starters','Main Course','Drinks','Desserts'), name";
$stmt = $db->prepare($sql); $stmt->execute($params);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Manager — Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon">🍽</div><div><h2>Smart Rest.</h2><span>Admin Panel</span></div></div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="menu_manager.php" class="nav-item active"><span class="nav-icon">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item"><span class="nav-icon">⭐</span> Feedback</a>
  </div>
  <div class="sidebar-footer"><a href="logout.php">🚪 Logout</a></div>
</aside>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <h1>Menu Manager</h1>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="document.getElementById('add-modal').classList.add('open')">+ Add New Item</button>
    </div>
  </div>

  <div class="content">

    <?php if($msg): ?><div style="background:var(--green-dim);color:var(--green);border:1px solid rgba(34,197,94,0.2);border-radius:10px;padding:11px 15px;font-size:13px;margin-bottom:16px;">✅ <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if($error): ?><div style="background:var(--red-dim);color:var(--red);border:1px solid rgba(239,68,68,0.2);border-radius:10px;padding:11px 15px;font-size:13px;margin-bottom:16px;">❌ <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- Category Filter -->
    <div class="filter-bar" style="margin-bottom:20px;">
      <?php foreach($categories as $cat): ?>
      <a href="menu_manager.php?cat=<?php echo urlencode($cat); ?>" style="text-decoration:none;">
        <button class="filter-btn <?php echo $active_cat===$cat?'active':''; ?>"><?php echo $cat; ?></button>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="section-title">
      <div><h2>Menu Items</h2><p><?php echo count($items); ?> items</p></div>
    </div>

    <!-- Menu Grid -->
    <div class="menu-grid">
      <?php foreach($items as $item): ?>
      <div class="menu-card <?php echo !$item['is_available']?'':''; ?>">
        <div class="menu-card-top">
          <div class="menu-emoji-box" style="<?php echo !$item['is_available']?'filter:grayscale(1)':''; ?>"><?php echo $item['emoji']; ?></div>
          <div style="flex:1;">
            <div class="menu-card-name" style="<?php echo !$item['is_available']?'color:var(--text-muted)':''; ?>"><?php echo htmlspecialchars($item['name']); ?></div>
            <div class="menu-card-cat"><?php echo $item['category']; ?></div>
            <div class="menu-card-price">₹<?php echo number_format($item['price'],0); ?></div>
          </div>
        </div>
        <p class="menu-card-desc"><?php echo htmlspecialchars($item['description']); ?></p>
        <div class="menu-card-footer">
          <!-- Availability Toggle -->
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
            <button type="submit" class="avail-toggle" style="background:none;border:none;padding:0;width:auto;margin:0;cursor:pointer;">
              <div class="toggle-switch <?php echo $item['is_available']?'on':''; ?>"></div>
              <span class="toggle-label"><?php echo $item['is_available']?'Available':'Out of Stock'; ?></span>
            </button>
          </form>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-ghost" onclick='openEdit(<?php echo htmlspecialchars(json_encode($item)); ?>)'>✏</button>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this item?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
              <button type="submit" class="btn btn-danger">🗑</button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>
</div>

<!-- Add Item Modal -->
<div class="modal-overlay" id="add-modal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <h3>➕ Add New Menu Item</h3>
      <button class="btn btn-ghost" onclick="document.getElementById('add-modal').classList.remove('open')" style="padding:6px 11px;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label>Emoji</label><input type="text" name="emoji" placeholder="🍕" maxlength="5" value="🍽"></div>
      <div class="form-group"><label>Item Name *</label><input type="text" name="name" placeholder="e.g. Margherita Pizza" required></div>
      <div class="form-group"><label>Description</label><textarea name="desc" placeholder="Short description..."></textarea></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group"><label>Price (₹) *</label><input type="number" name="price" placeholder="0" min="1" required></div>
        <div class="form-group"><label>Category</label>
          <select name="category">
            <option>Starters</option><option selected>Main Course</option><option>Drinks</option><option>Desserts</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('add-modal').classList.remove('open')" style="flex:1;justify-content:center;">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center;">Add Item</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Item Modal -->
<div class="modal-overlay" id="edit-modal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <h3>✏ Edit Menu Item</h3>
      <button class="btn btn-ghost" onclick="document.getElementById('edit-modal').classList.remove('open')" style="padding:6px 11px;">✕</button>
    </div>
    <form method="POST" id="edit-form">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="form-group"><label>Emoji</label><input type="text" name="emoji" id="edit-emoji" maxlength="5"></div>
      <div class="form-group"><label>Item Name *</label><input type="text" name="name" id="edit-name" required></div>
      <div class="form-group"><label>Description</label><textarea name="desc" id="edit-desc"></textarea></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group"><label>Price (₹) *</label><input type="number" name="price" id="edit-price" min="1" required></div>
        <div class="form-group"><label>Category</label>
          <select name="category" id="edit-cat">
            <option>Starters</option><option>Main Course</option><option>Drinks</option><option>Desserts</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('edit-modal').classList.remove('open')" style="flex:1;justify-content:center;">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center;">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEdit(item) {
  document.getElementById('edit-id').value    = item.id;
  document.getElementById('edit-name').value  = item.name;
  document.getElementById('edit-desc').value  = item.description;
  document.getElementById('edit-price').value = item.price;
  document.getElementById('edit-emoji').value = item.emoji;
  document.getElementById('edit-cat').value   = item.category;
  document.getElementById('edit-modal').classList.add('open');
}
['add-modal','edit-modal'].forEach(id => {
  document.getElementById(id).addEventListener('click',function(e){if(e.target===this)this.classList.remove('open');});
});
</script>
</body>
</html>
