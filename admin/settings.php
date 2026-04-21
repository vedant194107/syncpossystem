<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurantId = getRestaurantId();
    foreach ($_POST as $key => $val) {
        if ($key === 'action') continue;
        $stmt = $db->prepare("INSERT INTO settings (restaurant_id,key_name,key_value) VALUES (?,?,?) ON DUPLICATE KEY UPDATE key_value=?");
        $stmt->execute([$restaurantId, $key, trim($val), trim($val)]);
    }
    $message = 'Settings saved successfully!';
}

$pageTitle = 'Settings';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-title"><i class="fas fa-cog text-primary"></i> Settings</div>
    </div>
    <div class="admin-page">
        <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $message ?></div><?php endif; ?>
        <div class="form-card" style="max-width:600px;">
            <form method="POST">
                <h3 style="font-size:15px; font-weight:700; margin-bottom:20px; color:var(--text-dark);">Restaurant Information</h3>
                <div class="form-group">
                    <label class="form-label">Restaurant Name</label>
                    <input type="text" name="restaurant_name" class="form-control" value="<?= htmlspecialchars(getSetting('restaurant_name')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" style="height:60px;resize:none;"><?= htmlspecialchars(getSetting('address')) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars(getSetting('phone')) ?>">
                </div>

                <hr class="separator">
                <h3 style="font-size:15px; font-weight:700; margin-bottom:20px; color:var(--text-dark);">Billing Settings</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control" value="<?= htmlspecialchars(getSetting('currency_symbol')) ?>" maxlength="5">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" name="tax_rate" class="form-control" value="<?= htmlspecialchars(getSetting('tax_rate')) ?>" step="0.01" min="0" max="100">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tax Label (e.g. GST, VAT)</label>
                    <input type="text" name="tax_label" class="form-control" value="<?= htmlspecialchars(getSetting('tax_label')) ?>" maxlength="20">
                </div>

                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
