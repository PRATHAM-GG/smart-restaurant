<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
require_once '../db/config.php';

// Load orders from DB
$filter = $_GET['filter'] ?? 'all';
try {
  $db = getDB();
  $sql = "SELECT o.id, o.order_code, o.table_no, o.cust_name, o.cust_phone, o.total,
          o.status, o.payment_method, o.payment_status, o.created_at,
          GROUP_CONCAT(oi.item_name, ' x', oi.qty SEPARATOR ', ') AS items_str
          FROM orders o
          LEFT JOIN order_items oi ON oi.order_id = o.id";
  $params = [];
  if ($filter !== 'all') { $sql .= " WHERE o.status = ?"; $params[] = ucfirst($filter); }
  $sql .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT 100";
  $stmt = $db->prepare($sql);
  $stmt->execute($params);
  $orders = $stmt->fetchAll();

  // Stats
  $counts = $db->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
  $revenue = $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='Completed'")->fetchColumn();
  $total_orders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
  $pending_cnt = $counts['Pending'] ?? 0;
  $active_cnt = ($counts['Accepted']??0)+($counts['Preparing']??0)+($counts['Ready']??0);
  $db_now = $db->query("SELECT NOW()")->fetchColumn();
} catch (Exception $e) {
  $orders = []; $pending_cnt = 0; $active_cnt = 0; $revenue = 0; $total_orders = 0;
  $db_now = date('Y-m-d H:i:s');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1230">
  <title>Dashboard — Smart Restaurant Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon" aria-hidden="true">✦</div>
    <div><h2>Smart Rest.</h2><span>Admin Panel</span></div>
  </div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item active"><span class="nav-icon" aria-hidden="true">📊</span> Dashboard
      <?php if($pending_cnt>0): ?><span class="nav-badge" id="pending-badge"><?php echo $pending_cnt; ?></span><?php endif; ?>
    </a>
    <a href="menu_manager.php" class="nav-item"><span class="nav-icon" aria-hidden="true">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item"><span class="nav-icon" aria-hidden="true">⭐</span> Feedback</a>
  </div>
  <div class="nav-section" style="margin-top:12px;">
    <div class="nav-label">Filter Orders</div>
    <?php
    $flist = ['all'=>['🗂','All'],'pending'=>['⏳','Pending'],'accepted'=>['✅','Accepted'],'preparing'=>['👨‍🍳','Preparing'],'ready'=>['🔔','Ready'],'completed'=>['✔','Completed'],'cancelled'=>['🚫','Cancelled']];
    foreach($flist as $k=>[$ico,$lbl]):
    ?>
    <a href="dashboard.php?filter=<?php echo $k; ?>" class="nav-item <?php echo $filter===$k?'active':''; ?>"><span class="nav-icon" aria-hidden="true"><?php echo $ico; ?></span><?php echo $lbl; ?></a>
    <?php endforeach; ?>
  </div>
  <div class="sidebar-footer"><a href="logout.php">🚪 Logout</a></div>
</aside>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <h1>Kitchen Dashboard</h1>
    <div class="topbar-right">
      <span class="topbar-badge" id="live-badge">Live</span>
      <span class="time-display" id="clock"></span>
    </div>
  </div>

  <div class="content">

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Total Orders</span><div class="stat-icon tone-blue" aria-hidden="true">📋</div></div>
        <div class="stat-value" id="stat-total"><?php echo $total_orders; ?></div>
        <div class="stat-sub">All time</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Pending</span><div class="stat-icon tone-gold" aria-hidden="true">⏳</div></div>
        <div class="stat-value" id="stat-pending"><?php echo $pending_cnt; ?></div>
        <div class="stat-sub">Need attention</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Active</span><div class="stat-icon tone-orange" aria-hidden="true">👨‍🍳</div></div>
        <div class="stat-value tone-orange" id="stat-active"><?php echo $active_cnt; ?></div>
        <div class="stat-sub">In progress</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Revenue</span><div class="stat-icon tone-green" aria-hidden="true">💰</div></div>
        <div class="stat-value tone-green" id="stat-revenue">₹<?php echo number_format($revenue,0); ?></div>
        <div class="stat-sub">Completed orders</div>
      </div>
    </div>

    <!-- Table Header -->
    <div class="section-title">
      <div><h2>Orders</h2><p id="order-count"><?php echo count($orders); ?> shown</p></div>
      <div>
        <button class="btn btn-ghost" onclick="location.reload()">🔄 Refresh</button>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <?php foreach($flist as $k=>[$ico,$lbl]): ?>
      <a href="dashboard.php?filter=<?php echo $k; ?>" class="filter-btn <?php echo $filter===$k?'active':''; ?>"><?php echo $ico.' '.$lbl; ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Orders Table -->
    <div class="table-wrap">
      <table class="order-table">
        <thead>
          <tr>
            <th>Order ID</th><th>Table</th><th>Customer</th><th>Items</th>
            <th>Total</th><th>Payment</th><th>Confirm Pay</th><th>Status</th><th>Update</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="orders-tbody">
        <?php if(empty($orders)): ?>
          <tr class="empty-row"><td colspan="10"><span class="empty-icon" aria-hidden="true">✦</span>No orders yet.</td></tr>
        <?php else: foreach($orders as $o):
          $s = strtolower($o['status']);
          $isPaid = $o['payment_status'] === 'Paid';
          $canDelete = in_array($o['status'], ['Cancelled', 'Completed'], true);
        ?>
          <tr id="row-<?php echo (int)$o['id']; ?>">
            <td>
              <span class="order-id"><?php echo htmlspecialchars($o['order_code']); ?></span><br>
              <span class="order-time"><?php echo date('h:i A',strtotime($o['created_at'])); ?></span>
            </td>
            <td><span class="table-num"><?php echo (int)$o['table_no']; ?></span></td>
            <td>
              <div class="customer-name"><?php echo htmlspecialchars($o['cust_name']); ?></div>
              <div class="customer-phone">📞 <?php echo htmlspecialchars($o['cust_phone']); ?></div>
            </td>
            <td class="order-items"><?php echo htmlspecialchars($o['items_str']??''); ?></td>
            <td class="order-total">₹<?php echo number_format($o['total'],0); ?></td>
            <td>
              <!-- Payment method + status badge -->
              <span class="pay-badge <?php echo $isPaid ? 'paid' : ''; ?>" id="pay-badge-<?php echo (int)$o['id']; ?>">
                <?php echo htmlspecialchars($o['payment_method']); ?> ·
                <span id="pay-status-text-<?php echo (int)$o['id']; ?>"><?php echo htmlspecialchars($o['payment_status']); ?></span>
              </span>
            </td>
            <!-- Mark as Paid button column -->
            <td id="pay-action-<?php echo (int)$o['id']; ?>">
              <?php if ($isPaid): ?>
                <span class="paid-note">✅ Paid</span>
              <?php else: ?>
                <button class="btn btn-success btn-sm" onclick="markPaid(<?php echo (int)$o['id']; ?>)">💵 Mark Paid</button>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-<?php echo $s; ?>" id="badge-<?php echo (int)$o['id']; ?>"><?php echo htmlspecialchars($o['status']); ?></span></td>
            <td>
              <div class="update-controls">
                <select class="status-select" id="sel-<?php echo (int)$o['id']; ?>" aria-label="Order status">
                  <?php foreach(['Pending','Accepted','Preparing','Ready','Completed','Cancelled'] as $st): ?>
                  <option value="<?php echo $st; ?>" <?php echo $o['status']===$st?'selected':''; ?>><?php echo $st; ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-accent btn-sm" onclick="updateStatus(<?php echo (int)$o['id']; ?>)">Save</button>
              </div>
            </td>
            <td>
              <div class="row-actions">
                <button class="btn btn-ghost btn-icon" onclick="viewOrder(<?php echo (int)$o['id']; ?>)" aria-label="View order" title="View Order">👁</button>
                <button class="btn btn-ghost btn-icon" onclick="printBill(<?php echo (int)$o['id']; ?>)" aria-label="Print bill" title="Print Bill">🖨</button>
                <button class="btn btn-danger btn-icon" id="del-<?php echo (int)$o['id']; ?>" onclick="openDeleteModal(<?php echo (int)$o['id']; ?>)" aria-label="Delete order" title="<?php echo $canDelete ? 'Delete Order' : 'Only cancelled or completed orders can be deleted'; ?>" <?php echo $canDelete ? '' : 'disabled'; ?>>🗑</button>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /layout -->

<!-- Order Detail Modal -->
<div class="modal-overlay" id="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-title">Order Details</h3>
      <button class="btn btn-ghost modal-close" onclick="closeModal()" aria-label="Close">✕</button>
    </div>
    <div id="modal-body"></div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal()">Close</button></div>
  </div>
</div>

<!-- Print Modal -->
<div class="modal-overlay" id="print-modal" role="dialog" aria-modal="true" aria-labelledby="print-modal-title">
  <div class="modal modal-wide">
    <div class="modal-header">
      <h3 id="print-modal-title">Print Bill</h3>
      <button class="btn btn-ghost modal-close" onclick="closePrint()" aria-label="Close">✕</button>
    </div>
    <div id="print-content"></div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closePrint()">Cancel</button>
      <button class="btn btn-primary" onclick="window.print()">🖨 Print</button>
    </div>
  </div>
</div>

<!-- New Order Alert -->
<div class="new-order-alert" id="newAlert" role="status" aria-live="polite">
  <h4>🔔 New Order!</h4>
  <p id="newAlertText">A new order has arrived.</p>
</div>

<!-- Payment Confirmation Modal -->
<div class="modal-overlay" id="pay-modal" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title">
  <div class="modal modal-sm">
    <div class="pay-modal-head">
      <div class="pay-modal-icon" id="pay-modal-icon" aria-hidden="true">💵</div>
      <h3 id="pay-modal-title">Confirm Payment Received</h3>
      <p id="pay-modal-label">Confirm you have collected payment.</p>
    </div>

    <!-- Order Summary -->
    <div class="modal-summary-box">
      <div class="ms-row">
        <span class="ms-label">Customer</span>
        <span class="ms-val" id="pay-modal-name"></span>
      </div>
      <div class="ms-row">
        <span class="ms-label">Method</span>
        <span class="ms-val" id="pay-modal-method"></span>
      </div>
      <div class="ms-row">
        <span class="ms-label">Amount</span>
        <span class="ms-total" id="pay-modal-total"></span>
      </div>
    </div>

    <input type="hidden" id="pay-modal-id">

    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closePayModal()">Cancel</button>
      <button class="btn btn-success" id="pay-confirm-btn" onclick="confirmMarkPaid()">Confirm Payment</button>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="delete-modal" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 id="delete-modal-title">Delete Order?</h3>
      <button class="btn btn-ghost modal-close" onclick="closeDeleteModal()" aria-label="Close">✕</button>
    </div>
    <div class="delete-warning">
      <p>You are about to permanently delete order <strong id="delete-order-code"></strong> for <strong id="delete-order-customer"></strong> (<strong id="delete-order-total"></strong>).</p>
      <p>Its items and any feedback will also be removed. This cannot be undone.</p>
    </div>
    <input type="hidden" id="delete-order-id">
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeDeleteModal()">Cancel</button>
      <button class="btn btn-danger" id="delete-confirm-btn" onclick="confirmDeleteOrder()">Delete Permanently</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
// Clock
function tick(){ document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'}); }
tick(); setInterval(tick,1000);

// Toast
function showToast(msg){ const t=document.getElementById('toast'); t.textContent=msg; t.classList.add('show'); setTimeout(()=>t.classList.remove('show'),2500); }

// Mark as Paid
function markPaid(orderId) {
  const o = ordersData[orderId];
  if (!o) return;
  const method = o.payment_method;
  const custName = o.cust_name;
  const total = o.total;
  // Show confirmation modal
  document.getElementById('pay-modal-name').textContent   = custName;
  document.getElementById('pay-modal-method').textContent = method;
  document.getElementById('pay-modal-total').textContent  = '₹' + parseFloat(total).toLocaleString('en-IN');
  document.getElementById('pay-modal-id').value           = orderId;

  // Set icon + label based on method
  const icon = method === 'UPI' ? '📲' : '💵';
  const label = method === 'UPI'
    ? 'Confirm you have received the UPI payment for this order.'
    : 'Confirm you have collected cash for this order.';
  document.getElementById('pay-modal-icon').textContent  = icon;
  document.getElementById('pay-modal-label').textContent = label;

  document.getElementById('pay-modal').classList.add('open');
}

function confirmMarkPaid() {
  const orderId = parseInt(document.getElementById('pay-modal-id').value, 10);
  const confirmBtn = document.getElementById('pay-confirm-btn');
  confirmBtn.textContent = '⏳ Saving...';
  confirmBtn.disabled = true;

  fetch('../api/update_status.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/json' },
    body:    JSON.stringify({ action: 'mark_paid', order_id: parseInt(orderId) })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (orderStates[orderId]) orderStates[orderId].payStatus = 'Paid';
      if (ordersData[orderId]) ordersData[orderId].payment_status = 'Paid';
      // Update payment badge
      const badge = document.getElementById('pay-badge-' + orderId);
      if (badge) {
        badge.classList.add('paid');
        document.getElementById('pay-status-text-' + orderId).textContent = 'Paid';
      }
      // Replace Mark Paid button with green tick
      const cell = document.getElementById('pay-action-' + orderId);
      if (cell) cell.innerHTML = '<span class="paid-note">✅ Paid</span>';

      closePayModal();
      showToast('✅ Payment confirmed for order!');
    } else {
      showToast('❌ Failed: ' + (data.error || 'Try again'));
      confirmBtn.textContent = 'Confirm Payment';
      confirmBtn.disabled = false;
    }
  })
  .catch(() => {
    showToast('❌ Network error');
    confirmBtn.textContent = 'Confirm Payment';
    confirmBtn.disabled = false;
  });
}

