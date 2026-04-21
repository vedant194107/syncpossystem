<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/auth_check.php';

$db = getDB();
$resId = (int)($_GET['id'] ?? 0);

if (!$resId) {
    header('Location: restaurants.php');
    exit;
}

// Fetch Restaurant
$stmt = $db->prepare("SELECT * FROM restaurants WHERE id = ?");
$stmt->execute([$resId]);
$restaurant = $stmt->fetch();

if (!$restaurant) {
    header('Location: restaurants.php');
    exit;
}

$message = '';
$error = '';

// Handle Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name) {
            $db->beginTransaction();
            try {
                // 1. Update restaurants table
                $zomatoId = trim($_POST['zomato_res_id'] ?? '');
                $stmt = $db->prepare("UPDATE restaurants SET name = ?, phone = ?, address = ?, zomato_res_id = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $address, $zomatoId, $resId]);

                $restaurant['zomato_res_id'] = $zomatoId;

                // 2. Sync to settings table
                $syncStmt = $db->prepare("INSERT INTO settings (restaurant_id, key_name, key_value) VALUES (?, 'restaurant_name', ?) ON DUPLICATE KEY UPDATE key_value = ?");
                $syncStmt->execute([$resId, $name, $name]);
                
                $syncStmt = $db->prepare("INSERT INTO settings (restaurant_id, key_name, key_value) VALUES (?, 'phone', ?) ON DUPLICATE KEY UPDATE key_value = ?");
                $syncStmt->execute([$resId, $phone, $phone]);

                $syncStmt = $db->prepare("INSERT INTO settings (restaurant_id, key_name, key_value) VALUES (?, 'address', ?) ON DUPLICATE KEY UPDATE key_value = ?");
                $syncStmt->execute([$resId, $address, $address]);
                
                 $db->commit();
                 logAudit('update_info', $resId, ['name' => $name]);
                 $message = "Restaurant information updated and synchronized.";
                
                $restaurant['name'] = $name;
                $restaurant['phone'] = $phone;
                $restaurant['address'] = $address;
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        }
 else {
            $error = "Restaurant name is required.";
        }
    } elseif ($action === 'update_features') {
        $features = [
            'pos_terminal' => isset($_POST['feat_pos_terminal']),
            'online_orders' => isset($_POST['feat_online_orders']),
            'rider_portal' => isset($_POST['feat_rider_portal']),
            'orders' => isset($_POST['feat_orders']),
            'dashboard' => isset($_POST['feat_dashboard']),
            'menu_items' => isset($_POST['feat_menu_items']),
            'categories' => isset($_POST['feat_categories']),
            'dine_in' => isset($_POST['feat_dine_in']),
            'takeaway' => isset($_POST['feat_takeaway']),
            'delivery' => isset($_POST['feat_delivery']),
            'riders' => isset($_POST['feat_riders']),
            'staff' => isset($_POST['feat_staff']),
            'staff2' => isset($_POST['feat_staff2']),
            'reports' => isset($_POST['feat_reports']),
            'shifts' => isset($_POST['feat_shifts']),
            'settings' => isset($_POST['feat_settings'])
        ];
        $featuresJson = json_encode($features);
        $stmt = $db->prepare("UPDATE restaurants SET features = ? WHERE id = ?");
        $stmt->execute([$featuresJson, $resId]);
        logAudit('update_features', $resId, $features);
        $message = "Features updated successfully.";
        $restaurant['features'] = $featuresJson;
    } elseif ($action === 'toggle_status') {
        $newStatus = $restaurant['is_active'] ? 0 : 1;
        $stmt = $db->prepare("UPDATE restaurants SET is_active = ? WHERE id = ?");
        $stmt->execute([$newStatus, $resId]);
        logAudit($newStatus ? 'activate_restaurant' : 'deactivate_restaurant', $resId);
        $restaurant['is_active'] = $newStatus;
        $message = "Restaurant status updated.";
    }
}

