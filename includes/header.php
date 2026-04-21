<!DOCTYPE html>
<html lang="en" style="visibility:hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Restaurant POS') ?> | <?= getSetting('restaurant_name', 'Restaurant POS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php if (isset($extraCSS)) echo $extraCSS; ?>
    <!-- Base URL for JS -->
    <script>window.POS_BASE_URL = '<?= BASE_URL ?>';</script>
    <!-- Per-tab auth: validates sessionStorage token before showing the page -->
    <script src="<?= BASE_URL ?>/assets/js/pos-auth.js"></script>
</head>
<body class="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'admin-page' : 'pos-page' ?>">
<?php require_once __DIR__ . '/announcement_bar.php'; ?>
<div class="app-wrapper">
    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <div class="bottom-nav-inner">
            <a href="<?= BASE_URL ?>/index.php" class="nav-item <?= $currentPage === 'index' && strpos($_SERVER['REQUEST_URI'], '/admin') === false ? 'active' : '' ?>">
                <i class="fas fa-cash-register"></i>
                <span>POS</span>
            </a>
            <a href="<?= BASE_URL ?>/orders.php" class="nav-item <?= $currentPage === 'orders' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i>
                <span>Orders</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/index.php" class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'active' : '' ?>">
                <i class="fas fa-rocket"></i>
                <span>Admin</span>
            </a>
            <a href="javascript:void(0)" class="nav-item" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
                <span>More</span>
            </a>
        </div>
    </div>