function closePayModal() {
  document.getElementById('pay-modal').classList.remove('open');
  document.getElementById('pay-confirm-btn').textContent = 'Confirm Payment';
  document.getElementById('pay-confirm-btn').disabled = false;
}
document.getElementById('pay-modal').addEventListener('click', function(e) {
  if (e.target === this) closePayModal();
});

// ── Delete Order (only Cancelled or Completed) ───────────────
const DELETABLE_STATUSES = ['Cancelled', 'Completed'];

function updateDeleteButton(orderId, status) {
  const btn = document.getElementById('del-' + orderId);
  if (!btn) return;
  const canDelete = DELETABLE_STATUSES.includes(status);
  btn.disabled = !canDelete;
  btn.title = canDelete ? 'Delete Order' : 'Only cancelled or completed orders can be deleted';
}

function openDeleteModal(orderId) {
  const o = ordersData[orderId];
  if (!o || !DELETABLE_STATUSES.includes(o.status)) return;
  document.getElementById('delete-order-code').textContent     = o.order_code;
  document.getElementById('delete-order-customer').textContent = o.cust_name;
  document.getElementById('delete-order-total').textContent    = '₹' + Number(o.total).toLocaleString('en-IN');
  document.getElementById('delete-order-id').value             = orderId;
  document.getElementById('delete-confirm-btn').textContent    = 'Delete Permanently';
  document.getElementById('delete-confirm-btn').disabled       = false;
  document.getElementById('delete-modal').classList.add('open');
}

