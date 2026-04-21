<?php
require_once __DIR__ . '/config/config.php';

$db = getDB();

$restaurantId = getRestaurantId();

// Fetch active orders (not settled/cancelled)
$ordersStmt = $db->prepare("
    SELECT o.*,
           rt.table_number,
           c.name as customer_name, c.phone as customer_phone, c.address as customer_address,
           r.name as rider_name
    FROM orders o
    LEFT JOIN restaurant_tables rt ON o.table_id = rt.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN riders r ON o.rider_id = r.id
    WHERE o.restaurant_id = ? AND o.status NOT IN ('settled','cancelled')
    ORDER BY o.created_at ASC
");
$ordersStmt->execute([$restaurantId]);
$orders = $ordersStmt->fetchAll();

// Fetch riders for dropdown
$ridersStmt = $db->prepare("SELECT * FROM riders WHERE restaurant_id = ? AND is_active = 1");
$ridersStmt->execute([$restaurantId]);
$riders = $ridersStmt->fetchAll();

$pageTitle = 'Orders';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-clipboard-list text-primary"></i> Active Orders</div>
            <div class="topbar-subtitle">Live order tracking · Auto-refreshes every 30s</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="display:flex; gap:8px; align-items:center;">
            <span class="tag tag-green" id="activeOrderCount" style="font-size:13px; padding:6px 14px;">
                <?= count($orders) ?> Active
            </span>
            <button class="btn btn-outline btn-sm" onclick="refreshPage()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> New Order
            </a>
        </div>
    </div>

    <div style="padding: 20px;">
        <!-- Filter Bar -->
        <div class="filter-bar" style="margin-bottom:16px;">
            <button class="btn btn-sm btn-outline active" onclick="filterOrders(this,'all')">All</button>
            <button class="btn btn-sm btn-outline" onclick="filterOrders(this,'received')">Received</button>
            <button class="btn btn-sm btn-outline" onclick="filterOrders(this,'preparing')">Preparing</button>
            <button class="btn btn-sm btn-outline" onclick="filterOrders(this,'ready')">Food Ready</button>
            <button class="btn btn-sm btn-outline" onclick="filterOrders(this,'dispatched')">Dispatched</button>
        </div>

        <?php if (empty($orders)): ?>
        <div class="no-data" style="margin-top:60px;">
            <i class="fas fa-clipboard-check"></i>
            <p>No active orders right now</p>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary" style="margin-top:12px;">
                <i class="fas fa-plus"></i> Take a New Order
            </a>
        </div>
        <?php else: ?>
        <div class="orders-grid" id="ordersGrid">
            <?php foreach ($orders as $order):
                $statusInfo = getStatusBadge($order['status']);
                $items = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $items->execute([$order['id']]);
                $orderItems = $items->fetchAll();
            ?>
            <div class="order-card status-<?= $order['status'] ?>" data-status="<?= $order['status'] ?>" id="card-<?= $order['id'] ?>">
                <div class="order-card-header">
                    <div>
                        <div class="order-number"><?= htmlspecialchars($order['order_number']) ?></div>
                    </div>
                    <span class="status-badge <?= $statusInfo['class'] ?>">
                        <i class="fas <?= $statusInfo['icon'] ?>"></i>
                        <?= $statusInfo['label'] ?>
                    </span>
                    <div class="order-time">
                        <i class="fas fa-clock"></i> <?= timeAgo($order['created_at']) ?>
                    </div>
                </div>

                <div class="order-card-body">
                    <div class="order-meta">
                        <?= getOrderTypeLabel($order['order_type']) ?>
                        <?php if ($order['table_number']): ?>
                        <span class="tag tag-green"><i class="fas fa-chair"></i> <?= htmlspecialchars($order['table_number']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($order['customer_name']): ?>
                    <div style="font-size:12px; color:var(--text-mid); margin-bottom:8px;">
                        <i class="fas fa-user" style="color:var(--primary);"></i>
                        <?= htmlspecialchars($order['customer_name']) ?>
                        <?php if ($order['customer_phone']): 
                            // Build WhatsApp message
                            $currency = getSetting('currency_symbol', '₹');
                            $restName = htmlspecialchars(getSetting('restaurant_name', 'Restaurant'));
                            $itemLines = [];
                            foreach ($orderItems as $oi) {
                                $itemLines[] = '- ' . $oi['item_name'] . ' x' . $oi['quantity'] . ' (' . $currency . number_format($oi['total_price'], 2) . ')';
                            }
                            $msgText = "Hi " . htmlspecialchars($order['customer_name']) . "! 🎉\nYour order has been received at " . getSetting('restaurant_name', 'Restaurant') . ".\n\nOrder #: " . $order['order_number'] . "\nTable: " . ($order['table_number'] ?: 'N/A') . "\n\nItems:\n" . implode("\n", $itemLines) . "\n\nTotal: " . $currency . number_format($order['total_amount'], 2) . "\n\nWe'll have it ready soon! Thank you!";
                            $whatsappPhone = preg_replace('/\D/', '', $order['customer_phone']);
                            if (strlen($whatsappPhone) === 10) $whatsappPhone = '91' . $whatsappPhone;
                            $whatsappUrl = 'https://wa.me/' . $whatsappPhone . '?text=' . rawurlencode($msgText);
                        ?>
                        · <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" style="color:var(--primary);"><?= htmlspecialchars($order['customer_phone']) ?></a>
                        <a href="<?= $whatsappUrl ?>" target="_blank" title="Send WhatsApp Confirmation" style="display:inline-flex;align-items:center;gap:3px;background:#25D366;color:white;padding:2px 8px;border-radius:6px;font-size:11px;text-decoration:none;margin-left:4px;">
                            <i class="fab fa-whatsapp"></i> Send
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($order['customer_address']): ?>
                    <div style="font-size:11px; color:var(--text-light); margin-bottom:8px;">
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($order['customer_address']) ?>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>


                    <div class="order-items-list">
                        <?php foreach ($orderItems as $oi): ?>
                        <div class="order-item-line">
                            <span><?= $oi['quantity'] ?>× <?= htmlspecialchars($oi['item_name']) ?></span>
                            <span><?= formatCurrency($oi['total_price']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="order-total-line">
                        <span>Total</span>
                        <span><?= formatCurrency($order['total_amount']) ?></span>
                    </div>

                    <?php if ($order['order_type'] === 'delivery'): ?>
                    <select class="rider-select" onchange="assignRider(<?= $order['id'] ?>, this.value)">
                        <option value="">-- Assign Rider --</option>
                        <?php foreach ($riders as $rider): ?>
                        <option value="<?= $rider['id'] ?>" <?= $order['rider_id'] == $rider['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rider['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>

                <div class="order-card-footer">
                    <?php
                    $nextActions = [
                        'received'   => ['status'=>'preparing',  'label'=>'Mark Preparing',  'class'=>'btn-orange', 'icon'=>'fa-fire'],
                        'preparing'  => ['status'=>'ready',      'label'=>'Food Ready',       'class'=>'btn-blue',   'icon'=>'fa-check-circle'],
                        'ready'      => ['status'=> ($order['order_type']==='delivery' ? 'dispatched' : 'settled'), 'label'=>($order['order_type']==='delivery' ? 'Mark Dispatched' : 'Settle'), 'class'=>($order['order_type']==='delivery' ? 'btn-blue' : 'btn-primary'), 'icon'=>($order['order_type']==='delivery' ? 'fa-motorcycle' : 'fa-check')],
                        'dispatched' => ['status'=>'settled',     'label'=>'Settle Order',     'class'=>'btn-primary','icon'=>'fa-check'],
                    ];
                    ?>
                    <?php if (isset($nextActions[$order['status']])): $act = $nextActions[$order['status']]; ?>
                    <button class="btn <?= $act['class'] ?> btn-sm"
                            onclick="updateStatus(<?= $order['id'] ?>, '<?= $act['status'] ?>', this)">
                        <i class="fas <?= $act['icon'] ?>"></i> <?= $act['label'] ?>
                    </button>
                    <?php endif; ?>
                    <button class="btn btn-outline btn-sm" onclick="openSettleModal(<?= $order['id'] ?>, '<?= addslashes($order['order_number']) ?>', <?= $order['total_amount'] ?>)">
                        <i class="fas fa-dollar-sign"></i> Settle
                    </button>
                    <button class="btn btn-outline btn-sm" style="color:var(--accent-blue);border-color:var(--accent-blue);" title="Print Bill"
                            onclick="printOrderBill(<?= $order['id'] ?>, '<?= addslashes($order['order_number']) ?>')">
                        <i class="fas fa-print"></i> Bill
                    </button>
                    <button class="btn btn-red btn-sm" onclick="cancelOrder(<?= $order['id'] ?>)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Settlement Modal -->
<div class="modal-overlay" id="settleModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--accent-orange);"><i class="fas fa-dollar-sign"></i></div>
            <h3>Settle Order</h3>
            <button class="modal-close" onclick="closeModal('settleModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div id="settleOrderSummary"></div>
            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">Payment Method</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;" id="paymentMethodGroup">
                    <label class="payment-btn active" data-method="cash" onclick="selectPayment(this,'cash')">
                        <i class="fas fa-money-bill-wave"></i> Cash
                    </label>
                    <label class="payment-btn" data-method="upi" onclick="selectPayment(this,'upi')">
                        <i class="fas fa-qrcode"></i> UPI
                    </label>
                    <label class="payment-btn" data-method="card" onclick="selectPayment(this,'card')">
                        <i class="fas fa-credit-card"></i> Card
                    </label>
                    <label class="payment-btn" data-method="other" onclick="selectPayment(this,'other')">
                        <i class="fas fa-ellipsis-h"></i> Other
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('settleModal')">Cancel</button>
            <button class="btn btn-primary btn-lg" onclick="finalSettle()" id="settleBtn">
                <i class="fas fa-check-circle"></i> Settle Order
            </button>
        </div>
    </div>
</div>



<style>
.payment-btn {
    padding: 14px;
    text-align: center;
    border: 2px solid var(--border);
    border-radius: var(--radius-sm);
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-mid);
    transition: var(--transition);
    user-select: none;
    display: block;
}
.payment-btn i { display: block; font-size: 20px; margin-bottom: 6px; }
.payment-btn:hover { border-color: var(--primary); color: var(--primary); }
.payment-btn.active { border-color: var(--primary); background: var(--primary-light); color: var(--primary); }
.settle-total-highlight { background:var(--primary-light); border-radius:var(--radius-sm); padding:12px 16px; text-align:center; margin-top:14px; }
.settle-total-highlight .amount { font-size:28px; font-weight:800; color:var(--primary); }
.settle-total-highlight .label  { font-size:12px; color:var(--text-light); }
.filter-bar .btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
</style>

<script>
let settleOrderId = null;
let selectedPaymentMethod = 'cash';

function filterOrders(btn, status) {
    document.querySelectorAll('.filter-bar .btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.order-card').forEach(card => {
        card.style.display = (status === 'all' || card.dataset.status === status) ? '' : 'none';
    });
}

async function updateStatus(orderId, newStatus, btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span>';
    try {
        const res = await fetch('<?= BASE_URL ?>/api/update_status.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ order_id: orderId, status: newStatus })
        });
        const data = await res.json();
        if (data.success) {
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message, 'error');
            btn.disabled = false;
        }
    } catch(e) {
        showToast('Network error!', 'error');
        btn.disabled = false;
    }
}

async function cancelOrder(orderId) {
    if (!confirm('Cancel this order?')) return;
    const res = await fetch('<?= BASE_URL ?>/api/update_status.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ order_id: orderId, status: 'cancelled' })
    });
    const data = await res.json();
    if (data.success) location.reload();
    else showToast(data.message, 'error');
}

