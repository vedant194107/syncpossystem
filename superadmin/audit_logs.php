<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
require_once __DIR__ . '/includes/auth_check.php';

$page = (int)($_GET['page'] ?? 1);
$limit = 25;
$offset = ($page - 1) * $limit;

// Fetch logs with restaurant names for context
$stmt = $db->prepare("
    SELECT 
        a.*, 
        r.name as restaurant_name 
    FROM audit_logs a
    LEFT JOIN restaurants r ON a.restaurant_id = r.id
    ORDER BY a.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

$totalLogs = $db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

$pageTitle = 'Audit Logs';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-shield-halved text-primary"></i> Platform Audit Logs</div>
            <div class="topbar-subtitle">Security trail and administrative action history</div>
        </div>
        <div class="topbar-spacer"></div>
        <div style="font-size:12px; color:var(--text-light); text-align:right;">
            Showing rows <?= $offset + 1 ?> to <?= min($offset + $limit, $totalLogs) ?> of <?= $totalLogs ?>
        </div>
    </div>

    <div class="admin-page">
        <div class="card">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Action & Status</th>
                            <th>Admin / User</th>
                            <th>Target Restaurant</th>
                            <th>Details</th>
                            <th style="text-align: right;">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">No audit logs recorded yet.</td></tr>
                        <?php else: ?>
                        <?php foreach ($logs as $l): 
                            $actionColors = [
                                'deactivate_restaurant' => 'tag-red',
                                'activate_restaurant'   => 'tag-green',
                                'register_restaurant'   => 'tag-blue',
                                'update_features'       => 'tag-purple',
                                'add_admin'             => 'tag-orange',
                                'delete_admin'          => 'tag-red'
                            ];
                            $tagClass = $actionColors[$l['action']] ?? 'tag-gray';
                        ?>
                        <tr>
                            <td>
                                <span class="tag <?= $tagClass ?>" style="font-weight:700; text-transform:uppercase; font-size:10px;">
                                    <?= str_replace('_', ' ', $l['action']) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <div style="width:28px; height:28px; background:var(--primary-light); color:var(--primary); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px;">
                                        <i class="fas fa-user-shield"></i>
                                    </div>
                                    <strong><?= htmlspecialchars($l['admin_user']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <?php if ($l['restaurant_id']): ?>
                                    <div style="font-size:13px; font-weight:600; color:var(--text-dark);">
                                        <i class="fas fa-store" style="font-size:11px; margin-right:4px; opacity:0.6;"></i>
                                        <?= htmlspecialchars($l['restaurant_name'] ?: 'Restaurant #' . $l['restaurant_id']) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:12px;">Global / Platform</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-size:12px; color:var(--text-light); max-width: 300px; line-height: 1.4;">
                                    <?php 
                                        $details = json_decode($l['details'], true);
                                        if ($details) {
                                            foreach ($details as $k => $v) {
                                                if (is_array($v)) $v = json_encode($v);
                                                echo "<span style='color:var(--text-dark); font-weight:600;'>$k:</span> " . htmlspecialchars($v) . " ";
                                            }
                                        } else {
                                            echo htmlspecialchars($l['details'] ?: '-');
                                        }
                                    ?>
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="font-weight:600; font-size:13px; color:var(--text-dark);"><?= date('H:i:s', strtotime($l['created_at'])) ?></div>
                                <div style="font-size:11px; color:var(--text-light);"><?= date('d M Y', strtotime($l['created_at'])) ?></div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div style="display:flex; justify-content:center; gap:8px; padding:20px; border-top:1px solid var(--border);">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="btn <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>" style="min-width:40px; justify-content:center;"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
