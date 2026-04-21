<?php
require_once __DIR__ . '/config/config.php';

$db = getDB();

$restaurantId = getRestaurantId();

// Fetch categories (excluding "All Items" which is id=1)
$catStmt = $db->prepare("SELECT * FROM categories WHERE restaurant_id = ? AND is_active=1 ORDER BY sort_order");
$catStmt->execute([$restaurantId]);
$categories = $catStmt->fetchAll();

// Fetch all available menu items
$menuItemsStmt = $db->prepare("
    SELECT m.*, c.name as category_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.id
    WHERE m.restaurant_id = ? AND m.is_available = 1
    ORDER BY m.category_id, m.sort_order
");
$menuItemsStmt->execute([$restaurantId]);
$menuItems = $menuItemsStmt->fetchAll();

// Fetch tables for new order modal
$tablesStmt = $db->prepare("SELECT * FROM restaurant_tables WHERE restaurant_id = ? AND is_active=1 ORDER BY table_number");
$tablesStmt->execute([$restaurantId]);
$tables = $tablesStmt->fetchAll();

// Fetch recent customer phone numbers for datalist
$recentPhonesStmt = $db->prepare("SELECT DISTINCT phone FROM customers WHERE restaurant_id = ? ORDER BY created_at DESC LIMIT 50");
$recentPhonesStmt->execute([$restaurantId]);
$recentPhones = $recentPhonesStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'POS Terminal';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
define('POS_VIEW', true);
require_once __DIR__ . '/includes/announcement_bar.php';
?>

<div class="main-content">
    <!-- Top Bar -->
    <div class="topbar">
        <button class="mobile-nav-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-title-wrapper">
            <div class="topbar-title"><i class="fas fa-cash-register text-primary"></i> POS Terminal</div>
        </div>
        
        <div class="search-box d-none-mobile">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="menuSearch" placeholder="Search menu item...">
        </div>

        <button class="btn btn-primary take-order-btn" onclick="openNewOrderModal()">
            <i class="fas fa-plus"></i> <span class="d-none-mobile">Take Order</span>
        </button>
    </div>

    <!-- POS Layout -->
    <div class="pos-layout">
        <!-- Left + Center: Menu -->
        <div class="pos-menu-panel">
            <!-- Category Tabs -->
            <div class="category-bar" id="categoryBar">
                <?php foreach ($categories as $cat): ?>
                <div class="cat-tab <?= $cat['id'] == 1 ? 'active' : '' ?>"
                     data-cat="<?= $cat['id'] == 1 ? 'all' : $cat['id'] ?>"
                     onclick="filterCategory(this, '<?= $cat['id'] == 1 ? 'all' : $cat['id'] ?>')">
                    <i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i>
                    <?= htmlspecialchars($cat['name']) ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Menu Grid -->
            <div class="menu-grid-wrapper">
                <div class="menu-grid" id="menuGrid">
                    <?php foreach ($menuItems as $item): ?>
                    <div class="menu-card <?= !$item['is_available'] ? 'unavailable' : '' ?>"
                         data-cat="<?= $item['category_id'] ?>"
                         data-name="<?= strtolower(htmlspecialchars($item['name'])) ?>"
                         data-id="<?= $item['id'] ?>"
                         onclick="addToCart(<?= $item['id'] ?>, '<?= addslashes($item['name']) ?>', <?= $item['price'] ?>, <?= $item['is_veg'] ?>)">
                        <div class="menu-card-img">
                            <?php if ($item['image'] && file_exists(__DIR__ . '/assets/uploads/' . $item['image'])): ?>
                                <img src="<?= BASE_URL ?>/assets/uploads/<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                            <?php else: ?>
                                <i class="fas <?= $item['is_veg'] ? 'fa-leaf' : 'fa-drumstick-bite' ?>" style="font-size:36px; color:<?= $item['is_veg'] ? 'var(--primary)' : '#e74c3c' ?>"></i>
                            <?php endif; ?>
                        </div>
                        <?php if (!$item['is_available']): ?>
                        <span class="unavailable-tag">Unavailable</span>
                        <?php endif; ?>
                        <div class="menu-card-body">
                            <div class="menu-card-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="menu-card-price"><?= formatCurrency($item['price']) ?></div>
                        </div>
                        <div class="menu-card-footer">
                            <span class="veg-dot <?= $item['is_veg'] ? 'veg' : 'non-veg' ?>"></span>
                            <button class="add-btn" onclick="event.stopPropagation(); addToCart(<?= $item['id'] ?>, '<?= addslashes($item['name']) ?>', <?= $item['price'] ?>, <?= $item['is_veg'] ?>)">+</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Cart Panel -->
        <div class="pos-cart-panel">
            <div class="cart-header">
                <i class="fas fa-shopping-cart text-primary" style="font-size:16px;"></i>
                <div class="cart-header-title">Current Order</div>
                <div id="cartOrderTypeBadge" class="cart-order-type"></div>
                <button class="modal-close" onclick="toggleCart()" style="display:none; position:relative; top:0; right:0; margin-left:10px;"><i class="fas fa-times"></i></button>
            </div>

            <div id="cartEmpty" class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <p>No items added yet</p>
                <p style="font-size:11px;">Click "Take Order" to start</p>
            </div>
            <div class="cart-items" id="cartItems"></div>

            <div class="cart-notes">
                <label>Order Notes</label>
                <textarea id="orderNotes" placeholder="Add special instructions..."></textarea>
            </div>

            <!-- Discount -->
            <div style="padding: 0 16px 6px;">
                <label class="form-label" style="font-size:11px;">Discount</label>
                <div class="discount-input-row">
                    <input type="number" id="discountValue" placeholder="0" min="0" step="0.01" oninput="recalcTotals()">
                    <select id="discountType" onchange="recalcTotals()">
                        <option value="fixed">₹ Fixed</option>
                        <option value="percent">% Percent</option>
                    </select>
                </div>
            </div>

            <!-- Totals -->
            <div class="cart-totals" id="cartTotals">
                <div class="total-row">
                    <span class="label">Subtotal</span>
                    <span class="value" id="cartSubtotal"><?= getSetting('currency_symbol','₹') ?>0.00</span>
                </div>
                <div class="total-row discount-row" id="discountRow" style="display:none;">
                    <span class="label">Discount</span>
                    <span class="value" id="cartDiscount">-<?= getSetting('currency_symbol','₹') ?>0.00</span>
                </div>
                <div class="total-row">
                    <span class="label"><?= getSetting('tax_label','GST') ?> (<?= getSetting('tax_rate','5') ?>%)</span>
                    <span class="value" id="cartTax"><?= getSetting('currency_symbol','₹') ?>0.00</span>
                </div>
                <div class="total-row grand-total">
                    <span class="label">Payable</span>
                    <span class="value" id="cartTotal"><?= getSetting('currency_symbol','₹') ?>0.00</span>
                </div>
            </div>

            <div class="cart-actions" style="flex-wrap:wrap;">
                <button class="btn btn-outline btn-sm" onclick="printKOT()" id="kotBtn" disabled>
                    <i class="fas fa-fire"></i> KOT
                </button>
                <button class="btn btn-outline btn-sm" onclick="printBill()" id="billBtn" disabled style="color:var(--accent-blue);border-color:var(--accent-blue);">
                    <i class="fas fa-file-invoice"></i> Bill
                </button>
                <button class="btn btn-primary" onclick="placeOrder()" id="placeOrderBtn" disabled style="flex:2;">
                    <i class="fas fa-check"></i> Place Order
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Cart Toggle FAB -->
    <button class="btn btn-primary" id="mobileCartToggleBtn" onclick="toggleCart()" 
            style="display:none; position:fixed; bottom:80px; right:20px; z-index:100; width:56px; height:56px; border-radius:50%; justify-content:center; align-items:center; box-shadow: var(--shadow-lg);">
        <i class="fas fa-shopping-basket" style="font-size:20px;"></i>
        <span id="mobileCartCount" class="menu-badge" style="position:absolute; top:-5px; right:-5px; border:2px solid #fff; display:none;">0</span>
    </button>
</div>

<!-- ================================================
     MODAL: New Order
================================================ -->
<div class="modal-overlay" id="newOrderModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;"><i class="fas fa-plus"></i></div>
            <h3>New Order</h3>
            <button class="modal-close" onclick="closeModal('newOrderModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Order Type</label>
                <div id="orderTypeGroup" style="display:flex; gap:10px;">
                    <?php if (isFeatureEnabled('dine_in')): ?>
                    <label class="type-select-btn" data-type="dine_in" onclick="selectOrderType(this, 'dine_in')">
                        <i class="fas fa-chair"></i> Dine In
                    </label>
                    <?php endif; ?>

                    <?php if (isFeatureEnabled('takeaway')): ?>
                    <label class="type-select-btn" data-type="takeaway" onclick="selectOrderType(this, 'takeaway')">
                        <i class="fas fa-shopping-bag"></i> Take Away
                    </label>
                    <?php endif; ?>

                    <?php if (isFeatureEnabled('delivery')): ?>
                    <label class="type-select-btn" data-type="delivery" onclick="selectOrderType(this, 'delivery')">
                        <i class="fas fa-motorcycle"></i> Delivery
                    </label>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Table selection (dine in) -->
            <div class="form-group" id="tableGroup">
                <label class="form-label">Select Table</label>
                <div id="tableGrid" style="display:grid; grid-template-columns: repeat(5,1fr); gap:8px;">
                    <?php foreach ($tables as $t): ?>
                    <label class="table-select-btn" data-table="<?= $t['id'] ?>"
                           onclick="selectTable(this, <?= $t['id'] ?>)">
                        <?= htmlspecialchars($t['table_number']) ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Customer info -->
            <div class="form-group">
                <label class="form-label">Customer Name <span style="color:var(--accent-red);">*</span></label>
                <input type="text" class="form-control" id="newCustName" placeholder="Enter customer name">
            </div>
            <div class="form-group" id="phoneGroup">
                <label class="form-label">Phone Number <span style="color:var(--accent-red);">*</span></label>
                <input type="tel" class="form-control" id="newCustPhone" placeholder="Enter phone number" list="phoneList">
                <datalist id="phoneList">
                    <?php foreach ($recentPhones as $phone): ?>
                    <option value="<?= htmlspecialchars($phone) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group" id="addressGroup" style="display:none;">
                <label class="form-label">Delivery Address <span style="color:var(--accent-red);">*</span></label>
                <textarea class="form-control" id="newCustAddress" rows="2" placeholder="Enter delivery address" style="resize:none;height:60px;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('newOrderModal')">Cancel</button>
            <button class="btn btn-primary" onclick="confirmNewOrder()">
                <i class="fas fa-arrow-right"></i> Continue
            </button>
        </div>
    </div>
</div>

<!-- ================================================
     MODAL: Settlement
================================================ -->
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

<!-- KOT Print Area (hidden) -->
<div class="kot-print-area" id="kotPrintArea" style="display:none;"></div>

<style>
/* POS UI Overrides & Extra Classes */
.type-select-btn {
    flex: 1; padding: 10px; text-align: center; border: 2px solid var(--border);
    border-radius: var(--radius-sm); cursor: pointer; font-size: 12px;
    font-weight: 600; color: var(--text-mid); transition: var(--transition); user-select: none;
}
.type-select-btn.active { border-color: var(--primary); background: var(--primary-light); color: var(--primary); }
.type-select-btn i { display: block; font-size: 18px; margin-bottom: 5px; }

.table-select-btn {
    padding: 10px 4px; text-align: center; border: 2px solid var(--border);
    border-radius: var(--radius-sm); cursor: pointer; font-size: 12px;
    font-weight: 700; color: var(--text-mid); transition: var(--transition); user-select: none;
}
.table-select-btn.active { border-color: var(--primary); background: var(--primary); color: #fff; }

.payment-btn {
    padding: 14px; border: 2px solid var(--border); border-radius: var(--radius-sm);
    cursor: pointer; font-size: 13px; font-weight: 600; color: var(--text-mid);
    transition: var(--transition); user-select: none;
}
.payment-btn.active { border-color: var(--primary); background: var(--primary-light); color: var(--primary); }
.payment-btn i { display: block; font-size: 20px; margin-bottom: 6px; }

@keyframes slideInToast  { from { transform: translateX(120%); opacity:0; } to { transform: none; opacity:1; } }
@keyframes slideOutToast { from { transform: none; opacity:1; } to { transform: translateX(120%); opacity:0; } }
@keyframes livePulse     { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(1.3)} }

/* Print Styles */
@media print {
    body > * { display: none !important; }
    #kotPrintArea.kot-visible {
        display: block !important; position: fixed !important; top: 0; left: 0;
        width: 80mm !important; font-family: 'Courier New', Courier, monospace !important;
        font-size: 13px !important; color: #000 !important; background: #fff !important; padding: 8px !important;
    }
}

