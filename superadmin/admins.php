    <?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

require_once __DIR__ . '/includes/auth_check.php';

$message = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'add') {
        if (empty($username) || empty($password)) {
            $error = "Username and password are required.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            try {
                $db->prepare("INSERT INTO admin_users (username, password, name) VALUES (?, ?, ?)")
                   ->execute([$username, $hashed, $name]);
                logAudit('add_admin', null, ['username' => $username, 'name' => $name]);
                $message = "Admin user added successfully.";
            } catch (Exception $e) {
                $error = "Username already exists.";
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        if (empty($username)) {
            $error = "Username is required.";
        } else {
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $db->prepare("UPDATE admin_users SET username=?, name=?, password=? WHERE id=?")
                   ->execute([$username, $name, $hashed, $id]);
            } else {
                $db->prepare("UPDATE admin_users SET username=?, name=? WHERE id=?")
                   ->execute([$username, $name, $id]);
            }
            $message = "Admin user updated.";
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->prepare("DELETE FROM admin_users WHERE id=?")->execute([$id]);
    logAudit('delete_admin', null, ['id' => $id]);
    $message = "Admin user deleted.";
}

// Fetch Admins
$admins = $db->query("SELECT id, username, name, created_at FROM admin_users ORDER BY id DESC")->fetchAll();

$pageTitle = 'Manage Admins';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-user-shield text-primary"></i> Manage Admin Users</div>
            <div class="topbar-subtitle">System administrators and restaurant owners</div>
        </div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary btn-sm" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Create Admin
        </button>
    </div>

    <div class="admin-page">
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

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Created At</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($admins)): ?>
                    <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">No admin users found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($admins as $a): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($a['name']) ?></strong></td>
                        <td><code><?= htmlspecialchars($a['username']) ?></code></td>
                        <td class="text-muted"><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 8px; justify-content: flex-end;">
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($a) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                                <a href="?delete=<?= $a['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this admin account?')" title="Delete"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="adminModal">
    <div class="modal-box" style="max-width: 480px;">
        <div class="modal-header">
            <div class="brand-icon" style="width:32px;height:32px;font-size:14px;background:var(--accent-blue);"><i class="fas fa-user-shield"></i></div>
            <h3 id="modalTitle">Add Admin Account</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" id="adminForm">
                <input type="hidden" name="action" id="actionField" value="add">
                <input type="hidden" name="id" id="idField">
                
                <div class="form-group">
                    <label class="form-label">Display Name</label>
                    <input type="text" name="name" id="nameField" class="form-control" placeholder="e.g. John Doe" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" id="usernameField" class="form-control" placeholder="e.g. admin_john" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="passwordField" class="form-control" placeholder="Enter password">
                    <div id="passwordHint" style="font-size:11px; color:var(--text-light); margin-top:6px; display:none;">Leave blank to keep current password.</div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button type="submit" form="adminForm" class="btn btn-primary">Save Account</button>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Admin Account';
    document.getElementById('actionField').value = 'add';
    document.getElementById('idField').value = '';
    document.getElementById('nameField').value = '';
    document.getElementById('usernameField').value = '';
    document.getElementById('passwordField').required = true;
    document.getElementById('passwordHint').style.display = 'none';
    document.getElementById('adminModal').classList.add('open');
}

function openEditModal(a) {
    document.getElementById('modalTitle').textContent = 'Edit Admin Account';
    document.getElementById('actionField').value = 'edit';
    document.getElementById('idField').value = a.id;
    document.getElementById('nameField').value = a.name;
    document.getElementById('usernameField').value = a.username;
    document.getElementById('passwordField').required = false;
    document.getElementById('passwordHint').style.display = 'block';
    document.getElementById('adminModal').classList.add('open');
}

function closeModal() {
    document.getElementById('adminModal').classList.remove('open');
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', e => { if (e.target === m) closeModal(); });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