function closeDeleteModal() {
  document.getElementById('delete-modal').classList.remove('open');
  document.getElementById('delete-confirm-btn').textContent = 'Delete Permanently';
  document.getElementById('delete-confirm-btn').disabled = false;
}

function confirmDeleteOrder() {
  const orderId = parseInt(document.getElementById('delete-order-id').value, 10);
  if (!orderId) return;
  const confirmBtn = document.getElementById('delete-confirm-btn');
  confirmBtn.textContent = 'Deleting...';
  confirmBtn.disabled = true;

  fetch('../api/update_status.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'delete_order', order_id: orderId })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const row = document.getElementById('row-' + orderId);
      if (row) row.remove();
      delete ordersData[orderId];
      delete orderStates[orderId];
      knownOrderIds.delete(orderId);

      // Keep the shown count in sync
      const countEl = document.getElementById('order-count');
      if (countEl) {
        const shown = Math.max(0, (parseInt(countEl.textContent, 10) || 0) - 1);
        countEl.textContent = shown + ' shown';
      }

      // Show empty state if the table has no rows left
      const tbody = document.getElementById('orders-tbody');
      if (tbody && !tbody.querySelector('tr')) {
        tbody.innerHTML = '<tr class="empty-row"><td colspan="10"><span class="empty-icon" aria-hidden="true">✦</span>No orders yet.</td></tr>';
      }

      closeDeleteModal();
      showToast('Order deleted.');
      pollOrders();
    } else {
      closeDeleteModal();
      showToast('❌ ' + (data.error || 'Failed to delete order'));
    }
  })
  .catch(() => {
    closeDeleteModal();
    showToast('❌ Network error');
  });
}
document.getElementById('delete-modal').addEventListener('click', function(e) {
  if (e.target === this) closeDeleteModal();
});

