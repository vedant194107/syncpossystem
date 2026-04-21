<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Only admin/manager can access
// (Note: Auth is normally handled by pos-auth.js, but we'll add some basic PHP-side info gathering)

$restaurantId = getRestaurantId();
$nameFilter = $_GET['name'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$whereActive = "s.restaurant_id = ? AND s.status = 'active'";
$wherePast   = "s.restaurant_id = ? AND s.status = 'completed'";
$paramsActive = [$restaurantId];
$paramsPast   = [$restaurantId];

if ($nameFilter) {
    $nameClause = " AND (st.name LIKE ? OR r.name LIKE ?)";
    $whereActive .= $nameClause;
    $wherePast   .= $nameClause;
    $paramsActive[] = "%$nameFilter%";
    $paramsActive[] = "%$nameFilter%";
    $paramsPast[]   = "%$nameFilter%";
    $paramsPast[]   = "%$nameFilter%";
}

if ($dateFilter) {
    $dateClause = " AND DATE(s.start_time) = ?";
    $whereActive .= $dateClause;
    $wherePast   .= $dateClause;
    $paramsActive[] = $dateFilter;
    $paramsPast[]   = $dateFilter;
}

$activeShifts = $db->prepare("
    SELECT s.*, 
           st.name as staff_name, st.role as staff_role,
           r.name as rider_name
    FROM shifts s
    LEFT JOIN staff st ON s.staff_id = st.id
    LEFT JOIN riders r ON s.rider_id = r.id
    WHERE $whereActive
    ORDER BY s.start_time DESC
");
$activeShifts->execute($paramsActive);
$activeShifts = $activeShifts->fetchAll();

$pastShifts = $db->prepare("
    SELECT s.*, 
           st.name as staff_name, st.role as staff_role,
           r.name as rider_name
    FROM shifts s
    LEFT JOIN staff st ON s.staff_id = st.id
    LEFT JOIN riders r ON s.rider_id = r.id
    WHERE $wherePast
    ORDER BY s.end_time DESC
    LIMIT 200
");
$pastShifts->execute($paramsPast);
$pastShifts = $pastShifts->fetchAll();

$pageTitle = 'Shift Management';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

// Stats for KPIs
$activeCount = count($activeShifts);
$todayCountStmt = $db->prepare("SELECT COUNT(*) FROM shifts WHERE restaurant_id = ? AND DATE(start_time) = CURDATE()");
$todayCountStmt->execute([$restaurantId]);
$todayCount = $todayCountStmt->fetchColumn();

// Calculate total hours today
$totalMinutesTodayStmt = $db->prepare("
    SELECT SUM(TIMESTAMPDIFF(MINUTE, start_time, COALESCE(end_time, NOW()))) 
    FROM shifts 
    WHERE restaurant_id = ? AND DATE(start_time) = CURDATE()
");
$totalMinutesTodayStmt->execute([$restaurantId]);
$totalMinutesToday = $totalMinutesTodayStmt->fetchColumn() ?: 0;
$totalHoursToday = floor($totalMinutesToday / 60);
$totalMinsRem = $totalMinutesToday % 60;
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-clock-rotate-left text-primary"></i> Shift Management</div>
            <div class="topbar-subtitle">Monitor staff and rider attendance</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn btn-outline btn-sm" onclick="exportPDF()" style="border-color:var(--accent-red); color:var(--accent-red);">
                <i class="fas fa-file-pdf"></i> Download PDF
            </button>
            <div style="font-size:12px; color:var(--text-light); text-align:right;">
                <div><?= date('l, d F Y') ?></div>
                <div id="liveClock" style="font-weight:700; color:var(--text-main);"></div>
            </div>
        </div>
    </div>

    <div class="admin-page">
        <!-- Filter Bar -->
        <form method="GET" class="filter-bar" style="margin-bottom:24px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:200px;">
                <label class="form-label">Search Name</label>
                <div style="position:relative;">
                    <i class="fas fa-search" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#999; font-size:12px;"></i>
                    <input type="text" name="name" value="<?= htmlspecialchars($nameFilter) ?>" class="form-control" placeholder="Staff or Rider name..." style="padding-left:34px;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom:0; width:160px;">
                <label class="form-label">Shift Date</label>
                <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>" class="form-control">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <?php if($nameFilter || $dateFilter): ?>
                    <a href="shifts.php" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>
        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-users-viewfinder"></i></div>
                <div>
                    <div class="kpi-value"><?= $activeCount ?></div>
                    <div class="kpi-label">Currently Active</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-calendar-day"></i></div>
                <div>
                    <div class="kpi-value"><?= $todayCount ?></div>
                    <div class="kpi-label">Shifts Today</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fas fa-hourglass-half"></i></div>
                <div>
                    <div class="kpi-value"><?= $totalHoursToday ?>h <?= $totalMinsRem ?>m</div>
                    <div class="kpi-label">Total Duty Hours Today</div>
                </div>
            </div>
        </div>

        <!-- Active Shifts Section -->
        <div class="page-header" style="margin-top:24px;">
            <div class="page-header-row">
                <h1 style="font-size:16px; font-weight:700;"><i class="fas fa-circle" style="color:#00b894; font-size:10px; margin-right:8px; vertical-align:middle; animation: pulse 2s infinite;"></i> Currently On Duty</h1>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee / Rider</th>
                        <th>Type</th>
                        <th>Role</th>
                        <th>Started At</th>
                        <th>Duration</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeShifts)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:40px;">No active shifts at the moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($activeShifts as $s): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="width:32px; height:32px; border-radius:50%; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px;">
                                        <?= strtoupper(substr($s['staff_name'] ?: $s['rider_name'], 0, 1)) ?>
                                    </div>
                                    <strong><?= htmlspecialchars($s['staff_name'] ?: $s['rider_name']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <span class="tag <?= $s['staff_id'] ? 'tag-blue' : 'tag-green' ?>">
                                    <i class="fas <?= $s['staff_id'] ? 'fa-user-tie' : 'fa-motorcycle' ?>" style="font-size:10px; margin-right:4px;"></i>
                                    <?= $s['staff_id'] ? 'Staff' : 'Rider' ?>
                                </span>
                            </td>
                            <td class="text-muted" style="text-transform:capitalize;"><?= $s['staff_role'] ?: 'Delivery' ?></td>
                            <td><?= date('h:i A', strtotime($s['start_time'])) ?> <span style="font-size:11px; color:#999;">(Today)</span></td>
                            <td><span class="tag tag-gray"><?= timeAgo($s['start_time']) ?></span></td>
                            <td class="text-right">
                                <button class="btn btn-outline btn-sm" style="color:var(--accent-red); border-color:rgba(231,76,60,0.2);" onclick="forceEndShift(<?= $s['id'] ?>)">
                                    <i class="fas fa-stop-circle"></i> Force End
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- History Section -->
        <div class="page-header" style="margin-top:40px;">
            <div class="page-header-row">
                <h1 style="font-size:16px; font-weight:700;"><i class="fas fa-history" style="margin-right:8px;"></i> Recent Shift History</h1>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Shift Period</th>
                        <th>Total Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pastShifts as $s): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($s['staff_name'] ?: $s['rider_name']) ?></strong>
                            <div style="font-size:11px; color:#999; text-transform:capitalize;"><?= $s['staff_role'] ?: 'Rider' ?></div>
                        </td>
                        <td>
                             <span class="tag <?= $s['staff_id'] ? 'tag-gray' : 'tag-gray' ?>" style="opacity:0.7;">
                                <?= $s['staff_id'] ? 'Staff' : 'Rider' ?>
                            </span>
                        </td>
                        <td><?= date('d M, Y', strtotime($s['start_time'])) ?></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span style="font-size:12px;"><?= date('h:i A', strtotime($s['start_time'])) ?></span>
                                <i class="fas fa-arrow-right" style="font-size:10px; color:#ccc;"></i>
                                <span style="font-size:12px;"><?= date('h:i A', strtotime($s['end_time'])) ?></span>
                            </div>
                        </td>
                        <td>
                            <?php
                            $start = new DateTime($s['start_time']);
                            $end = new DateTime($s['end_time']);
                            $diff = $start->diff($end);
                            if ($diff->h > 0) echo "<strong>{$diff->h}h</strong> ";
                            echo "<strong>{$diff->i}m</strong>";
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@keyframes pulse {
    0% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.2); }
    100% { opacity: 1; transform: scale(1); }
}
</style>

<!-- jsPDF + AutoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<script>
function updateLiveClock() {
    const now = new Date();
    document.getElementById('liveClock').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
setInterval(updateLiveClock, 1000);
updateLiveClock();

async function forceEndShift(id) {
    if (!confirm('Are you sure you want to force end this shift? The user will be logged out if they are currently active.')) return;
    
    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action: 'end_by_id', shift_id: id })
        });
        const d = await res.json();
        if (d.success) {
            location.reload();
        } else {
            alert(d.message);
        }
    } catch (e) {
        alert('Error communicating with server.');
    }
}

