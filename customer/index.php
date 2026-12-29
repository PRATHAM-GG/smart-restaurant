<?php
session_start();
require_once '../db/config.php';
require_once '../includes/menu_images.php';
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

// Calculate cart count and total from ALL cart items (not just the filtered/searched view)
$cart_count = 0;
$cart_total_init = 0.0;
if (!empty($_SESSION['cart'])) {
    try {
        $db = getDB();
        $cart_ids = array_values(array_unique(array_map('intval', array_keys($_SESSION['cart']))));
        if (!empty($cart_ids)) {
            $placeholders = implode(',', array_fill(0, count($cart_ids), '?'));
            $stmt = $db->prepare("SELECT id, price FROM menu_items WHERE id IN ($placeholders) AND is_available=1");
            $stmt->execute($cart_ids);
            foreach ($stmt->fetchAll() as $row) {
                $q = intval($_SESSION['cart'][$row['id']] ?? 0);
                if ($q > 0) {
                    $cart_count += $q;
                    $cart_total_init += $q * floatval($row['price']);
                }
            }
        }
    } catch (Exception $e) { $cart_count = 0; $cart_total_init = 0.0; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Menu — Smart Restaurant</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="navbar">
  <a href="welcome.php" class="navbar-brand">
    <div class="logo-icon" aria-hidden="true">✦</div>
    <div>
      <h2>Smart Restaurant</h2>
      <span class="brand-sub">A Tale of Food</span>
    </div>
  </a>
  <div class="navbar-right">
    <a href="order_status.php" class="nav-link hide-mobile">Order Status</a>
    <span class="table-badge">Table <?php echo (int)$table_no; ?></span>
    <a href="cart.php" class="cart-nav-btn" aria-label="View cart">
      <svg class="nav-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      <span class="cart-count" id="navbar-count" style="<?php echo $cart_count > 0 ? '' : 'display:none;'; ?>">
        <?php echo $cart_count; ?>
      </span>
    </a>
  </div>
</header>

<main class="main-container">

  <div class="section-header center">
    <p class="eyebrow center">The Menu</p>
    <h1 style="font-size:clamp(2rem,5vw,3rem);margin-bottom:8px;">Explore the menu, <em>course by course.</em></h1>
    <p>Tap + to add • Cart updates instantly, no reload!</p>
    <div class="divider-line"></div>
  </div>

  <!-- Search -->
  <form method="GET" class="search-wrap" id="searchForm">
    <span class="search-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
    </span>
    <input type="text" name="q" id="searchInput"
           value="<?php echo htmlspecialchars($search); ?>"
           placeholder="Search dishes, drinks..."
           aria-label="Search menu"
           autocomplete="off">
    <?php if ($active_cat !== 'All'): ?>
      <input type="hidden" name="cat" value="<?php echo htmlspecialchars($active_cat); ?>">
    <?php endif; ?>
    <?php if ($search): ?>
      <button type="button" class="search-clear" onclick="clearSearch()" aria-label="Clear search">✕</button>
    <?php endif; ?>
  </form>

  <!-- Category Tabs -->
  <nav class="cat-tabs" aria-label="Menu categories">
    <?php foreach ($categories as $cat): ?>
    <a href="index.php?cat=<?php echo urlencode($cat); ?><?php echo $search ? '&q='.urlencode($search) : ''; ?>"
       class="cat-tab <?php echo $active_cat === $cat ? 'active' : ''; ?>">
      <span class="cat-emoji" aria-hidden="true"><?php echo $cat_emoji[$cat]; ?></span> <?php echo htmlspecialchars($cat); ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <!-- Menu Items -->
  <?php if (empty($items)): ?>
  <div class="card">
    <div class="empty-state">
      <div class="empty-icon" aria-hidden="true">✦</div>
      <h3>No items found</h3>
      <p>Try a different search or category</p>
    </div>
  </div>

  <?php else: foreach ($items as $item):
    $qty = $_SESSION['cart'][$item['id']] ?? 0;
    $img = menu_item_image((int)$item['id']);
  ?>
  <article class="card menu-item-card <?php echo !$item['is_available'] ? 'unavailable' : ''; ?>"
       id="card-<?php echo $item['id']; ?>">
    <div class="item-row">

      <?php if ($img): ?>
      <div class="item-thumb">
        <img class="item-photo" src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" loading="lazy" decoding="async" width="88" height="88">
      </div>
      <?php else: ?>
      <div class="item-thumb item-emoji" aria-hidden="true"><?php echo htmlspecialchars($item['emoji']); ?></div>
      <?php endif; ?>

      <div class="item-info">
        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
        <p class="item-desc"><?php echo htmlspecialchars($item['description']); ?></p>
        <p class="item-price">₹<?php echo number_format($item['price'], 0); ?></p>
        <?php if (!$item['is_available']): ?>
          <span class="out-of-stock-tag">Out of Stock</span>
        <?php endif; ?>
      </div>

      <?php if ($item['is_available']): ?>
      <div class="qty-form" role="group" aria-label="Quantity for <?php echo htmlspecialchars($item['name']); ?>">
        <button class="qty-btn"
                id="btn-remove-<?php echo $item['id']; ?>"
                onclick="updateCart(<?php echo $item['id']; ?>, 'remove')"
                aria-label="Remove one <?php echo htmlspecialchars($item['name']); ?>"
                <?php echo $qty === 0 ? 'disabled' : ''; ?>>−</button>

        <span class="qty-number" id="qty-<?php echo $item['id']; ?>"><?php echo $qty; ?></span>

        <button class="qty-btn"
                id="btn-add-<?php echo $item['id']; ?>"
                onclick="updateCart(<?php echo $item['id']; ?>, 'add')"
                aria-label="Add one <?php echo htmlspecialchars($item['name']); ?>">+</button>
      </div>
      <?php endif; ?>

    </div>
  </article>
  <?php endforeach; endif; ?>

  <div class="cart-float-spacer"></div>

</main>

<!-- Floating Cart Button -->
<a href="cart.php" class="cart-float" id="cart-float">
  <span>View Cart</span>
  <span class="cart-float-count" id="float-count"><?php echo $cart_count; ?></span>
  <span class="cart-float-total" id="float-total">
    <?php echo $cart_count > 0 ? '₹'.number_format($cart_total_init, 0) : ''; ?>
  </span>
</a>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
// ── Initial state from PHP session ───────────────────────────
const cartQtys   = {
  <?php foreach ($items as $it): ?>
  <?php echo $it['id']; ?>: <?php echo $_SESSION['cart'][$it['id']] ?? 0; ?>,
  <?php endforeach; ?>
};
let cartCount = <?php echo (int)$cart_count; ?>;
let cartTotal = <?php echo json_encode(round($cart_total_init, 2)); ?>;

// ── AJAX cart update ─────────────────────────────────────────
function updateCart(itemId, action) {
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
    if (!data.success) { showToast('❌ ' + (data.error || 'Something went wrong')); return; }

    const newQty = data.qty;

    // Update local state from server totals (valid even when the menu is filtered)
    cartQtys[itemId] = newQty;
    cartCount = Number(data.cart_total ?? cartCount);
    cartTotal = Number(data.cart_amount ?? cartTotal);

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
  const count = cartCount;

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
