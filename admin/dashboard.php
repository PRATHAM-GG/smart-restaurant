<?php
session_start();
// if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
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
} catch (Exception $e) {
  $orders = []; $pending_cnt = 0; $active_cnt = 0; $revenue = 0; $total_orders = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Smart Restaurant Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🍽</div>
    <div><h2>Smart Rest.</h2><span>Admin Panel</span></div>
  </div>
  <div class="nav-section">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item active"><span class="nav-icon">📊</span> Dashboard
      <?php if($pending_cnt>0): ?><span class="nav-badge" id="pending-badge"><?php echo $pending_cnt; ?></span><?php endif; ?>
    </a>
    <a href="menu_manager.php" class="nav-item"><span class="nav-icon">🍽</span> Menu Manager</a>
    <a href="feedback.php" class="nav-item"><span class="nav-icon">⭐</span> Feedback</a>
  </div>
  <div class="nav-section" style="margin-top:12px;">
    <div class="nav-label">Filter Orders</div>
    <?php
    $flist = ['all'=>['🗂','All'],'pending'=>['⏳','Pending'],'accepted'=>['✅','Accepted'],'preparing'=>['👨‍🍳','Preparing'],'ready'=>['🔔','Ready'],'completed'=>['✔','Completed']];
    foreach($flist as $k=>[$ico,$lbl]):
    ?>
    <a href="dashboard.php?filter=<?php echo $k; ?>" class="nav-item <?php echo $filter===$k?'active':''; ?>"><span class="nav-icon"><?php echo $ico; ?></span><?php echo $lbl; ?></a>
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
        <div class="stat-top"><span class="stat-label">Total Orders</span><div class="stat-icon" style="background:var(--blue-dim);color:var(--blue);">📋</div></div>
        <div class="stat-value" id="stat-total"><?php echo $total_orders; ?></div>
        <div class="stat-sub">Today</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Pending</span><div class="stat-icon" style="background:var(--accent-dim);color:var(--accent);">⏳</div></div>
        <div class="stat-value" id="stat-pending" style="color:var(--accent);"><?php echo $pending_cnt; ?></div>
        <div class="stat-sub">Need attention</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Active</span><div class="stat-icon" style="background:var(--orange-dim);color:var(--orange);">👨‍🍳</div></div>
        <div class="stat-value" id="stat-active" style="color:var(--orange);"><?php echo $active_cnt; ?></div>
        <div class="stat-sub">In progress</div>
      </div>
      <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Revenue</span><div class="stat-icon" style="background:var(--green-dim);color:var(--green);">💰</div></div>
        <div class="stat-value" id="stat-revenue" style="color:var(--green);">₹<?php echo number_format($revenue,0); ?></div>
        <div class="stat-sub">Completed orders</div>
      </div>
    </div>

    <!-- Table Header -->
    <div class="section-title">
      <div><h2>Orders</h2><p id="order-count"><?php echo count($orders); ?> shown</p></div>
      <div style="display:flex;gap:8px;">
        <button class="btn btn-ghost" onclick="location.reload()">🔄 Refresh</button>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <?php foreach($flist as $k=>[$ico,$lbl]): ?>
      <a href="dashboard.php?filter=<?php echo $k; ?>" style="text-decoration:none;">
        <button class="filter-btn <?php echo $filter===$k?'active':''; ?>"><?php echo $ico.' '.$lbl; ?></button>
      </a>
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
          <tr class="empty-row"><td colspan="9"><span class="empty-icon">🍽</span>No orders yet.</td></tr>
        <?php else: foreach($orders as $o):
          $s = strtolower($o['status']);
        ?>
          <tr id="row-<?php echo $o['id']; ?>">
            <td>
              <span class="order-id"><?php echo $o['order_code']; ?></span><br>
              <span style="font-size:10px;color:var(--text-dim);"><?php echo date('h:i A',strtotime($o['created_at'])); ?></span>
            </td>
            <td><span class="table-num"><?php echo $o['table_no']; ?></span></td>
            <td>
              <div class="customer-name"><?php echo htmlspecialchars($o['cust_name']); ?></div>
              <div class="customer-phone">📞 <?php echo $o['cust_phone']; ?></div>
            </td>
            <td class="order-items"><?php echo htmlspecialchars($o['items_str']??''); ?></td>
            <td class="order-total">₹<?php echo number_format($o['total'],0); ?></td>
            <td>
              <!-- Payment method + status badge -->
              <span class="badge" id="pay-badge-<?php echo $o['id']; ?>"
                style="font-size:10px;padding:3px 8px;
                  background:<?php echo $o['payment_status']==='Paid'?'var(--green-dim)':'var(--accent-dim)'; ?>;
                  color:<?php echo $o['payment_status']==='Paid'?'var(--green)':'var(--accent)'; ?>;">
                <?php echo $o['payment_method']; ?> ·
                <span id="pay-status-text-<?php echo $o['id']; ?>"><?php echo $o['payment_status']; ?></span>
              </span>
            </td>
            <!-- Mark as Paid button column -->
            <td id="pay-action-<?php echo $o['id']; ?>">
              <?php if ($o['payment_status'] === 'Paid'): ?>
                <span style="color:var(--green);font-size:12px;font-weight:600;">✅ Paid</span>
              <?php else: ?>
                <button class="btn btn-success" style="font-size:11px;padding:5px 10px;"
                  onclick="markPaid(<?php echo $o['id']; ?>, '<?php echo $o['payment_method']; ?>', '<?php echo htmlspecialchars($o['cust_name']); ?>', <?php echo $o['total']; ?>)">
                  💵 Mark Paid
                </button>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-<?php echo $s; ?>" id="badge-<?php echo $o['id']; ?>"><?php echo $o['status']; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;align-items:center;">
                <select class="status-select" id="sel-<?php echo $o['id']; ?>">
                  <?php foreach(['Pending','Accepted','Preparing','Ready','Completed','Cancelled'] as $st): ?>
                  <option value="<?php echo $st; ?>" <?php echo $o['status']===$st?'selected':''; ?>><?php echo $st; ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-accent" onclick="updateStatus(<?php echo $o['id']; ?>)">Save</button>
              </div>
            </td>
            <td>
              <div style="display:flex;gap:5px;">
                <button class="btn btn-ghost" onclick="viewOrder(<?php echo htmlspecialchars(json_encode($o)); ?>)">👁</button>
                <button class="btn btn-ghost" onclick="printBill(<?php echo htmlspecialchars(json_encode($o)); ?>)" title="Print Bill">🖨</button>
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
<div class="modal-overlay" id="modal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <h3 id="modal-title">Order Details</h3>
      <button class="btn btn-ghost" onclick="closeModal()" style="padding:6px 11px;">✕</button>
    </div>
    <div id="modal-body"></div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal()" style="flex:1;justify-content:center;">Close</button></div>
  </div>
</div>

<!-- Print Modal -->
<div class="modal-overlay" id="print-modal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <h3>🖨 Print Bill</h3>
      <button class="btn btn-ghost" onclick="closePrint()" style="padding:6px 11px;">✕</button>
    </div>
    <div id="print-content" style="background:white;color:#1e1209;border-radius:10px;padding:20px;font-family:'DM Sans',sans-serif;"></div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closePrint()" style="flex:1;justify-content:center;">Cancel</button>
      <button class="btn btn-primary" style="flex:1;justify-content:center;" onclick="window.print()">🖨 Print</button>
    </div>
  </div>
</div>

<!-- New Order Alert -->
<div class="new-order-alert" id="newAlert">
  <h4>🔔 New Order!</h4>
  <p id="newAlertText">A new order has arrived.</p>
</div>

<!-- Payment Confirmation Modal -->
<div class="modal-overlay" id="pay-modal">
  <div class="modal" style="max-width:380px;">
    <div style="text-align:center;margin-bottom:20px;">
      <div style="font-size:42px;margin-bottom:10px;" id="pay-modal-icon">💵</div>
      <h3 style="font-size:17px;margin-bottom:6px;">Confirm Payment Received</h3>
      <p style="font-size:13px;color:var(--text-muted);" id="pay-modal-label">Confirm you have collected payment.</p>
    </div>

    <!-- Order Summary -->
    <div style="background:var(--bg-card2);border-radius:10px;padding:14px;margin-bottom:18px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <span style="font-size:12px;color:var(--text-muted);">Customer</span>
        <span style="font-size:13px;font-weight:600;" id="pay-modal-name"></span>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <span style="font-size:12px;color:var(--text-muted);">Method</span>
        <span style="font-size:13px;font-weight:600;" id="pay-modal-method"></span>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--border);padding-top:10px;margin-top:4px;">
        <span style="font-size:13px;color:var(--text-muted);">Amount</span>
        <span style="font-size:18px;font-weight:700;color:var(--accent);" id="pay-modal-total"></span>
      </div>
    </div>

    <input type="hidden" id="pay-modal-id">

    <div style="display:flex;gap:10px;">
      <button class="btn btn-ghost" onclick="closePayModal()"
        style="flex:1;justify-content:center;padding:10px;">Cancel</button>
      <button class="btn btn-success" id="pay-confirm-btn" onclick="confirmMarkPaid()"
        style="flex:1;justify-content:center;padding:10px;font-size:13px;">Confirm Payment</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
