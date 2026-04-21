<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// KPI Stats
$restaurantId = getRestaurantId();
$todayStart = date('Y-m-d 00:00:00');
$todaySales  = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='settled' AND created_at >= ? AND restaurant_id = ?");
$todaySales->execute([$todayStart, $restaurantId]);
$todaySales = $todaySales->fetchColumn();

$activeOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE status NOT IN ('settled','cancelled') AND restaurant_id = ?");
$activeOrders->execute([$restaurantId]);
$activeOrders = $activeOrders->fetchColumn();

$todayOrders  = $db->prepare("SELECT COUNT(*) FROM orders WHERE status='settled' AND created_at >= ? AND restaurant_id = ?");
$todayOrders->execute([$todayStart, $restaurantId]);
$todayOrders  = $todayOrders->fetchColumn();

$totalMenuItems = $db->prepare("SELECT COUNT(*) FROM menu_items WHERE is_available=1 AND restaurant_id = ?");
$totalMenuItems->execute([$restaurantId]);
$totalMenuItems = $totalMenuItems->fetchColumn();

$totalCustomers = $db->prepare("SELECT COUNT(*) FROM customers WHERE restaurant_id = ?");
$totalCustomers->execute([$restaurantId]);
$totalCustomers = $totalCustomers->fetchColumn();

// All recent orders (admin can manage any)
$recentOrders = $db->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.restaurant_id = ?
    ORDER BY o.created_at DESC LIMIT 20
