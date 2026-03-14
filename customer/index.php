<?php
session_start();
require_once '../db/config.php';
$table_no = 1;
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$active_cat = $_GET['cat'] ?? 'All';
$search     = trim($_GET['q'] ?? '');
$categories = ['All','Starters','Main Course','Drinks','Desserts'];
$cat_emoji  = ['All'=>'🗂','Starters'=>'🥗','Main Course'=>'🍛','Drinks'=>'🥤','Desserts'=>'🍰'];

try {
    $db = getDB();
    $sql = "SELECT * FROM menu_items WHERE 1=1";
    $params = [];
    if ($active_cat !== 'All') { $sql .= " AND category=?"; $params[] = $active_cat; }
    if ($search) { $sql .= " AND (name LIKE ? OR description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    $sql .= " ORDER BY FIELD(category,'Starters','Main Course','Drinks','Desserts'), name";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
} catch (Exception $e) { $items = []; }

$cart_count = array_sum($_SESSION['cart']);

// Calculate current cart total for JS init
$cart_total_init = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($items as $it) {
        $q = $_SESSION['cart'][$it['id']] ?? 0;
        $cart_total_init += $q * $it['price'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .qty-btn { transition: transform 0.12s ease, background 0.2s ease; }
    .qty-btn.pop { transform: scale(1.35) !important; }
    .qty-number { transition: transform 0.15s ease, color 0.15s ease; display:inline-block; }
    .qty-number.bump { transform: scale(1.4); color: var(--gold); }
    .qty-btn.loading { opacity: 0.45; pointer-events: none; }

    /* Floating cart button */
    .cart-float {
      position: fixed; bottom: 24px; left: 50%;
      transform: translateX(-50%) translateY(120px);
      background: linear-gradient(135deg, #2c1a0e, #5c3d20);
      color: white; padding: 14px 28px; border-radius: 50px;
      font-size: 15px; font-weight: 600;
      display: flex; align-items: center; gap: 12px;
      box-shadow: 0 8px 32px rgba(44,26,14,0.4);
      transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease;
      opacity: 0; z-index: 200; cursor: pointer;
      text-decoration: none; white-space: nowrap;
    }
    .cart-float.visible { transform: translateX(-50%) translateY(0); opacity: 1; }
    .cart-float-count {
      background: var(--gold); color: white;
      width: 24px; height: 24px; border-radius: 50%;
      font-size: 12px; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
    }
    .cart-float-total { font-size: 13px; opacity: 0.75; }

    .search-clear {
      position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; font-size: 16px;
      color: #a0714f; width: auto; margin: 0; padding: 4px;
    }
    .search-clear:hover { background: none; box-shadow: none; transform: translateY(-50%) scale(1.2); }
  </style>
</head>
<body>

<div class="navbar">
  <div class="navbar-brand">
    <div class="logo-icon">🍽</div>
    <h2>Smart Restaurant</h2>
  </div>
  <div class="navbar-right">
    <span class="table-badge">Table <?php echo $table_no; ?></span>
    <a href="cart.php" class="cart-nav-btn">
      🛒
      <span class="cart-count" id="navbar-count" style="<?php echo $cart_count > 0 ? '' : 'display:none;'; ?>">
        <?php echo $cart_count; ?>
      </span>
    </a>
  </div>
</div>

<div class="main-container">

  <div class="section-header">
    <h3>Our Menu</h3>
    <p>Tap + to add • Cart updates instantly, no reload!</p>
    <div class="divider-line"></div>
  </div>

  <!-- Search -->
  <form method="GET" class="search-wrap" id="searchForm">
    <span class="search-icon">🔍</span>
    <input type="text" name="q" id="searchInput"
           value="<?php echo htmlspecialchars($search); ?>"
           placeholder="Search pizza, burger, drinks..."
           autocomplete="off">
    <?php if ($active_cat !== 'All'): ?>
      <input type="hidden" name="cat" value="<?php echo htmlspecialchars($active_cat); ?>">
    <?php endif; ?>
    <?php if ($search): ?>
      <button type="button" class="search-clear" onclick="clearSearch()">✕</button>
    <?php endif; ?>
  </form>

  <!-- Category Tabs -->
  <div class="cat-tabs">
    <?php foreach ($categories as $cat): ?>
    <a href="index.php?cat=<?php echo urlencode($cat); ?><?php echo $search ? '&q='.urlencode($search) : ''; ?>"
       style="text-decoration:none;">
      <button class="cat-tab <?php echo $active_cat === $cat ? 'active' : ''; ?>">
        <?php echo $cat_emoji[$cat]; ?> <?php echo $cat; ?>
      </button>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Menu Items -->
  <?php if (empty($items)): ?>
  <div class="card">
    <div class="empty-state">
      <div class="empty-icon">🔍</div>
      <h3>No items found</h3>
      <p>Try a different search or category</p>
    </div>
  </div>

  <?php else: foreach ($items as $item):
    $qty = $_SESSION['cart'][$item['id']] ?? 0;
  ?>
  <div class="card <?php echo !$item['is_available'] ? 'unavailable' : ''; ?>"
       id="card-<?php echo $item['id']; ?>">
    <div class="item-row">

      <div class="item-emoji" style="<?php echo !$item['is_available'] ? 'filter:grayscale(1);' : ''; ?>">
        <?php echo $item['emoji']; ?>
      </div>

      <div class="item-info">
        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
        <p class="item-desc"><?php echo htmlspecialchars($item['description']); ?></p>
        <p class="item-price">₹<?php echo number_format($item['price'], 0); ?></p>
        <?php if (!$item['is_available']): ?>
          <span class="out-of-stock-tag">Out of Stock</span>
        <?php endif; ?>
      </div>

      <?php if ($item['is_available']): ?>
      <div class="qty-form">
        <button class="qty-btn"
                id="btn-remove-<?php echo $item['id']; ?>"
                onclick="updateCart(<?php echo $item['id']; ?>, 'remove', <?php echo $item['price']; ?>)"
                <?php echo $qty === 0 ? 'disabled' : ''; ?>>−</button>

        <span class="qty-number" id="qty-<?php echo $item['id']; ?>"><?php echo $qty; ?></span>

        <button class="qty-btn"
                id="btn-add-<?php echo $item['id']; ?>"
                onclick="updateCart(<?php echo $item['id']; ?>, 'add', <?php echo $item['price']; ?>)">+</button>
      </div>
      <?php endif; ?>

    </div>
  </div>
  <?php endforeach; endif; ?>

  <div style="height:90px;"></div>

</div>

<!-- Floating Cart Button -->
<a href="cart.php" class="cart-float" id="cart-float">
  <span>🛒 View Cart</span>
  <span class="cart-float-count" id="float-count"><?php echo $cart_count; ?></span>
  <span class="cart-float-total" id="float-total">
    <?php echo $cart_count > 0 ? '₹'.number_format($cart_total_init, 0) : ''; ?>
  </span>
</a>

<div class="toast" id="toast"></div>

<script>
// ── Initial state from PHP session ───────────────────────────
const cartQtys   = {
  <?php foreach ($items as $it): ?>
  <?php echo $it['id']; ?>: <?php echo $_SESSION['cart'][$it['id']] ?? 0; ?>,
  <?php endforeach; ?>
};
const itemPrices = {
  <?php foreach ($items as $it): ?>
  <?php echo $it['id']; ?>: <?php echo $it['price']; ?>,
  <?php endforeach; ?>
};
let cartTotal = <?php echo $cart_total_init; ?>;

// ── AJAX cart update ─────────────────────────────────────────
function updateCart(itemId, action, price) {
  const addBtn    = document.getElementById('btn-add-'    + itemId);
  const removeBtn = document.getElementById('btn-remove-' + itemId);
  const qtyEl     = document.getElementById('qty-'        + itemId);

  // Disable both buttons during request to prevent double tap
  addBtn.classList.add('loading');
  removeBtn.classList.add('loading');

  fetch('../api/cart.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/json' },
    body:    JSON.stringify({ action: action, item_id: itemId })
  })
  .then(r => r.json())
  .then(data => {
    if (!data.success) { showToast('❌ Something went wrong'); return; }

    const newQty = data.qty;

    // Update local state
    cartQtys[itemId] = newQty;
    if (action === 'add')    cartTotal += price;
    else if (action === 'remove') cartTotal = Math.max(0, cartTotal - price);

    // ── Animate qty number
    qtyEl.textContent = newQty;
    qtyEl.classList.add('bump');
    setTimeout(() => qtyEl.classList.remove('bump'), 200);

    // ── Animate tapped button
    const tapped = action === 'add' ? addBtn : removeBtn;
    tapped.classList.add('pop');
    setTimeout(() => tapped.classList.remove('pop'), 150);

    // ── Enable/disable remove button
    removeBtn.disabled = newQty === 0;

    // ── Update all UI counters
    refreshUI();

    // ── Toast on first add only
    if (action === 'add' && newQty === 1) {
      const nameEl = document.querySelector('#card-' + itemId + ' h3');
      if (nameEl) showToast('✓ ' + nameEl.textContent + ' added!');
    }
  })
  .catch(() => showToast('❌ Network error. Try again.'))
  .finally(() => {
    addBtn.classList.remove('loading');
    removeBtn.classList.remove('loading');
  });
}

// ── Refresh navbar badge + floating button ───────────────────
function refreshUI() {
  const count = Object.values(cartQtys).reduce((a, b) => a + b, 0);

  // Navbar badge
  const badge = document.getElementById('navbar-count');
  badge.textContent  = count;
  badge.style.display = count > 0 ? 'flex' : 'none';

  // Floating button
  const floatBtn   = document.getElementById('cart-float');
  const floatCount = document.getElementById('float-count');
  const floatTotal = document.getElementById('float-total');

  floatCount.textContent = count;
  floatTotal.textContent = count > 0 ? '₹' + Math.round(cartTotal).toLocaleString('en-IN') : '';

  if (count > 0) floatBtn.classList.add('visible');
  else           floatBtn.classList.remove('visible');
}

// ── Toast ────────────────────────────────────────────────────
function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 1800);
}

// ── Search: auto submit after user stops typing (500ms) ──────
let searchTimer;
document.getElementById('searchInput').addEventListener('input', function () {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => document.getElementById('searchForm').submit(), 500);
});

function clearSearch() {
  document.getElementById('searchInput').value = '';
  document.getElementById('searchForm').submit();
}

// ── Init on page load ────────────────────────────────────────
refreshUI();
</script>

</body>
</html>