// Parse features
$feats = $restaurant['features'] ? json_decode($restaurant['features'], true) : [];
$pageTitle = 'Restaurant Details - ' . $restaurant['name'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-cog text-primary"></i> Restaurant Control Center</div>
            <div class="topbar-subtitle">System configuration for <strong><?= htmlspecialchars($restaurant['name']) ?></strong></div>
        </div>
        <div class="topbar-spacer"></div>
        <a href="restaurants.php" class="btn btn-outline btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Restaurants
        </a>
    </div>

    <div class="admin-page" style="padding: 30px;">
        <?php if ($message): ?>
            <div class="alert alert-success" style="margin-bottom: 24px; border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 16px; background: rgba(38,174,97,0.1); color: var(--primary); border: 1px solid rgba(38,174,97,0.2);">
                <i class="fas fa-check-circle"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 24px; border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 16px; background: rgba(231,76,60,0.1); color: #e74c3c; border: 1px solid rgba(231,76,60,0.2);">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns: 320px 1fr; gap: 30px; align-items: start;">
            
            <!-- --- LEFT COLUMN: Identity & Quick Actions --- -->
            <div style="display:flex; flex-direction:column; gap:30px;">
                
                <!-- Restaurant ID Card -->
                <div class="card" style="border-radius: 20px; overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow);">
                    <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); padding: 30px; text-align: center; color: #fff;">
                        <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 24px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 32px; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3);">
                            <i class="fas fa-store"></i>
                        </div>
                        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 5px;"><?= htmlspecialchars($restaurant['name']) ?></h2>
                        <div style="font-size: 12px; opacity: 0.8; letter-spacing: 1px;">ID: #<?= str_pad($restaurant['id'], 5, '0', STR_PAD_LEFT) ?></div>
                    </div>
                    <div style="padding: 20px; background: var(--card-bg);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <span style="font-size: 13px; font-weight: 600; color: var(--text-light);">System Status</span>
                            <span class="tag <?= $restaurant['is_active'] ? 'tag-green' : 'tag-red' ?>" style="font-weight: 700;">
                                <?= $restaurant['is_active'] ? 'ACTIVE' : 'INACTIVE' ?>
                            </span>
                        </div>
                        <form action="" method="POST">
                            <input type="hidden" name="action" value="toggle_status">
                            <button type="submit" class="btn <?= $restaurant['is_active'] ? 'btn-red' : 'btn-primary' ?>" style="width: 100%; justify-content: center; border-radius: 12px; padding: 12px;">
                                <i class="fas <?= $restaurant['is_active'] ? 'fa-power-off' : 'fa-check' ?>"></i> 
                                <?= $restaurant['is_active'] ? 'Deactivate System' : 'Activate System' ?>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Zomato Module -->
                <div class="card" style="border-radius: 20px; border: 1px solid #cb202d22; background: #fff; box-shadow: var(--shadow);">
                    <div style="padding: 18px 20px; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 10px;">
                        <div style="width:32px; height:32px; background:#cb202d; color:#fff; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:14px;">
                            <i class="fas fa-motorcycle"></i>
                        </div>
                        <span style="font-weight: 800; color: #cb202d; font-size: 14px; letter-spacing: 0.5px;">ZOMATO PARTNER</span>
                    </div>
                    <div style="padding: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span style="font-size: 12px; color: var(--text-light);">Live Status</span>
                            <span class="tag <?= $restaurant['is_zomato_active'] ? 'tag-green' : 'tag-red' ?>" style="font-weight: 700; font-size: 10px;">
                                <?= $restaurant['is_zomato_active'] ? 'ONLINE' : 'OFFLINE' ?>
                            </span>
                        </div>
                        <div style="background: var(--bg); padding: 12px; border-radius: 10px; border: 1px solid var(--border);">
                            <div style="font-size: 10px; color: var(--text-light); text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Zomato ID</div>
                            <div style="font-family: monospace; font-size: 14px; font-weight: 700; color: var(--text-dark);">
                                <?= $restaurant['zomato_res_id'] ? htmlspecialchars($restaurant['zomato_res_id']) : '<span style="opacity:0.4">Not Linked</span>' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Edit Card -->
                <div class="card" style="border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow);">
                    <div class="card-header" style="padding: 18px 20px; border-bottom: 1px solid var(--border); font-weight: 800; font-size: 14px;">
                        <i class="fas fa-edit text-primary"></i> Edit Core Info
                    </div>
                    <div style="padding: 20px;">
                        <form action="" method="POST">
                            <input type="hidden" name="action" value="update_info">
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label class="form-label" style="font-size: 12px; font-weight: 700; color: var(--text-light); margin-bottom: 6px; display: block;">Restaurant Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($restaurant['name']) ?>" class="form-control" required style="border-radius: 10px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label class="form-label" style="font-size: 12px; font-weight: 700; color: var(--text-light); margin-bottom: 6px; display: block;">Support Phone</label>
                                <input type="text" name="phone" value="<?= htmlspecialchars($restaurant['phone']) ?>" class="form-control" style="border-radius: 10px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label class="form-label" style="font-size: 12px; font-weight: 700; color: var(--text-light); margin-bottom: 6px; display: block;">Location Address</label>
                                <textarea name="address" class="form-control" rows="3" style="border-radius: 10px;"><?= htmlspecialchars($restaurant['address']) ?></textarea>
                            </div>
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label class="form-label" style="font-size: 12px; font-weight: 700; color: var(--text-light); margin-bottom: 6px; display: block;">Zomato Partner ID</label>
                                <input type="text" name="zomato_res_id" value="<?= htmlspecialchars($restaurant['zomato_res_id'] ?? '') ?>" class="form-control" placeholder="Optional" style="border-radius: 10px;">
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; border-radius: 12px; padding: 12px;">
                                <i class="fas fa-save"></i> Apply Changes
                            </button>
                        </form>
                    </div>
                </div>

            </div>

            <!-- --- RIGHT COLUMN: Modules & Features --- -->
            <div class="card" style="border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); background: #fff;">
                <div style="padding: 25px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="font-size: 18px; font-weight: 800; color: var(--text-dark); margin-bottom: 4px;"><i class="fas fa-layer-group text-primary" style="margin-right: 8px;"></i> Module Permissions</h3>
                        <p style="font-size: 12px; color: var(--text-light);">Select which functional modules are active for this outlet.</p>
                    </div>
                </div>
                
                <div style="padding: 25px;">
                    <form action="" method="POST">
                        <input type="hidden" name="action" value="update_features">
                        
                        <?php
                        $groups = [
                            'Main Terminal Experience' => [
                                ['key' => 'pos_terminal', 'label' => 'POS Terminal', 'desc' => 'The main cash register interface.', 'icon' => 'fa-cash-register'],
                                ['key' => 'online_orders', 'label' => 'Online Hub', 'desc' => 'Manage Swiggy, Zomato, etc.', 'icon' => 'fa-motorcycle'],
                                ['key' => 'rider_portal', 'label' => 'Rider Portal', 'desc' => 'Logistics & driver login.', 'icon' => 'fa-person-biking'],
                                ['key' => 'orders', 'label' => 'Order Vault', 'desc' => 'Comprehensive history logs.', 'icon' => 'fa-clipboard-list'],
                            ],
                            'Service Modes' => [
                                ['key' => 'dine_in', 'label' => 'Dine-In Support', 'desc' => 'Table layout & seat mgt.', 'icon' => 'fa-chair'],
                                ['key' => 'takeaway', 'label' => 'Takeaway Mode', 'desc' => 'Self-pickup workflows.', 'icon' => 'fa-shopping-bag'],
                                ['key' => 'delivery', 'label' => 'Direct Delivery', 'desc' => 'Local delivery routes.', 'icon' => 'fa-truck-fast'],
                            ],
                            'Business Management' => [
                                ['key' => 'dashboard', 'label' => 'Analytics Intel', 'desc' => 'Sales charts & growth data.', 'icon' => 'fa-chart-line'],
                                ['key' => 'menu_items', 'label' => 'Menu Designer', 'desc' => 'Manage dishes & pricing.', 'icon' => 'fa-book-open'],
                                ['key' => 'categories', 'label' => 'Item Taxonomy', 'desc' => 'Strategic item grouping.', 'icon' => 'fa-tags'],
                                ['key' => 'riders', 'label' => 'Logistic Team', 'desc' => 'Manage own delivery squad.', 'icon' => 'fa-motorcycle'],
                                ['key' => 'staff', 'label' => 'HCM & Staff', 'desc' => 'Employee roles & permissions.', 'icon' => 'fa-users'],
                                ['key' => 'reports', 'label' => 'Finance Engine', 'desc' => 'Tax, sales, & audit reports.', 'icon' => 'fa-file-invoice-dollar'],
                                ['key' => 'shifts', 'label' => 'Shift Control', 'desc' => 'Track staff work timing.', 'icon' => 'fa-clock-rotate-left'],
                                ['key' => 'settings', 'label' => 'Global Config', 'desc' => 'Outlet preference panel.', 'icon' => 'fa-cog'],
                            ]
                        ];

                        foreach ($groups as $groupName => $features_list): ?>
                        <div style="margin-top: 35px; margin-bottom: 20px;">
                            <div style="font-size: 11px; font-weight: 800; color: var(--text-light); text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                                <?= $groupName ?>
                                <div style="flex: 1; height: 1px; background: linear-gradient(to right, var(--border), transparent);"></div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                                <?php foreach ($features_list as $f):
                                    $checked = ($feats[$f['key']] ?? true);
                                ?>
                                <label style="display: flex; align-items: center; gap: 15px; padding: 18px; border: 1.5px solid var(--border); border-radius: 16px; cursor: pointer; transition: all 0.2s; background: var(--card-bg);" class="feat-card">
                                    <input type="checkbox" name="feat_<?= $f['key'] ?>" <?= $checked ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--primary);">
                                    <div style="width: 36px; height: 36px; background: var(--bg); color: var(--primary); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas <?= $f['icon'] ?>"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 700; font-size: 14px; color: var(--text-dark);"><?= $f['label'] ?></div>
                                        <div style="font-size: 11px; color: var(--text-light);"><?= $f['desc'] ?></div>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <div style="margin-top: 50px; padding-top: 30px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary btn-lg" style="border-radius: 14px; box-shadow: 0 10px 20px rgba(38,174,97,0.25);">
                                <i class="fas fa-save"></i> Save Feature Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
    .feat-card:hover { 
        border-color: var(--primary) !important; 
        background: var(--primary-light) !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .feat-card input:checked + div {
        background: var(--primary);
        color: #fff;
    }
    input[type="text"]:focus, textarea:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 3px rgba(38, 174, 97, 0.1) !important;
        outline: none;
    }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
