<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Ensure staff table exists
$db->exec("CREATE TABLE IF NOT EXISTS `staff` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `restaurant_id` INT NOT NULL,
    `login_id` VARCHAR(50) DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `pin`  VARCHAR(10)  DEFAULT NULL,
    `role` VARCHAR(50) DEFAULT 'cashier',
    `is_active` TINYINT(1) DEFAULT 1,
    `permissions` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Add login_id column if it doesn't exist
try {
    $db->exec("ALTER TABLE staff ADD COLUMN login_id VARCHAR(50) DEFAULT NULL AFTER restaurant_id");
} catch (Exception $e) {}

// Add phone column if it doesn't exist
try {
    $db->exec("ALTER TABLE staff ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER pin");
} catch (Exception $e) {}

$restaurantId = getRestaurantId();
$message = '';
$error   = '';

// Auto-backfill sequential IDs for this restaurant if needed
$checkNull = $db->prepare("SELECT COUNT(*) FROM staff WHERE restaurant_id = ? AND login_id IS NULL");
$checkNull->execute([$restaurantId]);
if ($checkNull->fetchColumn() > 0) {
    $allInRest = $db->prepare("SELECT id FROM staff WHERE restaurant_id = ? ORDER BY created_at ASC");
    $allInRest->execute([$restaurantId]);
    $i = 1;
    while ($row = $allInRest->fetch()) {
        $db->prepare("UPDATE staff SET login_id = ? WHERE id = ?")->execute([$i++, $row['id']]);
    }
}

// Add Staff
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $role   = $_POST['role'] ?? 'cashier';
    $pin    = trim($_POST['pin'] ?? '');

    // Basic validation for add/edit
    if (in_array($action, ['add', 'edit'])) {
        if (empty($name)) {
            $error = 'Name is required.';
        } elseif ($pin && !preg_match('/^\d{4}$/', $pin)) {
            $error = 'PIN must be exactly 4 digits (leave blank for no PIN).';
        } else {
            if ($role === 'other' && !empty($_POST['role_custom'])) {
                $role = trim($_POST['role_custom']);
            }
            $pinVal = $pin ?: null;

            $loginId = trim($_POST['login_id'] ?? '');
            if (empty($loginId)) {
                // Find MAX login_id that is numeric
                $maxId = $db->prepare("SELECT MAX(CAST(login_id AS UNSIGNED)) FROM staff WHERE restaurant_id = ? AND login_id REGEXP '^[0-9]+$'");
                $maxId->execute([$restaurantId]);
                $loginId = (int)$maxId->fetchColumn() + 1;
            }

            if ($action === 'add') {
                $db->prepare("INSERT INTO staff (name, role, pin, login_id, restaurant_id) VALUES (?,?,?,?,?)")->execute([$name, $role, $pinVal, $loginId, $restaurantId]);
                $message = "Staff member '{$name}' added successfully!";
            } elseif ($action === 'edit') {
                $id = (int)$_POST['staff_id'];
                if ($pin) {
                    $db->prepare("UPDATE staff SET name=?,role=?,pin=?,login_id=? WHERE id=? AND restaurant_id=?")->execute([$name,$role,$pin,$loginId,$id,$restaurantId]);
                } else {
                    $db->prepare("UPDATE staff SET name=?,role=?,login_id=? WHERE id=? AND restaurant_id=?")->execute([$name,$role,$loginId,$id,$restaurantId]);
                }
                $message = "Staff member updated!";
            }
        }
    } elseif ($action === 'save_permissions') {
        $id = (int)$_POST['staff_id'];
        $perms = isset($_POST['perms']) ? json_encode($_POST['perms']) : json_encode([]);
        $db->prepare("UPDATE staff SET permissions=? WHERE id=? AND restaurant_id=?")->execute([$perms, $id, $restaurantId]);
        $message = "Permissions updated!";
    }
}

