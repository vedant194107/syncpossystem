<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

require_once __DIR__ . '/includes/auth_check.php';

$message = '';
$error = '';

// Handle Restaurant Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    // Move management logic to restaurant_details.php
}

// Stats for Super Admin
// Total Restaurants
$totalRestaurants = $db->query("SELECT COUNT(*) FROM restaurants")->fetchColumn();

// Total Active Admins
$adminCount = $db->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();

// Today's System-wide Sales (Optional/Total)
$todayStart = date('Y-m-d 00:00:00');
$systemSales = $db->prepare("SELECT SUM(total_amount) FROM orders WHERE status='settled' AND created_at >= ?");
$systemSales->execute([$todayStart]);
$systemSales = $systemSales->fetchColumn() ?: 0;

// Active Sessions (Staff Online System-wide)
$onlineStaffCount = $db->query("SELECT COUNT(DISTINCT staff_id) FROM staff_sessions WHERE last_seen >= NOW() - INTERVAL 5 MINUTE")->fetchColumn();

// Recent Restaurants
$recentRestaurants = $db->query("SELECT * FROM restaurants ORDER BY created_at DESC LIMIT 10")->fetchAll();

// --- 30 Day Sales Data for Chart ---
$chartLabels = [];
$chartValues = [];
$salesMap = [];

// Get sales grouped by day
$historyStmt = $db->query("
    SELECT DATE(created_at) as sales_date, SUM(total_amount) as daily_total
    FROM orders
    WHERE status = 'settled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
    GROUP BY DATE(created_at)
");
while ($row = $historyStmt->fetch()) {
    $salesMap[$row['sales_date']] = (float)$row['daily_total'];
}

// Fill all 30 days to ensure no gaps
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($d));
    $chartValues[] = $salesMap[$d] ?? 0;
}
$jsonLabels = json_encode($chartLabels);
$jsonValues = json_encode($chartValues);

