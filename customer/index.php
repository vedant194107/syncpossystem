<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Get table ID from URL
$tableId = $_GET['t'] ?? null;
$tableNumber = "Unknown";

if ($tableId) {
    $stmt = $db->prepare("SELECT table_number FROM restaurant_tables WHERE id = ?");
    $stmt->execute([$tableId]);
    $tableNumber = $stmt->fetchColumn() ?: "Unknown";
}

// Fetch categories and items
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$menuItems  = $db->query("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY name")->fetchAll();

$itemsByCategory = [];
foreach ($menuItems as $item) {
    $itemsByCategory[$item['category_id']][] = $item;
}

$restName = getSetting('restaurant_name', 'SpiceGarden');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($restName) ?> - Online Menu</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/customer.css">
</head>
<body>

    <header class="customer-header">
        <div class="restaurant-info">
            <h1><?= htmlspecialchars($restName) ?></h1>
            <p style="font-size:12px; color:var(--text-muted)">Welcome! Place your order below.</p>
        </div>
        <?php if ($tableId): ?>
        <div class="table-badge">Table <?= htmlspecialchars($tableNumber) ?></div>
        <?php endif; ?>
    </header>

    <nav class="category-nav">
        <div class="category-pill active" data-cat="all">All</div>
        <?php foreach ($categories as $cat): ?>
        <div class="category-pill" data-cat="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></div>
        <?php endforeach; ?>
    </nav>

    <main class="menu-content">
        <?php foreach ($categories as $cat): ?>
        <?php if (!empty($itemsByCategory[$cat['id']])): ?>
        <section class="menu-section" id="cat-<?= $cat['id'] ?>" data-cat-id="<?= $cat['id'] ?>">
            <h2 class="section-title"><?= htmlspecialchars($cat['name']) ?></h2>
            <?php foreach ($itemsByCategory[$cat['id']] as $item): ?>
            <div class="item-card" data-item-id="<?= $item['id'] ?>">
                <?php if ($item['image']): ?>
                <img src="<?= BASE_URL ?>/assets/uploads/<?= htmlspecialchars($item['image']) ?>" class="item-image" alt="<?= htmlspecialchars($item['name']) ?>">
                <?php else: ?>
                <div class="item-image" style="display:flex;align-items:center;justify-content:center;background:#f1f3f5;">
                    <i class="fas fa-utensils" style="color:#ced4da;font-size:24px;"></i>
                </div>
                <?php endif; ?>
                
                <div class="item-details">
                    <div>
                        <div class="item-name">
                            <?php if ($item['is_veg']): ?>
                            <span class="veg-tag"><i class="fas fa-leaf"></i></span>
                            <?php else: ?>
                            <span class="nonveg-tag"><i class="fas fa-circle"></i></span>
                            <?php endif; ?>
                            <?= htmlspecialchars($item['name']) ?>
                        </div>
                        <div class="item-desc"><?= htmlspecialchars($item['description']) ?></div>
                    </div>
                    <div class="item-footer">
                        <div class="item-price"><?= htmlspecialchars(getSetting('currency_symbol', '$')) ?><?= number_format($item['price'], 2) ?></div>
                        <button class="add-btn" onclick="addToCart(<?= htmlspecialchars(json_encode($item)) ?>)">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
        <?php endforeach; ?>
    </main>

    <!-- Bottom Cart Bar -->
    <div class="bottom-bar" id="cartBar">
        <div class="cart-summary">
            <div class="cart-count" id="cartBadge">0</div>
            <div>
                <div style="font-size:12px;opacity:0.8;">Total Amount</div>
                <div style="font-weight:800;" id="cartTotalDisplay">$0.00</div>
            </div>
        </div>
        <button class="view-cart-btn" onclick="toggleCart(true)">
            View Cart <i class="fas fa-chevron-up" style="margin-left:5px;font-size:10px;"></i>
        </button>
    </div>

    <!-- Cart Overlay & Drawer -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart(false)"></div>
    <div class="cart-drawer" id="cartDrawer">
        <div class="drawer-header">
            <h2 class="drawer-title">My Order</h2>
            <button class="close-drawer" onclick="toggleCart(false)">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="order-items-list" id="cartItemsList">
            <!-- Items injected by JS -->
        </div>

        <div style="margin-bottom: 25px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                <span style="color:var(--text-muted)">Subtotal</span>
                <span id="drawerSubtotal">$0.00</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-weight:800;font-size:18px;">
                <span>Total Amount</span>
                <span id="drawerTotal">$0.00</span>
            </div>
        </div>

        <div class="form-group" style="margin-bottom:12px;">
            <input type="text" id="customerName" placeholder="Your Name *" required style="width:100%;padding:14px;border:1px solid #dee2e6;border-radius:12px;outline:none;">
        </div>
        <div class="form-group" style="margin-bottom:20px;">
            <input type="tel" id="customerPhone" placeholder="Mobile Number *" required pattern="[0-9]{10}" style="width:100%;padding:14px;border:1px solid #dee2e6;border-radius:12px;outline:none;">
        </div>

        <button class="checkout-btn" onclick="placeOrder()">
            Place Order <i class="fas fa-arrow-right" style="margin-left:8px;"></i>
        </button>
    </div>

    <!-- Success Modal -->
    <div id="successModal" style="display:none;position:fixed;inset:0;background:white;z-index:3000;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:30px;">
        <div style="width:80px;height:80px;border-radius:50%;background:#e0f7f3;display:flex;align-items:center;justify-content:center;margin-bottom:20px;">
            <i class="fas fa-check" style="color:var(--primary);font-size:40px;"></i>
        </div>
        <h2 style="font-size:24px;margin-bottom:10px;">Order Placed!</h2>
        <p style="color:var(--text-muted);margin-bottom:20px;">Your order has been sent to the kitchen. Please wait a moment.</p>
        <a id="whatsappConfirmBtn" href="#" target="_blank" style="display:flex;align-items:center;justify-content:center;gap:8px;background:#25D366;color:white;padding:14px 24px;border-radius:12px;font-size:16px;font-weight:700;text-decoration:none;margin-bottom:15px;width:100%;box-sizing:border-box;">
            <i class="fab fa-whatsapp" style="font-size:20px;"></i> Send Me Confirmation on WhatsApp
        </a>
        <button class="checkout-btn" onclick="window.location.href='bill.php?t=<?= $tableId ?>'">
            Track My Bill / Items
        </button>
    </div>

    <script>
        const tableId = <?= json_encode($tableId) ?>;
        const currency = <?= json_encode(getSetting('currency_symbol', '$')) ?>;
        
        // Load cart and details from session storage to prevent loss on refresh
        let cart = JSON.parse(sessionStorage.getItem('customerCart')) || [];
        
        document.addEventListener("DOMContentLoaded", () => {
            document.getElementById('customerName').value = sessionStorage.getItem('customerName') || '';
            document.getElementById('customerPhone').value = sessionStorage.getItem('customerPhone') || '';
            
            // Save inputs on change
            document.getElementById('customerName').addEventListener('input', (e) => sessionStorage.setItem('customerName', e.target.value));
            document.getElementById('customerPhone').addEventListener('input', (e) => sessionStorage.setItem('customerPhone', e.target.value));
            
            updateCartUI();
        });

        // Category Navigation
        document.querySelectorAll('.category-pill').forEach(pill => {
            pill.addEventListener('click', () => {
                document.querySelector('.category-pill.active').classList.remove('active');
                pill.classList.add('active');
                
                const catId = pill.dataset.cat;
                if (catId === 'all') {
                    document.querySelectorAll('.menu-section').forEach(s => s.style.display = 'block');
                } else {
                    document.querySelectorAll('.menu-section').forEach(s => {
                        s.style.display = s.dataset.catId === catId ? 'block' : 'none';
                    });
                }
            });
        });

        function addToCart(item) {
            const existing = cart.find(i => i.id === item.id);
            if (existing) {
                existing.quantity++;
            } else {
                cart.push({ ...item, quantity: 1 });
            }
            updateCartUI();
            
            // Subtle feedback
            const btn = event.currentTarget;
            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.style.background = '#00a381';
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-plus"></i>';
                btn.style.background = '#00b894';
            }, 800);
        }

        function updateQty(id, delta) {
            const item = cart.find(i => i.id === id);
            if (!item) return;
            item.quantity += delta;
            if (item.quantity <= 0) {
                cart = cart.filter(i => i.id !== id);
            }
            updateCartUI();
        }

        function updateCartUI() {
            const bar = document.getElementById('cartBar');
            const list = document.getElementById('cartItemsList');
            const badge = document.getElementById('cartBadge');
            const totalDisplay = document.getElementById('cartTotalDisplay');
            
            // Save to storage whenever UI updates
            sessionStorage.setItem('customerCart', JSON.stringify(cart));
            
            if (cart.length > 0) {
                bar.style.display = 'flex';
                badge.textContent = cart.reduce((sum, i) => sum + i.quantity, 0);
            } else {
                bar.style.display = 'none';
                toggleCart(false);
            }

            let total = 0;
            list.innerHTML = '';
            cart.forEach(item => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                list.innerHTML += `
                    <div class="cart-item">
                        <div>
                            <div style="font-weight:700;">${item.name}</div>
                            <div style="font-size:12px;color:var(--primary);">${currency}${Number(item.price).toFixed(2)}</div>
                        </div>
                        <div class="qty-controls">
                            <button class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                            <span style="font-weight:700;min-width:20px;text-align:center;">${item.quantity}</span>
                            <button class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                        </div>
                    </div>
                `;
            });

            totalDisplay.textContent = `${currency}${total.toFixed(2)}`;
            document.getElementById('drawerSubtotal').textContent = `${currency}${total.toFixed(2)}`;
            document.getElementById('drawerTotal').textContent = `${currency}${total.toFixed(2)}`;
        }

        function toggleCart(show) {
            const overlay = document.getElementById('cartOverlay');
            const drawer = document.getElementById('cartDrawer');
            if (show) {
                overlay.style.display = 'block';
                setTimeout(() => drawer.classList.add('open'), 10);
            } else {
                drawer.classList.remove('open');
                setTimeout(() => overlay.style.display = 'none', 300);
            }
        }

        async function placeOrder() {
            const nameInput = document.getElementById('customerName').value.trim();
            const phoneInput = document.getElementById('customerPhone').value.trim();

            if (!nameInput) {
                alert('Please enter your name.');
                document.getElementById('customerName').focus();
                return;
            }
            if (!phoneInput) {
                alert('Please enter your mobile number.');
                document.getElementById('customerPhone').focus();
                return;
            }

            const btn = event.currentTarget;
            const originalText = btn.innerHTML;
            
            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Placing Order...';

                const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                const orderData = {
                    table_id: tableId,
                    order_type: 'dine_in',
                    customer_name: nameInput,
                    customer_phone: phoneInput,
                    subtotal: total,
                    total_amount: total,
                    items: cart.map(item => ({
                        menu_item_id: item.id,
                        item_name: item.name,
                        item_price: item.price,
                        quantity: item.quantity,
                        total_price: item.price * item.quantity
                    }))
                };

                const res = await fetch('<?= BASE_URL ?>/api/create_order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderData)
                });

                const data = await res.json();
                if (data.success) {
                    cart = [];
                    sessionStorage.removeItem('customerCart');
                    updateCartUI();

                    // Build WhatsApp confirmation message
                    const restName = '<?= addslashes(getSetting("restaurant_name", "Restaurant")) ?>';
                    const tableNum = '<?= addslashes($tableNumber) ?>';
                    const itemSummary = orderData.items.map(i => `- ${i.item_name} x${i.quantity} (${currency}${Number(i.total_price).toFixed(2)})`).join('%0A');
                    const total = Number(orderData.total_amount).toFixed(2);
                    const msg = `Hi! I just placed an order at ${restName}.%0ATable: ${tableNum}%0A%0A*Items:*%0A${itemSummary}%0A%0A*Total: ${currency}${total}*%0A%0AThank you!`;

                    // Clean phone: remove leading zeros and add country code (91 for India)
                    let phone = phoneInput.replace(/\D/g, '');
                    if (phone.startsWith('0')) phone = phone.substring(1);
                    if (phone.length === 10) phone = '91' + phone; // auto-add India country code

                    document.getElementById('whatsappConfirmBtn').href = `https://wa.me/${phone}?text=${msg}`;
                    document.getElementById('successModal').style.display = 'flex';
                } else {
                    alert(data.message || 'Error placing order');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error. Please try again.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
    </script>
</body>
</html>
