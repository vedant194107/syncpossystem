<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
require_once __DIR__ . '/includes/auth_check.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');

// 1. Global Financials
$stmt = $db->prepare("
    SELECT 
        SUM(total_amount) as total_revenue,
        SUM(tax_amount) as total_tax,
        COUNT(*) as total_orders
    FROM orders 
    WHERE status = 'settled' AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$from, $to]);
$stats = $stmt->fetch();

// 2. Restaurant Performance Table
$stmt = $db->prepare("
    SELECT 
        r.name,
        COUNT(o.id) as order_count,
        SUM(o.total_amount) as revenue
    FROM restaurants r
    LEFT JOIN orders o ON r.id = o.restaurant_id AND o.status = 'settled' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY r.id
    ORDER BY revenue DESC
");
$stmt->execute([$from, $to]);
$performers = $stmt->fetchAll();

// 3. Onboarding Trends (Last 6 Months)
$onboarding = $db->query("
    SELECT 
        DATE_FORMAT(created_at, '%b %Y') as month,
        COUNT(*) as count
    FROM restaurants
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY MIN(created_at) ASC
")->fetchAll();

$pageTitle = 'Global Reports';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-file-invoice-dollar text-primary"></i> Global Reports</div>
            <div class="topbar-subtitle">Consolidated performance analytics across the platform</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-outline btn-sm" onclick="exportExcel()"><i class="fas fa-file-excel text-green"></i> Excel</button>
            <button class="btn btn-outline btn-sm" onclick="exportPDF()"><i class="fas fa-file-pdf text-red"></i> PDF</button>
        </div>
    </div>

    <div class="admin-page">
        <!-- Filters -->
        <div class="card" style="margin-bottom: 24px; padding: 16px;">
            <form method="GET" style="display:flex; gap:14px; align-items: flex-end;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from" value="<?= $from ?>" class="form-control" style="width:160px;">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to" value="<?= $to ?>" class="form-control" style="width:160px;">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-sync"></i> Update Report</button>
            </form>
        </div>

        <!-- Stats Grid -->
        <div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 30px;">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-wallet"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($stats['total_revenue'] ?: 0) ?></div>
                    <div class="kpi-label">Consolidated Revenue</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fas fa-percent"></i></div>
                <div>
                    <div class="kpi-value"><?= formatCurrency($stats['total_tax'] ?: 0) ?></div>
                    <div class="kpi-label">Total Tax Collected</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-shopping-basket"></i></div>
                <div>
                    <div class="kpi-value"><?= $stats['total_orders'] ?: 0 ?></div>
                    <div class="kpi-label">Total Orders Settled</div>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:30px;">
            <!-- Performer Table -->
            <div class="card">
                <div class="card-header"><i class="fas fa-trophy"></i> Restaurant Performance</div>
                <div class="data-table-wrapper">
                    <table class="data-table" id="reportTable">
                        <thead>
                            <tr>
                                <th>Restaurant Name</th>
                                <th style="text-align: center;">Orders</th>
                                <th style="text-align: right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($performers as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                <td style="text-align: center;"><?= $p['order_count'] ?></td>
                                <td style="text-align: right; color:var(--primary); font-weight:700;">
                                    <?= formatCurrency($p['revenue'] ?: 0) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Onboarding Trends -->
            <div class="card">
                <div class="card-header"><i class="fas fa-rocket"></i> Onboarding Growth</div>
                <div class="card-body">
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <?php foreach ($onboarding as $o): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:var(--bg); border-radius:10px;">
                            <span style="font-weight:600; font-size:14px;"><?= $o['month'] ?></span>
                            <span class="tag tag-green" style="font-size:14px; padding:4px 12px;"><?= $o['count'] ?> New</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($onboarding)): ?>
                            <div class="text-center text-muted">No new restaurants in last 6 months.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Libs -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
const headers = ["Restaurant", "Order Count", "Revenue"];
const restName = '<?= addslashes(getSetting("restaurant_name","Platform")) ?>';

function getTableData() {
    const rows = [];
    document.querySelectorAll('#reportTable tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        rows.push([cells[0].innerText, cells[1].innerText, cells[2].innerText]);
    });
    return rows;
}

function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(18); doc.text(restName + ' - Global Performance Report', 14, 20);
    doc.setFontSize(10); doc.text('Range: <?= $from ?> to <?= $to ?>', 14, 30);
    doc.autoTable({ head: [headers], body: getTableData(), startY: 40, theme: 'striped', headStyles: { fillColor: [38, 174, 97] } });
    doc.save('global_report_<?= date('Y-m-d') ?>.pdf');
}

function exportExcel() {
    const rows = getTableData();
    const ws_data = [headers, ...rows];
    const ws = XLSX.utils.aoa_to_sheet(ws_data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Performance');
    XLSX.writeFile(wb, 'global_report_<?= date('Y-m-d') ?>.xlsx');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
