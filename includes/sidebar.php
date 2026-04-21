<?php $currentPage = basename($_SERVER['PHP_SELF'], '.php'); ?>
<nav class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-utensils"></i></div>
        <div class="brand-text">
            <span class="brand-name"><?= getSetting('restaurant_name', 'SpiceGarden') ?></span>
            <span class="brand-sub">POS System</span>
        </div>
        <div class="sidebar-close" onclick="toggleSidebar()"><i class="fas fa-times"></i></div>
    </div>

    <!-- Staff badge — filled by pos-auth.js after token validation -->
    <div style="margin:10px 12px 4px;padding:10px 12px;background:rgba(255,255,255,0.07);border-radius:10px;display:flex;align-items:center;gap:10px;">
        <div id="sbStaffInit" style="width:34px;height:34px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0;">?</div>
        <div style="min-width:0;">
            <div id="sbStaffName" style="font-size:13px;font-weight:600;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Loading...</div>
            <div style="display:flex;align-items:center;gap:4px;">
                <div id="sbStaffRole" style="font-size:10px;color:var(--text-light);text-transform:capitalize;"></div>
                <div id="sbStaffId" style="font-size:9px;color:rgba(255,255,255,0.2);font-weight:700;"></div>
            </div>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-section-label">POS</div>
        <?php if (isFeatureEnabled('pos_terminal')): ?>
        <a href="<?= BASE_URL ?>/index.php" data-page="pos_terminal" class="menu-item <?= $currentPage === 'index' && strpos($_SERVER['REQUEST_URI'], '/admin') === false ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i><span>POS Terminal</span>
        </a>
        <?php endif; ?>
        <?php if (isFeatureEnabled('online_orders')): ?>
        <a href="<?= BASE_URL ?>/admin/online_orders.php" data-page="online_orders" class="menu-item <?= $currentPage === 'online_orders' ? 'active' : '' ?>">
            <i class="fas fa-motorcycle"></i><span>Online Orders</span>
            <?php
            $db = getDB();
            $restaurantId = getRestaurantId();
            $onlineStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE restaurant_id = ? AND order_source IN ('swiggy','zomato') AND status NOT IN ('settled','cancelled')");
            $onlineStmt->execute([$restaurantId]);
            $onlineCount = $onlineStmt->fetchColumn();
            if ($onlineCount > 0): ?>
            <span class="menu-badge" style="background:#e67e22;"><?= $onlineCount ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if (isFeatureEnabled('rider_portal')): ?>
        <a href="<?= BASE_URL ?>/rider/login.php" data-page="rider_portal" class="menu-item <?= strpos($_SERVER['REQUEST_URI'], '/rider/') !== false ? 'active' : '' ?>" target="_blank">
            <i class="fas fa-motorcycle"></i><span>Rider Portal</span>
        </a>
        <?php endif; ?>
        <?php if (isFeatureEnabled('orders')): ?>
        <a href="<?= BASE_URL ?>/orders.php" data-page="orders" class="menu-item <?= $currentPage === 'orders' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-list"></i><span>Orders</span>
            <?php
            $activeStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE restaurant_id = ? AND status NOT IN ('settled','cancelled')");
            $activeStmt->execute([$restaurantId]);
            $activeCount = $activeStmt->fetchColumn();
            if ($activeCount > 0): ?>
            <span class="menu-badge"><?= $activeCount ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <!-- Admin section — hidden by pos-auth.js for non-admin roles -->
        <div id="adminNavSection" style="display:none">
            <div class="menu-section-label">Admin</div>
            <?php if (isFeatureEnabled('dashboard')): ?>
            <a href="<?= BASE_URL ?>/admin/index.php" data-page="dashboard" class="menu-item <?= $currentPage === 'index' && strpos($_SERVER['REQUEST_URI'], '/admin') !== false ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i><span>Dashboard</span>
            </a>
            <?php endif; ?>
            <?php if (isFeatureEnabled('menu_items')): ?>
            <a href="<?= BASE_URL ?>/admin/menu.php" data-page="menu_items" class="menu-item <?= $currentPage === 'menu' ? 'active' : '' ?>">
                <i class="fas fa-book-open"></i><span>Menu Items</span>
            </a>
            <?php endif; ?>
            <?php if (isFeatureEnabled('categories')): ?>
            <a href="<?= BASE_URL ?>/admin/categories.php" data-page="categories" class="menu-item <?= $currentPage === 'categories' ? 'active' : '' ?>">
                <i class="fas fa-tags"></i><span>Categories</span>
            </a>
            <?php endif; ?>
            <?php if (isFeatureEnabled('dine_in')): ?>
            <a href="<?= BASE_URL ?>/admin/tables.php" data-page="tables" class="menu-item <?= $currentPage === 'tables' ? 'active' : '' ?>">
                <i class="fas fa-chair"></i><span>Tables</span>
            </a>
            <?php endif; ?>

            <?php if (isFeatureEnabled('riders')): ?>
            <a href="<?= BASE_URL ?>/admin/riders.php" data-page="riders" class="menu-item <?= $currentPage === 'riders' ? 'active' : '' ?>">
                <i class="fas fa-motorcycle"></i><span>Riders</span>
            </a>
            <?php endif; ?>

            <?php if (isFeatureEnabled('staff')): ?>
            <a href="<?= BASE_URL ?>/admin/staff.php" data-page="staff" class="menu-item <?= $currentPage === 'staff' ? 'active' : '' ?>">
                <i class="fas fa-users"></i><span>Staff</span>
            </a>
            <?php endif; ?>

            <?php if (isFeatureEnabled('staff2')): ?>
            <a href="<?= BASE_URL ?>/admin/staff2.php" data-page="staff2" class="menu-item <?= $currentPage === 'staff2' ? 'active' : '' ?>">
                <i class="fas fa-user-pen"></i><span>Staffs</span>
            </a>
            <?php endif; ?>

            <?php if (isFeatureEnabled('reports')): ?>
            <a href="<?= BASE_URL ?>/admin/reports.php" data-page="reports" class="menu-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <i class="fas fa-file-invoice-dollar"></i><span>Reports</span>
            </a>
            <?php endif; ?>
            <?php if (isFeatureEnabled('shifts')): ?>
            <a href="<?= BASE_URL ?>/admin/shifts.php" data-page="shifts" class="menu-item <?= $currentPage === 'shifts' ? 'active' : '' ?>">
                <i class="fas fa-clock-rotate-left"></i><span>Shifts</span>
            </a>
            <?php endif; ?>
            <?php if (isFeatureEnabled('settings')): ?>
            <a href="<?= BASE_URL ?>/admin/settings.php" data-page="settings" class="menu-item <?= $currentPage === 'settings' ? 'active' : '' ?>">
                <i class="fas fa-cog"></i><span>Settings</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-time" id="sidebarClock"></div>
        <div class="sidebar-date" id="sidebarDate"></div>
        <!-- End Shift — only for cashier/waiter -->
        <div id="endShiftBtn" style="display:none;margin-bottom:8px;">
            <a href="#" onclick="staffEndShift(); return false;"
               style="display:flex;align-items:center;gap:8px;padding:9px 14px;
                      border-radius:8px;background:rgba(230,126,34,0.12);color:#e67e22;
                      text-decoration:none;font-size:13px;font-weight:600;transition:background 0.2s;"
               onmouseover="this.style.background='rgba(230,126,34,0.22)'"
               onmouseout="this.style.background='rgba(230,126,34,0.12)'">
                <i class="fas fa-clock"></i> End Shift
            </a>
        </div>

        <!-- Logout — calls posLogout() defined in pos-auth.js, destroys only this tab's token -->
        <a href="#" onclick="posLogout(); return false;"
           style="display:flex;align-items:center;gap:8px;padding:9px 14px;
                  border-radius:8px;background:rgba(231,76,60,0.12);color:#e74c3c;
                  text-decoration:none;font-size:13px;font-weight:600;transition:background 0.2s;"
           onmouseover="this.style.background='rgba(231,76,60,0.22)'"
           onmouseout="this.style.background='rgba(231,76,60,0.12)'">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<script>
