<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

// Super Admin Auth
if (!isset($_SESSION['superadmin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurantName = trim($_POST['restaurant_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    $ownerName = trim($_POST['owner_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($restaurantName && $username && $password && $ownerName) {
        $stmt = $db->prepare("SELECT id FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username already exists. Please choose another.';
        } else {
            try {
                $db->beginTransaction();

                // 1. Create Restaurant
                $zomatoId = trim($_POST['zomato_res_id'] ?? '');
                $stmt = $db->prepare("INSERT INTO restaurants (name, phone, address, zomato_res_id, is_active) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$restaurantName, $phone, $address, $zomatoId]);
                $restaurantId = $db->lastInsertId();

                // 2. Create Admin Owner
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO admin_users (username, password, role, name, restaurant_id) VALUES (?, ?, 'owner', ?, ?)");
                $stmt->execute([$username, $hashed, $ownerName, $restaurantId]);
                $adminId = $db->lastInsertId();

                // 3. Create Staff Account (for POS login)
                $stmt = $db->prepare("INSERT INTO staff (name, role, pin, restaurant_id, is_active, shift_mandatory) VALUES (?, 'admin', NULL, ?, 1, 0)");
                $stmt->execute([$ownerName, $restaurantId]);

                // 4. Bootstrap: Initial Categories
                $defaultCats = [
                    ['Main Course', 'fa-utensils'],
                    ['Starters', 'fa-hotdog'],
                    ['Beverages', 'fa-glass-cheers'],
                    ['Desserts', 'fa-ice-cream']
                ];
                $stmt = $db->prepare("INSERT INTO categories (name, icon, restaurant_id, is_active, sort_order) VALUES (?, ?, ?, 1, ?)");
                foreach ($defaultCats as $idx => $cat) {
                    $stmt->execute([$cat[0], $cat[1], $restaurantId, $idx]);
                }

                // 5. Bootstrap: Initial Tables
                $stmt = $db->prepare("INSERT INTO restaurant_tables (table_number, capacity, restaurant_id, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute(['Table 01', 4, $restaurantId]);
                $stmt->execute(['Table 02', 4, $restaurantId]);
                $stmt->execute(['Table 03', 2, $restaurantId]);

                // 6. Bootstrap: Default Settings
                $settings = [
                    ['restaurant_name', $restaurantName],
                    ['currency_symbol', '₹'],
                    ['tax_rate', '5'],
                    ['tax_label', 'GST'],
                    ['address', $address],
                    ['phone', $phone],
                    ['theme_color', '#00b894']
                ];
                $stmt = $db->prepare("INSERT INTO settings (key_name, key_value, restaurant_id) VALUES (?, ?, ?)");
                foreach ($settings as $setting) {
                    $stmt->execute([$setting[0], $setting[1], $restaurantId]);
                }

                $db->commit();
                logAudit('register_restaurant', $restaurantId, ['name' => $restaurantName]);
                $success = true;
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Please fill in all required fields.';
    }
}

$pageTitle = 'Register Restaurant';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-plus-circle text-primary"></i> Register New Restaurant</div>
            <div class="topbar-subtitle">Onboard a new business to the platform</div>
        </div>
    </div>

    <div class="admin-page">
        <div class="card" style="max-width: 800px; margin: 0 auto; background: var(--card-bg); padding: 30px; border-radius: var(--radius-md); border: 1px solid var(--border);">
            
            <?php if ($success): ?>
                <div style="text-align:center; padding: 40px 0;">
                    <i class="fas fa-check-circle" style="font-size:64px; color:var(--primary); margin-bottom:20px;"></i>
                    <h2 style="color: var(--text-main);">Registration Successful!</h2>
                    <p style="color: var(--text-light); margin-bottom:30px;">The restaurant and its owner account have been created successfully.</p>
                    <a href="index.php" class="btn btn-primary">Back to Dashboard</a>
                </div>
            <?php else: ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger" style="background: rgba(231,76,60,0.1); color: #e74c3c; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid rgba(231,76,60,0.2);">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div style="margin-bottom: 25px;">
                        <h3 style="font-size: 18px; margin-bottom: 15px; color: var(--text-main); border-bottom: 1px solid var(--border); padding-bottom: 8px;">1. Business Details</h3>
                        <div class="form-group">
                            <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Restaurant Name *</label>
                            <input type="text" name="restaurant_name" class="form-control" required placeholder="e.g. Spice Garden" style="width:100%;">
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                            <div class="form-group">
                                <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Phone Number</label>
                                <input type="text" name="phone" class="form-control" placeholder="Business phone" style="width:100%;">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Address</label>
                                <input type="text" name="address" class="form-control" placeholder="City, Area" style="width:100%;">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top:15px;">
                            <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Zomato Restaurant ID <span style="font-size:11px; color:var(--primary); font-weight:normal;">(Optional for Integration)</span></label>
                            <input type="text" name="zomato_res_id" class="form-control" placeholder="e.g. 18273645" style="width:100%;">
                        </div>
                    </div>

                    <div style="margin-bottom: 25px;">
                        <h3 style="font-size: 18px; margin-bottom: 15px; color: var(--text-main); border-bottom: 1px solid var(--border); padding-bottom: 8px;">2. Owner Account</h3>
                        <div class="form-group">
                            <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Full Name *</label>
                            <input type="text" name="owner_name" class="form-control" required placeholder="Your name" style="width:100%;">
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                            <div class="form-group">
                                <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Login Username *</label>
                                <input type="text" name="username" class="form-control" required placeholder="e.g. john_owner" style="width:100%;">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="display:block; margin-bottom:8px; font-weight:500;">Password *</label>
                                <input type="password" name="password" class="form-control" required placeholder="Create a secure password" style="width:100%;">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; margin-top: 10px;">
                        <i class="fas fa-store"></i> Create Restaurant Platform
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
