<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Add login_id column to riders if it doesn't exist
try {
    $db->exec("ALTER TABLE riders ADD COLUMN login_id VARCHAR(50) DEFAULT NULL AFTER restaurant_id");
} catch (Exception $e) {}

$restaurantId = getRestaurantId();
$message = '';

// Auto-backfill sequential IDs for this restaurant if needed
$checkNull = $db->prepare("SELECT COUNT(*) FROM riders WHERE restaurant_id = ? AND login_id IS NULL");
$checkNull->execute([$restaurantId]);
if ($checkNull->fetchColumn() > 0) {
    $allInRest = $db->prepare("SELECT id FROM riders WHERE restaurant_id = ? ORDER BY id ASC");
    $allInRest->execute([$restaurantId]);
    $i = 1;
    while ($row = $allInRest->fetch()) {
        $db->prepare("UPDATE riders SET login_id = ? WHERE id = ?")->execute([$i++, $row['id']]);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    if (empty($name)) { $message = 'error:Name is required.'; }
    elseif ($action === 'add') {
        $loginId = $_POST['login_id'] ?? '';
        if (empty($loginId)) {
            $maxId = $db->prepare("SELECT MAX(CAST(login_id AS UNSIGNED)) FROM riders WHERE restaurant_id = ? AND login_id REGEXP '^[0-9]+$'");
            $maxId->execute([$restaurantId]);
            $loginId = (int)$maxId->fetchColumn() + 1;
        }
        $db->prepare("INSERT INTO riders (name, phone, pin, login_id, restaurant_id) VALUES (?,?,?,?,?)")->execute([$name,$phone,$_POST['pin']??null, $loginId, $restaurantId]);
        $message = 'Rider added!';
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE riders SET name=?,phone=?,pin=?,login_id=? WHERE id=? AND restaurant_id=?")->execute([$name,$phone,$_POST['pin']??null,$_POST['login_id']??null,(int)$_POST['rider_id'], $restaurantId]);
        $message = 'Rider updated!';
    }
}
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM riders WHERE id=? AND restaurant_id=?")->execute([(int)$_GET['delete'], $restaurantId]);
    $message = 'Rider deleted.';
}
if (isset($_GET['toggle'])) {
    $curr = $db->prepare("SELECT is_active FROM riders WHERE id=? AND restaurant_id=?");
    $curr->execute([(int)$_GET['toggle'], $restaurantId]);
    $db->prepare("UPDATE riders SET is_active=? WHERE id=? AND restaurant_id=?")->execute([$curr->fetchColumn() ? 0 : 1, (int)$_GET['toggle'], $restaurantId]);
    header('Location: riders.php'); exit;
}

$stmt = $db->prepare("SELECT * FROM riders WHERE restaurant_id=? ORDER BY name");
$stmt->execute([$restaurantId]);
$riders = $stmt->fetchAll();
$pageTitle = 'Riders';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-title"><i class="fas fa-motorcycle text-primary"></i> Delivery Riders</div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('riderModal')"><i class="fas fa-plus"></i> Add Rider</button>
    </div>
    <div class="admin-page">
        <?php if ($message && !str_starts_with($message,'error:')): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $message ?></div><?php endif; ?>
        <?php if (str_starts_with($message,'error:')): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= substr($message,6) ?></div><?php endif; ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>No.</th><th>Name</th><th>Phone</th><th>Login PIN</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($riders as $r): ?>
                <tr>
                    <td style="font-weight:700; color:var(--text-light);">#<?= htmlspecialchars($r['login_id'] ?: $r['id']) ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:36px;height:36px;border-radius:50%;background:var(--primary-light);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--primary);">
                                <?= strtoupper(substr($r['name'],0,1)) ?>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars($r['name']) ?></strong>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                    <td>
                        <?php if (!empty($r['pin'])): ?>
                            <span class="tag tag-blue"><i class="fas fa-lock"></i> <?= htmlspecialchars($r['pin']) ?></span>
                        <?php else: ?>
                            <span class="text-muted" style="font-size:11px;">Not Set</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="tag <?= $r['is_active'] ? 'tag-green' : 'tag-red' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <div class="table-actions">
                            <a href="rider_details.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm" title="View Performance"><i class="fas fa-chart-line"></i> Details</a>
                            <button class="btn btn-outline btn-sm" onclick='editRider(<?= json_encode($r) ?>)'><i class="fas fa-edit"></i></button>
                            <a href="?toggle=<?= $r['id'] ?>" class="btn btn-sm <?= $r['is_active'] ? 'btn-orange' : 'btn-blue' ?>"><i class="fas <?= $r['is_active'] ? 'fa-pause' : 'fa-play' ?>"></i></a>
                            <a href="?delete=<?= $r['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete rider?')"><i class="fas fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal-overlay" id="riderModal">
    <div class="modal-box" style="max-width:380px;">
        <div class="modal-header">
            <h3 id="riderModalTitle">Add Rider</h3>
            <button class="modal-close" onclick="closeModal('riderModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" id="riderAction" value="add">
            <input type="hidden" name="rider_id" id="riderId">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" id="riderName" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Login ID</label><input type="text" name="login_id" id="riderLoginId" class="form-control" placeholder="e.g. R001 (Optional)"></div>
                <div class="form-group"><label class="form-label">Phone Number</label><input type="tel" name="phone" id="riderPhone" class="form-control"></div>
                <div class="form-group"><label class="form-label">Login PIN (4 digits)</label><input type="number" name="pin" id="riderPin" class="form-control" placeholder="e.g. 1234" maxlength="4"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('riderModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));
function editRider(r) {
    document.getElementById('riderModalTitle').textContent = 'Edit Rider';
    document.getElementById('riderAction').value = 'edit';
    document.getElementById('riderId').value    = r.id;
    document.getElementById('riderName').value  = r.name;
    document.getElementById('riderLoginId').value = r.login_id || '';
    document.getElementById('riderPhone').value = r.phone || '';
    document.getElementById('riderPin').value   = r.pin || '';
    openModal('riderModal');
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