@media (max-width: 768px) {
    .pos-cart-panel .modal-close { display: flex !important; }
    #mobileCartToggleBtn { display: flex !important; }
}
</style>

<script>
// =================================================
// POS State & Global Constants
// =================================================
// =================================================
// POS State & Global Constants
// =================================================
let cart = [];
let currentOrder = { type: null, tableId: null, tableName: '', customerId: null, customerName: '', customerPhone: '' };
let selectedOrderType = 'dine_in';
let selectedTableId = null;
const taxRate = <?= (float)getSetting('tax_rate', '5') ?>;
const currencySymbol = '<?= getSetting('currency_symbol', '₹') ?>';
let settleOrderId = null;
let selectedPaymentMethod = 'cash';

function toggleCart() {
    const cartPanel = document.querySelector('.pos-cart-panel');
    if (cartPanel) cartPanel.classList.toggle('open');
}

// =================================================
// Category & Search Filters
// =================================================
function filterCategory(el, cat) {
    document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    const q = document.getElementById('menuSearch').value.toLowerCase();
    _applyFilters(cat, q);
}

const searchInput = document.getElementById('menuSearch');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        const activeCat = document.querySelector('.cat-tab.active')?.dataset.cat || 'all';
        _applyFilters(activeCat, this.value.toLowerCase());
    });
}