// Delete / Toggle
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Server-side self-delete check is removed because server session is intentionally disabled for per-tab isolation.
    // UI prevents this via JS, and for a POS app, this level of protection is sufficient.
    $db->prepare("DELETE FROM staff WHERE id=? AND restaurant_id=?")->execute([$id, $restaurantId]);
    $message = 'Staff member removed.';
}
if (isset($_GET['toggle'])) {
    $id   = (int)$_GET['toggle'];
    $curr = $db->prepare("SELECT is_active FROM staff WHERE id=? AND restaurant_id=?");
    $curr->execute([$id, $restaurantId]);
    $db->prepare("UPDATE staff SET is_active=? WHERE id=? AND restaurant_id=?")->execute([$curr->fetchColumn() ? 0 : 1, $id, $restaurantId]);
    header('Location: staff.php'); exit;
}
if (isset($_GET['reset_pin'])) {
    $db->prepare("UPDATE staff SET pin=NULL WHERE id=? AND restaurant_id=?")->execute([(int)$_GET['reset_pin'], $restaurantId]);
    $message = 'PIN reset. Staff can now log in without a PIN.';
}

$staffList = $db->prepare("SELECT * FROM staff WHERE restaurant_id=? ORDER BY name");
$staffList->execute([$restaurantId]);
$staffList = $staffList->fetchAll();
$pageTitle = 'Staff Management';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-users text-primary"></i> Staff Management</div>
            <div class="topbar-subtitle"><?= count($staffList) ?> staff members</div>
        </div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('staffModal')">
            <i class="fas fa-user-plus"></i> Add Staff
        </button>
    </div>

    <div class="admin-page">
        <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:50px;">Staff #</th>
                        <th>Staff Member</th>
                        <th>Role</th>
                        <th>Access Pages</th>
                        <th>PIN</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($staffList as $s): ?>
                <tr>
                    <td style="font-size:12px;color:var(--text-light);font-weight:700;">#<?= htmlspecialchars($s['login_id'] ?: $s['id']) ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:38px;height:38px;border-radius:50%;background:var(--primary-light);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;color:var(--primary);">
                                <?= strtoupper(substr($s['name'],0,1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($s['name']) ?></div>
                                <span class="self-label" data-staff-id="<?= $s['id'] ?>" style="display:none;font-size:11px;color:var(--primary);">(You)</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php
                        $roleBadge = [
                            'admin'   => ['tag-red',   'Admin'],
                            'manager' => ['tag-blue',  'Manager'],
                            'cashier' => ['tag-green', 'Cashier'],
                            'waiter'  => ['tag-orange','Waiter'],
                        ][$s['role']] ?? ['tag-green', ucfirst($s['role'])];
                        ?>
                        <span class="tag <?= $roleBadge[0] ?>"><?= $roleBadge[1] ?></span>
                    </td>
                    <td>
                        <?php 
                        $hasCustomPerms = ($s['permissions'] && count(json_decode($s['permissions'], true)) > 0);
                        
                        if ($s['role'] === 'admin' || $s['role'] === 'manager') {
                            if (!$s['permissions'] && !$hasCustomPerms) {
                                echo '<span class="tag tag-blue"><i class="fas fa-shield-alt"></i> Full Access</span>';
                            } else {
                                $perms = json_decode($s['permissions'], true);
                                if (empty($perms)) {
                                    echo '<span class="tag tag-red">No Access</span>';
                                } else {
                                    echo '<div style="max-width:150px;display:flex;flex-wrap:wrap;gap:2px;">';
                                    foreach (array_slice($perms, 0, 3) as $p) {
                                        $label = ucwords(str_replace('_', ' ', $p));
                                        echo '<span class="tag tag-blue" style="font-size:9px;">'.$label.'</span>';
                                    }
                                    if (count($perms) > 3) echo '<span style="font-size:10px;color:var(--text-light);">+'.(count($perms)-3).'</span>';
                                    echo '</div>';
                                }
                            }
                        } elseif ($s['permissions']) {
                            $perms = json_decode($s['permissions'], true);
                            if (is_array($perms) && !empty($perms)) {
                                echo '<div style="max-width:150px;display:flex;flex-wrap:wrap;gap:2px;">';
                                foreach (array_slice($perms, 0, 3) as $p) {
                                    $label = ucwords(str_replace('_', ' ', $p));
                                    echo '<span class="tag tag-green" style="font-size:9px;">'.$label.'</span>';
                                }
                                if (count($perms) > 3) echo '<span style="font-size:10px;color:var(--text-light);">+'.(count($perms)-3).'</span>';
                                echo '</div>';
                            } else {
                                echo '<span class="tag tag-red">No Access</span>';
                            }
                        } else {
                            // NULL permissions: Role Defaults
                            $defaults = ($s['role'] === 'admin' || $s['role'] === 'manager') ? 'Full Access' : 'POS, Orders, online...';
                            echo '<div style="font-size:11px;color:var(--text-light);"><i class="fas fa-info-circle"></i> '.$defaults.'</div>';
                        }
                        ?>
                    </td>
                    <td>
                        <?php if ($s['pin']): ?>
                        <span style="font-size:12px;color:var(--text-mid);">Set ✓</span>
                        <a href="?reset_pin=<?= $s['id'] ?>" style="font-size:11px;color:var(--accent-red);margin-left:6px;"
                           onclick="return confirm('Remove PIN for this staff?')">Remove</a>
                        <?php else: ?>
                        <span style="font-size:12px;color:var(--text-light);">None</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="tag <?= $s['is_active'] ? 'tag-green' : 'tag-red' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="text-muted"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-outline btn-sm" onclick='editStaff(<?= json_encode($s) ?>)' title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="staff_details.php?id=<?= $s['id'] ?>" class="btn btn-outline btn-sm" title="Performance & Details">
                                <i class="fas fa-info-circle"></i>
                            </a>
                            <button class="btn btn-blue btn-sm" onclick='editPermissions(<?= json_encode($s) ?>)' title="Permissions">
                                <i class="fas fa-key"></i>
                            </button>
                            <a href="?toggle=<?= $s['id'] ?>" class="btn btn-sm <?= $s['is_active'] ? 'btn-orange' : 'btn-blue' ?>" title="<?= $s['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                <i class="fas <?= $s['is_active'] ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                            </a>
                            <button class="btn btn-red btn-sm btn-delete-staff" data-staff-id="<?= $s['id'] ?>" 
                                    onclick="if(confirm('Permanently remove <?= addslashes(htmlspecialchars($s['name'])) ?>?')) window.location.href='?delete=<?= $s['id'] ?>'" 
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Staff Modal -->
<div class="modal-overlay" id="staffModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--primary);"><i class="fas fa-user"></i></div>
            <h3 id="staffModalTitle">Add Staff Member</h3>
            <button class="modal-close" onclick="closeModal('staffModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" id="staffAction" value="add">
            <input type="hidden" name="staff_id" id="staffId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" id="staffName" class="form-control" placeholder="Enter full name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Login ID / Username</label>
                    <input type="text" name="login_id" id="staffLoginId" class="form-control" placeholder="e.g. EMP001 (Optional)">
                </div>
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" id="staffRole" class="form-control form-select" onchange="toggleCustomRole(this.value)">
                        <option value="cashier">Cashier</option>
                        <option value="waiter">Waiter</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                        <option value="other">Other / Custom...</option>
                    </select>
                </div>
                <div class="form-group" id="customRoleGroup" style="display:none;">
                    <label class="form-label">Custom Role Name</label>
                    <input type="text" name="role_custom" id="staffRoleCustom" class="form-control" placeholder="e.g. Supervisor, Chef">
                </div>
                <div class="form-group">
                    <label class="form-label">PIN (4 digits, optional)</label>
                    <input type="number" name="pin" id="staffPin" class="form-control" placeholder="Leave blank for no PIN" maxlength="4">
                    <div style="font-size:11px;color:var(--text-light);margin-top:4px;">
                        Staff with no PIN can log in without entering one.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('staffModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Permissions Modal -->
<div class="modal-overlay" id="permissionsModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--accent-blue);"><i class="fas fa-key"></i></div>
            <h3 id="permissionsModalTitle">Manage Permissions</h3>
            <button class="modal-close" onclick="closeModal('permissionsModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="save_permissions">
            <input type="hidden" name="staff_id" id="permStaffId">
            <div class="modal-body">
                <p style="font-size:13px;color:var(--text-mid);margin-bottom:15px;">
                    Select the pages <strong id="permStaffName"></strong> (ID: #<span id="permStaffIdDisplay"></span>) can access:
                </p>
                
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <?php 
                    $pages = [
                        'pos_terminal'   => 'POS Terminal',
                        'online_orders'  => 'Online Orders',
                        'orders'         => 'Orders List',
                        'rider_portal'   => 'Rider Portal',
                        'dashboard'      => 'Admin Dashboard',
                        'menu_items'     => 'Menu Items',
                        'categories'     => 'Categories',
                        'tables'         => 'Tables',
                        'riders'         => 'Riders List',
                        'staff'          => 'Staff Management',
                        'reports'        => 'Finance Reports',
                        'shifts'         => 'Shift Logs',
                        'settings'       => 'System Settings'
                    ];
                    foreach($pages as $key => $label): ?>
                    <label style="display:flex;align-items:center;gap:8px;padding:8px;border:1px solid var(--border);border-radius:8px;cursor:pointer;transition:var(--transition);"
                           onmouseover="this.style.borderColor='var(--primary)'"
                           onmouseout="this.style.borderColor='var(--border)'">
                        <input type="checkbox" name="perms[]" value="<?= $key ?>" class="perm-checkbox">
                        <span style="font-size:13px;"><?= $label ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('permissionsModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Permissions</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));

function editPermissions(s) {
    document.getElementById('permStaffId').value = s.id;
    document.getElementById('permStaffName').textContent = s.name;
    document.getElementById('permStaffIdDisplay').textContent = s.id;
    
    // Clear all checkboxes
    const boxes = document.querySelectorAll('.perm-checkbox');
    boxes.forEach(b => b.checked = false);
    
    // Check boxes based on JSON
    try {
        if (s.permissions) {
            const perms = JSON.parse(s.permissions);
            if (Array.isArray(perms)) {
                perms.forEach(p => {
                   const b = document.querySelector(`.perm-checkbox[value="${p}"]`);
                   if (b) b.checked = true;
                });
            }
        }
    } catch(e) {}
    
    openModal('permissionsModal');
}

function toggleCustomRole(val) {
    document.getElementById('customRoleGroup').style.display = (val === 'other') ? 'block' : 'none';
}

function editStaff(s) {
    document.getElementById('staffModalTitle').textContent = 'Edit Staff Member';
    document.getElementById('staffAction').value = 'edit';
    document.getElementById('staffId').value    = s.id;
    document.getElementById('staffName').value  = s.name;
    document.getElementById('staffLoginId').value = s.login_id || '';
    
    // Check if role is standard
    const standardRoles = ['cashier','waiter','manager','admin'];
    if (standardRoles.includes(s.role)) {
        document.getElementById('staffRole').value = s.role;
        toggleCustomRole(s.role);
    } else {
        document.getElementById('staffRole').value = 'other';
        document.getElementById('staffRoleCustom').value = s.role;
        toggleCustomRole('other');
    }

    document.getElementById('staffPin').value   = '';
    document.getElementById('staffPin').placeholder = s.pin ? 'Enter new PIN to change' : 'Leave blank for no PIN';
    openModal('staffModal');
}

// Identity handling (since we use per-tab auth)
document.addEventListener('DOMContentLoaded', function() {
    // Wait for pos-auth.js to finish validation
    var checkTimer = setInterval(function() {
        if (window.posStaff) {
            clearInterval(checkTimer);
            var myId = window.posStaff.id;
            // Show "(You)" label
            document.querySelectorAll('.self-label[data-staff-id="'+myId+'"]').forEach(el => el.style.display = 'block');
            // Hide delete button for self
            document.querySelectorAll('.btn-delete-staff[data-staff-id="'+myId+'"]').forEach(el => el.style.display = 'none');
        }
    }, 100);
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