// Update Status
function updateStatus(orderId) {
  const status = document.getElementById('sel-'+orderId).value;
  fetch('../api/update_status.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({order_id:orderId, status:status})
  })
  .then(r=>r.json())
  .then(data => {
    if(data.success){
      const oid = parseInt(orderId, 10);
      if (orderStates[oid]) orderStates[oid].status = status;
      if (ordersData[oid]) ordersData[oid].status = status;
      const badge = document.getElementById('badge-'+orderId);
      if (badge) {
        const s = status.toLowerCase();
        badge.className = 'badge badge-'+s;
        badge.textContent = status;
      }
      updateDeleteButton(oid, status);
      showToast('✓ Order updated to '+status);
    } else { showToast('❌ ' + (data.error || 'Failed to update')); }
  })
  .catch(()=>showToast('❌ Network error'));
}

// View Modal
function viewOrder(orderId) {
  const o = ordersData[orderId];
  if (!o) return;
  document.getElementById('modal-title').textContent = 'Order '+o.order_code;
  document.getElementById('modal-body').innerHTML = `
    <div class="modal-grid">
      <div><span class="mg-label">Customer</span><strong>${escHtml(o.cust_name)}</strong></div>
      <div><span class="mg-label">Phone</span><strong>${escHtml(o.cust_phone)}</strong></div>
      <div><span class="mg-label">Table</span><strong>Table ${escHtml(o.table_no)}</strong></div>
      <div><span class="mg-label">Time</span><strong>${escHtml(o.created_at)}</strong></div>
      <div><span class="mg-label">Payment</span><strong>${escHtml(o.payment_method)} · ${escHtml(o.payment_status)}</strong></div>
      <div><span class="mg-label">Total</span><strong class="mg-gold">₹${escHtml(o.total)}</strong></div>
    </div>
    <p class="modal-items"><strong>Items:</strong> ${escHtml(o.items_str||'')}</p>`;
  document.getElementById('modal').classList.add('open');
}
function closeModal(){ document.getElementById('modal').classList.remove('open'); }
document.getElementById('modal').addEventListener('click',function(e){if(e.target===this)closeModal();});

