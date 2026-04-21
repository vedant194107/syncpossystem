<?php
// Only fetch if a database connection is available
if (isset($db)) {
    $current_view = defined('ADMIN_VIEW') ? 'admin' : (defined('POS_VIEW') ? 'pos' : 'all');
    
    // Fetch active announcements for the current view or 'all'
    $stmt = $db->prepare("
        SELECT * FROM platform_announcements 
        WHERE is_active = 1 AND (target = ? OR target = 'all') 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$current_view]);
    $announcement = $stmt->fetch();

    if ($announcement):
        $typeColors = [
            'info'     => ['bg' => 'rgba(52, 152, 219, 0.15)', 'border' => '#3498db', 'icon' => 'fa-info-circle'],
            'warning'  => ['bg' => 'rgba(243, 156, 18, 0.15)', 'border' => '#f39c12', 'icon' => 'fa-exclamation-triangle'],
            'critical' => ['bg' => 'rgba(231, 76, 60, 0.15)',  'border' => '#e74c3c', 'icon' => 'fa-radiation-alt']
        ];
        $style = $typeColors[$announcement['type']];
?>
<div id="platform-announcement" style="background:<?= $style['bg'] ?>; border-bottom:1px solid <?= $style['border'] ?>; padding:8px 24px; position:relative; z-index:9999; animation: slideDown 0.4s ease;">
    <div style="display:flex; align-items:center; justify-content:center; gap:12px; font-size:13px; font-weight:700; color:var(--text-dark);">
        <i class="fas <?= $style['icon'] ?>" style="color:<?= $style['border'] ?>;"></i>
        <span><strong style="color:<?= $style['border'] ?>; text-transform:uppercase; margin-right:4px;">Platform Alert:</strong> <?= htmlspecialchars($announcement['title']) ?> — <?= htmlspecialchars($announcement['message']) ?></span>
    </div>
    <style> @keyframes slideDown { from { transform: translateY(-100%); } to { transform: translateY(0); } } </style>
</div>
<?php 
    endif;
}
?>
