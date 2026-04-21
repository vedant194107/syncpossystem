<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
require_once __DIR__ . '/includes/auth_check.php';

$message = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $title = trim($_POST['title']);
        $content = trim($_POST['message']);
        $type = $_POST['type'];
        $target = $_POST['target'];
        
        if ($title && $content) {
            $stmt = $db->prepare("INSERT INTO platform_announcements (title, message, type, target, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$title, $content, $type, $target]);
            logAudit('create_announcement', null, ['title' => $title]);
            $message = "Announcement broadcasted successfully.";
        } else {
            $error = "Title and message are required.";
        }
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $status = (int)$_POST['status'];
        $stmt = $db->prepare("UPDATE platform_announcements SET is_active = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        $message = "Announcement status updated.";
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM platform_announcements WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Announcement deleted.";
    }
}

// Fetch Announcements
$announcements = $db->query("SELECT * FROM platform_announcements ORDER BY created_at DESC")->fetchAll();

$pageTitle = 'Announcement Engine';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-bullhorn text-primary"></i> Announcement Engine</div>
            <div class="topbar-subtitle">Broadcast messages to every POS terminal and Admin panel</div>
        </div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary btn-sm" onclick="openAddModal()">
            <i class="fas fa-plus"></i> New Broadcast
        </button>
    </div>

    <div class="admin-page">
        <?php if ($message): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;"><i class="fas fa-check-circle"></i> <?= $message ?></div>
        <?php endif; ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Announcement</th>
                        <th>Type</th>
                        <th>Target</th>
                        <th>Date</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($announcements)): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:40px;">No announcements created yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($announcements as $a): 
                        $typeColors = ['info' => 'tag-blue', 'warning' => 'tag-orange', 'critical' => 'tag-red'];
                    ?>
                    <tr>
                        <td>
                            <div class="status-pill <?= $a['is_active'] ? 'active' : '' ?>" style="width:10px; height:10px; border-radius:50%; background:<?= $a['is_active'] ? 'var(--primary)' : '#ccc' ?>;"></div>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--text-dark);"><?= htmlspecialchars($a['title']) ?></div>
                            <div style="font-size:12px; color:var(--text-light); max-width:400px;"><?= htmlspecialchars($a['message']) ?></div>
                        </td>
                        <td><span class="tag <?= $typeColors[$a['type']] ?>"><?= ucfirst($a['type']) ?></span></td>
                        <td><span class="tag tag-gray"><?= strtoupper($a['target']) ?></span></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
                        <td style="text-align: right;">
                            <div style="display:flex; gap:8px; justify-content:flex-end;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $a['is_active'] ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <i class="fas <?= $a['is_active'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this announcement?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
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

<div class="modal-overlay" id="addModal">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3>New platform-wide Broadcast</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label class="form-label">Broadcast Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g., Scheduled Maintenance" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message Content</label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Enter details..." required></textarea>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Alert Type</label>
                        <select name="type" class="form-control">
                            <option value="info">Info (Blue)</option>
                            <option value="warning">Warning (Orange)</option>
                            <option value="critical">Critical (Red)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audience</label>
                        <select name="target" class="form-control">
                            <option value="all">Everyone</option>
                            <option value="pos">POS Terminal Only</option>
                            <option value="admin">Restaurant Admin Only</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button type="submit" form="addForm" class="btn btn-primary">Start Broadcast</button>
        </div>
    </div>
</div>

<script>
function openAddModal() { document.getElementById('addModal').classList.add('open'); }
function closeModal() { document.getElementById('addModal').classList.remove('open'); }
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', e => { if (e.target === m) closeModal(); });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