// Print Bill
function printBill(orderId) {
  const o = ordersData[orderId];
  if (!o) return;
  document.getElementById('print-content').innerHTML = `
    <div class="print-head">
      <h2>✦ Smart Restaurant</h2>
      <p>Order: ${escHtml(o.order_code)} | Table: ${escHtml(o.table_no)}</p>
      <p>${escHtml(o.cust_name)} | ${escHtml(o.cust_phone)}</p>
    </div>
    <p class="print-items">${escHtml(o.items_str||'')}</p>
    <div class="print-total">
      <span>Total</span><span>₹${escHtml(o.total)}</span>
    </div>
    <p class="print-foot">Payment: ${escHtml(o.payment_method)} | Thank you!</p>`;
  document.getElementById('print-modal').classList.add('open');
}
function closePrint(){ document.getElementById('print-modal').classList.remove('open'); }
document.getElementById('print-modal').addEventListener('click',function(e){if(e.target===this)closePrint();});

// ── Real-time polling — ZERO page reloads ────────────────────
// Poll every 8 seconds — fast enough to feel live, not spammy
const POLL_INTERVAL = 8000;
const activeFilter = <?php echo json_encode($filter); ?>;
const pageLoadedAt = <?php echo json_encode($db_now); ?>;
let lastPoll = null;

