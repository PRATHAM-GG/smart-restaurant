<?php
session_start();
if(!isset($_SESSION['admin'])){ header("Location: login.php"); exit(); }
require_once '../db/config.php';
require_once '../includes/menu_images.php';

$msg = ''; $error = '';
$categories_allowed = ['Starters','Main Course','Drinks','Desserts'];

try { $db = getDB(); } catch(Exception $e){ die("DB Error: ".$e->getMessage()); }

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // Toggle availability
  if ($action === 'toggle') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
      $db->prepare("UPDATE menu_items SET is_available = NOT is_available WHERE id=?")->execute([$id]);
    }
    header("Location: menu_manager.php"); exit();
  }

  // Delete item
  if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) { header("Location: menu_manager.php"); exit(); }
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
    if ($emoji === '') $emoji = '🍽';
    if (!$name || mb_strlen($name) > 100) { $error = 'Name is required (max 100 characters).'; }
    elseif ($price <= 0 || !is_finite($price) || $price > 99999999.99) { $error = 'Enter a valid price.'; }
    elseif (mb_strlen($desc) > 255) { $error = 'Description is too long (max 255 characters).'; }
    elseif (!in_array($cat, $categories_allowed, true)) { $error = 'Invalid category.'; }
    elseif (mb_strlen($emoji) > 10) { $error = 'Emoji is too long (max 10 characters).'; }
    else {
      try {
        $db->prepare("INSERT INTO menu_items (name,description,price,category,emoji) VALUES (?,?,?,?,?)")->execute([$name,$desc,$price,$cat,$emoji]);
        header("Location: menu_manager.php?msg=Item+added!"); exit();
      } catch (Exception $e) { $error = 'Could not add item. Please check the details and try again.'; }
    }
  }

  // Edit item
  if ($action === 'edit') {
    $id    = intval($_POST['id'] ?? 0);
    $name  = trim($_POST['name']??'');
    $desc  = trim($_POST['desc']??'');
    $price = floatval($_POST['price']??0);
    $cat   = $_POST['category']??'Main Course';
    $emoji = trim($_POST['emoji']??'🍽');
    if ($emoji === '') $emoji = '🍽';
    if ($id <= 0) { $error = 'Invalid item.'; }
    elseif (!$name || mb_strlen($name) > 100) { $error = 'Name is required (max 100 characters).'; }
    elseif ($price <= 0 || !is_finite($price) || $price > 99999999.99) { $error = 'Enter a valid price.'; }
    elseif (mb_strlen($desc) > 255) { $error = 'Description is too long (max 255 characters).'; }
    elseif (!in_array($cat, $categories_allowed, true)) { $error = 'Invalid category.'; }
    elseif (mb_strlen($emoji) > 10) { $error = 'Emoji is too long (max 10 characters).'; }
    else {
      try {
        $db->prepare("UPDATE menu_items SET name=?,description=?,price=?,category=?,emoji=? WHERE id=?")->execute([$name,$desc,$price,$cat,$emoji,$id]);
        header("Location: menu_manager.php?msg=Item+updated!"); exit();
      } catch (Exception $e) { $error = 'Could not update item. Please check the details and try again.'; }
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
  <meta name="theme-color" content="#0A1230">
  <title>Menu Manager — Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand"><div class="brand-icon" aria-hidden="true">✦</div><div><h2>Smart Rest.</h2><span>Admin Panel</span></div></div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon" aria-hidden="true">📊</span> Dashboard</a>
    <a href="menu_manager.php" class="nav-item active"><span class="nav-icon" aria-hidden="true">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item"><span class="nav-icon" aria-hidden="true">⭐</span> Feedback</a>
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

    <?php if($msg): ?><div class="alert alert-success" role="status">✅ <?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-error" role="alert">❌ <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- Category Filter -->
    <div class="filter-bar" style="margin-bottom:20px;">
      <?php foreach($categories as $cat): ?>
      <a href="menu_manager.php?cat=<?php echo urlencode($cat); ?>" class="filter-btn <?php echo $active_cat===$cat?'active':''; ?>"><?php echo $cat; ?></a>
      <?php endforeach; ?>
    </div>

    <div class="section-title">
      <div><h2>Menu Items</h2><p><?php echo count($items); ?> items</p></div>
    </div>

    <!-- Menu Grid -->
    <div class="menu-grid">
      <?php foreach($items as $item): $img = menu_item_image((int)$item['id']); ?>
      <div class="menu-card <?php echo $item['is_available']?'':'unavailable'; ?>">
        <div class="menu-card-top">
          <?php if ($img): ?>
          <div class="menu-thumb"><img src="<?php echo htmlspecialchars($img); ?>" alt="" loading="lazy" decoding="async" width="64" height="64"></div>
          <?php else: ?>
          <div class="menu-emoji-box" aria-hidden="true"><?php echo htmlspecialchars($item['emoji']); ?></div>
          <?php endif; ?>
          <div style="flex:1;min-width:0;">
            <div class="menu-card-name"><?php echo htmlspecialchars($item['name']); ?></div>
            <div class="menu-card-cat"><?php echo htmlspecialchars($item['category']); ?></div>
            <div class="menu-card-price">₹<?php echo number_format($item['price'],0); ?></div>
          </div>
        </div>
        <p class="menu-card-desc"><?php echo htmlspecialchars($item['description']); ?></p>
        <div class="menu-card-footer">
          <!-- Availability Toggle -->
          <form method="POST" class="inline-form">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
            <button type="submit" class="avail-toggle" aria-label="Toggle availability for <?php echo htmlspecialchars($item['name']); ?>">
              <div class="toggle-switch <?php echo $item['is_available']?'on':''; ?>"></div>
              <span class="toggle-label"><?php echo $item['is_available']?'Available':'Out of Stock'; ?></span>
            </button>
          </form>
          <div class="menu-card-actions">
            <button class="btn btn-ghost btn-icon" onclick='openEdit(<?php echo htmlspecialchars(json_encode($item), ENT_QUOTES, 'UTF-8'); ?>)' aria-label="Edit <?php echo htmlspecialchars($item['name']); ?>" title="Edit">✏</button>
            <form method="POST" class="inline-form" onsubmit="return confirm('Delete this item?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
              <button type="submit" class="btn btn-danger btn-icon" aria-label="Delete <?php echo htmlspecialchars($item['name']); ?>" title="Delete">🗑</button>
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
<div class="modal-overlay" id="add-modal" role="dialog" aria-modal="true" aria-labelledby="add-modal-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="add-modal-title">Add New Menu Item</h3>
      <button class="btn btn-ghost modal-close" onclick="document.getElementById('add-modal').classList.remove('open')" aria-label="Close">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label for="add-emoji">Emoji</label><input type="text" id="add-emoji" name="emoji" placeholder="🍕" maxlength="5" value="🍽"></div>
      <div class="form-group"><label for="add-name">Item Name *</label><input type="text" id="add-name" name="name" placeholder="e.g. Margherita Pizza" required></div>
      <div class="form-group"><label for="add-desc">Description</label><textarea id="add-desc" name="desc" placeholder="Short description..."></textarea></div>
      <div class="form-grid-2">
        <div class="form-group"><label for="add-price">Price (₹) *</label><input type="number" id="add-price" name="price" placeholder="0" min="1" required></div>
        <div class="form-group"><label for="add-cat">Category</label>
          <select id="add-cat" name="category">
            <option>Starters</option><option selected>Main Course</option><option>Drinks</option><option>Desserts</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('add-modal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Item</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Item Modal -->
<div class="modal-overlay" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="edit-modal-title">Edit Menu Item</h3>
      <button class="btn btn-ghost modal-close" onclick="document.getElementById('edit-modal').classList.remove('open')" aria-label="Close">✕</button>
    </div>
    <form method="POST" id="edit-form">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="form-group"><label for="edit-emoji">Emoji</label><input type="text" id="edit-emoji" name="emoji" maxlength="5"></div>
      <div class="form-group"><label for="edit-name">Item Name *</label><input type="text" id="edit-name" name="name" required></div>
      <div class="form-group"><label for="edit-desc">Description</label><textarea id="edit-desc" name="desc"></textarea></div>
      <div class="form-grid-2">
        <div class="form-group"><label for="edit-price">Price (₹) *</label><input type="number" id="edit-price" name="price" min="1" required></div>
        <div class="form-group"><label for="edit-cat">Category</label>
          <select id="edit-cat" name="category">
            <option>Starters</option><option>Main Course</option><option>Drinks</option><option>Desserts</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('edit-modal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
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
