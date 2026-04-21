<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
require_once __DIR__ . '/includes/auth_check.php';

// 1. Revenue Leaderboard (Last 30 Days)
$revenueLeaders = $db->query("
    SELECT r.name, SUM(o.total_amount) as total_revenue, COUNT(o.id) as total_orders
    FROM restaurants r
    JOIN orders o ON r.id = o.restaurant_id
    WHERE o.status = 'settled' AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY r.id
    ORDER BY total_revenue DESC LIMIT 10
")->fetchAll();

// 2. Speed Leaderboard (Average minutes to settle / Last 30 Days)
// Logic: TIMESTAMPDIFF(MINUTE, created_at, updated_at)
$speedLeaders = $db->query("
    SELECT r.name, AVG(TIMESTAMPDIFF(MINUTE, o.created_at, o.updated_at)) as avg_minutes
    FROM restaurants r
    JOIN orders o ON r.id = o.restaurant_id
    WHERE o.status = 'settled' AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY r.id
    HAVING COUNT(o.id) > 5
    ORDER BY avg_minutes ASC LIMIT 10
")->fetchAll();

// 3. Average Order Value (AOV) Leaderboard
$aovLeaders = $db->query("
    SELECT r.name, AVG(o.total_amount) as aov
    FROM restaurants r
    JOIN orders o ON r.id = o.restaurant_id
    WHERE o.status = 'settled' AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY r.id
    ORDER BY aov DESC LIMIT 10
")->fetchAll();

$pageTitle = 'Tenant Benchmarking';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-trophy text-primary"></i> Tenant Benchmarking</div>
            <div class="topbar-subtitle">Compare restaurant performance and efficiency across the platform</div>
        </div>
    </div>

    <div class="admin-page">
        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:24px;">
            
            <!-- Revenue Leaders -->
            <div class="card" style="padding:0; overflow:hidden; border-radius:18px;">
                <div style="background:linear-gradient(135deg, #26ae61, #2ecc71); padding:20px; color:#fff;">
                    <h3 style="font-size:16px; font-weight:800;"><i class="fas fa-crown" style="margin-right:8px;"></i> Top by Revenue</h3>
                    <div style="font-size:11px; opacity:0.8; margin-top:4px;">Last 30 Days Consolidated</div>
                </div>
                <div class="data-table-wrapper" style="border:none;">
                    <table class="data-table" style="font-size:13px;">
                        <tbody>
                            <?php foreach ($revenueLeaders as $idx => $r): ?>
                            <tr>
                                <td style="width:40px; font-weight:800; color:var(--text-light);"><?= $idx + 1 ?></td>
                                <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                                <td style="text-align:right; font-weight:700; color:var(--primary);"><?= formatCurrency($r['total_revenue']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Speed Leaders -->
            <div class="card" style="padding:0; overflow:hidden; border-radius:18px;">
                <div style="background:linear-gradient(135deg, #3498db, #2980b9); padding:20px; color:#fff;">
                    <h3 style="font-size:16px; font-weight:800;"><i class="fas fa-bolt" style="margin-right:8px;"></i> Efficiency (Speed)</h3>
                    <div style="font-size:11px; opacity:0.8; margin-top:4px;">Average Minutes to Settle</div>
                </div>
                <div class="data-table-wrapper" style="border:none;">
                    <table class="data-table" style="font-size:13px;">
                        <tbody>
                            <?php foreach ($speedLeaders as $idx => $s): ?>
                            <tr>
                                <td style="width:40px; font-weight:800; color:var(--text-light);"><?= $idx + 1 ?></td>
                                <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                                <td style="text-align:right;"><span class="tag tag-blue"><?= round($s['avg_minutes'], 1) ?> min</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- AOV Leaders -->
            <div class="card" style="padding:0; overflow:hidden; border-radius:18px;">
                <div style="background:linear-gradient(135deg, #9b59b6, #8e44ad); padding:20px; color:#fff;">
                    <h3 style="font-size:16px; font-weight:800;"><i class="fas fa-chart-line" style="margin-right:8px;"></i> Avg Order Value</h3>
                    <div style="font-size:11px; opacity:0.8; margin-top:4px;">Highest Ticket Spend</div>
                </div>
                <div class="data-table-wrapper" style="border:none;">
                    <table class="data-table" style="font-size:13px;">
                        <tbody>
                            <?php foreach ($aovLeaders as $idx => $a): ?>
                            <tr>
                                <td style="width:40px; font-weight:800; color:var(--text-light);"><?= $idx + 1 ?></td>
                                <td><strong><?= htmlspecialchars($a['name']) ?></strong></td>
                                <td style="text-align:right; font-weight:700; color:#8e44ad;"><?= formatCurrency($a['aov']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
