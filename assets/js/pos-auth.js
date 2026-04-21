/**
 * POS Per-Tab Auth — runs on every protected page.
 *
 * How it works:
 *   1. Page HTML is hidden (html { visibility:hidden } in header).
 *   2. This script reads the auth token from THIS TAB'S sessionStorage.
 *      sessionStorage is per-tab; different tabs have completely separate values.
 *   3. If no token → silent redirect to login (no flash, page still hidden).
 *   4. If token found → AJAX call to /api/check_token.php.
 *   5. If valid → fill sidebar staff info, apply role rules, show page.
 *   6. If invalid → clear token, redirect to login.
 *
 * Logout (posLogout):
 *   - Calls /api/do_logout.php with this tab's token (deletes only that row in DB).
 *   - Clears sessionStorage and redirects to login.
 *   - Other tabs' tokens in sessionStorage are untouched → they stay logged in.
 */
(function () {
    'use strict';

    var BASE = window.POS_BASE_URL || '';
    var token = sessionStorage.getItem('pos_token');

    async function initAuth() {
        // 1. Recovery phase: if token missing in sessionStorage, try to recover from PHP session
        if (!token) {
            try {
                const res = await fetch(BASE + '/api/recover_token.php');
                const data = await res.json();
                if (data.success && data.token) {
                    sessionStorage.setItem('pos_token', data.token);
                    token = data.token;
                }
            } catch (e) {
                console.error("Auth recovery failed", e);
            }
        }

        // 2. Redirect if still no token
        if (!token) {
            if (!window.location.pathname.includes('login.php')) {
                window.location.replace(BASE + '/login.php');
            }
            return;
        }

        // 3. Validation phase
        try {
            const res = await fetch(BASE + '/api/check_token.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ token: token })
            });
            const d = await res.json();

            if (!d.valid) {
                sessionStorage.removeItem('pos_token');
                if (!window.location.pathname.includes('login.php')) {
                    window.location.replace(BASE + '/login.php?r=exp');
                }
                return;
            }

            // Shift Enforcement
            if (!d.has_active_shift && !window.location.pathname.includes('login.php')) {
                window.location.replace(BASE + '/login.php?start_shift=1&staff_id=' + d.id);
                return;
            }

            // Populate sidebar
            var elInit = document.getElementById('sbStaffInit');
            var elName = document.getElementById('sbStaffName');
            var elRole = document.getElementById('sbStaffRole');
            if (elInit) elInit.textContent = d.name.charAt(0).toUpperCase();
            if (elName) elName.textContent = d.name;
            if (elRole) elRole.textContent = d.role.charAt(0).toUpperCase() + d.role.slice(1);
            var elId = document.getElementById('sbStaffId');
            if (elId) elId.textContent = '#' + d.id;

            // Permissions logic
            var allowedPages = [];
            var isAdminRole = (d.role === 'admin' || d.role === 'manager');
            if (d.permissions !== null && Array.isArray(d.permissions)) {
                allowedPages = d.permissions;
            } else {
                if (isAdminRole) {
                    allowedPages = ['pos_terminal', 'online_orders', 'orders', 'rider_portal', 'dashboard', 'menu_items', 'categories', 'tables', 'riders', 'staff', 'staff2', 'reports', 'shifts', 'settings'];
                } else {
                    allowedPages = ['pos_terminal', 'online_orders', 'orders', 'rider_portal'];
                }
            }

            window.posStaff = d;

            function applyPermissions() {
                document.querySelectorAll('[data-page]').forEach(function (el) {
                    var page = el.getAttribute('data-page');
                    var checkPage = (page === 'staff2') ? 'staff' : page;
                    if (!allowedPages.includes(checkPage) && !allowedPages.includes(page)) {
                        el.style.setProperty('display', 'none', 'important');
                    }
                });

                document.querySelectorAll('.menu-section-label').forEach(function (label) {
                    var next = label.nextElementSibling;
                    var hasVisible = false;
                    while (next && !next.classList.contains('menu-section-label')) {
                        if (next.style.display !== 'none' && !next.getAttribute('style')?.includes('display: none')) {
                            hasVisible = true;
                            break;
                        }
                        next = next.nextElementSibling;
                    }
                    if (!hasVisible) label.style.setProperty('display', 'none', 'important');
                });

                var adminSection = document.getElementById('adminNavSection');
                if (adminSection) {
                    var visibleItems = Array.from(adminSection.querySelectorAll('.menu-item')).filter(function (i) {
                        return i.style.display !== 'none' && !i.getAttribute('style')?.includes('display: none');
                    });
                    if (visibleItems.length > 0) {
                        adminSection.style.display = '';
                        adminSection.style.removeProperty('display');
                    } else {
                        adminSection.style.setProperty('display', 'none', 'important');
                    }
                }

                var isDenied = false;
                var currentPath = window.location.pathname;
                var activeItem = document.querySelector('.menu-item.active[data-page]');
                if (activeItem) {
                    var activePage = activeItem.getAttribute('data-page');
                    if (!allowedPages.includes(activePage)) isDenied = true;
                }

                if (!isDenied && currentPath.includes('/admin/')) {
                    var currentAdminPageKey = null;
                    document.querySelectorAll('.menu-item[data-page]').forEach(function (el) {
                        var href = el.getAttribute('href');
                        if (href && (currentPath.endsWith(href) || currentPath.includes(href + '?'))) {
                            currentAdminPageKey = el.getAttribute('data-page');
                        }
                    });

                    var checkKey = (currentAdminPageKey === 'staff2') ? 'staff' : currentAdminPageKey;
                    if (currentAdminPageKey && (!allowedPages.includes(checkKey) && !allowedPages.includes(currentAdminPageKey))) {
                        isDenied = true;
                    } else if (!currentAdminPageKey && !isAdminRole && !currentPath.includes('index.php')) {
                        isDenied = true;
                    }
                }

                if (isDenied) {
                    if (!currentPath.endsWith('/index.php') || currentPath.includes('/admin/')) {
                        window.location.replace(BASE + '/index.php');
                        return;
                    }
                }
                document.documentElement.style.visibility = '';
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', applyPermissions);
            } else {
                applyPermissions();
            }

        } catch (err) {
            console.error('Auth Error:', err);
            document.documentElement.style.visibility = '';
        }
    }

    initAuth();

    window.posLogout = function () {
        if (!confirm('Log out?')) return;
        var t = sessionStorage.getItem('pos_token');
        fetch(BASE + '/api/do_logout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: t })
        }).finally(function () {
            sessionStorage.removeItem('pos_token');
            window.location.href = BASE + '/login.php';
        });
    };

}());
