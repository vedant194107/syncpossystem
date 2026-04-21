<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Handle simulation if requested
if (isset($_POST['simulate'])) {
    $source = $_POST['source'] ?? 'swiggy';
    $orderData = [
        'order_type' => 'delivery',
        'order_source' => $source,
        'external_order_id' => strtoupper($source[0]) . rand(10000, 99999),
        'customer_name' => 'Demo Customer (' . ucfirst($source) . ')',
        'customer_phone' => '98765' . rand(10000, 99999),
        'customer_address' => 'Apt 101, Test Street, Mumbai',
        'subtotal' => 400.00,
        'tax_amount' => 20.00,
        'total_amount' => 420.00,
        'items' => [
            [
                'menu_item_id' => 1, // Paneer Tikka (Wait, I should check real IDs)
                'item_name' => 'Paneer Tikka',
                'item_price' => 180.00,
                'quantity' => 1,
                'total_price' => 180.00
            ],
            [
                'menu_item_id' => 3, // Chicken Wings
                'item_name' => 'Chicken Wings',
                'item_price' => 200.00,
                'quantity' => 1,
                'total_price' => 200.00
            ]
        ]
    ];

    // Get a real menu item ID if possible
    $sampleItem = $db->query("SELECT id, name, price FROM menu_items LIMIT 1")->fetch();
    if ($sampleItem) {
        $orderData['items'] = [
            [
                'menu_item_id' => $sampleItem['id'],
                'item_name' => $sampleItem['name'],
                'item_price' => $sampleItem['price'],
                'quantity' => 2,
                'total_price' => $sampleItem['price'] * 2
            ]
        ];
        $orderData['subtotal'] = $sampleItem['price'] * 2;
        $orderData['tax_amount'] = $orderData['subtotal'] * 0.05;
        $orderData['total_amount'] = $orderData['subtotal'] + $orderData['tax_amount'];
    }

    // Call the create_order API internally or simulate its logic
    // For simplicity, we'll redirect to a script that calls the API via CURL or similar
    // But since we are on the same server, we can just include/execute logic
    // For this demo, let's just use a success message and actual DB insertion logic
}

$restaurantId = getRestaurantId();

$onlineOrders = $db->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.restaurant_id = ? AND o.order_source IN ('swiggy', 'zomato')
    ORDER BY o.created_at DESC
");
$onlineOrders->execute([$restaurantId]);
$onlineOrders = $onlineOrders->fetchAll();

