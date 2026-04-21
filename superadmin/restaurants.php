<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/auth_check.php';

$db = getDB();

// Handle Search
$search = trim($_GET['search'] ?? '');
$query = "SELECT * FROM restaurants";
$params = [];

if ($search) {
    $query .= " WHERE name LIKE ? OR phone LIKE ? OR address LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

$query .= " ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$restaurants = $stmt->fetchAll();

$pageTitle = 'Manage Restaurants';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-store text-primary"></i> Manage Restaurants</div>
            <div class="topbar-subtitle">View and manage all registered restaurants</div>
        </div>
        <div class="topbar-spacer"></div>
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <form action="" method="GET">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search restaurants..." autocomplete="off">
            </form>
        </div>
        <a href="register_restaurant.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Restaurant
        </a>
    </div>

    <div class="admin-page">
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fas fa-store"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= count($restaurants) ?></div>
                    <div class="kpi-label">Total Restaurants</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fas fa-check-circle"></i></div>
                <div class="kpi-info">
                    <?php
                    $activeCount = count(array_filter($restaurants, fn($r) => $r['is_active']));
                    ?>
                    <div class="kpi-value"><?= $activeCount ?></div>
                    <div class="kpi-label">Active</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fas fa-times-circle"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= count($restaurants) - $activeCount ?></div>
                    <div class="kpi-label">Inactive</div>
                </div>
            </div>
        </div>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Restaurant Name</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($restaurants)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding: 40px;">No restaurants found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($restaurants as $res): ?>
                    <tr>
                        <td style="font-weight:700; color:var(--primary);">#<?= $res['id'] ?></td>
                        <td>
                            <div style="font-weight:600; font-size: 14px;"><?= htmlspecialchars($res['name']) ?></div>
                            <div style="font-size:11px; color:var(--text-light);"><?= htmlspecialchars($res['address']) ?></div>
                        </td>
                        <td>
                            <div style="font-weight: 500;"><?= htmlspecialchars($res['phone']) ?></div>
                        </td>
                        <td>
                            <span class="tag <?= $res['is_active'] ? 'tag-green' : 'tag-red' ?>">
                                <?= $res['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a href="restaurant_details.php?id=<?= $res['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-cog"></i> Manage
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
