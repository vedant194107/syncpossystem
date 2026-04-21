<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Auth check
$token = '';
if (isset($_GET['token'])) $token = $_GET['token']; // For simple testing
// In practice, we'd check sessionStorage/PHP session
$token = $_SESSION['rider_token'] ?? '';

if (!$token) { header('Location: login.php'); exit; }

$stmt = $db->prepare("
    SELECT r.*, rs.id as session_id 
    FROM riders r 
    JOIN rider_sessions rs ON r.id = rs.rider_id 
    WHERE rs.token = ? AND r.is_active = 1
");
$stmt->execute([$token]);
$rider = $stmt->fetch();

if (!$rider) { header('Location: login.php'); exit; }

$riderId = $rider['id'];
$restaurantId = $rider['restaurant_id']; // Inherit from rider record

// Check for active shift
$stmt = $db->prepare("SELECT id FROM shifts WHERE rider_id = ? AND status = 'active'");
$stmt->execute([$riderId]);
$activeShift = $stmt->fetch();
$hasActiveShift = $activeShift ? true : false;

// Get available orders (unassigned delivery orders for THIS restaurant)
$availableOrders = [];
if ($hasActiveShift) {
    $availableStmt = $db->prepare("
        SELECT o.*, 
               c.name as customer_name, c.address as customer_address,
               (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        WHERE o.restaurant_id = ? AND o.rider_id IS NULL AND o.order_type = 'delivery' AND o.status IN ('ready', 'received', 'preparing')
        ORDER BY o.created_at ASC
    ");
    $availableStmt->execute([$restaurantId]);
    $availableOrders = $availableStmt->fetchAll();
}

// Get assigned orders
$ordersStmt = $db->prepare("
    SELECT o.*, 
           c.name as customer_name, c.phone as customer_phone, c.address as customer_address,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.rider_id = ? AND o.status IN ('dispatched')
    ORDER BY o.updated_at DESC
");
$ordersStmt->execute([$riderId]);
$orders = $ordersStmt->fetchAll();

$restName = getSetting('restaurant_name', 'Restaurant', $restaurantId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
<title>Rider Dashboard · <?= htmlspecialchars($restName) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #00b894;
    --primary-dark: #00a381;
    --primary-light: #e0f5ef;
    --bg: #f2f7f6;
    --card: #ffffff;
    --radius: 12px;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: -apple-system, system-ui, sans-serif; background: var(--bg); color: #1a1a1a; padding-bottom: 80px; }

header {
    background: var(--card);
    padding: 15px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    position: sticky; top: 0; z-index: 10;
}
.rider-info { display: flex; align-items: center; gap: 10px; }
.rider-avatar {
    width: 32px; height: 32px; border-radius: 50%; background: var(--primary);
    color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;
}

.title { padding: 20px; font-size: 18px; font-weight: 700; color: #555; }

.order-list { padding: 0 15px; }
.order-card {
    background: var(--card);
    border-radius: var(--radius);
    padding: 18px;
    margin-bottom: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
.order-header { display: flex; justify-content: space-between; margin-bottom: 12px; }
.order-num { font-weight: 800; color: var(--primary); font-size: 16px; }
.order-time { font-size: 12px; color: #999; }

.cust-info { margin-bottom: 15px; }
.cust-name { font-weight: 700; margin-bottom: 4px; display: block; }
.cust-addr { font-size: 13px; color: #666; line-height: 1.4; display: block; }

.order-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 15px; }
.btn {
    padding: 12px; border: none; border-radius: 8px; font-weight: 700; font-size: 13px;
    display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; text-decoration: none;
}
.btn-primary { background: var(--primary); color: #fff; }
.btn-outline { background: #fff; border: 1.5px solid #eee; color: #666; }
.btn-call { background: #3498db; color: #fff; }

.no-orders { text-align: center; padding: 60px 20px; color: #999; }
.no-orders i { font-size: 40px; margin-bottom: 15px; display: block; }

.bottom-nav {
    position: fixed; bottom: 0; left: 0; right: 0; background: var(--card);
    padding: 10px 0; border-top: 1px solid #eee; display: flex; justify-content: space-around;
}
.nav-item { text-align: center; color: #999; font-size: 11px; text-decoration: none; }
.nav-item i { font-size: 20px; display: block; margin-bottom: 4px; }
.nav-item.active { color: var(--primary); }

/* Shift Screen for Rider */
.shift-screen {
    position: fixed; inset: 0; background: var(--bg); z-index: 1000;
    display: flex; align-items: center; justify-content: center; padding: 20px;
}
.shift-card {
    background: #fff; width: 100%; max-width: 400px; padding: 40px 30px;
    border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}
</style>
</head>
<body>

<header>
    <div class="rider-info">
        <div class="rider-avatar"><?= strtoupper(substr($rider['name'],0,1)) ?></div>
        <div style="min-width:0;">
            <div style="font-weight:700; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($rider['name']) ?></div>
            <div style="font-size:10px; color:#999;">Rider ID: #<?= $riderId ?></div>
        </div>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <?php if ($hasActiveShift): ?>
            <button onclick="endShift()" style="background:rgba(231,76,60,0.1); color:#e74c3c; border:none; padding:6px 12px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">End Shift</button>
        <?php endif; ?>
        <a href="login.php" style="color:#999; font-size:12px; font-weight:600; text-decoration:none;">Logout</a>
    </div>
</header>

<?php if (!$hasActiveShift): ?>
<div class="shift-screen">
    <div class="shift-card">
        <div style="font-size:50px; color:var(--primary); margin-bottom:20px;"><i class="fas fa-motorcycle"></i></div>
        <h2 style="font-size:22px; font-weight:800;">Ready to deliver?</h2>
        <p style="color:#888; margin-top:10px; font-size:14px;">Please start your shift to see assigned orders and receive new tasks.</p>
        <button onclick="startRiderShift(event)" style="background:var(--primary); color:#fff; border:none; width:100%; padding:15px; border-radius:12px; font-size:16px; font-weight:700; margin-top:30px; cursor:pointer;">
            Start My Shift
        </button>
    </div>
</div>
<?php endif; ?>

<div class="title" style="display:flex; justify-content:space-between; align-items:center;">
    Available for Pickup
    <?php if(!empty($availableOrders)): ?>
    <span style="background:#e74c3c; color:#fff; font-size:10px; padding:2px 8px; border-radius:10px;"><?= count($availableOrders) ?> NEW</span>
    <?php endif; ?>
</div>

<div class="order-list" style="margin-bottom:20px;">
    <?php if (empty($availableOrders)): ?>
    <div style="text-align:center; padding:20px; color:#999; font-size:13px; background:#fff; border-radius:12px; margin:0 15px;">
        No unassigned orders right now
    </div>
    <?php else: ?>
    <?php foreach ($availableOrders as $o): ?>
    <div class="order-card" style="border-left:4px solid #f1c40f;">
        <div class="order-header">
            <div class="order-num">#<?= htmlspecialchars($o['order_number']) ?></div>
            <div class="order-time"><?= timeAgo($o['created_at']) ?></div>
        </div>
        <div class="cust-info">
            <span class="cust-name"><?= htmlspecialchars($o['customer_name'] ?: 'External Delivery') ?></span>
            <span class="cust-addr"><?= htmlspecialchars($o['customer_address'] ?: 'Check notes for address') ?></span>
        </div>
        <div style="font-size:13px; color:#666; margin-bottom:12px;">
             Order Source: <span class="tag" style="background:#eee; text-transform:uppercase; font-size:10px; font-weight:700;"><?= $o['order_source'] ?: 'POS' ?></span>
        </div>
        <button class="btn btn-primary" style="width:100%;" onclick="claimOrder(<?= $o['id'] ?>, this)">
            <i class="fas fa-hand-holding-heart"></i> Take Order Now
        </button>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="title">My Current Tasks</div>

<div class="order-list">
    <?php if (empty($orders)): ?>
    <div class="no-orders">
        <i class="fas fa-box-open"></i>
        <p>You have no active deliveries</p>
    </div>
    <?php else: ?>
    <?php foreach ($orders as $o): ?>
    <div class="order-card" id="order-<?= $o['id'] ?>">
        <div class="order-header">
            <div class="order-num">#<?= htmlspecialchars($o['order_number']) ?></div>
            <div class="order-time"><?= date('h:i A', strtotime($o['updated_at'])) ?></div>
        </div>

        <div class="cust-info">
            <span class="cust-name"><?= htmlspecialchars($o['customer_name'] ?: 'Guest') ?></span>
            <span class="cust-addr"><?= htmlspecialchars($o['customer_address'] ?: 'No address specified') ?></span>
        </div>

        <div style="font-size:13px; color:var(--text-mid);">
            <i class="fas fa-shopping-basket"></i> <?= $o['item_count'] ?> items · <?= formatCurrency($o['total_amount']) ?>
        </div>

        <div class="order-actions">
            <?php if ($o['customer_phone']): ?>
            <a href="tel:<?= $o['customer_phone'] ?>" class="btn btn-call">
                <i class="fas fa-phone-alt"></i> Call
            </a>
            <?php endif; ?>
            <button class="btn btn-primary" onclick="markDelivered(<?= $o['id'] ?>)">
                <i class="fas fa-check"></i> Delivered
            </button>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="bottom-nav">
    <a href="#" class="nav-item active"><i class="fas fa-motorcycle"></i>Tasks</a>
    <a href="#" class="nav-item" onclick="alert('Coming soon!')"><i class="fas fa-history"></i>History</a>
    <a href="#" class="nav-item" onclick="alert('Coming soon!')"><i class="fas fa-wallet"></i>Earnings</a>
</div>

<script>
async function claimOrder(orderId, btn) {
    if (!confirm('Do you want to take this delivery?')) return;
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Taking...';
    
    try {
        const res = await fetch('<?= BASE_URL ?>/api/claim_order.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ order_id: orderId, rider_id: <?= $riderId ?> })
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Take Order Now';
        }
    } catch (e) {
        alert('Network error. Try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Take Order Now';
    }
}

async function markDelivered(orderId) {
    if (!confirm('Mark this order as delivered?')) return;
    
    // Using existing settle API or dedicated status update
    const res = await fetch('<?= BASE_URL ?>/api/update_status.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ order_id: orderId, status: 'settled' })
    });
    const data = await res.json();
    if(data.success) {
        document.getElementById('order-'+orderId).style.display = 'none';
        if(document.querySelectorAll('.order-card:not([style*="display: none"])').length === 0) {
            location.reload();
        }
    } else {
        alert(data.message);
    }
}

async function startRiderShift(e) {
    const btn = e.target.closest('button');
    btn.disabled = true;
    btn.textContent = 'Starting...';
    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action: 'start', type: 'rider', id: <?= $riderId ?> })
        });
        const d = await res.json();
        if (d.success) location.reload();
        else { alert(d.message); btn.disabled = false; btn.textContent = 'Start My Shift'; }
    } catch (e) { alert('Error starting shift'); btn.disabled = false; btn.textContent = 'Start My Shift'; }
}

async function endShift() {
    if (!confirm('Are you sure you want to end your shift?')) return;
    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action: 'end', type: 'rider', id: <?= $riderId ?> })
        });
        const d = await res.json();
        if (d.success) location.reload();
        else alert(d.message);
    } catch (e) { alert('Error ending shift'); }
}

// Simple polling for new orders
setInterval(() => {
    fetch('api_check_assignments.php?rider_id=<?= $riderId ?>')
    .then(r => r.json())
    .then(d => {
        if(d.hasNew) location.reload();
    });
}, 3000);
</script>
</body>
</html>
