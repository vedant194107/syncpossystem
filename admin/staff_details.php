<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$staffId = (int)($_GET['id'] ?? 0);
if (!$staffId) {
    header('Location: staff.php');
    exit;
}

// Basic Staff Info
$stmt = $db->prepare("SELECT * FROM staff WHERE id = ?");
$stmt->execute([$staffId]);
$s = $stmt->fetch();

if (!$s) {
    die("Staff member not found.");
}

// Current Active Shift Check
$activeShift = $db->prepare("SELECT * FROM shifts WHERE staff_id = ? AND status = 'active' LIMIT 1");
$activeShift->execute([$staffId]);
$currShift = $activeShift->fetch();

// Stats calculation
$stats = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'settled' THEN 1 ELSE 0 END) as settled_orders,
        SUM(CASE WHEN status IN ('void', 'cancelled') THEN 1 ELSE 0 END) as void_orders,
        SUM(CASE WHEN status = 'settled' THEN total_amount ELSE 0 END) as total_volume
    FROM orders 
    WHERE staff_id = ?
");
$stats->execute([$staffId]);
$staffStats = $stats->fetch();

// Recent orders
$recentOrders = $db->prepare("
    SELECT o.*, c.name as customer_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.staff_id = ?
    ORDER BY o.created_at DESC
    LIMIT 15
");
$recentOrders->execute([$staffId]);
$orders = $recentOrders->fetchAll();

// Shift History Logic
$shiftFilterDate = $_GET['shift_date'] ?? '';
$shiftParams = [$staffId];
$shiftQuery = "SELECT * FROM shifts WHERE staff_id = ?";

if ($shiftFilterDate) {
    $shiftQuery .= " AND DATE(start_time) = ?";
    $shiftParams[] = $shiftFilterDate;
}

$shiftQuery .= " ORDER BY start_time DESC";
$shiftStmt = $db->prepare($shiftQuery);
$shiftStmt->execute($shiftParams);
$shifts = $shiftStmt->fetchAll();

// Calculate total hours for shifts
$totalShiftMinutes = 0;
foreach ($shifts as $s_shift) { // Renamed $s to $s_shift to avoid conflict with staff info $s
    $start = new DateTime($s_shift['start_time']);
    $end = $s_shift['end_time'] ? new DateTime($s_shift['end_time']) : ($s_shift['status'] === 'active' ? new DateTime() : $start);
    $diff = $start->diff($end);
    $totalShiftMinutes += ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
}
$totalShiftHours = floor($totalShiftMinutes / 60);
$totalShiftMinsRem = $totalShiftMinutes % 60;

$pageTitle = 'Staff Details - ' . $s['name'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-user-circle text-primary"></i> Staff Performance</div>
            <div class="topbar-subtitle">#<?= $s['id'] ?> · <?= htmlspecialchars($s['name']) ?> (<?= ucfirst($s['role']) ?>)</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="display:flex; gap:12px; align-items:center;">
            <?php if ($currShift): ?>
                <div style="text-align:right; margin-right:8px;">
                    <div style="font-size:11px; color:var(--text-light);">Shift Active since <?= date('h:i A', strtotime($currShift['start_time'])) ?></div>
                    <button class="btn btn-sm" onclick="manageShift('end')" style="background:var(--accent-red); color:white; border:none;">
                        <i class="fas fa-stop-circle"></i> End Shift
                    </button>
                </div>
            <?php else: ?>
                <button class="btn btn-sm" onclick="manageShift('start')" style="background:var(--accent-green); color:white; border:none;">
                    <i class="fas fa-play-circle"></i> Start Shift
                </button>
            <?php endif; ?>
            <div style="height:30px; width:1px; background:var(--border);"></div>
            <a href="staff.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Staff</a>
            <div style="font-size:12px; color:var(--text-light); text-align:right;">
                <div><?= date('l, d F Y') ?></div>
                <div id="liveClock" style="font-weight:700; color:var(--text-main);"></div>
            </div>
        </div>
    </div>

    <div class="admin-page">
        <!-- Staff Header Card with Settings -->
        <div class="kpi-grid" style="grid-template-columns: 1fr auto; gap:20px; align-items: stretch; margin-bottom:24px;">
            <div class="kpi-card" style="display:flex; align-items:center; gap:20px; padding:24px;">
                <div style="width:64px; height:64px; border-radius:50%; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:700;">
                    <?= strtoupper(substr($s['name'], 0, 1)) ?>
                </div>
                <div>
                    <h2 style="margin:0; font-size:20px;"><?= htmlspecialchars($s['name']) ?></h2>
                    <div style="display:flex; gap:8px; margin-top:4px;">
                        <span class="tag tag-blue"><?= ucfirst($s['role']) ?></span>
                        <span class="tag <?= $s['is_active'] ? 'tag-green' : 'tag-red' ?>"><?= $s['is_active'] ? 'Active Account' : 'Inactive' ?></span>
                        <?php if ($currShift): ?>
                            <span class="tag tag-green" style="animation: pulse 2s infinite;"><i class="fas fa-clock"></i> On Duty</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="kpi-card" style="padding:24px; min-width:280px;">
                <h4 style="margin:0 0 16px 0; font-size:14px; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-cog text-primary"></i> Control Settings
                </h4>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:20px;">
                    <div>
                        <div style="font-weight:600; font-size:13px;">Shift Enforcement</div>
                        <div style="font-size:11px; color:var(--text-light);">Requires Clock-In to use POS</div>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="shiftEnforceToggle" <?= $s['shift_mandatory'] ? 'checked' : '' ?> onchange="updateEnforcement(this.checked)">
                        <span class="slider round"></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- KPI Grid -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-shopping-basket"></i></div>
                <div>
                    <div class="kpi-value"><?= $staffStats['settled_orders'] ?></div>
                    <div class="kpi-label">Orders Completed</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-indian-rupee-sign"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($staffStats['total_volume'] ?: 0) ?></div>
                    <div class="kpi-label">Revenue Handled</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fas fa-stopwatch"></i></div>
                <div>
                    <div class="kpi-value"><?= $totalShiftHours ?>h <?= $totalShiftMinsRem ?>m</div>
                    <div class="kpi-label">Total Shift Time</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fas fa-ban"></i></div>
                <div>
                    <div class="kpi-value"><?= $staffStats['void_orders'] ?></div>
                    <div class="kpi-label">Voided Orders</div>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:24px; margin-top:30px;">
            <!-- Recent Orders Table -->
            <div>
                <div class="page-header">
                    <h2 style="font-size:16px; font-weight:700;"><i class="fas fa-history" style="margin-right:8px;"></i> Recent Orders Managed</h2>
                </div>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">No order history found for this staff member.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): 
                                    $statusInfo = getStatusBadge($o['status']);
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($o['customer_name'] ?: 'Guest') ?></td>
                                    <td><?= formatCurrency($o['total_amount']) ?></td>
                                    <td>
                                        <span class="tag <?= $statusInfo['class'] ?>" style="font-size:10px;">
                                            <i class="fas <?= $statusInfo['icon'] ?>"></i>
                                            <?= $statusInfo['label'] ?>
                                        </span>
                                    </td>
                                    <td class="text-muted" style="font-size:11px;"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Shift History -->
            <div>
                <div class="page-header">
                    <div style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                        <h2 style="font-size:16px; font-weight:700;"><i class="fas fa-calendar-check" style="margin-right:8px;"></i> Shift History</h2>
                        <form method="GET">
                            <input type="hidden" name="id" value="<?= $staffId ?>">
                            <input type="date" name="shift_date" value="<?= htmlspecialchars($shiftFilterDate) ?>" 
                                   class="form-control" style="width:130px; padding:4px 8px; font-size:12px;" onchange="this.form.submit()">
                        </form>
                    </div>
                </div>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Duration</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($shifts)): ?>
                                <tr><td colspan="3" class="text-center text-muted" style="padding:30px;">No shifts found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($shifts as $s): 
                                    $startTime = new DateTime($s['start_time']);
                                    $endTime = $s['end_time'] ? new DateTime($s['end_time']) : null;
                                    $dur = '---';
                                    if ($endTime) {
                                        $diff = $startTime->diff($endTime);
                                        $dur = ($diff->h + ($diff->days * 24)) . 'h ' . $diff->i . 'm';
                                    } elseif ($s['status'] === 'active') {
                                        $diff = $startTime->diff(new DateTime());
                                        $dur = ($diff->h + ($diff->days * 24)) . 'm (Live)';
                                    }
                                ?>
                                <tr>
                                    <td style="font-size:12px;">
                                        <div><?= $startTime->format('d M, Y') ?></div>
                                        <div style="font-size:10px; color:var(--text-light);"><?= $startTime->format('h:i A') ?> - <?= $endTime ? $endTime->format('h:i A') : 'Active' ?></div>
                                    </td>
                                    <td><strong><?= $dur ?></strong></td>
                                    <td>
                                        <span class="tag <?= $s['status'] === 'active' ? 'tag-green' : 'tag-gray' ?>" style="font-size:9px;">
                                            <?= ucfirst($s['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
.kpi-card { background: white; padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
.kpi-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.kpi-icon.green { background: #e6f7f2; color: #00b894; }
.kpi-icon.blue { background: #e8f2ff; color: #0984e3; }
.kpi-icon.orange { background: #fff4e6; color: #e67e22; }
.kpi-icon.purple { background: #f3e8ff; color: #6c5ce7; }
.kpi-value { font-size: 18px; font-weight: 700; color: #2d3436; }
.kpi-label { font-size: 12px; color: #636e72; }

/* Switch Toggle Styling */
.switch { position: relative; display: inline-block; width: 44px; height: 22px; }
.switch input { opacity: 0; width: 0; height: 0; }
.slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
.slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
input:checked + .slider { background-color: var(--primary); }
input:focus + .slider { box-shadow: 0 0 1px var(--primary); }
input:checked + .slider:before { transform: translateX(22px); }

@keyframes pulse {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
    100% { transform: scale(1); opacity: 1; }
}
</style>

<script>
function updateLiveClock() {
    const now = new Date();
    document.getElementById('liveClock').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
setInterval(updateLiveClock, 1000);
updateLiveClock();

async function manageShift(action) {
    const btn = event.currentTarget;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ 
                action: action, 
                type: 'staff',
                id: <?= $staffId ?> 
            })
        });
        const d = await res.json();
        if (d.success) {
            location.reload();
        } else {
            alert(d.message);
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (e) {
        alert('Error communicating with server.');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

async function updateEnforcement(checked) {
    try {
        const res = await fetch('<?= BASE_URL ?>/api/update_staff_settings.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ 
                id: <?= $staffId ?>,
                shift_mandatory: checked
            })
        });
        const d = await res.json();
        if (!d.success) {
            alert(d.message);
            document.getElementById('shiftEnforceToggle').checked = !checked;
        }
    } catch (e) {
        alert('Error updating setting.');
        document.getElementById('shiftEnforceToggle').checked = !checked;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