// Clock
function tick(){ document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'}); }
tick(); setInterval(tick,1000);

// Toast
function showToast(msg){ const t=document.getElementById('toast'); t.textContent=msg; t.classList.add('show'); setTimeout(()=>t.classList.remove('show'),2500); }

// Mark as Paid
function markPaid(orderId, method, custName, total) {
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
  const orderId = document.getElementById('pay-modal-id').value;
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
      // Update payment badge
      const badge = document.getElementById('pay-badge-' + orderId);
      if (badge) {
        badge.style.background = 'var(--green-dim)';
        badge.style.color      = 'var(--green)';
        document.getElementById('pay-status-text-' + orderId).textContent = 'Paid';
      }
      // Replace Mark Paid button with green tick
      const cell = document.getElementById('pay-action-' + orderId);
      if (cell) cell.innerHTML = '<span style="color:var(--green);font-size:12px;font-weight:600;">✅ Paid</span>';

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
      const badge = document.getElementById('badge-'+orderId);
      const s = status.toLowerCase();
      badge.className = 'badge badge-'+s;
      badge.textContent = status;
      showToast('✓ Order updated to '+status);
    } else { showToast('❌ Failed to update'); }
  })
  .catch(()=>showToast('❌ Network error'));
}

// View Modal
function viewOrder(o) {
  document.getElementById('modal-title').textContent = 'Order '+o.order_code;
  document.getElementById('modal-body').innerHTML = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;background:#1c2030;border-radius:10px;padding:14px;margin-bottom:14px;font-size:13px;">
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Customer</span><br><strong>${o.cust_name}</strong></div>
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Phone</span><br><strong>${o.cust_phone}</strong></div>
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Table</span><br><strong>Table ${o.table_no}</strong></div>
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Time</span><br><strong>${o.created_at}</strong></div>
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Payment</span><br><strong>${o.payment_method} · ${o.payment_status}</strong></div>
      <div><span style="color:#6b7a99;font-size:10px;text-transform:uppercase;letter-spacing:0.8px;">Total</span><br><strong style="color:#f59e0b;">₹${o.total}</strong></div>
    </div>
    <p style="font-size:13px;color:#6b7a99;"><strong style="color:#e8ecf4;">Items:</strong> ${o.items_str||''}</p>`;
  document.getElementById('modal').classList.add('open');
}
function closeModal(){ document.getElementById('modal').classList.remove('open'); }
document.getElementById('modal').addEventListener('click',function(e){if(e.target===this)closeModal();});

// Print Bill
function printBill(o) {
  document.getElementById('print-content').innerHTML = `
    <div style="text-align:center;margin-bottom:16px;padding-bottom:12px;border-bottom:2px dashed #e8d5be;">
      <h2 style="font-family:serif;font-size:20px;">🍽 Smart Restaurant</h2>
      <p style="font-size:12px;color:#8c6b50;">Order: ${o.order_code} | Table: ${o.table_no}</p>
      <p style="font-size:12px;color:#8c6b50;">${o.cust_name} | ${o.cust_phone}</p>
    </div>
    <p style="font-size:13px;margin-bottom:10px;">${o.items_str}</p>
    <div style="border-top:2px solid #e8d5be;padding-top:10px;display:flex;justify-content:space-between;font-weight:700;font-size:16px;">
      <span>Total</span><span>₹${o.total}</span>
    </div>
    <p style="text-align:center;font-size:12px;color:#8c6b50;margin-top:14px;">Payment: ${o.payment_method} | Thank you!</p>`;
  document.getElementById('print-modal').classList.add('open');
}
function closePrint(){ document.getElementById('print-modal').classList.remove('open'); }
document.getElementById('print-modal').addEventListener('click',function(e){if(e.target===this)closePrint();});

// ── Real-time polling — ZERO page reloads ────────────────────
// Poll every 8 seconds — fast enough to feel live, not spammy
const POLL_INTERVAL = 8000;

// Track all order IDs already in the table
let knownOrderIds = new Set([<?php echo implode(',', array_column($orders,'id')); ?>]);

// Track last known status + pay status per order so we only update what changed
const orderStates = {};
<?php foreach($orders as $o): ?>
orderStates[<?php echo $o['id']; ?>] = {
  status:     '<?php echo $o['status']; ?>',
  payStatus:  '<?php echo $o['payment_status']; ?>'
};
<?php endforeach; ?>

function pollOrders() {
  fetch('../api/admin_poll.php?since=<?php echo urlencode(date('Y-m-d H:i:s', strtotime('-2 minutes'))); ?>&t=' + Date.now())
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;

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
      data.orders.forEach(o => {
        const oid = parseInt(o.id);

        if (!knownOrderIds.has(oid)) {
          // ── Brand new order → inject row at top of table ────
          knownOrderIds.add(oid);
          orderStates[oid] = { status: o.status, payStatus: o.payment_status };
          injectNewRow(o);

          // Show new order alert (no reload!)
          const alertEl = document.getElementById('newAlert');
          document.getElementById('newAlertText').textContent = 'Table ' + o.table_no + ' — ' + o.cust_name;
          alertEl.classList.add('show');
          setTimeout(() => alertEl.classList.remove('show'), 5000);

        } else {
          // ── Existing order → only update cells that changed ─
          const prev = orderStates[oid] || {};

          // Order status changed
          if (o.status !== prev.status) {
            orderStates[oid].status = o.status;
            const badge = document.getElementById('badge-' + oid);
            if (badge) {
              badge.className   = 'badge badge-' + o.status.toLowerCase();
              badge.textContent = o.status;
              flashElement(badge);
            }
            // Also keep the dropdown in sync
            const sel = document.getElementById('sel-' + oid);
            if (sel) sel.value = o.status;
          }

          // Payment status changed
          if (o.payment_status !== prev.payStatus) {
            orderStates[oid].payStatus = o.payment_status;
            if (o.payment_status === 'Paid') {
              const payBadge = document.getElementById('pay-badge-' + oid);
              if (payBadge) {
                payBadge.style.background = 'var(--green-dim)';
                payBadge.style.color      = 'var(--green)';
                document.getElementById('pay-status-text-' + oid).textContent = 'Paid';
                flashElement(payBadge);
              }
              const payAction = document.getElementById('pay-action-' + oid);
              if (payAction) payAction.innerHTML = '<span style="color:var(--green);font-size:12px;font-weight:600;">✅ Paid</span>';
            }
          }
        }
      });

      // Live indicator stays green
      document.getElementById('live-badge').style.background = 'var(--green-dim)';
      document.getElementById('live-badge').style.color      = 'var(--green)';
    })
    .catch(() => {
      document.getElementById('live-badge').style.background = 'var(--red-dim)';
      document.getElementById('live-badge').style.color      = 'var(--red)';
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

  const s = o.status.toLowerCase();
  const isPaid = o.payment_status === 'Paid';
  const time   = new Date(o.created_at).toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit'});

  const tr = document.createElement('tr');
  tr.id = 'row-' + o.id;
  tr.style.cssText = 'animation: fadeUp 0.4s ease; background: rgba(245,158,11,0.05);';
  tr.innerHTML = `
    <td>
      <span class="order-id">${o.order_code}</span><br>
      <span style="font-size:10px;color:var(--text-dim);">${time}</span>
    </td>
    <td><span class="table-num">${o.table_no}</span></td>
    <td>
      <div class="customer-name">${escHtml(o.cust_name)}</div>
      <div class="customer-phone">📞 ${o.cust_phone}</div>
    </td>
    <td class="order-items">${escHtml(o.items_str||'')}</td>
    <td class="order-total">₹${parseFloat(o.total).toLocaleString('en-IN')}</td>
    <td>
      <span class="badge" id="pay-badge-${o.id}"
        style="font-size:10px;padding:3px 8px;
          background:${isPaid ? 'var(--green-dim)':'var(--accent-dim)'};
          color:${isPaid ? 'var(--green)':'var(--accent)'};">
        ${o.payment_method} · <span id="pay-status-text-${o.id}">${o.payment_status}</span>
      </span>
    </td>
    <td id="pay-action-${o.id}">
      ${isPaid
        ? '<span style="color:var(--green);font-size:12px;font-weight:600;">✅ Paid</span>'
        : `<button class="btn btn-success" style="font-size:11px;padding:5px 10px;"
             onclick="markPaid(${o.id},'${o.payment_method}','${escHtml(o.cust_name)}',${o.total})">
             💵 Mark Paid</button>`
      }
    </td>
    <td><span class="badge badge-${s}" id="badge-${o.id}">${o.status}</span></td>
    <td>
      <div style="display:flex;gap:6px;align-items:center;">
        <select class="status-select" id="sel-${o.id}">
          ${['Pending','Accepted','Preparing','Ready','Completed','Cancelled']
            .map(st => `<option value="${st}" ${o.status===st?'selected':''}>${st}</option>`)
            .join('')}
        </select>
        <button class="btn btn-accent" onclick="updateStatus(${o.id})">Save</button>
      </div>
    </td>
    <td>
      <div style="display:flex;gap:5px;">
        <button class="btn btn-ghost" onclick='viewOrder(${JSON.stringify(o)})'>👁</button>
        <button class="btn btn-ghost" onclick='printBill(${JSON.stringify(o)})' title="Print Bill">🖨</button>
      </div>
    </td>`;

  // Insert at the very top
  tbody.insertBefore(tr, tbody.firstChild);

  // Track in orderStates
  orderStates[parseInt(o.id)] = { status: o.status, payStatus: o.payment_status };
}

// ── Simple HTML escape to prevent XSS ───────────────────────
function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Start polling — 8 seconds is plenty, feels live without hammering the server
setInterval(pollOrders, POLL_INTERVAL);
</script>
</body>
</html>