// Order data for modals, printing and mark-paid (kept in sync while polling)
const ordersData = <?php echo json_encode(array_column($orders, null, 'id'), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

// Track all order IDs already in the table
let knownOrderIds = new Set([<?php echo implode(',', array_column($orders,'id')); ?>]);

// Track last known status + pay status per order so we only update what changed
const orderStates = {};
<?php foreach($orders as $o): ?>
orderStates[<?php echo (int)$o['id']; ?>] = {
  status:     <?php echo json_encode($o['status']); ?>,
  payStatus:  <?php echo json_encode($o['payment_status']); ?>
};
<?php endforeach; ?>

function orderMatchesFilter(o) {
  return activeFilter === 'all' || String(o.status).toLowerCase() === activeFilter;
}

function pollOrders() {
  let pollUrl = '../api/admin_poll.php?t=' + Date.now();
  if (lastPoll) pollUrl += '&since=' + encodeURIComponent(lastPoll);
  fetch(pollUrl)
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;
      if (data.server_time) lastPoll = data.server_time;

      // ── 1. Update stat cards (just numbers, no flicker) ─────
      const sc      = data.status_counts || {};
      const pending = sc['Pending'] || 0;
      const active  = (sc['Accepted']||0) + (sc['Preparing']||0) + (sc['Ready']||0);
      const total   = Object.values(sc).reduce((a,b) => a+b, 0);

      setTextIfChanged('stat-total',   total);
      setTextIfChanged('stat-pending', pending);
      setTextIfChanged('stat-active',  active);
      setTextIfChanged('stat-revenue', '₹' + Math.round(data.revenue||0).toLocaleString('en-IN'));

      // Sidebar pending badge
      const pb = document.getElementById('pending-badge');
      if (pb) { pb.textContent = pending; pb.style.display = pending > 0 ? 'flex' : 'none'; }

      // ── 2. Process each order from poll ─────────────────────
      (data.orders || []).forEach(o => {
        const oid = parseInt(o.id, 10);

        if (!knownOrderIds.has(oid)) {
          knownOrderIds.add(oid);
          orderStates[oid] = { status: o.status, payStatus: o.payment_status };
          ordersData[oid] = o;

          // Show new order alert only for orders created after this page loaded
          if (o.created_at >= pageLoadedAt) {
            const alertEl = document.getElementById('newAlert');
            document.getElementById('newAlertText').textContent = 'Table ' + o.table_no + ' — ' + o.cust_name;
            alertEl.classList.add('show');
            setTimeout(() => alertEl.classList.remove('show'), 5000);
          }

          // Only inject rows that belong in the current filter view
          if (orderMatchesFilter(o)) {
            // ── Brand new order → inject row at top of table ────
            injectNewRow(o);
          }

        } else {
          // ── Existing order → only update cells that changed ─
          ordersData[oid] = o;
          if (!orderStates[oid]) orderStates[oid] = { status: o.status, payStatus: o.payment_status, _fresh: true };
          const prev = orderStates[oid];

          // Order status changed
          if (o.status !== prev.status) {
            orderStates[oid].status = o.status;
            const badge = document.getElementById('badge-' + oid);
            if (badge) {
              badge.className   = 'badge badge-' + String(o.status).toLowerCase();
              badge.textContent = o.status;
              flashElement(badge);
            }
            // Also keep the dropdown in sync
            const sel = document.getElementById('sel-' + oid);
            if (sel) sel.value = o.status;
            updateDeleteButton(oid, o.status);
          }

          // Payment status changed
          if (o.payment_status !== prev.payStatus) {
            orderStates[oid].payStatus = o.payment_status;
            if (o.payment_status === 'Paid') {
              const payBadge = document.getElementById('pay-badge-' + oid);
              if (payBadge) {
                payBadge.classList.add('paid');
                const payText = document.getElementById('pay-status-text-' + oid);
                if (payText) payText.textContent = 'Paid';
                flashElement(payBadge);
              }
              const payAction = document.getElementById('pay-action-' + oid);
              if (payAction) payAction.innerHTML = '<span class="paid-note">✅ Paid</span>';
            }
          }
        }
      });

      // Live indicator stays green
      document.getElementById('live-badge').classList.remove('offline');
    })
    .catch(() => {
      document.getElementById('live-badge').classList.add('offline');
    });
}

