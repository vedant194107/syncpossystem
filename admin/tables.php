<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$restaurantId = getRestaurantId();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $number  = trim($_POST['table_number'] ?? '');
    $cap     = (int)($_POST['capacity'] ?? 4);
    if (empty($number)) { $message = 'error:Table number is required.'; }
    elseif ($action === 'add') {
        $db->prepare("INSERT INTO restaurant_tables (table_number, capacity, restaurant_id) VALUES (?,?,?)")->execute([$number, $cap, $restaurantId]);
        $message = 'Table added!';
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE restaurant_tables SET table_number=?,capacity=? WHERE id=? AND restaurant_id=?")->execute([$number, $cap, (int)$_POST['table_id'], $restaurantId]);
        $message = 'Table updated!';
    }
}
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM restaurant_tables WHERE id=? AND restaurant_id=?")->execute([(int)$_GET['delete'], $restaurantId]);
    $message = 'Table deleted.';
}

$tables = $db->prepare("SELECT * FROM restaurant_tables WHERE restaurant_id=? ORDER BY table_number");
$tables->execute([$restaurantId]);
$tables = $tables->fetchAll();

$pageTitle = 'Tables';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-title"><i class="fas fa-chair text-primary"></i> Table Management</div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('tableModal')"><i class="fas fa-plus"></i> Add Table</button>
    </div>
    <div class="admin-page">
        <?php if ($message && !str_starts_with($message,'error:')): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $message ?></div><?php endif; ?>
        <?php if (str_starts_with($message,'error:')): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= substr($message,6) ?></div><?php endif; ?>

        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:12px; margin-bottom:20px;">
            <?php foreach ($tables as $t): ?>
            <div class="kpi-card" style="flex-direction:column; text-align:center; padding:16px;">
                <div class="kpi-icon blue" style="margin:0 auto 8px;"><i class="fas fa-chair"></i></div>
                <div style="font-size:20px; font-weight:800;"><?= htmlspecialchars($t['table_number']) ?></div>
                <div style="font-size:11px; color:var(--text-light);">Capacity: <?= $t['capacity'] ?></div>
                <div class="table-actions" style="margin-top:10px; justify-content:center; flex-wrap:wrap; gap:6px;">
                    <button class="btn btn-outline btn-sm" onclick="showQR(<?= $t['id'] ?>, '<?= addslashes(htmlspecialchars($t['table_number'])) ?>')" title="View QR"><i class="fas fa-qrcode"></i></button>
                    <button class="btn btn-outline btn-sm" onclick='editTable(<?= json_encode($t) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                    <a href="?delete=<?= $t['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete table?')" title="Delete"><i class="fas fa-trash"></i></a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal-overlay" id="tableModal">
    <div class="modal-box" style="max-width:380px;">
        <div class="modal-header">
            <h3 id="tableModalTitle">Add Table</h3>
            <button class="modal-close" onclick="closeModal('tableModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" id="tableAction" value="add">
            <input type="hidden" name="table_id" id="tableId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Table Number/Name *</label>
                    <input type="text" name="table_number" id="tableNum" class="form-control" placeholder="e.g. T1, VIP-1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Seating Capacity</label>
                    <input type="number" name="capacity" id="tableCap" class="form-control" value="4" min="1">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('tableModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- QR Code Modal -->
<div class="modal-overlay" id="qrModal">
    <div class="modal-box" style="max-width:320px; text-align:center;">
        <div class="modal-header">
            <h3 id="qrModalTitle">Table QR Code</h3>
            <button class="modal-close" onclick="closeModal('qrModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="qrPrintArea">
            <h4 style="margin-bottom:15px;color:var(--primary);" id="qrTableName">Table Name</h4>
            <div style="background:white; padding:15px; border-radius:12px; display:inline-block; border:1px solid #eee;">
                <img id="qrImage" src="" alt="QR Code" style="width:200px;height:200px;">
            </div>
            <p style="font-size:12px; color:var(--text-muted); margin-top:15px;">
                Scan to view menu & order
            </p>
        </div>
        <div class="modal-footer" style="justify-content:center;">
            <button class="btn btn-primary" onclick="printQR()">
                <i class="fas fa-print"></i> Print QR
            </button>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));
function editTable(t) {
    document.getElementById('tableModalTitle').textContent = 'Edit Table';
    document.getElementById('tableAction').value = 'edit';
    document.getElementById('tableId').value   = t.id;
    document.getElementById('tableNum').value  = t.table_number;
    document.getElementById('tableCap').value  = t.capacity;
    openModal('tableModal');
}

function showQR(tableId, tableName) {
    // Attempt to get the real network hostname instead of localhost if possible
    const host = window.location.host; // e.g., 192.168.1.5:80 or localhost
    const path = '<?= preg_replace('#/admin$#', '', dirname($_SERVER['PHP_SELF'])) ?>';
    const customerUrl = window.location.protocol + '//' + host + path + '/customer/index.php?t=' + tableId;
    
    // Using a free QR generation API
    const qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(customerUrl);
    
    document.getElementById('qrTableName').textContent = 'Table ' + tableName;
    document.getElementById('qrImage').src = qrApiUrl;
    
    openModal('qrModal');
}

function printQR() {
    const printContent = document.getElementById('qrPrintArea').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100vh; text-align:center; font-family:sans-serif;">
            <div style="margin-bottom:20px; font-size:24px; font-weight:bold; color:#00b894;"><?= addslashes(htmlspecialchars(getSetting('restaurant_name', 'SpiceGarden'))) ?></div>
            ${printContent}
        </div>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    // Reattach listeners after replacing body HTML
    location.reload(); 
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
