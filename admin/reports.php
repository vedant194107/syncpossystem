<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkOwnerAccess(); // Only owners can see reports

$db = getDB();
$restaurantId = getRestaurantId();

$from   = $_GET['from'] ?? date('Y-m-d');
$to     = $_GET['to']   ?? date('Y-m-d');
$type   = $_GET['type'] ?? 'all';
$source = $_GET['source'] ?? 'all';

$where  = "o.restaurant_id = ? AND o.status = 'settled' AND DATE(o.updated_at) BETWEEN ? AND ?";
$params = [$restaurantId, $from, $to];
if ($type !== 'all') { $where .= " AND o.order_type = ?"; $params[] = $type; }
if ($source !== 'all') { $where .= " AND o.order_source = ?"; $params[] = $source; }

$orders = $db->prepare("
    SELECT o.*, c.name as customer_name, rt.table_number
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN restaurant_tables rt ON o.table_id = rt.id
    WHERE $where
    ORDER BY o.updated_at DESC
");
$orders->execute($params);
$orders = $orders->fetchAll();

// Totals
$totals = $db->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue, COALESCE(SUM(tax_amount),0) as tax, COALESCE(SUM(discount_amount),0) as discount FROM orders o WHERE $where");
$totals->execute($params);
$totals = $totals->fetch();

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar no-print">
        <div><div class="topbar-title"><i class="fas fa-file-invoice-dollar text-primary"></i> Sales Reports</div></div>
        <div class="topbar-spacer"></div>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-outline btn-sm no-print" onclick="exportExcel()"><i class="fas fa-file-excel" style="color:#1D6F42;"></i> Excel</button>
            <button class="btn btn-outline btn-sm no-print" onclick="exportPDF()"><i class="fas fa-file-pdf" style="color:#c00;"></i> PDF</button>
            <button class="btn btn-outline btn-sm no-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="admin-page">
        <!-- Filter Bar -->
        <form method="GET" class="filter-bar no-print" style="flex-wrap:wrap; gap:10px; align-items:flex-end;">
            <div>
                <label class="form-label">From Date</label>
                <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control" style="width:145px;">
            </div>
            <div>
                <label class="form-label">To Date</label>
                <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control" style="width:145px;">
            </div>
            <div>
                <label class="form-label">Order Type</label>
                <select name="type" class="form-control form-select" style="width:140px;">
                    <option value="all" <?= $type==='all'?'selected':'' ?>>All Types</option>
                    <option value="dine_in" <?= $type==='dine_in'?'selected':'' ?>>Dine In</option>
                    <option value="takeaway" <?= $type==='takeaway'?'selected':'' ?>>Take Away</option>
                    <option value="delivery" <?= $type==='delivery'?'selected':'' ?>>Delivery</option>
                </select>
            </div>
            <div>
                <label class="form-label">Order Source</label>
                <select name="source" class="form-control form-select" style="width:130px;">
                    <option value="all" <?= $source==='all'?'selected':'' ?>>All Sources</option>
                    <option value="pos" <?= $source==='pos'?'selected':'' ?>>POS</option>
                    <option value="swiggy" <?= $source==='swiggy'?'selected':'' ?>>Swiggy</option>
                    <option value="zomato" <?= $source==='zomato'?'selected':'' ?>>Zomato</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="align-self:flex-end;"><i class="fas fa-filter"></i> Filter</button>
        </form>

        <!-- Summary KPIs -->
        <div class="kpi-grid" style="margin-bottom:20px;">
            <div class="kpi-card"><div class="kpi-icon green"><i class="fas fa-receipt"></i></div><div><div class="kpi-value"><?= $totals['count'] ?></div><div class="kpi-label">Total Orders</div></div></div>
            <div class="kpi-card"><div class="kpi-icon blue"><i class="fas fa-rupee-sign"></i></div><div><div class="kpi-value"><?= formatCurrency($totals['revenue']) ?></div><div class="kpi-label">Total Revenue</div></div></div>
            <div class="kpi-card"><div class="kpi-icon orange"><i class="fas fa-percent"></i></div><div><div class="kpi-value"><?= formatCurrency($totals['tax']) ?></div><div class="kpi-label">Tax Collected</div></div></div>
            <div class="kpi-card"><div class="kpi-icon red"><i class="fas fa-tags"></i></div><div><div class="kpi-value"><?= formatCurrency($totals['discount']) ?></div><div class="kpi-label">Discount Given</div></div></div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Type</th><th>Customer</th><th>Table</th><th>Subtotal</th><th>Discount</th><th>Tax</th><th>Total</th><th>Payment</th><th>Time</th></tr></thead>
                <tbody>
                <?php if (empty($orders)): ?>
                <tr><td colspan="10" class="no-data">No settled orders found for the selected period.</td></tr>
                <?php else: ?>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                    <td><?= getOrderTypeLabel($o['order_type']) ?></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?? 'Walk-in') ?></td>
                    <td><?= htmlspecialchars($o['table_number'] ?? '-') ?></td>
                    <td><?= formatCurrency($o['subtotal']) ?></td>
                    <td class="text-red"><?= $o['discount_amount'] > 0 ? '-'.formatCurrency($o['discount_amount']) : '-' ?></td>
                    <td><?= formatCurrency($o['tax_amount']) ?></td>
                    <td class="fw-700 text-primary"><?= formatCurrency($o['total_amount']) ?></td>
                    <td><span class="tag tag-green"><?= ucfirst($o['payment_method'] ?? '-') ?></span></td>
                    <td class="text-muted"><?= date('d M, h:i A', strtotime($o['updated_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- jsPDF + AutoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<!-- SheetJS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
const reportFrom   = '<?= htmlspecialchars($from) ?>';
const reportTo     = '<?= htmlspecialchars($to) ?>';
const reportType   = '<?= htmlspecialchars($type) ?>';
const reportTitle  = '<?= addslashes(getSetting("restaurant_name","Restaurant")) ?> - Sales Report';
const reportPeriod = `${reportFrom} to ${reportTo} | Type: ${reportType}`;

const tableRows = [
<?php foreach ($orders as $o): ?>
    ["<?= addslashes($o['order_number']) ?>","<?= addslashes(strip_tags(getOrderTypeLabel($o['order_type']))) ?>","<?= addslashes($o['customer_name'] ?? 'Walk-in') ?>","<?= addslashes($o['table_number'] ?? '-') ?>","<?= number_format($o['subtotal'],2) ?>","<?= number_format($o['discount_amount'],2) ?>","<?= number_format($o['tax_amount'],2) ?>","<?= number_format($o['total_amount'],2) ?>","<?= addslashes(ucfirst($o['payment_method'] ?? '-')) ?>","<?= date('d M Y, h:i A', strtotime($o['updated_at'])) ?>"],
<?php endforeach; ?>
];

const tableHeaders = ["Order #","Type","Customer","Table","Subtotal","Discount","Tax","Total","Payment","Time"];

const totals = {
    count   : <?= $totals['count'] ?>,
    revenue : "<?= number_format($totals['revenue'],2) ?>",
    tax     : "<?= number_format($totals['tax'],2) ?>",
    discount: "<?= number_format($totals['discount'],2) ?>"
};

function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });
    doc.setFontSize(16);
    doc.text(reportTitle, 40, 40);
    doc.setFontSize(10);
    doc.text(`Period: ${reportPeriod}`, 40, 58);
    doc.text(`Orders: ${totals.count} | Revenue: ${totals.revenue} | Tax: ${totals.tax} | Discount: ${totals.discount}`, 40, 72);
    doc.autoTable({
        head: [tableHeaders],
        body: tableRows,
        startY: 85,
        styles: { fontSize: 8 },
        headStyles: { fillColor: [0, 184, 148] }
    });
    doc.save(`sales_report_${reportFrom}_to_${reportTo}.pdf`);
}

function exportExcel() {
    const ws_data = [tableHeaders, ...tableRows];
    const ws = XLSX.utils.aoa_to_sheet(ws_data);
    // Set column widths
    ws['!cols'] = tableHeaders.map(() => ({ wch: 18 }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Sales Report');
    XLSX.writeFile(wb, `sales_report_${reportFrom}_to_${reportTo}.xlsx`);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
