<?php $currentPage = basename($_SERVER['PHP_SELF'], '.php'); ?>
<nav class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-shield-halved"></i></div>
        <div class="brand-text">
            <span class="brand-name">Super Admin</span>
            <span class="brand-sub">Management Group</span>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-section-label">General</div>
        <a href="index.php" class="menu-item <?= $currentPage === 'index' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i><span>Dashboard</span>
        </a>
        <a href="restaurants.php" class="menu-item <?= $currentPage === 'restaurants' || $currentPage === 'restaurant_details' ? 'active' : '' ?>">
            <i class="fas fa-store"></i><span>Manage Restaurants</span>
        </a>
        <a href="register_restaurant.php" class="menu-item <?= $currentPage === 'register_restaurant' ? 'active' : '' ?>">
            <i class="fas fa-plus-circle"></i><span>Register Restaurant</span>
        </a>
        <a href="admins.php" class="menu-item <?= $currentPage === 'admins' ? 'active' : '' ?>">
            <i class="fas fa-user-shield"></i><span>Manage Admins</span>
        </a>
        <a href="reports.php" class="menu-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
            <i class="fas fa-file-invoice-dollar"></i><span>Global Reports</span>
        </a>
        <a href="audit_logs.php" class="menu-item <?= $currentPage === 'audit_logs' ? 'active' : '' ?>">
            <i class="fas fa-shield-halved"></i><span>Audit Logs</span>
        </a>
        <a href="announcements.php" class="menu-item <?= $currentPage === 'announcements' ? 'active' : '' ?>">
            <i class="fas fa-bullhorn"></i><span>Broadcast Engine</span>
        </a>
        <a href="benchmarking.php" class="menu-item <?= $currentPage === 'benchmarking' ? 'active' : '' ?>">
            <i class="fas fa-trophy"></i><span>Benchmarking</span>
        </a>
        <a href="zomato_partnership.php" class="menu-item <?= $currentPage === 'zomato_partnership' ? 'active' : '' ?>">
            <i class="fas fa-handshake"></i><span>Zomato Partnership</span>
        </a>

        <div class="menu-section-label">System</div>
        <a href="../admin/index.php" class="menu-item">
            <i class="fas fa-arrow-left"></i><span>Back to Admin</span>
        </a>
    </div>

    <div class="sidebar-footer">
        <a href="logout.php"
           style="display:flex;align-items:center;gap:8px;padding:9px 14px;
                  border-radius:8px;background:rgba(231,76,60,0.12);color:#e74c3c;
                  text-decoration:none;font-size:13px;font-weight:600;transition:background 0.2s;"
           onmouseover="this.style.background='rgba(231,76,60,0.22)'"
           onmouseout="this.style.background='rgba(231,76,60,0.12)'">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>