");
$recentOrders->execute([$restaurantId]);
$recentOrders = $recentOrders->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-chart-line text-primary"></i> Admin Dashboard</div>
            <div class="topbar-subtitle"><?= date('l, d F Y') ?></div>
        </div>
        <div class="topbar-spacer"></div>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-sm">
            <i class="fas fa-cash-register"></i> Go to POS
        </a>
    </div>

    <div class="admin-page">
        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-rupee-sign"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($todaySales) ?></div>
                    <div class="kpi-label">Today's Sales</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fas fa-fire"></i></div>
                <div>
                    <div class="kpi-value"><?= $activeOrders ?></div>
                    <div class="kpi-label">Active Orders</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-receipt"></i></div>
                <div>
                    <div class="kpi-value"><?= $todayOrders ?></div>
                    <div class="kpi-label">Orders Settled Today</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fas fa-book-open"></i></div>
                <div>
                    <div class="kpi-value"><?= $totalMenuItems ?></div>
                    <div class="kpi-label">Menu Items</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fas fa-users"></i></div>
                <div>
                    <div class="kpi-value"><?= $totalCustomers ?></div>
                    <div class="kpi-label">Total Customers</div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="page-header">
            <div class="page-header-row">
                <h1 style="font-size:16px; font-weight:700;">Recent Orders</h1>
                <div style="display:flex;gap:8px;align-items:center;">
                    <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline btn-sm">View All Reports</a>
                    <button class="btn btn-outline btn-sm" onclick="exportDashExcel()"><i class="fas fa-file-excel" style="color:#1D6F42;"></i> Excel</button>
                    <button class="btn btn-outline btn-sm" onclick="exportDashPDF()"><i class="fas fa-file-pdf" style="color:#c00;"></i> PDF</button>
                </div>
            </div>
        </div>
        <!-- Dashboard Filter Bar -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
            <input type="date" id="dashFrom" class="form-control" style="width:145px;" placeholder="From" title="From date">
            <input type="date" id="dashTo" class="form-control" style="width:145px;" placeholder="To" title="To date">
            <select id="dashStatus" class="form-control form-select" style="width:140px;">
                <option value="all">All Statuses</option>
                <option value="received">Received</option>
                <option value="preparing">Preparing</option>
                <option value="ready">Ready</option>
                <option value="settled">Settled</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <select id="dashSource" class="form-control form-select" style="width:130px;">
                <option value="all">All Sources</option>
                <option value="pos">POS</option>
                <option value="swiggy">Swiggy</option>
                <option value="zomato">Zomato</option>
            </select>
            <button class="btn btn-primary btn-sm" onclick="applyDashFilter()"><i class="fas fa-filter"></i> Filter</button>
            <button class="btn btn-outline btn-sm" onclick="resetDashFilter()"><i class="fas fa-times"></i> Reset</button>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table" id="dashOrderTable">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Type</th>
                        <th>Source</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                    <tr><td colspan="10" class="text-center text-muted" style="padding:30px;">No orders yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($recentOrders as $o):
                        $statusColors = [
                            'received'   => 'tag-orange',
                            'preparing'  => 'tag-orange',
                            'ready'      => 'tag-blue',
                            'dispatched' => 'tag-blue',
                            'settled'    => 'tag-green',
                            'cancelled'  => 'tag-red',
                        ];
                        $sc = $statusColors[$o['status']] ?? 'tag-green';
                        
                        $sourceIcon = '<span class="tag tag-gray"><i class="fas fa-desktop"></i> POS</span>';
                        if ($o['order_source'] === 'swiggy') {
                            $sourceIcon = '<span class="tag" style="background:#fc8019;color:#fff;"><i class="fas fa-motorcycle"></i> Swiggy</span>';
                        } elseif ($o['order_source'] === 'zomato') {
                            $sourceIcon = '<span class="tag" style="background:#cb202d;color:#fff;"><i class="fas fa-motorcycle"></i> Zomato</span>';
                        }
                    ?>
                    <tr id="row-<?= $o['id'] ?>" data-date="<?= date('Y-m-d', strtotime($o['created_at'])) ?>" data-status="<?= $o['status'] ?>" data-source="<?= $o['order_source'] ?>">
                        <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                        <td><?= getOrderTypeLabel($o['order_type']) ?></td>
                        <td><?= $sourceIcon ?></td>
                        <td><?= htmlspecialchars($o['customer_name'] ?? 'Walk-in') ?></td>
                        <td><?= htmlspecialchars($o['customer_phone'] ?? '-') ?></td>
                        <td class="fw-700 text-primary"><?= formatCurrency($o['total_amount']) ?></td>
                        <td><span class="tag <?= $sc ?>"><?= ucfirst($o['status']) ?></span></td>
                        <td class="text-muted"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
                        <td>
                            <div style="display:flex;gap:5px;flex-wrap:nowrap;">
                                <button class="btn btn-outline btn-sm" title="Edit Order"
                                        onclick="openEditModal(<?= $o['id'] ?>)">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                                <button class="btn btn-outline btn-sm" title="Print Bill"
                                        style="color:var(--accent-blue);border-color:var(--accent-blue);"
                                        onclick="printOrderBill(<?= $o['id'] ?>, '<?= addslashes($o['order_number']) ?>')">
                                    <i class="fas fa-file-invoice"></i>
                                </button>
                                <button class="btn btn-outline btn-sm" title="Archive"
                                        style="color:var(--accent-orange);border-color:var(--accent-orange);"
                                        onclick="archiveOrder(<?= $o['id'] ?>, this)">
                                    <i class="fas fa-archive"></i>
                                </button>
                                <button class="btn btn-red btn-sm" title="Delete"
                                        onclick="deleteOrder(<?= $o['id'] ?>, this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Order Modal -->
<div class="modal-overlay" id="editOrderModal">
    <div class="modal-box" style="max-width:640px;">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--accent-blue);"><i class="fas fa-pencil-alt"></i></div>
            <div style="flex:1;">
                <h3 id="editModalTitle">Edit Order</h3>
                <div id="editModalCustomer" style="font-size:12px;color:var(--text-light);margin-top:2px;"></div>
            </div>
            <button class="modal-close" onclick="closeModal('editOrderModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div style="display:flex;gap:8px;margin-bottom:14px;">
                <select id="editMenuSelect" class="form-control" style="flex:1;"><option value="">-- Select Menu Item --</option></select>
                <input type="number" id="editMenuQty" class="form-control" value="1" min="1" style="width:70px;">
                <button class="btn btn-primary btn-sm" onclick="editAddItem()"><i class="fas fa-plus"></i> Add</button>
            </div>
            <div id="editItemsList"></div>
            <div id="editTotals" style="margin-top:12px;padding:10px 14px;background:var(--primary-light);border-radius:var(--radius-sm);font-size:13px;"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('editOrderModal')">Cancel</button>
            <button class="btn btn-primary" onclick="saveEditOrder()" id="saveEditBtn">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </div>
