<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$riderId = (int)($_GET['id'] ?? 0);
if (!$riderId) {
    header('Location: riders.php');
    exit;
}

// Fetch rider info
$stmt = $db->prepare("SELECT * FROM riders WHERE id = ?");
$stmt->execute([$riderId]);
$rider = $stmt->fetch();

if (!$rider) {
    header('Location: riders.php');
    exit;
}

// Stats
$stats = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'settled' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(CASE WHEN status = 'dispatched' THEN 1 ELSE 0 END) as pending_orders,
        SUM(CASE WHEN status = 'settled' THEN total_amount ELSE 0 END) as total_earnings
    FROM orders 
    WHERE rider_id = ?
");
$stats->execute([$riderId]);
$riderStats = $stats->fetch();

// Recent orders
$recentOrders = $db->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.rider_id = ?
    ORDER BY o.created_at DESC
    LIMIT 20
");
$recentOrders->execute([$riderId]);
$orders = $recentOrders->fetchAll();

// Shift History Logic
$shiftFilterDate = $_GET['shift_date'] ?? '';
$shiftParams = [$riderId];
$shiftQuery = "SELECT * FROM shifts WHERE rider_id = ?";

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
foreach ($shifts as $s) {
    $start = new DateTime($s['start_time']);
    $end = $s['end_time'] ? new DateTime($s['end_time']) : new DateTime();
    $diff = $start->diff($end);
    $totalShiftMinutes += ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
}
$totalShiftHours = floor($totalShiftMinutes / 60);
$totalShiftMinsRem = $totalShiftMinutes % 60;

$pageTitle = 'Rider Details - ' . $rider['name'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-user-tag text-primary"></i> Rider Performance</div>
            <div class="topbar-subtitle"><?= htmlspecialchars($rider['name']) ?> · <?= htmlspecialchars($rider['phone'] ?: 'No Phone') ?></div>
        </div>
        <div class="topbar-spacer"></div>
        <a href="riders.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Riders</a>
    </div>

    <div class="admin-page">
        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="kpi-value"><?= $riderStats['delivered_orders'] ?></div>
                    <div class="kpi-label">Successfully Delivered</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="kpi-value"><?= $riderStats['pending_orders'] ?></div>
                    <div class="kpi-label">Currently Pending</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-wallet"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($riderStats['total_earnings'] ?: 0) ?></div>
                    <div class="kpi-label">Total Volume Handled</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fas fa-star"></i></div>
                <div>
                    <div class="kpi-value"><?= $riderStats['total_orders'] ?></div>
                    <div class="kpi-label">Total Task Count</div>
                </div>
            </div>
        </div>

        <div class="page-header" style="margin-top:30px;">
            <div class="page-header-row">
                <h1 style="font-size:16px; font-weight:700;"><i class="fas fa-history" style="margin-right:8px;"></i> Recent Deliveries</h1>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:40px;">No delivery history found for this rider.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): 
                            $statusInfo = getStatusBadge($o['status']);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                            <td>
                                <div><?= htmlspecialchars($o['customer_name'] ?: 'Guest') ?></div>
                                <div style="font-size:11px; color:#999;"><?= htmlspecialchars($o['customer_phone'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="tag <?= $statusInfo['class'] ?>">
                                    <i class="fas <?= $statusInfo['icon'] ?>"></i>
                                    <?= $statusInfo['label'] ?>
                                </span>
                            </td>
                            <td><?= formatCurrency($o['total_amount']) ?></td>
                            <td class="text-muted"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
                            <td class="text-right">
                                <a href="index.php?order_id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">View Order</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Shifts Section -->
        <div class="page-header" style="margin-top:40px;">
            <div class="page-header-row" style="display:flex; justify-content:space-between; align-items:center;">
                <h1 style="font-size:16px; font-weight:700;"><i class="fas fa-calendar-alt" style="margin-right:8px;"></i> Shift History</h1>
                <form method="GET" class="filter-bar" style="margin-bottom:0;">
                    <input type="hidden" name="id" value="<?= $riderId ?>">
                    <input type="date" name="shift_date" value="<?= htmlspecialchars($shiftFilterDate) ?>" class="form-control" style="width:160px;">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    <?php if($shiftFilterDate): ?>
                        <a href="rider_details.php?id=<?= $riderId ?>" class="btn btn-outline btn-sm">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="kpi-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom:16px;">
            <div class="kpi-card" style="padding:15px;">
                <div class="kpi-icon blue"><i class="fas fa-history"></i></div>
                <div>
                    <div class="kpi-value" style="font-size:20px;"><?= count($shifts) ?></div>
                    <div class="kpi-label">Shifts Recorded <?= $shiftFilterDate ? 'on this day' : '(All Time)' ?></div>
                </div>
            </div>
            <div class="kpi-card" style="padding:15px;">
                <div class="kpi-icon orange"><i class="fas fa-stopwatch"></i></div>
                <div>
                    <div class="kpi-value" style="font-size:20px;"><?= $totalShiftHours ?>h <?= $totalShiftMinsRem ?>m</div>
                    <div class="kpi-label">Total Bound Time</div>
                </div>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($shifts)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:30px;">No shift history found for the selected period.</td></tr>
                    <?php else: ?>
                        <?php foreach ($shifts as $s): 
                            $startTime = new DateTime($s['start_time']);
                            $endTime = $s['end_time'] ? new DateTime($s['end_time']) : null;
                            $duration = '---';
                            if ($endTime) {
                                $diff = $startTime->diff($endTime);
                                $duration = ($diff->h + ($diff->days * 24)) . 'h ' . $diff->i . 'm';
                            } elseif ($s['status'] === 'active') {
                                $diff = $startTime->diff(new DateTime());
                                $duration = ($diff->h + ($diff->days * 24)) . 'h ' . $diff->i . 'm (Live)';
                            }
                        ?>
                        <tr>
                            <td><?= $startTime->format('d M, Y') ?></td>
                            <td><span class="tag tag-blue"><?= $startTime->format('h:i A') ?></span></td>
                            <td>
                                <?php if ($endTime): ?>
                                    <span class="tag tag-orange"><?= $endTime->format('h:i A') ?></span>
                                <?php else: ?>
                                    <span class="tag tag-green">Currently Active</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= $duration ?></strong></td>
                            <td>
                                <span class="tag <?= $s['status'] === 'active' ? 'tag-green' : 'tag-gray' ?>">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