$pageTitle = 'Online Orders';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-motorcycle text-primary"></i> Online Orders</div>
            <div class="topbar-subtitle">Manage Swiggy & Zomato Orders</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-outline btn-sm" onclick="openSimulationModal()">
                <i class="fas fa-vial"></i> Simulate Incoming Order
            </button>
            <button class="btn btn-primary btn-sm" onclick="toggleIntegrationGuide()">
                <i class="fas fa-plug"></i> How to Connect
            </button>
        </div>
    </div>

    <div class="admin-page">
        <div class="kpi-grid" style="margin-bottom:20px;">
            <?php
            $swiggyCount = 0; $zomatoCount = 0; $swiggyRev = 0; $zomatoRev = 0;
            foreach($onlineOrders as $oo) {
                if($oo['order_source'] === 'swiggy') { $swiggyCount++; if($oo['status'] === 'settled') $swiggyRev += $oo['total_amount']; }
                if($oo['order_source'] === 'zomato') { $zomatoCount++; if($oo['status'] === 'settled') $zomatoRev += $oo['total_amount']; }
            }
            ?>
            <div class="kpi-card" style="border-left: 4px solid #fc8019;">
                <div class="kpi-icon" style="background:rgba(252, 128, 25, 0.1); color:#fc8019;"><i class="fas fa-motorcycle"></i></div>
                <div>
                    <div class="kpi-value"><?= $swiggyCount ?></div>
                    <div class="kpi-label">Swiggy Orders</div>
                </div>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #cb202d;">
                <div class="kpi-icon" style="background:rgba(203, 32, 45, 0.1); color:#cb202d;"><i class="fas fa-motorcycle"></i></div>
                <div>
                    <div class="kpi-value"><?= $zomatoCount ?></div>
                    <div class="kpi-label">Zomato Orders</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-rupee-sign"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($swiggyRev + $zomatoRev) ?></div>
                    <div class="kpi-label">Total Online Revenue</div>
                </div>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>External ID</th>
                        <th>Source</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($onlineOrders)): ?>
                    <tr><td colspan="8" class="text-center text-muted" style="padding:30px;">No online orders found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($onlineOrders as $o): 
                        $sourceTag = $o['order_source'] === 'swiggy' 
                            ? '<span class="tag" style="background:#fc8019; color:#fff;">Swiggy</span>'
                            : '<span class="tag" style="background:#cb202d; color:#fff;">Zomato</span>';
                        
                        $statusClass = [
                            'received'   => 'tag-orange',
                            'preparing'  => 'tag-orange',
                            'ready'      => 'tag-blue',
                            'dispatched' => 'tag-blue',
                            'settled'    => 'tag-green',
                            'cancelled'  => 'tag-red',
                        ][$o['status']] ?? 'tag-gray';
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                        <td><code style="background:#f1f2f6; padding:2px 5px; border-radius:4px;"><?= htmlspecialchars($o['external_order_id'] ?? '-') ?></code></td>
                        <td><?= $sourceTag ?></td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($o['customer_name'] ?? 'Guest') ?></div>
                            <div style="font-size:11px; color:#777;"><?= htmlspecialchars($o['customer_phone'] ?? '-') ?></div>
                        </td>
                        <td class="fw-700 text-primary"><?= formatCurrency($o['total_amount']) ?></td>
                        <td><span class="tag <?= $statusClass ?>"><?= ucfirst($o['status']) ?></span></td>
                        <td class="text-muted"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
                        <td>
                            <div style="display:flex; gap:5px;">
                                <button class="btn btn-outline btn-sm" title="View Detail" onclick="viewOrderDetail(<?= $o['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if($o['status'] !== 'settled' && $o['status'] !== 'cancelled'): ?>
                                <button class="btn btn-primary btn-sm" title="Settle Order" onclick="settleOnlineOrder(<?= $o['id'] ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Integration Guide Section (Hidden by default) -->
        <div id="integrationGuide" style="display:none; margin-top:30px; border:1px solid var(--border); border-radius:12px; background:#f8fafc; padding:30px;">
            <div style="background:var(--primary); color:white; padding:20px; border-radius:10px; margin-bottom:25px;">
                <h3 style="margin:0 0 10px 0;"><i class="fas fa-lightbulb"></i> How this works (Simple Explanation)</h3>
                <p style="margin:0; font-size:14px; line-height:1.6;">
                    Swiggy and Zomato don't automatically know where your POS is. You usually need a "Bridge" service like <strong>UrbanPiper</strong> or <strong>Petpooja</strong>.<br><br>
                    1. They receive the order from Swiggy/Zomato.<br>
                    2. They use the <strong>Webhook URL</strong> below to send that order into your POS.<br>
                    3. The order instantly appears on your dashboard here!<br><br>
                    <em>If you have a developer, just show them this page. They will know exactly what to do with the "URL" and "JSON" below.</em>
                </p>
            </div>

            <h3 style="margin:0 0 15px 0;"><i class="fas fa-plug text-primary"></i> Developer Technical Details</h3>
            <p style="color:#666; font-size:14px; margin-bottom:20px;">Use the following details to connect third-party platforms like <strong>UrbanPiper</strong>, <strong>Petpooja</strong>, or your own custom integration.</p>
            
            <div style="margin-bottom:20px;">
                <label style="font-weight:700; font-size:12px; color:var(--text-light); display:block; margin-bottom:5px;">WEBHOOK URL</label>
                <div style="background:#fff; border:1px solid #ddd; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                    <code id="webhookUrl" style="color:#2d3436;"><?= BASE_URL ?>/api/webhook_online.php</code>
                    <button class="btn btn-sm" onclick="copyToClipboard('webhookUrl')" style="font-size:10px; padding:4px 8px;">Copy</button>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="font-weight:700; font-size:12px; color:var(--text-light); display:block; margin-bottom:5px;">SAMPLE JSON PAYLOAD</label>
                <pre style="background:#2d3436; color:#dfe6e9; padding:20px; border-radius:8px; font-size:12px; overflow-x:auto;">
{
  "order_source": "swiggy",
  "external_order_id": "SW123456",
  "customer_name": "Aman Deep",
  "customer_phone": "9876543210",
  "customer_address": "Plot 42, Cyber City, Gurgaon",
  "notes": "No onions please",
  "items": [
    {
      "item_name": "Paneer Tikka",
      "item_price": 250,
      "quantity": 2
    }
  ]
}</pre>
            </div>
            <p style="font-size:12px; color:#888;"><i class="fas fa-info-circle"></i> The POS will automatically try to match <code>item_name</code> with your existing menu items for inventory tracking.</p>
        </div>
    </div>