</div>

<style>
@keyframes slideInToast  { from{transform:translateX(120%);opacity:0} to{transform:none;opacity:1} }
@keyframes slideOutToast { from{transform:none;opacity:1} to{transform:translateX(120%);opacity:0} }
</style>

<script>
let editOrderId = null, editItems = [], editMenu = [];
const taxRate        = <?= (float)getSetting('tax_rate','5') ?>;
const currencySymbol = '<?= getSetting('currency_symbol','₹') ?>';
const BASE_URL       = '<?= BASE_URL ?>';

function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
    });
});

function showToast(msg, type='success') {
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;background:${type==='error'?'var(--accent-red)':'var(--primary)'};color:#fff;padding:12px 20px;border-radius:var(--radius-sm);font-size:13px;font-weight:600;box-shadow:var(--shadow-lg);display:flex;align-items:center;gap:8px;animation:slideInToast 0.3s ease;`;
    t.innerHTML = `<i class="fas ${type==='error'?'fa-exclamation-circle':'fa-check-circle'}"></i> ${msg}`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.animation = 'slideOutToast 0.3s ease forwards'; setTimeout(() => t.remove(), 300); }, 2500);
}

async function deleteOrder(orderId, btn) {
    if (!confirm('Permanently DELETE this order? This cannot be undone.')) return;
    btn.disabled = true;
    try {
        const res  = await fetch(BASE_URL + '/api/delete_order.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ order_id: orderId }) });
        const data = await res.json();
        if (data.success) {
            const row = document.getElementById('row-' + orderId);
            if (row) { row.style.opacity = '0'; row.style.transition = '0.4s'; setTimeout(() => row.remove(), 400); }
            showToast('Order deleted.');
        } else { showToast(data.message, 'error'); btn.disabled = false; }
    } catch(e) { showToast('Network error!','error'); btn.disabled = false; }
}

async function archiveOrder(orderId, btn) {
    if (!confirm('Archive this order? It will be marked as cancelled.')) return;
    btn.disabled = true;
    try {
        const res  = await fetch(BASE_URL + '/api/archive_order.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ order_id: orderId }) });
        const data = await res.json();
        if (data.success) {
            const row = document.getElementById('row-' + orderId);
            if (row) {
                const tag = row.querySelector('.tag');
                if (tag) { tag.textContent = 'Cancelled'; tag.className = 'tag tag-red'; }
            }
            showToast('Order archived.');
        } else { showToast(data.message, 'error'); btn.disabled = false; }
    } catch(e) { showToast('Network error!','error'); btn.disabled = false; }
}

async function printOrderBill(orderId, orderNum) {
    const res  = await fetch(BASE_URL + '/api/get_order_detail.php?order_id=' + orderId);
    const data = await res.json();
    if (!data.success) { showToast('Failed to load order!', 'error'); return; }
    const o = data.order, sym = currencySymbol;
    const now = new Date();
    const dateStr = now.toLocaleDateString('en-IN', {day:'2-digit',month:'short',year:'numeric'});
    const timeStr = now.toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit'});
    const itemRows = data.items.map(i => `<tr>
        <td style="padding:4px 2px;">${i.item_name}</td>
        <td style="text-align:center;padding:4px 2px;">${i.quantity}</td>
        <td style="text-align:right;padding:4px 2px;">${parseFloat(i.item_price).toFixed(2)}</td>
        <td style="text-align:right;padding:4px 2px;font-weight:600;">${parseFloat(i.total_price).toFixed(2)}</td>
    </tr>`).join('');
    const typeLabel = {dine_in:'Dine In',takeaway:'Take Away',delivery:'Delivery'}[o.order_type] || o.order_type;
    const restName = '<?= addslashes(getSetting('restaurant_name','Restaurant')) ?>';
    const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bill</title>
    <style>*{margin:0;padding:0;box-sizing:border-box;}body{font-family:'Courier New',monospace;font-size:12px;width:80mm;padding:12px 10px;color:#000;}
    .r-name{text-align:center;font-size:17px;font-weight:bold;letter-spacing:1px;margin-bottom:3px;}
    h4{text-align:center;font-size:13px;border:1px solid #000;padding:3px;margin:8px 0;letter-spacing:2px;}
    .meta{display:flex;justify-content:space-between;margin:4px 0;font-size:11px;}
    .dashed{border-top:1px dashed #000;margin:6px 0;}
    table{width:100%;border-collapse:collapse;}th{font-size:10px;padding:3px 2px;border-bottom:1px solid #000;text-align:left;}
    .tot-row{display:flex;justify-content:space-between;padding:2px 0;font-size:12px;}
    .grand{font-size:14px;font-weight:bold;border-top:2px solid #000;border-bottom:2px solid #000;padding:4px 0;margin:4px 0;display:flex;justify-content:space-between;}
    .footer{text-align:center;font-size:10px;margin-top:10px;line-height:1.8;}
    @page{margin:0;size:80mm auto;}</style></head><body>
    <div class="r-name">${restName}</div><h4>INVOICE</h4>
    <div class="meta"><span>Bill No: <b>${orderNum}</b></span><span>Date: ${dateStr}</span></div>
    <div class="meta"><span>Time: ${timeStr}</span><span>Type: <b>${typeLabel}</b></span></div>
    ${o.table_number ? `<div class="meta"><span>Table: <b>${o.table_number}</b></span></div>` : ''}
    ${o.customer_name ? `<div class="meta"><span>Customer: <b>${o.customer_name}</b></span>${o.customer_phone?`<span>${o.customer_phone}</span>`:''}</div>` : ''}
    <div class="dashed"></div>
    <table><thead><tr><th>Item</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Rate</th><th style="text-align:right;">Amt(${sym})</th></tr></thead>
    <tbody>${itemRows}</tbody></table><div class="dashed"></div>
    <div class="tot-row"><span>Subtotal</span><span>${sym}${parseFloat(o.subtotal).toFixed(2)}</span></div>
    ${parseFloat(o.discount_amount)>0?`<div class="tot-row" style="color:#c00;"><span>Discount</span><span>-${sym}${parseFloat(o.discount_amount).toFixed(2)}</span></div>`:''}
    <div class="tot-row"><span>Tax (${taxRate}%)</span><span>${sym}${parseFloat(o.tax_amount).toFixed(2)}</span></div>
    <div class="grand"><span>TOTAL PAYABLE</span><span>${sym}${parseFloat(o.total_amount).toFixed(2)}</span></div>
    <div class="footer">*** Thank You for Visiting ***<br>${restName}</div></body></html>`;
    const p = window.open('', 'BILL_'+orderId, 'width=420,height=620');
    p.document.write(html); p.document.close();
    setTimeout(() => { p.print(); p.close(); }, 500);
}

// ---- Edit Order ----
async function openEditModal(orderId) {
    editOrderId = orderId; editItems = [];
    document.getElementById('editModalTitle').textContent = 'Loading...';
    document.getElementById('editModalCustomer').textContent = '';
    document.getElementById('editItemsList').innerHTML = '<div style="text-align:center;padding:20px;">Loading...</div>';
    openModal('editOrderModal');
    try {
        const res  = await fetch(BASE_URL + '/api/get_order_detail.php?order_id=' + orderId);
        const data = await res.json();
        if (!data.success) { showToast('Failed to load order','error'); return; }
        const o = data.order;
        editMenu  = data.menu;
        editItems = data.items.map(i => ({ menu_item_id: i.menu_item_id, item_name: i.item_name, item_price: parseFloat(i.item_price), quantity: parseInt(i.quantity) }));
        document.getElementById('editModalTitle').textContent = 'Edit: ' + o.order_number;
        let c = '';
        if (o.customer_name) c += '<i class="fas fa-user"></i> ' + o.customer_name;
        if (o.customer_phone) c += '  ·  <i class="fas fa-phone"></i> <a href="tel:' + o.customer_phone + '" style="color:var(--primary);">' + o.customer_phone + '</a>';
        document.getElementById('editModalCustomer').innerHTML = c;
        const sel = document.getElementById('editMenuSelect');
        sel.innerHTML = '<option value="">-- Select Menu Item --</option>';
        editMenu.forEach(m => { sel.innerHTML += `<option value="${m.id}" data-name="${m.name.replace(/"/g,'&quot;')}" data-price="${m.price}">${m.name} (${currencySymbol}${parseFloat(m.price).toFixed(2)})</option>`; });
        renderEditItems();
    } catch(e) { showToast('Network error!','error'); }
}

function renderEditItems() {
    const el = document.getElementById('editItemsList');
    if (!editItems.length) {
        el.innerHTML = '<p style="color:var(--text-light);padding:10px 0;font-size:13px;">No items. Add from menu above.</p>';
        document.getElementById('editTotals').innerHTML = ''; return;
    }
    let html = '<table style="width:100%;border-collapse:collapse;font-size:13px;"><thead><tr style="border-bottom:1px solid var(--border);"><th style="padding:6px 4px;">Item</th><th style="text-align:center;padding:6px 4px;">Qty</th><th style="text-align:right;padding:6px 4px;">Price</th><th style="text-align:right;padding:6px 4px;">Total</th><th></th></tr></thead><tbody>';
    let sub = 0;
    editItems.forEach((item, idx) => {
        const lt = item.item_price * item.quantity; sub += lt;
        html += `<tr style="border-bottom:1px solid var(--border);">
            <td style="padding:5px 4px;">${item.item_name}</td>
            <td style="text-align:center;padding:5px 4px;"><input type="number" min="1" value="${item.quantity}" style="width:55px;text-align:center;border:1px solid var(--border);border-radius:4px;padding:3px;" onchange="editQty(${idx},this.value)"></td>
            <td style="text-align:right;padding:5px 4px;">${currencySymbol}${item.item_price.toFixed(2)}</td>
            <td style="text-align:right;padding:5px 4px;font-weight:600;">${currencySymbol}${lt.toFixed(2)}</td>
            <td style="text-align:center;"><button onclick="editRemove(${idx})" style="background:none;border:none;color:var(--accent-red);cursor:pointer;"><i class="fas fa-trash"></i></button></td></tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
    const tax = sub * taxRate / 100, total = sub + tax;
    document.getElementById('editTotals').innerHTML =
        `<div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span>${currencySymbol}${sub.toFixed(2)}</span></div>
         <div style="display:flex;justify-content:space-between;"><span>Tax (${taxRate}%)</span><span>${currencySymbol}${tax.toFixed(2)}</span></div>
         <div style="display:flex;justify-content:space-between;font-weight:700;font-size:15px;margin-top:6px;"><span>Total</span><span>${currencySymbol}${total.toFixed(2)}</span></div>`;
}

function editAddItem() {
    const sel = document.getElementById('editMenuSelect');
    const qty = parseInt(document.getElementById('editMenuQty').value) || 1;
    if (!sel.value) { showToast('Select a menu item!','error'); return; }
    const opt = sel.options[sel.selectedIndex], menuId = parseInt(sel.value);
    const ex  = editItems.find(i => i.menu_item_id === menuId);
    if (ex) { ex.quantity += qty; } else { editItems.push({ menu_item_id: menuId, item_name: opt.dataset.name, item_price: parseFloat(opt.dataset.price), quantity: qty }); }
    renderEditItems();
}
function editQty(idx, val) { val = parseInt(val); if (val < 1) editItems.splice(idx, 1); else editItems[idx].quantity = val; renderEditItems(); }
function editRemove(idx)   { editItems.splice(idx, 1); renderEditItems(); }

async function saveEditOrder() {
    if (!editItems.length) { showToast('Add at least one item!','error'); return; }
    const btn = document.getElementById('saveEditBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Saving...';
    try {
        const res  = await fetch(BASE_URL + '/api/update_order.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ order_id: editOrderId, items: editItems }) });
        const data = await res.json();
        if (data.success) { showToast('Order updated!','success'); closeModal('editOrderModal'); setTimeout(() => location.reload(), 700); }
        else showToast(data.message,'error');
    } catch(e) { showToast('Network error!','error'); }
    btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
}
</script>

<!-- jsPDF + AutoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<!-- SheetJS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
const allDashRows = [
<?php foreach ($recentOrders as $o): ?>
    {"order_number":"<?= addslashes($o['order_number']) ?>","type":"<?= addslashes(getOrderTypeLabel($o['order_type'])) ?>","customer":"<?= addslashes($o['customer_name'] ?? 'Walk-in') ?>","phone":"<?= addslashes($o['customer_phone'] ?? '-') ?>","amount":"<?= number_format($o['total_amount'],2) ?>","status":"<?= $o['status'] ?>","time":"<?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>","date":"<?= date('Y-m-d', strtotime($o['created_at'])) ?>"},
<?php endforeach; ?>
];

const dashHeaders = ["Order #","Type","Customer","Phone","Amount","Status","Time"];

function getDashFilteredRows() {
    const from = document.getElementById('dashFrom').value;
    const to   = document.getElementById('dashTo').value;
    const st   = document.getElementById('dashStatus').value;
    return allDashRows.filter(r => {
        if (from && r.date < from) return false;
        if (to   && r.date > to)   return false;
        if (st !== 'all' && r.status !== st) return false;
        return true;
    });
}

function getVisibleRows() {
    const rows = [];
    document.querySelectorAll('#dashOrderTable tbody tr:not([style*="none"])').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        if (cells.length >= 7) {
            rows.push([cells[0].innerText, cells[1].innerText, cells[2].innerText, cells[3].innerText, cells[4].innerText, cells[5].innerText, cells[6].innerText]);
        }
    });
    return rows;
}

function exportDashPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });
    const restName = '<?= addslashes(getSetting("restaurant_name","Restaurant")) ?>';
    doc.setFontSize(16); doc.text(restName + ' - Orders Dashboard', 40, 40);
    doc.setFontSize(10); doc.text('Exported: ' + new Date().toLocaleString(), 40, 56);
    const rows = getVisibleRows();
    doc.autoTable({ head: [dashHeaders], body: rows, startY: 70, styles: { fontSize: 8 }, headStyles: { fillColor: [0, 184, 148] } });
    doc.save('dashboard_orders_' + new Date().toISOString().slice(0,10) + '.pdf');
}

function exportDashExcel() {
    const rows = getVisibleRows();
    const ws_data = [dashHeaders, ...rows];
    const ws = XLSX.utils.aoa_to_sheet(ws_data);
    ws['!cols'] = dashHeaders.map(() => ({ wch: 18 }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Orders');
    XLSX.writeFile(wb, 'dashboard_orders_' + new Date().toISOString().slice(0,10) + '.xlsx');
}

function applyDashFilter() {
    const from = document.getElementById('dashFrom').value;
    const to   = document.getElementById('dashTo').value;
    const st   = document.getElementById('dashStatus').value;
    const src  = document.getElementById('dashSource').value;
    document.querySelectorAll('#dashOrderTable tbody tr').forEach(tr => {
        const date   = tr.dataset.date   || '';
        const status = tr.dataset.status || '';
        const source = tr.dataset.source || 'pos';
        let show = true;
        if (from && date < from) show = false;
        if (to   && date > to)   show = false;
        if (st !== 'all' && status !== st) show = false;
        if (src !== 'all' && source !== src) show = false;
        tr.style.display = show ? '' : 'none';
    });
}

function resetDashFilter() {
    document.getElementById('dashFrom').value = '';
    document.getElementById('dashTo').value = '';
    document.getElementById('dashStatus').value = 'all';
    document.getElementById('dashSource').value = 'all';
    document.querySelectorAll('#dashOrderTable tbody tr').forEach(tr => tr.style.display = '');
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