/**
 * Toggles the sidebar and its overlay on mobile.
 */
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && overlay) {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    }
}

// Check shift status for UI
document.addEventListener('DOMContentLoaded', () => {
    const role = localStorage.getItem('pos_role') || ''; // We might need to store role in localStorage or get from global staff object
    // Use the global posStaff object which is guaranteed to be set by pos-auth.js
    const checkShiftInterval = setInterval(() => {
        const s = window.posStaff;
        if (s) {
            if (['cashier', 'waiter'].includes(s.role)) {
                // If they are logged in but somehow redirected here without shift screen,
                // and has_active_shift is false, pos-auth.js will redirect them anyway.
                // Here we just show the End Shift button if they ARE active.
                if (s.has_active_shift) {
                    document.getElementById('endShiftBtn').style.display = 'block';
                }
            }
            clearInterval(checkShiftInterval);
        }
    }, 100);
});

async function staffEndShift() {
    if (!confirm('Are you sure you want to end your shift? You will need to login again to start a new one.')) return;
    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action: 'end', type: 'staff', id: window.posStaff.id })
        });
        const d = await res.json();
        if (d.success) {
            posLogout(); // Logout after ending shift
        } else {
            alert(d.message);
        }
    } catch (e) { alert('Error ending shift'); }
}
</script>