</div>

<!-- Simulation Modal -->
<div class="modal-overlay" id="simulateModal">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header">
            <h3 style="margin:0;">Simulate Online Order</h3>
            <button class="modal-close" onclick="closeModal('simulateModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="font-size:13px; color:#666; margin-bottom:15px;">This will create a sample delivery order as if it came from Swiggy or Zomato via an API/Webhook.</p>
            <div class="form-group">
                <label class="form-label">Select Source</label>
                <select id="simSource" class="form-control">
                    <option value="swiggy">Swiggy</option>
                    <option value="zomato">Zomato</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('simulateModal')">Cancel</button>
            <button class="btn btn-primary" onclick="runSimulation(this)">
                <i class="fas fa-play"></i> Generate Order
            </button>
        </div>
    </div>
</div>

<script>
function openSimulationModal() { document.getElementById('simulateModal').classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function toggleIntegrationGuide() {
    const guide = document.getElementById('integrationGuide');
    guide.style.display = guide.style.display === 'none' ? 'block' : 'none';
    if(guide.style.display === 'block') guide.scrollIntoView({behavior:'smooth'});
}
function copyToClipboard(id) {
    const text = document.getElementById(id).innerText;
    navigator.clipboard.writeText(text).then(() => alert('URL Copied!'));
}

async function runSimulation(btn) {
    const source = document.getElementById('simSource').value;
    btn.disabled = true;
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

    try {
        const menuRes = await fetch('<?= BASE_URL ?>/api/get_menu.php');
        const menuData = await menuRes.json();
        
        let items = [];
        if(menuData.success && menuData.items && menuData.items.length > 0) {
            // Pick a random item from the menu
            const randomItem = menuData.items[Math.floor(Math.random() * menuData.items.length)];
            items.push({
                menu_item_id: randomItem.id,
                item_name: randomItem.name,
                item_price: randomItem.price,
                quantity: 1,
                total_price: randomItem.price
            });
        }

        if (items.length === 0) {
            alert('Menu is empty. Please add items to the menu first.');
            btn.disabled = false;
            btn.innerHTML = originalHTML;
            return;
        }

        const subtotal = items.reduce((sum, i) => sum + parseFloat(i.total_price), 0);
        const tax = subtotal * 0.05;
        const total = subtotal + tax;

        const payload = {
            restaurant_id: '<?= $restaurantId ?>',
            order_type: 'delivery',
            order_source: source,
            external_order_id: source.toUpperCase().substring(0,1) + Math.floor(10000 + Math.random() * 90000),
            customer_name: 'Simulated ' + source.charAt(0).toUpperCase() + source.slice(1) + ' User',
            customer_phone: '99' + Math.floor(10000000 + Math.random() * 90000000),
            customer_address: '123 Test Lane, Food City',
            subtotal: subtotal,
            tax_amount: tax,
            total_amount: total,
            items: items,
            notes: 'Order from ' + source + ' (Simulated)'
        };

        const res = await fetch('<?= BASE_URL ?>/api/webhook_online.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        
        const data = await res.json();
        if(data.success) {
            location.reload();
        } else {
            alert('Simulation failed: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    } catch(e) {
        console.error(e);
        alert('Exception during simulation: ' + e.message);
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    }
}

async function settleOnlineOrder(orderId) {
    if(!confirm('Mark this order as settled (paid)?')) return;
    try {
        const res = await fetch('<?= BASE_URL ?>/api/settle_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, payment_method: 'other' })
        });
        const data = await res.json();
        if(data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    } catch(e) {
        alert('Network error');
    }
}

async function viewOrderDetail(orderId) {
    // For now just redirect to a view (or open the dashboard modal logic if it was reusable)
    // Since we don't have a dedicated view page, we'll just show an alert or redirect
    window.location.href = '<?= BASE_URL ?>/admin/index.php?order_id=' + orderId;
}
</script>

<style>
.tag-gray { background: #eee; color: #555; }
.form-group { margin-bottom: 15px; }
.form-label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; }
.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 1000; }
.modal-overlay.open { display: flex; }
.modal-box { background: #fff; padding: 20px; border-radius: 8px; width: 90%; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.modal-close { background: none; border: none; font-size: 20px; cursor: pointer; color: #999; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