function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
    
    const title = '<?= addslashes(getSetting("restaurant_name","Restaurant")) ?> - Shift Report';
    const filters = 'Filters: <?= ($nameFilter ? "Name: ".addslashes($nameFilter) : "All Staff/Riders") . ($dateFilter ? " | Date: ".$dateFilter : " | All Dates") ?>';
    const generatedOn = 'Generated on: ' + new Date().toLocaleString();

    doc.setFontSize(16);
    doc.text(title, 40, 40);
    doc.setFontSize(10);
    doc.setTextColor(100);
    doc.text(filters, 40, 58);
    doc.text(generatedOn, 40, 72);

    const headers = [["Employee/Rider", "Type", "Role", "Date", "Duration", "Status"]];
    const rows = [];

    // Add Active Shifts
    <?php foreach($activeShifts as $s): ?>
    rows.push([
        "<?= addslashes($s['staff_name'] ?: $s['rider_name']) ?>",
        "<?= $s['staff_id'] ? 'Staff' : 'Rider' ?>",
        "<?= addslashes($s['staff_role'] ?: 'Delivery') ?>",
        "<?= date('d M, Y', strtotime($s['start_time'])) ?>",
        "Live",
        "Active"
    ]);
    <?php endforeach; ?>

    // Add Past Shifts
    <?php foreach($pastShifts as $s): 
        $start = new DateTime($s['start_time']);
        $end = new DateTime($s['end_time']);
        $diff = $start->diff($end);
        $duration = ($diff->h + ($diff->days * 24)) . 'h ' . $diff->i . 'm';
    ?>
    rows.push([
        "<?= addslashes($s['staff_name'] ?: $s['rider_name']) ?>",
        "<?= $s['staff_id'] ? 'Staff' : 'Rider' ?>",
        "<?= addslashes($s['staff_role'] ?: 'Delivery') ?>",
        "<?= date('d M, Y', strtotime($s['start_time'])) ?>",
        "<?= $duration ?>",
        "Completed"
    ]);
    <?php endforeach; ?>

    doc.autoTable({
        head: headers,
        body: rows,
        startY: 85,
        styles: { fontSize: 9 },
        headStyles: { fillColor: [0, 184, 148] },
        alternateRowStyles: { fillColor: [245, 245, 245] }
    });

    doc.save('shift_report_' + new Date().getTime() + '.pdf');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