// ── Only update text if it actually changed (prevents flicker) ─
function setTextIfChanged(id, newVal) {
  const el = document.getElementById(id);
  if (el && el.textContent !== String(newVal)) {
    el.textContent = newVal;
    flashElement(el);
  }
}

// ── Brief highlight animation on changed cell ───────────────
function flashElement(el) {
  el.style.transition = 'opacity 0.15s ease';
  el.style.opacity    = '0.4';
  setTimeout(() => { el.style.opacity = '1'; }, 150);
}

// ── Build and inject a new order row into the table top ──────
function injectNewRow(o) {
  const tbody = document.getElementById('orders-tbody');
  if (!tbody) return;

  // Remove "no orders" empty row if present
  const emptyRow = tbody.querySelector('.empty-row');
  if (emptyRow) emptyRow.remove();

  const oid = parseInt(o.id, 10);
  const s = String(o.status).toLowerCase();
  const isPaid = o.payment_status === 'Paid';
  const canDelete = DELETABLE_STATUSES.includes(o.status);
  const time   = new Date(o.created_at).toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit'});

  const tr = document.createElement('tr');
  tr.id = 'row-' + oid;
  tr.className = 'row-new';
  tr.innerHTML = `
    <td>
      <span class="order-id">${escHtml(o.order_code)}</span><br>
      <span class="order-time">${escHtml(time)}</span>
    </td>
    <td><span class="table-num">${escHtml(o.table_no)}</span></td>
    <td>
      <div class="customer-name">${escHtml(o.cust_name)}</div>
      <div class="customer-phone">📞 ${escHtml(o.cust_phone)}</div>
    </td>
    <td class="order-items">${escHtml(o.items_str||'')}</td>
    <td class="order-total">₹${Number(o.total).toLocaleString('en-IN')}</td>
    <td>
      <span class="pay-badge ${isPaid ? 'paid' : ''}" id="pay-badge-${oid}">
        ${escHtml(o.payment_method)} · <span id="pay-status-text-${oid}">${escHtml(o.payment_status)}</span>
      </span>
    </td>
    <td id="pay-action-${oid}">
      ${isPaid
        ? '<span class="paid-note">✅ Paid</span>'
        : `<button class="btn btn-success btn-sm" onclick="markPaid(${oid})">💵 Mark Paid</button>`
      }
    </td>
    <td><span class="badge badge-${escHtml(s)}" id="badge-${oid}">${escHtml(o.status)}</span></td>
    <td>
      <div class="update-controls">
        <select class="status-select" id="sel-${oid}" aria-label="Order status">
          ${['Pending','Accepted','Preparing','Ready','Completed','Cancelled']
            .map(st => `<option value="${st}" ${o.status===st?'selected':''}>${st}</option>`)
            .join('')}
        </select>
        <button class="btn btn-accent btn-sm" onclick="updateStatus(${oid})">Save</button>
      </div>
    </td>
    <td>
      <div class="row-actions">
        <button class="btn btn-ghost btn-icon" onclick="viewOrder(${oid})" aria-label="View order" title="View Order">👁</button>
        <button class="btn btn-ghost btn-icon" onclick="printBill(${oid})" aria-label="Print bill" title="Print Bill">🖨</button>
        <button class="btn btn-danger btn-icon" id="del-${oid}" onclick="openDeleteModal(${oid})" aria-label="Delete order" title="${canDelete ? 'Delete Order' : 'Only cancelled or completed orders can be deleted'}" ${canDelete ? '' : 'disabled'}>🗑</button>
      </div>
    </td>`;

  // Insert at the very top
  tbody.insertBefore(tr, tbody.firstChild);

  // Track in orderStates
  orderStates[oid] = { status: o.status, payStatus: o.payment_status };
  ordersData[oid] = o;
  updateDeleteButton(oid, o.status);
}

// ── Simple HTML escape to prevent XSS ───────────────────────
function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
    .replace(/'/g,'&#39;');
}

// Start polling — 8 seconds is plenty, feels live without hammering the server
setInterval(pollOrders, POLL_INTERVAL);
</script>
</body>
</html>