function _applyFilters(cat, q) {
    document.querySelectorAll('.menu-card').forEach(card => {
        const matchCat = cat === 'all' || card.dataset.cat === cat;
        const matchQ   = q === '' || card.dataset.name.includes(q);
        card.style.display = (matchCat && matchQ) ? '' : 'none';
    });
}

// =================================================
// Cart Management
// =================================================
function addToCart(id, name, price, isVeg) {
    if (!currentOrder.type) { 
        openNewOrderModal(); 
        return; 
    }
    const existing = cart.find(i => i.id === id);
    if (existing) {
        existing.qty++;
    } else {
        cart.push({ id, name, price: parseFloat(price), qty: 1, isVeg: parseInt(isVeg) });
    }
    renderCart();
    showToast(name + ' added to cart');
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) cart = cart.filter(i => i.id !== id);
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(i => i.id !== id);
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItems');
    const emptyEl   = document.getElementById('cartEmpty');

    if (cart.length === 0) {
        container.innerHTML = '';
        emptyEl.style.display = 'flex';
        ['kotBtn','billBtn','placeOrderBtn'].forEach(id => document.getElementById(id).disabled = true);
        const countBadge = document.getElementById('mobileCartCount');
        if (countBadge) countBadge.style.display = 'none';
        recalcTotals();
        return;
    }

    emptyEl.style.display = 'none';
    const totalQty = cart.reduce((s, i) => s + i.qty, 0);
    const countBadge = document.getElementById('mobileCartCount');
    if (countBadge) {
        countBadge.textContent = totalQty;
        countBadge.style.display = 'block';
    }
    let html = '';
    cart.forEach(item => {
        html += `
        <div class="cart-item" id="ci-${item.id}">
            <div style="flex:1; min-width:0;">
                <div class="cart-item-name">${item.name}</div>
                <div class="cart-item-price">${currencySymbol}${item.price.toFixed(2)} each</div>
            </div>
            <div class="qty-control">
                <button class="qty-btn" onclick="updateQty(${item.id}, -1)">&#8722;</button>
                <span class="qty-num">${item.qty}</span>
                <button class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
            </div>
            <div class="cart-item-total">${currencySymbol}${(item.price * item.qty).toFixed(2)}</div>
            <button class="remove-item" onclick="removeFromCart(${item.id})"><i class="fas fa-trash-alt"></i></button>
        </div>`;
    });
    container.innerHTML = html;
    ['kotBtn','billBtn','placeOrderBtn'].forEach(id => document.getElementById(id).disabled = false);
    recalcTotals();
}

