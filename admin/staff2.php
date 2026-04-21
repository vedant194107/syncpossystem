<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Ensure phone column exists (migration also in staff.php)
try {
    $db->exec("ALTER TABLE staff ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER pin");
} catch (Exception $e) {}

$restaurantId = getRestaurantId();
$message = '';
$error   = '';

// Handle Quick Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'quick_update') {
        $id    = (int)$_POST['staff_id'];
        $pin   = trim($_POST['pin'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($pin && !preg_match('/^\d{4}$/', $pin)) {
            $error = 'PIN must be exactly 4 digits.';
        } else {
            $stmt = $db->prepare("UPDATE staff SET pin = ?, phone = ? WHERE id = ? AND restaurant_id = ?");
            $stmt->execute([$pin ?: null, $phone ?: null, $id, $restaurantId]);
            $message = "Staff updated successfully!";
        }
    } elseif ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? 'cashier';
        $pin  = trim($_POST['pin'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name)) {
            $error = 'Name is required.';
        } elseif ($pin && !preg_match('/^\d{4}$/', $pin)) {
            $error = 'PIN must be exactly 4 digits.';
        } else {
            // Find MAX login_id
            $maxId = $db->prepare("SELECT MAX(CAST(login_id AS UNSIGNED)) FROM staff WHERE restaurant_id = ? AND login_id REGEXP '^[0-9]+$'");
            $maxId->execute([$restaurantId]);
            $loginId = (int)$maxId->fetchColumn() + 1;

            $db->prepare("INSERT INTO staff (name, role, pin, phone, login_id, restaurant_id) VALUES (?,?,?,?,?,?)")
               ->execute([$name, $role, $pin ?: null, $phone ?: null, $loginId, $restaurantId]);
            $message = "Staff member '{$name}' added successfully!";
            
            // Refresh staff list
            $staffList = $db->prepare("SELECT * FROM staff WHERE restaurant_id=? ORDER BY name");
            $staffList->execute([$restaurantId]);
            $staffList = $staffList->fetchAll();
        }
    }
}

$staffList = $db->prepare("SELECT * FROM staff WHERE restaurant_id=? ORDER BY name");
$staffList->execute([$restaurantId]);
$staffList = $staffList->fetchAll();

$pageTitle = 'Quick Staff Adjustment';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-user-pen text-primary"></i> Quick Staff Adjustment</div>
            <div class="topbar-subtitle">Manage PINs and Contact Numbers efficiently</div>
        </div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('addStaffModal')">
            <i class="fas fa-plus"></i> Add Staff
        </button>
    </div>

    <div class="admin-page">
        <?php if ($message): ?>
            <div class="alert alert-success" style="margin-bottom: 24px;"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 24px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header" style="display:flex; align-items:center; justify-content:space-between;">
                <span><i class="fas fa-list"></i> Staff List & Credentials</span>
                <span style="font-size:12px; font-weight:normal; color:var(--text-light);">Directly adjust fields below</span>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="data-table-wrapper" style="box-shadow:none; border-radius:0;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width:80px;">Login ID</th>
                                <th>Staff Member</th>
                                <th>Role</th>
                                <th>Contact Number</th>
                                <th style="width:150px;">Access PIN</th>
                                <th style="width:120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffList as $s): ?>
                            <tr>
                                <td style="font-weight:700; color:var(--primary);">#<?= htmlspecialchars($s['login_id'] ?: $s['id']) ?></td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div style="width:36px; height:36px; border-radius:50%; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px;">
                                            <?= strtoupper(substr($s['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600; color:var(--text-dark);"><?= htmlspecialchars($s['name']) ?></div>
                                            <div style="font-size:11px; color:var(--text-light);"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="tag tag-blue" style="font-size:11px;"><?= ucfirst($s['role']) ?></span>
                                </td>
                                <form action="" method="POST" style="display:contents;">
                                    <input type="hidden" name="action" value="quick_update">
                                    <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                                    <td>
                                        <div class="form-group" style="margin-bottom:0;">
                                            <input type="text" name="phone" value="<?= htmlspecialchars($s['phone'] ?? '') ?>" 
                                                   class="form-control" placeholder="No phone set" 
                                                   style="padding:8px 12px; font-size:13px; height:38px;">
                                        </div>
                                    </td>
                                    <td>
                                        <div class="form-group" style="margin-bottom:0; position:relative;">
                                            <input type="password" name="pin" value="<?= htmlspecialchars($s['pin'] ?? '') ?>" 
                                                   class="form-control staff-pin-input" placeholder="No PIN" maxlength="4"
                                                   style="padding:8px 12px; font-size:13px; height:38px; letter-spacing:4px; font-weight:700;">
                                            <button type="button" class="toggle-pin" onclick="togglePinVisibility(this)" 
                                                    style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-light); cursor:pointer;">
                                                <i class="fas fa-eye-slash"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%; justify-content:center; height:38px;">
                                            <i class="fas fa-save"></i> Update
                                        </button>
                                    </td>
                                </form>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal-overlay" id="addStaffModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--primary);"><i class="fas fa-user-plus"></i></div>
            <h3>Add New Staff</h3>
            <button class="modal-close" onclick="closeModal('addStaffModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. John Doe" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control form-select">
                        <option value="cashier">Cashier</option>
                        <option value="waiter">Waiter</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="e.g. 9876543210">
                </div>
                <div class="form-group">
                    <label class="form-label">Access PIN (4 digits)</label>
                    <input type="number" name="pin" class="form-control" placeholder="e.g. 1234" maxlength="4">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addStaffModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Staff Member</button>
            </div>
        </form>
    </div>
</div>

<style>
.toggle-pin:hover { color: var(--primary); }
.staff-pin-input:focus { letter-spacing: 4px; }
.data-table td { vertical-align: middle; padding: 12px 16px; }

/* Modal Styles */
.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 2000; backdrop-filter: blur(4px); }
.modal-overlay.open { display: flex; }
.modal-box { background: white; border-radius: 16px; width: 90%; box-shadow: 0 20px 50px rgba(0,0,0,0.2); overflow: hidden; animation: modalSlide 0.3s ease-out; }
@keyframes modalSlide { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 15px; }
.modal-header h3 { margin: 0; flex: 1; font-size: 18px; font-weight: 700; color: var(--text-dark); }
.modal-close { background: none; border: none; color: var(--text-light); cursor: pointer; font-size: 18px; padding: 5px; transition: color 0.2s; }
.modal-close:hover { color: var(--accent-red); }
.modal-body { padding: 24px; }
.modal-footer { padding: 16px 24px; background: var(--bg); border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 12px; }
</style>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function togglePinVisibility(btn) {
    const input = btn.previousElementSibling;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye-slash';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