async function printOrderBill(orderId, orderNum) {
    const res  = await fetch('<?= BASE_URL ?>/api/get_order_detail.php?order_id=' + orderId);
    const data = await res.json();
    if (!data.success) { showToast('Failed to load order!', 'error'); return; }

    const o       = data.order;
    const sym     = '<?= getSetting('currency_symbol','₹') ?>';
    const taxRate = <?= (float)getSetting('tax_rate','5') ?>;
    const restName = '<?= addslashes(getSetting('restaurant_name','Restaurant')) ?>';
    const now     = new Date();
    const dateStr = now.toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'});
    const timeStr = now.toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit'});

    const typeLabel = {dine_in:'Dine In', takeaway:'Take Away', delivery:'Delivery'}[o.order_type] || o.order_type;

    const itemRows = data.items.map(i => `<tr>
        <td style="padding:3px 2px;">${i.item_name}</td>
        <td style="text-align:center;padding:3px 2px;">${i.quantity}</td>
        <td style="text-align:right;padding:3px 2px;">${parseFloat(i.item_price).toFixed(2)}</td>
        <td style="text-align:right;padding:3px 2px;font-weight:600;">${parseFloat(i.total_price).toFixed(2)}</td>
    </tr>`).join('');

    const subtotal    = parseFloat(o.subtotal    || 0);
    const discountAmt = parseFloat(o.discount_amount || 0);
    const taxAmt      = parseFloat(o.tax_amount  || 0);
    const totalAmt    = parseFloat(o.total_amount || 0);

    const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bill</title>
    <style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Courier New',Courier,monospace;font-size:12px;width:80mm;padding:14px 12px;color:#000;}
    .r-name{text-align:center;font-size:16px;font-weight:bold;line-height:1.4;margin-bottom:4px;}
    h4{text-align:center;font-size:13px;border:1px solid #000;padding:4px 8px;margin:8px 0;letter-spacing:2px;}
    .meta{display:flex;justify-content:space-between;margin:3px 0;font-size:11px;}
    .dashed{border-top:1px dashed #000;margin:7px 0;}
    table{width:100%;border-collapse:collapse;font-size:12px;}
    thead tr{border-bottom:1px solid #000;}
    th{font-size:10px;padding:3px 2px;text-align:left;font-weight:bold;}
    .tot-row{display:flex;justify-content:space-between;padding:2px 0;font-size:12px;}
    .grand{display:flex;justify-content:space-between;font-size:14px;font-weight:bold;
           border-top:2px solid #000;border-bottom:2px solid #000;padding:5px 0;margin:5px 0;letter-spacing:0.5px;}
    .footer{text-align:center;font-size:10px;margin-top:12px;line-height:2;}
    @page{margin:0;size:80mm auto;}
    </style></head><body>
    <div class="r-name">${restName}</div>
    <h4>INVOICE</h4>
    <div class="meta"><span>Bill No: <b>${orderNum}</b></span><span>Date: ${dateStr}</span></div>
    <div class="meta"><span>Time: ${timeStr}</span><span>Type: <b>${typeLabel}</b></span></div>
    ${o.table_number ? `<div class="meta"><span>Table: <b>${o.table_number}</b></span></div>` : ''}
    ${o.customer_name ? `<div class="meta"><span>Customer: <b>${o.customer_name}</b></span><span>${o.customer_phone || ''}</span></div>` : ''}
    <div class="dashed"></div>
    <table>
        <thead><tr>
            <th>Item</th>
            <th style="text-align:center;">Qty</th>
            <th style="text-align:right;">Rate</th>
            <th style="text-align:right;">Amt(${sym})</th>
        </tr></thead>
        <tbody>${itemRows}</tbody>
    </table>
    <div class="dashed"></div>
    <div class="tot-row"><span>Subtotal</span><span>${sym}${subtotal.toFixed(2)}</span></div>
    ${discountAmt > 0 ? `<div class="tot-row" style="color:#c00;"><span>Discount</span><span>- ${sym}${discountAmt.toFixed(2)}</span></div>` : ''}
    <div class="tot-row"><span>Tax (${taxRate}%)</span><span>${sym}${taxAmt.toFixed(2)}</span></div>
    <div class="grand"><span>TOTAL PAYABLE</span><span>${sym}${totalAmt.toFixed(2)}</span></div>
    <div class="footer">*** Thank You for Visiting ***<br>${restName}</div>
    </body></html>`;

    const p = window.open('', 'BILL_' + orderId, 'width=440,height=660');
    p.document.write(html);
    p.document.close();
    setTimeout(() => { p.print(); p.close(); }, 500);
}

async function assignRider(orderId, riderId) {
    if (!riderId) return;
    await fetch('<?= BASE_URL ?>/api/update_status.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ order_id: orderId, status: 'dispatched', rider_id: riderId })
    });
    showToast('Rider assigned!');
}

function openSettleModal(orderId, orderNum, total) {
    settleOrderId = orderId;
    selectedPaymentMethod = 'cash';
    document.querySelectorAll('.payment-btn').forEach(b => b.classList.remove('active'));
    document.querySelector('.payment-btn[data-method="cash"]').classList.add('active');
    document.getElementById('settleOrderSummary').innerHTML = `
        <p style="color:var(--text-mid); font-size:13px;">Order: <strong>${orderNum}</strong></p>
        <div class="settle-total-highlight">
            <div class="amount">₹${parseFloat(total).toFixed(2)}</div>
            <div class="label">Total Payable</div>
        </div>
    `;
    openModal('settleModal');
}

function selectPayment(el, method) {
    selectedPaymentMethod = method;
    document.querySelectorAll('.payment-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
}

async function finalSettle() {
    if (!settleOrderId) return;
    const btn = document.getElementById('settleBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Settling...';
    try {
        const res = await fetch('<?= BASE_URL ?>/api/settle_order.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ order_id: settleOrderId, payment_method: selectedPaymentMethod })
        });
        const data = await res.json();
        if (data.success) {
            closeModal('settleModal');
            showToast('Order settled!');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Failed!', 'error');
        }
    } catch(e) { showToast('Network error!','error'); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check-circle"></i> Settle Order';
}

function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

function refreshPage() { location.reload(); }

// =====================================================
// LIVE POLLING — refreshes orders without full page reload
// =====================================================
let _pollInterval  = 15;  // seconds between server polls
let _pollCountdown = _pollInterval;
let _reloadedOnce  = false;  // prevent repeated full reload for empty state
let _knownOrderIds = new Set(
    [...document.querySelectorAll('.order-card')].map(c => c.id)
);

// Static live indicator — no per-second subtitle rewrite
const _subtitle = document.querySelector('.topbar-subtitle');
if (_subtitle) {
    _subtitle.innerHTML =
        `<span style="display:inline-flex;align-items:center;gap:6px;">
            <span style="width:8px;height:8px;border-radius:50%;background:var(--primary);
                animation:livePulse 1.2s infinite;display:inline-block;"></span>
            Live order tracking · Auto-refreshes every ${_pollInterval}s
        </span>`;
}

function _tick() {
    _pollCountdown--;
    if (_pollCountdown <= 0) {
        _pollCountdown = _pollInterval;
        _fetchOrders();
    }
}

async function _fetchOrders() {
    try {
        const res  = await fetch('<?= BASE_URL ?>/api/get_orders.php?t=' + Date.now());
        const data = await res.json();
        if (!data.success) return;

        const grid       = document.getElementById('ordersGrid');
        const activeFilt = document.querySelector('.filter-bar .btn.active')?.textContent.trim().toLowerCase() || 'all';

        // Track which ids come back from server
        const serverIds = new Set(data.cards.map(c => 'card-' + c.id));

        // Remove cards that are gone (settled/cancelled)
        _knownOrderIds.forEach(domId => {
            if (!serverIds.has(domId)) {
                const el = document.getElementById(domId);
                if (el) { el.style.animation = 'fadeOutCard 0.4s forwards'; setTimeout(() => el?.remove(), 400); }
                _knownOrderIds.delete(domId);
            }
        });

        // Add new cards / update existing
        let newCount = 0;
        if (grid) {
            data.cards.forEach(card => {
                const domId = 'card-' + card.id;
                const existing = document.getElementById(domId);
                if (!existing) {
                    // New card — insert and animate
                    const tmp = document.createElement('div');
                    tmp.innerHTML = card.html.trim();
                    const newEl = tmp.firstElementChild;
                    newEl.style.animation = 'fadeInCard 0.4s ease';
                    grid.prepend(newEl);
                    _knownOrderIds.add(domId);
                    newCount++;
                } else {
                    // Update time badge only (preserve user interaction on buttons)
                    const tmpU = document.createElement('div');
                    tmpU.innerHTML = card.html.trim();
                    const updEl = tmpU.querySelector('.order-time');
                    const curTime = existing.querySelector('.order-time');
                    if (updEl && curTime) curTime.innerHTML = updEl.innerHTML;
                    // Update status badge if changed
                    if (existing.dataset.status !== card.status) {
                        existing.dataset.status = card.status;
                        // Full refresh this card
                        const tmpF = document.createElement('div');
                        tmpF.innerHTML = card.html.trim();
                        existing.replaceWith(tmpF.firstElementChild);
                    }
                }
            });
        } else if (data.count > 0 && !_reloadedOnce) {
            // Was empty state and new orders have arrived — reload once to show the grid
            _reloadedOnce = true;
            location.reload(); return;
        }

        // Update count badge (targeted by unique id, not generic .tag.tag-green)
        const badge = document.getElementById('activeOrderCount');
        if (badge) badge.textContent = data.count + ' Active';

        // Re-apply current filter
        if (activeFilt !== 'all') {
            document.querySelectorAll('.order-card').forEach(c => {
                c.style.display = (c.dataset.status === activeFilt) ? '' : 'none';
            });
        }

        if (newCount > 0) {
            showToast(`🔔 ${newCount} new order${newCount > 1 ? 's' : ''} arrived!`, 'success');
        }
    } catch(e) { /* silent fail — will retry */ }
}

// Kick off the 1-second tick
setInterval(_tick, 1000);


function showToast(msg, type='success') {
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;background:${type==='error'?'var(--accent-red)':'var(--primary)'};color:#fff;padding:12px 20px;border-radius:var(--radius-sm);font-size:13px;font-weight:600;box-shadow:var(--shadow-lg);display:flex;align-items:center;gap:8px;animation:slideInToast 0.3s ease;`;
    t.innerHTML = `<i class="fas ${type==='error'?'fa-exclamation-circle':'fa-check-circle'}"></i> ${msg}`;
    document.body.appendChild(t);
    setTimeout(()=>{ t.style.animation='slideOutToast 0.3s ease forwards'; setTimeout(()=>t.remove(),300); },2500);
}
</script>
<style>
@keyframes slideInToast  { from{transform:translateX(120%);opacity:0} to{transform:none;opacity:1} }
@keyframes slideOutToast { from{transform:none;opacity:1} to{transform:translateX(120%);opacity:0} }
@keyframes fadeInCard    { from{opacity:0;transform:translateY(-12px)} to{opacity:1;transform:none} }
@keyframes fadeOutCard   { from{opacity:1;transform:scale(1)} to{opacity:0;transform:scale(0.95)} }
@keyframes livePulse     { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(1.3)} }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