function recalcTotals() {
    let subtotal     = cart.reduce((s, i) => s + i.price * i.qty, 0);
    let discountVal  = parseFloat(document.getElementById('discountValue').value) || 0;
    let discountType = document.getElementById('discountType').value;
    let discountAmt  = discountType === 'percent' ? subtotal * discountVal / 100 : Math.min(discountVal, subtotal);
    let taxable      = subtotal - discountAmt;
    let tax          = taxable * taxRate / 100;
    let total        = taxable + tax;

    document.getElementById('cartSubtotal').textContent = currencySymbol + subtotal.toFixed(2);
    document.getElementById('cartTax').textContent      = currencySymbol + tax.toFixed(2);
    document.getElementById('cartTotal').textContent    = currencySymbol + total.toFixed(2);

    const discRow = document.getElementById('discountRow');
    if (discountAmt > 0) {
        discRow.style.display = 'flex';
        document.getElementById('cartDiscount').textContent = '-' + currencySymbol + discountAmt.toFixed(2);
    } else {
        discRow.style.display = 'none';
    }
}

// =================================================
// New Order Flow
// =================================================

function openNewOrderModal() {
    openModal('newOrderModal');
    // Find first enabled type
    const firstTypeBtn = document.querySelector('.type-select-btn');
    if (firstTypeBtn) {
        selectOrderType(firstTypeBtn, firstTypeBtn.dataset.type);
    }
    
    selectedTableId = null;
    ['newCustName','newCustPhone','newCustAddress'].forEach(id => document.getElementById(id).value = '');
    document.querySelectorAll('.table-select-btn').forEach(b => b.classList.remove('active'));
}