// --- Top Performing Restaurants (by order count) ---
$topResStmt = $db->query("
    SELECT r.name, COUNT(o.id) as order_count
    FROM restaurants r
    LEFT JOIN orders o ON r.id = o.restaurant_id
    GROUP BY r.id
    ORDER BY order_count DESC LIMIT 5
");
$topResData = $topResStmt->fetchAll();
$jsonTopLabels = json_encode(array_column($topResData, 'name'));
$jsonTopValues = json_encode(array_column($topResData, 'order_count'));

// --- Peak Hour Analysis (Global) ---
$hourData = array_fill(0, 24, 0);
$hourStmt = $db->query("
    SELECT HOUR(created_at) as hr, COUNT(*) as cnt
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY hr
");
while ($row = $hourStmt->fetch()) {
    $hourData[(int)$row['hr']] = (int)$row['cnt'];
}
$jsonHourLabels = json_encode(array_map(function($h) { return sprintf("%02d:00", $h); }, range(0, 23)));
$jsonHourValues = json_encode(array_values($hourData));

// --- 🛡️ Smart Alerts Detection Logic ---
$alerts = [];

// 1. High Cancellation Detection (>15% in last 7 days)
$cancelStmt = $db->query("
    SELECT r.name, 
           COUNT(o.id) as total,
           SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM restaurants r
    JOIN orders o ON r.id = o.restaurant_id
    WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY r.id
    HAVING total > 5 AND (cancelled/total) > 0.15
");
while ($row = $cancelStmt->fetch()) {
    $rate = round(($row['cancelled'] / $row['total']) * 100);
    $alerts[] = [
        'type' => 'warning',
        'icon' => 'fa-exclamation-triangle',
        'title' => 'High Cancellations',
        'desc' => "<strong>{$row['name']}</strong> has a {$rate}% cancellation rate this week."
    ];
}

// 2. Sudden Inactivity Detection (Active restaurants with no orders in 24h)
$inactiveStmt = $db->query("
    SELECT r.id, r.name
    FROM restaurants r
    WHERE r.is_active = 1
    AND NOT EXISTS (
        SELECT 1 FROM orders o 
        WHERE o.restaurant_id = r.id AND o.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    )
    AND (SELECT COUNT(*) FROM orders o WHERE o.restaurant_id = r.id) > 5
");
while ($row = $inactiveStmt->fetch()) {
    $alerts[] = [
        'type' => 'critical',
        'icon' => 'fa-plug-circle-xmark',
        'title' => 'Inactivity Alert',
        'desc' => "<strong>{$row['name']}</strong> hasn't placed an order in the last 24 hours."
    ];
}

// 3. Peak Performance (Growth)
$growthStmt = $db->query("
    SELECT r.name, 
           SUM(CASE WHEN o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN o.total_amount ELSE 0 END) as cur_week,
           SUM(CASE WHEN o.created_at BETWEEN DATE_SUB(NOW(), INTERVAL 14 DAY) AND DATE_SUB(NOW(), INTERVAL 7 DAY) THEN o.total_amount ELSE 0 END) as prev_week
    FROM restaurants r
    JOIN orders o ON r.id = o.restaurant_id
    WHERE o.status = 'settled'
    GROUP BY r.id
    HAVING cur_week > 1000 AND (cur_week > prev_week * 1.3 OR prev_week = 0)
");
while ($row = $growthStmt->fetch()) {
    $alerts[] = [
        'type' => 'success',
        'icon' => 'fa-rocket',
        'title' => 'High Growth',
        'desc' => "<strong>{$row['name']}</strong> is seeing a massive surge in sales this week!"
    ];
}

$pageTitle = 'Super Admin Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-chart-pie text-primary"></i> System Overview</div>
            <div class="topbar-subtitle"><?= date('l, d F Y') ?></div>
        </div>
        <div class="topbar-spacer"></div>
        <a href="register_restaurant.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> New Restaurant
        </a>
    </div>

    <div class="admin-page">
        <!-- System Alerts Section (Smart Monitoring) -->
        <?php if (!empty($alerts)): ?>
        <div style="margin-bottom: 30px;">
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px; color:var(--text-dark); font-weight:700; font-size:14px;">
                <i class="fas fa-tower-broadcast text-primary"></i> 🛡️ System Intelligence Alerts
            </div>
            <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap:16px;">
                <?php foreach ($alerts as $a): 
                    $bg = match($a['type']) {
                        'critical' => 'rgba(231, 76, 60, 0.08)',
                        'warning'  => 'rgba(243, 156, 18, 0.1)',
                        'success'  => 'rgba(38, 174, 97, 0.08)',
                        default    => 'rgba(52, 152, 219, 0.08)'
                    };
                    $color = match($a['type']) {
                        'critical' => '#e74c3c',
                        'warning'  => '#d35400',
                        'success'  => '#26ae61',
                        default    => '#2980b9'
                    };
                ?>
                <div style="background:<?= $bg ?>; border:1px solid <?= $color ?>; border-radius:14px; padding:16px; display:flex; gap:14px; align-items:flex-start; animation: slideInUp 0.5s ease;">
                    <div style="width:36px; height:36px; background:<?= $color ?>; color:#fff; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:16px;">
                        <i class="fas <?= $a['icon'] ?>"></i>
                    </div>
                    <div>
                        <div style="font-weight:700; color:<?= $color ?>; font-size:14px; margin-bottom:2px;"><?= $a['title'] ?></div>
                        <div style="font-size:12px; color:var(--text-dark); line-height:1.4;"><?= $a['desc'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <style> @keyframes slideInUp { from { opacity:0; transform: translateY(10px); } to { opacity:1; transform: translateY(0); } } </style>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-store"></i></div>
                <div>
                    <div class="kpi-value"><?= $totalRestaurants ?></div>
                    <div class="kpi-label">Restaurants</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fas fa-user-shield"></i></div>
                <div>
                    <div class="kpi-value"><?= $adminCount ?></div>
                    <div class="kpi-label">Admin Accounts</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-rupee-sign"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($systemSales) ?></div>
                    <div class="kpi-label">Today's Sales (Global)</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fas fa-users-viewfinder"></i></div>
                <div>
                    <div class="kpi-value"><?= $onlineStaffCount ?></div>
                    <div class="kpi-label">Staff Online</div>
                </div>
            </div>
        </div>
        
        <!-- Sales Chart Section -->
        <div style="margin-top:30px; margin-bottom:20px;">
            <div class="card" style="padding:24px; border-radius:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                    <div>
                        <h3 style="font-size:16px; font-weight:700; color:var(--text-dark);"><i class="fas fa-chart-line" style="margin-right:8px; color:var(--primary);"></i> Global Sales Performance</h3>
                        <p style="font-size:12px; color:var(--text-light); margin-top:4px;">Revenue trends from across the platform for the last 30 days.</p>
                    </div>
                </div>
                <div style="height:350px;">
                    <canvas id="globalSalesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- New Analytics Grid -->
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:40px;">
            <!-- Top Restaurants Card -->
            <div class="card" style="padding:24px; border-radius:18px;">
                <h3 style="font-size:15px; font-weight:700; color:var(--text-dark); margin-bottom:20px;"><i class="fas fa-medal" style="margin-right:8px; color:var(--primary);"></i> Top Performing Restaurants</h3>
                <div style="height:300px;">
                    <canvas id="topRestaurantsChart"></canvas>
                </div>
            </div>
            
            <!-- Peak Hour Card -->
            <div class="card" style="padding:24px; border-radius:18px;">
                <h3 style="font-size:15px; font-weight:700; color:var(--text-dark); margin-bottom:20px;"><i class="fas fa-clock" style="margin-right:8px; color:var(--primary);"></i> Platform Peak Hours</h3>
                <div style="height:300px;">
                    <canvas id="peakHourChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Restaurants -->
        <div class="page-header">
            <div class="page-header-row">
                <h1 style="font-size:16px; font-weight:700;">Recent Restaurants</h1>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Restaurant Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentRestaurants)): ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding:30px;">No restaurants registered yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($recentRestaurants as $r): ?>
                    <tr>
                        <td>#<?= $r['id'] ?></td>
                        <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td><?= htmlspecialchars($r['phone'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($r['address'] ?: '-') ?></td>
                        <td>
                            <span class="tag <?= $r['is_active'] ? 'tag-green' : 'tag-red' ?>">
                                <?= $r['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                        <td style="text-align: right;">
                            <a href="restaurant_details.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-cog"></i> Manage
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('globalSalesChart').getContext('2d');
    
    // Gradient for the chart
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(38, 174, 97, 0.2)');
    gradient.addColorStop(1, 'rgba(38, 174, 97, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= $jsonLabels ?>,
            datasets: [{
                label: 'Global Sales (₹)',
                data: <?= $jsonValues ?>,
                borderColor: '#26ae61',
                backgroundColor: gradient,
                borderWidth: 3,
                fill: true,
                tension: 0.4,   
                pointRadius: 4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#26ae61',
                pointBorderWidth: 2,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#26ae61',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: '#1a1a1a',
                    titleColor: '#888',
                    bodyColor: '#fff',
                    borderColor: '#333',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) label += ': ';
                            if (context.parsed.y !== null) {
                                label += new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                    ticks: {
                        font: { size: 11 },
                        callback: function(value) {
                            if (value >= 1000) return '₹' + (value / 1000) + 'k';
                            return '₹' + value;
                        }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });

    // Top Restaurants Chart (Bar Chart)
    new Chart(document.getElementById('topRestaurantsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= $jsonTopLabels ?>,
            datasets: [{
                label: 'Total Orders',
                data: <?= $jsonTopValues ?>,
                backgroundColor: 'rgba(38, 174, 97, 0.7)',
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false } },
                x: { grid: { display: false } }
            }
        }
    });

    // Peak Hour Chart (Area Chart)
    const ctxPeak = document.getElementById('peakHourChart').getContext('2d');
    const peakGradient = ctxPeak.createLinearGradient(0, 0, 0, 300);
    peakGradient.addColorStop(0, 'rgba(54, 162, 235, 0.3)');
    peakGradient.addColorStop(1, 'rgba(54, 162, 235, 0)');

    new Chart(ctxPeak, {
        type: 'line',
        data: {
            labels: <?= $jsonHourLabels ?>,
            datasets: [{
                label: 'Orders',
                data: <?= $jsonHourValues ?>,
                borderColor: '#36a2eb',
                backgroundColor: peakGradient,
                fill: true,
                tension: 0.3,
                pointRadius: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