function selectOrderType(el, type) {
    selectedOrderType = type;
    document.querySelectorAll('.type-select-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('tableGroup').style.display   = type === 'dine_in' ? '' : 'none';
    document.getElementById('addressGroup').style.display = type === 'delivery' ? '' : 'none';
}

function selectTable(el, tableId) {
    document.querySelectorAll('.table-select-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    selectedTableId = tableId;
}

function confirmNewOrder() {
    const name  = document.getElementById('newCustName').value.trim();
    const phone = document.getElementById('newCustPhone').value.trim();

    if (!name)  { showToast('Customer Name is required!', 'error'); return; }
    if (!phone) { showToast('Phone Number is required!', 'error'); return; }
    if (selectedOrderType === 'dine_in' && !selectedTableId) { showToast('Please select a table!', 'error'); return; }
    if (selectedOrderType === 'delivery' && !document.getElementById('newCustAddress').value.trim()) { showToast('Address is required!', 'error'); return; }

    currentOrder = {
        type: selectedOrderType,
        tableId: selectedTableId,
        customerName: name,
        customerPhone: phone,
        customerAddress: document.getElementById('newCustAddress').value.trim()
    };

    const typeLabels = { dine_in:'Dine In', takeaway:'Take Away', delivery:'Delivery' };
    document.getElementById('cartOrderTypeBadge').innerHTML = `<span class="tag tag-green">${typeLabels[selectedOrderType]}</span>`;

    closeModal('newOrderModal');
    showToast('Order started!', 'success');
}

// =================================================
// Backend Integration
// =================================================
async function placeOrder() {
    if (cart.length === 0) return;
    const btn = document.getElementById('placeOrderBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Placing...';

    // Calculate totals fresh before sending
    const subtotal     = cart.reduce((s,i) => s + i.price*i.qty, 0);
    const discountVal  = parseFloat(document.getElementById('discountValue').value) || 0;
    const discountType = document.getElementById('discountType').value;
    const discountAmt  = discountType === 'percent' ? subtotal*discountVal/100 : Math.min(discountVal, subtotal);
    const taxable      = subtotal - discountAmt;
    const taxAmt       = taxable * taxRate / 100;
    const totalAmt     = taxable + taxAmt;

    const payload = {
        order_type      : currentOrder.type,
        table_id        : currentOrder.tableId,
        staff_id        : window.posStaff ? window.posStaff.id : null,
        customer_name   : currentOrder.customerName,
        customer_phone  : currentOrder.customerPhone,
        customer_address: currentOrder.customerAddress || '',
        notes           : document.getElementById('orderNotes').value,
        subtotal,
        discount_type  : discountType,
        discount_value : discountVal,
        discount_amount: discountAmt,
        tax_amount     : taxAmt,
        total_amount   : totalAmt,
        items: cart.map(i => ({
            menu_item_id: i.id,
            item_name   : i.name,
            item_price  : i.price,
            quantity    : i.qty,
            total_price : parseFloat((i.price * i.qty).toFixed(2))
        }))
    };

    try {
        const res  = await fetch('<?= BASE_URL ?>/api/create_order.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
        const data = await res.json();
        if (data.success) {
            showToast('Order #' + data.order_number + ' placed!', 'success');
            
            // WhatsApp confirmation
            if (payload.customer_phone) {
                const restName = '<?= addslashes(getSetting("restaurant_name","Restaurant")) ?>';
                const sym = currencySymbol;
                const itemSummary = payload.items.map(i => `- ${i.item_name} x${i.quantity} (${sym}${Number(i.total_price).toFixed(2)})`).join('\n');
                const msg = `Hi ${payload.customer_name || 'Customer'}! 🎉\nYour order has been received at ${restName}.\n\nOrder #: ${data.order_number}\n\nItems:\n${itemSummary}\n\nTotal: ${sym}${Number(payload.total_amount).toFixed(2)}\n\nWe'll have it ready soon! Thank you! 🙏`;
                let phone = payload.customer_phone.replace(/\D/g, '');
                if (phone.length === 10) phone = '91' + phone;
                const waUrl = `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
                // Show a persistent toast with WhatsApp link
                const waTip = document.createElement('div');
                waTip.style.cssText = 'position:fixed;bottom:72px;right:24px;z-index:9999;background:#25D366;color:#fff;padding:12px 20px;border-radius:10px;font-size:13px;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.15);cursor:pointer;display:flex;align-items:center;gap:8px;';
                waTip.innerHTML = `<i class="fab fa-whatsapp" style="font-size:18px;"></i> Send WhatsApp Confirmation`;
                waTip.onclick = () => { window.open(waUrl, '_blank'); waTip.remove(); };
                document.body.appendChild(waTip);
                setTimeout(() => waTip?.remove(), 10000);
            }

            cart = [];
            currentOrder = { type: null, tableId: null, customerName: '', customerPhone: '' };
            ['cartOrderTypeBadge','orderNotes','discountValue'].forEach(id => {
                const el = document.getElementById(id);
                if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') el.value = '';
                else el.innerHTML = '';
            });
            renderCart();
        } else {
            showToast(data.message || 'Error!', 'error');
        }
    } catch(e) { showToast('Network Error!', 'error'); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check"></i> Place Order';
}

// =================================================
// Printing (KOT & Bill)
// =================================================
function printKOT() {
    if (cart.length === 0) return;
    const items = cart.map(i => `<tr><td style="padding:4px 0;">${i.qty} &times; ${i.name}</td></tr>`).join('');
    const html = `<html><body style="font-family:monospace;width:80mm;padding:10px;">
        <h2 style="text-align:center;">KOT</h2>
        <div style="border-top:1px dashed #000;margin:5px 0;"></div>
        <div>Type: ${currentOrder.type}</div>
        ${currentOrder.tableId ? `<div>Table: ${document.querySelector('.table-select-btn.active')?.textContent.trim()}</div>` : ''}
        <div style="border-top:1px dashed #000;margin:5px 0;"></div>
        <table>${items}</table>
    </body></html>`;
    _doPrint(html, 'KOT_Print');
}

function printBill() {
    if (cart.length === 0) return;
    const now     = new Date();
    const dateStr = now.toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'});
    const timeStr = now.toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit'});

    // Compute totals from cart
    const subtotal   = cart.reduce((s, i) => s + i.price * i.qty, 0);
    const discountEl = document.getElementById('discountValue');
    const discountTypeEl = document.getElementById('discountType');
    const discountVal  = parseFloat(discountEl?.value) || 0;
    const discountType = discountTypeEl?.value || 'flat';
    const discountAmt  = discountType === 'percent' ? subtotal * discountVal / 100 : Math.min(discountVal, subtotal);
    const taxAmt       = (subtotal - discountAmt) * taxRate / 100;
    const totalAmt     = (subtotal - discountAmt) + taxAmt;

    const sym = currencySymbol;
    const restName = '<?= addslashes(getSetting('restaurant_name','Restaurant')) ?>';

    const typeLabel = {dine_in:'Dine In', takeaway:'Take Away', delivery:'Delivery'}[currentOrder.type] || (currentOrder.type || '');
    const tableText = currentOrder.tableId
        ? (document.querySelector('.table-select-btn.active')?.textContent.trim() || '')
        : '';

    const itemRows = cart.map(i => {
        const lt = i.price * i.qty;
        return `<tr>
            <td style="padding:3px 2px;">${i.name}</td>
            <td style="text-align:center;padding:3px 2px;">${i.qty}</td>
            <td style="text-align:right;padding:3px 2px;">${i.price.toFixed(2)}</td>
            <td style="text-align:right;padding:3px 2px;font-weight:600;">${lt.toFixed(2)}</td>
        </tr>`;
    }).join('');

    const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bill</title>
    <style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Courier New',Courier,monospace;font-size:12px;width:80mm;padding:14px 12px;color:#000;}
    .r-name{text-align:center;font-size:16px;font-weight:bold;line-height:1.4;margin-bottom:4px;}
    h4{text-align:center;font-size:13px;border:1px solid #000;padding:4px 8px;margin:8px 0;letter-spacing:2px;}
    .meta{display:flex;justify-content:space-between;margin:3px 0;font-size:11px;}
    .dashed{border-top:1px dashed #000;margin:7px 0;}
    .solid{border-top:2px solid #000;margin:4px 0;}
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
    <div class="meta"><span>Bill No: <b>-</b></span><span>Date: ${dateStr}</span></div>
    <div class="meta"><span>Time: ${timeStr}</span><span>Type: <b>${typeLabel}</b></span></div>
    ${tableText ? `<div class="meta"><span>Table: <b>${tableText}</b></span></div>` : ''}
    ${currentOrder.customerName ? `<div class="meta"><span>Customer: <b>${currentOrder.customerName}</b></span><span>${currentOrder.customerPhone || ''}</span></div>` : ''}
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
    <div class="tot-row"><span>Tax (<?= getSetting('tax_rate','5') ?>%)</span><span>${sym}${taxAmt.toFixed(2)}</span></div>
    <div class="grand"><span>TOTAL PAYABLE</span><span>${sym}${totalAmt.toFixed(2)}</span></div>
    <div class="footer">*** Thank You for Visiting ***<br>${restName}</div>
    </body></html>`;
    _doPrint(html, 'Bill_Print');
}

function _doPrint(html, title) {
    const p = window.open('', title, 'width=400,height=600');
    p.document.write(html);
    p.document.close();
    setTimeout(() => { p.print(); p.close(); }, 500);
}

// =================================================
// Live Menu Refresh
// =================================================
let _menuFingerprint = '<?= md5(json_encode(array_column($menuItems,'id'))) ?>';
setInterval(async () => {
    try {
        const res = await fetch('<?= BASE_URL ?>/api/get_menu.php?t=' + Date.now());
        const data = await res.json();
        if (!data.success) return;
        const fp = btoa(data.items.map(i => i.id + ':' + i.is_available).join(','));
        if (fp === _menuFingerprint) return;
        _menuFingerprint = fp;
        location.reload(); // Simple reload for menu changes to ensure consistency
    } catch(e) {}
}, 30000);

// =================================================
// UI Utilities
// =================================================
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});
function showToast(msg, type='success') {
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;background:${type==='error'?'var(--accent-red)':'var(--primary)'};color:#fff;padding:12px 20px;border-radius:var(--radius-sm);font-size:13px;font-weight:600;box-shadow:var(--shadow-lg);display:flex;align-items:center;gap:8px;animation:slideInToast 0.3s ease;`;
    t.innerHTML = `<i class="fas ${type==='error'?'fa-exclamation-circle':'fa-check-circle'}"></i> ${msg}`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.animation='slideOutToast 0.3s ease forwards'; setTimeout(()=>t.remove(), 300); }, 2500);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
